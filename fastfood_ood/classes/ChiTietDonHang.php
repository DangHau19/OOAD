<?php
class ChiTietDonHang
{
    public function tinhThanhTien(int $soLuong, float $donGia): float
    {
        return $soLuong * $donGia;
    }
    public function capNhatSoLuong(int $soLuongMoi): void
    {
        if ($soLuongMoi < 1)
            throw new InvalidArgumentException('Số lượng phải lớn hơn 0.');
    }
}
