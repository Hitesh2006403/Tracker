<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';
$pageTitle = 'My Activities — Choose Yourself';
$activeNav = 'activities';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/layout_start.php';
?>

<div class="stack-md">
  <div class="row-wrap" style="justify-content:space-between;align-items:flex-end">
    <div>
      <h1 class="page-title">My Activities</h1>
      <p class="page-subtitle">Search, filter, edit, or archive any activity.</p>
    </div>
    <button type="button" class="cyber-button cyber-button--primary" data-cy-open-create>+ Add activity</button>
  </div>

  <div class="cyber-panel filter-bar">
    <input id="act-search" type="text" class="cyber-input" placeholder="Search by name…" aria-label="Search activities" />
    <select id="act-cat" class="cyber-input" aria-label="Filter by label">
      <option value="">All labels</option>
      <option value="__none__">Unlabeled</option>
    </select>
    <select id="act-status" class="cyber-input" aria-label="Filter by status">
      <option value="">Active + archived</option>
      <option value="active">Active only</option>
      <option value="archived">Archived only</option>
    </select>
    <select id="act-sort" class="cyber-input" aria-label="Sort activities">
      <option value="newest">Newest first</option>
      <option value="name">Name A–Z</option>
    </select>
  </div>

  <p id="act-error" class="alert-box alert-box--danger hidden" role="alert"></p>
  <div id="act-container">
    <div class="cyber-panel panel-pad text-muted" style="font-size:.875rem">Loading activities…</div>
  </div>
</div>

