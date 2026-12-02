<?php
/**
 * Lớp MonAn – bám theo Class Diagram 1.5.3.6 của báo cáo.
 *
 * Thuộc tính theo báo cáo:
 * maMon, tenMon, donGia, hinhAnh, moTa, trangThai.
 * Phương thức theo báo cáo:
 * capNhatGia(), doiTrangThai(), kiemTraConHang().
 * Các phương thức create/update/delete bên dưới là thao tác persistence
 * cần thiết để hiện thực Use Case quản lý thực đơn.
 */
require_once __DIR__ . '/ValidationException.php';

class MonAn
{
    public function __construct(private PDO $db)
    {
    }


    public function all(
        string $keyword = '',
        string $category = '',
        ?float $minPrice = null,
        ?float $maxPrice = null,
        bool $includeStopped = true
    ): array {

        $sql = "SELECT m.*, d.TenDanhMuc
            FROM MONAN m
            INNER JOIN DANHMUCMON d
                ON d.MaDanhMuc = m.MaDanhMuc
            WHERE 1=1";

        $params = [];

        // Không hiển thị món ngừng bán nếu không được yêu cầu.
        if (!$includeStopped) {
            $sql .= " AND m.TrangThai <> 'Ngừng bán'";
        }

        // Tìm theo tên món hoặc tên danh mục.
        // Dùng hai placeholder riêng biệt để tránh lỗi PDO HY093.
        if ($keyword !== '') {
            $sql .= " AND (
            m.TenMon LIKE :kwName
            OR d.TenDanhMuc LIKE :kwCategory
        )";

            $searchValue = '%' . $keyword . '%';

            $params['kwName'] = $searchValue;
            $params['kwCategory'] = $searchValue;
        }

        // Lọc theo mã danh mục.
        if ($category !== '') {
            $sql .= " AND m.MaDanhMuc = :cat";
            $params['cat'] = $category;
        }

        // Lọc giá tối thiểu.
        if ($minPrice !== null) {
            $sql .= " AND m.DonGia >= :minp";
            $params['minp'] = $minPrice;
        }

        // Lọc giá tối đa.
        if ($maxPrice !== null) {
            $sql .= " AND m.DonGia <= :maxp";
            $params['maxp'] = $maxPrice;
        }

        $sql .= " ORDER BY d.TenDanhMuc, m.TenMon";

        $st = $this->db->prepare($sql);
        $st->execute($params);

