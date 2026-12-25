<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = cy_method();
$userId = cy_require_auth();
$pdo = cy_db();

$id = isset($_GET['id']) ? trim((string)$_GET['id']) : '';
$action = isset($_GET['action']) ? trim((string)$_GET['action']) : '';

// GET /api/activities.php -> list
// GET /api/activities.php?id=... -> single + completions
// GET /api/activities.php?id=...&action=stats -> streak stats
if ($method === 'GET') {
    if ($id !== '') {
        $stmt = $pdo->prepare('SELECT * FROM activities WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            cy_json_error('NOT_FOUND', 'The requested activity could not be found.', 404);
        }
        $activity = cy_format_activity($row);

        $compStmt = $pdo->prepare(
            'SELECT id, activity_id, completion_date, completed_at, actual_value, notes, created_at, updated_at
             FROM activity_completions
             WHERE activity_id = ?
             ORDER BY completion_date DESC'
        );
        $compStmt->execute([$id]);
        $completions = $compStmt->fetchAll();

        if ($action === 'stats') {
            $tz = cy_resolve_timezone($userId, isset($_GET['timezone']) ? (string)$_GET['timezone'] : null);
            $today = cy_today_in_timezone($tz);
            $verStmt = $pdo->prepare('SELECT * FROM activity_schedule_versions WHERE activity_id = ? ORDER BY valid_from ASC, created_at ASC');
            $verStmt->execute([$id]);
            $versions = array_map('cy_format_version', $verStmt->fetchAll());
            $dates = array_map(static fn($c) => substr((string)$c['completion_date'], 0, 10), $completions);
            $stats = cy_calculate_streaks($activity, $dates, $today, $versions);
            cy_json([
                'activity_id' => $id,
                'current_streak' => $stats['current_streak'],
                'longest_streak' => $stats['longest_streak'],
                'total_completions' => $stats['total_completions'],
                'completion_dates' => $dates,
                'last_completed_date' => $stats['last_completed_date'],
            ]);
        }

        cy_json([
            'activity' => $activity,
            'completions' => $completions,
        ]);
    }

    $includeArchived = !empty($_GET['include_archived']) && $_GET['include_archived'] !== '0' && $_GET['include_archived'] !== 'false';
    $sql = 'SELECT * FROM activities WHERE user_id = ? AND deleted_at IS NULL';
    if (!$includeArchived) {
        $sql .= ' AND archived_at IS NULL';
    }
    $sql .= ' ORDER BY created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId]);
    $rows = $stmt->fetchAll();

    cy_json([
        'activities' => array_map('cy_format_activity', $rows),
    ]);
}

cy_verify_csrf();

