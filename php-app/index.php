<?php
declare(strict_types=1);

$pageTitle = 'Choose Yourself — Your life. Your choices.';
$isPublicPage = true;
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/layout_start.php';
?>

<!-- Page 1: Full-Viewport Hero + Dual CTAs + 3 Fanned Showcase Cards -->
<section class="landing-hero" aria-label="Choose Yourself showcase">
  <div class="landing-hero__top">
    <div class="landing-pill">
      <span class="landing-pill__dot" aria-hidden="true"></span>
      <span>Personal momentum &amp; streak ledger</span>
    </div>
    <h1 class="landing-hero__title">
      Your life. <span class="text-primary">Your choices.</span><br />
      Build streaks that last.
    </h1>
    <p class="landing-hero__sub">
      Choose Yourself helps you turn anything you choose — fitness, reading, gaming, coding, or hobbies — into clear daily habits, streaks, and XP.
    </p>

    <div class="landing-hero__ctas">
      <a href="<?= cy_e(cy_url('signup.php')) ?>" class="cta-umber">
        <span>Get Started Free</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M5 12h14M13 5l7 7-7 7"/>
        </svg>
      </a>
      <a href="<?= cy_e(cy_url($cyUser ? 'dashboard.php' : 'login.php')) ?>" class="cta-ink">
        <span>Open Dashboard</span>
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <circle cx="12" cy="12" r="9"/>
          <path d="m10 8 6 4-6 4V8Z" fill="currentColor" stroke="none"/>
        </svg>
      </a>
    </div>
  </div>

  <!-- 3-Card Showcase Fan -->
  <div class="fan-grid">
    <!-- Left Card: Weekly Progress Bar Chart -->
    <div class="fan-card fan-card--left" aria-label="Weekly progress chart preview">
      <div class="row-between">
        <p class="font-display" style="font-size:.9rem;font-weight:700;color:var(--cyber-ink)">Weekly Progress</p>
        <span class="cyber-chip cyber-chip--muted" style="border-radius:999px;font-size:.68rem">This week ⌄</span>
      </div>

      <div class="row" style="gap:1rem;margin-top:.65rem;font-size:.75rem">
        <span class="text-muted"><strong id="lp-completed-total" class="font-mono-ui text-ink">13</strong> Completed</span>
        <span class="streak-pill streak-pill--active">12d Streak</span>
      </div>

      <div class="bar-chart">
        <?php
        $bars = [
            ['day' => '12', 'h' => 34, 'tone' => 'muted'],
            ['day' => '13', 'h' => 26, 'tone' => 'ink'],
            ['day' => '14', 'h' => 54, 'tone' => 'primary'],
            ['day' => '15', 'h' => 48, 'tone' => 'primary'],
            ['day' => '16', 'h' => 76, 'tone' => 'primary'],
            ['day' => '17', 'h' => 64, 'tone' => 'ink'],
            ['day' => '18', 'h' => 67, 'tone' => 'primary', 'hi' => true],
            ['day' => '19', 'h' => 22, 'tone' => 'muted'],
        ];
        foreach ($bars as $bar):
        ?>
          <div class="bar-col">
            <?php if (!empty($bar['hi'])): ?>
              <span id="lp-bar-pct" class="bar-badge">67%</span>
            <?php endif; ?>
            <div class="bar-track">
              <span<?= !empty($bar['hi']) ? ' id="lp-bar-hi"' : '' ?> class="bar-fill bar-fill--<?= $bar['tone'] ?>" style="height:<?= $bar['h'] ?>%"></span>
            </div>
            <span class="font-mono-ui text-muted" style="font-size:.62rem"><?= $bar['day'] ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Center Card: Interactive Today's Activities -->
    <div class="fan-card fan-card--center" aria-label="Interactive daily activities preview">
      <div class="row-between">
        <div>
          <p class="font-display" style="font-size:1rem;font-weight:700;color:var(--cyber-ink)">Today's Activities</p>
          <p id="lp-xp-label" class="font-mono-ui text-primary" style="font-size:.68rem">2,840 XP · +25 each</p>
        </div>
        <a href="<?= cy_e(cy_url('dashboard.php')) ?>" class="cyber-chip cyber-chip--muted" style="border-radius:999px;color:var(--cyber-ink);font-size:.68rem">Manage ›</a>
      </div>

      <div class="preview-hint">+ Click any row to test completion</div>

      <div id="lp-preview-list" class="stack-xs" style="margin-top:.625rem"></div>
    </div>

    <!-- Right Card: Streak Timeline -->
    <div class="fan-card fan-card--right" aria-label="Streak timeline preview">
      <div class="row-between">
        <p class="font-display" style="font-size:.9rem;font-weight:700;color:var(--cyber-ink)">Streak Timeline</p>
        <a href="<?= cy_e(cy_url('activities.php')) ?>" class="cyber-chip cyber-chip--muted" style="border-radius:999px;font-size:.68rem">Manage ›</a>
      </div>

      <div class="timeline-wrap">
        <div class="timeline-line" aria-hidden="true">
          <span class="timeline-diamond"></span>
          <span class="timeline-stem"></span>
        </div>
        <div class="timeline-lane">
          <div class="timeline-pill" style="width:64%;margin-left:4%;background:var(--cyber-ink);color:var(--cyber-bg)">Morning Run · 14d</div>
        </div>
        <div class="timeline-lane">
          <div class="timeline-pill" style="width:58%;margin-left:18%;background:var(--cyber-panel);border:1px solid var(--cyber-line);color:var(--cyber-ink)">Coding Practice · 9d</div>
        </div>
        <div class="timeline-lane">
          <div class="timeline-pill" style="width:52%;margin-left:34%;background:var(--cyber-primary);color:var(--cyber-on-primary)">Gaming · 5d</div>
        </div>
        <div class="timeline-lane">
          <div class="timeline-pill" style="width:62%;margin-left:10%;background:var(--cyber-ink);color:var(--cyber-bg);opacity:.9">Read 10 Pages · 7d</div>
        </div>
      </div>

      <div class="row-between font-mono-ui text-muted" style="margin-top:.75rem;padding:0 .25rem;font-size:.62rem">
        <?php foreach (['08', '09', '10', '11', '12', '13', '14', '15'] as $d): ?>
          <span><?= $d ?></span>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- Page 2: Core Principles + Activity Matrix + Closing CTA -->
