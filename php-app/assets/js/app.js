// Choose Yourself — Global UI Controller (jQuery)
window.CYApp = (function ($) {
  var toastTimer = null;
  var celebrateTimer = null;
  var activityModalOnSave = null;
  var activityModalEditing = null;
  var activeMenu = null;
  var deleteCallback = null;

  var XP_PER_COMPLETION = 20;
  var MILESTONES = [7, 30, 100];

  function esc(str) {
    return $('<div>').text(str == null ? '' : String(str)).html();
  }

  function pad(n) { return n < 10 ? '0' + n : '' + n; }

  function addDays(dateStr, days) {
    var d = new Date(dateStr + 'T00:00:00Z');
    d.setUTCDate(d.getUTCDate() + days);
    return d.getUTCFullYear() + '-' + pad(d.getUTCMonth() + 1) + '-' + pad(d.getUTCDate());
  }

  function isoWeekday(dateStr) {
    var js = new Date(dateStr + 'T00:00:00Z').getUTCDay();
    return js === 0 ? 7 : js;
  }

  function startOfWeek(dateStr) {
    return addDays(dateStr, -(isoWeekday(dateStr) - 1));
  }

  function todayInTz(tz) {
    try {
      return new Intl.DateTimeFormat('en-CA', {
        timeZone: tz || getTimezone(),
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
      }).format(new Date());
    } catch (e) {
      return new Date().toISOString().slice(0, 10);
    }
  }

  function formatSchedule(scheduleType, scheduledDays) {
    if (scheduleType === 'daily') return 'Daily';
    if (scheduleType === 'once') return 'One-time';
    var names = ['', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
    var days = (scheduledDays || []).map(Number).filter(function (d) { return d >= 1 && d <= 7; });
    days = days.filter(function (v, i, a) { return a.indexOf(v) === i; }).sort(function (a, b) { return a - b; });
    if (days.length === 0) return 'Selected days';
    if (days.length === 5 && days.join(',') === '1,2,3,4,5') return 'Weekdays';
    if (days.length === 2 && days.join(',') === '6,7') return 'Weekends';
    return days.map(function (d) { return names[d]; }).join(' · ');
  }

  function relativeDate(dateStr) {
    var today = todayInTz();
    var diff = Math.round((Date.parse(today + 'T00:00:00Z') - Date.parse(dateStr + 'T00:00:00Z')) / 86400000);
    if (diff <= 0) return 'Today';
    if (diff === 1) return 'Yesterday';
    if (diff < 7) return diff + ' days ago';
    return new Date(dateStr + 'T12:00:00Z').toLocaleDateString('en-US', { month: 'short', day: 'numeric', timeZone: 'UTC' });
  }

  function getTimezone() {
    var saved = localStorage.getItem('cy_timezone') || (window.CY_USER && window.CY_USER.timezone) || '';
    if (saved) return saved;
    try { return Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC'; } catch (e) { return 'UTC'; }
  }

  function getThemePref() {
    return localStorage.getItem('cy_theme') || (window.CY_USER && window.CY_USER.theme) || 'system';
  }

  function applyTheme(pref) {
    var isDark = pref === 'dark' || (pref === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
    $('html').toggleClass('dark', isDark).toggleClass('light', !isDark);
    updateThemeIcon(isDark);
  }

  function updateThemeIcon(isDark) {
    var $btn = $('#cy-theme-toggle');
    if (!$btn.length) return;
    $btn.attr('aria-label', isDark ? 'Switch to light theme' : 'Switch to dark theme')
        .attr('title', isDark ? 'Switch to light theme' : 'Switch to dark theme');
    if (isDark) {
      $btn.html('<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--cyber-warning)"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>');
    } else {
      $btn.html('<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:var(--cyber-primary)"><path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>');
    }
  }

  function setTheme(pref, persistServer) {
    localStorage.setItem('cy_theme', pref);
    applyTheme(pref);
    if (persistServer !== false && window.CY_USER) {
      CYApi.patch('api/preferences.php', { theme: pref }).catch(function () {});
    }
  }

  function applyReducedMotion(flag) {
    localStorage.setItem('cy_motion', flag ? 'reduced' : 'full');
    if (flag) $('html').attr('data-motion', 'reduced');
    else $('html').removeAttr('data-motion');
  }

  function notify(type, message, duration) {
    var $el = $('#cy-notification');
    if (!$el.length) return;
    $el.removeClass('hidden cyber-notification--success cyber-notification--warning cyber-notification--error cyber-notification--info')
       .addClass('cyber-notification--' + (type || 'info'));
    $el.find('.cyber-notification__text').text(message);
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(function () { $el.addClass('hidden'); }, duration || 3400);
  }

  function celebrate(streak, activityName) {
    var $ov = $('#cy-celebration');
    if (!$ov.length) return;
    $ov.find('#cy-cel-title').text(streak > 0 ? streak + ' Day Streak!' : 'Completed!');
    $ov.find('#cy-cel-sub').text(activityName || 'Activity complete');
    $ov.find('#cy-cel-xp').text('+' + XP_PER_COMPLETION + ' XP');
    $ov.removeClass('hidden');
    // Restart CSS animations
    $ov.find('.celebration-ring, .streak-spark, .streak-flame-pop, .celebration-core').each(function () {
      var el = this;
      el.style.animation = 'none';
      void el.offsetWidth;
      el.style.animation = '';
    });
    if (celebrateTimer) clearTimeout(celebrateTimer);
    celebrateTimer = setTimeout(function () { $ov.addClass('hidden'); }, 2000);
  }

  function showMilestone(streak) {
    var $m = $('#cy-milestone');
    if (!$m.length || MILESTONES.indexOf(Number(streak)) === -1) return;
    $m.find('#cy-milestone-days').text(streak + ' days');
    $m.removeClass('hidden');
  }

  // Global Activity Create / Edit Modal
  function updateModalIconPreview() {
    var name = $('#af-name').val() || '';
    var vis = CYIcons.getVisual(name);
    $('#af-icon-preview').css({ backgroundColor: vis.badgeBg, color: vis.labelColor }).html(CYIcons.svg(vis.icon));
  }

  function syncModalScheduleUI() {
    var st = $('#af-schedule-type').val() || 'daily';
    $('#af-schedule-seg .seg-btn').removeClass('is-active');
    $('#af-schedule-seg .seg-btn[data-val="' + st + '"]').addClass('is-active');
    $('#af-date-label').text(st === 'once' ? 'Date *' : 'Start date *');
    if (st === 'selected_days') $('#af-days-wrap').removeClass('hidden');
    else $('#af-days-wrap').addClass('hidden');
  }

  function openActivityModal(activity, onSave) {
    activityModalEditing = activity || null;
    activityModalOnSave = typeof onSave === 'function' ? onSave : null;
    var $modal = $('#cy-activity-modal');
    if (!$modal.length) return;

    var isEdit = !!(activity && activity.id);
    $('#af-modal-title').text(isEdit ? 'Edit activity' : 'New activity');
    $('#af-submit-btn').text(isEdit ? 'Save changes' : 'Create activity').prop('disabled', false);
    $('#af-name').val(isEdit ? activity.name : '');
    $('#af-schedule-type').val(isEdit ? activity.schedule_type : 'daily');
    $('#af-date').val(isEdit ? String(activity.start_date).slice(0, 10) : todayInTz());
    $('#af-category').val(isEdit && activity.category ? activity.category : '');
    $('#af-description').val(isEdit && activity.description ? activity.description : '');
    $('#af-target-type').val(isEdit && activity.target_type ? activity.target_type : 'none');
    $('#af-target-value').val(isEdit && activity.target_value != null ? activity.target_value : '');
    $('#af-target-unit').val(isEdit && activity.target_unit ? activity.target_unit : '');
    $('#af-error').addClass('hidden').text('');

    var days = (isEdit && Array.isArray(activity.scheduled_days)) ? activity.scheduled_days.map(Number) : [];
    $('#af-days-wrap input[type="checkbox"]').each(function () {
      var checked = days.indexOf(Number(this.value)) !== -1;
      this.checked = checked;
      $(this).closest('.weekday-pill').toggleClass('is-active', checked);
    });

    syncModalScheduleUI();
    updateModalIconPreview();
    $modal.removeClass('hidden');
    setTimeout(function () { $('#af-name').trigger('focus'); }, 40);
  }

  function closeActivityModal() {
    $('#cy-activity-modal').addClass('hidden');
    activityModalEditing = null;
    activityModalOnSave = null;
  }

  function openDeleteModal(name, onConfirm) {
    deleteCallback = onConfirm;
    $('#cy-delete-title').text('Delete "' + name + '"?');
    $('#cy-delete-modal').removeClass('hidden');
  }

  function closeDeleteModal() {
    $('#cy-delete-modal').addClass('hidden');
    deleteCallback = null;
  }

  function closeContextMenu() {
    if (activeMenu) {
      activeMenu.remove();
      activeMenu = null;
    }
  }

  function openContextMenu(anchorEl, items) {
    closeContextMenu();
    var rect = anchorEl.getBoundingClientRect();
    var $menu = $('<div class="cyber-menu" role="menu"></div>');
    items.forEach(function (item) {
      var $btn = $('<button type="button" class="cyber-menu__item" role="menuitem"></button>')
        .toggleClass('cyber-menu__item--danger', !!item.danger)
        .text(item.label)
        .on('click', function () {
          closeContextMenu();
          item.onClick();
        });
      $menu.append($btn);
    });
    $('body').append($menu);
    var menuW = $menu.outerWidth() || 184;
    var left = Math.max(8, Math.min(window.innerWidth - menuW - 8, rect.right - menuW));
    var top = Math.min(window.innerHeight - ($menu.outerHeight() || 160) - 8, rect.bottom + 6);
    $menu.css({ left: left + 'px', top: top + 'px' });
    activeMenu = $menu;
  }

  // Render reusable Player Status Hero Card HTML
  function renderPlayerHero(player, currentStreak, longestStreak, completedToday, scheduledToday, email) {
    var handle = (email || '').split('@')[0] || 'Explorer';
    var parts = handle.replace(/[._-]+/g, ' ').split(/\s+/).filter(Boolean);
    var displayName = parts.map(function (p) { return p.charAt(0).toUpperCase() + p.slice(1); }).join(' ') || 'Explorer';
    var initials = parts.length ? (parts[0][0] + (parts[1] ? parts[1][0] : '')).toUpperCase() : 'CY';
    var pct = Math.min(100, Math.max(4, Number(player.progressPercent || 0)));

    return (
      '<section class="hero-studio-card panel-pad" aria-label="Player status">' +
        '<div class="player-head">' +
          '<div class="row" style="gap:.875rem;min-width:0">' +
            '<div class="player-avatar" aria-hidden="true">' + esc(initials) + '<span class="player-avatar__level">' + esc(player.level) + '</span></div>' +
            '<div style="min-width:0">' +
              '<p style="font-size:.75rem;font-weight:500;color:var(--cyber-muted)">Welcome back</p>' +
              '<p class="font-display truncate" style="font-size:1.4rem;font-weight:700;color:var(--cyber-ink)">' + esc(displayName) + '</p>' +
            '</div>' +
          '</div>' +
          '<div class="player-xp-badge">' + Number(player.xp || 0).toLocaleString() + ' <span class="text-primary">XP</span></div>' +
        '</div>' +
        '<div class="row-wrap" style="margin-top:1rem">' +
          '<span class="cyber-chip cyber-chip--muted" style="color:var(--cyber-ink)"><span style="width:6px;height:6px;border-radius:50%;background:var(--cyber-primary)"></span>' + esc(player.rank) + '</span>' +
          '<span class="streak-pill streak-pill--active">' + CYIcons.flameSvg(13) + ' ' + Number(currentStreak || 0) + 'd streak</span>' +
          '<span class="cyber-chip cyber-chip--muted font-mono-ui">Best ' + Number(longestStreak || 0) + 'd</span>' +
        '</div>' +
        '<div class="hero-studio-subcard" style="margin-top:1rem;padding:1rem">' +
          '<div class="row-between" style="margin-bottom:.5rem">' +
            '<p class="font-display" style="font-size:.95rem;font-weight:700;color:var(--cyber-ink)">Level ' + esc(player.level) + ' progression</p>' +
            '<span class="font-mono-ui" style="font-size:.75rem;color:var(--cyber-ink)">' + Number(completedToday || 0) + '/' + Number(scheduledToday || 0) + ' today</span>' +
          '</div>' +
          '<div class="player-xp-bar-track"><div class="player-xp-bar-fill" style="width:' + pct + '%"></div></div>' +
          '<div class="row-between font-mono-ui" style="margin-top:.45rem;font-size:.7rem;color:var(--cyber-muted)">' +
            '<span>' + Number(player.xpIntoLevel || 0) + ' / ' + Number(player.xpForNextLevel || 100) + ' XP</span>' +
            '<span>' + Number(player.xpToNextLevel || 0).toLocaleString() + ' XP to Lv.' + (Number(player.level || 1) + 1) + '</span>' +
          '</div>' +
        '</div>' +
      '</section>'
    );
  }

  function renderAchievements(items, wide) {
    var unlocked = items.filter(function (a) { return a.unlocked; }).length;
    var cards = items.map(function (a) {
      var pct = a.goal > 0 ? Math.min(100, Math.round((a.progress / a.goal) * 100)) : 0;
      return (
        '<div class="achievement ' + (a.unlocked ? 'achievement--unlocked' : 'achievement--locked') + '">' +
          '<span class="achievement__icon" aria-hidden="true">' + esc(a.icon) + '</span>' +
          '<div class="flex-1">' +
            '<div class="row-between" style="gap:.5rem">' +
              '<p class="font-display truncate" style="font-size:.875rem;font-weight:600;color:var(--cyber-ink)">' + esc(a.title) + '</p>' +
              '<span class="font-mono-ui text-dim shrink-0" style="font-size:.75rem">' + esc(a.progress) + '/' + esc(a.goal) + '</span>' +
            '</div>' +
            '<p class="text-muted" style="font-size:.75rem;margin-top:.15rem">' + esc(a.description) + '</p>' +
            '<div class="player-xp-bar-track" style="height:6px;margin-top:.5rem">' +
              '<div class="player-xp-bar-fill" style="width:' + pct + '%;' + (a.unlocked ? '' : 'opacity:.45') + '"></div>' +
            '</div>' +
          '</div>' +
        '</div>'
      );
    }).join('');

    return (
      '<section class="cyber-panel panel-pad" aria-label="Achievements">' +
        '<div class="row-between">' +
          '<span class="cyber-eyebrow">Achievements</span>' +
          '<span class="cyber-chip cyber-chip--muted">' + unlocked + '/' + items.length + '</span>' +
        '</div>' +
        '<div class="' + (wide ? 'ach-grid-wide' : 'stack-xs') + '" style="' + (wide ? '' : 'margin-top:1rem') + '">' + cards + '</div>' +
      '</section>'
    );
  }

  function renderRecentHistory(items) {
    var inner = items.length > 0
      ? '<ul class="stack-xs" style="margin-top:.75rem;gap:.35rem">' + items.map(function (item) {
          var vis = CYIcons.getVisual(item.name, null, item.icon);
          return (
            '<li>' +
              '<a class="recent-row" href="' + esc(CYApi.url('activity.php?id=' + encodeURIComponent(item.activity_id))) + '">' +
                '<span class="recent-row__icon">' + CYIcons.svg(vis.icon) + '</span>' +
                '<div class="flex-1">' +
                  '<p class="truncate" style="font-size:.875rem;font-weight:500;color:var(--cyber-ink)">' + esc(item.name) + '</p>' +
                  '<p class="text-dim" style="font-size:.75rem">' + esc(relativeDate(item.completion_date)) + '</p>' +
                '</div>' +
                '<span class="cyber-chip cyber-chip--cyan font-mono-ui" style="border-radius:999px;font-size:.7rem">+' + XP_PER_COMPLETION + ' XP</span>' +
              '</a>' +
            '</li>'
          );
        }).join('') + '</ul>'
      : '<p class="text-muted" style="font-size:.875rem;margin-top:.75rem">No completions logged yet. Complete an activity to see your history here.</p>';

    return (
      '<section class="cyber-panel panel-pad" aria-label="Recent activity">' +
        '<div class="row-between">' +
          '<span class="cyber-eyebrow">Recent activity</span>' +
          '<span class="font-mono-ui text-dim" style="font-size:.75rem">' + items.length + ' logged</span>' +
        '</div>' +
        inner +
      '</section>'
    );
  }

  function bindGlobalEvents() {
    applyTheme(getThemePref());
    if (localStorage.getItem('cy_motion') === 'reduced' || (window.CY_USER && window.CY_USER.reduced_motion)) {
      applyReducedMotion(true);
    }

    // System theme change listener
    if (window.matchMedia) {
      window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
        if (getThemePref() === 'system') applyTheme('system');
      });
    }

    // Theme toggle button
    $(document).on('click', '#cy-theme-toggle', function () {
      var isDark = $('html').hasClass('dark');
      setTheme(isDark ? 'light' : 'dark', true);
    });

    // Logout buttons
    $(document).on('click', '[data-cy-logout]', function () {
      CYApi.post('api/auth.php', { action: 'logout' }).always(function () {
        window.location.href = CYApi.url('login.php');
      });
    });

    // Open Create Activity Modal from sidebar / mobile FAB
    $(document).on('click', '[data-cy-open-create]', function () {
      openActivityModal(null, function () {
        $(document).trigger('cy:activities-changed');
      });
    });

    // Modal controls
    $(document).on('click', '[data-cy-close-modal]', closeActivityModal);
    $(document).on('click', '#cy-activity-modal', function (e) {
      if (e.target === this) closeActivityModal();
    });
    $(document).on('input', '#af-name', updateModalIconPreview);
    $(document).on('click', '#af-schedule-seg .seg-btn', function () {
      $('#af-schedule-type').val($(this).data('val'));
      syncModalScheduleUI();
    });
    $(document).on('change', '#af-days-wrap input[type="checkbox"]', function () {
      $(this).closest('.weekday-pill').toggleClass('is-active', this.checked);
    });

    // Save Activity Modal submit
    $(document).on('submit', '#cy-activity-form', function (e) {
      e.preventDefault();
      var $err = $('#af-error').addClass('hidden').text('');
      var name = String($('#af-name').val() || '').trim();
      var scheduleType = $('#af-schedule-type').val() || 'daily';
      var startDate = $('#af-date').val() || todayInTz();
      var days = [];
      if (scheduleType === 'selected_days') {
        $('#af-days-wrap input[type="checkbox"]:checked').each(function () { days.push(Number(this.value)); });
        if (days.length === 0) {
          $err.removeClass('hidden').text('Choose at least one active weekday.');
          return;
        }
      }
      if (!name) {
        $err.removeClass('hidden').text('Activity name is required.');
        return;
      }

      var vis = CYIcons.getVisual(name);
      var payload = {
        name: name,
        schedule_type: scheduleType,
        start_date: startDate,
        scheduled_days: scheduleType === 'selected_days' ? days : null,
        icon: vis.icon,
        color: vis.color,
        category: String($('#af-category').val() || '').trim() || null,
        description: String($('#af-description').val() || '').trim() || null,
        target_type: $('#af-target-type').val() || 'none',
        target_value: $('#af-target-value').val() !== '' ? Number($('#af-target-value').val()) : null,
        target_unit: String($('#af-target-unit').val() || '').trim() || null,
        timezone: getTimezone()
      };

      var $btn = $('#af-submit-btn').prop('disabled', true).text('Saving…');
      var isEdit = !!(activityModalEditing && activityModalEditing.id);
      var req = isEdit
        ? CYApi.patch('api/activities.php?id=' + encodeURIComponent(activityModalEditing.id), payload)
        : CYApi.post('api/activities.php', payload);

      req.done(function (res) {
        var cb = activityModalOnSave;
        closeActivityModal();
        notify('success', isEdit ? 'Activity updated' : 'Added: ' + name);
        if (cb) cb(res.activity);
        $(document).trigger('cy:activities-changed');
      }).fail(function (err) {
        $err.removeClass('hidden').text(err.message);
        $btn.prop('disabled', false).text(isEdit ? 'Save changes' : 'Create activity');
      });
    });

    // Delete modal controls
    $(document).on('click', '[data-cy-close-delete]', closeDeleteModal);
    $(document).on('click', '#cy-delete-modal', function (e) {
      if (e.target === this) closeDeleteModal();
    });
    $(document).on('click', '#cy-delete-confirm', function () {
      var cb = deleteCallback;
      closeDeleteModal();
      if (cb) cb();
    });

    // Toast & Milestone close
    $(document).on('click', '#cy-notification-close', function () { $('#cy-notification').addClass('hidden'); });
    $(document).on('click', '#cy-milestone-close', function () { $('#cy-milestone').addClass('hidden'); });

    // Close context menu on outside click / Escape
    $(document).on('click', function (e) {
      if (activeMenu && !$(e.target).closest('.cyber-menu, [data-cy-menu-trigger]').length) {
        closeContextMenu();
      }
    });
    $(document).on('keydown', function (e) {
      if (e.key === 'Escape') {
        closeContextMenu();
        closeActivityModal();
        closeDeleteModal();
      }
    });

    // Password show/hide toggles
    $(document).on('click', '[data-pw-toggle]', function () {
      var target = $(this).data('pw-toggle');
      var $input = $(target);
      if (!$input.length) return;
      var showing = $input.attr('type') === 'text';
      $input.attr('type', showing ? 'password' : 'text');
      $(this).attr('aria-label', showing ? 'Show password' : 'Hide password');
      $(this).find('.pw-eye-open').toggleClass('hidden', !showing);
      $(this).find('.pw-eye-off').toggleClass('hidden', showing);
    });
  }

  $(bindGlobalEvents);

  return {
    XP_PER_COMPLETION: XP_PER_COMPLETION,
    MILESTONES: MILESTONES,
    esc: esc,
    addDays: addDays,
    isoWeekday: isoWeekday,
    startOfWeek: startOfWeek,
    todayInTz: todayInTz,
    formatSchedule: formatSchedule,
    relativeDate: relativeDate,
    getTimezone: getTimezone,
    getThemePref: getThemePref,
    setTheme: setTheme,
    applyReducedMotion: applyReducedMotion,
    notify: notify,
    celebrate: celebrate,
    showMilestone: showMilestone,
    openActivityModal: openActivityModal,
    closeActivityModal: closeActivityModal,
    openDeleteModal: openDeleteModal,
    openContextMenu: openContextMenu,
    renderPlayerHero: renderPlayerHero,
    renderAchievements: renderAchievements,
    renderRecentHistory: renderRecentHistory
  };
})(jQuery);
