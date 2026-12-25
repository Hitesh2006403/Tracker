<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_guard.php';
$pageTitle = 'Settings — Choose Yourself';
$activeNav = 'settings';
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/layout_start.php';
?>

<div class="settings-wrap stack-md">
  <div>
    <h1 class="page-title">Settings</h1>
    <p class="page-subtitle">Customize your theme, time zone, and accessibility preferences.</p>
  </div>

  <div class="cyber-panel panel-pad stack-md">
    <h2 class="font-display" style="font-size:1.15rem;font-weight:700;color:var(--cyber-ink)">Appearance & Region</h2>

    <div>
      <label class="label">Theme</label>
      <div id="set-theme-seg" class="seg-grid-3">
        <button type="button" class="seg-btn" data-theme-val="light">☀️ Light</button>
        <button type="button" class="seg-btn" data-theme-val="dark">🌙 Dark</button>
        <button type="button" class="seg-btn" data-theme-val="system">💻 System</button>
      </div>
    </div>

    <div>
      <label class="label" for="set-tz">Time zone</label>
      <input id="set-tz" type="text" class="cyber-input" list="set-tz-list" placeholder="Asia/Kolkata" />
      <datalist id="set-tz-list"></datalist>
      <p class="text-dim" style="margin-top:.375rem;font-size:.75rem">Streaks and dashboard dates use this time zone.</p>
    </div>

    <label class="row" style="cursor:pointer;gap:.65rem;border-radius:12px;border:1px solid var(--cyber-line);background:rgb(var(--cy-panel-2-rgb)/.6);padding:.75rem">
      <input id="set-motion" type="checkbox" class="cyber-checkbox" />
      <div>
        <span style="display:block;font-size:.875rem;font-weight:500;color:var(--cyber-ink)">Reduced motion</span>
        <span class="text-dim" style="display:block;font-size:.75rem">Minimizes animations and transitions.</span>
      </div>
    </label>

    <div class="row-wrap">
      <button id="set-save" type="button" class="cyber-button cyber-button--primary">Save preferences</button>
      <p id="set-msg" class="text-success" style="font-size:.875rem;font-weight:500" role="status"></p>
    </div>
  </div>

  <div class="cyber-panel panel-pad stack-sm">
    <h2 class="font-display" style="font-size:1.15rem;font-weight:700;color:var(--cyber-ink)">Account</h2>
    <div class="row-between" style="flex-wrap:wrap">
      <p class="font-mono-ui text-primary" style="font-size:.875rem"><?= cy_e($cyUser['email']) ?></p>
      <button type="button" class="cyber-button cyber-button--secondary cyber-button--sm" data-cy-logout>Log out</button>
    </div>
  </div>
</div>

<?php
$pageScript = <<<'JS'
$(function () {
  var zones = (Intl.supportedValuesOf ? Intl.supportedValuesOf('timeZone').slice(0, 250) : ['UTC', 'Asia/Kolkata', 'America/New_York', 'Europe/London']);
  $('#set-tz-list').html(zones.map(function (z) { return '<option value="' + CYApp.esc(z) + '"></option>'; }).join(''));

  function syncThemeBtns() {
    var pref = CYApp.getThemePref();
    $('#set-theme-seg .seg-btn').removeClass('is-active');
    $('#set-theme-seg .seg-btn[data-theme-val="' + pref + '"]').addClass('is-active');
  }

  $('#set-tz').val(CYApp.getTimezone());
  $('#set-motion').prop('checked', localStorage.getItem('cy_motion') === 'reduced' || !!(window.CY_USER && window.CY_USER.reduced_motion));
  syncThemeBtns();

  CYApi.get('api/preferences.php').done(function (p) {
    if (p.timezone) {
      $('#set-tz').val(p.timezone);
      localStorage.setItem('cy_timezone', p.timezone);
    }
    if (p.theme) {
      CYApp.setTheme(p.theme, false);
      syncThemeBtns();
    }
    $('#set-motion').prop('checked', !!p.reduced_motion);
    CYApp.applyReducedMotion(!!p.reduced_motion);
  });

  $('#set-theme-seg .seg-btn').on('click', function () {
    var val = $(this).data('theme-val');
    CYApp.setTheme(val, true);
    syncThemeBtns();
    $('#set-msg').removeClass('text-danger').addClass('text-success').text('Theme updated.');
  });

  $('#set-motion').on('change', function () {
    CYApp.applyReducedMotion(this.checked);
    CYApi.patch('api/preferences.php', { reduced_motion: this.checked });
  });

  $('#set-save').on('click', function () {
    var tz = ($('#set-tz').val() || '').trim();
    var motion = $('#set-motion').is(':checked');
    var $msg = $('#set-msg').removeClass('text-danger text-success').text('');

    try { new Intl.DateTimeFormat('en-US', { timeZone: tz }); }
    catch (e) { $msg.addClass('text-danger').text('Invalid time zone. Keeping previous value.'); return; }

    CYApi.patch('api/preferences.php', {
      timezone: tz,
      theme: CYApp.getThemePref(),
      reduced_motion: motion
    }).done(function () {
      localStorage.setItem('cy_timezone', tz);
      CYApp.applyReducedMotion(motion);
      $msg.addClass('text-success').text('Preferences saved.');
      CYApp.notify('success', 'Preferences saved');
    }).fail(function (err) {
      $msg.addClass('text-danger').text(err.message);
    });
  });
});
JS;
require_once __DIR__ . '/includes/layout_end.php';
?>