// POST /api/activities.php -> create OR archive/restore when id+action provided
if ($method === 'POST') {
    $body = cy_read_json(false);
    $targetId = $id !== '' ? $id : trim((string)($body['id'] ?? ''));
    $targetAction = $action !== '' ? $action : trim((string)($body['action'] ?? ''));

    if ($targetAction === 'archive' || $targetAction === 'restore') {
        if ($targetId === '') {
            cy_json_error('INVALID_ID', 'Activity ID is required.', 422);
        }
        $check = $pdo->prepare('SELECT id FROM activities WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
        $check->execute([$targetId, $userId]);
        if (!$check->fetch()) {
            cy_json_error('NOT_FOUND', 'The requested activity could not be found.', 404);
        }

        if ($targetAction === 'archive') {
            $pdo->prepare('UPDATE activities SET archived_at = NOW() WHERE id = ? AND user_id = ?')->execute([$targetId, $userId]);
            cy_log_event($userId, $targetId, 'archived');
        } else {
            $pdo->prepare('UPDATE activities SET archived_at = NULL WHERE id = ? AND user_id = ?')->execute([$targetId, $userId]);
            cy_log_event($userId, $targetId, 'restored');
        }

        $stmt = $pdo->prepare('SELECT * FROM activities WHERE id = ? AND user_id = ? LIMIT 1');
        $stmt->execute([$targetId, $userId]);
        cy_json(['activity' => cy_format_activity($stmt->fetch())]);
    }

    // Create activity
    $parsed = cy_validate_activity_input($body);
    if (!$parsed['ok']) {
        $firstMsg = reset($parsed['errors']) ?: 'Invalid activity.';
        cy_json_error('VALIDATION_ERROR', (string)$firstMsg, 422, $parsed['errors']);
    }
    $v = $parsed['value'];
    $newId = cy_uuid();
    $daysJson = $v['scheduled_days'] !== null ? json_encode($v['scheduled_days']) : null;

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'INSERT INTO activities
             (id, user_id, name, description, category, icon, color, schedule_type, scheduled_days, target_type, target_value, target_unit, start_date, end_date)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $newId,
            $userId,
            $v['name'],
            $v['description'],
            $v['category'],
            $v['icon'],
            $v['color'],
            $v['schedule_type'],
            $daysJson,
            $v['target_type'],
            $v['target_value'],
            $v['target_unit'],
            $v['start_date'],
            $v['end_date'],
        ]);

        $pdo->prepare(
            'INSERT INTO activity_schedule_versions
             (id, activity_id, schedule_type, scheduled_days, valid_from, valid_to)
             VALUES (?, ?, ?, ?, ?, NULL)'
        )->execute([
            cy_uuid(),
            $newId,
            $v['schedule_type'],
            $daysJson,
            $v['start_date'],
        ]);

        cy_log_event($userId, $newId, 'created', $v['start_date']);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        cy_json_error('DB_ERROR', 'Failed to create activity: ' . $e->getMessage(), 500);
    }

    $stmt = $pdo->prepare('SELECT * FROM activities WHERE id = ? LIMIT 1');
    $stmt->execute([$newId]);
    cy_json(['activity' => cy_format_activity($stmt->fetch())], 201);
}

