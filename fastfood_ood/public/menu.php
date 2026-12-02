<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../classes/MonAn.php';
require_once __DIR__ . '/../classes/DanhMucMon.php';
require_once __DIR__ . '/partials/auth.php';
require_once __DIR__ . '/partials/helpers.php';

// Use Case 1.3.5: các chức năng quản lý thực đơn dành cho Admin.
requireLogin('Admin');

$pdo = db();
$mon = new MonAn($pdo);
$dm = new DanhMucMon($pdo);

// Thông báo thành công được lưu qua redirect (tránh gửi lại form khi F5).
$msg = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$err = '';
$errField = null;      // tên trường bị lỗi để đánh dấu trên form
$failedAction = '';    // thao tác POST bị lỗi
$edit = null;
$editCat = null;
$searchSubmitted = isset($_GET['search']) && $_GET['search'] === '1';

// Giữ lại dữ liệu form khi thao tác bị lỗi để Admin sửa và gửi lại.
$old = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : [];

$action = '';
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        // 1) Thêm món ăn/danh mục
        if ($action === 'add_cat') {
            $dm->create(
                (string) ($_POST['id'] ?? ''),
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['desc'] ?? '')
            );
            $msg = 'Thêm danh mục thành công.';
        } elseif ($action === 'add_mon') {
            $data = [
                'MaMon' => trim((string) ($_POST['MaMon'] ?? '')),
                'TenMon' => trim((string) ($_POST['TenMon'] ?? '')),
                'DonGia' => $_POST['DonGia'] ?? null,
                'HinhAnh' => trim((string) ($_POST['HinhAnh'] ?? '')),
                'MoTa' => trim((string) ($_POST['MoTa'] ?? '')),
                'TrangThai' => (string) ($_POST['TrangThai'] ?? 'Còn hàng'),
                'MaDanhMuc' => trim((string) ($_POST['MaDanhMuc'] ?? '')),
            ];
            $mon->create($data);
            $msg = 'Thêm món ăn thành công.';

            // 2) Sửa món ăn/danh mục
        } elseif ($action === 'edit_cat') {
            $dm->suaDanhMuc(
                (string) ($_POST['id'] ?? ''),
                (string) ($_POST['name'] ?? ''),
                (string) ($_POST['desc'] ?? '')
            );
            $msg = 'Cập nhật danh mục thành công.';
        } elseif ($action === 'edit_mon') {
            $id = trim((string) ($_POST['MaMon'] ?? ''));
            $data = [
                'MaMon' => $id,
                'TenMon' => trim((string) ($_POST['TenMon'] ?? '')),
                'DonGia' => $_POST['DonGia'] ?? null,
                'HinhAnh' => trim((string) ($_POST['HinhAnh'] ?? '')),
                'MoTa' => trim((string) ($_POST['MoTa'] ?? '')),
                'TrangThai' => (string) ($_POST['TrangThai'] ?? 'Còn hàng'),
                'MaDanhMuc' => trim((string) ($_POST['MaDanhMuc'] ?? '')),
            ];
            $mon->update($id, $data);
            $msg = 'Cập nhật món ăn thành công.';

            // 3) Xóa món ăn/danh mục – xác nhận ở giao diện, kiểm tra ràng buộc ở server.
        } elseif ($action === 'delete_mon') {
            $mon->delete(trim((string) ($_POST['id'] ?? '')));
            $msg = 'Món ăn đã được chuyển sang trạng thái Ngừng bán và gỡ khỏi thực đơn phục vụ.';
        } elseif ($action === 'delete_cat') {
            $dm->xoaDanhMuc(trim((string) ($_POST['id'] ?? '')));
            $msg = 'Xóa danh mục thành công.';
        }

        // Thành công: chuyển hướng (Post/Redirect/Get) để F5 không gửi lại form.
        if ($msg !== '') {
            $_SESSION['flash'] = $msg;
            header('Location: menu.php');
            exit;
        }
    }
} catch (Throwable $e) {
    $failedAction = $action;
    $err = friendlyError($e);
    if ($e instanceof ValidationException) {
        $errField = $e->getField();
    }
}

// Form nào chứa lỗi: lỗi hiển thị ngay trong form đó và giữ lại dữ liệu đã nhập.
$errModal = $err !== '' ? (['add_cat' => 'catModal', 'add_mon' => 'monModal', 'edit_mon' => 'monModal'][$failedAction] ?? null) : null;
$errInline = $err !== '' && $failedAction === 'edit_cat';
$oldMon = [
    'MaMon' => trim((string) ($old['MaMon'] ?? '')),
    'TenMon' => trim((string) ($old['TenMon'] ?? '')),
    'DonGia' => (string) ($old['DonGia'] ?? ''),
    'HinhAnh' => trim((string) ($old['HinhAnh'] ?? '')),
    'MoTa' => trim((string) ($old['MoTa'] ?? '')),
    'TrangThai' => (string) ($old['TrangThai'] ?? 'Còn hàng'),
    'MaDanhMuc' => trim((string) ($old['MaDanhMuc'] ?? '')),
];

