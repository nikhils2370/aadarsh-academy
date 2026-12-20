<?php

declare(strict_types=1);
session_start();
require_once dirname(__DIR__) . '/config.php';
if (empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
if (($_SESSION['user_role'] ?? '') !== 'student') {
    header('Location: ../admin/index.php');
    exit;
}
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
function sh(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}