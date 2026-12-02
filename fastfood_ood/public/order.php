<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/DonHang.php';
require_once __DIR__ . '/../classes/MonAn.php';
require_once __DIR__ . '/partials/auth.php';

requireLogin();

$pdo = db();
$mon = new MonAn($pdo);

$msg = '';
$err = '';
$orderInfo = null;
$orderItems = [];

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'create_order'
) {

    try {
        // Thu thập danh sách món được chọn
        $items = [];

        foreach (($_POST['ma'] ?? []) as $i => $ma) {
            $items[] = [
                'ma' => $ma,
                'qty' => (int) ($_POST['qty'][$i] ?? 1),
                'note' => $_POST['note'][$i] ?? ''
            ];
        }

        // Gọi lớp DonHang để tạo đơn
        $id = (new DonHang($pdo))->create(
            $items,
            $_POST['hinhThuc'] ?? 'Mang đi',
            !empty($_POST['maBan']) ? $_POST['maBan'] : null,
            $_SESSION['user']['MaNV'],
            !empty($_POST['maKH']) ? $_POST['maKH'] : null,
            trim($_POST['ghiChu'] ?? '')
        );

        // Lấy thông tin đơn hàng vừa lưu trong database
        $stmt = $pdo->prepare("
            SELECT DH.*, B.TenBan
            FROM DONHANG DH
            LEFT JOIN BAN B ON DH.MaBan = B.MaBan
            WHERE DH.MaDonHang = ?
        ");
        $stmt->execute([$id]);

        $orderInfo = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$orderInfo) {
            throw new Exception('Không tìm thấy đơn hàng vừa tạo.');
        }

        // Lấy chi tiết các món trong đơn
        $stmt = $pdo->prepare("
            SELECT CT.MaMon, M.TenMon, CT.SoLuong,
                   CT.DonGia, CT.GhiChuMon
            FROM CHITIETDONHANG CT
            INNER JOIN MONAN M ON CT.MaMon = M.MaMon
            WHERE CT.MaDonHang = ?
        ");
        $stmt->execute([$id]);

        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $msg = 'Đơn hàng đã được gửi đến bộ phận chế biến!';

    } catch (Throwable $e) {
        $err = $e->getMessage();
    }
}

$foods = $mon->all();

$categories = $pdo->query("
    SELECT MaDanhMuc, TenDanhMuc
    FROM DANHMUCMON
    ORDER BY TenDanhMuc
")->fetchAll(PDO::FETCH_ASSOC);

$tables = $pdo->query("SELECT * FROM BAN ORDER BY MaBan")->fetchAll();
$customers = $pdo->query(
    "SELECT MaKH, HoTen, SoDienThoai FROM KHACHHANG ORDER BY HoTen"
)->fetchAll();

require_once __DIR__ . '/partials/header.php';
?>
<div class="page-title">
    <div>
        <div class="eyebrow">NGHIỆP VỤ CHÍNH · TẠO ĐƠN HÀNG</div>
        <h1>Tạo đơn hàng</h1>
        <p></p>
    </div>
</div>
<?php if ($orderInfo): ?>

    <div class="panel" style="border:2px solid #b9e8cb; margin-bottom:22px;">

        <div style="text-align:center; padding:20px 10px;">
            <div style="font-size:55px;">✅</div>

            <h1 style="color:#198754; margin:10px 0;">
                Gửi đơn thành công!
            </h1>

            <p style="color:#737b8c;">
                <?= htmlspecialchars($msg) ?>
            </p>

            <div style="
            display:inline-block;
            padding:9px 20px;
            background:#e9f8ef;
            color:#176b3e;
            border-radius:10px;
            font-weight:800;
            font-size:20px;
        ">
                <?= htmlspecialchars($orderInfo['MaDonHang']) ?>
            </div>
        </div>

        <hr style="border:0; border-top:1px solid #e7eaf0;">

        <h2>Thông tin đơn hàng</h2>

        <div class="grid2" style="margin-top:15px;">

            <div>
                <p><b>Mã đơn:</b>
                    <?= htmlspecialchars($orderInfo['MaDonHang']) ?>
                </p>

                <p><b>Hình thức:</b>
                    <?= htmlspecialchars($orderInfo['HinhThuc']) ?>
                </p>

                <p><b>Bàn phục vụ:</b>
                    <?= htmlspecialchars($orderInfo['TenBan'] ?? 'Mang đi') ?>
                </p>
            </div>

            <div>
                <p><b>Ngày tạo:</b>
                    <?= htmlspecialchars($orderInfo['NgayTao']) ?>
                </p>

                <p><b>Trạng thái:</b>
                    <span style="color:#d97706; font-weight:800;">
                        <?= htmlspecialchars($orderInfo['TrangThai']) ?>
                    </span>
                </p>
            </div>

        </div>

        <h2 style="margin-top:25px;">Chi tiết món đã đặt</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tên món</th>
                        <th>Số lượng</th>
                        <th>Đơn giá</th>
                        <th>Thành tiền</th>
                        <th>Ghi chú</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($orderItems as $item): ?>
                        <tr>
                            <td>
                                <b><?= htmlspecialchars($item['TenMon']) ?></b>
                            </td>

                            <td><?= (int) $item['SoLuong'] ?></td>

                            <td>
                                <?= number_format($item['DonGia'], 0, ',', '.') ?> đ
                            </td>

                            <td>
                                <?= number_format(
                                    $item['SoLuong'] * $item['DonGia'],
                                    0,
                                    ',',
                                    '.'
                                ) ?> đ
                            </td>

                            <td>
                                <?= htmlspecialchars($item['GhiChuMon'] ?? '') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="total">
            <b>Tổng tiền tạm tính</b>

            <strong>
                <?= number_format(
                    $orderInfo['TongTienTamTin'],
                    0,
                    ',',
                    '.'
                ) ?> đ
            </strong>
        </div>

        <div style="
        background:#e9f8ef;
        color:#176b3e;
        padding:14px;
        border-radius:10px;
        margin-top:15px;
        text-align:center;
        font-weight:600;
    ">
            ✓ Đơn hàng đã được lưu và chuyển đến bộ phận chế biến.
        </div>

        <div style="display:flex; gap:12px; margin-top:22px; flex-wrap:wrap;">

            <a href="order.php" class="btn primary">
                + Tạo đơn hàng mới
            </a>

            <a href="dashboard.php" class="btn">
                Về trang tổng quan
            </a>

        </div>

    </div>

<?php elseif ($err): ?>

    <div class="alert error">
        ⚠ <?= htmlspecialchars($err) ?>
    </div>

<?php endif; ?>

<?php if (!$orderInfo): ?>
    <form method="post" id="orderForm"><input type="hidden" name="action" value="create_order">
        <div class="order-layout">
            <section class="panel">
                <div class="panel-head">
                    <h2>1. Chọn hình thức phục vụ</h2>
                </div>
                <div class="choice-row"><label class="choice"><input type="radio" name="hinhThuc" value="Tại bàn" checked
                            onchange="toggleTables()"><span>🪑 Tại bàn</span></label><label class="choice"><input
                            type="radio" name="hinhThuc" value="Mang đi" onchange="toggleTables()"><span>🥡 Mang
                            đi</span></label></div>
                <div id="tableBox"><label>Bàn phục vụ<select name="maBan">
                            <option value="">-- Chọn bàn --</option><?php foreach ($tables as $t): ?>
                                <option value="<?= $t['MaBan'] ?>" <?= $t['TrangThai'] !== 'Trống' ? 'disabled' : '' ?>><?= $t['TenBan'] ?>
                                    ·
                                    <?= $t['SucChua'] ?> chỗ · <?= $t['TrangThai'] ?>
                                </option><?php endforeach; ?>
                        </select></label>
                    <div class="hint">Bàn đang có khách bị khóa, đúng dòng sự kiện phụ của báo cáo.</div>
                </div><label>Khách hàng tích điểm (tùy chọn)<select name="maKH">
                        <option value="">Khách vãng lai</option><?php foreach ($customers as $c): ?>
                            <option value="<?= $c['MaKH'] ?>"><?= htmlspecialchars($c['HoTen']) ?> · <?= $c['SoDienThoai'] ?></option>
                        <?php endforeach; ?>
                    </select></label>
            </section>
            <section class="panel">

                <div class="panel-head order-food-header">
                    <h2>2. Chọn món</h2>

                    <select id="filterCategory" onchange="filterFoods()" style="
                width:200px;v  
                padding:10px 12px;
                border:1px solid #dce2ed;
                border-radius:10px;
                background:white;
                font-size:14px;
                cursor:pointer;
            ">
                        <option value="">Tất cả danh mục</option>

                        <?php foreach ($categories as $category): ?>
                            <option value="<?= htmlspecialchars($category['MaDanhMuc']) ?>">
                                <?= htmlspecialchars($category['TenDanhMuc']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <span class="muted">
                        Món hết/ngừng bán không thể chọn
                    </span>
                </div>

                <div class="food-picker"><?php foreach ($foods as $f): ?><button type="button"
                            class="food-card <?= $f['TrangThai'] !== 'Còn hàng' ? 'disabled' : '' ?>"
                            data-id="<?= htmlspecialchars($f['MaMon']) ?>"
                            data-category="<?= htmlspecialchars($f['MaDanhMuc']) ?>"
                            data-name="<?= htmlspecialchars($f['TenMon']) ?>" data-price="<?= $f['DonGia'] ?>"
                            data-status="<?= $f['TrangThai'] ?>" onclick="addItem(this)" <?= $f['TrangThai'] !== 'Còn hàng' ? 'disabled' : '' ?>>
                            <div class="picker-img"></div>
                            <div><b><?= htmlspecialchars($f['TenMon']) ?></b><small><?= number_format($f['DonGia'], 0, ',', '.') ?>
                                    đ</small><em><?= $f['TrangThai'] ?></em></div>
                        </button><?php endforeach; ?></div>
            </section>
            <section class="panel order-summary">
                <div class="panel-head">
                    <h2>3. Thông tin đơn hàng</h2>
                </div>
                <div id="emptyOrder" class="empty">Chưa chọn món nào. Hãy chọn ít nhất một món.</div>
                <div id="items"></div>
                <div class="total"><span>Tổng tiền tạm tính</span><strong id="total">0 đ</strong></div><label>Ghi chú
                    chung<textarea name="ghiChu" rows="2"
                        placeholder="Ghi chú đơn hàng của khách"></textarea></label><button class="btn primary big"
                    type="submit">🔥 Báo bếp / Gửi đơn</button>
            </section>
        </div>
    </form>

<?php endif; ?>

<script>
    function filterFoods() {
        const selectedCategory =
            document.getElementById('filterCategory').value;

        const foodCards =
            document.querySelectorAll('.food-picker .food-card');

        let visibleCount = 0;

        foodCards.forEach(card => {
            const category = card.dataset.category;

            if (selectedCategory === '' ||
                category === selectedCategory) {

                card.style.display = '';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        // Hiển thị thông báo nếu danh mục không có món.
        let emptyMessage =
            document.getElementById('filterEmptyMessage');

        if (!emptyMessage) {
            emptyMessage = document.createElement('div');
            emptyMessage.id = 'filterEmptyMessage';
            emptyMessage.className = 'empty';
            emptyMessage.textContent =
                'Danh mục này hiện chưa có món ăn.';

            document.querySelector('.food-picker')
                .appendChild(emptyMessage);
        }

        emptyMessage.style.display =
            visibleCount === 0 ? 'block' : 'none';
    }
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>