// Truyền lỗi xác thực form theo đúng nhánh sự kiện phụ của Use Case.
$kw = trim((string) ($_GET['kw'] ?? ''));
$cat = trim((string) ($_GET['cat'] ?? ''));
$minRaw = trim((string) ($_GET['min'] ?? ''));
$maxRaw = trim((string) ($_GET['max'] ?? ''));
$min = null;
$max = null;

try {
    if ($searchSubmitted) {
        if ($kw === '' && $cat === '' && $minRaw === '' && $maxRaw === '') {
            throw new InvalidArgumentException('Vui lòng nhập từ khóa hoặc chọn bộ lọc tìm kiếm.');
        }
        if ($minRaw !== '' && (!is_numeric($minRaw) || (float) $minRaw < 0)) {
            throw new InvalidArgumentException('Giá từ không hợp lệ.');
        }
        if ($maxRaw !== '' && (!is_numeric($maxRaw) || (float) $maxRaw < 0)) {
            throw new InvalidArgumentException('Giá đến không hợp lệ.');
        }
        $min = $minRaw !== '' ? (float) $minRaw : null;
        $max = $maxRaw !== '' ? (float) $maxRaw : null;
        if ($min !== null && $max !== null && $min > $max) {
            throw new InvalidArgumentException('Khoảng giá không hợp lệ: Giá từ phải nhỏ hơn hoặc bằng Giá đến.');
        }
    } else {
        // Lần mở trang đầu tiên: hiển thị toàn bộ thực đơn để Admin quản lý.
        $min = null;
        $max = null;
    }
} catch (Throwable $e) {
    $err = $err ?: $e->getMessage();
}

if (isset($_GET['edit']) && $_GET['edit'] !== '') {
    $edit = $mon->find((string) $_GET['edit']);
}
if (isset($_GET['editCat']) && $_GET['editCat'] !== '') {
    $editCat = $dm->find((string) $_GET['editCat']);
}
// Giữ lại dữ liệu người dùng đã nhập khi thao tác sửa bị lỗi.
if ($failedAction === 'edit_mon') {
    $edit = array_merge($mon->find($oldMon['MaMon']) ?? [], $oldMon);
}
if ($errInline) {
    $editCat = [
        'MaDanhMuc' => trim((string) ($old['id'] ?? '')),
        'TenDanhMuc' => (string) ($old['name'] ?? ''),
        'MoTa' => (string) ($old['desc'] ?? ''),
    ];
}
// Giá trị hiển thị trong form thêm món / thêm danh mục khi bị lỗi.
$monForm = $edit ?? ($failedAction === 'add_mon' ? $oldMon : []);
$catForm = $failedAction === 'add_cat'
    ? ['id' => (string) ($old['id'] ?? ''), 'name' => (string) ($old['name'] ?? ''), 'desc' => (string) ($old['desc'] ?? '')]
    : [];


$items = [];
$cats = $dm->all();

try {
    $items = $mon->all(
        $searchSubmitted ? $kw : '',
        $searchSubmitted ? $cat : '',
        $min,
        $max,
        true
    );
} catch (Throwable $e) {
    $err = friendlyError($e);
}


require_once __DIR__ . '/partials/header.php';
?>

<div class="page-title">
    <div>
        <div class="eyebrow">ADMIN · QUẢN LÝ THỰC ĐƠN</div>
        <h1>Quản lý thực đơn</h1>
        <p></p>
    </div>
    <button class="btn primary" onclick="openModal('monModal')">+ Thêm món</button>
</div>

<?php if ($msg): ?>
    <div class="alert success">✓ <?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($err && !$errModal && !$errInline): ?>
    <div class="alert error">⚠ <?= htmlspecialchars($err) ?></div>
<?php endif; ?>

