<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';
$pageTitle = 'Dashboard — Choose Yourself';
$activeNav = 'dashboard';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/layout_start.php';
?>

<div class="stack-md">
  <!-- Load Error Banner -->
  <div id="dash-error" class="cyber-panel panel-pad hidden" role="alert">
    <p class="cyber-eyebrow text-danger">Sync interrupted</p>
    <h2 class="font-display" style="margin-top:.5rem;font-size:1.15rem;font-weight:700;color:var(--cyber-ink)">Couldn't load the dashboard</h2>
    <p id="dash-error-text" class="text-muted" style="margin-top:.25rem;font-size:.875rem"></p>
    <button id="dash-retry" type="button" class="cyber-button cyber-button--secondary" style="margin-top:1rem">Retry</button>
  </div>

  <!-- 1. Player Hero + Daily Progress Ring -->
  <section id="dash-hero" class="dash-hero-grid" aria-label="Player overview">
    <div id="dash-player-slot">
      <div class="hero-studio-card panel-pad"><div class="skeleton"></div><div class="skeleton" style="margin-top:1rem;height:5.5rem"></div></div>
    </div>
    <div id="dash-summary-slot">
      <div class="cyber-panel panel-pad"><div class="skeleton" style="height:11.5rem"></div></div>
    </div>
  </section>

  <!-- Milestone Celebration Banner -->
  <div id="cy-milestone" class="cyber-panel cyber-panel--glow hidden" style="padding:1.25rem;text-align:center" role="status" aria-live="polite">
    <div style="margin:0 auto;display:grid;place-items:center;width:3rem;height:3rem;border-radius:50%;border:1px solid rgb(var(--cy-warning-rgb)/.4);background:rgb(var(--cy-warning-rgb)/.12);font-size:1.4rem;color:var(--cyber-warning)">✦</div>
    <p class="cyber-eyebrow text-warning" style="margin-top:.75rem">Streak milestone</p>
    <p id="cy-milestone-days" class="font-display" style="margin-top:.25rem;font-size:1.5rem;font-weight:700;color:var(--cyber-ink)">7 days</p>
    <p class="text-muted" style="margin-top:.25rem;font-size:.875rem">Small actions. Lasting progress. Keep choosing yourself.</p>
    <button id="cy-milestone-close" type="button" class="cyber-button cyber-button--secondary cyber-button--sm" style="margin-top:.75rem">Continue</button>
  </div>

  <!-- 2. Main Schedule Ledger + Right Rail -->
  <div class="dash-body-grid">
    <section class="cyber-panel panel-pad" aria-label="Daily activities">
      <div class="row-wrap" style="justify-content:space-between">
        <div>
          <div class="row" style="gap:.5rem;flex-wrap:wrap">
            <h1 id="dash-date-heading" class="font-display" style="font-size:1.45rem;font-weight:700;color:var(--cyber-ink)">Today</h1>
            <span id="dash-today-badge" class="cyber-chip cyber-chip--cyan">Today</span>
            <span id="dash-sync-badge" class="cyber-chip cyber-chip--muted hidden">Syncing</span>
          </div>
          <p id="dash-date-sub" class="text-muted" style="margin-top:.15rem;font-size:.82rem">0 of 0 completed (+20 XP each)</p>
        </div>

        <div class="date-nav">
          <button id="dash-prev" type="button" class="cyber-button cyber-button--ghost cyber-button--icon" aria-label="Previous day">←</button>
          <button id="dash-today" type="button" class="cyber-button cyber-button--ghost cyber-button--sm" disabled>Today</button>
          <button id="dash-next" type="button" class="cyber-button cyber-button--ghost cyber-button--icon" aria-label="Next day" disabled>→</button>
        </div>
      </div>

      <!-- Inline Quick-Add Input Bar -->
      <form id="dash-quick-form" class="quick-add">
        <input id="dash-quick-input" type="text" maxlength="120" placeholder="Add an activity for today…" aria-label="Quick add activity" />
        <button id="dash-quick-options" type="button" class="cyber-button cyber-button--ghost cyber-button--sm" style="font-size:.75rem">Options</button>
        <button id="dash-quick-submit" type="submit" class="quick-add__btn" aria-label="Add activity" title="Add daily activity">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
        </button>
      </form>

      <div id="dash-list" class="stack-xs" style="margin-top:1rem">
        <div class="skeleton"></div>
        <div class="skeleton"></div>
      </div>
    </section>

    <aside class="stack-md" aria-label="Progress panels">
      <div id="dash-week-slot"><div class="cyber-panel panel-pad"><div class="skeleton"></div></div></div>
      <div id="dash-recent-slot"><div class="cyber-panel panel-pad"><div class="skeleton"></div></div></div>
    </aside>
  </div>

  <!-- 3. Full-width Achievements Showcase -->
  <div id="dash-achievements-slot"></div>
