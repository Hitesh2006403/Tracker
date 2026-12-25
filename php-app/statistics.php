<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';
$pageTitle = 'Statistics — Choose Yourself';
$activeNav = 'statistics';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/layout_start.php';
?>

<div class="stack-lg">
  <div class="row-wrap" style="justify-content:space-between;align-items:flex-end">
    <div>
      <h1 class="page-title">Statistics</h1>
      <p class="page-subtitle">Your real progression, streaks, and completion history.</p>
    </div>
    <span id="stats-active-chip" class="cyber-chip cyber-chip--muted tabular-nums">0 active</span>
  </div>

  <p id="stats-error" class="alert-box alert-box--danger hidden" role="alert"></p>
  <div id="stats-root" class="stack-md">
    <div class="cyber-panel panel-pad text-muted" style="font-size:.875rem">Loading statistics…</div>
  </div>
</div>

<?php
$pageScript = <<<'JS'
$(function () {
  var tz = CYApp.getTimezone();
  var today = CYApp.todayInTz(tz);
  var from = CYApp.addDays(today, -83);

  $.when(
    CYApi.get('api/statistics.php', { timezone: tz }),
    CYApi.get('api/calendar.php', { from: from, to: today, timezone: tz })
  ).done(function (s, c) {
    var list = s.activities || [];
    var days = (c.days || []).slice(-84);
    var todayEntry = days.find(function (d) { return d.date === today; }) || { completed: 0, scheduled: 0 };
    var curStreak = list.reduce(function (m, a) { return Math.max(m, Number(a.current_streak || 0)); }, 0);
    var bestStreak = list.reduce(function (m, a) { return Math.max(m, Number(a.longest_streak || 0)); }, 0);

    $('#stats-active-chip').text(s.totals.activities + ' active');

    var breakdownRows = list.length > 0
      ? '<ul class="stack-xs" style="margin-top:.75rem">' + list.map(function (a) {
          var vis = CYIcons.getVisual(a.name, a.category, a.icon, a.color);
          return (
            '<li class="row" style="gap:.75rem;border-radius:14px;border:1px solid var(--cyber-line);background:rgb(var(--cy-panel-2-rgb)/.6);padding:.625rem .875rem">' +
              '<span style="display:grid;place-items:center;width:2.25rem;height:2.25rem;border-radius:50%;flex-shrink:0;background:' + vis.badgeBg + ';color:' + vis.labelColor + '">' + CYIcons.svg(vis.icon) + '</span>' +
              '<div class="flex-1">' +
                '<p class="truncate" style="font-size:.9rem;font-weight:600;color:var(--cyber-ink)">' + CYApp.esc(a.name) + '</p>' +
                '<div class="row-wrap" style="margin-top:.2rem;gap:.35rem">' +
                  '<span class="streak-pill ' + (a.current_streak > 0 ? 'streak-pill--active' : '') + '">' + CYIcons.flameSvg(11) + ' ' + a.current_streak + 'd</span>' +
                  '<span class="cyber-chip cyber-chip--muted" style="font-size:.65rem;padding:.1rem .45rem">Best ' + a.longest_streak + 'd</span>' +
                '</div>' +
              '</div>' +
              '<div style="text-align:right">' +
                '<p class="font-mono-ui text-primary" style="font-size:.9rem;font-weight:700">' + a.total_completions + '</p>' +
                '<p class="text-dim" style="font-size:.65rem;text-transform:uppercase;letter-spacing:.04em">done</p>' +
              '</div>' +
            '</li>'
          );
        }).join('') + '</ul>'
      : '<p class="text-muted" style="margin-top:.75rem;font-size:.875rem">No data yet. Complete an activity to start tracking stats.</p>';

    var heatCells = days.map(function (d) {
      var cls = 'heat-cell';
      if (d.status === 'complete') cls += ' heat-cell--complete';
      else if (d.status === 'partial') cls += ' heat-cell--partial';
      else if (d.status === 'pending') cls += ' heat-cell--pending';
      return '<div class="' + cls + '" title="' + d.date + ': ' + d.completed + '/' + d.scheduled + ' complete"></div>';
    }).join('');

    $('#stats-root').html(
      CYApp.renderPlayerHero(s.player, curStreak, bestStreak, todayEntry.completed, todayEntry.scheduled, window.CY_USER && window.CY_USER.email) +
      '<div class="stat-grid-4">' +
        '<div class="stat-tile stat-tile--cyan"><p class="stat-tile__value">' + s.totals.activities + '</p><p class="stat-tile__label">Active</p></div>' +
        '<div class="stat-tile stat-tile--success"><p class="stat-tile__value">' + s.totals.completions + '</p><p class="stat-tile__label">Completions</p></div>' +
        '<div class="stat-tile stat-tile--warning"><p class="stat-tile__value">' + curStreak + '</p><p class="stat-tile__label">Current streak</p></div>' +
        '<div class="stat-tile"><p class="stat-tile__value">' + s.totals.archived + '</p><p class="stat-tile__label">Archived</p></div>' +
      '</div>' +
      '<div class="stats-split-grid">' +
        '<section class="cyber-panel panel-pad">' +
          '<div class="row-between"><span class="cyber-eyebrow">Activity breakdown</span><span class="font-mono-ui text-dim" style="font-size:.75rem">' + list.length + ' tracked</span></div>' +
          breakdownRows +
        '</section>' +
        CYApp.renderAchievements(s.achievements || [], false) +
      '</div>' +
      '<div class="stats-split-grid">' +
        '<section class="cyber-panel panel-pad">' +
          '<div class="row-between"><span class="cyber-eyebrow">Activity heatmap</span><span class="font-mono-ui text-dim" style="font-size:.75rem">' + days.length + ' days</span></div>' +
          '<div class="heatmap-wrap"><div class="heatmap-grid">' + heatCells + '</div></div>' +
          '<div class="row" style="justify-content:flex-end;gap:.375rem;margin-top:.75rem;font-size:.68rem;color:var(--cyber-muted-dim)">' +
            '<span>Less</span><span class="heat-cell" style="width:12px;height:12px;min-width:12px"></span><span class="heat-cell heat-cell--partial" style="width:12px;height:12px;min-width:12px"></span><span class="heat-cell heat-cell--complete" style="width:12px;height:12px;min-width:12px"></span><span>More</span>' +
          '</div>' +
        '</section>' +
        CYApp.renderRecentHistory(s.recent || []) +
      '</div>'
    );
  }).fail(function (err) {
    $('#stats-error').removeClass('hidden').text((err && err.message) || 'Could not load statistics.');
    $('#stats-root').empty();
  });
});
JS;
require_once __DIR__ . '/includes/layout_end.php';
?>