        return $st->fetchAll(PDO::FETCH_ASSOC);
    }


    public function find(string $id): ?array
    {
        $st = $this->db->prepare(
            "SELECT m.*, d.TenDanhMuc
             FROM MONAN m
             INNER JOIN DANHMUCMON d ON d.MaDanhMuc = m.MaDanhMuc
             WHERE m.MaMon = ?"
        );
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Class Diagram: capNhatGia(giaMoi: double): void */
    public function capNhatGia(float $giaMoi): void
    {
        if ($giaMoi < 0) {
            throw new InvalidArgumentException('Giá trị giá bán không hợp lệ.');
        }
        $st = $this->db->prepare('UPDATE MONAN SET DonGia = ? WHERE MaMon = ?');
        // id được truyền qua context của update() khi cần cập nhật toàn bộ dữ liệu.
        if (!$this->currentId) {
            throw new RuntimeException('Chưa chọn món ăn cần cập nhật giá.');
        }
        $st->execute([$giaMoi, $this->currentId]);
    }

    /** Class Diagram: doiTrangThai(trangThaiMoi: String): void */
    public function doiTrangThai(string $trangThaiMoi): void
    {
        $allowed = ['Còn hàng', 'Hết hàng', 'Ngừng bán'];
        if (!in_array($trangThaiMoi, $allowed, true)) {
            throw new InvalidArgumentException('Trạng thái món ăn không hợp lệ.');
        }
        if (!$this->currentId) {
            throw new RuntimeException('Chưa chọn món ăn cần cập nhật trạng thái.');
        }
        $st = $this->db->prepare('UPDATE MONAN SET TrangThai = ? WHERE MaMon = ?');
        $st->execute([$trangThaiMoi, $this->currentId]);
    }

    /** Class Diagram: kiemTraConHang(): boolean */
    public function kiemTraConHang(): bool
    {
        if (!$this->currentId) {
            return false;
        }
        $st = $this->db->prepare("SELECT TrangThai FROM MONAN WHERE MaMon = ?");
        $st->execute([$this->currentId]);
        return $st->fetchColumn() === 'Còn hàng';
    }

    /**
     * Persistence cho Use Case "Thêm món ăn/danh mục".
     */
    public function create(array $d): void
    {
        $this->validate($d);
        $this->assertUniqueName($d['TenMon']);
        $this->assertCategoryExists($d['MaDanhMuc']);
        $this->assertIdAvailable($d['MaMon']);

        $st = $this->db->prepare(
            'INSERT INTO MONAN(MaMon,TenMon,DonGia,HinhAnh,MoTa,TrangThai,MaDanhMuc)
             VALUES(?,?,?,?,?,?,?)'
        );
        $st->execute([
            $d['MaMon'],
            $d['TenMon'],
            (float) $d['DonGia'],
            $d['HinhAnh'],
            $d['MoTa'],
            $d['TrangThai'],
            $d['MaDanhMuc']
        ]);
    }

    /**
     * Persistence cho Use Case "Sửa món ăn/danh mục".
     */
    public function update(string $id, array $d): void
    {
        $this->validate($d);
        $this->assertExists($id, 'sửa');
        $this->assertUniqueName($d['TenMon'], $id);
        $this->assertCategoryExists($d['MaDanhMuc']);

        $this->currentId = $id;
        $st = $this->db->prepare(
            'UPDATE MONAN
             SET TenMon=?, DonGia=?, HinhAnh=?, MoTa=?, TrangThai=?, MaDanhMuc=?
             WHERE MaMon=?'
        );
        $st->execute([
            $d['TenMon'],
            (float) $d['DonGia'],
            $d['HinhAnh'],
            $d['MoTa'],
            $d['TrangThai'],
            $d['MaDanhMuc'],
            $id
        ]);
        $this->currentId = null;
    }

    /**
     * Use Case "Xóa món ăn/danh mục".
     * Báo cáo yêu cầu cập nhật trạng thái xóa; DB/Class Diagram có trạng thái
     * "Ngừng bán", nên món được chuyển sang "Ngừng bán" thay vì DELETE vật lý.
     */
    public function delete(string $id): void
    {
        $this->assertExists($id);

        $st = $this->db->prepare('SELECT COUNT(*) FROM CHITIETDONHANG WHERE MaMon = ?');
        $st->execute([$id]);
        if ((int) $st->fetchColumn() > 0) {
            throw new RuntimeException(
                'Món ăn đang có liên kết với đơn hàng chưa hoàn tất hoặc lịch sử đơn hàng. ' .
                'Không thể xóa; hãy chuyển sang trạng thái Ngừng bán.'
            );
        }

        $this->currentId = $id;
        $this->doiTrangThai('Ngừng bán');
        $this->currentId = null;
    }

    private ?string $currentId = null;

    private function validate(array $d): void
    {
        $ma = trim((string) ($d['MaMon'] ?? ''));
        $ten = trim((string) ($d['TenMon'] ?? ''));
        $gia = $d['DonGia'] ?? null;
        $dm = trim((string) ($d['MaDanhMuc'] ?? ''));

        if ($ma === '') {
            throw new ValidationException('Thiếu thông tin bắt buộc: mã món.', 'MaMon');
        }
        if (!preg_match('/^[A-Za-z0-9_-]{1,10}$/', $ma)) {
            throw new ValidationException('Mã món chỉ gồm chữ, số, "-" hoặc "_" và tối đa 10 ký tự.', 'MaMon');
        }
        if ($ten === '') {
            throw new ValidationException('Thiếu thông tin bắt buộc: tên món.', 'TenMon');
        }
        if (mb_strlen($ten) > 100) {
            throw new ValidationException('Tên món tối đa 100 ký tự.', 'TenMon');
        }
        if ($gia === null || trim((string) $gia) === '') {
            throw new ValidationException('Thiếu thông tin bắt buộc: đơn giá.', 'DonGia');
        }
        if (!is_numeric($gia) || (float) $gia < 0 || (float) $gia > 9999999999999) {
            throw new ValidationException('Giá trị giá bán không hợp lệ.', 'DonGia');
        }
        if ($dm === '') {
            throw new ValidationException('Thiếu thông tin bắt buộc: danh mục.', 'MaDanhMuc');
        }
        if (!in_array($d['TrangThai'] ?? '', ['Còn hàng', 'Hết hàng', 'Ngừng bán'], true)) {
            throw new ValidationException('Trạng thái món ăn không hợp lệ.', 'TrangThai');
        }
        if (mb_strlen((string) ($d['HinhAnh'] ?? '')) > 255) {
            throw new ValidationException('Đường dẫn hình ảnh tối đa 255 ký tự.', 'HinhAnh');
        }
        if (mb_strlen((string) ($d['MoTa'] ?? '')) > 255) {
            throw new ValidationException('Mô tả món tối đa 255 ký tự.', 'MoTa');
        }
    }

    private function assertUniqueName(string $name, ?string $ignore = null): void
    {
        $sql = 'SELECT MaMon FROM MONAN WHERE TenMon = ?';
        $params = [$name];
        if ($ignore !== null) {
            $sql .= ' AND MaMon <> ?';
            $params[] = $ignore;
        }
        $st = $this->db->prepare($sql);
        $st->execute($params);
        if ($st->fetch()) {
            throw new ValidationException('Tên món ăn đã tồn tại trong hệ thống.', 'TenMon');
        }
    }

    private function assertCategoryExists(string $id): void
    {
        $st = $this->db->prepare('SELECT 1 FROM DANHMUCMON WHERE MaDanhMuc = ?');
        $st->execute([$id]);
        if (!$st->fetchColumn()) {
            throw new ValidationException('Danh mục món ăn không tồn tại.', 'MaDanhMuc');
        }
    }

    private function assertIdAvailable(string $id): void
    {
        $st = $this->db->prepare('SELECT 1 FROM MONAN WHERE MaMon = ?');
        $st->execute([$id]);
        if ($st->fetchColumn()) {
            throw new ValidationException('Mã món đã tồn tại trong hệ thống.', 'MaMon');
        }
    }

    private function assertExists(string $id, string $action = 'xóa'): void
    {
        $st = $this->db->prepare('SELECT 1 FROM MONAN WHERE MaMon = ?');
        $st->execute([$id]);
        if (!$st->fetchColumn()) {
            throw new RuntimeException('Không tìm thấy món ăn cần ' . $action . '.');
        }
    }
}