</div>

<?php
$pageScript = <<<'JS'
$(function () {
  var params = new URLSearchParams(window.location.search);
  var tz = CYApp.getTimezone();
  var today = CYApp.todayInTz(tz);
  var selectedDate = /^\d{4}-\d{2}-\d{2}$/.test(params.get('date') || '') ? params.get('date') : today;

  var state = {
    items: [],
    summary: { scheduled: 0, completed: 0, pending: 0, missed: 0, completion_rate: 0 },
    player: null,
    achievements: [],
    recent: [],
    statActivities: [],
    weekDays: []
  };
  var toggling = {};
  var reqCounter = 0;

  function updateHeader() {
    var d = new Date(selectedDate + 'T12:00:00Z');
    var wk = d.toLocaleDateString('en-US', { weekday: 'short', timeZone: 'UTC' });
    var md = d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' });
    $('#dash-date-heading').text(wk + ', ' + md);
    $('#dash-today-badge').toggleClass('hidden', selectedDate !== today);
    $('#dash-today').prop('disabled', selectedDate === today);
    $('#dash-next').prop('disabled', selectedDate >= today);
    $('#dash-date-sub').text(state.summary.completed + ' of ' + state.summary.scheduled + ' completed (+' + CYApp.XP_PER_COMPLETION + ' XP each)');
  }

  function renderSummary() {
    var s = state.summary;
    var title = s.scheduled === 0 ? 'Rest day' : s.completion_rate === 100 ? 'All done for today' : s.missed > 0 ? 'Keep going' : 'In progress';
    var line = s.scheduled === 0
      ? 'Nothing scheduled for this day. Add an activity or enjoy a rest day.'
      : s.completion_rate === 100
        ? 'Every scheduled activity is complete. Great work.'
        : s.missed > 0
          ? s.missed + ' missed · ' + s.pending + ' still open.'
          : s.pending + (s.pending === 1 ? ' activity' : ' activities') + ' remaining today.';

    $('#dash-summary-slot').html(
      '<section class="cyber-panel panel-pad" role="status" aria-label="Daily summary">' +
        '<div class="row-between">' +
          '<h2 class="font-display" style="font-size:1rem;font-weight:700;color:var(--cyber-ink)">Daily progress</h2>' +
          '<span class="cyber-chip cyber-chip--cyan tabular-nums">' + s.completion_rate + '%</span>' +
        '</div>' +
        '<div class="row" style="margin-top:1rem;gap:1.25rem">' +
          '<div class="progress-ring" style="--pct:' + s.completion_rate + '">' +
            '<div class="progress-ring__content">' +
              '<p class="font-display tabular-nums" style="font-size:1.125rem;font-weight:700;color:var(--cyber-ink)">' + s.completed + '<span class="text-muted" style="font-size:.875rem;font-weight:500">/' + s.scheduled + '</span></p>' +
              '<p class="text-dim" style="font-size:.68rem;font-weight:500;margin-top:.15rem">Done</p>' +
            '</div>' +
          '</div>' +
          '<div class="flex-1">' +
            '<p class="font-display" style="font-size:1.1rem;font-weight:700;color:var(--cyber-ink)">' + CYApp.esc(title) + '</p>' +
            '<p class="text-muted" style="font-size:.85rem;margin-top:.2rem">' + CYApp.esc(line) + '</p>' +
            '<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;margin-top:.75rem">' +
              '<div><p class="tabular-nums text-success" style="font-size:.9rem;font-weight:700">' + s.completed + '</p><p class="text-muted" style="font-size:.72rem;font-weight:500">Done</p></div>' +
              '<div><p class="tabular-nums text-warning" style="font-size:.9rem;font-weight:700">' + s.pending + '</p><p class="text-muted" style="font-size:.72rem;font-weight:500">Open</p></div>' +
              '<div><p class="tabular-nums text-danger" style="font-size:.9rem;font-weight:700">' + s.missed + '</p><p class="text-muted" style="font-size:.72rem;font-weight:500">Missed</p></div>' +
            '</div>' +
          '</div>' +
        '</div>' +
        '<div class="player-xp-bar-track" style="margin-top:1rem"><div class="player-xp-bar-fill" style="width:' + s.completion_rate + '%"></div></div>' +
        '<p class="text-dim tabular-nums" style="margin-top:.5rem;font-size:.75rem">+' + (s.completed * CYApp.XP_PER_COMPLETION) + ' XP earned this day</p>' +
      '</section>'
    );
  }

  function renderPlayer() {
    if (!state.player) return;
    var cur = 0, best = 0;
    var src = state.statActivities.length ? state.statActivities : state.items;
    src.forEach(function (a) {
      cur = Math.max(cur, Number(a.current_streak || 0));
      best = Math.max(best, Number(a.longest_streak || 0));
    });
    $('#dash-player-slot').html(
      CYApp.renderPlayerHero(state.player, cur, best, state.summary.completed, state.summary.scheduled, window.CY_USER && window.CY_USER.email)
    );
  }

  function renderWeek() {
    var days = state.weekDays;
    var rangeLabel = '—';
    if (days.length > 0) {
      var fmt = function (ds) { return new Date(ds + 'T12:00:00Z').toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' }); };
      rangeLabel = fmt(days[0].date) + ' – ' + fmt(days[days.length - 1].date);
    }

    var tiles = days.map(function (day) {
      var wk = new Date(day.date + 'T12:00:00Z').toLocaleDateString('en-US', { weekday: 'short', timeZone: 'UTC' }).slice(0, 2);
      var num = Number(day.date.slice(8, 10));
      var pct = day.scheduled ? Math.round((day.completed / day.scheduled) * 100) : 0;
      var cls = ['cyber-day'];
      if (day.date === selectedDate) cls.push('cyber-day--selected');
      if (day.status === 'complete') cls.push('cyber-day--complete');
      else if (day.status === 'partial') cls.push('cyber-day--partial');
      else if (day.status === 'pending' && day.scheduled > 0) cls.push('cyber-day--open');
      if (day.scheduled > 0 && day.completed < day.scheduled && day.date < today) cls.push('cyber-day--missed');

      return (
        '<button type="button" class="' + cls.join(' ') + '" data-week-date="' + day.date + '" aria-pressed="' + (day.date === selectedDate) + '">' +
          '<span class="font-mono-ui text-dim" style="font-size:.65rem;font-weight:600;text-transform:uppercase">' + wk + '</span>' +
          '<span class="font-display" style="font-size:.875rem;font-weight:700;line-height:1;color:var(--cyber-ink)">' + num + '</span>' +
          '<span class="cyber-day__bar"><span style="width:' + pct + '%"></span></span>' +
          '<span class="font-mono-ui text-dim" style="font-size:.62rem">' + day.completed + '/' + day.scheduled + '</span>' +
        '</button>'
      );
    }).join('');

    $('#dash-week-slot').html(
      '<section class="cyber-panel panel-pad" aria-label="Weekly calendar">' +
        '<div class="row-between"><span class="cyber-eyebrow">This week</span><span class="font-mono-ui text-dim" style="font-size:.75rem">' + rangeLabel + '</span></div>' +
        '<div class="week-grid">' + tiles + '</div>' +
        '<div class="legend" style="margin-top:.85rem">' +
          '<span class="legend-item"><span class="legend-dot" style="background:var(--cyber-success)"></span>Complete</span>' +
          '<span class="legend-item"><span class="legend-dot" style="background:var(--cyber-primary)"></span>Partial</span>' +
          '<span class="legend-item"><span class="legend-dot" style="background:var(--cyber-warning)"></span>Open</span>' +
          '<span class="legend-item"><span class="legend-dot" style="background:var(--cyber-danger)"></span>Missed</span>' +
        '</div>' +
      '</section>'
    );
  }

  function renderActivities() {
    var $list = $('#dash-list');
    if (state.items.length === 0) {
      $list.html(
        '<div class="empty-box">' +
          '<div class="empty-box__icon">' + CYIcons.svg('sparkles') + '</div>' +
          '<h3 class="font-display" style="margin-top:.75rem;font-size:1.1rem;font-weight:700;color:var(--cyber-ink)">No activities for this date</h3>' +
          '<p class="text-muted" style="max-width:28rem;margin:.35rem auto 0;font-size:.875rem">Type an activity above or click below — "Watch a movie", "Read 10 pages", "Exercise 30 min", anything you choose.</p>' +
          '<button type="button" class="cyber-button cyber-button--primary" style="margin-top:1rem" data-cy-open-create>+ Create activity</button>' +
        '</div>'
      );
      return;
    }

    var html = state.items.map(function (a) {
      var vis = CYIcons.getVisual(a.name, a.category, a.icon, a.color);
      var streak = Math.max(0, Number(a.current_streak || 0));
      var targetLabel = a.target_value ? (a.target_value + ' ' + (a.target_unit || '')).trim() : '';
      var metaText = a.description || targetLabel || CYApp.formatSchedule(a.schedule_type, a.scheduled_days);
      var cls = 'quest-card' + (a.completed ? ' quest-card--done' : '') + (a.is_missed ? ' quest-card--missed' : '');

      return (
        '<article class="' + cls + '" data-id="' + CYApp.esc(a.id) + '">' +
          '<div class="row" style="gap:.75rem">' +
            '<button type="button" class="quest-check ' + (a.completed ? 'is-done' : '') + '" data-toggle-id="' + CYApp.esc(a.id) + '" aria-label="' + (a.completed ? 'Undo ' : 'Complete ') + CYApp.esc(a.name) + '">' +
              '<svg width="13" height="13" viewBox="0 0 14 14" fill="none"><path d="M2.5 7.2L5.5 10.2L11.5 3.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
            '</button>' +
            '<div class="quest-card__icon" style="background:' + vis.badgeBg + ';color:' + vis.labelColor + '">' + CYIcons.svg(vis.icon) + '</div>' +
            '<div class="flex-1">' +
              '<div class="row" style="gap:.5rem">' +
                '<h3 class="quest-card__name truncate ' + (a.completed ? 'is-done' : '') + '">' + CYApp.esc(a.name) + '</h3>' +
                (a.is_missed ? '<span class="cyber-chip cyber-chip--danger" style="padding:.05rem .45rem;font-size:.65rem">Missed</span>' : '') +
              '</div>' +
              '<p class="quest-card__meta truncate">' +
                (a.category ? '<span style="font-weight:600;color:' + vis.labelColor + '">' + CYApp.esc(a.category) + ' · </span>' : '') +
                CYApp.esc(metaText) +
              '</p>' +
            '</div>' +
            '<div class="row shrink-0" style="gap:.4rem">' +
              '<span class="streak-pill ' + (streak > 0 ? 'streak-pill--active' : '') + '" title="' + streak + ' day streak">' + CYIcons.flameSvg(12) + ' ' + streak + 'd</span>' +
              (targetLabel ? '<span class="cyber-chip cyber-chip--muted font-mono-ui" style="font-size:.7rem">' + CYApp.esc(targetLabel) + '</span>' : '') +
              '<button type="button" class="cyber-button cyber-button--ghost cyber-button--icon" data-cy-menu-trigger data-menu-id="' + CYApp.esc(a.id) + '" aria-label="Activity actions">⋯</button>' +
            '</div>' +
          '</div>' +
        '</article>'
      );
    }).join('');
    $list.html(html);
  }

  function renderAll() {
    updateHeader();
    renderSummary();
    renderPlayer();
    renderWeek();
    renderActivities();
    $('#dash-recent-slot').html(CYApp.renderRecentHistory(state.recent));
    $('#dash-achievements-slot').html(CYApp.renderAchievements(state.achievements, true));
  }

  function refresh() {
    var reqId = ++reqCounter;
    tz = CYApp.getTimezone();
    $('#dash-sync-badge').removeClass('hidden');
    $('#dash-error').addClass('hidden');

    var from = CYApp.startOfWeek(selectedDate);
    var to = CYApp.addDays(from, 6);

    return $.when(
      CYApi.get('api/dashboard.php', { date: selectedDate, timezone: tz }),
      CYApi.get('api/statistics.php', { timezone: tz }),
      CYApi.get('api/calendar.php', { from: from, to: to, timezone: tz })
    ).done(function (dashRes, statsRes, calRes) {
      if (reqId !== reqCounter) return;
      var d = dashRes;
      var s = statsRes;
      var c = calRes;
      today = d.today || today;
      state.summary = d.summary;
      state.items = d.activities || [];
      state.player = s.player;
      state.achievements = s.achievements || [];
      state.recent = s.recent || [];
      state.statActivities = s.activities || [];
      state.weekDays = c.days || [];
      renderAll();
    }).fail(function (err) {
      if (reqId !== reqCounter) return;
      $('#dash-error-text').text((err && err.message) || 'Failed to load dashboard.');
      $('#dash-error').removeClass('hidden');
    }).always(function () {
      if (reqId === reqCounter) $('#dash-sync-badge').addClass('hidden');
    });
  }

  // Date navigation
  $('#dash-prev').on('click', function () { selectedDate = CYApp.addDays(selectedDate, -1); refresh(); });
  $('#dash-today').on('click', function () { selectedDate = today; refresh(); });
  $('#dash-next').on('click', function () { if (selectedDate < today) { selectedDate = CYApp.addDays(selectedDate, 1); refresh(); } });
  $('#dash-retry').on('click', refresh);
  $(document).on('click', '[data-week-date]', function () {
    selectedDate = $(this).data('week-date');
    refresh();
  });

  // Inline quick-add
  $('#dash-quick-options').on('click', function () {
    CYApp.openActivityModal(null, refresh);
  });

  $('#dash-quick-form').on('submit', function (e) {
    e.preventDefault();
    var name = ($('#dash-quick-input').val() || '').trim();
    if (!name) {
      CYApp.openActivityModal(null, refresh);
      return;
    }
    var vis = CYIcons.getVisual(name);
    var $btn = $('#dash-quick-submit').prop('disabled', true);
    CYApi.post('api/activities.php', {
      name: name,
      schedule_type: 'daily',
      start_date: selectedDate,
      icon: vis.icon,
      color: vis.color,
      target_type: 'none',
      timezone: tz
    }).done(function () {
      $('#dash-quick-input').val('');
      CYApp.notify('success', 'Added: ' + name);
      refresh();
    }).fail(function (err) {
      CYApp.notify('error', err.message);
    }).always(function () {
      $btn.prop('disabled', false);
    });
  });

  // Toggle completion with optimistic UI + rollback
  $(document).on('click', '[data-toggle-id]', function () {
    var id = String($(this).data('toggle-id'));
    if (toggling[id]) return;
    var a = state.items.find(function (x) { return x.id === id; });
    if (!a) return;

    toggling[id] = true;
    var wasCompleted = !!a.completed;
    var levelBefore = state.player ? state.player.level : 1;
    var prevItem = $.extend({}, a);
    var prevSummary = $.extend({}, state.summary);

    if (wasCompleted) {
      a.completed = false;
      a.current_streak = Math.max(0, Number(a.current_streak || 0) - 1);
      state.summary.completed = Math.max(0, state.summary.completed - 1);
      if (selectedDate < today) state.summary.missed += 1;
      else state.summary.pending += 1;
    } else {
      a.completed = true;
      a.is_missed = false;
      a.current_streak = Math.max(1, Number(a.current_streak || 0) + 1);
      state.summary.completed += 1;
      if (prevItem.is_missed) state.summary.missed = Math.max(0, state.summary.missed - 1);
      else state.summary.pending = Math.max(0, state.summary.pending - 1);
      CYApp.celebrate(a.current_streak, a.name);
    }
    state.summary.completion_rate = state.summary.scheduled > 0
      ? Math.round((state.summary.completed / state.summary.scheduled) * 100)
      : 0;
    renderActivities();
    renderSummary();
    updateHeader();

    var req = wasCompleted
      ? CYApi.del('api/completions.php', null, { activity_id: id, date: selectedDate, timezone: tz })
      : CYApi.put('api/completions.php', { activity_id: id, date: selectedDate, timezone: tz });

    req.done(function (res) {
      if (wasCompleted) {
        CYApp.notify('info', 'Completion removed: ' + a.name);
        refresh();
        return;
      }
      refresh().done(function () {
        var streak = Number(res.current_streak || 0);
        if (CYApp.MILESTONES.indexOf(streak) !== -1) CYApp.showMilestone(streak);
        if (state.player && state.player.level > levelBefore) {
          CYApp.notify('success', 'Level up — Level ' + state.player.level + ' · ' + state.player.rank);
        } else {
          CYApp.notify('success', 'Completed: ' + a.name);
        }
      });
    }).fail(function (err) {
      $.extend(a, prevItem);
      state.summary = prevSummary;
      $('#cy-celebration').addClass('hidden');
      renderActivities();
      renderSummary();
      updateHeader();
      CYApp.notify('error', err.message);
    }).always(function () {
      delete toggling[id];
    });
  });

  // Activity context menu
  $(document).on('click', '[data-menu-id]', function (e) {
    e.stopPropagation();
    var id = String($(this).data('menu-id'));
    var a = state.items.find(function (x) { return x.id === id; });
    if (!a) return;
    CYApp.openContextMenu(this, [
      { label: 'View history', onClick: function () { window.location.href = CYApi.url('activity.php?id=' + encodeURIComponent(id)); } },
      { label: 'Edit', onClick: function () { CYApp.openActivityModal(a, refresh); } },
      { label: 'Archive', onClick: function () {
          CYApi.post('api/activities.php', { id: id, action: 'archive' }).done(function () {
            CYApp.notify('info', 'Activity archived — history preserved');
            refresh();
          }).fail(function (err) { CYApp.notify('error', err.message); });
        }
      },
      { label: 'Delete forever', danger: true, onClick: function () {
          CYApp.openDeleteModal(a.name, function () {
            CYApi.del('api/activities.php', null, { id: id }).done(function () {
              CYApp.notify('warning', 'Activity deleted permanently');
              refresh();
            }).fail(function (err) { CYApp.notify('error', err.message); });
          });
        }
      }
    ]);
  });

  $(document).on('cy:activities-changed', refresh);
  refresh();
});
JS;
require_once __DIR__ . '/includes/layout_end.php';
?>
