<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/domain.php';

// Harden PHP session cookies for local/dev and reverse-proxy (Render) compatibility
if (session_status() === PHP_SESSION_NONE) {
    $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https';
    session_set_cookie_params([
        'lifetime' => 60 * 60 * 24 * 14, // 14 days
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('cy_session');
    session_start();
}

// Generate per-session CSRF token
function cy_csrf_token(): string
{
    if (empty($_SESSION['cy_csrf']) || !is_string($_SESSION['cy_csrf'])) {
        $_SESSION['cy_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['cy_csrf'];
}

function cy_verify_csrf(): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $bodyToken = '';
    if (!$headerToken) {
        $input = cy_read_json(false);
        $bodyToken = is_array($input) && isset($input['_csrf']) ? (string)$input['_csrf'] : '';
    }
    $provided = $headerToken ?: $bodyToken;
    $expected = cy_csrf_token();
    if (!$provided || !hash_equals($expected, $provided)) {
        cy_json_error('CSRF_INVALID', 'Invalid or missing security token. Please refresh the page and try again.', 403);
    }
}

/** Generate RFC 4122 UUID v4. */
function cy_uuid(): string
{
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

/** Singleton PDO connection to MySQL/MariaDB. */
function cy_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        CY_DB_HOST,
        CY_DB_PORT,
        CY_DB_NAME,
        CY_DB_CHARSET
    );
    try {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        // Enable TLS automatically for remote MySQL hosts (e.g. Aiven) or when CY_DB_SSL=1
        $isLocalHost = in_array(strtolower(CY_DB_HOST), ['127.0.0.1', 'localhost', '::1'], true);
        if (!$isLocalHost || getenv('CY_DB_SSL') === '1') {
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
            $sslCa = getenv('CY_DB_SSL_CA');
            if ($sslCa && is_file($sslCa)) {
                $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
                $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
            }
        }
        $pdo = new PDO($dsn, CY_DB_USER, CY_DB_PASS, $options);
        cy_ensure_schema($pdo);
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        // Friendly message for API calls vs HTML pages
        if (cy_is_api_request()) {
            cy_json_error(
                'DB_CONNECTION_FAILED',
                'Could not connect to MySQL database "' . CY_DB_NAME . '". Ensure MySQL is running and credentials are valid. Details: ' . $msg,
                500
            );
        }
        throw $e;
    }
    return $pdo;
}

/** Auto-create tables from database/schema.sql if the target database is empty. */
function cy_ensure_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;
    $hasUsers = $pdo->query("SHOW TABLES LIKE 'users'")->fetchColumn();
    if ($hasUsers !== false) {
        return;
    }
    $schemaFile = dirname(__DIR__) . '/database/schema.sql';
    if (!is_file($schemaFile)) {
        return;
    }
    $sql = file_get_contents($schemaFile);
    if ($sql === false) {
        return;
    }
    $sql = (string)preg_replace('/CREATE DATABASE.*?;|USE\s+`choose_yourself`;/is', '', $sql);
    $pdo->exec($sql);
}

function cy_is_api_request(): bool
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    return strpos($script, '/api/') !== false;
}

if (PHP_SAPI !== 'cli' && cy_is_api_request()) {
    set_exception_handler(static function (Throwable $e): void {
        if (!headers_sent()) {
            cy_json_error('INTERNAL_ERROR', 'Server error: ' . $e->getMessage(), 500);
        }
    });
}

function cy_set_api_headers(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

function cy_json($payload, int $status = 200): void
{
    http_response_code($status);
    cy_set_api_headers();
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function cy_json_error(string $code, string $message, int $status = 400, ?array $details = null): void
{
    $error = ['code' => $code, 'message' => $message];
    if ($details !== null) {
        $error['details'] = $details;
    }
    cy_json(['error' => $error], $status);
}

/** Read and cache JSON request body (safe to call multiple times). */
function cy_read_json(bool $required = false): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        $cached = !empty($_POST) ? $_POST : [];
        return $cached;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        if ($required) {
            cy_json_error('INVALID_JSON', 'Request body must be valid JSON.', 400);
        }
        $cached = [];
        return $cached;
    }
    $cached = $decoded;
    return $cached;
}

function cy_method(): string
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'POST' && !empty($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
        $override = strtoupper((string)$_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE']);
        if (in_array($override, ['PUT', 'PATCH', 'DELETE'], true)) {
            return $override;
        }
    }
    return $method;
}

function cy_current_user_id(): ?string
{
    $id = $_SESSION['cy_user_id'] ?? null;
    return is_string($id) && $id !== '' ? $id : null;
}

