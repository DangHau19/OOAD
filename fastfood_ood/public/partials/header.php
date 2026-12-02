<?php require_once __DIR__.'/auth.php'; ?>
<!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>FastFood OOAD</title><link rel="stylesheet" href="assets/style.css"></head><body>
<header class="topbar"><div class="brand">FASTFOOD <span>OOAD</span></div><nav><a href="dashboard.php">Tổng quan</a><a href="order.php">Tạo đơn hàng</a><?php if(($_SESSION['user']['VaiTro']??'')==='Admin'): ?><a href="menu.php">Quản lý thực đơn</a><?php endif; ?></nav><div class="user">👤 <?=htmlspecialchars($_SESSION['user']['HoTen']??'')?> · <a href="logout.php">Đăng xuất</a></div></header>
<main class="container">
