<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (cy_method() !== 'GET') {
    cy_json_error('METHOD_NOT_ALLOWED', 'Unsupported method.', 405);
}

$userId = cy_require_auth();
$pdo = cy_db();

const CY_MAX_CALENDAR_RANGE = 93;

$from = isset($_GET['from']) ? trim((string)$_GET['from']) : '';
$to = isset($_GET['to']) ? trim((string)$_GET['to']) : '';

if (!cy_is_valid_date_string($from) || !cy_is_valid_date_string($to)) {
    cy_json_error('INVALID_RANGE', 'from and to must be YYYY-MM-DD.', 422);
}
if ($to < $from) {
    cy_json_error('INVALID_RANGE', 'to cannot be before from.', 422);
}
$totalDays = cy_diff_days($from, $to);
if ($totalDays > CY_MAX_CALENDAR_RANGE) {
    cy_json_error('RANGE_TOO_LARGE', 'Max range is ' . CY_MAX_CALENDAR_RANGE . ' days.', 422);
}

$tz = cy_resolve_timezone($userId, isset($_GET['timezone']) ? (string)$_GET['timezone'] : null);
$today = cy_today_in_timezone($tz);

$stmt = $pdo->prepare('SELECT * FROM activities WHERE user_id = ? AND deleted_at IS NULL');
$stmt->execute([$userId]);
$activities = array_map('cy_format_activity', $stmt->fetchAll());
$ids = array_column($activities, 'id');

$versionsByActivity = [];
$completedKeys = [];

if (!empty($ids)) {
    $ph = cy_in_placeholders(count($ids));

    $vStmt = $pdo->prepare(
        "SELECT * FROM activity_schedule_versions WHERE activity_id IN ($ph) ORDER BY valid_from ASC, created_at ASC"
    );
    $vStmt->execute($ids);
    $versionsByActivity = cy_group_by_activity_id(array_map('cy_format_version', $vStmt->fetchAll()));

    $cParams = array_merge($ids, [$from, $to]);
    $cStmt = $pdo->prepare(
        "SELECT activity_id, completion_date FROM activity_completions
         WHERE activity_id IN ($ph) AND completion_date BETWEEN ? AND ?"
    );
    $cStmt->execute($cParams);
    foreach ($cStmt->fetchAll() as $row) {
        $completedKeys[$row['activity_id'] . ':' . substr((string)$row['completion_date'], 0, 10)] = true;
    }
}

$days = [];
for ($i = 0; $i <= $totalDays; $i++) {
    $date = cy_add_days($from, $i);
    $scheduled = 0;
    $completed = 0;
    foreach ($activities as $a) {
        if (!empty($a['archived_at']) && $date >= substr((string)$a['archived_at'], 0, 10)) {
            continue;
        }
        $versions = $versionsByActivity[$a['id']] ?? [];
        if (!cy_is_scheduled_with_versions($a, $date, $versions)) {
            continue;
        }
        $scheduled++;
        if (isset($completedKeys[$a['id'] . ':' . $date])) {
            $completed++;
        }
    }
    $pending = max(0, $scheduled - $completed);
    $missed = ($date < $today) ? $pending : 0;
    if ($scheduled === 0) {
        $status = 'empty';
    } elseif ($completed >= $scheduled) {
        $status = 'complete';
    } elseif ($completed > 0) {
        $status = 'partial';
    } elseif ($date < $today) {
        $status = 'missed';
    } else {
        $status = 'pending';
    }

    $days[] = [
        'date' => $date,
        'scheduled' => $scheduled,
        'completed' => $completed,
        'pending' => $pending,
        'missed' => $missed,
        'status' => $status,
    ];
}

cy_json([
    'from' => $from,
    'to' => $to,
    'today' => $today,
    'days' => $days,
]);
