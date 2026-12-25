<?php
declare(strict_types=1);

require_once __DIR__ . '/../api/bootstrap.php';

$cyUser = cy_current_user();
if (!$cyUser) {
    header('Location: ' . cy_url('login.php'));
    exit;
}
