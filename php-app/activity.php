<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';
$pageTitle = 'Activity History — Choose Yourself';
$activeNav = 'activities';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/layout_start.php';
$activityId = isset($_GET['id']) ? trim((string)$_GET['id']) : '';
?>

<div class="detail-wrap stack-md">
  <div>
    <a href="<?= cy_e(cy_url('activities.php')) ?>" class="cyber-button cyber-button--ghost cyber-button--sm">← All activities</a>
  </div>
  <div id="detail-root" data-activity-id="<?= cy_e($activityId) ?>">
    <div class="cyber-panel panel-pad text-muted" style="font-size:.875rem">Loading activity record…</div>
  </div>
  <p id="detail-error" class="alert-box alert-box--danger hidden" role="alert"></p>
</div>

<?php
$pageScript = <<<'JS'
$(function () {
  var id = $('#detail-root').data('activity-id');
  if (!id) {
    $('#detail-root').html('<div class="cyber-panel panel-pad">Activity not found.</div>');
    return;
  }

  function formatDate(dateStr) {
    return new Date(dateStr + 'T12:00:00Z').toLocaleDateString('en-US', {
      weekday: 'short', month: 'short', day: 'numeric', year: 'numeric', timeZone: 'UTC'
    });
  }

  function load() {
    $('#detail-error').addClass('hidden').text('');
    $.when(
      CYApi.get('api/activities.php', { id: id }),
      CYApi.get('api/activities.php', { id: id, action: 'stats', timezone: CYApp.getTimezone() })
    ).done(function (detail, stat) {
      var a = detail.activity;
      var comps = detail.completions || [];
      var vis = CYIcons.getVisual(a.name, a.category, a.icon, a.color);
      var target = a.target_value ? ' · ' + a.target_value + ' ' + (a.target_unit || '') : '';

      var rows = comps.length > 0
        ? '<ul class="stack-xs" style="margin-top:.75rem">' + comps.map(function (c) {
            return (
              '<li class="row-between" style="border-radius:12px;border:1px solid var(--cyber-line);background:rgb(var(--cy-panel-2-rgb)/.6);padding:.625rem .875rem">' +
                '<span class="font-mono-ui" style="font-size:.8rem;font-weight:500;color:var(--cyber-ink)">' + CYApp.esc(formatDate(c.completion_date.slice(0, 10))) + '</span>' +
                '<button type="button" class="cyber-button cyber-button--ghost cyber-button--sm text-danger" data-undo-date="' + CYApp.esc(c.completion_date.slice(0, 10)) + '">Undo</button>' +
              '</li>'
            );
          }).join('') + '</ul>'
        : '<p class="text-muted" style="margin-top:.5rem;font-size:.875rem">No completions yet. Your first entry starts the streak.</p>';

      $('#detail-root').html(
        '<div class="stack-md">' +
          '<section class="cyber-panel panel-pad">' +
            '<div class="row" style="align-items:flex-start;gap:1rem">' +
              '<span class="quest-card__icon" style="width:3.5rem;height:3.5rem;border-radius:14px;border:1px solid var(--cyber-line);background:' + vis.badgeBg + ';color:' + vis.labelColor + '">' + CYIcons.svg(vis.icon) + '</span>' +
              '<div class="flex-1">' +
                '<h1 class="font-display" style="font-size:1.75rem;font-weight:700;color:var(--cyber-ink)">' + CYApp.esc(a.name) + '</h1>' +
                '<p class="quest-card__meta">' + CYApp.esc(a.category || 'General') + ' · ' + CYApp.esc(CYApp.formatSchedule(a.schedule_type, a.scheduled_days)) + CYApp.esc(target) + '</p>' +
                (a.description ? '<p class="text-muted" style="margin-top:.5rem;font-size:.875rem">' + CYApp.esc(a.description) + '</p>' : '') +
              '</div>' +
            '</div>' +
            '<div class="stat-grid-4 stat-grid-detail" style="margin-top:1.25rem">' +
              '<div class="stat-tile stat-tile--warning"><p class="stat-tile__value">' + stat.current_streak + '</p><p class="stat-tile__label">Current streak</p></div>' +
              '<div class="stat-tile stat-tile--cyan"><p class="stat-tile__value">' + stat.longest_streak + '</p><p class="stat-tile__label">Longest</p></div>' +
              '<div class="stat-tile stat-tile--success"><p class="stat-tile__value">' + stat.total_completions + '</p><p class="stat-tile__label">Completions</p></div>' +
              '<div class="stat-tile"><p class="stat-tile__value">' + (stat.total_completions * CYApp.XP_PER_COMPLETION) + '</p><p class="stat-tile__label">XP earned</p></div>' +
            '</div>' +
          '</section>' +
          '<section class="cyber-panel panel-pad">' +
            '<div class="row-between"><span class="cyber-eyebrow">Completion history</span><span class="font-mono-ui text-dim" style="font-size:.75rem">' + comps.length + ' entries</span></div>' +
            rows +
          '</section>' +
        '</div>'
      );
    }).fail(function (err) {
      $('#detail-error').removeClass('hidden').text((err && err.message) || 'Could not load activity.');
      $('#detail-root').empty();
    });
  }

  $(document).on('click', '[data-undo-date]', function () {
    var date = String($(this).data('undo-date'));
    CYApi.del('api/completions.php', null, { activity_id: id, date: date, timezone: CYApp.getTimezone() })
      .done(function () {
        CYApp.notify('info', 'Completion removed');
        load();
      })
      .fail(function (err) { $('#detail-error').removeClass('hidden').text(err.message); });
  });

  load();
});
JS;
require_once __DIR__ . '/includes/layout_end.php';
?>
