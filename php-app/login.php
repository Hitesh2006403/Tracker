<?php
declare(strict_types=1);

require_once __DIR__ . '/api/bootstrap.php';
if (cy_current_user()) {
    header('Location: ' . cy_url('dashboard.php'));
    exit;
}

$pageTitle = 'Log in — Choose Yourself';
$isPublicPage = true;
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/layout_start.php';
?>

<div class="auth-page">
  <div class="auth-card">
    <div style="margin-bottom:1.5rem">
      <h1 class="font-display" style="font-size:1.75rem;font-weight:700;color:var(--cyber-ink)">Welcome back</h1>
      <p class="text-muted" style="margin-top:.25rem;font-size:.875rem">Log in to your account to continue.</p>
    </div>

    <form id="login-form" class="stack-sm">
      <div>
        <label class="label" for="login-email">Email</label>
        <input id="login-email" type="email" required class="cyber-input" autocomplete="email" placeholder="you@example.com" />
      </div>

      <div>
        <label class="label" for="login-pw">Password</label>
        <div class="pw-wrap">
          <input id="login-pw" type="password" required class="cyber-input" autocomplete="current-password" placeholder="Enter your password" />
          <button type="button" class="pw-toggle" data-pw-toggle="#login-pw" aria-label="Show password">
            <svg class="pw-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8Z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg class="pw-eye-off hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><path d="m1 1 22 22"/></svg>
          </button>
        </div>
      </div>

      <div id="login-err" class="alert-box alert-box--danger hidden" role="alert"></div>
      <div id="login-msg" class="alert-box alert-box--success hidden" role="status"></div>

      <button id="login-btn" type="submit" class="cyber-button cyber-button--primary cyber-button--lg cyber-button--block">Log in</button>

      <div class="row-between" style="padding-top:.25rem;font-size:.78rem;font-weight:500">
        <a href="<?= cy_e(cy_url('signup.php')) ?>" class="text-primary">Create account</a>
        <button id="forgot-btn" type="button" class="text-muted" style="border:0;background:transparent;padding:0">Forgot password?</button>
      </div>
    </form>
  </div>
</div>

<?php
$pageScript = <<<'JS'
$(function () {
  $('#login-form').on('submit', function (e) {
    e.preventDefault();
    var $err = $('#login-err').addClass('hidden').empty();
    var $msg = $('#login-msg').addClass('hidden').empty();
    var $btn = $('#login-btn').prop('disabled', true).text('Logging in…');

    CYApi.post('api/auth.php', {
      action: 'login',
      email: $('#login-email').val().trim(),
      password: $('#login-pw').val()
    }).done(function () {
      window.location.href = CYApi.url('dashboard.php');
    }).fail(function (err) {
      $err.removeClass('hidden').text(err.message);
      $btn.prop('disabled', false).text('Log in');
    });
  });

  $('#forgot-btn').on('click', function () {
    var $err = $('#login-err').addClass('hidden').empty();
    var $msg = $('#login-msg').addClass('hidden').empty();
    var email = ($('#login-email').val() || '').trim();
    if (!email) {
      $err.removeClass('hidden').text('Enter your email above first, then click Forgot password.');
      return;
    }
    CYApi.post('api/auth.php', { action: 'reset_request', email: email })
      .done(function (res) {
        var html = '<span>' + CYApp.esc(res.message) + '</span>';
        if (res.reset_url) {
          html += '<br/><a href="' + CYApp.esc(res.reset_url) + '" style="text-decoration:underline;font-weight:700">Open password reset page →</a>';
        }
        $msg.removeClass('hidden').html(html);
      })
      .fail(function (err) {
        $err.removeClass('hidden').text(err.message);
      });
  });
});
JS;
require_once __DIR__ . '/includes/layout_end.php';
?>
