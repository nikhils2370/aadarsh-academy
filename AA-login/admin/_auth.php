<?php
declare(strict_types=1);
session_start();
require_once dirname(__DIR__) . '/config.php';

if (empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}
if (($_SESSION['user_role'] ?? '') !== 'admin') {
    http_response_code(403);
    exit('Access denied. Admin account required.');
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
function csrf_check(): void {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
        http_response_code(419);
        exit('Session expired. Go back, refresh the page and try again.');
    }
}
function redirect_admin(string $page, string $status = ''): never {
    $url = $page . ($status !== '' ? '?status=' . rawurlencode($status) : '');
    header('Location: ' . $url);
    exit;
}
