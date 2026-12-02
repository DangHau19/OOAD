CREATE DATABASE IF NOT EXISTS fastfood_ood CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE fastfood_ood;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS PHIEUTHUCHI, DANHMUCTHUCHI, CHAMCONG, PHANCA, CALAMVIEC, CHITIETPHIEUNHAP, PHIEUNHAP, NGUYENLIEU, NHACUNGCAP, HOADON, CHITIETDONHANG, DONHANG, BAN, MONAN, DANHMUCMON, TAIKHOAN, KHACHHANG, NHANVIEN;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE NHANVIEN(MaNV varchar(10) PRIMARY KEY,HoTen nvarchar(100) NOT NULL,SoDienThoai varchar(15),Email varchar(100),DiaChi nvarchar(200),ChucVu nvarchar(50) NOT NULL,NgayVaoLam date,TrangThai nvarchar(30) NOT NULL DEFAULT 'Đang làm') ENGINE=InnoDB;
CREATE TABLE KHACHHANG(MaKH varchar(10) PRIMARY KEY,HoTen nvarchar(100) NOT NULL,SoDienThoai varchar(15) NOT NULL UNIQUE,Email varchar(100),DiaChi nvarchar(200),NgaySinh date,HangThe nvarchar(30) NOT NULL DEFAULT 'Thường',DiemTichLuy int NOT NULL DEFAULT 0,NgayTao datetime NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB;
CREATE TABLE TAIKHOAN(TenDangNhap varchar(50) PRIMARY KEY,MatKhau varchar(255) NOT NULL,VaiTro nvarchar(50) NOT NULL,TrangThai nvarchar(30) NOT NULL DEFAULT 'Hoạt động',NgayTao datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,MaNV varchar(10) NOT NULL,FOREIGN KEY(MaNV) REFERENCES NHANVIEN(MaNV)) ENGINE=InnoDB;
CREATE TABLE DANHMUCMON(MaDanhMuc varchar(10) PRIMARY KEY,TenDanhMuc nvarchar(100) NOT NULL UNIQUE,MoTa nvarchar(255)) ENGINE=InnoDB;
CREATE TABLE MONAN(MaMon varchar(10) PRIMARY KEY,TenMon nvarchar(100) NOT NULL UNIQUE,DonGia decimal(18,2) NOT NULL,HinhAnh varchar(255),MoTa nvarchar(255),TrangThai nvarchar(30) NOT NULL DEFAULT 'Còn hàng',MaDanhMuc varchar(10) NOT NULL,FOREIGN KEY(MaDanhMuc) REFERENCES DANHMUCMON(MaDanhMuc)) ENGINE=InnoDB;
CREATE TABLE BAN(MaBan varchar(10) PRIMARY KEY,TenBan nvarchar(50) NOT NULL,SucChua int NOT NULL,TrangThai nvarchar(30) NOT NULL DEFAULT 'Trống') ENGINE=InnoDB;
CREATE TABLE DONHANG(MaDonHang varchar(10) PRIMARY KEY,NgayTao datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,HinhThuc nvarchar(30) NOT NULL,TrangThai nvarchar(30) NOT NULL DEFAULT 'Chờ xử lý',GhiChu nvarchar(255),TongTienTamTin decimal(18,2) NOT NULL DEFAULT 0,MaBan varchar(10),MaNV varchar(10) NOT NULL,MaKH varchar(10),FOREIGN KEY(MaBan) REFERENCES BAN(MaBan),FOREIGN KEY(MaNV) REFERENCES NHANVIEN(MaNV),FOREIGN KEY(MaKH) REFERENCES KHACHHANG(MaKH)) ENGINE=InnoDB;
CREATE TABLE CHITIETDONHANG(MaDonHang varchar(10) NOT NULL,MaMon varchar(10) NOT NULL,SoLuong int NOT NULL,DonGia decimal(18,2) NOT NULL,GhiChuMon nvarchar(150),PRIMARY KEY(MaDonHang,MaMon),FOREIGN KEY(MaDonHang) REFERENCES DONHANG(MaDonHang) ON DELETE CASCADE,FOREIGN KEY(MaMon) REFERENCES MONAN(MaMon)) ENGINE=InnoDB;
CREATE TABLE HOADON(MaHoaDon varchar(10) PRIMARY KEY,NgayLap datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,TongTien decimal(18,2) NOT NULL,GiamGia decimal(18,2) NOT NULL DEFAULT 0,TienKhachDua decimal(18,2) NOT NULL DEFAULT 0,TienThoi decimal(18,2) NOT NULL DEFAULT 0,PhuongThucTT nvarchar(50),TrangThaiTT nvarchar(30),MaDonHang varchar(10) NOT NULL,FOREIGN KEY(MaDonHang) REFERENCES DONHANG(MaDonHang)) ENGINE=InnoDB;
CREATE TABLE NHACUNGCAP(MaNCC varchar(10) PRIMARY KEY,TenNCC nvarchar(100) NOT NULL,SoDienThoai varchar(15),DiaChi nvarchar(200)) ENGINE=InnoDB;
CREATE TABLE NGUYENLIEU(MaNL varchar(10) PRIMARY KEY,TenNL nvarchar(100) NOT NULL,DonViTinh nvarchar(30) NOT NULL,SoLuongTon decimal(18,2) NOT NULL DEFAULT 0,MucTonToiThieu decimal(18,2) NOT NULL DEFAULT 0,DonGiaNhap decimal(18,2) NOT NULL DEFAULT 0) ENGINE=InnoDB;
CREATE TABLE PHIEUNHAP(MaPhieuNhap varchar(10) PRIMARY KEY,NgayNhap datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,TongTienNhap decimal(18,2) NOT NULL DEFAULT 0,TrangThai nvarchar(30) NOT NULL DEFAULT 'Chờ xử lý',LyDoHuy nvarchar(255),MaNCC varchar(10) NOT NULL,MaNV varchar(10) NOT NULL,FOREIGN KEY(MaNCC) REFERENCES NHACUNGCAP(MaNCC),FOREIGN KEY(MaNV) REFERENCES NHANVIEN(MaNV)) ENGINE=InnoDB;
CREATE TABLE CHITIETPHIEUNHAP(MaPhieuNhap varchar(10) NOT NULL,MaNL varchar(10) NOT NULL,SoLuongNhap decimal(18,2) NOT NULL,DonGiaNhap decimal(18,2) NOT NULL,PRIMARY KEY(MaPhieuNhap,MaNL),FOREIGN KEY(MaPhieuNhap) REFERENCES PHIEUNHAP(MaPhieuNhap) ON DELETE CASCADE,FOREIGN KEY(MaNL) REFERENCES NGUYENLIEU(MaNL)) ENGINE=InnoDB;
CREATE TABLE CALAMVIEC(MaCa varchar(10) PRIMARY KEY,TenCa nvarchar(50) NOT NULL,GioBatDau time NOT NULL,GioKetThuc time NOT NULL) ENGINE=InnoDB;
CREATE TABLE PHANCA(MaPhanCa varchar(10) PRIMARY KEY,NgayLamViec date NOT NULL,GhiChu nvarchar(255),MaCa varchar(10) NOT NULL,MaNV varchar(10) NOT NULL,FOREIGN KEY(MaCa) REFERENCES CALAMVIEC(MaCa),FOREIGN KEY(MaNV) REFERENCES NHANVIEN(MaNV)) ENGINE=InnoDB;
CREATE TABLE CHAMCONG(MaChamCong varchar(10) PRIMARY KEY,NgayChamCong date NOT NULL,GioVao time,GioRa time,TrangThaiDiLam nvarchar(30),MaNV varchar(10) NOT NULL,FOREIGN KEY(MaNV) REFERENCES NHANVIEN(MaNV)) ENGINE=InnoDB;
CREATE TABLE DANHMUCTHUCHI(MaDanhMuc varchar(10) PRIMARY KEY,TenDanhMuc nvarchar(100) NOT NULL,Loai nvarchar(10) NOT NULL,MoTa nvarchar(255),TrangThai nvarchar(30) NOT NULL DEFAULT 'Hoạt động') ENGINE=InnoDB;
CREATE TABLE PHIEUTHUCHI(MaPhieu varchar(10) PRIMARY KEY,NgayLap datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,SoTien decimal(18,2) NOT NULL,Loai nvarchar(10) NOT NULL,NoiDung nvarchar(255),TrangThai nvarchar(30) NOT NULL DEFAULT 'Hợp lệ',LyDoHuy nvarchar(255),MaDanhMuc varchar(10) NOT NULL,MaNV varchar(10) NOT NULL,FOREIGN KEY(MaDanhMuc) REFERENCES DANHMUCTHUCHI(MaDanhMuc),FOREIGN KEY(MaNV) REFERENCES NHANVIEN(MaNV)) ENGINE=InnoDB;

INSERT INTO NHANVIEN VALUES
('NV001',N'Nguyễn Minh Anh','0901000001','anh@fastfood.local',N'Quận 1, TP.HCM',N'Quản lý','2025-01-05',N'Đang làm'),
('NV002',N'Lê Hoàng Nam','0901000002','nam@fastfood.local',N'Quận 3, TP.HCM',N'Phục vụ','2025-02-10',N'Đang làm'),
('NV003',N'Trần Ngọc Mai','0901000003','mai@fastfood.local',N'Quận 10, TP.HCM',N'Thu ngân','2025-03-12',N'Đang làm');
INSERT INTO TAIKHOAN VALUES
('admin','$2y$12$Sdo.e5UdXLmO1BoQ9hOcAuoBpRYUaC1W4nEhF/HZlwAra/55Ll6zG',N'Admin',N'Hoạt động',NOW(),'NV001'),
('nv001','$2y$12$R0/MPn/CilFGYJJKlt5cBuIC9wum299jBmGWZtfjRI9z2Oq9JFQ06',N'Phục vụ',N'Hoạt động',NOW(),'NV002'),
('thu ngan','$2y$12$R0/MPn/CilFGYJJKlt5cBuIC9wum299jBmGWZtfjRI9z2Oq9JFQ06',N'Thu ngân',N'Hoạt động',NOW(),'NV003');
INSERT INTO KHACHHANG VALUES
('KH001',N'Phạm Gia Huy','0911000001','huy@example.local',N'TP.HCM','2002-05-12',N'Bạc',120,NOW()),
('KH002',N'Đỗ Ngọc Linh','0911000002','linh@example.local',N'TP.HCM','2001-11-03',N'Thường',45,NOW()),
('KH003',N'Võ Quốc Bảo','0911000003','bao@example.local',N'TP.HCM','1999-08-21',N'Vàng',320,NOW());
INSERT INTO DANHMUCMON VALUES
('DM01',N'Burger',N'Các món burger'),('DM02',N'Pizza',N'Pizza đế mỏng'),('DM03',N'Món ăn kèm',N'Khoai, gà và món phụ'),('DM04',N'Nước uống',N'Nước ngọt và đồ uống'),('DM05',N'Tráng miệng',N'Các món ngọt');
INSERT INTO MONAN VALUES
('MA001',N'Classic Burger',59000,'assets/images/burger.svg',N'Bò nướng, phô mai, rau xanh và sốt đặc biệt',N'Còn hàng','DM01'),
('MA002',N'Cheese Burger',69000,'assets/images/burger.svg',N'Bò nướng phủ phô mai cheddar',N'Còn hàng','DM01'),
('MA003',N'Chicken Burger',62000,'assets/images/burger.svg',N'Gà giòn, xà lách và sốt mayo',N'Còn hàng','DM01'),
('MA004',N'Pepperoni Pizza',129000,'assets/images/pizza.svg',N'Pizza pepperoni phô mai',N'Còn hàng','DM02'),
('MA005',N'Veggie Pizza',119000,'assets/images/pizza.svg',N'Pizza rau củ và phô mai',N'Còn hàng','DM02'),
('MA006',N'Khoai tây chiên',39000,'assets/images/burger.svg',N'Khoai tây chiên giòn',N'Còn hàng','DM03'),
('MA007',N'Gà viên giòn',49000,'assets/images/burger.svg',N'Gà viên chiên giòn',N'Còn hàng','DM03'),
('MA008',N'Coca-Cola',25000,'assets/images/drink.svg',N'Nước ngọt có ga',N'Còn hàng','DM04'),
('MA009',N'Pepsi',25000,'assets/images/drink.svg',N'Nước ngọt có ga',N'Còn hàng','DM04'),
('MA010',N'Chocolate Cake',45000,'assets/images/pizza.svg',N'Bánh chocolate mềm',N'Hết hàng','DM05'),
('MA011',N'Combo Burger + Khoai + Nước',99000,'assets/images/burger.svg',N'Combo tiết kiệm cho 1 người',N'Còn hàng','DM01');
INSERT INTO BAN VALUES
('B01',N'Bàn 01',2,N'Trống'),('B02',N'Bàn 02',2,N'Trống'),('B03',N'Bàn 03',4,N'Đang có khách'),('B04',N'Bàn 04',4,N'Trống'),('B05',N'Bàn 05',6,N'Trống'),('B06',N'Bàn 06',6,N'Trống'),('B07',N'Bàn 07',4,N'Đang có khách'),('B08',N'Bàn 08',2,N'Trống');
INSERT INTO DONHANG VALUES('DH260001','2026-11-24 10:15:00',N'Tại bàn',N'Đã thanh toán',N'',153000,'B03','NV002','KH001');
INSERT INTO CHITIETDONHANG VALUES('DH260001','MA001',1,59000,N'Không hành'),('DH260001','MA006',1,39000,N'Ít muối'),('DH260001','MA008',2,25000,N'Không đá');
INSERT INTO HOADON VALUES('HD260001','2026-11-24 10:30:00',153000,0,200000,47000,N'Tiền mặt',N'Đã thanh toán','DH260001');
INSERT INTO NHACUNGCAP VALUES('NCC01',N'Công ty Thực phẩm ABC','0283000001',N'TP.HCM'),('NCC02',N'Nhà cung cấp Fresh Food','0283000002',N'TP.HCM');
INSERT INTO NGUYENLIEU VALUES('NL01',N'Thịt bò','Kg',18,5,145000),('NL02',N'Phô mai','Kg',7,3,120000),('NL03',N'Khoai tây','Kg',25,8,35000),('NL04',N'Bánh burger','Cái',90,20,8000),('NL05',N'Nước ngọt','Thùng',12,4,180000);
INSERT INTO PHIEUNHAP VALUES('PN001','2026-11-20 09:00:00',2850000,N'Đã nhập kho',NULL,'NCC01','NV001');
INSERT INTO CHITIETPHIEUNHAP VALUES('PN001','NL01',15,145000),('PN001','NL02',10,120000),('PN001','NL03',20,35000);
INSERT INTO CALAMVIEC VALUES('CA01',N'Ca sáng','07:00:00','12:00:00'),('CA02',N'Ca chiều','12:00:00','17:00:00'),('CA03',N'Ca tối','17:00:00','22:00:00');
INSERT INTO PHANCA VALUES('PC001','2026-11-24',N'Phục vụ khu vực bàn 01-04','CA01','NV002'),('PC002','2026-11-24',N'Thu ngân','CA02','NV003');
INSERT INTO CHAMCONG VALUES('CC001','2026-11-24','07:02:00','11:58:00',N'Đi trễ','NV002'),('CC002','2026-11-24','12:00:00',NULL,N'Đúng giờ','NV003');
INSERT INTO DANHMUCTHUCHI VALUES('TC01',N'Tiền điện',N'Chi',N'Chi phí điện hàng tháng',N'Hoạt động'),('TC02',N'Tiền nước',N'Chi',N'Chi phí nước',N'Hoạt động'),('TC03',N'Thu khác',N'Thu',N'Các khoản thu nội bộ khác',N'Hoạt động');
INSERT INTO PHIEUTHUCHI VALUES('PTC001','2026-11-23 18:00:00',500000,N'Chi',N'Mua vật tư vệ sinh',N'Hợp lệ',NULL,'TC01','NV001'),('PTC002','2026-11-24 10:30:00',100000,N'Thu',N'Thu khác',N'Hợp lệ',NULL,'TC03','NV001');
