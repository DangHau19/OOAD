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
        die('<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Không đủ quyền</title>'
            . '<link rel="stylesheet" href="assets/style.css"></head><body><main class="container">'
            . '<div class="alert error" role="alert">⚠ Bạn không đủ quyền truy cập chức năng này.</div>'
            . '<a class="btn" href="dashboard.php">Về trang tổng quan</a></main></body></html>');
    }
}