<?php
$pageScript = <<<'JS'
$(function () {
  var all = [];
  var streakMap = {};

  function populateCategories() {
    var current = $('#act-cat').val();
    var cats = {};
    all.forEach(function (a) { if (a.category) cats[a.category] = true; });
    var html = '<option value="">All labels</option><option value="__none__">Unlabeled</option>';
    Object.keys(cats).sort().forEach(function (c) {
      html += '<option value="' + CYApp.esc(c) + '">' + CYApp.esc(c) + '</option>';
    });
    $('#act-cat').html(html).val(current);
  }

  function render() {
    var q = ($('#act-search').val() || '').toLowerCase().trim();
    var cat = $('#act-cat').val();
    var status = $('#act-status').val();
    var sort = $('#act-sort').val();

    var list = all.slice();
    if (q) list = list.filter(function (a) { return (a.name || '').toLowerCase().indexOf(q) !== -1; });
    if (cat === '__none__') list = list.filter(function (a) { return !a.category; });
    else if (cat) list = list.filter(function (a) { return a.category === cat; });
    if (status === 'active') list = list.filter(function (a) { return !a.archived_at; });
    if (status === 'archived') list = list.filter(function (a) { return !!a.archived_at; });

    if (sort === 'name') list.sort(function (a, b) { return a.name.localeCompare(b.name); });
    else list.sort(function (a, b) { return (a.created_at < b.created_at ? 1 : -1); });

    if (list.length === 0) {
      $('#act-container').html(
        '<div class="cyber-panel panel-pad" style="text-align:center;padding:2.5rem">' +
          '<div class="empty-box__icon" style="border-radius:14px">' + CYIcons.svg('sparkles') + '</div>' +
          '<p class="font-display" style="margin-top:.75rem;font-size:1.1rem;font-weight:700;color:var(--cyber-ink)">No activities match</p>' +
          '<p class="text-muted" style="font-size:.875rem;margin-top:.25rem">Try clearing filters, or create a new activity.</p>' +
          '<button type="button" class="cyber-button cyber-button--primary" style="margin-top:1rem" data-cy-open-create>+ New activity</button>' +
        '</div>'
      );
      return;
    }

    var cards = list.map(function (a) {
      var vis = CYIcons.getVisual(a.name, a.category, a.icon, a.color);
      var streak = streakMap[a.id] || 0;
      var target = a.target_value ? ' · ' + a.target_value + ' ' + (a.target_unit || '') : '';
      return (
        '<article class="quest-card" style="padding:1rem">' +
          '<div class="row" style="align-items:flex-start;gap:.75rem">' +
            '<span class="quest-card__icon" style="background:' + vis.badgeBg + ';color:' + vis.labelColor + '">' + CYIcons.svg(vis.icon) + '</span>' +
            '<div class="flex-1">' +
              '<div class="row-between" style="flex-wrap:wrap;gap:.5rem">' +
                '<div class="row" style="gap:.45rem;min-width:0;flex:1">' +
                  '<p class="font-display truncate" style="font-size:1rem;font-weight:700;color:var(--cyber-ink)">' + CYApp.esc(a.name) + '</p>' +
                  (a.archived_at ? '<span class="cyber-chip cyber-chip--muted">Archived</span>' : '<span class="cyber-chip cyber-chip--success">Active</span>') +
                '</div>' +
                '<span class="streak-pill ' + (streak > 0 ? 'streak-pill--active' : '') + '">' + CYIcons.flameSvg(12) + ' ' + streak + 'd</span>' +
              '</div>' +
              '<p class="quest-card__meta"><span style="font-weight:600;color:' + vis.labelColor + '">' + CYApp.esc(a.category || 'General') + '</span> · ' + CYApp.esc(CYApp.formatSchedule(a.schedule_type, a.scheduled_days)) + CYApp.esc(target) + '</p>' +
              '<div class="row-wrap" style="margin-top:.75rem">' +
                '<a class="cyber-button cyber-button--secondary cyber-button--sm" href="' + CYApp.esc(CYApi.url('activity.php?id=' + encodeURIComponent(a.id))) + '">History</a>' +
                '<button type="button" class="cyber-button cyber-button--secondary cyber-button--sm" data-act-edit="' + CYApp.esc(a.id) + '">Edit</button>' +
                (a.archived_at
                  ? '<button type="button" class="cyber-button cyber-button--secondary cyber-button--sm text-primary" data-act-restore="' + CYApp.esc(a.id) + '">Restore</button>'
                  : '<button type="button" class="cyber-button cyber-button--secondary cyber-button--sm text-muted" data-act-archive="' + CYApp.esc(a.id) + '">Archive</button>') +
                '<button type="button" class="cyber-button cyber-button--danger cyber-button--sm" data-act-delete="' + CYApp.esc(a.id) + '">Delete</button>' +
              '</div>' +
            '</div>' +
          '</div>' +
        '</article>'
      );
    }).join('');
    $('#act-container').html('<div class="activities-grid">' + cards + '</div>');
  }

  function loadAll() {
    $('#act-error').addClass('hidden').text('');
    $.when(
      CYApi.get('api/activities.php', { include_archived: 1 }),
      CYApi.get('api/statistics.php', { timezone: CYApp.getTimezone() })
    ).done(function (actRes, statsRes) {
      all = actRes.activities || [];
      streakMap = {};
      (statsRes.activities || []).forEach(function (item) {
        streakMap[item.id] = Number(item.current_streak || 0);
      });
      populateCategories();
      render();
    }).fail(function (err) {
      $('#act-error').removeClass('hidden').text((err && err.message) || 'Could not load activities.');
    });
  }

  $('#act-search, #act-cat, #act-status, #act-sort').on('input change', render);
  $(document).on('click', '[data-act-edit]', function () {
    var id = String($(this).data('act-edit'));
    var a = all.find(function (x) { return x.id === id; });
    if (a) CYApp.openActivityModal(a, loadAll);
  });
  $(document).on('click', '[data-act-archive]', function () {
    var id = String($(this).data('act-archive'));
    CYApi.post('api/activities.php', { id: id, action: 'archive' }).done(function () {
      CYApp.notify('info', 'Activity archived');
      loadAll();
    }).fail(function (err) { $('#act-error').removeClass('hidden').text(err.message); });
  });
  $(document).on('click', '[data-act-restore]', function () {
    var id = String($(this).data('act-restore'));
    CYApi.post('api/activities.php', { id: id, action: 'restore' }).done(function () {
      CYApp.notify('success', 'Activity restored');
      loadAll();
    }).fail(function (err) { $('#act-error').removeClass('hidden').text(err.message); });
  });
  $(document).on('click', '[data-act-delete]', function () {
    var id = String($(this).data('act-delete'));
    var a = all.find(function (x) { return x.id === id; });
    if (!a) return;
    CYApp.openDeleteModal(a.name, function () {
      CYApi.del('api/activities.php', null, { id: id }).done(function () {
        CYApp.notify('warning', 'Activity deleted');
        loadAll();
      }).fail(function (err) { $('#act-error').removeClass('hidden').text(err.message); });
    });
  });

  $(document).on('cy:activities-changed', loadAll);
  loadAll();
});
JS;
require_once __DIR__ . '/includes/layout_end.php';
?>