<div class="landing-section2">
  <section class="principles-grid" aria-label="Core principles">
    <div class="stack-xs">
      <div class="row" style="gap:.625rem">
        <span class="header-icon-btn" style="color:var(--cyber-primary);width:2.25rem;height:2.25rem" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3L12 3Z"/></svg>
        </span>
        <h2 class="font-display" style="font-size:1.125rem;font-weight:700;color:var(--cyber-ink)">Any activity</h2>
      </div>
      <p class="text-muted" style="font-size:.875rem;max-width:38ch">No catalogs or forced categories. If it matters to you, it belongs in your schedule.</p>
    </div>

    <div class="stack-xs">
      <div class="row" style="gap:.625rem">
        <span class="header-icon-btn" style="color:var(--cyber-primary);width:2.25rem;height:2.25rem" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22c4.4 0 8-3.4 8-7.6 0-2.4-1.2-4.4-3.2-6.1-2.3-1.9-4-4.4-4.4-7.3-.2-1.1-1.6-1.5-2.3-.6-2.3 2.7-2.9 5.2-1.6 7.9-1.5-.3-2.5-1.2-3.1-2.6-.5-1.1-2-1.2-2.6-.1A9.4 9.4 0 0 0 4 14.4C4 18.6 7.6 22 12 22Z"/></svg>
        </span>
        <h2 class="font-display" style="font-size:1.125rem;font-weight:700;color:var(--cyber-ink)">Fair streaks</h2>
      </div>
      <p class="text-muted" style="font-size:.875rem;max-width:38ch">Schedule-aware streak engine. Missed required days break streaks; rest days never do.</p>
    </div>

    <div class="stack-xs">
      <div class="row" style="gap:.625rem">
        <span class="header-icon-btn" style="color:var(--cyber-primary);width:2.25rem;height:2.25rem" aria-hidden="true">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="m7 14 4-4 4 4 5-6"/></svg>
        </span>
        <h2 class="font-display" style="font-size:1.125rem;font-weight:700;color:var(--cyber-ink)">Real history</h2>
      </div>
      <p class="text-muted" style="font-size:.875rem;max-width:38ch">XP, levels, achievements, calendar, and analytics derived strictly from completed days.</p>
    </div>
  </section>

  <section class="matrix-grid">
    <div class="stack-sm" style="max-width:54ch">
      <h2 class="font-display" style="font-size:clamp(1.5rem,3vw,1.875rem);font-weight:700;color:var(--cyber-ink)">Track anything. Keep streaks fair.</h2>
      <p class="text-muted" style="font-size:.95rem">
        Choose daily schedules, specific weekdays, or one-time tasks. Rest days never break your streak, and uncompleted today stays pending until the day ends.
      </p>
    </div>

    <div class="cyber-panel panel-pad">
      <p class="text-muted" style="font-size:.75rem;font-weight:500">Anything you choose</p>
      <div id="lp-examples" class="row-wrap" style="margin-top:.75rem"></div>
    </div>
  </section>

  <section class="hero-studio-card" style="padding:2rem 2.25rem">
    <div class="row-wrap" style="justify-content:space-between;gap:1.5rem">
      <div style="max-width:50ch">
        <h2 class="font-display" style="font-size:clamp(1.5rem,3vw,1.875rem);font-weight:700;color:var(--cyber-ink)">Small actions. Lasting progress.</h2>
        <p class="text-muted" style="margin-top:.5rem;font-size:.95rem">Add your first activity in under a minute and build the streak that matters to you.</p>
      </div>
      <div class="row-wrap" style="gap:.75rem">
        <a href="<?= cy_e(cy_url('signup.php')) ?>" class="cyber-button cyber-button--primary cyber-button--lg">Create free account</a>
        <a href="<?= cy_e(cy_url('login.php')) ?>" class="cyber-button cyber-button--secondary cyber-button--lg">Log in</a>
      </div>
    </div>
  </section>
