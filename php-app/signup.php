<?php
declare(strict_types=1);

require_once __DIR__ . '/api/bootstrap.php';
if (cy_current_user()) {
    header('Location: ' . cy_url('dashboard.php'));
    exit;
}

$pageTitle = 'Sign up — Choose Yourself';
$isPublicPage = true;
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/layout_start.php';
?>

<div class="auth-page">
  <div class="auth-card">
    <div style="margin-bottom:1.5rem">
      <h1 class="font-display" style="font-size:1.75rem;font-weight:700;color:var(--cyber-ink)">Choose yourself</h1>
      <p class="text-muted" style="margin-top:.25rem;font-size:.875rem">Create your account in seconds.</p>
    </div>

    <form id="signup-form" class="stack-sm">
      <div>
        <label class="label" for="signup-email">Email</label>
        <input id="signup-email" type="email" required class="cyber-input" autocomplete="email" placeholder="you@example.com" />
      </div>

      <div>
        <label class="label" for="signup-pw">Password</label>
        <div class="pw-wrap">
          <input id="signup-pw" type="password" required minlength="6" class="cyber-input" autocomplete="new-password" placeholder="At least 6 characters" />
          <button type="button" class="pw-toggle" data-pw-toggle="#signup-pw" aria-label="Show password">
            <svg class="pw-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="pw-eye-off hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="m1 1 22 22"/></svg>
          </button>
        </div>
      </div>

      <div id="signup-err" class="alert-box alert-box--danger hidden" role="alert"></div>

      <button id="signup-btn" type="submit" class="cyber-button cyber-button--primary cyber-button--lg cyber-button--block">Create account</button>

      <a href="<?= cy_e(cy_url('login.php')) ?>" class="text-primary" style="display:block;text-align:center;font-size:.78rem;font-weight:500;padding-top:.25rem">
        Already have an account? Log in
      </a>
    </form>
  </div>
</div>

<?php
$pageScript = <<<'JS'
$(function () {
  $('#signup-form').on('submit', function (e) {
    e.preventDefault();
    var $err = $('#signup-err').addClass('hidden').empty();
    var $btn = $('#signup-btn').prop('disabled', true).text('Creating…');

    CYApi.post('api/auth.php', {
      action: 'signup',
      email: $('#signup-email').val().trim(),
      password: $('#signup-pw').val(),
      timezone: CYApp.getTimezone()
    }).done(function () {
      window.location.href = CYApi.url('dashboard.php');
    }).fail(function (err) {
      $err.removeClass('hidden').text(err.message);
      $btn.prop('disabled', false).text('Create account');
    });
  });
});
JS;
require_once __DIR__ . '/includes/layout_end.php';
?>
