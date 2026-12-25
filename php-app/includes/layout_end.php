<?php
declare(strict_types=1);
$cyUser = $cyUser ?? cy_current_user();
$hasAuth = $cyUser !== null;
?>
    </main>

    <footer class="app-footer">
      <div class="app-footer__rule"></div>
      <p class="app-footer__text">Choose Yourself</p>
    </footer>
  </div>

  <?php if ($hasAuth): ?>
    <nav class="cyber-mobile-nav" aria-label="Mobile">
      <div class="floating-dock">
        <a href="<?= cy_e(cy_url('dashboard.php')) ?>" class="floating-dock-link<?= ($activeNav ?? '') === 'dashboard' ? ' floating-dock-link--active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11.5 12 4l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-8.5Z"/></svg>
          <span>Today</span>
        </a>
        <a href="<?= cy_e(cy_url('activities.php')) ?>" class="floating-dock-link<?= ($activeNav ?? '') === 'activities' ? ' floating-dock-link--active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="16" rx="4"/><path d="m8.5 12 2.4 2.4 4.6-5"/></svg>
          <span>Library</span>
        </a>
        <button type="button" class="floating-fab" aria-label="Add new activity" data-cy-open-create>
          <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
        </button>
        <a href="<?= cy_e(cy_url('calendar.php')) ?>" class="floating-dock-link<?= ($activeNav ?? '') === 'calendar' ? ' floating-dock-link--active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/><path d="M8 3v4M16 3v4M4 9h16"/></svg>
          <span>Calendar</span>
        </a>
        <a href="<?= cy_e(cy_url('statistics.php')) ?>" class="floating-dock-link<?= ($activeNav ?? '') === 'statistics' ? ' floating-dock-link--active' : '' ?>">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20V11M10 20V5M16 20v-7M22 20H2"/></svg>
          <span>Stats</span>
        </a>
      </div>
    </nav>
  <?php endif; ?>

  <!-- Global Create / Edit Activity Modal -->
  <div id="cy-activity-modal" class="cyber-modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="af-modal-title">
    <div class="cyber-modal">
      <div class="modal-header">
        <div>
          <h2 id="af-modal-title" class="font-display" style="font-size:1.35rem;font-weight:700;color:var(--cyber-ink)">New activity</h2>
          <p class="text-muted" style="font-size:.78rem;margin-top:.15rem">Track anything you choose — icon updates automatically.</p>
        </div>
        <button type="button" class="header-icon-btn" aria-label="Close modal" data-cy-close-modal>
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
      </div>

      <form id="cy-activity-form" class="stack-sm">
        <div>
          <label class="label" for="af-name">Activity name *</label>
          <div class="row" style="gap:.625rem">
            <span id="af-icon-preview" style="display:grid;place-items:center;width:2.75rem;height:2.75rem;flex-shrink:0;border-radius:12px;border:1px solid var(--cyber-line)" aria-hidden="true"></span>
            <input id="af-name" type="text" class="cyber-input flex-1" maxlength="120" required placeholder="e.g. Morning Run, Study, Watch a movie" />
          </div>
        </div>

        <div>
          <label class="label">Schedule *</label>
          <input type="hidden" id="af-schedule-type" value="daily" />
          <div id="af-schedule-seg" class="seg-grid-3">
            <button type="button" class="seg-btn is-active" data-val="daily">Daily</button>
            <button type="button" class="seg-btn" data-val="selected_days">Weekdays</button>
            <button type="button" class="seg-btn" data-val="once">One-time</button>
          </div>
        </div>

        <div>
          <label id="af-date-label" class="label" for="af-date">Start date *</label>
          <input id="af-date" type="date" class="cyber-input" required />
        </div>

        <fieldset id="af-days-wrap" class="hidden">
          <legend class="label">Active days *</legend>
          <div class="row-wrap" style="gap:.375rem">
            <?php foreach ([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'] as $num => $lbl): ?>
              <label class="weekday-pill">
                <input type="checkbox" value="<?= $num ?>" class="sr-only" />
                <?= $lbl ?>
              </label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <details style="border-radius:10px;border:1px solid var(--cyber-line);background:var(--cyber-tile-bg);padding:.65rem .85rem">
          <summary style="cursor:pointer;font-size:.82rem;font-weight:600;color:var(--cyber-muted)">Optional details (label, target, notes)</summary>
          <div class="stack-xs" style="margin-top:.75rem">
            <div>
              <label class="label" for="af-category">Label / category</label>
              <input id="af-category" type="text" class="cyber-input" maxlength="80" placeholder="Optional — e.g. Health, Fun, Study" />
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:.5rem">
              <div>
                <label class="label" for="af-target-type">Target</label>
                <select id="af-target-type" class="cyber-input">
                  <option value="none">None</option>
                  <option value="duration">Duration</option>
                  <option value="quantity">Quantity</option>
                </select>
              </div>
              <div>
                <label class="label" for="af-target-value">Amount</label>
                <input id="af-target-value" type="number" step="any" min="0.01" class="cyber-input" placeholder="30" />
              </div>
              <div>
                <label class="label" for="af-target-unit">Unit</label>
                <input id="af-target-unit" type="text" class="cyber-input" maxlength="32" placeholder="min / pages" />
              </div>
            </div>
            <div>
              <label class="label" for="af-description">Notes</label>
              <textarea id="af-description" class="cyber-input" maxlength="2000" placeholder="Optional notes…"></textarea>
            </div>
          </div>
        </details>

        <p id="af-error" class="alert-box alert-box--danger hidden" role="alert"></p>

        <button id="af-submit-btn" type="submit" class="cyber-button cyber-button--primary cyber-button--lg cyber-button--block">Create activity</button>
      </form>
    </div>
  </div>

  <!-- Global Delete Confirmation Modal -->
  <div id="cy-delete-modal" class="cyber-modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="cy-delete-title">
    <div class="cyber-modal stack-sm">
      <p class="cyber-eyebrow text-danger">Destructive action</p>
      <h2 id="cy-delete-title" class="font-display" style="font-size:1.15rem;font-weight:700;color:var(--cyber-ink)">Delete activity?</h2>
      <p class="text-muted" style="font-size:.875rem">History will be permanently removed. Prefer Archive to keep history while hiding it from the dashboard.</p>
      <div class="row-wrap" style="padding-top:.25rem">
        <button type="button" class="cyber-button cyber-button--secondary" data-cy-close-delete>Cancel</button>
        <button type="button" id="cy-delete-confirm" class="cyber-button cyber-button--danger">Delete forever</button>
      </div>
    </div>
  </div>

  <!-- Global Toast Notification -->
  <div id="cy-notification" class="cyber-notification hidden" role="status" aria-live="polite">
    <span class="cyber-notification__dot" aria-hidden="true"></span>
    <span class="cyber-notification__text flex-1"></span>
    <button type="button" id="cy-notification-close" aria-label="Dismiss notification" style="border:0;background:transparent;color:var(--cyber-muted);padding:0;font-size:1rem;line-height:1">×</button>
  </div>

  <!-- Global Completion Streak Animation -->
  <div id="cy-celebration" class="celebration-overlay hidden" role="status" aria-label="Activity completed streak animation">
    <div style="position:relative;display:flex;align-items:center;justify-content:center">
      <span class="celebration-ring" aria-hidden="true"></span>
      <span class="celebration-ring celebration-ring--inner" aria-hidden="true"></span>
      <span class="streak-spark" style="top:-16px;left:32px;width:8px;height:8px;animation-delay:80ms"></span>
      <span class="streak-spark" style="top:-8px;right:40px;width:10px;height:10px;background:#fde047;animation-delay:160ms"></span>
      <span class="streak-spark" style="top:24px;right:-12px;width:6px;height:6px;background:#fef08a;animation-delay:220ms"></span>
      <span class="streak-spark" style="top:32px;left:-12px;width:8px;height:8px;animation-delay:140ms"></span>
      <div class="celebration-core">
        <div class="celebration-flame-badge">
          <svg class="streak-flame-pop" width="36" height="36" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M12 22c4.4 0 8-3.4 8-7.6 0-2.4-1.2-4.4-3.2-6.1-2.3-1.9-4-4.4-4.4-7.3-.2-1.1-1.6-1.5-2.3-.6-2.3 2.7-2.9 5.2-1.6 7.9-1.5-.3-2.5-1.2-3.1-2.6-.5-1.1-2-1.2-2.6-.1A9.4 9.4 0 0 0 4 14.4C4 18.6 7.6 22 12 22Z" fill="currentColor"/>
            <path d="M12 19.4c1.9 0 3.4-1.5 3.4-3.3 0-2-1.7-3.1-3.4-5.2-1.7 2.1-3.4 3.2-3.4 5.2 0 1.8 1.5 3.3 3.4 3.3Z" fill="#FFFFFF"/>
          </svg>
        </div>
        <p id="cy-cel-title" class="font-display" style="margin-top:.75rem;font-size:1.25rem;font-weight:700;color:#e2dbc9">1 Day Streak!</p>
        <p id="cy-cel-sub" class="truncate" style="margin-top:.15rem;max-width:14rem;font-size:.75rem;color:#b8ac94">Activity complete</p>
        <span id="cy-cel-xp" class="font-mono-ui" style="margin-top:.5rem;border-radius:999px;background:rgba(250,204,21,.15);padding:.2rem .75rem;font-size:.75rem;font-weight:700;color:#facc15">+20 XP</span>
      </div>
    </div>
  </div>
</div>

<script src="<?= cy_e(cy_url('assets/js/jquery.min.js')) ?>"></script>
<script src="<?= cy_e(cy_url('assets/js/icons.js')) ?>"></script>
<script src="<?= cy_e(cy_url('assets/js/api.js')) ?>"></script>
<script src="<?= cy_e(cy_url('assets/js/app.js')) ?>"></script>
<?php if (isset($pageScript) && $pageScript): ?>
<script><?= $pageScript ?></script>
<?php endif; ?>
</body>
</html>
