<?php
declare(strict_types=1);

$token = isset($_GET['token']) ? trim((string)$_GET['token']) : '';
$pageTitle = 'Reset Password — Choose Yourself';
$isPublicPage = true;
require_once __DIR__ . '/includes/head.php';
require_once __DIR__ . '/includes/layout_start.php';
?>

<div class="auth-page">
  <div class="auth-card">
    <div style="margin-bottom:1.5rem">
      <h1 class="font-display" style="font-size:1.75rem;font-weight:700;color:var(--cyber-ink)">Reset password</h1>
      <p class="text-muted" style="margin-top:.25rem;font-size:.875rem">Choose a new password for your account.</p>
    </div>

    <form id="reset-form" class="stack-sm">
      <input id="reset-token" type="hidden" value="<?= cy_e($token) ?>" />
      <div>
        <label class="label" for="reset-pw">New password</label>
        <input id="reset-pw" type="password" required minlength="6" class="cyber-input" placeholder="At least 6 characters" />
      </div>

      <div id="reset-err" class="alert-box alert-box--danger hidden" role="alert"></div>
      <div id="reset-msg" class="alert-box alert-box--success hidden" role="status"></div>

      <button id="reset-btn" type="submit" class="cyber-button cyber-button--primary cyber-button--lg cyber-button--block">Update password</button>
      <a href="<?= cy_e(cy_url('login.php')) ?>" class="text-primary" style="display:block;text-align:center;font-size:.78rem;font-weight:500">Back to Log in</a>
    </form>
  </div>
</div>

<?php
$pageScript = <<<'JS'
$(function () {
  $('#reset-form').on('submit', function (e) {
    e.preventDefault();
    var $err = $('#reset-err').addClass('hidden').empty();
    var $msg = $('#reset-msg').addClass('hidden').empty();
    var $btn = $('#reset-btn').prop('disabled', true).text('Updating…');

    CYApi.post('api/auth.php', {
      action: 'reset_confirm',
      token: $('#reset-token').val(),
      password: $('#reset-pw').val()
    }).done(function (res) {
      $msg.removeClass('hidden').html(CYApp.esc(res.message) + ' <a href="' + CYApp.esc(CYApi.url('login.php')) + '" style="text-decoration:underline;font-weight:700">Log in →</a>');
      $btn.text('Password updated');
    }).fail(function (err) {
      $err.removeClass('hidden').text(err.message);
      $btn.prop('disabled', false).text('Update password');
    });
  });
});
JS;
require_once __DIR__ . '/includes/layout_end.php';
?>
