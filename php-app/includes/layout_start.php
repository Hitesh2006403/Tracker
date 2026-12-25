<?php
declare(strict_types=1);

$activeNav = $activeNav ?? '';
$cyUser = $cyUser ?? cy_current_user();
$hasAuth = $cyUser !== null;

function cy_brand_mark_html(): string
{
    return '<span class="brand-mark">'
        . '<span class="brand-mark__icon" aria-hidden="true">'
        . '<svg width="18" height="18" viewBox="0 0 24 24" fill="none">'
        . '<path d="M17.2 15.8A6.5 6.5 0 1 1 13.5 5.6" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>'
        . '<path d="M11.5 12.5 18.5 5.5M14 5.5h4.5V10" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>'
        . '</svg>'
        . '</span>'
        . '<span class="brand-mark__text">Choose Yourself</span>'
        . '</span>';
}

$navLinks = [
    ['key' => 'dashboard', 'href' => cy_url('dashboard.php'), 'label' => 'Dashboard', 'mobile' => 'Today', 'svg' => '<path d="M3 11.5 12 4l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-8.5Z"/>'],
    ['key' => 'activities', 'href' => cy_url('activities.php'), 'label' => 'Activities', 'mobile' => 'Library', 'svg' => '<rect x="4" y="4" width="16" height="16" rx="4"/><path d="m8.5 12 2.4 2.4 4.6-5"/>'],
    ['key' => 'calendar', 'href' => cy_url('calendar.php'), 'label' => 'Calendar', 'mobile' => 'Calendar', 'svg' => '<path d="M5 5h14a1 1 0 0 1 1 1v13a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1Z"/><path d="M8 3v4M16 3v4M4 9h16"/>'],
    ['key' => 'statistics', 'href' => cy_url('statistics.php'), 'label' => 'Statistics', 'mobile' => 'Stats', 'svg' => '<path d="M4 20V11M10 20V5M16 20v-7M22 20H2"/>'],
    ['key' => 'settings', 'href' => cy_url('settings.php'), 'label' => 'Settings', 'mobile' => 'Settings', 'svg' => '<path d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065Z"/><circle cx="12" cy="12" r="3"/>'],
];
?>
<div class="app-shell<?= $hasAuth ? ' has-auth' : '' ?>">
  <div class="app-bg" aria-hidden="true"></div>

  <?php if ($hasAuth): ?>
    <aside class="cyber-sidebar" aria-label="Sidebar">
      <div class="cyber-sidebar__brand">
        <a href="<?= cy_e(cy_url('index.php')) ?>" aria-label="Choose Yourself home"><?= cy_brand_mark_html() ?></a>
      </div>
      <div class="cyber-sidebar__body">
        <nav class="cyber-sidebar__nav" aria-label="Primary">
          <?php foreach ($navLinks as $link): ?>
            <a href="<?= cy_e($link['href']) ?>" class="cyber-sidebar-link<?= $activeNav === $link['key'] ? ' cyber-sidebar-link--active' : '' ?>">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $link['svg'] ?></svg>
              <span><?= cy_e($link['label']) ?></span>
            </a>
          <?php endforeach; ?>
        </nav>

        <div class="cyber-sidebar__footer">
          <button type="button" class="cyber-button cyber-button--primary cyber-button--block" data-cy-open-create>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            <span>New activity</span>
          </button>

          <div class="sidebar-user-card">
            <p class="sidebar-user-card__label">Signed in as</p>
            <p class="sidebar-user-card__email truncate"><?= cy_e($cyUser['email']) ?></p>
          </div>
        </div>
      </div>
    </aside>
  <?php endif; ?>

  <header class="cyber-header">
    <div class="cyber-header__inner">
      <a href="<?= cy_e(cy_url('index.php')) ?>" class="cyber-header__brand" aria-label="Choose Yourself home">
        <?= cy_brand_mark_html() ?>
      </a>

      <div class="cyber-header__actions">
        <button type="button" id="cy-theme-toggle" class="header-icon-btn" aria-label="Toggle theme" title="Toggle theme">
          <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
          </svg>
        </button>

        <?php if ($hasAuth): ?>
          <a href="<?= cy_e(cy_url('settings.php')) ?>" class="header-icon-btn header-settings-mobile" aria-label="Settings" title="Settings">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
          </a>
          <button type="button" class="cyber-button cyber-button--ghost cyber-button--sm" data-cy-logout>Log out</button>
        <?php else: ?>
          <a href="<?= cy_e(cy_url('login.php')) ?>" class="cyber-button cyber-button--ghost cyber-button--sm">Log in</a>
          <a href="<?= cy_e(cy_url('signup.php')) ?>" class="cyber-button cyber-button--primary cyber-button--sm">Sign up</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <div class="app-content">
    <main class="app-main">