function cy_current_user(): ?array
{
    $userId = cy_current_user_id();
    if (!$userId) {
        return null;
    }
    try {
        $stmt = cy_db()->prepare(
            'SELECT u.id, u.email, u.created_at, p.timezone, p.theme, p.reduced_motion
             FROM users u
             LEFT JOIN profiles p ON p.id = u.id
             WHERE u.id = ?
             LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        if (!$row) {
            unset($_SESSION['cy_user_id']);
            return null;
        }
        return [
            'id' => $row['id'],
            'email' => $row['email'],
            'timezone' => $row['timezone'] ?: 'UTC',
            'theme' => in_array($row['theme'], ['light', 'dark', 'system'], true) ? $row['theme'] : 'system',
            'reduced_motion' => (bool)$row['reduced_motion'],
            'created_at' => $row['created_at'],
        ];
    } catch (Throwable $e) {
        return null;
    }
}

function cy_require_auth(): string
{
    $userId = cy_current_user_id();
    if (!$userId) {
        cy_json_error('UNAUTHORIZED', 'Authentication required.', 401);
    }
    // Confirm user still exists in DB (handles wiped DB cleanly)
    $stmt = cy_db()->prepare('SELECT id FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    if (!$stmt->fetch()) {
        unset($_SESSION['cy_user_id']);
        cy_json_error('UNAUTHORIZED', 'Session expired. Please log in again.', 401);
    }
    return $userId;
}

/** Normalize a DB activity row into the exact JSON shape expected by frontend. */
function cy_format_activity(array $row): array
{
    $days = null;
    if (isset($row['scheduled_days']) && $row['scheduled_days'] !== null && $row['scheduled_days'] !== '') {
        $decoded = is_array($row['scheduled_days'])
            ? $row['scheduled_days']
            : json_decode((string)$row['scheduled_days'], true);
        if (is_array($decoded)) {
            $days = array_values(array_map('intval', $decoded));
        }
    }
    return [
        'id' => $row['id'],
        'user_id' => $row['user_id'],
        'name' => $row['name'],
        'description' => $row['description'] ?? null,
        'category' => $row['category'] ?? null,
        'icon' => $row['icon'] ?? null,
        'color' => $row['color'] ?? null,
        'schedule_type' => $row['schedule_type'],
        'scheduled_days' => $days,
        'target_type' => $row['target_type'] ?? 'none',
        'target_value' => $row['target_value'] !== null ? (float)$row['target_value'] : null,
        'target_unit' => $row['target_unit'] ?? null,
        'start_date' => substr((string)$row['start_date'], 0, 10),
        'end_date' => $row['end_date'] ? substr((string)$row['end_date'], 0, 10) : null,
        'archived_at' => $row['archived_at'] ?? null,
        'created_at' => $row['created_at'] ?? null,
        'updated_at' => $row['updated_at'] ?? null,
    ];
}

/** Normalize schedule version rows. */
function cy_format_version(array $row): array
{
    $days = null;
    if (isset($row['scheduled_days']) && $row['scheduled_days'] !== null && $row['scheduled_days'] !== '') {
        $decoded = is_array($row['scheduled_days'])
            ? $row['scheduled_days']
            : json_decode((string)$row['scheduled_days'], true);
        if (is_array($decoded)) {
            $days = array_values(array_map('intval', $decoded));
        }
    }
    return [
        'id' => $row['id'] ?? null,
        'activity_id' => $row['activity_id'],
        'schedule_type' => $row['schedule_type'],
        'scheduled_days' => $days,
        'valid_from' => substr((string)$row['valid_from'], 0, 10),
        'valid_to' => $row['valid_to'] ? substr((string)$row['valid_to'], 0, 10) : null,
        'created_at' => $row['created_at'] ?? null,
    ];
}

function cy_log_event(string $userId, ?string $activityId, string $eventType, ?string $eventDate = null, ?array $metadata = null): void
{
    $stmt = cy_db()->prepare(
        'INSERT INTO activity_events (id, activity_id, user_id, event_type, event_date, metadata)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        cy_uuid(),
        $activityId,
        $userId,
        $eventType,
        $eventDate,
        $metadata !== null ? json_encode($metadata) : '{}',
    ]);
}

/** Resolve user's timezone from query param -> DB profile -> UTC. */
function cy_resolve_timezone(string $userId, ?string $requested = null): string
{
    if ($requested !== null && $requested !== '' && cy_is_valid_timezone($requested)) {
        return $requested;
    }
    $stmt = cy_db()->prepare('SELECT timezone FROM profiles WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $tz = $stmt->fetchColumn();
    if (is_string($tz) && cy_is_valid_timezone($tz)) {
        return $tz;
    }
    return 'UTC';
}

/** Group rows by activity_id. */
function cy_group_by_activity_id(array $rows): array
{
    $map = [];
    foreach ($rows as $row) {
        $aid = (string)$row['activity_id'];
        if (!isset($map[$aid])) {
            $map[$aid] = [];
        }
        $map[$aid][] = $row;
    }
    return $map;
}

/** Compute SQL placeholders for IN (...). */
function cy_in_placeholders(int $count): string
{
    return implode(',', array_fill(0, $count, '?'));
}