// PATCH / PUT /api/activities.php?id=... -> update
if ($method === 'PATCH' || $method === 'PUT') {
    $body = cy_read_json(true);
    $targetId = $id !== '' ? $id : trim((string)($body['id'] ?? ''));
    if ($targetId === '') {
        cy_json_error('NOT_FOUND', 'Activity not found.', 404);
    }

    $stmt = $pdo->prepare('SELECT * FROM activities WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
    $stmt->execute([$targetId, $userId]);
    $existingRow = $stmt->fetch();
    if (!$existingRow) {
        cy_json_error('NOT_FOUND', 'The requested activity could not be found.', 404);
    }
    $existing = cy_format_activity($existingRow);

    $merged = [
        'name' => array_key_exists('name', $body) ? $body['name'] : $existing['name'],
        'description' => array_key_exists('description', $body) ? $body['description'] : $existing['description'],
        'category' => array_key_exists('category', $body) ? $body['category'] : $existing['category'],
        'icon' => array_key_exists('icon', $body) ? $body['icon'] : $existing['icon'],
        'color' => array_key_exists('color', $body) ? $body['color'] : $existing['color'],
        'schedule_type' => array_key_exists('schedule_type', $body) ? $body['schedule_type'] : $existing['schedule_type'],
        'scheduled_days' => array_key_exists('scheduled_days', $body) ? $body['scheduled_days'] : $existing['scheduled_days'],
        'target_type' => array_key_exists('target_type', $body) ? $body['target_type'] : $existing['target_type'],
        'target_value' => array_key_exists('target_value', $body) ? $body['target_value'] : $existing['target_value'],
        'target_unit' => array_key_exists('target_unit', $body) ? $body['target_unit'] : $existing['target_unit'],
        'start_date' => array_key_exists('start_date', $body) ? $body['start_date'] : $existing['start_date'],
        'end_date' => array_key_exists('end_date', $body) ? $body['end_date'] : $existing['end_date'],
    ];

    $parsed = cy_validate_activity_input($merged);
    if (!$parsed['ok']) {
        $firstMsg = reset($parsed['errors']) ?: 'Invalid activity.';
        cy_json_error('VALIDATION_ERROR', (string)$firstMsg, 422, $parsed['errors']);
    }
    $v = $parsed['value'];

    $daysJson = $v['scheduled_days'] !== null ? json_encode($v['scheduled_days']) : null;
    $scheduleChanged =
        $v['schedule_type'] !== $existing['schedule_type'] ||
        json_encode($v['scheduled_days']) !== json_encode($existing['scheduled_days']);

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            'UPDATE activities
             SET name = ?, description = ?, category = ?, icon = ?, color = ?,
                 schedule_type = ?, scheduled_days = ?, target_type = ?, target_value = ?,
                 target_unit = ?, start_date = ?, end_date = ?
             WHERE id = ? AND user_id = ?'
        )->execute([
            $v['name'],
            $v['description'],
            $v['category'],
            $v['icon'],
            $v['color'],
            $v['schedule_type'],
            $daysJson,
            $v['target_type'],
            $v['target_value'],
            $v['target_unit'],
            $v['start_date'],
            $v['end_date'],
            $targetId,
            $userId,
        ]);

        if ($scheduleChanged) {
            $tz = cy_resolve_timezone($userId, isset($body['timezone']) ? (string)$body['timezone'] : null);
            $today = cy_today_in_timezone($tz);
            $yesterday = cy_add_days($today, -1);

            $openStmt = $pdo->prepare(
                'SELECT id, valid_from FROM activity_schedule_versions
                 WHERE activity_id = ? AND valid_to IS NULL
                 ORDER BY valid_from DESC LIMIT 1'
            );
            $openStmt->execute([$targetId]);
            $open = $openStmt->fetch();

            if ($open && substr((string)$open['valid_from'], 0, 10) >= $today) {
                $pdo->prepare(
                    'UPDATE activity_schedule_versions
                     SET schedule_type = ?, scheduled_days = ?
                     WHERE id = ?'
                )->execute([$v['schedule_type'], $daysJson, $open['id']]);
            } else {
                if ($open) {
                    $pdo->prepare('UPDATE activity_schedule_versions SET valid_to = ? WHERE id = ?')
                        ->execute([$yesterday, $open['id']]);
                }
                $pdo->prepare(
                    'INSERT INTO activity_schedule_versions
                     (id, activity_id, schedule_type, scheduled_days, valid_from, valid_to)
                     VALUES (?, ?, ?, ?, ?, NULL)'
                )->execute([cy_uuid(), $targetId, $v['schedule_type'], $daysJson, $today]);
            }
        }

        cy_log_event($userId, $targetId, 'edited');
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        cy_json_error('DB_ERROR', 'Failed to update activity: ' . $e->getMessage(), 500);
    }

    $stmt = $pdo->prepare('SELECT * FROM activities WHERE id = ? LIMIT 1');
    $stmt->execute([$targetId]);
    cy_json(['activity' => cy_format_activity($stmt->fetch())]);
}

// DELETE /api/activities.php?id=... -> permanent delete (cascades history)
if ($method === 'DELETE') {
    $body = cy_read_json(false);
    $targetId = $id !== '' ? $id : trim((string)($body['id'] ?? ''));
    if ($targetId === '') {
        cy_json_error('NOT_FOUND', 'Activity not found.', 404);
    }

    $stmt = $pdo->prepare('SELECT id, name FROM activities WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$targetId, $userId]);
    $row = $stmt->fetch();
    if (!$row) {
        cy_json_error('NOT_FOUND', 'The requested activity could not be found.', 404);
    }

    $pdo->prepare('DELETE FROM activities WHERE id = ? AND user_id = ?')->execute([$targetId, $userId]);
    cy_log_event($userId, null, 'deleted', null, ['deleted_activity_id' => $targetId, 'name' => $row['name']]);

    cy_json(['ok' => true, 'deleted_id' => $targetId]);
}

cy_json_error('METHOD_NOT_ALLOWED', 'Unsupported method.', 405);
