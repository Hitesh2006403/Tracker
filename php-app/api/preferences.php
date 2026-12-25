<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = cy_method();
$userId = cy_require_auth();

if ($method === 'GET') {
    $stmt = cy_db()->prepare('SELECT timezone, theme, reduced_motion FROM profiles WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $row = $stmt->fetch();
    if (!$row) {
        $row = ['timezone' => 'UTC', 'theme' => 'system', 'reduced_motion' => 0];
    }
    cy_json([
        'timezone' => $row['timezone'] ?: 'UTC',
        'theme' => in_array($row['theme'], ['light', 'dark', 'system'], true) ? $row['theme'] : 'system',
        'reduced_motion' => (bool)$row['reduced_motion'],
    ]);
}

if ($method === 'PATCH' || $method === 'POST' || $method === 'PUT') {
    cy_verify_csrf();
    $body = cy_read_json(true);

    $pdo = cy_db();
    $existingStmt = $pdo->prepare('SELECT timezone, theme, reduced_motion FROM profiles WHERE id = ? LIMIT 1');
    $existingStmt->execute([$userId]);
    $existing = $existingStmt->fetch() ?: ['timezone' => 'UTC', 'theme' => 'system', 'reduced_motion' => 0];

    $timezone = isset($body['timezone']) ? trim((string)$body['timezone']) : (string)$existing['timezone'];
    if (!cy_is_valid_timezone($timezone)) {
        cy_json_error('INVALID_TIMEZONE', 'Invalid IANA time zone identifier.', 422);
    }

    $theme = isset($body['theme']) ? (string)$body['theme'] : (string)$existing['theme'];
    if (!in_array($theme, ['light', 'dark', 'system'], true)) {
        cy_json_error('INVALID_THEME', 'Theme must be light, dark, or system.', 422);
    }

    $reducedMotion = array_key_exists('reduced_motion', $body)
        ? (!empty($body['reduced_motion']) ? 1 : 0)
        : (int)$existing['reduced_motion'];

    $stmt = $pdo->prepare(
        'INSERT INTO profiles (id, timezone, theme, reduced_motion)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE timezone = VALUES(timezone), theme = VALUES(theme), reduced_motion = VALUES(reduced_motion)'
    );
    $stmt->execute([$userId, $timezone, $theme, $reducedMotion]);

    cy_json([
        'ok' => true,
        'timezone' => $timezone,
        'theme' => $theme,
        'reduced_motion' => (bool)$reducedMotion,
    ]);
}

cy_json_error('METHOD_NOT_ALLOWED', 'Unsupported method.', 405);
