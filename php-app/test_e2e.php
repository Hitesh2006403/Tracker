<?php
declare(strict_types=1);

/**
 * Choose Yourself — End-to-End Verification Script (CLI only)
 * Tests:
 *   1. Domain logic (dates, scheduling, streak engine, XP/levels, achievements, validation)
 *   2. MySQL connectivity & all 6 tables exist
 *   3. Full HTTP API lifecycle (auth, CSRF, signup, login, logout, preferences, CRUD,
 *      schedule versions, idempotent completion, undo, streak recalculation, dashboard,
 *      calendar, statistics, archive/restore, permanent delete, password reset)
 *   4. Cleans up ALL test data so tables remain completely EMPTY!
 *
 * Run: C:\xampp\php\php.exe test_e2e.php http://localhost/choose-yourself
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

$baseUrl = rtrim($argv[1] ?? 'http://localhost/choose-yourself', '/');
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/api/domain.php';

$passed = 0;
$failed = 0;

function ok(string $name, bool $cond, string $detail = ''): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] $name\n";
    } else {
        $failed++;
        echo "  [FAIL] $name" . ($detail ? " — $detail" : '') . "\n";
    }
}

echo "\n=== 1. Domain Logic Unit Tests ===\n";
ok('Valid date check', cy_is_valid_date_string('2026-02-28') && !cy_is_valid_date_string('2026-02-29'));
ok('ISO weekday Mon=1 Sun=7', cy_iso_weekday('2026-12-21') === 1 && cy_iso_weekday('2026-12-27') === 7);
ok('Diff days calculation', cy_diff_days('2026-12-01', '2026-12-10') === 9);

$dailyAct = ['schedule_type' => 'daily', 'start_date' => '2026-12-01', 'end_date' => null, 'scheduled_days' => null];
$streakTodayPending = cy_calculate_streaks($dailyAct, ['2026-12-01', '2026-12-02', '2026-12-03'], '2026-12-04');
ok('Today pending preserves streak', $streakTodayPending['current_streak'] === 3 && $streakTodayPending['longest_streak'] === 3);

$streakMissed = cy_calculate_streaks($dailyAct, ['2026-12-01', '2026-12-02', '2026-12-04'], '2026-12-04');
ok('Missed elapsed day breaks current streak', $streakMissed['current_streak'] === 1 && $streakMissed['longest_streak'] === 2);

$weekAct = ['schedule_type' => 'selected_days', 'start_date' => '2026-12-01', 'end_date' => null, 'scheduled_days' => [1, 3, 5]];
$weekStreak = cy_calculate_streaks($weekAct, ['2026-12-02', '2026-12-04', '2026-12-07'], '2026-12-07');
ok('Unscheduled rest days never break streak', $weekStreak['current_streak'] === 3 && $weekStreak['total_completions'] === 3);

$onceAct = ['schedule_type' => 'once', 'start_date' => '2026-12-10', 'end_date' => null, 'scheduled_days' => null];
ok('Once activity streak is 1 when done', cy_calculate_streaks($onceAct, ['2026-12-10'], '2026-12-12')['current_streak'] === 1);
ok('Once activity streak is 0 when undone', cy_calculate_streaks($onceAct, [], '2026-12-12')['current_streak'] === 0);

$prog = cy_player_progress([['total_completions' => 5, 'longest_streak' => 5, 'current_streak' => 5]]);
ok('XP & Level formula (100 XP = Lv.2)', $prog['xp'] === 100 && $prog['level'] === 2);

$progMilestone = cy_player_progress([['total_completions' => 7, 'longest_streak' => 7, 'current_streak' => 7]]);
ok('7-day milestone grants +100 bonus XP', $progMilestone['xp'] === 240 && $progMilestone['milestoneXp'] === 100);

$badVal = cy_validate_activity_input(['name' => '   ', 'schedule_type' => 'daily', 'start_date' => '2026-12-01']);
ok('Validation rejects empty name', !$badVal['ok'] && isset($badVal['errors']['name']));

$badDays = cy_validate_activity_input(['name' => 'Gym', 'schedule_type' => 'selected_days', 'scheduled_days' => [], 'start_date' => '2026-12-01']);
ok('Validation rejects selected_days without weekdays', !$badDays['ok'] && isset($badDays['errors']['scheduled_days']));

echo "\n=== 2. MySQL Database & Schema Tests ===\n";
$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', CY_DB_HOST, CY_DB_PORT, CY_DB_NAME, CY_DB_CHARSET);
try {
    $pdo = new PDO($dsn, CY_DB_USER, CY_DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    ok('MySQL connected to ' . CY_DB_NAME, true);
} catch (Throwable $e) {
    ok('MySQL connected to ' . CY_DB_NAME, false, $e->getMessage());
    exit(1);
}

$expectedTables = ['users', 'profiles', 'activities', 'activity_schedule_versions', 'activity_completions', 'activity_events'];
$actualTables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
foreach ($expectedTables as $t) {
    ok("Table `$t` exists", in_array($t, $actualTables, true));
}

echo "\n=== 3. HTTP End-to-End API Tests ($baseUrl) ===\n";
$cookieFile = tempnam(sys_get_temp_dir(), 'cy_e2e_');
$csrf = '';

function http_req(string $method, string $url, ?array $body = null, bool $useCsrf = true): array
{
    global $cookieFile, $csrf;
    $ch = curl_init($url);
    $headers = ['Accept: application/json'];
    if ($body !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    if ($useCsrf && $csrf !== '' && in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        $headers[] = 'X-CSRF-Token: ' . $csrf;
    }
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_TIMEOUT => 15,
    ]);
    $raw = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return [
        'code' => $code,
        'raw' => (string)$raw,
        'json' => json_decode((string)$raw, true),
        'error' => $err,
    ];
}

$testEmail = 'e2e_verify_' . bin2hex(random_bytes(4)) . '@example.com';
$testPass = 'SecretPass123!';
$testUserId = null;

try {
    // Check HTML pages return 200
    foreach (['index.php', 'login.php', 'signup.php'] as $pg) {
        $r = http_req('GET', "$baseUrl/$pg", null, false);
        ok("GET /$pg returns 200", $r['code'] === 200 && strlen($r['raw']) > 200, "HTTP {$r['code']}");
    }

    // Unauthenticated API blocked
    $unauth = http_req('GET', "$baseUrl/api/dashboard.php", null, false);
    ok('Unauthenticated dashboard returns 401', $unauth['code'] === 401, "HTTP {$unauth['code']}");

    // Bootstrap CSRF token
    $me = http_req('GET', "$baseUrl/api/auth.php?action=me", null, false);
    ok('GET /api/auth.php?action=me returns CSRF', $me['code'] === 200 && !empty($me['json']['csrf']), "HTTP {$me['code']}");
    $csrf = (string)($me['json']['csrf'] ?? '');

    // CSRF rejection check
    $badCsrf = http_req('POST', "$baseUrl/api/auth.php", ['action' => 'login', 'email' => $testEmail, 'password' => $testPass], false);
    ok('Missing CSRF token returns 403', $badCsrf['code'] === 403, "HTTP {$badCsrf['code']}");

    // Signup
    $signup = http_req('POST', "$baseUrl/api/auth.php", [
        'action' => 'signup',
        'email' => $testEmail,
        'password' => $testPass,
        'timezone' => 'Asia/Kolkata',
    ]);
    ok('Signup creates user & session', $signup['code'] === 201 && !empty($signup['json']['user']['id']), $signup['raw']);
    $testUserId = $signup['json']['user']['id'] ?? null;
    if (!empty($signup['json']['csrf'])) $csrf = $signup['json']['csrf'];

    // Duplicate signup rejected
    $dupSignup = http_req('POST', "$baseUrl/api/auth.php", ['action' => 'signup', 'email' => $testEmail, 'password' => $testPass]);
    ok('Duplicate email signup returns 409', $dupSignup['code'] === 409, "HTTP {$dupSignup['code']}");

    // Protected PHP pages return 200 when logged in
    foreach (['dashboard.php', 'activities.php', 'calendar.php', 'statistics.php', 'settings.php'] as $pg) {
        $r = http_req('GET', "$baseUrl/$pg", null, false);
        ok("Authenticated GET /$pg returns 200", $r['code'] === 200 && stripos($r['raw'], 'Choose Yourself') !== false, "HTTP {$r['code']}");
    }

    // Preferences update
    $pref = http_req('PATCH', "$baseUrl/api/preferences.php", ['theme' => 'dark', 'timezone' => 'UTC', 'reduced_motion' => true]);
    ok('Preferences update persists', $pref['code'] === 200 && $pref['json']['theme'] === 'dark' && $pref['json']['reduced_motion'] === true, $pref['raw']);

    // Create activity (start 2 days ago so we can test 3-day streak)
    $today = gmdate('Y-m-d');
    $d1 = cy_add_days($today, -2);
    $d2 = cy_add_days($today, -1);

    $create = http_req('POST', "$baseUrl/api/activities.php", [
        'name' => 'Morning Run E2E',
        'schedule_type' => 'daily',
        'start_date' => $d1,
        'target_type' => 'duration',
        'target_value' => 30,
        'target_unit' => 'min',
        'icon' => 'run',
    ]);
    ok('Create activity returns 201', $create['code'] === 201 && !empty($create['json']['activity']['id']), $create['raw']);
    $actId = $create['json']['activity']['id'] ?? '';

    // Detail page works
    $detailPg = http_req('GET', "$baseUrl/activity.php?id=" . urlencode($actId), null, false);
    ok('Activity detail page returns 200', $detailPg['code'] === 200, "HTTP {$detailPg['code']}");

    // Complete 3 consecutive days & verify idempotency
    $c1 = http_req('PUT', "$baseUrl/api/completions.php", ['activity_id' => $actId, 'date' => $d1, 'timezone' => 'UTC']);
    $c2 = http_req('PUT', "$baseUrl/api/completions.php", ['activity_id' => $actId, 'date' => $d2, 'timezone' => 'UTC']);
    $c3 = http_req('PUT', "$baseUrl/api/completions.php", ['activity_id' => $actId, 'date' => $today, 'timezone' => 'UTC']);
    $c3dup = http_req('PUT', "$baseUrl/api/completions.php", ['activity_id' => $actId, 'date' => $today, 'timezone' => 'UTC']);
    ok('3-day streak calculated accurately', $c3['code'] === 200 && ($c3['json']['current_streak'] ?? 0) === 3, $c3['raw']);
    ok('Duplicate PUT completion is idempotent', $c3dup['code'] === 200 && !empty($c3dup['json']['deduped']), $c3dup['raw']);

    // Dashboard check
    $dash = http_req('GET', "$baseUrl/api/dashboard.php?date=$today&timezone=UTC");
    ok('Dashboard shows 1/1 completed (100%)', $dash['code'] === 200 && ($dash['json']['summary']['completed'] ?? 0) === 1 && ($dash['json']['summary']['completion_rate'] ?? 0) === 100, $dash['raw']);

    // Statistics check (3 * 20 = 60 XP)
    $stats = http_req('GET', "$baseUrl/api/statistics.php?timezone=UTC");
    ok('Statistics computes 60 XP & First Step unlocked', $stats['code'] === 200 && ($stats['json']['player']['xp'] ?? 0) === 60 && ($stats['json']['achievements'][0]['unlocked'] ?? false) === true, $stats['raw']);

    // Calendar range check
    $cal = http_req('GET', "$baseUrl/api/calendar.php?from=$d1&to=$today&timezone=UTC");
    ok('Calendar returns 3 complete days', $cal['code'] === 200 && count($cal['json']['days'] ?? []) === 3 && ($cal['json']['days'][2]['status'] ?? '') === 'complete', $cal['raw']);

    // Undo today's completion -> streak drops to 2 (today pending preserves prior 2!) and XP drops to 40
    $undo = http_req('DELETE', "$baseUrl/api/completions.php?activity_id=$actId&date=$today&timezone=UTC");
    ok('Undo recalculates streak to 2', $undo['code'] === 200 && ($undo['json']['current_streak'] ?? 0) === 2, $undo['raw']);
    $stats2 = http_req('GET', "$baseUrl/api/statistics.php?timezone=UTC");
    ok('Undo removes XP (60 -> 40)', $stats2['code'] === 200 && ($stats2['json']['player']['xp'] ?? 0) === 40, $stats2['raw']);

    // Edit schedule -> creates new schedule version
    $patch = http_req('PATCH', "$baseUrl/api/activities.php?id=$actId", ['name' => 'Morning Run Updated', 'schedule_type' => 'selected_days', 'scheduled_days' => [1, 3, 5], 'timezone' => 'UTC']);
    ok('Patch updates activity & schedule', $patch['code'] === 200 && $patch['json']['activity']['name'] === 'Morning Run Updated', $patch['raw']);
    $vCount = (int)$pdo->query("SELECT COUNT(*) FROM activity_schedule_versions WHERE activity_id = " . $pdo->quote($actId))->fetchColumn();
    ok('Schedule change preserves version history (2 versions)', $vCount === 2, "Found $vCount versions");

    // Archive & Restore
    $arch = http_req('POST', "$baseUrl/api/activities.php", ['id' => $actId, 'action' => 'archive']);
    ok('Archive sets archived_at', $arch['code'] === 200 && !empty($arch['json']['activity']['archived_at']), $arch['raw']);
    $rest = http_req('POST', "$baseUrl/api/activities.php", ['id' => $actId, 'action' => 'restore']);
    ok('Restore clears archived_at', $rest['code'] === 200 && empty($rest['json']['activity']['archived_at']), $rest['raw']);

    // Delete permanently
    $del = http_req('DELETE', "$baseUrl/api/activities.php?id=$actId");
    ok('Permanent delete succeeds', $del['code'] === 200 && !empty($del['json']['ok']), $del['raw']);

    // Password reset local flow
    $resetReq = http_req('POST', "$baseUrl/api/auth.php", ['action' => 'reset_request', 'email' => $testEmail]);
    $resetUrl = (string)($resetReq['json']['reset_url'] ?? '');
    parse_str((string)parse_url($resetUrl, PHP_URL_QUERY), $qParams);
    $token = (string)($qParams['token'] ?? '');
    ok('Reset request generates local token URL', $resetReq['code'] === 200 && $token !== '', $resetReq['raw']);

    $resetConf = http_req('POST', "$baseUrl/api/auth.php", ['action' => 'reset_confirm', 'token' => $token, 'password' => 'NewPass456!']);
    ok('Reset confirm updates password', $resetConf['code'] === 200 && !empty($resetConf['json']['ok']), $resetConf['raw']);

    // Logout & re-login with new password
    $logout = http_req('POST', "$baseUrl/api/auth.php", ['action' => 'logout']);
    ok('Logout succeeds', $logout['code'] === 200, $logout['raw']);
    $me2 = http_req('GET', "$baseUrl/api/auth.php?action=me", null, false);
    $csrf = (string)($me2['json']['csrf'] ?? '');
    $relogin = http_req('POST', "$baseUrl/api/auth.php", ['action' => 'login', 'email' => $testEmail, 'password' => 'NewPass456!']);
    ok('Re-login with new password succeeds', $relogin['code'] === 200, $relogin['raw']);
} finally {
    // Always wipe test user (ON DELETE CASCADE removes profile, activities, versions, completions, events!)
    if ($testUserId) {
        $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$testUserId]);
    }
    @unlink($cookieFile);
}

echo "\n=== 4. Verify Database Is Completely Clean (Zero Demo/Test Data) ===\n";
foreach ($expectedTables as $t) {
    $count = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    ok("Table `$t` is empty (0 rows)", $count === 0, "Found $count rows");
}

echo "\n========================================\n";
echo "RESULT: $passed PASSED, $failed FAILED\n";
echo "========================================\n";
exit($failed === 0 ? 0 : 1);
