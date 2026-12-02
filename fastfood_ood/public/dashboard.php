<?php require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/partials/auth.php';
requireLogin();
require_once __DIR__ . '/partials/header.php';
$pdo = db();
$counts = [];
foreach (['MONAN', 'DANHMUCMON', 'BAN', 'DONHANG'] as $t)
    $counts[$t] = (int) $pdo->query("SELECT COUNT(*) FROM $t")->fetchColumn();
?>
<section class="hero">
    <div>
        <div class="eyebrow">HỆ THỐNG QUẢN LÝ CỬA HÀNG ĐỒ ĂN</div>
        <h1>Chào mừng, <?= htmlspecialchars($_SESSION['user']['HoTen']) ?></h1>
        <p> <b>Tạo đơn hàng</b> và <b>Quản lý thực đơn</b>.</p>
    </div>
    <div class="hero-icon">🍜</div>
</section>
<div class="cards">
    <div class="stat"><span>Món ăn</span><strong><?= $counts['MONAN'] ?></strong></div>
    <div class="stat"><span>Danh mục</span><strong><?= $counts['DANHMUCMON'] ?></strong></div>
    <div class="stat"><span>Bàn</span><strong><?= $counts['BAN'] ?></strong></div>
    <div class="stat"><span>Đơn hàng</span><strong><?= $counts['DONHANG'] ?></strong></div>
</div>
<div class="grid2"><a class="feature" href="order.php"><span>🧾</span>
        <div>
            <h3>Tạo đơn hàng</h3>
            <p>Chọn bàn/mang đi → chọn món → số lượng + ghi chú → tính tạm tính → Báo bếp/Gửi đơn.</p>
        </div>
    </a><?php if ($_SESSION['user']['VaiTro'] === 'Admin'): ?><a class="feature" href="menu.php"><span>🍱</span>
            <div>
                <h3>Quản lý thực đơn</h3>
                <p>Thêm, sửa, xóa, tìm kiếm món/danh mục; kiểm tra giá, tên trùng và ràng buộc dữ liệu.</p>
            </div>
        </a><?php endif; ?></div><?php require_once __DIR__ . '/partials/footer.php'; ?>