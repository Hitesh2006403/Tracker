<?php
declare(strict_types=1);

// Choose Yourself — Shared Domain Engine (PHP port of utils/{dates,scheduling,streak,progression,validation}.ts)

const CY_XP_PER_COMPLETION = 20;
const CY_MILESTONES = [7, 30, 100];
const CY_STREAK_MILESTONES = [
    ['days' => 7, 'bonus' => 100],
    ['days' => 30, 'bonus' => 400],
    ['days' => 100, 'bonus' => 1500],
];

const CY_LIMITS = [
    'nameMax' => 120,
    'descriptionMax' => 2000,
    'categoryMax' => 80,
    'iconMax' => 64,
    'colorMax' => 32,
    'unitMax' => 32,
    'notesMax' => 2000,
];

function cy_is_valid_date_string($s): bool
{
    if (!is_string($s) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) {
        return false;
    }
    $parts = explode('-', $s);
    return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
}

function cy_is_valid_timezone($tz): bool
{
    if (!is_string($tz) || $tz === '') {
        return false;
    }
    try {
        new DateTimeZone($tz);
        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function cy_today_in_timezone(string $tz): string
{
    try {
        $zone = new DateTimeZone(cy_is_valid_timezone($tz) ? $tz : 'UTC');
        return (new DateTimeImmutable('now', $zone))->format('Y-m-d');
    } catch (Throwable $e) {
        return gmdate('Y-m-d');
    }
}

function cy_add_days(string $dateStr, int $days): string
{
    $dt = new DateTimeImmutable($dateStr . ' 00:00:00', new DateTimeZone('UTC'));
    $modifier = ($days >= 0 ? '+' : '') . $days . ' days';
    return $dt->modify($modifier)->format('Y-m-d');
}

function cy_diff_days(string $from, string $to): int
{
    $a = new DateTimeImmutable($from . ' 00:00:00', new DateTimeZone('UTC'));
    $b = new DateTimeImmutable($to . ' 00:00:00', new DateTimeZone('UTC'));
    $diff = $a->diff($b);
    return $diff->invert ? -(int)$diff->days : (int)$diff->days;
}

/** ISO weekday 1=Mon..7=Sun */
function cy_iso_weekday(string $dateStr): int
{
    $dt = new DateTimeImmutable($dateStr . ' 00:00:00', new DateTimeZone('UTC'));
    return (int)$dt->format('N');
}

function cy_schedule_for_date(array $versions, string $date): ?array
{
    if (empty($versions)) {
        return null;
    }
    usort($versions, static function (array $a, array $b): int {
        $cmp = strcmp((string)$a['valid_from'], (string)$b['valid_from']);
        if ($cmp !== 0) {
            return $cmp;
        }
        return strcmp((string)($a['created_at'] ?? ''), (string)($b['created_at'] ?? ''));
    });

    $exact = null;
    $fallback = null;
    foreach ($versions as $v) {
        $from = substr((string)$v['valid_from'], 0, 10);
        $to = !empty($v['valid_to']) ? substr((string)$v['valid_to'], 0, 10) : null;
        if ($from <= $date && ($to === null || $date <= $to)) {
            $exact = $v; // keep latest matching version if multiple share valid_from
        } elseif ($from <= $date) {
            $fallback = $v;
        }
    }
    return $exact ?? $fallback;
}

function cy_is_scheduled_on(array $activity, string $date, ?array $override = null): bool
{
    $start = substr((string)$activity['start_date'], 0, 10);
    $end = !empty($activity['end_date']) ? substr((string)$activity['end_date'], 0, 10) : null;
    if ($date < $start) {
        return false;
    }
    if ($end !== null && $date > $end) {
        return false;
    }

    $st = $override['schedule_type'] ?? $activity['schedule_type'];
    $days = array_key_exists('scheduled_days', $override ?? [])
        ? $override['scheduled_days']
        : ($activity['scheduled_days'] ?? null);

    if ($st === 'daily') {
        return true;
    }
    if ($st === 'once') {
        return $date === $start;
    }
    if ($st === 'selected_days') {
        if (!is_array($days) || empty($days)) {
            return false;
        }
        $iso = cy_iso_weekday($date);
        return in_array($iso, array_map('intval', $days), true);
    }
    return false;
}

function cy_is_scheduled_with_versions(array $activity, string $date, array $versions): bool
{
    if (empty($versions)) {
        return cy_is_scheduled_on($activity, $date, null);
    }
    $sv = cy_schedule_for_date($versions, $date);
    $override = $sv ? [
        'schedule_type' => $sv['schedule_type'],
        'scheduled_days' => $sv['scheduled_days'],
    ] : null;
    return cy_is_scheduled_on($activity, $date, $override);
}

function cy_get_scheduled_occurrences(array $activity, string $from, string $to, array $versions = []): array
{
    if ($to < $from) {
        return [];
    }
    $total = cy_diff_days($from, $to);
    $capped = min($total, 366 * 3);
    $out = [];
    for ($i = 0; $i <= $capped; $i++) {
        $d = cy_add_days($from, $i);
        if (cy_is_scheduled_with_versions($activity, $d, $versions)) {
            $out[] = $d;
        }
    }
    return $out;
}

function cy_calculate_streaks(array $activity, array $completionDates, string $today, array $versions = []): array
{
    $normalized = [];
    foreach ($completionDates as $d) {
        $short = substr((string)$d, 0, 10);
        if ($short !== '') {
            $normalized[$short] = true;
        }
    }
    $unique = array_keys($normalized);
    sort($unique);

    $start = substr((string)$activity['start_date'], 0, 10);

    // Current streak
    if ($activity['schedule_type'] === 'once' && empty($versions)) {
        $current = isset($normalized[$start]) ? 1 : 0;
    } else {
        $occurrences = cy_get_scheduled_occurrences($activity, $start, $today, $versions);
        $current = 0;
        for ($i = count($occurrences) - 1; $i >= 0; $i--) {
            $date = $occurrences[$i];
            if (isset($normalized[$date])) {
                $current++;
                continue;
            }
            if ($date === $today) {
                // Today pending does not break streak
                continue;
            }
            break;
        }
    }

    // Longest streak
    $occurrencesAll = cy_get_scheduled_occurrences($activity, $start, $today, $versions);
    $best = 0;
    $run = 0;
    foreach ($occurrencesAll as $date) {
        if ($date > $today) {
            break;
        }
        if (isset($normalized[$date])) {
            $run++;
            if ($run > $best) {
                $best = $run;
            }
        } elseif ($date === $today) {
            continue;
        } else {
            $run = 0;
        }
    }

    return [
        'current_streak' => $current,
        'longest_streak' => $best,
        'total_completions' => count($unique),
        'last_completed_date' => count($unique) > 0 ? $unique[count($unique) - 1] : null,
    ];
}

function cy_xp_for_level(int $level): int
{
    if ($level <= 1) {
        return 0;
    }
    return 100 * (($level - 1) ** 2);
}

function cy_level_for_xp(int $xp): int
{
    if ($xp <= 0) {
        return 1;
    }
    return (int)floor(sqrt($xp / 100)) + 1;
}

function cy_rank_for_level(int $level): array
{
    $ranks = [
        ['minLevel' => 1, 'name' => 'Initiate'],
        ['minLevel' => 3, 'name' => 'Wayfinder'],
        ['minLevel' => 5, 'name' => 'Sentinel'],
        ['minLevel' => 8, 'name' => 'Vanguard'],
        ['minLevel' => 12, 'name' => 'Ascendant'],
        ['minLevel' => 17, 'name' => 'Architect'],
        ['minLevel' => 25, 'name' => 'Transcendent'],
    ];
    $tier = 0;
    foreach ($ranks as $idx => $rank) {
        if ($level >= $rank['minLevel']) {
            $tier = $idx;
        }
    }
    return ['name' => $ranks[$tier]['name'], 'tier' => $tier];
}

function cy_player_progress(array $allStats): array
{
    $totalCompletions = 0;
    $milestoneXp = 0;
    foreach ($allStats as $s) {
        $totalCompletions += max(0, (int)($s['total_completions'] ?? 0));
        $longest = (int)($s['longest_streak'] ?? 0);
        foreach (CY_STREAK_MILESTONES as $m) {
            if ($longest >= $m['days']) {
                $milestoneXp += $m['bonus'];
            }
        }
    }

    $completionXp = $totalCompletions * CY_XP_PER_COMPLETION;
    $xp = $completionXp + $milestoneXp;
    $level = cy_level_for_xp($xp);
    $rank = cy_rank_for_level($level);
    $currentLevelXp = cy_xp_for_level($level);
    $nextLevelXp = cy_xp_for_level($level + 1);
    $xpIntoLevel = max(0, $xp - $currentLevelXp);
    $xpForNextLevel = max(1, $nextLevelXp - $currentLevelXp);
    $progressPercent = min(100, (int)round(($xpIntoLevel / $xpForNextLevel) * 100));

    return [
        'xp' => $xp,
        'level' => $level,
        'rank' => $rank['name'],
        'rankTier' => $rank['tier'],
        'xpIntoLevel' => $xpIntoLevel,
        'xpForNextLevel' => $xpForNextLevel,
        'xpToNextLevel' => max(0, $nextLevelXp - $xp),
        'progressPercent' => $progressPercent,
        'nextLevelXp' => $nextLevelXp,
        'completionXp' => $completionXp,
        'milestoneXp' => $milestoneXp,
        'totalCompletions' => $totalCompletions,
        'activityCount' => count($allStats),
    ];
}

function cy_build_achievements(array $allStats): array
{
    $totalCompletions = 0;
    $bestStreak = 0;
    $activeStreaks = 0;
    foreach ($allStats as $s) {
        $totalCompletions += max(0, (int)($s['total_completions'] ?? 0));
        $bestStreak = max($bestStreak, (int)($s['longest_streak'] ?? 0));
        if ((int)($s['current_streak'] ?? 0) > 0) {
            $activeStreaks++;
        }
    }
    $activityCount = count($allStats);

    $defs = [
        ['id' => 'first-step', 'title' => 'First Step', 'description' => 'Complete your first quest.', 'icon' => '◈', 'goal' => 1, 'val' => $totalCompletions],
        ['id' => 'momentum', 'title' => 'Momentum', 'description' => 'Reach a 7-day streak on any quest.', 'icon' => '⟁', 'goal' => 7, 'val' => $bestStreak],
        ['id' => 'dedicated', 'title' => 'Dedicated', 'description' => 'Reach a 30-day streak.', 'icon' => '✦', 'goal' => 30, 'val' => $bestStreak],
        ['id' => 'centurion', 'title' => 'Centurion', 'description' => 'Reach a 100-day streak.', 'icon' => '✧', 'goal' => 100, 'val' => $bestStreak],
        ['id' => 'constellation', 'title' => 'Constellation', 'description' => 'Keep 3 active streaks at once.', 'icon' => '❖', 'goal' => 3, 'val' => $activeStreaks],
        ['id' => 'explorer', 'title' => 'Explorer', 'description' => 'Create 5 quests of your own.', 'icon' => '⌁', 'goal' => 5, 'val' => $activityCount],
        ['id' => 'veteran', 'title' => 'Veteran', 'description' => 'Log 100 total completions.', 'icon' => '⬢', 'goal' => 100, 'val' => $totalCompletions],
    ];

    $out = [];
    foreach ($defs as $d) {
        $out[] = [
            'id' => $d['id'],
            'title' => $d['title'],
            'description' => $d['description'],
            'icon' => $d['icon'],
            'goal' => $d['goal'],
            'progress' => min($d['val'], $d['goal']),
            'unlocked' => $d['val'] >= $d['goal'],
        ];
    }
    return $out;
}

function cy_validate_activity_input(array $input): array
{
    $errors = [];

    $name = isset($input['name']) && is_string($input['name']) ? trim($input['name']) : '';
    if ($name === '') {
        $errors['name'] = 'Activity name is required.';
    } elseif (mb_strlen($name) > CY_LIMITS['nameMax']) {
        $errors['name'] = 'Name must be ' . CY_LIMITS['nameMax'] . ' characters or fewer.';
    }

    $description = (!isset($input['description']) || $input['description'] === null || $input['description'] === '')
        ? null
        : (string)$input['description'];
    if ($description !== null && mb_strlen($description) > CY_LIMITS['descriptionMax']) {
        $errors['description'] = 'Description is too long.';
    }

    $categoryRaw = (!isset($input['category']) || $input['category'] === null || $input['category'] === '')
        ? null
        : trim((string)$input['category']);
    $category = $categoryRaw === '' ? null : $categoryRaw;
    if ($category !== null && mb_strlen($category) > CY_LIMITS['categoryMax']) {
        $errors['category'] = 'Category is too long.';
    }

    $icon = (!isset($input['icon']) || $input['icon'] === null || $input['icon'] === '')
        ? null
        : mb_substr(trim((string)$input['icon']), 0, CY_LIMITS['iconMax']);

    $color = (!isset($input['color']) || $input['color'] === null || $input['color'] === '')
        ? null
        : mb_substr(trim((string)$input['color']), 0, CY_LIMITS['colorMax']);
    if ($color !== null && !preg_match('/^(#[0-9a-fA-F]{3,8}|[a-z]+(-[a-z0-9]+)*)$/', $color)) {
        $errors['color'] = 'Color must be a valid color name or hex value.';
    }

    $scheduleType = isset($input['schedule_type']) ? (string)$input['schedule_type'] : '';
    if (!in_array($scheduleType, ['daily', 'selected_days', 'once'], true)) {
        $errors['schedule_type'] = 'Schedule must be daily, selected_days, or once.';
    }

    $scheduledDays = null;
    if ($scheduleType === 'selected_days') {
        $raw = $input['scheduled_days'] ?? null;
        if (!is_array($raw) || count($raw) === 0) {
            $errors['scheduled_days'] = 'Choose at least one weekday.';
        } else {
            $days = [];
            foreach ($raw as $v) {
                if (is_numeric($v)) {
                    $n = (int)$v;
                    if ($n >= 1 && $n <= 7 && (string)$n === (string)(int)$v) {
                        $days[$n] = $n;
                    }
                }
            }
            if (empty($days)) {
                $errors['scheduled_days'] = 'Weekdays must be numbers 1 (Mon) through 7 (Sun).';
            } else {
                ksort($days);
                $scheduledDays = array_values($days);
            }
        }
    }

    $targetType = isset($input['target_type']) && $input['target_type'] !== null && $input['target_type'] !== ''
        ? (string)$input['target_type']
        : 'none';
    if (!in_array($targetType, ['none', 'duration', 'quantity'], true)) {
        $errors['target_type'] = 'Invalid target type.';
    }

    $targetValue = null;
    if (isset($input['target_value']) && $input['target_value'] !== null && $input['target_value'] !== '') {
        if (!is_numeric($input['target_value']) || (float)$input['target_value'] <= 0 || !is_finite((float)$input['target_value'])) {
            $errors['target_value'] = 'Target value must be a positive number.';
        } else {
            $targetValue = (float)$input['target_value'];
        }
    }

    $targetUnit = (!isset($input['target_unit']) || $input['target_unit'] === null || $input['target_unit'] === '')
        ? null
        : mb_substr(trim((string)$input['target_unit']), 0, CY_LIMITS['unitMax']);

    $startDate = isset($input['start_date']) && is_string($input['start_date']) ? substr($input['start_date'], 0, 10) : '';
    $occurrenceDate = isset($input['occurrence_date']) && is_string($input['occurrence_date']) && $input['occurrence_date'] !== ''
        ? substr($input['occurrence_date'], 0, 10)
        : null;
    $effectiveStart = $scheduleType === 'once' ? ($occurrenceDate ?: $startDate) : $startDate;
    if (!cy_is_valid_date_string($effectiveStart)) {
        $errors['start_date'] = 'Start date must be YYYY-MM-DD.';
    }

    $endDate = null;
    if (isset($input['end_date']) && $input['end_date'] !== null && $input['end_date'] !== '') {
        $ed = is_string($input['end_date']) ? substr($input['end_date'], 0, 10) : '';
        if (!cy_is_valid_date_string($ed)) {
            $errors['end_date'] = 'End date must be YYYY-MM-DD.';
        } else {
            $endDate = $ed;
        }
    }
    if ($endDate !== null && cy_is_valid_date_string($effectiveStart) && $endDate < $effectiveStart) {
        $errors['end_date'] = 'End date cannot be before start date.';
    }

    if (!empty($errors)) {
        return ['ok' => false, 'errors' => $errors];
    }

    return [
        'ok' => true,
        'value' => [
            'name' => $name,
            'description' => $description,
            'category' => $category,
            'icon' => $icon,
            'color' => $color,
            'schedule_type' => $scheduleType,
            'scheduled_days' => $scheduledDays,
            'target_type' => $targetType,
            'target_value' => $targetValue,
            'target_unit' => $targetUnit,
            'start_date' => $effectiveStart,
            'end_date' => $endDate,
        ],
    ];
}
