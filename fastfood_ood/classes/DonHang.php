<?php
class DonHang
{
    public function __construct(private PDO $db)
    {
    }

    /**
     * Tạo đơn hàng theo luồng nghiệp vụ trong báo cáo.
     * MaDonHang có dạng DH + YYMMDD + số thứ tự 2 chữ số (tối đa 99 đơn/ngày),
     * phù hợp với varchar(10) trong database.
     */
    public function create(array $items, string $hinhThuc, ?string $maBan, string $maNV, ?string $maKH, string $ghiChu = ''): string
    {
        if (!$items) {
            throw new Exception('Đơn hàng trống. Vui lòng chọn ít nhất một món.');
        }
        if (!in_array($hinhThuc, ['Tại bàn', 'Mang đi'], true)) {
            throw new Exception('Hình thức phục vụ không hợp lệ.');
        }
        if (mb_strlen($ghiChu) > 255) {
            throw new Exception('Ghi chú đơn hàng tối đa 255 ký tự.');
        }
        if ($maKH !== null) {
            $st = $this->db->prepare('SELECT 1 FROM KHACHHANG WHERE MaKH=?');
            $st->execute([$maKH]);
            if (!$st->fetchColumn()) {
                throw new Exception('Khách hàng không tồn tại.');
            }
        }

        $this->db->beginTransaction();
        try {
            // Khóa theo ngày để tránh hai lần tạo đơn cùng sinh một mã.
            $lockName = 'fastfood_order_' . date('Ymd');
            $lock = $this->db->query("SELECT GET_LOCK(" . $this->db->quote($lockName) . ", 5)")->fetchColumn();
            if ((int) $lock !== 1) {
                throw new Exception('Hệ thống đang tạo đơn khác. Vui lòng thử lại.');
            }

            try {
                // Kiểm tra bàn trong cùng transaction trước khi cập nhật trạng thái.
                if ($hinhThuc === 'Tại bàn') {
                    if (!$maBan) {
                        throw new Exception('Vui lòng chọn bàn.');
                    }

                    $st = $this->db->prepare('SELECT TrangThai FROM BAN WHERE MaBan=? FOR UPDATE');
                    $st->execute([$maBan]);
                    $ban = $st->fetch();

                    if (!$ban) {
                        throw new Exception('Bàn không tồn tại.');
                    }
                    if ($ban['TrangThai'] !== 'Trống') {
                        throw new Exception('Bàn đang có khách. Vui lòng chọn bàn khác hoặc cập nhật đơn hàng.');
                    }
                } else {
                    $maBan = null;
                }

                // Kiểm tra toàn bộ món tại thời điểm ghi đơn.
                $total = 0;
                $checked = [];

                foreach ($items as $it) {
                    $st = $this->db->prepare('SELECT * FROM MONAN WHERE MaMon=? FOR UPDATE');
                    $st->execute([$it['ma']]);
                    $m = $st->fetch();

                    if (!$m) {
                        throw new Exception('Có món trong đơn không còn tồn tại. Vui lòng tải lại trang và chọn lại.');
                    }
                    if ($m['TrangThai'] !== 'Còn hàng') {
                        throw new Exception('Món "' . $m['TenMon'] . '" đã hết hàng/ngừng bán.');
                    }

                    $qty = (int) $it['qty'];
                    if ($qty < 1) {
                        throw new Exception('Số lượng món "' . $m['TenMon'] . '" không hợp lệ (phải lớn hơn 0).');
                    }
                    if (mb_strlen(trim($it['note'] ?? '')) > 150) {
                        throw new Exception('Ghi chú món "' . $m['TenMon'] . '" tối đa 150 ký tự.');
                    }

                    $line = $qty * (float) $m['DonGia'];
                    $total += $line;
                    $checked[] = [
                        'm' => $m,
                        'qty' => $qty,
                        'note' => trim($it['note'] ?? '')
                    ];
                }

                // Database đang dùng varchar(10): DH + YYMMDD + NN.
                $prefix = 'DH' . date('ymd');
                $st = $this->db->prepare(
                    'SELECT MaDonHang FROM DONHANG WHERE MaDonHang LIKE ? ORDER BY MaDonHang DESC LIMIT 1 FOR UPDATE'
                );
                $st->execute([$prefix . '%']);
                $last = $st->fetchColumn();
                $next = $last ? ((int) substr($last, -2) + 1) : 1;

                if ($next > 99) {
                    throw new Exception('Đã đạt giới hạn 99 đơn trong ngày. Vui lòng dùng quy tắc mã đơn mới.');
                }

                $id = $prefix . str_pad((string) $next, 2, '0', STR_PAD_LEFT);

                $st = $this->db->prepare(
                    'INSERT INTO DONHANG(MaDonHang,NgayTao,HinhThuc,TrangThai,GhiChu,TongTienTamTin,MaBan,MaNV,MaKH)
                     VALUES(?,NOW(),?,?,?,?,?,?,?)'
                );
                $st->execute([$id, $hinhThuc, 'Chờ xử lý', $ghiChu, $total, $maBan, $maNV, $maKH]);

                $st2 = $this->db->prepare(
                    'INSERT INTO CHITIETDONHANG(MaDonHang,MaMon,SoLuong,DonGia,GhiChuMon) VALUES(?,?,?,?,?)'
                );
                foreach ($checked as $x) {
                    $st2->execute([$id, $x['m']['MaMon'], $x['qty'], $x['m']['DonGia'], $x['note']]);
                }

                if ($maBan) {
                    $this->db->prepare("UPDATE BAN SET TrangThai='Đang có khách' WHERE MaBan=?")
                        ->execute([$maBan]);
                }

                $this->db->commit();
                $this->db->query("SELECT RELEASE_LOCK(" . $this->db->quote($lockName) . ")");
                return $id;
            } catch (Throwable $e) {
                $this->db->query("SELECT RELEASE_LOCK(" . $this->db->quote($lockName) . ")");
                throw $e;
            }
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}
