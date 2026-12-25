<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';
$pageTitle = 'Calendar — Choose Yourself';
$activeNav = 'calendar';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/layout_start.php';
?>

<div class="stack-md">
  <div>
    <h1 class="page-title">Calendar</h1>
    <p class="page-subtitle">Select any date to inspect or jump directly to that day's activities.</p>
  </div>

  <div class="cyber-panel panel-pad row-wrap" style="align-items:flex-end;gap:.875rem">
    <div>
      <label class="label" for="cal-from">From</label>
      <input id="cal-from" type="date" class="cyber-input" style="width:auto" />
    </div>
    <div>
      <label class="label" for="cal-to">To</label>
      <input id="cal-to" type="date" class="cyber-input" style="width:auto" />
    </div>
    <div class="row-wrap">
      <button id="cal-load" type="button" class="cyber-button cyber-button--secondary">Load range</button>
      <button id="cal-open" type="button" class="cyber-button cyber-button--primary">Open selected</button>
    </div>
  </div>

  <div class="stat-grid-3">
    <div class="stat-tile"><p id="cal-stat-days" class="stat-tile__value">0</p><p class="stat-tile__label">Days</p></div>
    <div class="stat-tile stat-tile--success"><p id="cal-stat-comp" class="stat-tile__value">0</p><p class="stat-tile__label">Completions</p></div>
    <div class="stat-tile stat-tile--cyan"><p id="cal-stat-perf" class="stat-tile__value">0</p><p class="stat-tile__label">Perfect days</p></div>
  </div>

  <p id="cal-error" class="alert-box alert-box--danger hidden" role="alert"></p>
  <div id="cal-grid" class="calendar-grid">
    <div class="cyber-panel panel-pad text-muted" style="grid-column:1/-1;font-size:.875rem">Loading calendar…</div>
  </div>

  <div class="cyber-panel panel-pad legend">
    <span class="legend-item"><span class="legend-dot" style="background:var(--cyber-success)"></span>Complete</span>
    <span class="legend-item"><span class="legend-dot" style="background:var(--cyber-primary)"></span>Partial</span>
    <span class="legend-item"><span class="legend-dot" style="background:var(--cyber-warning)"></span>Open</span>
    <span class="legend-item"><span class="legend-dot" style="background:var(--cyber-danger)"></span>Missed</span>
    <span class="legend-item"><span class="legend-dot" style="background:var(--cyber-line-strong)"></span>Rest day</span>
  </div>
</div>

<?php
$pageScript = <<<'JS'
$(function () {
  var today = CYApp.todayInTz();
  var selected = today;
  $('#cal-from').val(CYApp.addDays(today, -27));
  $('#cal-to').val(today);

  function updateOpenBtn() {
    $('#cal-open').text('Open ' + selected);
  }

  function renderDays(days) {
    var comp = 0, perf = 0;
    var html = days.map(function (d) {
      comp += d.completed;
      if (d.scheduled > 0 && d.completed >= d.scheduled) perf += 1;
      var pct = d.scheduled ? Math.round((d.completed / d.scheduled) * 100) : 0;
      var wk = new Date(d.date + 'T12:00:00Z').toLocaleDateString('en-US', { weekday: 'short', timeZone: 'UTC' }).slice(0, 2);

      var cls = ['cyber-day'];
      if (selected === d.date) cls.push('cyber-day--selected');
      var chipCls = 'cyber-chip--muted', label = 'Rest';
      if (d.scheduled === 0) { cls.push('cyber-day--empty'); }
      else if (d.completed >= d.scheduled) { cls.push('cyber-day--complete'); chipCls = 'cyber-chip--success'; label = 'Perfect'; }
      else if (d.completed > 0) { cls.push('cyber-day--partial'); chipCls = 'cyber-chip--cyan'; label = 'Partial'; }
      else if (d.date < today) { cls.push('cyber-day--missed'); chipCls = 'cyber-chip--danger'; label = 'Missed'; }
      else { cls.push('cyber-day--open'); chipCls = 'cyber-chip--warning'; label = 'Open'; }

      return (
        '<button type="button" class="' + cls.join(' ') + '" style="min-height:6.2rem" data-cal-date="' + d.date + '" aria-pressed="' + (selected === d.date) + '">' +
          '<div class="row-between" style="width:100%">' +
            '<span class="font-mono-ui text-dim" style="font-size:.65rem;font-weight:600;text-transform:uppercase">' + wk + '</span>' +
            '<span class="font-display" style="font-size:.875rem;font-weight:700;color:var(--cyber-ink)">' + d.date.slice(5) + '</span>' +
          '</div>' +
          '<span class="cyber-day__bar" style="width:100%"><span style="width:' + pct + '%"></span></span>' +
          '<span class="font-mono-ui text-dim" style="font-size:.75rem">' + d.completed + '/' + d.scheduled + '</span>' +
          '<span class="cyber-chip ' + chipCls + '" style="align-self:flex-start;padding:.1rem .45rem;font-size:.6rem">' + label + '</span>' +
        '</button>'
      );
    }).join('');

    $('#cal-stat-days').text(days.length);
    $('#cal-stat-comp').text(comp);
    $('#cal-stat-perf').text(perf);
    $('#cal-grid').html(html);
    updateOpenBtn();
  }

  function load() {
    $('#cal-error').addClass('hidden').text('');
    CYApi.get('api/calendar.php', { from: $('#cal-from').val(), to: $('#cal-to').val(), timezone: CYApp.getTimezone() })
      .done(function (res) {
        today = res.today || today;
        renderDays(res.days || []);
      })
      .fail(function (err) { $('#cal-error').removeClass('hidden').text(err.message); });
  }

  $('#cal-load').on('click', load);
  $('#cal-open').on('click', function () {
    window.location.href = CYApi.url('dashboard.php?date=' + encodeURIComponent(selected));
  });
  $(document).on('click', '[data-cal-date]', function () {
    selected = $(this).data('cal-date');
    $('[data-cal-date]').removeClass('cyber-day--selected').attr('aria-pressed', 'false');
    $(this).addClass('cyber-day--selected').attr('aria-pressed', 'true');
    updateOpenBtn();
  });

  load();
});
JS;
require_once __DIR__ . '/includes/layout_end.php';
?>
