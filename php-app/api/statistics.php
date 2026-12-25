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

// Include archived activities so historical XP & achievements are preserved
$stmt = $pdo->prepare('SELECT * FROM activities WHERE user_id = ? AND deleted_at IS NULL ORDER BY created_at DESC');
$stmt->execute([$userId]);
$activities = array_map('cy_format_activity', $stmt->fetchAll());
$ids = array_column($activities, 'id');

$completionRows = [];
$versionsByActivity = [];

if (!empty($ids)) {
    $ph = cy_in_placeholders(count($ids));

    $cStmt = $pdo->prepare(
        "SELECT id, activity_id, completion_date, completed_at
         FROM activity_completions
         WHERE activity_id IN ($ph)
         ORDER BY completed_at DESC, completion_date DESC"
    );
    $cStmt->execute($ids);
    $completionRows = $cStmt->fetchAll();

    $vStmt = $pdo->prepare(
        "SELECT * FROM activity_schedule_versions WHERE activity_id IN ($ph) ORDER BY valid_from ASC, created_at ASC"
    );
    $vStmt->execute($ids);
    $versionsByActivity = cy_group_by_activity_id(array_map('cy_format_version', $vStmt->fetchAll()));
}

$completionsByActivity = cy_group_by_activity_id($completionRows);

$allStats = [];
$perActivity = [];
$activityMap = [];
$totalCompletions = 0;

foreach ($activities as $a) {
    $activityMap[$a['id']] = $a;
    $dates = array_map(
        static fn($c) => substr((string)$c['completion_date'], 0, 10),
        $completionsByActivity[$a['id']] ?? []
    );
    $versions = $versionsByActivity[$a['id']] ?? [];
    $stats = cy_calculate_streaks($a, $dates, $today, $versions);
    $totalCompletions += $stats['total_completions'];
    $allStats[] = $stats;

    if (empty($a['archived_at'])) {
        $perActivity[] = array_merge([
            'id' => $a['id'],
            'name' => $a['name'],
            'icon' => $a['icon'],
            'color' => $a['color'],
            'category' => $a['category'],
        ], $stats);
    }
}

$player = cy_player_progress($allStats);
$achievements = cy_build_achievements($allStats);

$recent = [];
foreach (array_slice($completionRows, 0, 8) as $c) {
    $a = $activityMap[$c['activity_id']] ?? null;
    $recent[] = [
        'id' => $c['id'],
        'activity_id' => $c['activity_id'],
        'name' => $a['name'] ?? 'Activity',
        'icon' => $a['icon'] ?? null,
        'completion_date' => substr((string)$c['completion_date'], 0, 10),
        'completed_at' => $c['completed_at'],
    ];
}

cy_json([
    'timezone' => $tz,
    'date' => $today,
    'totals' => [
        'activities' => count($perActivity),
        'completions' => $totalCompletions,
        'archived' => count($activityMap) - count($perActivity),
    ],
    'player' => $player,
    'achievements' => $achievements,
    'recent' => $recent,
    'activities' => $perActivity,
]);