<!-- Use Case: Tìm kiếm thông tin thực đơn -->
<div class="panel search-panel">
    <form method="get" class="filter-grid" novalidate>
        <input type="hidden" name="search" value="1">
        <input name="kw" value="<?= htmlspecialchars($kw) ?>" placeholder="Tên món / danh mục">
        <select name="cat">
            <option value="">Tất cả danh mục</option>
            <?php foreach ($cats as $c): ?>
                <option value="<?= htmlspecialchars($c['MaDanhMuc']) ?>" <?= $cat === $c['MaDanhMuc'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($c['TenDanhMuc']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="number" min="0" step="1000" name="min" value="<?= htmlspecialchars($minRaw) ?>"
            placeholder="Giá từ">
        <input type="number" min="0" step="1000" name="max" value="<?= htmlspecialchars($maxRaw) ?>"
            placeholder="Giá đến">
        <button class="btn">Tìm kiếm</button>
        <a class="btn ghost" href="menu.php">Đặt lại</a>
    </form>
    <div class="form-note"></div>
</div>

<div class="grid2 menu-admin">
    <!-- DANH MỤC -->
    <section class="panel">
        <div class="panel-head">
            <h2>Danh mục món</h2>
            <button class="btn small" onclick="openModal('catModal')">+ Thêm danh mục</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Tên danh mục</th>
                        <th>Mô tả</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cats as $c): ?>
                        <tr>
                            <td><?= htmlspecialchars($c['MaDanhMuc']) ?></td>
                            <td><b><?= htmlspecialchars($c['TenDanhMuc']) ?></b></td>
                            <td><?= htmlspecialchars($c['MoTa'] ?? '') ?></td>
                            <td class="actions">
                                <a href="?editCat=<?= urlencode($c['MaDanhMuc']) ?>#catForm">Sửa</a>
                                <form method="post" action="menu.php" novalidate
                                    onsubmit="return confirm('Bạn có chắc muốn xóa danh mục này? Hệ thống sẽ kiểm tra dữ liệu liên quan trước khi xóa.');">
                                    <input type="hidden" name="action" value="delete_cat">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($c['MaDanhMuc']) ?>">
                                    <button class="link danger" type="submit">Xóa</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php if ($editCat): ?>
            <div id="catForm" class="inline-form">
                <h3>Sửa danh mục <?= htmlspecialchars($editCat['MaDanhMuc']) ?></h3>
                <?php if ($errInline): ?>
                    <div class="alert error" role="alert">⚠ <?= htmlspecialchars($err) ?></div>
                <?php endif; ?>
                <form method="post" action="menu.php" novalidate>
                    <input type="hidden" name="action" value="edit_cat">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($editCat['MaDanhMuc']) ?>">
                    <label>Tên danh mục
                        <input required name="name" maxlength="100" value="<?= htmlspecialchars($editCat['TenDanhMuc']) ?>">
                    </label>
                    <label>Mô tả
                        <textarea name="desc"><?= htmlspecialchars($editCat['MoTa'] ?? '') ?></textarea>
                    </label>
                    <button class="btn primary">Lưu</button>
                    <a class="btn ghost" href="menu.php">Hủy</a>
                </form>
            </div>
        <?php endif; ?>
    </section>

    <!-- MÓN ĂN -->
    <section class="panel">
        <div class="panel-head">
            <h2>Danh sách món</h2>
            <span class="muted"><?= count($items) ?> kết quả</span>
        </div>
        <div class="food-list">
            <?php foreach ($items as $m): ?>
                <article class="food-row">
                    <div class="food-thumb">
                        <?php if ($m['HinhAnh']): ?>
                            <img src="<?= htmlspecialchars($m['HinhAnh']) ?>"
                                onerror="this.style.display='none';this.nextElementSibling.style.display='grid'">
                        <?php endif; ?>
                        <span <?= $m['HinhAnh'] ? 'style="display:none"' : '' ?>>🍔</span>
                    </div>
                    <div class="food-info">
                        <div class="food-top">
                            <h3><?= htmlspecialchars($m['TenMon']) ?></h3>
                            <span class="status <?= str_replace(' ', '-', strtolower($m['TrangThai'])) ?>">
                                <?= htmlspecialchars($m['TrangThai']) ?>
                            </span>
                        </div>
                        <p class="muted"><?= htmlspecialchars($m['TenDanhMuc']) ?> ·
                            <?= number_format((float) $m['DonGia'], 0, ',', '.') ?> đ
                        </p>
                        <p><?= htmlspecialchars($m['MoTa'] ?? '') ?></p>
                        <div class="row-actions">
                            <a class="btn small" href="?edit=<?= urlencode($m['MaMon']) ?>">Sửa</a>
                            <?php if ($m['TrangThai'] !== 'Ngừng bán'): ?>
                                <form method="post" action="menu.php" novalidate
                                    onsubmit="return confirm('Bạn có chắc muốn xóa món này? Hệ thống sẽ kiểm tra liên kết đơn hàng. Nếu có liên kết, món không thể xóa và sẽ được gợi ý chuyển sang Ngừng bán.');">
                                    <input type="hidden" name="action" value="delete_mon">
                                    <input type="hidden" name="id" value="<?= htmlspecialchars($m['MaMon']) ?>">
                                    <button class="btn small danger-bg" type="submit">Xóa</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php if (!$items): ?>
                <div class="empty">Không tìm thấy kết quả phù hợp.</div>
            <?php endif; ?>
        </div>
    </section>
</div>

<!-- Modal thêm/sửa món ăn -->
<div id="monModal" class="modal">
    <div class="modal-card">
        <button class="modal-close" onclick="closeModal('monModal')">×</button>
        <h2><?= $edit ? 'Sửa món ăn' : 'Thêm món ăn' ?></h2>
        <?php if ($errModal === 'monModal'): ?>
            <div class="alert error" role="alert">⚠ <?= htmlspecialchars($err) ?></div>
        <?php endif; ?>
        <form method="post" action="menu.php" class="form-grid" novalidate>
            <?php if ($edit): ?>
                <input type="hidden" name="action" value="edit_mon">
                <input type="hidden" name="MaMon" value="<?= htmlspecialchars($edit['MaMon']) ?>">
                <label>Mã món
                    <input value="<?= htmlspecialchars($edit['MaMon']) ?>" disabled>
                </label>
            <?php else: ?>
                <input type="hidden" name="action" value="add_mon">
                <label>Mã món
                    <input required name="MaMon" maxlength="10" placeholder="MA012"
                        value="<?= htmlspecialchars($monForm['MaMon'] ?? '') ?>">
                </label>
            <?php endif; ?>

            <label>Tên món
                <input required name="TenMon" maxlength="100" value="<?= htmlspecialchars($monForm['TenMon'] ?? '') ?>">
            </label>
            <label>Đơn giá
                <input required type="number" min="0" step="1000" name="DonGia"
                    value="<?= htmlspecialchars($monForm['DonGia'] ?? '') ?>">
            </label>
            <label>Danh mục
                <select required name="MaDanhMuc">
                    <option value="">-- Chọn --</option>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?= htmlspecialchars($c['MaDanhMuc']) ?>" <?= ($monForm['MaDanhMuc'] ?? '') === $c['MaDanhMuc'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($c['TenDanhMuc']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Trạng thái
                <select name="TrangThai">
                    <?php foreach (['Còn hàng', 'Hết hàng', 'Ngừng bán'] as $status): ?>
                        <option value="<?= $status ?>" <?= ($monForm['TrangThai'] ?? 'Còn hàng') === $status ? 'selected' : '' ?>>
                            <?= $status ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Hình ảnh
                <input name="HinhAnh" maxlength="255" value="<?= htmlspecialchars($monForm['HinhAnh'] ?? '') ?>"
                    placeholder="assets/images/burger.svg">
            </label>
            <label class="span2">Mô tả
                <textarea name="MoTa" rows="3" maxlength="255"><?= htmlspecialchars($monForm['MoTa'] ?? '') ?></textarea>
            </label>
            <div class="span2 form-note">

            </div>
            <div class="span2">
                <button class="btn primary" type="submit">Lưu</button>
                <button type="button" class="btn ghost" onclick="closeModal('monModal')">Hủy</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal thêm danh mục -->
<div id="catModal" class="modal">
    <div class="modal-card">
        <button class="modal-close" onclick="closeModal('catModal')">×</button>
        <h2>Thêm danh mục</h2>
        <?php if ($errModal === 'catModal'): ?>
            <div class="alert error" role="alert">⚠ <?= htmlspecialchars($err) ?></div>
        <?php endif; ?>
        <form method="post" action="menu.php" novalidate>
            <input type="hidden" name="action" value="add_cat">
            <label>Mã danh mục
                <input required name="id" maxlength="10" placeholder="DM06"
                    value="<?= htmlspecialchars($catForm['id'] ?? '') ?>">
            </label>
            <label>Tên danh mục
                <input required name="name" maxlength="100" value="<?= htmlspecialchars($catForm['name'] ?? '') ?>">
            </label>
            <label>Mô tả
                <textarea name="desc" maxlength="255"><?= htmlspecialchars($catForm['desc'] ?? '') ?></textarea>
            </label>
            <div class="form-note"></div>
            <button class="btn primary" type="submit">Lưu</button>
            <button type="button" class="btn ghost" onclick="closeModal('catModal')">Hủy</button>
        </form>
    </div>
</div>

<?php if ($edit && !$errModal): ?>
    <script>
        document.addEventListener('DOMContentLoaded', () => openModal('monModal'));
    </script>
<?php endif; ?>
<?php if ($errModal || $errInline): ?>
    <script>
        // Mở lại đúng form bị lỗi, đánh dấu ô nhập sai và đưa con trỏ vào đó.
        document.addEventListener('DOMContentLoaded', () =>
            showFormError(<?= json_encode($errModal ?: 'catForm') ?>, <?= json_encode($errField) ?>));
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>