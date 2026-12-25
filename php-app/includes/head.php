<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';

$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle : 'Choose Yourself — Your life. Your choices.';
$isPublicPage = !empty($isPublicPage);
$cyUser = $cyUser ?? cy_current_user();
$csrfToken = cy_csrf_token();
?>
<!DOCTYPE html>
<html lang="en" class="light">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= cy_e($pageTitle) ?></title>
  <meta name="csrf-token" content="<?= cy_e($csrfToken) ?>" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="<?= cy_e(cy_url('assets/css/app.css')) ?>" />
  <script>
    window.CY_BASE = <?= json_encode(CY_BASE_URL, JSON_UNESCAPED_SLASHES) ?>;
    window.CY_CSRF = <?= json_encode($csrfToken) ?>;
    window.CY_PUBLIC_PAGE = <?= $isPublicPage ? 'true' : 'false' ?>;
    window.CY_USER = <?= $cyUser ? json_encode($cyUser, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : 'null' ?>;
    (function () {
      try {
        var pref = localStorage.getItem('cy_theme') || (window.CY_USER && window.CY_USER.theme) || 'system';
        var isDark = pref === 'dark' || (pref === 'system' && window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', isDark);
        document.documentElement.classList.toggle('light', !isDark);
        if (localStorage.getItem('cy_motion') === 'reduced' || (window.CY_USER && window.CY_USER.reduced_motion)) {
          document.documentElement.setAttribute('data-motion', 'reduced');
        }
      } catch (e) {}
    })();
  </script>
</head>
<body>
