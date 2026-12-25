<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = cy_method();
$action = isset($_GET['action']) ? (string)$_GET['action'] : '';

if ($method === 'GET' && ($action === '' || $action === 'me')) {
    $user = cy_current_user();
    cy_json([
        'authenticated' => $user !== null,
        'user' => $user,
        'csrf' => cy_csrf_token(),
    ]);
}

if ($method !== 'POST') {
    cy_json_error('METHOD_NOT_ALLOWED', 'Unsupported method.', 405);
}

cy_verify_csrf();
$body = cy_read_json(true);
$action = $action !== '' ? $action : (string)($body['action'] ?? '');

switch ($action) {
    case 'signup':
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $password = (string)($body['password'] ?? '');
        $timezone = isset($body['timezone']) && cy_is_valid_timezone($body['timezone']) ? (string)$body['timezone'] : 'UTC';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            cy_json_error('INVALID_EMAIL', 'Please enter a valid email address.', 422);
        }
        if (strlen($email) > 255) {
            cy_json_error('INVALID_EMAIL', 'Email address is too long.', 422);
        }
        if (strlen($password) < 6) {
            cy_json_error('WEAK_PASSWORD', 'Password must be at least 6 characters.', 422);
        }

        $pdo = cy_db();
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) {
            cy_json_error('EMAIL_EXISTS', 'An account with this email already exists. Try logging in or resetting your password.', 409);
        }

        $userId = cy_uuid();
        $hash = password_hash($password, PASSWORD_BCRYPT);

        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO users (id, email, password_hash) VALUES (?, ?, ?)')->execute([$userId, $email, $hash]);
            $pdo->prepare('INSERT INTO profiles (id, timezone, theme, reduced_motion) VALUES (?, ?, ?, 0)')->execute([$userId, $timezone, 'system']);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            if (strpos($e->getMessage(), '1062') !== false) {
                cy_json_error('EMAIL_EXISTS', 'An account with this email already exists.', 409);
            }
            cy_json_error('DB_ERROR', 'Could not create account: ' . $e->getMessage(), 500);
        }

        session_regenerate_id(true);
        $_SESSION['cy_user_id'] = $userId;
        $_SESSION['cy_csrf'] = bin2hex(random_bytes(32));

        cy_json([
            'ok' => true,
            'user' => cy_current_user(),
            'csrf' => cy_csrf_token(),
        ], 201);
        break;

    case 'login':
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $password = (string)($body['password'] ?? '');

        if (!$email || !$password) {
            cy_json_error('INVALID_INPUT', 'Email and password are required.', 422);
        }

        $stmt = cy_db()->prepare('SELECT id, email, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            cy_json_error('INVALID_CREDENTIALS', 'Invalid login credentials. Check your email and password.', 401);
        }

        session_regenerate_id(true);
        $_SESSION['cy_user_id'] = $user['id'];
        $_SESSION['cy_csrf'] = bin2hex(random_bytes(32));

        cy_json([
            'ok' => true,
            'user' => cy_current_user(),
            'csrf' => cy_csrf_token(),
        ]);
        break;

    case 'logout':
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        cy_json(['ok' => true]);
        break;

    case 'reset_request':
        $email = strtolower(trim((string)($body['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            cy_json_error('INVALID_EMAIL', 'Please enter a valid email address.', 422);
        }

        $stmt = cy_db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $resetUrl = null;
        if ($user) {
            $token = bin2hex(random_bytes(24));
            $tokenHash = hash('sha256', $token);
            $expiresAt = gmdate('Y-m-d H:i:s', time() + 3600);
            cy_db()
                ->prepare('UPDATE users SET reset_token_hash = ?, reset_expires_at = ? WHERE id = ?')
                ->execute([$tokenHash, $expiresAt, $user['id']]);
            $resetUrl = cy_url('reset-password.php?token=' . urlencode($token));
        }

        cy_json([
            'ok' => true,
            'message' => $resetUrl
                ? 'Password reset link generated (local mode — no email server required).'
                : 'If that email exists, a recovery link has been created.',
            'reset_url' => $resetUrl,
        ]);
        break;

    case 'reset_confirm':
        $token = trim((string)($body['token'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($token === '') {
            cy_json_error('INVALID_TOKEN', 'Reset token is missing.', 422);
        }
        if (strlen($password) < 6) {
            cy_json_error('WEAK_PASSWORD', 'Password must be at least 6 characters.', 422);
        }

        $tokenHash = hash('sha256', $token);
        $now = gmdate('Y-m-d H:i:s');
        $stmt = cy_db()->prepare(
            'SELECT id FROM users WHERE reset_token_hash = ? AND reset_expires_at >= ? LIMIT 1'
        );
        $stmt->execute([$tokenHash, $now]);
        $user = $stmt->fetch();

        if (!$user) {
            cy_json_error('INVALID_TOKEN', 'This reset link is invalid or has expired.', 400);
        }

        $newHash = password_hash($password, PASSWORD_BCRYPT);
        cy_db()
            ->prepare('UPDATE users SET password_hash = ?, reset_token_hash = NULL, reset_expires_at = NULL WHERE id = ?')
            ->execute([$newHash, $user['id']]);

        cy_json(['ok' => true, 'message' => 'Your password has been updated. You can now log in.']);
        break;

    default:
        cy_json_error('INVALID_ACTION', 'Unknown auth action.', 400);
}
