<?php
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE)
  session_start();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim($_POST['username'] ?? '');
  $p = $_POST['password'] ?? '';
  $st = db()->prepare('SELECT t.*,n.HoTen,n.ChucVu FROM TAIKHOAN t JOIN NHANVIEN n ON n.MaNV=t.MaNV WHERE t.TenDangNhap=? AND t.TrangThai="Hoạt động"');
  $st->execute([$u]);
  $row = $st->fetch();
  if ($row && password_verify($p, $row['MatKhau'])) {
    $_SESSION['user'] = $row;
    header('Location: dashboard.php');
    exit;
  }
  $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
}
?><!doctype html>
<html lang="vi">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Đăng nhập</title>
  <link rel="stylesheet" href="assets/style.css">
</head>

<body class="login-page">
  <div class="login-card">
    <div class="logo-circle">🍔</div>
    <h1>FastFood OOAD</h1>
    <p>Đăng nhập hệ thống</p><?php if ($error): ?>
      <div class="alert error"><?= $error ?></div><?php endif; ?>
    <form method="post"><label>Mã/tên đăng nhập<input name="username" required autofocus></label><label>Mật khẩu<input
          type="password" name="password" required></label><button class="btn primary full">Đăng nhập</button></form>
    <div class="demo">Admin: <b>admin / admin123</b><br>Nhân viên: <b>nv001 / 123456</b></div>
  </div>
</body>

</html>