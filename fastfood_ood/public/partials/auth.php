<?php
if (session_status() === PHP_SESSION_NONE)
    session_start();
function requireLogin(?string $role = null): void
{
    if (empty($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
    if ($role && $_SESSION['user']['VaiTro'] !== 'Admin' && $_SESSION['user']['VaiTro'] !== $role) {
        http_response_code(403);
        die('Không đủ quyền truy cập.');
    }
}
