<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$method = cy_method();
$userId = cy_require_auth();
$pdo = cy_db();

$activityId = isset($_GET['activity_id']) ? trim((string)$_GET['activity_id']) : '';
$date = isset($_GET['date']) ? trim((string)$_GET['date']) : '';

function cy_build_activity_stats(PDO $pdo, array $activity, string $activityId, string $today): array
{
    $cStmt = $pdo->prepare('SELECT completion_date FROM activity_completions WHERE activity_id = ?');
    $cStmt->execute([$activityId]);
    $dates = array_map(static fn($r) => substr((string)$r['completion_date'], 0, 10), $cStmt->fetchAll());

    $vStmt = $pdo->prepare('SELECT * FROM activity_schedule_versions WHERE activity_id = ? ORDER BY valid_from ASC, created_at ASC');
    $vStmt->execute([$activityId]);
    $versions = array_map('cy_format_version', $vStmt->fetchAll());

    return cy_calculate_streaks($activity, $dates, $today, $versions);
}

// GET /api/completions.php?activity_id=...
if ($method === 'GET') {
    if ($activityId === '') {
        cy_json_error('INVALID_ID', 'activity_id is required.', 422);
    }
    $chk = $pdo->prepare('SELECT id FROM activities WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
    $chk->execute([$activityId, $userId]);
    if (!$chk->fetch()) {
        cy_json_error('NOT_FOUND', 'The requested activity could not be found.', 404);
    }

    $stmt = $pdo->prepare(
        'SELECT id, activity_id, completion_date, completed_at, actual_value, notes, created_at, updated_at
         FROM activity_completions
         WHERE activity_id = ?
         ORDER BY completion_date DESC'
    );
    $stmt->execute([$activityId]);
    cy_json(['completions' => $stmt->fetchAll()]);
}

cy_verify_csrf();
$body = cy_read_json(false);
$activityId = $activityId !== '' ? $activityId : trim((string)($body['activity_id'] ?? ''));
$date = $date !== '' ? $date : trim((string)($body['date'] ?? ''));

if ($activityId === '') {
    cy_json_error('INVALID_ID', 'activity_id is required.', 422);
}
if (!cy_is_valid_date_string($date)) {
    cy_json_error('INVALID_DATE', 'Date must be YYYY-MM-DD.', 422);
}

$actStmt = $pdo->prepare('SELECT * FROM activities WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1');
$actStmt->execute([$activityId, $userId]);
$actRow = $actStmt->fetch();
if (!$actRow) {
    cy_json_error('NOT_FOUND', 'The requested activity could not be found.', 404);
}
$activity = cy_format_activity($actRow);
$tz = cy_resolve_timezone($userId, isset($_GET['timezone']) ? (string)$_GET['timezone'] : ($body['timezone'] ?? null));
$today = cy_today_in_timezone($tz);

// PUT / POST -> Idempotent completion
if ($method === 'PUT' || $method === 'POST') {
    if (!empty($activity['archived_at'])) {
        cy_json_error('ARCHIVED', 'Archived activities cannot be completed. Restore first.', 422);
    }

    $vStmt = $pdo->prepare('SELECT * FROM activity_schedule_versions WHERE activity_id = ? ORDER BY valid_from ASC, created_at ASC');
    $vStmt->execute([$activityId]);
    $versions = array_map('cy_format_version', $vStmt->fetchAll());

    if (!cy_is_scheduled_with_versions($activity, $date, $versions)) {
        cy_json_error('NOT_SCHEDULED', 'Activity is not scheduled for this date.', 422);
    }

    $actualValue = null;
    if (isset($body['actual_value']) && $body['actual_value'] !== null && $body['actual_value'] !== '') {
        if (!is_numeric($body['actual_value']) || (float)$body['actual_value'] < 0 || !is_finite((float)$body['actual_value'])) {
            cy_json_error('INVALID_VALUE', 'actual_value must be a non-negative number.', 422);
        }
        $actualValue = (float)$body['actual_value'];
    }
    $notes = isset($body['notes']) && $body['notes'] !== '' ? mb_substr((string)$body['notes'], 0, CY_LIMITS['notesMax']) : null;

    $existStmt = $pdo->prepare('SELECT * FROM activity_completions WHERE activity_id = ? AND completion_date = ? LIMIT 1');
    $existStmt->execute([$activityId, $date]);
    $existing = $existStmt->fetch();

    if ($existing) {
        $stats = cy_build_activity_stats($pdo, $activity, $activityId, $today);
        cy_json(array_merge([
            'activity_id' => $activityId,
            'completion_date' => $date,
            'completed' => true,
            'deduped' => true,
            'completion' => $existing,
        ], $stats));
    }

    $newId = cy_uuid();
    try {
        $pdo->prepare(
            'INSERT INTO activity_completions (id, activity_id, completion_date, completed_at, actual_value, notes)
             VALUES (?, ?, ?, NOW(), ?, ?)'
        )->execute([$newId, $activityId, $date, $actualValue, $notes]);
        cy_log_event($userId, $activityId, 'completed', $date);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] === 1062) {
            // Concurrent duplicate retry -> idempotent success
            $stats = cy_build_activity_stats($pdo, $activity, $activityId, $today);
            cy_json(array_merge([
                'activity_id' => $activityId,
                'completion_date' => $date,
                'completed' => true,
                'deduped' => true,
            ], $stats));
        }
        cy_json_error('DB_ERROR', 'Failed to record completion: ' . $e->getMessage(), 500);
    }

    $createdStmt = $pdo->prepare('SELECT * FROM activity_completions WHERE id = ? LIMIT 1');
    $createdStmt->execute([$newId]);
    $created = $createdStmt->fetch();
    $stats = cy_build_activity_stats($pdo, $activity, $activityId, $today);

    cy_json(array_merge([
        'activity_id' => $activityId,
        'completion_date' => $date,
        'completed' => true,
        'deduped' => false,
        'completion' => $created,
    ], $stats));
}

// DELETE -> Undo completion
if ($method === 'DELETE') {
    $del = $pdo->prepare('DELETE FROM activity_completions WHERE activity_id = ? AND completion_date = ?');
    $del->execute([$activityId, $date]);
    if ($del->rowCount() > 0) {
        cy_log_event($userId, $activityId, 'undone', $date);
    }
    $stats = cy_build_activity_stats($pdo, $activity, $activityId, $today);
    cy_json(array_merge([
        'activity_id' => $activityId,
        'completion_date' => $date,
        'completed' => false,
    ], $stats));
}

cy_json_error('METHOD_NOT_ALLOWED', 'Unsupported method.', 405);
