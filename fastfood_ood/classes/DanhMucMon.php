<?php
/**
 * Lớp DanhMucMon – theo Class Diagram 1.5.3.5 của bá-o cáo.
 * Thuộc tính: maDanhMuc, tenDanhMuc, moTa.
 * Phương thức: themMon(), suaDanhMuc(), xoaDanhMuc().
 */
require_once __DIR__ . '/ValidationException.php';

class DanhMucMon
{
    public function __construct(private PDO $db)
    {
    }

    public function all(): array
    {
        return $this->db->query(
            'SELECT d.*,
                    (SELECT COUNT(*) FROM MONAN m WHERE m.MaDanhMuc=d.MaDanhMuc) AS SoMon
             FROM DANHMUCMON d
             ORDER BY d.TenDanhMuc'
        )->fetchAll();
    }

    public function find(string $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM DANHMUCMON WHERE MaDanhMuc = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    /** Class Diagram: themMon(mon: MonAn): void */
    public function themMon(MonAn $mon): void
    {
        // Quan hệ danh mục–món được thể hiện bằng MaDanhMuc trên MONAN.
        // Việc INSERT món cụ thể do MonAn::create() đảm nhiệm theo Use Case.
        // Phương thức này tồn tại để giữ đúng tên phương thức của Class Diagram.
    }

    /** Persistence hỗ trợ Use Case "Thêm món ăn/danh mục". */
    public function create(string $id, string $name, string $desc): void
    {
        $id = trim($id);
        $name = trim($name);
        $desc = trim($desc);

        if ($id === '') {
            throw new ValidationException('Thiếu thông tin bắt buộc: mã danh mục.', 'id');
        }
        if (!preg_match('/^[A-Za-z0-9_-]{1,10}$/', $id)) {
            throw new ValidationException('Mã danh mục chỉ gồm chữ, số, "-" hoặc "_" và tối đa 10 ký tự.', 'id');
        }
        $this->assertName($name);
        $this->assertDesc($desc);

        $st = $this->db->prepare('SELECT 1 FROM DANHMUCMON WHERE MaDanhMuc = ?');
        $st->execute([$id]);
        if ($st->fetchColumn()) {
            throw new ValidationException('Mã danh mục đã tồn tại trong hệ thống.', 'id');
        }

        $this->assertUniqueName($name);
        $st = $this->db->prepare('INSERT INTO DANHMUCMON(MaDanhMuc,TenDanhMuc,MoTa) VALUES(?,?,?)');
        $st->execute([$id, $name, $desc]);
    }

    /** Class Diagram: suaDanhMuc(): boolean */
    public function suaDanhMuc(string $id, string $name, string $desc): bool
    {
        $name = trim($name);
        $this->assertName($name);
        $this->assertDesc(trim($desc));
        $this->assertExists($id);
        $this->assertUniqueName($name, $id);

        $st = $this->db->prepare('UPDATE DANHMUCMON SET TenDanhMuc=?, MoTa=? WHERE MaDanhMuc=?');
        return $st->execute([$name, trim($desc), $id]);
    }

    /** Class Diagram: xoaDanhMuc(): boolean */
    public function xoaDanhMuc(string $id): bool
    {
        $this->assertExists($id);
        $st = $this->db->prepare('SELECT COUNT(*) FROM MONAN WHERE MaDanhMuc=?');
        $st->execute([$id]);
        if ((int) $st->fetchColumn() > 0) {
            throw new RuntimeException(
                'Danh mục đang chứa món ăn hoặc có dữ liệu liên quan. ' .
                'Không thể xóa; hãy xử lý món ăn trước.'
            );
        }

        $st = $this->db->prepare('DELETE FROM DANHMUCMON WHERE MaDanhMuc=?');
        return $st->execute([$id]);
    }

    // Alias persistence để giữ tương thích với code cũ.
    public function update(string $id, string $name, string $desc): void
    {
        $this->suaDanhMuc($id, $name, $desc);
    }

    public function delete(string $id): void
    {
        $this->xoaDanhMuc($id);
    }

    private function assertName(string $name): void
    {
        if ($name === '') {
            throw new ValidationException('Thiếu thông tin bắt buộc: tên danh mục.', 'name');
        }
        if (mb_strlen($name) > 100) {
            throw new ValidationException('Tên danh mục tối đa 100 ký tự.', 'name');
        }
    }

    private function assertDesc(string $desc): void
    {
        if (mb_strlen($desc) > 255) {
            throw new ValidationException('Mô tả danh mục tối đa 255 ký tự.', 'desc');
        }
    }

    private function assertUniqueName(string $name, ?string $ignore = null): void
    {
        $sql = 'SELECT MaDanhMuc FROM DANHMUCMON WHERE TenDanhMuc=?';
        $params = [$name];
        if ($ignore !== null) {
            $sql .= ' AND MaDanhMuc<>?';
            $params[] = $ignore;
        }
        $st = $this->db->prepare($sql);
        $st->execute($params);
        if ($st->fetch()) {
            throw new ValidationException('Tên danh mục đã tồn tại trong hệ thống.', 'name');
        }
    }

    private function assertExists(string $id): void
    {
        $st = $this->db->prepare('SELECT 1 FROM DANHMUCMON WHERE MaDanhMuc=?');
        $st->execute([$id]);
        if (!$st->fetchColumn()) {
            throw new RuntimeException('Không tìm thấy danh mục cần thao tác.');
        }
    }
}