</div>

<?php
$pageScript = <<<'JS'
$(function () {
  var preview = [
    { icon: 'run', label: 'Daily · 30 min', name: 'Morning run', streak: 11, done: true },
    { icon: 'book', label: 'Daily · 10 pages', name: 'Read a book', streak: 4, done: true },
    { icon: 'gamepad', label: 'Fridays · Relax', name: 'Gaming', streak: 2, done: false }
  ];

  var examples = [
    { icon: 'dumbbell', label: 'Exercise' },
    { icon: 'book', label: 'Reading' },
    { icon: 'film', label: 'Movies' },
    { icon: 'gamepad', label: 'Games' },
    { icon: 'code', label: 'Coding' },
    { icon: 'utensils', label: 'Cooking' },
    { icon: 'plane', label: 'Travelling' },
    { icon: 'music', label: 'Guitar' },
    { icon: 'leaf', label: 'Plants' },
    { icon: 'check', label: 'One-time tasks' }
  ];

  function renderPreview() {
    var doneCount = preview.filter(function (p) { return p.done; }).length;
    var pct = Math.round((doneCount / preview.length) * 100);
    var xp = 2790 + doneCount * 25;
    $('#lp-completed-total').text(doneCount + 11);
    $('#lp-bar-pct').text(pct + '%');
    $('#lp-bar-hi').css('height', Math.max(32, pct) + '%');
    $('#lp-xp-label').text(xp.toLocaleString() + ' XP · +25 each');

    var html = preview.map(function (p, i) {
      return (
        '<button type="button" class="preview-row" data-idx="' + i + '" aria-pressed="' + p.done + '">' +
          '<span class="preview-check ' + (p.done ? 'is-done' : '') + '">' +
            '<svg width="12" height="12" viewBox="0 0 14 14" fill="none"><path d="M2.5 7.2L5.5 10.2L11.5 3.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
          '</span>' +
          '<span class="preview-icon">' + CYIcons.svg(p.icon) + '</span>' +
          '<div class="flex-1">' +
            '<p class="truncate" style="font-size:.78rem;font-weight:600;' + (p.done ? 'text-decoration:line-through;text-decoration-color:#facc15;text-decoration-thickness:2px;color:var(--cyber-muted)' : 'color:var(--cyber-ink)') + '">' + CYApp.esc(p.name) + '</p>' +
            '<p class="truncate text-muted" style="font-size:.66rem">' + CYApp.esc(p.label) + '</p>' +
          '</div>' +
          '<span class="streak-pill streak-pill--active">' + (p.done ? p.streak + 1 : p.streak) + 'd</span>' +
        '</button>'
      );
    }).join('');
    $('#lp-preview-list').html(html);
  }

  $(document).on('click', '#lp-preview-list .preview-row', function () {
    var i = Number($(this).data('idx'));
    preview[i].done = !preview[i].done;
    renderPreview();
  });

  $('#lp-examples').html(examples.map(function (e) {
    return '<span class="example-tag">' + CYIcons.svg(e.icon) + '<span>' + CYApp.esc(e.label) + '</span></span>';
  }).join(''));

  renderPreview();
});
JS;
require_once __DIR__ . '/includes/layout_end.php';
?>
