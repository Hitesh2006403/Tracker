<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (cy_method() !== 'GET') {
    cy_json_error('METHOD_NOT_ALLOWED', 'Unsupported method.', 405);
}

$userId = cy_require_auth();
$pdo = cy_db();

$tz = cy_resolve_timezone($userId, isset($_GET['timezone']) ? (string)$_GET['timezone'] : null);
$today = cy_today_in_timezone($tz);
$requestedDate = isset($_GET['date']) ? trim((string)$_GET['date']) : '';
$date = cy_is_valid_date_string($requestedDate) ? $requestedDate : $today;

$stmt = $pdo->prepare(
    'SELECT * FROM activities WHERE user_id = ? AND deleted_at IS NULL AND archived_at IS NULL ORDER BY created_at ASC'
);
$stmt->execute([$userId]);
$activities = array_map('cy_format_activity', $stmt->fetchAll());
$ids = array_column($activities, 'id');

$completionsByActivity = [];
$versionsByActivity = [];

if (!empty($ids)) {
    $ph = cy_in_placeholders(count($ids));

    $cStmt = $pdo->prepare("SELECT activity_id, completion_date FROM activity_completions WHERE activity_id IN ($ph)");
    $cStmt->execute($ids);
    $completionsByActivity = cy_group_by_activity_id($cStmt->fetchAll());

    $vStmt = $pdo->prepare(
        "SELECT * FROM activity_schedule_versions WHERE activity_id IN ($ph) ORDER BY valid_from ASC, created_at ASC"
    );
    $vStmt->execute($ids);
    $versionsByActivity = cy_group_by_activity_id(array_map('cy_format_version', $vStmt->fetchAll()));
}

$items = [];
$completed = 0;
$missed = 0;

foreach ($activities as $a) {
    $dates = array_map(
        static fn($c) => substr((string)$c['completion_date'], 0, 10),
        $completionsByActivity[$a['id']] ?? []
    );
    $versions = $versionsByActivity[$a['id']] ?? [];
    $eligible = cy_is_scheduled_with_versions($a, $date, $versions);
    $done = in_array($date, $dates, true);

    if (!$eligible && !$done) {
        continue;
    }

    $stats = cy_calculate_streaks($a, $dates, $today, $versions);
    $isMissed = $eligible && !$done && $date < $today;
    $isPending = $eligible && !$done && $date >= $today;

    if ($done) {
        $completed++;
    } elseif ($isMissed) {
        $missed++;
    }

    $items[] = array_merge($a, [
        'completed' => $done,
        'current_streak' => $stats['current_streak'],
        'longest_streak' => $stats['longest_streak'],
        'is_scheduled' => $eligible,
        'is_missed' => $isMissed,
        'is_pending' => $isPending,
    ]);
}

$scheduledCount = count($items);
$pending = max(0, $scheduledCount - $completed - $missed);

cy_json([
    'date' => $date,
    'today' => $today,
    'timezone' => $tz,
    'summary' => [
        'scheduled' => $scheduledCount,
        'completed' => $completed,
        'pending' => $pending,
        'missed' => $missed,
        'completion_rate' => $scheduledCount > 0 ? (int)round(($completed / $scheduledCount) * 100) : 0,
    ],
    'activities' => $items,
]);
