<<<<<<< HEAD
-- Import into an existing empty database selected in phpMyAdmin.
SET NAMES utf8mb4;
SET @OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS;
SET FOREIGN_KEY_CHECKS = 0;
SET @OLD_SQL_MODE = @@SQL_MODE;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bienbankiemdinh`
--

CREATE TABLE `bienbankiemdinh` (
  `maBienBan` varchar(30) NOT NULL COMMENT 'PK: KDxxxxxx',
  `loaiKiemDinh` varchar(30) NOT NULL COMMENT 'Nguyên liệu | Thành phẩm',
  `maLoNL` varchar(30) DEFAULT NULL,
  `maLoTP` varchar(30) DEFAULT NULL,
  `ngayKiemDinh` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiKiemDinh` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Bộ phận QC',
  `ketQuaTongThe` varchar(30) DEFAULT NULL COMMENT 'Đạt | Không đạt (NULL khi Nháp)',
  `lyDoKhongDat` varchar(500) DEFAULT NULL,
  `ghiChu` varchar(500) DEFAULT NULL,
  `trangThaiBienBan` varchar(50) NOT NULL DEFAULT 'Nháp' COMMENT 'Nháp | Đã xác nhận'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `bienbankiemdinh`
--

INSERT INTO `bienbankiemdinh` (`maBienBan`, `loaiKiemDinh`, `maLoNL`, `maLoTP`, `ngayKiemDinh`, `nguoiKiemDinh`, `ketQuaTongThe`, `lyDoKhongDat`, `ghiChu`, `trangThaiBienBan`) VALUES
=======
-- =====================================================================
-- BẢN CSDL CHO SHARED HOSTING / cPanel (phpMyAdmin) - quanlykho_hosting.sql
-- Sinh tự động từ database/quanlykho.sql. KHÔNG sửa tay, hãy sửa file gốc rồi sinh lại.
-- Khác biệt so với bản gốc:
--   * Đã bỏ DROP DATABASE / CREATE DATABASE / USE (hosting cấp sẵn DB dạng user_quanlykho).
--   * VIEW không gán tài khoản người tạo (tránh lỗi #1227 thiếu quyền SUPER).
--   * Tự xóa sạch bảng/view cũ trước khi tạo => có thể import lại nhiều lần.
--   * FOREIGN_KEY_CHECKS tắt trong suốt quá trình import, chỉ bật lại ở cuối file.
-- Cách dùng: phpMyAdmin -> chọn đúng database của hosting -> Import -> chọn file này.
-- =====================================================================

SET NAMES utf8mb4;
SET time_zone = '+07:00';
SET FOREIGN_KEY_CHECKS = 0;

-- Dọn đối tượng cũ (nếu import lại)
DROP VIEW IF EXISTS `v_BaoCaoChenhLechNhapKhoNguyenLieu`;
DROP VIEW IF EXISTS `v_NguyenLieuTonKhoCanHan`;
DROP VIEW IF EXISTS `v_GoiYXuatKhoFEFO`;
DROP VIEW IF EXISTS `v_BaoCaoChenhLechNhapKho`;
DROP VIEW IF EXISTS `v_ThanhPhamTonKhoCanHan`;
DROP VIEW IF EXISTS `v_TinhTrangSucChuaKeKho`;
DROP VIEW IF EXISTS `vw_HoSoChoPheDuyet`;
DROP VIEW IF EXISTS `vw_KetQuaKiemDinhChiTiet`;
DROP VIEW IF EXISTS `vw_LichSuPheDuyet`;
DROP TABLE IF EXISTS `vaitro`;
DROP TABLE IF EXISTS `nhanvien`;
DROP TABLE IF EXISTS `taikhoan`;
DROP TABLE IF EXISTS `chucnang`;
DROP TABLE IF EXISTS `phanquyen`;
DROP TABLE IF EXISTS `nhacungcap`;
DROP TABLE IF EXISTS `nguyenlieu`;
DROP TABLE IF EXISTS `nhomthanhpham`;
DROP TABLE IF EXISTS `thanhpham`;
DROP TABLE IF EXISTS `kehoachsanxuat`;
DROP TABLE IF EXISTS `kho`;
DROP TABLE IF EXISTS `vitrikho`;
DROP TABLE IF EXISTS `longuyenlieu`;
DROP TABLE IF EXISTS `lothanhpham`;
DROP TABLE IF EXISTS `tonkho`;
DROP TABLE IF EXISTS `tieuchikiemdinh`;
DROP TABLE IF EXISTS `bienbankiemdinh`;
DROP TABLE IF EXISTS `chitietkiemdinh`;
DROP TABLE IF EXISTS `phieuyeucaunhap`;
DROP TABLE IF EXISTS `chitietyeucaunhap`;
DROP TABLE IF EXISTS `lenhdieuphoinhap`;
DROP TABLE IF EXISTS `phieunhapkho`;
DROP TABLE IF EXISTS `phieuyeucauxuat`;
DROP TABLE IF EXISTS `chitietyeucauxuat`;
DROP TABLE IF EXISTS `lenhdieuphoixuat`;
DROP TABLE IF EXISTS `chitietdieuphoixuat`;
DROP TABLE IF EXISTS `phieuxuatkho`;
DROP TABLE IF EXISTS `chitietphieuxuat`;
DROP TABLE IF EXISTS `yeucauxuatbosung`;
DROP TABLE IF EXISTS `dotkiemke`;
DROP TABLE IF EXISTS `phancongkiemke`;
DROP TABLE IF EXISTS `bienbankiemke`;
DROP TABLE IF EXISTS `chitietkiemke`;
DROP TABLE IF EXISTS `bienbanxulychenhlech`;
DROP TABLE IF EXISTS `chitietxulychenhlech`;
DROP TABLE IF EXISTS `bienbanthieuhang`;
DROP TABLE IF EXISTS `bienbanxulyhanghong`;
DROP TABLE IF EXISTS `chitietxulyhanghong`;
DROP TABLE IF EXISTS `denghitieuhuy`;
DROP TABLE IF EXISTS `phieupheduyet`;
DROP TABLE IF EXISTS `phieuxuattieuhuy`;
DROP TABLE IF EXISTS `chitietphieuxuattieuhuy`;
DROP TABLE IF EXISTS `chitietphieunhap`;
DROP TABLE IF EXISTS `chitietdieuphoinhap`;

-- =====================================================================
-- CƠ SỞ DỮ LIỆU CHUẨN: HỆ THỐNG QUẢN LÝ KHO NHÀ MÁY BÁNH QUY (NHÓM VƯỢT QUA)
-- Database  : quanlykho_vuotqua
-- Quy mô    : Đầy đủ 42 Bảng (gồm bảng chitietphieunhap) + Dữ liệu kiểm thử 6 phân hệ + 9 Views
-- Vai trò   : Đúng 6 vai trò theo Use Case Diagram (VT01..VT06)
-- Ghi chú   : Đầu vào PhieuYeuCauNhap, PhieuYeuCauXuat, YeuCauXuatBoSung
--             được tiếp nhận từ file Excel qua UC 1.1 (Quản lý kho).
-- Tương thích: MySQL 8.0+ / MariaDB 10.4+ (UTF8MB4)
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+07:00';

-- =====================================================================
-- PHẦN 1: NGƯỜI DÙNG & PHÂN QUYỀN RBAC - 6 VAI TRÒ (5 BẢNG: 01 -> 05)
-- =====================================================================

-- BẢNG 01: vaitro
CREATE TABLE vaitro (
  maVaiTro VARCHAR(20) NOT NULL COMMENT 'PK: VT01..VT06 (6 vai trò mặc định theo Use Case Diagram)',
  tenVaiTro VARCHAR(100) NOT NULL,
  moTa VARCHAR(255) DEFAULT NULL,
  ngayTao DATE NOT NULL,
  laMacDinh TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1: Vai trò mặc định cấm xóa, 0: Vai trò tùy chỉnh',
  isDeleted TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0: Hoạt động, 1: Xóa mềm',
  PRIMARY KEY (maVaiTro),
  UNIQUE KEY uq_vaitro_ten (tenVaiTro),
  CONSTRAINT chk_vt_md CHECK (laMacDinh IN (0, 1)),
  CONSTRAINT chk_vt_del CHECK (isDeleted IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='6 vai trò hệ thống chuẩn theo đặc tả Use Case';

INSERT INTO vaitro (maVaiTro, tenVaiTro, moTa, ngayTao, laMacDinh, isDeleted) VALUES
('VT01', 'Quản trị viên', 'Quản trị hệ thống: quản lý tài khoản, vai trò và ma trận phân quyền, danh mục', '2026-10-01', 1, 0),
('VT02', 'Quản lý kho', 'Tiếp nhận phiếu yêu cầu nhập xuất từ Excel, điều phối nhập/xuất FEFO, quản lý danh mục/kho/vị trí, lập hồ sơ chênh lệch/hàng hỏng/tiêu hủy, xem báo cáo', '2026-10-01', 1, 0),
('VT03', 'Nhân viên kho', 'Trực tiếp lập phiếu nhập kho, phiếu xuất kho, phiếu xuất tiêu hủy, cập nhật vị trí lưu trữ (không điều phối)', '2026-10-01', 1, 0),
('VT04', 'Nhóm kiểm kê', 'Thực hiện kiểm đếm thực địa, lập biên bản kiểm kê và ghi nhận chênh lệch', '2026-10-01', 1, 0),
('VT05', 'Bộ phận QC', 'Kiểm định chất lượng lô nguyên liệu & thành phẩm theo bộ tiêu chí, lập biên bản kiểm định', '2026-10-01', 1, 0),
('VT06', 'Ban giám đốc', 'Ban hành đợt kiểm kê, phê duyệt xử lý chênh lệch/tiêu hủy/hàng hỏng/xuất bổ sung, xem báo cáo thống kê', '2026-10-01', 1, 0);

-- BẢNG 02: nhanvien
CREATE TABLE nhanvien (
  maNV VARCHAR(20) NOT NULL COMMENT 'PK: NVxxx',
  hoTen VARCHAR(100) NOT NULL,
  vaiTro VARCHAR(20) NOT NULL COMMENT 'Mã chức danh tham chiếu (Phân quyền chính lấy từ taikhoan.maVaiTro)',
  soDienThoai VARCHAR(15) NOT NULL,
  email VARCHAR(100) NOT NULL,
  maKho VARCHAR(20) DEFAULT NULL COMMENT 'FK -> kho(maKho): Kho vật lý nhân viên kho phụ trách (NULL với Admin/QLK/QC/Kiểm kê/BGD)',
  PRIMARY KEY (maNV),
  UNIQUE KEY uq_nv_sdt (soDienThoai),
  UNIQUE KEY uq_nv_email (email),
  KEY fk_nv_kho (maKho),
  CONSTRAINT fk_nv_kho FOREIGN KEY (maKho) REFERENCES kho (maKho)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Hồ sơ nhân viên vận hành kho';

INSERT INTO nhanvien (maNV, hoTen, vaiTro, soDienThoai, email, maKho) VALUES
('NV001', 'Lê Minh Thiện Phúc', 'VT05', '0901000001', 'phuc@iuh.edu.vn', NULL),
('NV002', 'Võ Thị Tuyết Ngân', 'VT04', '0901000002', 'ngan@iuh.edu.vn', NULL),
('NV003', 'Trần Bích Thuận', 'VT02', '0901000003', 'thuan@iuh.edu.vn', NULL),
('NV004', 'Trần Thanh Toàn', 'VT02', '0901000004', 'toan@iuh.edu.vn', NULL),
('NV005', 'Trần Văn Sang', 'VT03', '0901000005', 'sang@iuh.edu.vn', 'KHO_NVL_01'),
('NV006', 'Nguyễn Hữu Lộc', 'VT03', '0901000006', 'loc@iuh.edu.vn', 'KHO_TP_01'),
('NV010', 'Đỗ Thành Đạt', 'VT01', '0909999000', 'admin@kho.vn', NULL),
('NV011', 'Nguyễn Văn An', 'VT02', '0909999001', 'quanly@kho.vn', NULL),
('NV012', 'Trần Thị Bình', 'VT03', '0909999002', 'nhanvienkho@kho.vn', 'KHO_TP_02'),
('NV013', 'Lê Hoàng Cường', 'VT05', '0909999003', 'qc@kho.vn', NULL),
('NV014', 'Phạm Minh Dũng', 'VT04', '0909999004', 'kiemke@kho.vn', NULL),
('NV015', 'Hoàng Văn Giang', 'VT06', '0909999005', 'giamdoc@kho.vn', NULL),
('NV016', 'Vũ Thị Hạnh', 'VT03', '0909999006', 'hanh.kho@kho.vn', 'KHO_NVL_02');

-- BẢNG 03: taikhoan
CREATE TABLE taikhoan (
  maTaiKhoan VARCHAR(20) NOT NULL COMMENT 'PK: TKxxx',
  maNV VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) 1-1',
  maVaiTro VARCHAR(20) NOT NULL COMMENT 'FK -> vaitro(maVaiTro) nguồn phân quyền chính',
  tenDangNhap VARCHAR(50) NOT NULL,
  matKhau VARCHAR(255) NOT NULL COMMENT 'Mật khẩu (demo 123456; app hỗ trợ password_hash/verify)',
  ngayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Hoạt động' COMMENT 'Hoạt động | Khóa | Chờ kích hoạt',
  PRIMARY KEY (maTaiKhoan),
  UNIQUE KEY uq_tk_nv (maNV),
  UNIQUE KEY uq_tk_user (tenDangNhap),
  KEY fk_tk_vt (maVaiTro),
  CONSTRAINT fk_tk_nv FOREIGN KEY (maNV) REFERENCES nhanvien (maNV),
  CONSTRAINT fk_tk_vt FOREIGN KEY (maVaiTro) REFERENCES vaitro (maVaiTro),
  CONSTRAINT chk_tk_acc_tt CHECK (trangThai IN ('Hoạt động', 'Khóa', 'Chờ kích hoạt'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Tài khoản đăng nhập hệ thống (mỗi nhân viên 1 tài khoản)';

INSERT INTO taikhoan (maTaiKhoan, maNV, maVaiTro, tenDangNhap, matKhau, ngayTao, trangThai) VALUES
('TK001', 'NV001', 'VT05', 'phuc_qc', '123456', '2026-10-01 08:00:00', 'Hoạt động'),
('TK002', 'NV002', 'VT04', 'ngan_kiemke', '123456', '2026-10-01 08:05:00', 'Hoạt động'),
('TK003', 'NV003', 'VT02', 'thuan_qlk', '123456', '2026-10-01 08:10:00', 'Hoạt động'),
('TK004', 'NV004', 'VT02', 'toan_qlk', '123456', '2026-10-01 08:15:00', 'Hoạt động'),
('TK005', 'NV005', 'VT03', 'sang_kho', '123456', '2026-10-01 08:20:00', 'Hoạt động'),
('TK006', 'NV006', 'VT03', 'loc_kho', '123456', '2026-10-01 08:25:00', 'Hoạt động'),
('TK010', 'NV010', 'VT01', 'admin', '123456', '2026-10-01 07:30:00', 'Hoạt động'),
('TK011', 'NV011', 'VT02', 'quanly', '123456', '2026-10-01 07:35:00', 'Hoạt động'),
('TK012', 'NV012', 'VT03', 'nhanvienkho', '123456', '2026-10-01 07:40:00', 'Hoạt động'),
('TK013', 'NV013', 'VT05', 'qc', '123456', '2026-10-01 07:45:00', 'Hoạt động'),
('TK014', 'NV014', 'VT04', 'kiemke', '123456', '2026-10-01 07:50:00', 'Hoạt động'),
('TK015', 'NV015', 'VT06', 'giamdoc', '123456', '2026-10-01 07:55:00', 'Hoạt động'),
('TK016', 'NV016', 'VT03', 'hanh_kho', '123456', '2026-10-05 10:00:00', 'Khóa');

-- BẢNG 04: chucnang
CREATE TABLE chucnang (
  maChucNang VARCHAR(20) NOT NULL COMMENT 'PK: CNxxx',
  tenChucNang VARCHAR(100) NOT NULL,
  maModule VARCHAR(20) NOT NULL COMMENT 'MOD01..MOD06',
  tenModule VARCHAR(100) NOT NULL,
  PRIMARY KEY (maChucNang)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Danh mục chức năng nghiệp vụ cho ma trận phân quyền RBAC';

INSERT INTO chucnang (maChucNang, tenChucNang, maModule, tenModule) VALUES
('CN001', 'Tiếp nhận phiếu yêu cầu từ Excel', 'MOD01', 'Nguyên vật liệu & Nhập kho'),
('CN002', 'Quản lý danh mục nguyên liệu', 'MOD01', 'Nguyên vật liệu & Nhập kho'),
('CN003', 'Điều phối nhập nguyên liệu', 'MOD01', 'Nguyên vật liệu & Nhập kho'),
('CN004', 'Lập phiếu nhập nguyên liệu', 'MOD01', 'Nguyên vật liệu & Nhập kho'),
('CN005', 'Quản lý tài khoản người dùng', 'MOD01', 'Nguyên vật liệu & Nhập kho'),
('CN006', 'Xem báo cáo thống kê nhập/xuất & tồn kho', 'MOD02', 'Xuất NVL, Báo cáo & Phân quyền'),
('CN007', 'Lập phiếu xuất nguyên liệu', 'MOD02', 'Xuất NVL, Báo cáo & Phân quyền'),
('CN008', 'Điều phối xuất nguyên liệu theo FEFO', 'MOD02', 'Xuất NVL, Báo cáo & Phân quyền'),
('CN009', 'Quản lý vai trò và phân quyền', 'MOD02', 'Xuất NVL, Báo cáo & Phân quyền'),
('CN010', 'Điều phối & Lập phiếu nhập thành phẩm', 'MOD03', 'Thành phẩm & Nhập kho'),
('CN011', 'Quản lý danh mục thành phẩm', 'MOD03', 'Thành phẩm & Nhập kho'),
('CN012', 'Điều phối & Lập phiếu xuất thành phẩm FEFO', 'MOD04', 'Xuất TP & Xử lý sự cố'),
('CN013', 'Xử lý hàng hư hỏng (NL & TP)', 'MOD04', 'Xuất TP & Xử lý sự cố'),
('CN014', 'Phê duyệt yêu cầu xuất bổ sung', 'MOD04', 'Xuất TP & Xử lý sự cố'),
('CN015', 'Quản lý kho, vị trí kệ & Đợt kiểm kê', 'MOD05', 'Quản lý Kho & Kiểm kê'),
('CN016', 'Lập biên bản kiểm kê thực địa', 'MOD05', 'Quản lý Kho & Kiểm kê'),
('CN017', 'Lập biên bản kiểm định QC (NL & TP)', 'MOD06', 'QC & Phê duyệt Ban giám đốc'),
('CN018', 'Xử lý chênh lệch, tiêu hủy & Phê duyệt BGD', 'MOD06', 'QC & Phê duyệt Ban giám đốc');

-- BẢNG 05: phanquyen
CREATE TABLE phanquyen (
  maVaiTro VARCHAR(20) NOT NULL,
  maChucNang VARCHAR(20) NOT NULL,
  xem TINYINT(1) NOT NULL DEFAULT 0,
  them TINYINT(1) NOT NULL DEFAULT 0,
  sua TINYINT(1) NOT NULL DEFAULT 0,
  xoa TINYINT(1) NOT NULL DEFAULT 0,
  duyet TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (maVaiTro, maChucNang),
  KEY fk_pq_cn (maChucNang),
  CONSTRAINT fk_pq_vt FOREIGN KEY (maVaiTro) REFERENCES vaitro (maVaiTro) ON DELETE CASCADE,
  CONSTRAINT fk_pq_cn FOREIGN KEY (maChucNang) REFERENCES chucnang (maChucNang) ON DELETE CASCADE,
  CONSTRAINT chk_pq_logic CHECK (xem = 1 OR (them = 0 AND sua = 0 AND xoa = 0 AND duyet = 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Ma trận phân quyền: có bất kỳ quyền Thêm/Sửa/Xóa/Duyệt thì bắt buộc có quyền Xem';

INSERT INTO phanquyen (maVaiTro, maChucNang, xem, them, sua, xoa, duyet) VALUES
-- VT01: Quản trị viên
('VT01', 'CN005', 1, 1, 1, 1, 0),
('VT01', 'CN009', 1, 1, 1, 1, 1),
-- VT02: Quản lý kho
('VT02', 'CN001', 1, 1, 1, 1, 0),
('VT02', 'CN002', 1, 1, 1, 0, 0),
('VT02', 'CN003', 1, 1, 1, 0, 1),
('VT02', 'CN006', 1, 0, 0, 0, 0),
('VT02', 'CN008', 1, 1, 1, 0, 1),
('VT02', 'CN010', 1, 1, 1, 0, 1),
('VT02', 'CN011', 1, 1, 1, 0, 0),
('VT02', 'CN012', 1, 1, 1, 0, 1),
('VT02', 'CN013', 1, 1, 1, 0, 0),
('VT02', 'CN015', 1, 1, 1, 0, 0),
('VT02', 'CN018', 1, 1, 1, 0, 0),
-- VT03: Nhân viên kho
('VT03', 'CN004', 1, 1, 0, 0, 0),
('VT03', 'CN007', 1, 1, 0, 0, 0),
('VT03', 'CN010', 1, 1, 0, 0, 0),
('VT03', 'CN012', 1, 1, 0, 0, 0),
('VT03', 'CN015', 1, 0, 1, 0, 0),
('VT03', 'CN018', 1, 1, 0, 0, 0),
-- VT04: Nhóm kiểm kê
('VT04', 'CN016', 1, 1, 1, 0, 0),
-- VT05: Bộ phận QC
('VT05', 'CN017', 1, 1, 1, 0, 1),
-- VT06: Ban giám đốc
('VT06', 'CN006', 1, 0, 0, 0, 0),
('VT06', 'CN014', 1, 0, 0, 0, 1),
('VT06', 'CN015', 1, 1, 0, 0, 1),
('VT06', 'CN018', 1, 0, 0, 0, 1);


-- =====================================================================
-- PHẦN 2: DANH MỤC MASTER DATA & HẠ TẦNG KHO (7 BẢNG: 06 -> 12)
-- =====================================================================

-- BẢNG 06: nhacungcap
CREATE TABLE nhacungcap (
  maNCC VARCHAR(20) NOT NULL COMMENT 'PK: NCCxx',
  tenNCC VARCHAR(150) NOT NULL,
  soDienThoai VARCHAR(15) DEFAULT NULL,
  diaChi VARCHAR(255) DEFAULT NULL,
  email VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (maNCC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO nhacungcap (maNCC, tenNCC, soDienThoai, diaChi, email) VALUES
('NCC01', 'Công ty CP Xay Lúa Mì Việt Nam (Flour Mill)', '02838123456', 'KCN Tân Bình, Tân Phú, TP.HCM', 'sales@luami.vn'),
('NCC02', 'Fonterra Brands Vietnam Co., Ltd', '02839998888', 'Tòa nhà Bitexco, Q.1, TP.HCM', 'orders@fonterra.com'),
('NCC03', 'Công ty CP Đường Biên Hòa (SBT)', '02513836123', 'KCN Biên Hòa 1, Đồng Nai', 'contact@ttcsugar.com.vn'),
('NCC04', 'Công ty TNHH Ba Huân (Trứng gà sạch)', '02838555666', 'Huyện Cần Giuộc, Long An', 'kinhdoanh@bahuan.vn'),
('NCC05', 'Puratos Grand-Place Vietnam (Socola & Phụ gia)', '02743782999', 'KCN VSIP 1, Thuận An, Bình Dương', 'info@puratos.vn'),
('NCC06', 'Công ty TNHH Mauri Lafrancaise', '02513891444', 'KCN Amata, Biên Hòa, Đồng Nai', 'sales@abmauri.com.vn'),
('NCC07', 'Công ty TNHH Thực Phẩm Alsa Pháp', '02837772233', 'KCN Cát Lái, TP. Thủ Đức, TP.HCM', 'support@alsa.com.vn'),
('NCC08', 'Công ty Muối Tinh Bạc Liêu (Bacosalt)', '02913822111', 'Phường 2, TP. Bạc Liêu', 'sales@bacosalt.com.vn'),
('NCC09', 'Công ty TNHH Chế Biến Dừa Bến Tre (Betrimex)', '02753822333', 'KCN Giao Long, Châu Thành, Bến Tre', 'sales@betrimex.com.vn');

-- BẢNG 07: nguyenlieu
CREATE TABLE nguyenlieu (
  maNL VARCHAR(20) NOT NULL COMMENT 'PK: NLxxx',
  tenNL VARCHAR(150) NOT NULL,
  donViTinh VARCHAR(20) NOT NULL COMMENT 'Khóa không cho sửa khi đã phát sinh giao dịch',
  loaiKhoBaoQuan VARCHAR(50) NOT NULL DEFAULT 'Kho khô' COMMENT 'Kho khô | Kho mát | Kho lạnh (phải khớp kho.dieuKienBaoQuan)',
  nhietDoTieuChuan FLOAT DEFAULT NULL,
  doAmTieuChuan FLOAT DEFAULT NULL,
  dinhMucToiThieu DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Hoạt động' COMMENT 'Hoạt động | Ngừng sử dụng',
  soLuongTon DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Tổng tồn dẫn xuất đồng bộ từ tonkho',
  PRIMARY KEY (maNL),
  UNIQUE KEY uq_nl_ten (tenNL),
  CONSTRAINT chk_nl_kho CHECK (loaiKhoBaoQuan IN ('Kho khô', 'Kho mát', 'Kho lạnh')),
  CONSTRAINT chk_nl_min CHECK (dinhMucToiThieu >= 0),
  CONSTRAINT chk_nl_ton CHECK (soLuongTon >= 0),
  CONSTRAINT chk_nl_tt CHECK (trangThai IN ('Hoạt động', 'Ngừng sử dụng'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO nguyenlieu (maNL, tenNL, donViTinh, loaiKhoBaoQuan, nhietDoTieuChuan, doAmTieuChuan, dinhMucToiThieu, trangThai, soLuongTon) VALUES
('NL001', 'Bột mì đa dụng thượng hạng số 8', 'Kg', 'Kho khô', 25.0, 60.0, 500.00, 'Hoạt động', 3700.00),
('NL002', 'Bột mì chuyên dụng làm bánh quy số 11', 'Kg', 'Kho khô', 25.0, 60.0, 400.00, 'Hoạt động', 0.00),
('NL003', 'Bơ lạt Anchor New Zealand (Thùng 25kg)', 'Kg', 'Kho lạnh', 4.0, 55.0, 200.00, 'Hoạt động', 1200.00),
('NL004', 'Đường tinh luyện Biên Hòa Pure', 'Kg', 'Kho khô', 26.0, 55.0, 600.00, 'Hoạt động', 2400.00),
('NL005', 'Sữa bột béo nguyên kem Fonterra', 'Kg', 'Kho khô', 24.0, 58.0, 150.00, 'Hoạt động', 0.00),
('NL006', 'Trứng gà tươi công nghiệp Ba Huân', 'Quả', 'Kho lạnh', 5.0, 60.0, 2000.00, 'Hoạt động', 5500.00),
('NL007', 'Socola hạt chip đen nguyên chất Hershey', 'Kg', 'Kho mát', 18.0, 55.0, 100.00, 'Hoạt động', 0.00),
('NL008', 'Bột nở làm bánh Alsa Pháp cao cấp', 'Kg', 'Kho khô', 25.0, 55.0, 50.00, 'Hoạt động', 0.00),
('NL009', 'Men khô ngọt Mauri Instant', 'Kg', 'Kho mát', 16.0, 55.0, 50.00, 'Hoạt động', 0.00),
('NL010', 'Hương vani tự nhiên dạng lỏng Rayner', 'Lít', 'Kho mát', 18.0, 60.0, 20.00, 'Hoạt động', 0.00),
('NL011', 'Bột dừa sấy khô béo Bến Tre', 'Kg', 'Kho khô', 25.0, 60.0, 100.00, 'Hoạt động', 0.00),
('NL012', 'Muối tinh sấy I-ốt Bạc Liêu', 'Kg', 'Kho khô', 26.0, 55.0, 80.00, 'Hoạt động', 0.00),
('NL013', 'Hạt mè trắng rang thơm thượng hạng', 'Kg', 'Kho khô', 24.0, 58.0, 60.00, 'Hoạt động', 0.00),
('NL014', 'Bột ca cao nguyên chất Đắk Lắk', 'Kg', 'Kho khô', 24.0, 58.0, 100.00, 'Hoạt động', 0.00),
('NL015', 'Hương bơ nhân tạo tổng hợp (Mẫu cũ)', 'Lít', 'Kho khô', 25.0, 60.0, 10.00, 'Ngừng sử dụng', 0.00);

-- BẢNG 08: nhomthanhpham
CREATE TABLE nhomthanhpham (
  maNhom VARCHAR(20) NOT NULL COMMENT 'PK: NTPxx',
  tenNhom VARCHAR(100) NOT NULL,
  moTa VARCHAR(255) DEFAULT NULL,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Hoạt động',
  PRIMARY KEY (maNhom),
  UNIQUE KEY uq_ntp_ten (tenNhom),
  CONSTRAINT chk_ntp_tt CHECK (trangThai IN ('Hoạt động', 'Ngừng hoạt động'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO nhomthanhpham (maNhom, tenNhom, moTa, trangThai) VALUES
('NTP01', 'Bánh quy bơ cao cấp', 'Dòng bánh quy nướng bơ truyền thống hộp thiếc sang trọng', 'Hoạt động'),
('NTP02', 'Bánh quy giòn dinh dưỡng', 'Dòng bánh quy mè, lúa mì dinh dưỡng ít ngọt', 'Hoạt động'),
('NTP03', 'Bánh quy socola kẹp kem', 'Dòng bánh quy đen kẹp kem vani và socola', 'Hoạt động'),
('NTP04', 'Bánh quy dừa & hương vị tự nhiên', 'Dòng bánh quy nướng đặc sản dừa nướng, gừng quế', 'Hoạt động');

-- BẢNG 09: thanhpham
CREATE TABLE thanhpham (
  maTP VARCHAR(20) NOT NULL COMMENT 'PK: TPxxx',
  tenTP VARCHAR(150) NOT NULL,
  maNhom VARCHAR(20) NOT NULL,
  donViTinh VARCHAR(20) NOT NULL,
  quyCachDongGoi VARCHAR(100) DEFAULT NULL,
  loaiKhoBaoQuan VARCHAR(50) NOT NULL DEFAULT 'Thường' COMMENT 'Điều kiện bảo quản thành phẩm: Thường | Kho mát',
  moTa VARCHAR(500) DEFAULT NULL,
  soLuongToiThieu INT NOT NULL DEFAULT 0,
  soLuongToiDa INT NOT NULL DEFAULT 10000,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Hoạt động',
  soLuongTon DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Tổng tồn dẫn xuất đồng bộ từ tonkho',
  PRIMARY KEY (maTP),
  UNIQUE KEY uq_tp_ten (tenTP),
  KEY fk_tp_nhom (maNhom),
  CONSTRAINT fk_tp_nhom FOREIGN KEY (maNhom) REFERENCES nhomthanhpham (maNhom),
  CONSTRAINT chk_tp_kho CHECK (loaiKhoBaoQuan IN ('Thường', 'Kho mát')),
  CONSTRAINT chk_tp_min CHECK (soLuongToiThieu >= 0),
  CONSTRAINT chk_tp_max CHECK (soLuongToiDa >= soLuongToiThieu),
  CONSTRAINT chk_tp_ton CHECK (soLuongTon >= 0),
  CONSTRAINT chk_tp_tt CHECK (trangThai IN ('Hoạt động', 'Ngừng hoạt động'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO thanhpham (maTP, tenTP, maNhom, donViTinh, quyCachDongGoi, loaiKhoBaoQuan, moTa, soLuongToiThieu, soLuongToiDa, trangThai, soLuongTon) VALUES
('TP001', 'Bánh quy bơ Danisa Hoàng Gia 200g', 'NTP01', 'Hộp', '24 hộp/thùng', 'Thường', 'Bảo quản nơi khô ráo thoáng mát (< 25°C), tránh móp hộp thiếc.', 200, 5000, 'Hoạt động', 2465.00),
('TP002', 'Bánh quy bơ Danisa Hộp thiếc 454g', 'NTP01', 'Hộp', '12 hộp/thùng', 'Thường', 'Hộp thiếc cao cấp quà biếu, xếp tối đa 5 thùng/pallet.', 150, 4000, 'Hoạt động', 1300.00),
('TP003', 'Bánh quy bơ Danisa Đại Hộp thiếc 681g', 'NTP01', 'Hộp', '6 hộp/thùng', 'Thường', 'Hộp thiếc cỡ đại 681g, lưu trữ kệ tầng thấp Dãy B1.', 100, 2500, 'Hoạt động', 0.00),
('TP004', 'Bánh quy Cosy Marie Kinh Đô 300g', 'NTP02', 'Gói', '20 gói/thùng', 'Thường', 'Tránh đè nén vật nặng lên thùng carton làm vỡ bánh.', 300, 6000, 'Hoạt động', 1200.00),
('TP005', 'Bánh quy Cosy Mè dinh dưỡng 250g', 'NTP02', 'Gói', '24 gói/thùng', 'Thường', 'Dòng bánh quy mè dinh dưỡng ít ngọt, độ ẩm kho < 65%.', 250, 5000, 'Hoạt động', 0.00),
('TP006', 'Bánh quy Socola Oreo Vani 133g', 'NTP03', 'Thanh', '24 thanh/thùng', 'Kho mát', 'Nhiệt độ kho bảo quản 18°C – 24°C tránh chảy kem vani.', 400, 8000, 'Hoạt động', 2000.00),
('TP007', 'Bánh quy kem Socola Oreo 256.5g', 'NTP03', 'Hộp', '12 hộp/thùng', 'Kho mát', 'Tránh ánh nắng trực tiếp và nguồn nhiệt cao.', 200, 4000, 'Hoạt động', 0.00),
('TP008', 'Bánh cracker AFC Lúa mì dinh dưỡng 200g', 'NTP02', 'Hộp', '16 hộp/thùng', 'Thường', 'Bảo quản khô thoáng, cách tường tối thiểu 20cm.', 250, 5000, 'Hoạt động', 1100.00),
('TP009', 'Bánh cracker AFC Tảo biển xanh 200g', 'NTP02', 'Hộp', '16 hộp/thùng', 'Thường', 'Kiểm tra độ kín màng co trước khi xếp lên kệ.', 200, 4500, 'Hoạt động', 0.00),
('TP010', 'Bánh quy dừa nướng giòn Bến Tre 180g', 'NTP04', 'Gói', '24 gói/thùng', 'Thường', 'Đặc sản dừa nướng giòn, ưu tiên xuất kho theo FEFO.', 150, 3500, 'Hoạt động', 700.00),
('TP011', 'Bánh quy gừng quế Noel ấm cúng 220g', 'NTP04', 'Hộp', '12 hộp/thùng', 'Thường', 'Sản phẩm mùa vụ Giáng Sinh.', 100, 2000, 'Hoạt động', 0.00),
('TP012', 'Bánh quy Choreo chip socola giòn 150g', 'NTP03', 'Hộp', '20 hộp/thùng', 'Kho mát', 'Bảo quản mát dưới 28°C tránh mềm hạt chip.', 200, 4000, 'Hoạt động', 0.00),
('TP013', 'Bánh quy bơ Hạt Điều Bình Phước 250g', 'NTP01', 'Hộp', '12 hộp/thùng', 'Thường', 'Sản phẩm mới chuẩn bị đưa vào sản xuất, hiện chưa có tồn kho.', 50, 1000, 'Hoạt động', 0.00);

-- BẢNG 10: kehoachsanxuat
CREATE TABLE kehoachsanxuat (
  maKeHoach VARCHAR(20) NOT NULL COMMENT 'PK: KHSX...',
  maPhanXuong VARCHAR(20) NOT NULL,
  ngayBatDau DATE NOT NULL,
  ngayKetThuc DATE NOT NULL,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Lập kế hoạch',
  PRIMARY KEY (maKeHoach),
  CONSTRAINT chk_khsx_ngay CHECK (ngayKetThuc >= ngayBatDau),
  CONSTRAINT chk_khsx_tt CHECK (trangThai IN ('Lập kế hoạch', 'Đang sản xuất', 'Hoàn thành', 'Hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO kehoachsanxuat (maKeHoach, maPhanXuong, ngayBatDau, ngayKetThuc, trangThai) VALUES
('KHSX2026100101', 'PX-NUONG-01', '2026-10-01', '2026-10-31', 'Đang sản xuất'),
('KHSX2026101002', 'PX-DONGGOI-02', '2026-10-10', '2026-11-10', 'Đang sản xuất'),
('KHSX2026101503', 'PX-KEPKEM-03', '2026-10-15', '2026-11-15', 'Đang sản xuất'),
('KHSX2026102004', 'PX-DACSAN-04', '2026-10-20', '2026-11-20', 'Đang sản xuất'),
('KHSX2026110105', 'PX-NUONG-01', '2026-11-01', '2026-11-30', 'Lập kế hoạch');

-- BẢNG 11: kho
CREATE TABLE kho (
  maKho VARCHAR(20) NOT NULL COMMENT 'PK: KHO_xxx',
  tenKho VARCHAR(100) NOT NULL,
  loaiKho VARCHAR(50) NOT NULL COMMENT 'Kho NVL | Kho Thành phẩm | Kho Hàng lỗi',
  dieuKienBaoQuan VARCHAR(50) NOT NULL DEFAULT 'Thường' COMMENT 'Kho khô | Kho mát | Kho lạnh | Thường (đối chiếu với nguyenlieu.loaiKhoBaoQuan)',
  diaChi VARCHAR(200) DEFAULT NULL,
  sucChuaToiDa INT NOT NULL DEFAULT 1000,
  sucChuaHienTai INT NOT NULL DEFAULT 0,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Hoạt động',
  PRIMARY KEY (maKho),
  CONSTRAINT chk_kho_loai CHECK (loaiKho IN ('Kho NVL', 'Kho Thành phẩm', 'Kho Hàng lỗi')),
  CONSTRAINT chk_kho_dk CHECK (dieuKienBaoQuan IN ('Kho khô', 'Kho mát', 'Kho lạnh', 'Thường')),
  CONSTRAINT chk_kho_sc CHECK (sucChuaToiDa > 0 AND sucChuaHienTai >= 0),
  CONSTRAINT chk_kho_tt CHECK (trangThai IN ('Hoạt động', 'Ngừng hoạt động'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO kho (maKho, tenKho, loaiKho, dieuKienBaoQuan, diaChi, sucChuaToiDa, sucChuaHienTai, trangThai) VALUES
('KHO_NVL_01', 'Kho Nguyên Liệu Khô 1 (Bột & Đường)', 'Kho NVL', 'Kho khô', 'Khu A1 - Nhà máy Bánh Quy', 15000, 6100, 'Hoạt động'),
('KHO_NVL_02', 'Kho Nguyên Liệu Lạnh (2°C–6°C)', 'Kho NVL', 'Kho lạnh', 'Khu A2 - Nhà máy Bánh Quy', 10000, 6700, 'Hoạt động'),
('KHO_NVL_03', 'Kho Nguyên Liệu Mát (16°C–20°C)', 'Kho NVL', 'Kho mát', 'Khu A3 - Nhà máy Bánh Quy', 8000, 0, 'Hoạt động'),
('KHO_TP_01', 'Kho Thành Phẩm Bánh Quy 1', 'Kho Thành phẩm', 'Thường', 'Khu B1 - Nhà máy Bánh Quy', 20000, 8150, 'Hoạt động'),
('KHO_TP_02', 'Kho Thành Phẩm Bánh Quy 2', 'Kho Thành phẩm', 'Thường', 'Khu B2 - Nhà máy Bánh Quy', 15000, 700, 'Hoạt động'),
('KHO_LOI_01', 'Kho Hàng Lỗi & Cách Ly', 'Kho Hàng lỗi', 'Thường', 'Khu C - Nhà máy Bánh Quy', 3000, 15, 'Hoạt động'),
('KHO_TP_03', 'Kho Thành Phẩm Dự Phòng 3', 'Kho Thành phẩm', 'Thường', 'Khu B3 - Nhà máy Bánh Quy', 8000, 0, 'Ngừng hoạt động');

-- BẢNG 12: vitrikho
CREATE TABLE vitrikho (
  maViTri VARCHAR(20) NOT NULL COMMENT 'PK: Dx-Kxx-Txx',
  maKho VARCHAR(20) NOT NULL,
  day VARCHAR(10) NOT NULL,
  ke VARCHAR(10) NOT NULL,
  tang VARCHAR(10) NOT NULL,
  sucChuaKhaDung INT NOT NULL DEFAULT 1000,
  trangThaiSuDung VARCHAR(50) NOT NULL DEFAULT 'Trống' COMMENT 'Trống | Đang chứa | Đầy',
  trangThaiChuaHang VARCHAR(50) NOT NULL DEFAULT 'Khả dụng' COMMENT 'Khả dụng | Khóa | Bảo trì',
  PRIMARY KEY (maViTri),
  KEY fk_vtk_kho (maKho),
  CONSTRAINT fk_vtk_kho FOREIGN KEY (maKho) REFERENCES kho (maKho),
  CONSTRAINT chk_vtk_sc CHECK (sucChuaKhaDung >= 0),
  CONSTRAINT chk_vtk_sd CHECK (trangThaiSuDung IN ('Trống', 'Đang chứa', 'Đầy')),
  CONSTRAINT chk_vtk_ch CHECK (trangThaiChuaHang IN ('Khả dụng', 'Khóa', 'Bảo trì'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO vitrikho (maViTri, maKho, day, ke, tang, sucChuaKhaDung, trangThaiSuDung, trangThaiChuaHang) VALUES
('A1-K01-T01', 'KHO_NVL_01', 'A1', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K01-T02', 'KHO_NVL_01', 'A1', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K01-T03', 'KHO_NVL_01', 'A1', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('A1-K02-T01', 'KHO_NVL_01', 'A1', 'K02', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K02-T02', 'KHO_NVL_01', 'A1', 'K02', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K02-T03', 'KHO_NVL_01', 'A1', 'K02', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K03-T01', 'KHO_NVL_01', 'A1', 'K03', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K03-T02', 'KHO_NVL_01', 'A1', 'K03', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K03-T03', 'KHO_NVL_01', 'A1', 'K03', 'T03', 1000, 'Trống', 'Khả dụng'),
('A1-K04-T01', 'KHO_NVL_01', 'A1', 'K04', 'T01', 1000, 'Trống', 'Bảo trì'),
('A2-K01-T01', 'KHO_NVL_01', 'A2', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('A2-K01-T02', 'KHO_NVL_01', 'A2', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('A2-K02-T01', 'KHO_NVL_01', 'A2', 'K02', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('A2-K02-T02', 'KHO_NVL_01', 'A2', 'K02', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('A2-K02-T03', 'KHO_NVL_01', 'A2', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('L1-K01-T01', 'KHO_NVL_02', 'L1', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('L1-K01-T02', 'KHO_NVL_02', 'L1', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('L1-K02-T01', 'KHO_NVL_02', 'L1', 'K02', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('L1-K02-T02', 'KHO_NVL_02', 'L1', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('L1-K03-T01', 'KHO_NVL_02', 'L1', 'K03', 'T01', 3500, 'Đang chứa', 'Khả dụng'),
('L1-K04-T01', 'KHO_NVL_02', 'L1', 'K04', 'T01', 3500, 'Đang chứa', 'Khả dụng'),
('M1-K01-T01', 'KHO_NVL_03', 'M1', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('M1-K01-T02', 'KHO_NVL_03', 'M1', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('B1-K01-T01', 'KHO_TP_01', 'B1', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K01-T02', 'KHO_TP_01', 'B1', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K01-T03', 'KHO_TP_01', 'B1', 'K01', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K02-T01', 'KHO_TP_01', 'B1', 'K02', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K02-T02', 'KHO_TP_01', 'B1', 'K02', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K02-T03', 'KHO_TP_01', 'B1', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('B1-K03-T01', 'KHO_TP_01', 'B1', 'K03', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K03-T02', 'KHO_TP_01', 'B1', 'K03', 'T02', 1000, 'Trống', 'Khả dụng'),
('B1-K04-T01', 'KHO_TP_01', 'B1', 'K04', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K04-T02', 'KHO_TP_01', 'B1', 'K04', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K01-T01', 'KHO_TP_01', 'B2', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K01-T02', 'KHO_TP_01', 'B2', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K02-T01', 'KHO_TP_01', 'B2', 'K02', 'T01', 1000, 'Đầy', 'Khả dụng'),
('B2-K02-T02', 'KHO_TP_01', 'B2', 'K02', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K02-T03', 'KHO_TP_01', 'B2', 'K02', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K03-T01', 'KHO_TP_01', 'B2', 'K03', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K03-T02', 'KHO_TP_01', 'B2', 'K03', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K03-T03', 'KHO_TP_01', 'B2', 'K03', 'T03', 1000, 'Trống', 'Khả dụng'),
('C1-K01-T01', 'KHO_TP_02', 'C1', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K01-T02', 'KHO_TP_02', 'C1', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('C1-K01-T03', 'KHO_TP_02', 'C1', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('X1-K01-T01', 'KHO_LOI_01', 'X1', 'K01', 'T01', 500, 'Đang chứa', 'Khả dụng'),
('X1-K01-T02', 'KHO_LOI_01', 'X1', 'K01', 'T02', 500, 'Trống', 'Khả dụng');


-- =====================================================================
-- PHẦN 3: LÔ HÀNG & TỒN KHO CHI TIẾT THEO VỊ TRÍ (3 BẢNG: 13 -> 15)
-- =====================================================================

-- BẢNG 13: longuyenlieu
CREATE TABLE longuyenlieu (
  maLoNL VARCHAR(30) NOT NULL COMMENT 'PK: LONL_YYYYMMDD_xxx',
  maNL VARCHAR(20) NOT NULL,
  maNCC VARCHAR(20) DEFAULT NULL,
  ngaySanXuat DATE NOT NULL,
  hanSuDung DATE NOT NULL,
  soLuongLo DECIMAL(12,2) NOT NULL COMMENT 'Số lượng ban đầu của lô khi Import Excel (UC 1.1) để QC kiểm định',
  soLuongTon DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  trangThaiKiemDinh VARCHAR(50) NOT NULL DEFAULT 'Chờ kiểm định',
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Chờ điều phối',
  PRIMARY KEY (maLoNL),
  KEY fk_lonl_nl (maNL),
  KEY fk_lonl_ncc (maNCC),
  CONSTRAINT fk_lonl_nl FOREIGN KEY (maNL) REFERENCES nguyenlieu (maNL),
  CONSTRAINT fk_lonl_ncc FOREIGN KEY (maNCC) REFERENCES nhacungcap (maNCC),
  CONSTRAINT chk_lonl_hsd CHECK (hanSuDung > ngaySanXuat),
  CONSTRAINT chk_lonl_sl CHECK (soLuongLo > 0 AND soLuongTon >= 0),
  CONSTRAINT chk_lonl_kd CHECK (trangThaiKiemDinh IN ('Chờ kiểm định', 'Đạt', 'Không đạt')),
  CONSTRAINT chk_lonl_tt CHECK (trangThai IN ('Chờ điều phối', 'Chờ nhập kho', 'Đã lưu kho', 'Đang xuất kho', 'Đã xuất hết', 'Khóa'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO longuyenlieu (maLoNL, maNL, maNCC, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LONL_20261001_001', 'NL001', 'NCC01', '2026-09-01', '2026-12-08', 1000.00, 1000.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261001_002', 'NL001', 'NCC01', '2026-09-15', '2026-12-20', 1500.00, 1500.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261001_003', 'NL001', 'NCC01', '2026-10-01', '2027-03-15', 2000.00, 1200.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261005_001', 'NL003', 'NCC02', '2026-09-10', '2026-12-10', 800.00, 800.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261005_002', 'NL003', 'NCC02', '2026-10-01', '2027-01-15', 1200.00, 400.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261008_001', 'NL004', 'NCC03', '2026-09-05', '2026-12-15', 2500.00, 1200.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261008_002', 'NL004', 'NCC03', '2026-10-05', '2027-04-10', 3000.00, 1200.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261010_001', 'NL006', 'NCC04', '2026-10-08', '2026-12-05', 5000.00, 2500.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261010_002', 'NL006', 'NCC04', '2026-10-18', '2026-12-25', 6000.00, 3000.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261021_001', 'NL001', 'NCC01', '2026-10-18', '2027-04-18', 1800.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261021_002', 'NL003', 'NCC02', '2026-10-19', '2027-02-19', 700.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261022_001', 'NL001', 'NCC01', '2026-10-15', '2027-04-15', 2000.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LONL_20261022_002', 'NL002', 'NCC01', '2026-10-16', '2027-04-16', 1500.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LONL_20261023_001', 'NL003', 'NCC02', '2026-10-18', '2027-02-18', 900.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LONL_20261023_002', 'NL004', 'NCC03', '2026-10-20', '2027-04-20', 2200.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LONL_20261026_001', 'NL001', 'NCC01', '2026-10-24', '2027-04-24', 2500.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LONL_20261026_002', 'NL002', 'NCC01', '2026-10-25', '2027-04-25', 1800.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LONL_20261026_003', 'NL006', 'NCC04', '2026-10-26', '2026-12-26', 4000.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LONL_20261026_004', 'NL011', 'NCC09', '2026-10-22', '2027-04-22', 600.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LONL_20261025_099', 'NL001', 'NCC01', '2026-10-10', '2027-04-10', 500.00, 0.00, 'Không đạt', 'Khóa');

-- BẢNG 14: lothanhpham
CREATE TABLE lothanhpham (
  maLoTP VARCHAR(30) NOT NULL COMMENT 'PK: LOTP_YYYYMMDD_xxx',
  maTP VARCHAR(20) NOT NULL,
  maKeHoach VARCHAR(20) DEFAULT NULL,
  ngaySanXuat DATE NOT NULL,
  hanSuDung DATE NOT NULL,
  soLuongLo DECIMAL(12,2) NOT NULL COMMENT 'Số lượng mẻ bánh phân xưởng bàn giao để QC kiểm định',
  soLuongTon DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  trangThaiKiemDinh VARCHAR(50) NOT NULL DEFAULT 'Chờ kiểm định',
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Chờ điều phối',
  PRIMARY KEY (maLoTP),
  KEY fk_lotp_tp (maTP),
  KEY fk_lotp_khsx (maKeHoach),
  CONSTRAINT fk_lotp_tp FOREIGN KEY (maTP) REFERENCES thanhpham (maTP),
  CONSTRAINT fk_lotp_khsx FOREIGN KEY (maKeHoach) REFERENCES kehoachsanxuat (maKeHoach),
  CONSTRAINT chk_lotp_hsd CHECK (hanSuDung > ngaySanXuat),
  CONSTRAINT chk_lotp_sl CHECK (soLuongLo > 0 AND soLuongTon >= 0),
  CONSTRAINT chk_lotp_kd CHECK (trangThaiKiemDinh IN ('Chờ kiểm định', 'Đạt', 'Không đạt')),
  CONSTRAINT chk_lotp_tt CHECK (trangThai IN ('Chờ điều phối', 'Chờ nhập kho', 'Đã lưu kho', 'Đang xuất kho', 'Đã xuất hết', 'Khóa'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LOTP_20261002_001', 'TP001', 'KHSX2026100101', '2026-10-02', '2026-12-09', 600.00, 600.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261005_001', 'TP001', 'KHSX2026100101', '2026-10-05', '2026-12-22', 865.00, 865.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261015_001', 'TP001', 'KHSX2026100101', '2026-10-15', '2027-04-15', 1000.00, 1000.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261003_001', 'TP002', 'KHSX2026100101', '2026-10-03', '2026-12-11', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261012_001', 'TP002', 'KHSX2026100101', '2026-10-12', '2027-03-20', 800.00, 800.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261004_001', 'TP004', 'KHSX2026101002', '2026-10-04', '2026-12-07', 1200.00, 1200.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261006_001', 'TP006', 'KHSX2026101503', '2026-10-06', '2026-12-18', 2000.00, 2000.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261008_001', 'TP008', 'KHSX2026101002', '2026-10-08', '2026-12-28', 1100.00, 1100.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261009_001', 'TP010', 'KHSX2026102004', '2026-10-09', '2027-02-09', 700.00, 700.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261025_001', 'TP001', 'KHSX2026100101', '2026-10-25', '2027-04-25', 900.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261025_002', 'TP003', 'KHSX2026100101', '2026-10-25', '2027-04-25', 250.00, 0.00, 'Không đạt', 'Chờ điều phối'),
('LOTP_20261026_001', 'TP001', 'KHSX2026100101', '2026-10-25', '2027-04-25', 1200.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261026_002', 'TP004', 'KHSX2026101002', '2026-10-26', '2027-04-26', 1500.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261026_003', 'TP006', 'KHSX2026101503', '2026-10-25', '2027-03-25', 2000.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261027_001', 'TP001', 'KHSX2026100101', '2026-10-27', '2027-04-27', 1000.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LOTP_20261027_002', 'TP006', 'KHSX2026101503', '2026-10-27', '2027-03-27', 1500.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối');

-- BẢNG 15: tonkho (Bỏ version, giữ soLuongTamGiu, tách 2 UNIQUE chuẩn MySQL)
CREATE TABLE tonkho (
  maTonKho VARCHAR(30) NOT NULL COMMENT 'PK: TK_YYYYMMDD_xxx',
  maLoNL VARCHAR(30) DEFAULT NULL COMMENT 'FK -> longuyenlieu(maLoNL) XOR maLoTP',
  maLoTP VARCHAR(30) DEFAULT NULL COMMENT 'FK -> lothanhpham(maLoTP) XOR maLoNL',
  maViTri VARCHAR(20) NOT NULL COMMENT 'FK -> vitrikho(maViTri)',
  slTon DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Tồn vật lý tại ô kệ',
  soLuongTamGiu DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Cộng khi tạo LenhDieuPhoiXuat (Chờ xuất kho) hoặc khóa hàng hỏng/chờ hủy; trừ khi lập PhieuXuatKho/hủy lệnh',
  ngayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Khả dụng' COMMENT 'Khả dụng | Đang giữ | Chờ hủy',
  PRIMARY KEY (maTonKho),
  UNIQUE KEY uq_tk_lonl_vt (maLoNL, maViTri),
  UNIQUE KEY uq_tk_lotp_vt (maLoTP, maViTri),
  KEY fk_tk_vitri (maViTri),
  CONSTRAINT fk_tk_lonl FOREIGN KEY (maLoNL) REFERENCES longuyenlieu (maLoNL),
  CONSTRAINT fk_tk_lotp FOREIGN KEY (maLoTP) REFERENCES lothanhpham (maLoTP),
  CONSTRAINT fk_tk_vitri FOREIGN KEY (maViTri) REFERENCES vitrikho (maViTri),
  CONSTRAINT chk_tk_xor CHECK ((maLoNL IS NOT NULL AND maLoTP IS NULL) OR (maLoNL IS NULL AND maLoTP IS NOT NULL)),
  CONSTRAINT chk_tk_sl CHECK (slTon >= 0 AND soLuongTamGiu >= 0),
  CONSTRAINT chk_tk_tt CHECK (trangThai IN ('Khả dụng', 'Đang giữ', 'Chờ hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Tồn kho theo lô tại từng kệ. Số lượng khả dụng = slTon - soLuongTamGiu';

INSERT INTO tonkho (maTonKho, maLoNL, maLoTP, maViTri, slTon, soLuongTamGiu, ngayCapNhat, trangThai) VALUES
('TK_20261020_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 0.00, '2026-10-20 08:30:00', 'Khả dụng'),
('TK_20261020_002', 'LONL_20261001_001', NULL, 'A1-K01-T02', 500.00, 0.00, '2026-10-20 08:30:00', 'Khả dụng'),
('TK_20261021_003', 'LONL_20261001_002', NULL, 'A1-K02-T01', 600.00, 20.00, '2026-10-21 09:00:00', 'Đang giữ'),
('TK_20261021_004', 'LONL_20261001_002', NULL, 'A1-K02-T02', 500.00, 0.00, '2026-10-21 09:00:00', 'Khả dụng'),
('TK_20261021_005', 'LONL_20261001_002', NULL, 'A1-K02-T03', 400.00, 0.00, '2026-10-21 09:00:00', 'Khả dụng'),
('TK_20261022_006', 'LONL_20261001_003', NULL, 'A1-K03-T01', 600.00, 0.00, '2026-10-22 10:15:00', 'Khả dụng'),
('TK_20261022_007', 'LONL_20261001_003', NULL, 'A1-K03-T02', 600.00, 0.00, '2026-10-22 10:15:00', 'Khả dụng'),
('TK_20261022_008', 'LONL_20261008_001', NULL, 'A2-K01-T01', 600.00, 300.00, '2026-10-27 08:30:00', 'Đang giữ'),
('TK_20261022_009', 'LONL_20261008_001', NULL, 'A2-K01-T02', 600.00, 0.00, '2026-10-22 11:00:00', 'Khả dụng'),
('TK_20261023_010', 'LONL_20261008_002', NULL, 'A2-K02-T01', 600.00, 0.00, '2026-10-23 14:00:00', 'Khả dụng'),
('TK_20261023_011', 'LONL_20261008_002', NULL, 'A2-K02-T02', 600.00, 0.00, '2026-10-23 14:00:00', 'Khả dụng'),
('TK_20261020_012', 'LONL_20261005_001', NULL, 'L1-K01-T01', 400.00, 0.00, '2026-10-20 15:30:00', 'Khả dụng'),
('TK_20261020_013', 'LONL_20261005_001', NULL, 'L1-K01-T02', 400.00, 0.00, '2026-10-20 15:30:00', 'Khả dụng'),
('TK_20261022_014', 'LONL_20261005_002', NULL, 'L1-K02-T01', 400.00, 0.00, '2026-10-22 16:00:00', 'Khả dụng'),
('TK_20261024_015', 'LONL_20261010_001', NULL, 'L1-K03-T01', 2500.00, 40.00, '2026-10-24 08:00:00', 'Chờ hủy'),
('TK_20261025_016', 'LONL_20261010_002', NULL, 'L1-K04-T01', 3000.00, 0.00, '2026-10-25 09:00:00', 'Khả dụng'),
('TK_20261020_017', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00, 0.00, '2026-10-20 10:00:00', 'Khả dụng'),
('TK_20261021_018', NULL, 'LOTP_20261005_001', 'B1-K01-T02', 500.00, 5.00, '2026-10-21 11:30:00', 'Đang giữ'),
('TK_20261021_019', NULL, 'LOTP_20261005_001', 'B1-K01-T03', 350.00, 0.00, '2026-10-21 11:30:00', 'Khả dụng'),
('TK_20261023_020', NULL, 'LOTP_20261015_001', 'B1-K02-T01', 500.00, 0.00, '2026-10-23 13:00:00', 'Khả dụng'),
('TK_20261023_021', NULL, 'LOTP_20261015_001', 'B1-K02-T02', 500.00, 0.00, '2026-10-23 13:00:00', 'Khả dụng'),
('TK_20261020_022', NULL, 'LOTP_20261003_001', 'B1-K03-T01', 500.00, 500.00, '2026-10-27 09:15:00', 'Đang giữ'),
('TK_20261022_023', NULL, 'LOTP_20261012_001', 'B1-K04-T01', 400.00, 200.00, '2026-10-27 09:15:00', 'Đang giữ'),
('TK_20261022_024', NULL, 'LOTP_20261012_001', 'B1-K04-T02', 400.00, 0.00, '2026-10-22 15:00:00', 'Khả dụng'),
('TK_20261021_025', NULL, 'LOTP_20261004_001', 'B2-K01-T01', 600.00, 0.00, '2026-10-21 16:00:00', 'Khả dụng'),
('TK_20261021_026', NULL, 'LOTP_20261004_001', 'B2-K01-T02', 600.00, 0.00, '2026-10-21 16:00:00', 'Khả dụng'),
('TK_20261022_027', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 800.00, 0.00, '2026-10-22 09:30:00', 'Khả dụng'),
('TK_20261022_028', NULL, 'LOTP_20261006_001', 'B2-K02-T02', 700.00, 0.00, '2026-10-22 09:30:00', 'Khả dụng'),
('TK_20261022_029', NULL, 'LOTP_20261006_001', 'B2-K02-T03', 500.00, 0.00, '2026-10-22 09:30:00', 'Khả dụng'),
('TK_20261023_030', NULL, 'LOTP_20261008_001', 'B2-K03-T01', 600.00, 0.00, '2026-10-23 10:45:00', 'Khả dụng'),
('TK_20261023_031', NULL, 'LOTP_20261008_001', 'B2-K03-T02', 500.00, 0.00, '2026-10-23 10:45:00', 'Khả dụng'),
('TK_20261023_032', NULL, 'LOTP_20261009_001', 'C1-K01-T01', 700.00, 0.00, '2026-10-23 14:20:00', 'Khả dụng'),
('TK_20261026_033', NULL, 'LOTP_20261005_001', 'X1-K01-T01', 15.00, 15.00, '2026-10-26 15:40:00', 'Chờ hủy');


-- =====================================================================
-- PHẦN 4: KIỂM ĐỊNH CHẤT LƯỢNG QC (3 BẢNG: 16 -> 18)
-- =====================================================================

-- BẢNG 16: tieuchikiemdinh
CREATE TABLE tieuchikiemdinh (
  maTieuChi VARCHAR(20) NOT NULL COMMENT 'PK: TCxxxxxx',
  tenTieuChi VARCHAR(100) NOT NULL,
  quyChuan VARCHAR(500) NOT NULL,
  maNL VARCHAR(20) DEFAULT NULL,
  maTP VARCHAR(20) DEFAULT NULL,
  batBuoc TINYINT(1) NOT NULL DEFAULT 1,
  trangThai TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (maTieuChi),
  KEY fk_tckd_nl (maNL),
  KEY fk_tckd_tp (maTP),
  CONSTRAINT fk_tckd_nl FOREIGN KEY (maNL) REFERENCES nguyenlieu (maNL),
  CONSTRAINT fk_tckd_tp FOREIGN KEY (maTP) REFERENCES thanhpham (maTP),
  CONSTRAINT chk_tckd_xor CHECK ((maNL IS NOT NULL AND maTP IS NULL) OR (maNL IS NULL AND maTP IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tieuchikiemdinh (maTieuChi, tenTieuChi, quyChuan, maNL, maTP, batBuoc, trangThai) VALUES
('TC000001', 'Độ ẩm bột mì tiêu chuẩn', 'Độ ẩm <= 14.0%, bột tơi mịn không vón cục', 'NL001', NULL, 1, 1),
('TC000002', 'Chỉ số Gluten ướt', 'Hàm lượng Gluten ướt từ 9.5% đến 11.5%', 'NL001', NULL, 1, 1),
('TC000003', 'Cảm quan màu sắc & tạp chất bột mì', 'Trắng ngà tự nhiên, không sâu mọt, không mùi lạ', 'NL001', NULL, 1, 1),
('TC000004', 'Hàm lượng chất béo bơ lạt', 'Chất béo sữa >= 82.0%, cấu trúc đồng nhất', 'NL003', NULL, 1, 1),
('TC000005', 'Nhiệt độ giao nhận xe lạnh', 'Nhiệt độ tâm sản phẩm từ 2°C đến 6°C', 'NL003', NULL, 1, 1),
('TC000006', 'Độ tinh khiết đường Saccharose', 'Độ Pol >= 99.7%, tinh thể trắng sáng khô ráo', 'NL004', NULL, 1, 1),
('TC000007', 'Độ tươi trứng gà (chỉ số Haugh)', 'Haugh unit >= 72 (Hạng AA), vỏ sạch không nứt vỡ', 'NL006', NULL, 1, 1),
('TC000008', 'Cảm quan độ giòn và mùi vị bánh', 'Bánh nướng vàng đều, giòn xốp, thơm bơ tự nhiên', NULL, 'TP001', 1, 1),
('TC000009', 'Độ ẩm bánh quy thành phẩm', 'Độ ẩm bánh <= 3.5% sau khi làm nguội', NULL, 'TP001', 1, 1),
('TC000010', 'Quy cách đóng gói & độ kín hộp thiếc', 'Hộp thiếc không móp méo, màng co niêm phong kín khí', NULL, 'TP001', 1, 1),
('TC000011', 'Cảm quan vỏ bánh socola & nhân kem', 'Vỏ socola giòn đắng đặc trưng, nhân kem vani mịn', NULL, 'TP006', 1, 1),
('TC000012', 'Ngoại quan thùng carton vận chuyển', 'Thùng carton nguyên vẹn, in rõ NSX/HSD', NULL, 'TP001', 0, 1);

-- BẢNG 17: bienbankiemdinh
CREATE TABLE bienbankiemdinh (
  maBienBan VARCHAR(30) NOT NULL COMMENT 'PK: KDxxxxxx',
  loaiKiemDinh VARCHAR(30) NOT NULL COMMENT 'Nguyên liệu | Thành phẩm',
  maLoNL VARCHAR(30) DEFAULT NULL,
  maLoTP VARCHAR(30) DEFAULT NULL,
  ngayKiemDinh DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiKiemDinh VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Bộ phận QC',
  ketQuaTongThe VARCHAR(30) DEFAULT NULL COMMENT 'Đạt | Không đạt (NULL khi Nháp)',
  lyDoKhongDat VARCHAR(500) DEFAULT NULL,
  ghiChu VARCHAR(500) DEFAULT NULL,
  trangThaiBienBan VARCHAR(50) NOT NULL DEFAULT 'Nháp' COMMENT 'Nháp | Đã xác nhận',
  PRIMARY KEY (maBienBan),
  KEY fk_bbkd_lonl (maLoNL),
  KEY fk_bbkd_lotp (maLoTP),
  KEY fk_bbkd_nv (nguoiKiemDinh),
  CONSTRAINT fk_bbkd_lonl FOREIGN KEY (maLoNL) REFERENCES longuyenlieu (maLoNL),
  CONSTRAINT fk_bbkd_lotp FOREIGN KEY (maLoTP) REFERENCES lothanhpham (maLoTP),
  CONSTRAINT fk_bbkd_nv FOREIGN KEY (nguoiKiemDinh) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_bbkd_loai CHECK (loaiKiemDinh IN ('Nguyên liệu', 'Thành phẩm')),
  CONSTRAINT chk_bbkd_xor CHECK ((maLoNL IS NOT NULL AND maLoTP IS NULL) OR (maLoNL IS NULL AND maLoTP IS NOT NULL)),
  CONSTRAINT chk_bbkd_kq CHECK (ketQuaTongThe IS NULL OR ketQuaTongThe IN ('Đạt', 'Không đạt')),
  CONSTRAINT chk_bbkd_tt CHECK (trangThaiBienBan IN ('Nháp', 'Đã xác nhận'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO bienbankiemdinh (maBienBan, loaiKiemDinh, maLoNL, maLoTP, ngayKiemDinh, nguoiKiemDinh, ketQuaTongThe, lyDoKhongDat, ghiChu, trangThaiBienBan) VALUES
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('KD000001', 'Nguyên liệu', 'LONL_20261001_001', NULL, '2026-09-02 08:30:00', 'NV001', 'Đạt', NULL, 'Bột mì số 8 đạt chất lượng cao', 'Đã xác nhận'),
('KD000002', 'Nguyên liệu', 'LONL_20261005_001', NULL, '2026-09-12 09:15:00', 'NV001', 'Đạt', NULL, 'Bơ lạt Anchor giữ lạnh 4°C đạt chuẩn', 'Đã xác nhận'),
('KD000003', 'Nguyên liệu', 'LONL_20261008_001', NULL, '2026-09-06 14:00:00', 'NV013', 'Đạt', NULL, 'Đường Biên Hòa khô tơi nguyên bao', 'Đã xác nhận'),
('KD000004', 'Nguyên liệu', 'LONL_20261010_001', NULL, '2026-10-09 10:20:00', 'NV001', 'Đạt', NULL, 'Trứng gà Ba Huân đạt hạng AA', 'Đã xác nhận'),
('KD000005', 'Nguyên liệu', 'LONL_20261025_099', NULL, '2026-10-25 14:30:00', 'NV001', 'Không đạt', 'Độ ẩm 16.4% vượt ngưỡng 14.0%, có vón cục ẩm mốc', 'Lập biên bản trả NCC01', 'Đã xác nhận'),
('KD000006', 'Thành phẩm', NULL, 'LOTP_20261002_001', '2026-10-02 09:00:00', 'NV001', 'Đạt', NULL, 'Bánh quy Danisa 200g vàng giòn đạt chuẩn', 'Đã xác nhận'),
('KD000007', 'Thành phẩm', NULL, 'LOTP_20261006_001', '2026-10-06 10:15:00', 'NV013', 'Đạt', NULL, 'Oreo Vani đạt chuẩn cảm quan & bao bì', 'Đã xác nhận'),
<<<<<<< HEAD
('KD000008', 'Thành phẩm', NULL, 'LOTP_20261025_002', '2026-10-25 16:00:00', 'NV001', 'Không đạt', 'Bánh nướng quá lửa 15% mẻ, hộp thiếc hở mép', 'Điều phối về Kho Hàng Lỗi cách ly', 'Đã xác nhận'),
=======
('KD000008', 'Thành phẩm', NULL, 'LOTP_20261025_002', '2026-10-25 16:00:00', 'NV001', 'Không đạt', 'Bánh nướng quá lửa 15% mẻ, hộp thiếc hở mép', 'Điều phối về Kho Hàng Lỗi cách ly', 'Đã xác nhận');

-- BẢNG 18: chitietkiemdinh
CREATE TABLE chitietkiemdinh (
  maChiTiet VARCHAR(30) NOT NULL COMMENT 'PK: CTKDxxxxxx',
  maBienBan VARCHAR(30) NOT NULL,
  maTieuChi VARCHAR(20) NOT NULL,
  giaTriDoThucTe VARCHAR(100) DEFAULT NULL,
  danhGia TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1: Đạt, 0: Không đạt',
  ghiChu VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (maChiTiet),
  UNIQUE KEY uq_ctkd_bb_tc (maBienBan, maTieuChi),
  KEY fk_ctkd_tc (maTieuChi),
  CONSTRAINT fk_ctkd_bb FOREIGN KEY (maBienBan) REFERENCES bienbankiemdinh (maBienBan) ON DELETE CASCADE,
  CONSTRAINT fk_ctkd_tc FOREIGN KEY (maTieuChi) REFERENCES tieuchikiemdinh (maTieuChi),
  CONSTRAINT chk_ctkd_dg CHECK (danhGia IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chitietkiemdinh (maChiTiet, maBienBan, maTieuChi, giaTriDoThucTe, danhGia, ghiChu) VALUES
('CTKD000001', 'KD000001', 'TC000001', '13.1%', 1, 'Đạt độ ẩm'),
('CTKD000002', 'KD000001', 'TC000002', '10.5%', 1, 'Gluten tốt'),
('CTKD000003', 'KD000001', 'TC000003', 'Trắng ngà mịn', 1, 'Không tạp chất'),
('CTKD000004', 'KD000002', 'TC000004', '82.6%', 1, 'Đạt độ béo'),
('CTKD000005', 'KD000002', 'TC000005', '3.8°C', 1, 'Nhiệt độ xe lạnh đạt'),
('CTKD000006', 'KD000003', 'TC000006', '99.8%', 1, 'Đường tinh khiết'),
('CTKD000007', 'KD000004', 'TC000007', 'Haugh 76', 1, 'Trứng hạng AA'),
('CTKD000008', 'KD000005', 'TC000001', '16.4%', 0, 'Vượt ngưỡng <= 14.0%'),
('CTKD000009', 'KD000005', 'TC000003', 'Vón cục nhẹ', 0, 'Không đạt cảm quan'),
('CTKD000010', 'KD000006', 'TC000008', 'Vàng giòn thơm bơ', 1, 'Đạt chuẩn'),
('CTKD000011', 'KD000006', 'TC000009', '2.8%', 1, 'Đạt độ ẩm bánh'),
('CTKD000012', 'KD000006', 'TC000010', 'Kín khí 100%', 1, 'Hộp nguyên vẹn'),
('CTKD000013', 'KD000007', 'TC000011', 'Giòn thơm nhân mịn', 1, 'Đạt chuẩn'),
('CTKD000014', 'KD000008', 'TC000008', 'Sẫm màu cháy cạnh', 0, 'Quá nhiệt lò'),
('CTKD000015', 'KD000008', 'TC000010', 'Hở nắp 12 hộp', 0, 'Không đạt kín khí');


-- =====================================================================
-- PHẦN 5: TIẾP NHẬN EXCEL (UC 1.1), ĐIỀU PHỐI NHẬP & NHẬP KHO (4 BẢNG: 19 -> 22)
-- =====================================================================

-- BẢNG 19: phieuyeucaunhap
CREATE TABLE phieuyeucaunhap (
  maPhieuYeuCau VARCHAR(30) NOT NULL COMMENT 'PK: PYCN_YYYYMMDD_xxx (Nguồn tạo từ Import Excel UC 1.1)',
  ngayYeuCau DATE NOT NULL,
  ngayGiaoDuKien DATE DEFAULT NULL,
  nguoiYeuCau VARCHAR(100) NOT NULL,
  loaiYeuCau VARCHAR(50) NOT NULL DEFAULT 'Nhập mới từ NCC',
  maNCC VARCHAR(20) DEFAULT NULL,
  maKeHoach VARCHAR(20) DEFAULT NULL,
  maChungTuGoc VARCHAR(50) DEFAULT NULL COMMENT 'Số PO, mã xưởng hoặc mã file Excel Import (UC 1.1)',
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Chờ xác nhận',
  PRIMARY KEY (maPhieuYeuCau),
  KEY fk_pycn_ncc (maNCC),
  KEY fk_pycn_khsx (maKeHoach),
  CONSTRAINT fk_pycn_ncc FOREIGN KEY (maNCC) REFERENCES nhacungcap (maNCC),
  CONSTRAINT fk_pycn_khsx FOREIGN KEY (maKeHoach) REFERENCES kehoachsanxuat (maKeHoach),
  CONSTRAINT chk_pycn_loai CHECK (loaiYeuCau IN ('Nhập mới từ NCC', 'Nhập bổ sung', 'Nhập điều chỉnh', 'Nhập thành phẩm từ sản xuất')),
  CONSTRAINT chk_pycn_tt CHECK (trangThai IN ('Chờ xác nhận', 'Chờ kiểm định', 'Đã kiểm định - Đạt', 'Đã kiểm định - Không đạt', 'Đang điều phối', 'Đã điều phối', 'Hoàn tất', 'Đã hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Phiếu yêu cầu nhập tiếp nhận qua Import Excel UC 1.1 (NCC hoặc Phân xưởng)';

INSERT INTO phieuyeucaunhap (maPhieuYeuCau, ngayYeuCau, ngayGiaoDuKien, nguoiYeuCau, loaiYeuCau, maNCC, maKeHoach, maChungTuGoc, trangThai) VALUES
('PYCN_20261021_001', '2026-10-21', '2026-10-23', 'Trần Thanh Toàn', 'Nhập mới từ NCC', 'NCC01', NULL, 'EXCEL-NCC-20261021-01', 'Đã điều phối'),
('PYCN_20261022_001', '2026-10-22', '2026-10-25', 'Trần Bích Thuận', 'Nhập mới từ NCC', 'NCC02', NULL, 'EXCEL-NCC-20261022-01', 'Đã điều phối'),
('PYCN_20261027_001', '2026-10-27', '2026-10-28', 'Trần Thanh Toàn', 'Nhập bổ sung', 'NCC01', NULL, 'PO-NCC01-20261027-01', 'Chờ xác nhận'),
('PYCN_20261027_002', '2026-10-27', '2026-10-29', 'Trần Thanh Toàn', 'Nhập bổ sung', 'NCC04', NULL, 'PO-NCC04-20261027-02', 'Chờ xác nhận'),
('PYCN_20261025_001', '2026-10-25', '2026-10-26', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026100101', 'EXCEL-PX1-20261025', 'Đã kiểm định - Đạt'),
('PYCN_20261026_001', '2026-10-26', '2026-10-27', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101002', 'EXCEL-PX2-20261026', 'Đã điều phối'),
('PYCN_20261203_001', '2026-12-03', '2026-12-04', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026100101', 'EXCEL-PX1-20261203', 'Chờ xác nhận'),
('PYCN_20261203_002', '2026-12-03', '2026-12-04', 'Trần Thanh Toàn', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101002', 'EXCEL-PX2-20261203', 'Chờ xác nhận');

-- BẢNG 20: chitietyeucaunhap
CREATE TABLE chitietyeucaunhap (
  maChiTiet VARCHAR(30) NOT NULL COMMENT 'PK: CTYCNxxxxxx',
  maPhieuYeuCau VARCHAR(30) NOT NULL,
  maNL VARCHAR(20) DEFAULT NULL,
  maTP VARCHAR(20) DEFAULT NULL,
  soLuongYeuCau DECIMAL(12,2) NOT NULL,
  donViTinh VARCHAR(20) NOT NULL,
  quyCachDongGoi VARCHAR(100) DEFAULT NULL,
  maLo VARCHAR(30) DEFAULT NULL,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Chờ xử lý',
  PRIMARY KEY (maChiTiet),
  KEY fk_ctycn_phieu (maPhieuYeuCau),
  KEY fk_ctycn_nl (maNL),
  KEY fk_ctycn_tp (maTP),
  CONSTRAINT fk_ctycn_phieu FOREIGN KEY (maPhieuYeuCau) REFERENCES phieuyeucaunhap (maPhieuYeuCau) ON DELETE CASCADE,
  CONSTRAINT fk_ctycn_nl FOREIGN KEY (maNL) REFERENCES nguyenlieu (maNL),
  CONSTRAINT fk_ctycn_tp FOREIGN KEY (maTP) REFERENCES thanhpham (maTP),
  CONSTRAINT chk_ctycn_xor CHECK ((maNL IS NOT NULL AND maTP IS NULL) OR (maNL IS NULL AND maTP IS NOT NULL)),
  CONSTRAINT chk_ctycn_sl CHECK (soLuongYeuCau > 0),
  CONSTRAINT chk_ctycn_tt CHECK (trangThai IN ('Chờ xử lý', 'Đã điều phối', 'Hoàn tất'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chitietyeucaunhap (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh, quyCachDongGoi, maLo, trangThai) VALUES
('CTYCN000001', 'PYCN_20261021_001', 'NL001', NULL, 2000.00, 'Kg', 'Bao PP 25kg (80 bao)', 'LONL_20261022_001', 'Đã điều phối'),
('CTYCN000002', 'PYCN_20261021_001', 'NL002', NULL, 1500.00, 'Kg', 'Bao PP 25kg (60 bao)', 'LONL_20261022_002', 'Đã điều phối'),
('CTYCN000003', 'PYCN_20261022_001', 'NL003', NULL, 900.00, 'Kg', 'Thùng lạnh 25kg', 'LONL_20261023_001', 'Đã điều phối'),
('CTYCN000004', 'PYCN_20261027_001', 'NL001', NULL, 2500.00, 'Kg', 'Bổ sung nguyên liệu ca nướng', 'LONL_20261026_001', 'Chờ xử lý'),
('CTYCN000005', 'PYCN_20261027_001', 'NL002', NULL, 1800.00, 'Kg', 'Bổ sung nguyên liệu quý 4', 'LONL_20261026_002', 'Chờ xử lý'),
('CTYCN000006', 'PYCN_20261027_002', 'NL006', NULL, 4000.00, 'Quả', 'Khay 30 quả - Excel bổ sung', 'LONL_20261026_003', 'Chờ xử lý'),
('CTYCN000007', 'PYCN_20261027_002', 'NL011', NULL, 600.00, 'Kg', 'Bao hút chân không 20kg', 'LONL_20261026_004', 'Chờ xử lý'),
('CTYCN000008', 'PYCN_20261025_001', NULL, 'TP001', 900.00, 'Hộp', '24 hộp/thùng', 'LOTP_20261025_001', 'Chờ xử lý'),
('CTYCN000009', 'PYCN_20261025_001', NULL, 'TP003', 250.00, 'Hộp', '6 hộp/thùng (Lô lỗi QC)', 'LOTP_20261025_002', 'Chờ xử lý'),
('CTYCN000010', 'PYCN_20261026_001', NULL, 'TP001', 1200.00, 'Hộp', '24 hộp/thùng', 'LOTP_20261026_001', 'Đã điều phối'),
('CTYCN000011', 'PYCN_20261026_001', NULL, 'TP004', 1500.00, 'Gói', '20 gói/thùng', 'LOTP_20261026_002', 'Đã điều phối'),
('CTYCN000021', 'PYCN_20261203_001', NULL, 'TP001', 500.00, 'Hộp', '24 hộp/thùng', NULL, 'Chờ xử lý'),
('CTYCN000022', 'PYCN_20261203_002', NULL, 'TP004', 600.00, 'Gói', '20 gói/thùng', NULL, 'Chờ xử lý');

-- BẢNG 21: lenhdieuphoinhap
CREATE TABLE lenhdieuphoinhap (
  maLenhDieuPhoi VARCHAR(30) NOT NULL COMMENT 'PK: LDPN_YYYYMMDD_xxx',
  maPhieuYeuCau VARCHAR(30) NOT NULL,
  maLoNL VARCHAR(30) DEFAULT NULL,
  maLoTP VARCHAR(30) DEFAULT NULL,
  maKhoTiepNhan VARCHAR(20) NOT NULL,
  soLuongPhanBo DECIMAL(12,2) NOT NULL,
  ngayDieuPhoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiDieuPhoi VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Quản lý kho',
  lyDoGiaiTrinh VARCHAR(255) DEFAULT NULL COMMENT 'Ghi chú điều phối (tùy chọn khi nhập kho thường; bắt buộc giải trình khi tách kho hoặc chuyển Kho Hàng Lỗi)',
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Chờ nhập kho',
  PRIMARY KEY (maLenhDieuPhoi),
  KEY fk_ldpn_pycn (maPhieuYeuCau),
  KEY fk_ldpn_lonl (maLoNL),
  KEY fk_ldpn_lotp (maLoTP),
  KEY fk_ldpn_kho (maKhoTiepNhan),
  KEY fk_ldpn_nv (nguoiDieuPhoi),
  CONSTRAINT fk_ldpn_pycn FOREIGN KEY (maPhieuYeuCau) REFERENCES phieuyeucaunhap (maPhieuYeuCau),
  CONSTRAINT fk_ldpn_lonl FOREIGN KEY (maLoNL) REFERENCES longuyenlieu (maLoNL),
  CONSTRAINT fk_ldpn_lotp FOREIGN KEY (maLoTP) REFERENCES lothanhpham (maLoTP),
  CONSTRAINT fk_ldpn_kho FOREIGN KEY (maKhoTiepNhan) REFERENCES kho (maKho),
  CONSTRAINT fk_ldpn_nv FOREIGN KEY (nguoiDieuPhoi) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_ldpn_xor CHECK ((maLoNL IS NOT NULL AND maLoTP IS NULL) OR (maLoNL IS NULL AND maLoTP IS NOT NULL)),
  CONSTRAINT chk_ldpn_sl CHECK (soLuongPhanBo > 0),
  CONSTRAINT chk_ldpn_tt CHECK (trangThai IN ('Chờ nhập kho', 'Đã nhập kho', 'Đã hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO lenhdieuphoinhap (maLenhDieuPhoi, maPhieuYeuCau, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai) VALUES
('LDPN_20261026_001', 'PYCN_20261026_001', NULL, 'LOTP_20261026_001', 'KHO_TP_01', 1200.00, '2026-10-26 08:30:00', 'NV003', 'Tiếp nhận mẻ Danisa 200g từ PX1', 'Chờ nhập kho'),
('LDPN_20261026_002', 'PYCN_20261026_001', NULL, 'LOTP_20261026_002', 'KHO_TP_02', 1500.00, '2026-10-26 10:00:00', 'NV004', 'Nhập kho bánh quy Cosy Marie 300g', 'Chờ nhập kho'),
('LDPN_20261026_003', 'PYCN_20261026_001', NULL, 'LOTP_20261026_003', 'KHO_TP_04', 2000.00, '2026-10-26 13:45:00', 'NV003', 'Nhập kho lô Oreo Vani từ PX3 vào Kho mát 4', 'Chờ nhập kho'),
('LDPN_20261002_001', 'PYCN_20261025_001', NULL, 'LOTP_20261002_001', 'KHO_TP_01', 600.00, '2026-10-02 08:30:00', 'NV003', 'Đã nhập mẻ Danisa đầu tháng', 'Đã nhập kho'),
('LDPN_20261006_001', 'PYCN_20261025_001', NULL, 'LOTP_20261006_001', 'KHO_TP_01', 2000.00, '2026-10-06 09:00:00', 'NV004', 'Đã nhập lô Oreo Vani', 'Đã nhập kho'),
('LDPN_20261022_001', 'PYCN_20261021_001', 'LONL_20261022_001', NULL, 'KHO_NVL_01', 2000.00, '2026-10-22 09:00:00', 'NV004', 'Điều phối 2 tấn bột mì số 8 vào Kho khô', 'Chờ nhập kho'),
('LDPN_20261022_002', 'PYCN_20261021_001', 'LONL_20261022_002', NULL, 'KHO_NVL_01', 1500.00, '2026-10-22 10:30:00', 'NV004', 'Điều phối 1.5 tấn bột mì số 11 vào Kho khô', 'Chờ nhập kho'),
('LDPN_20261023_001', 'PYCN_20261022_001', 'LONL_20261023_001', NULL, 'KHO_NVL_02', 900.00, '2026-10-23 11:15:00', 'NV003', 'Điều phối 900kg bơ Anchor vào Kho lạnh', 'Chờ nhập kho'),
('LDPN_20261001_001', 'PYCN_20261021_001', 'LONL_20261001_001', NULL, 'KHO_NVL_01', 1000.00, '2026-10-01 08:30:00', 'NV004', 'Đã nhập bột mì số 8 lô 001', 'Đã nhập kho'),
('LDPN_20261005_001', 'PYCN_20261022_001', 'LONL_20261005_001', NULL, 'KHO_NVL_02', 800.00, '2026-10-05 09:45:00', 'NV003', 'Đã nhập bơ Anchor lô 001', 'Đã nhập kho');

-- BẢNG 22: phieunhapkho
CREATE TABLE phieunhapkho (
  maPNK VARCHAR(30) NOT NULL COMMENT 'PK: PNK_YYYYMMDD_xxx',
  maLenhDieuPhoi VARCHAR(30) NOT NULL,
  maViTri VARCHAR(20) NOT NULL,
  ngayNhapThucTe DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiLap VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Nhân viên kho',
  slThucNhap DECIMAL(12,2) NOT NULL,
  soLuongChenhLech DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  lyDoChenhLech VARCHAR(255) DEFAULT NULL,
  ghiChu VARCHAR(500) DEFAULT NULL,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Hoàn tất',
  PRIMARY KEY (maPNK),
  KEY fk_pnk_ldpn (maLenhDieuPhoi),
  KEY fk_pnk_vitri (maViTri),
  KEY fk_pnk_nv (nguoiLap),
  CONSTRAINT fk_pnk_ldpn FOREIGN KEY (maLenhDieuPhoi) REFERENCES lenhdieuphoinhap (maLenhDieuPhoi),
  CONSTRAINT fk_pnk_vitri FOREIGN KEY (maViTri) REFERENCES vitrikho (maViTri),
  CONSTRAINT fk_pnk_nv FOREIGN KEY (nguoiLap) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_pnk_sl CHECK (slThucNhap >= 0 AND soLuongChenhLech >= 0),
  CONSTRAINT chk_pnk_tt CHECK (trangThai IN ('Hoàn tất', 'Đã hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO phieunhapkho (maPNK, maLenhDieuPhoi, maViTri, ngayNhapThucTe, nguoiLap, slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai) VALUES
('PNK_20261002_001', 'LDPN_20261002_001', 'B1-K01-T01', '2026-10-02 09:30:00', 'NV006', 600.00, 0.00, NULL, 'Bao bì nguyên vẹn, xếp kệ B1-K01-T01', 'Hoàn tất'),
('PNK_20261006_001', 'LDPN_20261006_001', 'B2-K02-T01', '2026-10-06 10:45:00', 'NV006', 1980.00, 20.00, 'Hao hụt 20 thanh do móp méo va đập xe nâng', 'Đã ghi nhận hao hụt thực nhập', 'Hoàn tất'),
('PNK_20261001_001', 'LDPN_20261001_001', 'A1-K01-T01', '2026-10-01 09:15:00', 'NV005', 1000.00, 0.00, NULL, 'Đủ 40 bao 25kg bột mì số 8', 'Hoàn tất'),
('PNK_20261005_001', 'LDPN_20261005_001', 'L1-K01-T01', '2026-10-05 10:30:00', 'NV005', 800.00, 0.00, NULL, 'Bơ lạt Anchor vào kho lạnh 4°C', 'Hoàn tất');


-- =====================================================================
-- PHẦN 6: YÊU CẦU XUẤT, ĐIỀU PHỐI FEFO, XUẤT KHO & XUẤT BỔ SUNG (7 BẢNG: 23 -> 29)
-- =====================================================================

-- BẢNG 23: phieuyeucauxuat
CREATE TABLE phieuyeucauxuat (
  maPhieuYeuCau VARCHAR(30) NOT NULL COMMENT 'PK: PYCX_YYYYMMDD_xxx (Nguồn Import Excel từ Xưởng/Phòng KD qua UC 1.1)',
  loaiYeuCau VARCHAR(50) NOT NULL DEFAULT 'Xuất nguyên liệu',
  maKeHoach VARCHAR(20) DEFAULT NULL,
  xuongYeuCau VARCHAR(100) NOT NULL,
  ngayYeuCau DATE NOT NULL,
  nguoiYeuCau VARCHAR(100) NOT NULL,
  lyDoXuat VARCHAR(255) DEFAULT NULL,
  tongSoLuong DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Chờ xác nhận',
  PRIMARY KEY (maPhieuYeuCau),
  KEY fk_pycx_khsx (maKeHoach),
  CONSTRAINT fk_pycx_khsx FOREIGN KEY (maKeHoach) REFERENCES kehoachsanxuat (maKeHoach),
  CONSTRAINT chk_pycx_loai CHECK (loaiYeuCau IN ('Xuất nguyên liệu', 'Xuất thành phẩm')),
  CONSTRAINT chk_pycx_sl CHECK (tongSoLuong >= 0),
  CONSTRAINT chk_pycx_tt CHECK (trangThai IN ('Chờ xác nhận', 'Chờ điều phối', 'Đã điều phối', 'Hoàn tất', 'Đã hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Phiếu yêu cầu xuất nhập vào hệ thống qua Import Excel UC 1.1';

INSERT INTO phieuyeucauxuat (maPhieuYeuCau, loaiYeuCau, maKeHoach, xuongYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai) VALUES
('PYCX_20261027_001', 'Xuất nguyên liệu', 'KHSX2026100101', 'Phân xưởng nướng bánh số 1', '2026-10-27', 'Quản đốc Nguyễn Văn Hùng', 'Cấp bột mì số 8 và bơ lạt cho mẻ nướng Danisa ca sáng', 1500.00, 'Chờ xác nhận'),
('PYCX_20261027_002', 'Xuất nguyên liệu', 'KHSX2026101002', 'Phân xưởng đóng gói số 2', '2026-10-27', 'Tổ trưởng Trần Thị Mai', 'Xuất bột mì số 8 và đường tinh luyện cho bánh Cosy Marie', 2000.00, 'Chờ xác nhận'),
('PYCX_20261027_003', 'Xuất nguyên liệu', 'KHSX2026102004', 'Phân xưởng nướng đặc sản 4', '2026-10-27', 'Trưởng ca Đặng Thanh Tâm', 'Cấp đường tinh luyện làm bánh quy dừa Bến Tre', 300.00, 'Đã điều phối'),
('PYCX_20261026_001', 'Xuất nguyên liệu', 'KHSX2026100101', 'Phân xưởng nướng bánh số 1', '2026-10-26', 'Quản đốc Nguyễn Văn Hùng', 'Cấp nguyên liệu định kỳ mẻ nướng đầu tuần', 1000.00, 'Hoàn tất'),
('PYCX_20261027_004', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Co.opmart Miền Nam', '2026-10-27', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn hàng hợp đồng tuần 44 - Danisa & Cosy', 1300.00, 'Chờ xác nhận'),
('PYCX_20261027_005', 'Xuất thành phẩm', NULL, 'Chuỗi Cửa hàng Bách Hóa Xanh TP.HCM', '2026-10-27', 'Chuyên viên Đỗ Quốc Nam', 'Xuất bánh quy Oreo kem vani và cracker AFC', 1800.00, 'Chờ xác nhận'),
('PYCX_20261027_006', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị WinMart Toàn Quốc', '2026-10-27', 'Giám đốc thu mua Vũ Hồng Quân', 'Xuất đơn Danisa hộp thiếc 454g', 700.00, 'Đã điều phối'),
('PYCX_20261026_002', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Co.opmart TP.HCM', '2026-10-26', 'Trưởng phòng KD Phạm Thu Hà', 'Đơn giao gấp tuần 43', 600.00, 'Hoàn tất');

-- BẢNG 24: chitietyeucauxuat
CREATE TABLE chitietyeucauxuat (
  maChiTiet VARCHAR(30) NOT NULL COMMENT 'PK: CTYCXxxxxxx',
  maPhieuYeuCau VARCHAR(30) NOT NULL,
  maNL VARCHAR(20) DEFAULT NULL,
  maTP VARCHAR(20) DEFAULT NULL,
  soLuongYeuCau DECIMAL(12,2) NOT NULL,
  donViTinh VARCHAR(20) NOT NULL,
  PRIMARY KEY (maChiTiet),
  KEY fk_ctycx_phieu (maPhieuYeuCau),
  KEY fk_ctycx_nl (maNL),
  KEY fk_ctycx_tp (maTP),
  CONSTRAINT fk_ctycx_phieu FOREIGN KEY (maPhieuYeuCau) REFERENCES phieuyeucauxuat (maPhieuYeuCau) ON DELETE CASCADE,
  CONSTRAINT fk_ctycx_nl FOREIGN KEY (maNL) REFERENCES nguyenlieu (maNL),
  CONSTRAINT fk_ctycx_tp FOREIGN KEY (maTP) REFERENCES thanhpham (maTP),
  CONSTRAINT chk_ctycx_xor CHECK ((maNL IS NOT NULL AND maTP IS NULL) OR (maNL IS NULL AND maTP IS NOT NULL)),
  CONSTRAINT chk_ctycx_sl CHECK (soLuongYeuCau > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chitietyeucauxuat (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh) VALUES
('CTYCX000001', 'PYCX_20261027_001', 'NL001', NULL, 1000.00, 'Kg'),
('CTYCX000002', 'PYCX_20261027_001', 'NL003', NULL, 500.00, 'Kg'),
('CTYCX000003', 'PYCX_20261027_002', 'NL001', NULL, 1200.00, 'Kg'),
('CTYCX000004', 'PYCX_20261027_002', 'NL004', NULL, 800.00, 'Kg'),
('CTYCX000005', 'PYCX_20261027_003', 'NL004', NULL, 300.00, 'Kg'),
('CTYCX000006', 'PYCX_20261026_001', 'NL001', NULL, 1000.00, 'Kg'),
('CTYCX000007', 'PYCX_20261027_004', NULL, 'TP001', 800.00, 'Hộp'),
('CTYCX000008', 'PYCX_20261027_004', NULL, 'TP004', 500.00, 'Gói'),
('CTYCX000009', 'PYCX_20261027_005', NULL, 'TP006', 1200.00, 'Thanh'),
('CTYCX000010', 'PYCX_20261027_005', NULL, 'TP008', 600.00, 'Hộp'),
('CTYCX000011', 'PYCX_20261027_006', NULL, 'TP002', 700.00, 'Hộp'),
('CTYCX000012', 'PYCX_20261026_002', NULL, 'TP001', 600.00, 'Hộp');

-- BẢNG 25: lenhdieuphoixuat
CREATE TABLE lenhdieuphoixuat (
  maLenh VARCHAR(30) NOT NULL COMMENT 'PK: LDPX_YYYYMMDD_xxx',
  maPhieuYeuCau VARCHAR(30) NOT NULL COMMENT 'App kiểm tra chỉ cho tối đa 1 lệnh trangThai <> Đã hủy mỗi phiếu',
  maKho VARCHAR(20) NOT NULL,
  ngayDieuPhoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiDieuPhoi VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Quản lý kho',
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Chờ xuất kho',
  PRIMARY KEY (maLenh),
  KEY fk_ldpx_pycx (maPhieuYeuCau),
  KEY fk_ldpx_kho (maKho),
  KEY fk_ldpx_nv (nguoiDieuPhoi),
  CONSTRAINT fk_ldpx_pycx FOREIGN KEY (maPhieuYeuCau) REFERENCES phieuyeucauxuat (maPhieuYeuCau),
  CONSTRAINT fk_ldpx_kho FOREIGN KEY (maKho) REFERENCES kho (maKho),
  CONSTRAINT fk_ldpx_nv FOREIGN KEY (nguoiDieuPhoi) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_ldpx_tt CHECK (trangThai IN ('Chờ xuất kho', 'Hoàn tất xuất kho', 'Hoàn tất xuất kho (Thiếu hàng)', 'Đã hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO lenhdieuphoixuat (maLenh, maPhieuYeuCau, maKho, ngayDieuPhoi, nguoiDieuPhoi, trangThai) VALUES
('LDPX_20261026_001', 'PYCX_20261026_001', 'KHO_NVL_01', '2026-10-26 10:00:00', 'NV004', 'Hoàn tất xuất kho'),
('LDPX_20261026_002', 'PYCX_20261026_002', 'KHO_TP_01', '2026-10-26 14:30:00', 'NV003', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20261027_001', 'PYCX_20261027_003', 'KHO_NVL_01', '2026-10-27 08:30:00', 'NV004', 'Chờ xuất kho'),
('LDPX_20261027_002', 'PYCX_20261027_006', 'KHO_TP_01', '2026-10-27 09:15:00', 'NV003', 'Chờ xuất kho');

-- BẢNG 26: chitietdieuphoixuat (Tách 2 UNIQUE chuẩn MySQL)
CREATE TABLE chitietdieuphoixuat (
  maChiTiet VARCHAR(30) NOT NULL COMMENT 'PK: CTDPXxxxxxx',
  maLenh VARCHAR(30) NOT NULL,
  maLoNL VARCHAR(30) DEFAULT NULL,
  maLoTP VARCHAR(30) DEFAULT NULL,
  maViTri VARCHAR(20) NOT NULL,
  soLuongPhanBo DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (maChiTiet),
  UNIQUE KEY uq_ctdpx_lonl (maLenh, maLoNL, maViTri),
  UNIQUE KEY uq_ctdpx_lotp (maLenh, maLoTP, maViTri),
  KEY fk_ctdpx_lonl (maLoNL),
  KEY fk_ctdpx_lotp (maLoTP),
  KEY fk_ctdpx_vitri (maViTri),
  CONSTRAINT fk_ctdpx_lenh FOREIGN KEY (maLenh) REFERENCES lenhdieuphoixuat (maLenh) ON DELETE CASCADE,
  CONSTRAINT fk_ctdpx_lonl FOREIGN KEY (maLoNL) REFERENCES longuyenlieu (maLoNL),
  CONSTRAINT fk_ctdpx_lotp FOREIGN KEY (maLoTP) REFERENCES lothanhpham (maLoTP),
  CONSTRAINT fk_ctdpx_vitri FOREIGN KEY (maViTri) REFERENCES vitrikho (maViTri),
  CONSTRAINT chk_ctdpx_xor CHECK ((maLoNL IS NOT NULL AND maLoTP IS NULL) OR (maLoNL IS NULL AND maLoTP IS NOT NULL)),
  CONSTRAINT chk_ctdpx_sl CHECK (soLuongPhanBo > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chitietdieuphoixuat (maChiTiet, maLenh, maLoNL, maLoTP, maViTri, soLuongPhanBo) VALUES
('CTDPX000001', 'LDPX_20261026_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00),
('CTDPX000002', 'LDPX_20261026_001', 'LONL_20261001_001', NULL, 'A1-K01-T02', 500.00),
('CTDPX000003', 'LDPX_20261026_002', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00),
('CTDPX000004', 'LDPX_20261027_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 300.00),
('CTDPX000005', 'LDPX_20261027_002', NULL, 'LOTP_20261003_001', 'B1-K03-T01', 500.00),
('CTDPX000006', 'LDPX_20261027_002', NULL, 'LOTP_20261012_001', 'B1-K04-T01', 200.00);

-- BẢNG 27: phieuxuatkho
CREATE TABLE phieuxuatkho (
  maPXK VARCHAR(30) NOT NULL COMMENT 'PK: PXK_YYYYMMDD_xxx',
  maLenh VARCHAR(30) NOT NULL,
  maKho VARCHAR(20) NOT NULL,
  donViNhan VARCHAR(150) NOT NULL,
  ngayXuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiLap VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Nhân viên kho',
  tongSoLuong DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  lyDoChenhLech TEXT DEFAULT NULL,
  trangThai VARCHAR(30) NOT NULL DEFAULT 'Hoàn tất',
  PRIMARY KEY (maPXK),
  KEY fk_pxk_lenh (maLenh),
  KEY fk_pxk_kho (maKho),
  KEY fk_pxk_nv (nguoiLap),
  CONSTRAINT fk_pxk_lenh FOREIGN KEY (maLenh) REFERENCES lenhdieuphoixuat (maLenh),
  CONSTRAINT fk_pxk_kho FOREIGN KEY (maKho) REFERENCES kho (maKho),
  CONSTRAINT fk_pxk_nv FOREIGN KEY (nguoiLap) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_pxk_sl CHECK (tongSoLuong >= 0),
  CONSTRAINT chk_pxk_tt CHECK (trangThai IN ('Hoàn tất', 'Đã hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO phieuxuatkho (maPXK, maLenh, maKho, donViNhan, ngayXuat, nguoiLap, tongSoLuong, lyDoChenhLech, trangThai) VALUES
('PXK_20261026_001', 'LDPX_20261026_001', 'KHO_NVL_01', 'Phân xưởng nướng bánh số 1', '2026-10-26 11:00:00', 'NV005', 1000.00, NULL, 'Hoàn tất'),
('PXK_20261026_002', 'LDPX_20261026_002', 'KHO_TP_01', 'Hệ thống Siêu thị Co.opmart TP.HCM', '2026-10-26 16:00:00', 'NV006', 595.00, 'Thiếu 5 hộp do móp méo khi bốc xếp lên xe tải', 'Hoàn tất');

-- BẢNG 28: chitietphieuxuat
CREATE TABLE chitietphieuxuat (
  maChiTiet VARCHAR(30) NOT NULL COMMENT 'PK: CTPX_xxxxx',
  maPXK VARCHAR(30) NOT NULL,
  maLoNL VARCHAR(30) DEFAULT NULL,
  maLoTP VARCHAR(30) DEFAULT NULL,
  maViTri VARCHAR(20) NOT NULL COMMENT 'FK -> vitrikho(maViTri) xác định chính xác ô kệ trừ tồn',
  soLuongDuKien DECIMAL(12,2) NOT NULL,
  soLuongThucXuat DECIMAL(12,2) NOT NULL,
  soLuongPhanBo DECIMAL(12,2) NOT NULL,
  lyDoChenhLech TEXT DEFAULT NULL,
  PRIMARY KEY (maChiTiet),
  KEY fk_ctpx_pxk (maPXK),
  KEY fk_ctpx_lonl (maLoNL),
  KEY fk_ctpx_lotp (maLoTP),
  KEY fk_ctpx_vitri (maViTri),
  CONSTRAINT fk_ctpx_pxk FOREIGN KEY (maPXK) REFERENCES phieuxuatkho (maPXK) ON DELETE CASCADE,
  CONSTRAINT fk_ctpx_lonl FOREIGN KEY (maLoNL) REFERENCES longuyenlieu (maLoNL),
  CONSTRAINT fk_ctpx_lotp FOREIGN KEY (maLoTP) REFERENCES lothanhpham (maLoTP),
  CONSTRAINT fk_ctpx_vitri FOREIGN KEY (maViTri) REFERENCES vitrikho (maViTri),
  CONSTRAINT chk_ctpx_xor CHECK ((maLoNL IS NOT NULL AND maLoTP IS NULL) OR (maLoNL IS NULL AND maLoTP IS NOT NULL)),
  CONSTRAINT chk_ctpx_sl CHECK (soLuongDuKien >= 0 AND soLuongThucXuat >= 0 AND soLuongPhanBo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chitietphieuxuat (maChiTiet, maPXK, maLoNL, maLoTP, maViTri, soLuongDuKien, soLuongThucXuat, soLuongPhanBo, lyDoChenhLech) VALUES
('CTPX_00001', 'PXK_20261026_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 500.00, 500.00, NULL),
('CTPX_00002', 'PXK_20261026_001', 'LONL_20261001_001', NULL, 'A1-K01-T02', 500.00, 500.00, 500.00, NULL),
('CTPX_00003', 'PXK_20261026_002', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00, 595.00, 600.00, 'Phát hiện 5 hộp thiếc móp nắp tại cuối kiện hàng');

-- BẢNG 29: yeucauxuatbosung (Đầu vào từ Import Excel UC 1.1 -> Ban giám đốc duyệt ở UC 4.3)
CREATE TABLE yeucauxuatbosung (
  maYeuCau VARCHAR(30) NOT NULL COMMENT 'PK: YCBS_YYYYMMDD_xxx (Đẩy vào hệ thống qua Import Excel UC 1.1)',
  maPXKGoc VARCHAR(30) DEFAULT NULL COMMENT 'FK -> phieuxuatkho(maPXK); cho phép NULL nếu file Excel Import không gắn phiếu xuất gốc',
  ngayYeuCau DATE NOT NULL,
  nguoiYeuCau VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Quản lý kho tiếp nhận Import Excel UC 1.1',
  soLuongXuatBoSung DECIMAL(12,2) NOT NULL,
  lyDoYeuCau TEXT NOT NULL,
  minhChung TEXT DEFAULT NULL COMMENT 'Tên file Excel Import (UC 1.1) hoặc tài liệu đính kèm',
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Chờ duyệt' COMMENT 'Chờ duyệt | Đã duyệt | Từ chối',
  PRIMARY KEY (maYeuCau),
  KEY fk_ycbs_pxk (maPXKGoc),
  KEY fk_ycbs_nv (nguoiYeuCau),
  CONSTRAINT fk_ycbs_pxk FOREIGN KEY (maPXKGoc) REFERENCES phieuxuatkho (maPXK),
  CONSTRAINT fk_ycbs_nv FOREIGN KEY (nguoiYeuCau) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_ycbs_sl CHECK (soLuongXuatBoSung > 0),
  CONSTRAINT chk_ycbs_tt CHECK (trangThai IN ('Chờ duyệt', 'Đã duyệt', 'Từ chối'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Yêu cầu xuất bổ sung được Import từ Excel tại UC 1.1, chờ Ban giám đốc phê duyệt tại UC 4.3';

INSERT INTO yeucauxuatbosung (maYeuCau, maPXKGoc, ngayYeuCau, nguoiYeuCau, soLuongXuatBoSung, lyDoYeuCau, minhChung, trangThai) VALUES
('YCBS_20261026_001', 'PXK_20261026_002', '2026-10-26', 'NV004', 5.00, 'Cấp bù 5 hộp Danisa 200g thiếu từ chuyến giao Co.opmart', 'BienBan_CapBu_Coopmart_20261026.pdf', 'Chờ duyệt'),
('YCBS_20261027_001', 'PXK_20261026_002', '2026-10-27', 'NV003', 10.00, 'Xuất bổ sung 10 hộp mẫu trưng bày theo phụ lục đơn hàng', 'PhuLuc_XuatBoSung_20261027.pdf', 'Chờ duyệt');


-- =====================================================================
-- PHẦN 7: KIỂM KÊ, CHÊNH LỆCH, SỰ CỐ, PHÊ DUYỆT & TIÊU HỦY (12 BẢNG: 30 -> 41)
-- =====================================================================

-- BẢNG 30: dotkiemke
CREATE TABLE dotkiemke (
  maDotKiemKe VARCHAR(30) NOT NULL COMMENT 'PK: KK_YYYY_xx',
  tenDotKiemKe VARCHAR(100) NOT NULL,
  ngayBatDau DATE NOT NULL,
  ngayKetThuc DATE DEFAULT NULL,
  nguoiBanHanh VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Ban giám đốc ban hành đợt kiểm kê',
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Mới tạo',
  PRIMARY KEY (maDotKiemKe),
  KEY fk_dkk_nv (nguoiBanHanh),
  CONSTRAINT fk_dkk_nv FOREIGN KEY (nguoiBanHanh) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_dkk_tt CHECK (trangThai IN ('Mới tạo', 'Đang diễn ra', 'Hoàn tất', 'Hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO dotkiemke (maDotKiemKe, tenDotKiemKe, ngayBatDau, ngayKetThuc, nguoiBanHanh, trangThai) VALUES
('KK_2026_T10_NVL', 'Kiểm kê định kỳ Kho Nguyên Liệu Tháng 10/2026', '2026-10-25', '2026-10-28', 'NV015', 'Đang diễn ra'),
('KK_2026_T10_TP', 'Kiểm kê định kỳ Kho Thành Phẩm Tháng 10/2026', '2026-10-26', '2026-10-29', 'NV015', 'Đang diễn ra'),
('KK_2026_T09_TP', 'Kiểm kê định kỳ Kho Thành Phẩm Tháng 09/2026', '2026-09-28', '2026-09-30', 'NV015', 'Hoàn tất'),
('KK_2026_T09_NVL', 'Kiểm kê định kỳ Kho Nguyên Liệu Tháng 09/2026', '2026-09-25', '2026-09-27', 'NV015', 'Hoàn tất');

-- BẢNG 43: phancongkiemke (N-N giữa dotkiemke và nhanvien VT04)
CREATE TABLE phancongkiemke (
  maDotKiemKe VARCHAR(30) NOT NULL COMMENT 'FK -> dotkiemke(maDotKiemKe)',
  maNV VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) thuộc vai trò Nhóm kiểm kê (VT04)',
  vaiTroTrongNhom VARCHAR(30) NOT NULL DEFAULT 'Thành viên' COMMENT 'Trưởng nhóm | Thành viên',
  PRIMARY KEY (maDotKiemKe, maNV),
  KEY fk_pckk_nv (maNV),
  CONSTRAINT fk_pckk_dot FOREIGN KEY (maDotKiemKe) REFERENCES dotkiemke (maDotKiemKe) ON DELETE CASCADE,
  CONSTRAINT fk_pckk_nv FOREIGN KEY (maNV) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_pckk_vt CHECK (vaiTroTrongNhom IN ('Trưởng nhóm', 'Thành viên'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Danh sách thành viên Nhóm kiểm kê được Ban giám đốc phân công theo từng đợt';

-- BẢNG 31: bienbankiemke
CREATE TABLE bienbankiemke (
  maBienBan VARCHAR(30) NOT NULL COMMENT 'PK: BBKK_YYYYMMDD_xxx',
  maDotKiemKe VARCHAR(30) NOT NULL,
  maKho VARCHAR(20) NOT NULL,
  ngayKiemKe DATE NOT NULL,
  nguoiKiemKe VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Nhóm kiểm kê',
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Đang đếm',
  PRIMARY KEY (maBienBan),
  UNIQUE KEY uq_bbkk_dot_kho (maDotKiemKe, maKho),
  KEY fk_bbkk_dot (maDotKiemKe),
  KEY fk_bbkk_kho (maKho),
  KEY fk_bbkk_nv (nguoiKiemKe),
  CONSTRAINT fk_bbkk_dot FOREIGN KEY (maDotKiemKe) REFERENCES dotkiemke (maDotKiemKe),
  CONSTRAINT fk_bbkk_kho FOREIGN KEY (maKho) REFERENCES kho (maKho),
  CONSTRAINT fk_bbkk_nv FOREIGN KEY (nguoiKiemKe) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_bbkk_tt CHECK (trangThai IN ('Đang đếm', 'Chờ duyệt', 'Đã duyệt'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO bienbankiemke (maBienBan, maDotKiemKe, maKho, ngayKiemKe, nguoiKiemKe, trangThai) VALUES
('BBKK_20261025_001', 'KK_2026_T10_TP', 'KHO_TP_01', '2026-10-26', 'NV002', 'Đang đếm'),
('BBKK_20261026_001', 'KK_2026_T10_NVL', 'KHO_NVL_01', '2026-10-26', 'NV002', 'Đang đếm'),
('BBKK_20260928_001', 'KK_2026_T09_TP', 'KHO_TP_01', '2026-09-30', 'NV002', 'Đã duyệt'),
('BBKK_20260925_001', 'KK_2026_T09_NVL', 'KHO_NVL_01', '2026-09-27', 'NV002', 'Đã duyệt');

-- BẢNG 32: chitietkiemke
CREATE TABLE chitietkiemke (
  maChiTiet VARCHAR(30) NOT NULL COMMENT 'PK: CTKK_YYYYMMDD_xxx',
  maBienBan VARCHAR(30) NOT NULL,
  maLoNL VARCHAR(30) DEFAULT NULL,
  maLoTP VARCHAR(30) DEFAULT NULL,
  maViTri VARCHAR(20) DEFAULT NULL,
  soLuongTheoSoSach DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  soLuongThucTe DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  soLuongChenhLech DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  tinhTrang VARCHAR(100) DEFAULT NULL,
  PRIMARY KEY (maChiTiet),
  KEY fk_ctkk_bb (maBienBan),
  KEY fk_ctkk_lonl (maLoNL),
  KEY fk_ctkk_lotp (maLoTP),
  KEY fk_ctkk_vitri (maViTri),
  CONSTRAINT fk_ctkk_bb FOREIGN KEY (maBienBan) REFERENCES bienbankiemke (maBienBan) ON DELETE CASCADE,
  CONSTRAINT fk_ctkk_lonl FOREIGN KEY (maLoNL) REFERENCES longuyenlieu (maLoNL),
  CONSTRAINT fk_ctkk_lotp FOREIGN KEY (maLoTP) REFERENCES lothanhpham (maLoTP),
  CONSTRAINT fk_ctkk_vitri FOREIGN KEY (maViTri) REFERENCES vitrikho (maViTri),
  CONSTRAINT chk_ctkk_xor CHECK ((maLoNL IS NOT NULL AND maLoTP IS NULL) OR (maLoNL IS NULL AND maLoTP IS NOT NULL)),
  CONSTRAINT chk_ctkk_sl CHECK (soLuongTheoSoSach >= 0 AND soLuongThucTe >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chitietkiemke (maChiTiet, maBienBan, maLoNL, maLoTP, maViTri, soLuongTheoSoSach, soLuongThucTe, soLuongChenhLech, tinhTrang) VALUES
('CTKK_20261026_001', 'BBKK_20261025_001', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100%, hộp thiếc nguyên vẹn'),
('CTKK_20261026_002', 'BBKK_20261025_001', NULL, 'LOTP_20261005_001', 'B1-K01-T02', 500.00, 500.00, 0.00, 'Tổng 500 hộp, 15 hộp móp nắp do va chạm xe nâng'),
('CTKK_20261026_003', 'BBKK_20261026_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 500.00, 0.00, 'Khớp 100%, bột mì khô ráo'),
('CTKK_20261026_004', 'BBKK_20261026_001', 'LONL_20261001_002', NULL, 'A1-K02-T01', 600.00, 595.00, -5.00, 'Thiếu 5kg rơi vãi + 20kg ẩm góc bao'),
('CTKK_20261026_005', 'BBKK_20261026_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100%, đường tinh luyện nguyên vẹn');

-- BẢNG 33: bienbanxulychenhlech
CREATE TABLE bienbanxulychenhlech (
  maBienBanXuLy VARCHAR(30) NOT NULL COMMENT 'PK: XLxxxxxx',
  maBienBan VARCHAR(30) NOT NULL,
  ngayXuLy DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiLap VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Quản lý kho',
  nguyenNhan VARCHAR(500) NOT NULL,
  phuongAnXuLy VARCHAR(500) NOT NULL,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Nháp',
  lanTrinh INT NOT NULL DEFAULT 1,
  PRIMARY KEY (maBienBanXuLy),
  UNIQUE KEY uq_bbxlcl_bbkk (maBienBan),
  KEY fk_bbxlcl_nv (nguoiLap),
  CONSTRAINT fk_bbxlcl_bbkk FOREIGN KEY (maBienBan) REFERENCES bienbankiemke (maBienBan),
  CONSTRAINT fk_bbxlcl_nv FOREIGN KEY (nguoiLap) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_bbxlcl_tt CHECK (trangThai IN ('Nháp', 'Chờ duyệt', 'Đã duyệt', 'Từ chối')),
  CONSTRAINT chk_bbxlcl_lt CHECK (lanTrinh >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO bienbanxulychenhlech (maBienBanXuLy, maBienBan, ngayXuLy, nguoiLap, nguyenNhan, phuongAnXuLy, trangThai, lanTrinh) VALUES
('XL000001', 'BBKK_20261026_001', '2026-10-26 17:30:00', 'NV004', 'Rách bao PP 25kg bột mì số 8 ở kệ A1-K02-T01 gây rơi vãi hao hụt 5kg và ẩm 20kg', 'Điều chỉnh giảm tồn sổ sách 5kg và lập đề nghị tiêu hủy 20kg bột ẩm', 'Chờ duyệt', 1),
('XL000002', 'BBKK_20260928_001', '2026-09-30 16:00:00', 'NV003', 'Nhầm lẫn mã lô khi xuất giao ca cuối tháng 09 giữa 2 kệ B1-K01-T01 và B1-K01-T02', 'Cân bằng lại số liệu tồn kho giữa 2 vị trí kệ theo biên bản kiểm kê', 'Đã duyệt', 1),
('XL000003', 'BBKK_20260925_001', '2026-09-27 15:00:00', 'NV004', 'Ghi nhận sai đơn vị quy đổi bao 25kg sang Kg kỳ tháng 09', 'Bổ sung chứng từ đối chiếu phiếu cân kho và trình duyệt lại', 'Từ chối', 1);

-- BẢNG 34: chitietxulychenhlech
CREATE TABLE chitietxulychenhlech (
  maChiTiet VARCHAR(30) NOT NULL COMMENT 'PK: CTXLxxxxxx',
  maBienBanXuLy VARCHAR(30) NOT NULL,
  maTonKho VARCHAR(30) NOT NULL,
  soLuongTheoHeThong DECIMAL(12,2) NOT NULL,
  soLuongThucTe DECIMAL(12,2) NOT NULL,
  soLuongChenhLech DECIMAL(12,2) GENERATED ALWAYS AS (soLuongThucTe - soLuongTheoHeThong) STORED,
  ghiChu VARCHAR(500) DEFAULT NULL,
  PRIMARY KEY (maChiTiet),
  KEY fk_ctxlcl_bb (maBienBanXuLy),
  KEY fk_ctxlcl_tk (maTonKho),
  CONSTRAINT fk_ctxlcl_bb FOREIGN KEY (maBienBanXuLy) REFERENCES bienbanxulychenhlech (maBienBanXuLy) ON DELETE CASCADE,
  CONSTRAINT fk_ctxlcl_tk FOREIGN KEY (maTonKho) REFERENCES tonkho (maTonKho),
  CONSTRAINT chk_ctxlcl_sl CHECK (soLuongTheoHeThong >= 0 AND soLuongThucTe >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chitietxulychenhlech (maChiTiet, maBienBanXuLy, maTonKho, soLuongTheoHeThong, soLuongThucTe, ghiChu) VALUES
('CTXL000001', 'XL000001', 'TK_20261021_003', 600.00, 595.00, 'Gồm 575kg bột tốt + 20kg bột ẩm chờ tiêu hủy, hao hụt 5kg'),
('CTXL000002', 'XL000002', 'TK_20261020_017', 600.00, 600.00, 'Đã đối soát khớp sau điều chuyển kệ'),
('CTXL000003', 'XL000003', 'TK_20261020_001', 525.00, 500.00, 'Hồ sơ từ chối lần 1 do thiếu bản sao phiếu cân kho');

-- BẢNG 35: bienbanthieuhang
CREATE TABLE bienbanthieuhang (
  maBienBan VARCHAR(30) NOT NULL COMMENT 'PK: BBTH_YYYYMMDD_xxx',
  maPXK VARCHAR(30) NOT NULL,
  ngayLap DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiLap VARCHAR(20) NOT NULL,
  noiDung TEXT NOT NULL,
  soLuongThieu DECIMAL(12,2) NOT NULL,
  lyDoThieu TEXT NOT NULL,
  PRIMARY KEY (maBienBan),
  KEY fk_bbth_pxk (maPXK),
  KEY fk_bbth_nv (nguoiLap),
  CONSTRAINT fk_bbth_pxk FOREIGN KEY (maPXK) REFERENCES phieuxuatkho (maPXK),
  CONSTRAINT fk_bbth_nv FOREIGN KEY (nguoiLap) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_bbth_sl CHECK (soLuongThieu > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO bienbanthieuhang (maBienBan, maPXK, ngayLap, nguoiLap, noiDung, soLuongThieu, lyDoThieu) VALUES
('BBTH_20261026_001', 'PXK_20261026_002', '2026-10-26 16:30:00', 'NV006', 'Thực xuất tại cửa kho TP01 cho xe giao Co.opmart thiếu 5 hộp Danisa 200g', 5.00, 'Phát hiện 5 hộp móp nắp ở đáy kiện cuối nên giữ lại không xuất giao');

-- BẢNG 36: bienbanxulyhanghong
CREATE TABLE bienbanxulyhanghong (
  maBienBan VARCHAR(30) NOT NULL COMMENT 'PK: BBHH_YYYYMMDD_xxx',
  maPXK VARCHAR(30) DEFAULT NULL,
  ngayLap DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiLap VARCHAR(20) NOT NULL,
  soLuongXuLy DECIMAL(12,2) NOT NULL,
  lyDo TEXT NOT NULL,
  phuongAnXuLy TEXT NOT NULL,
  minhChung TEXT DEFAULT NULL,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Chờ duyệt',
  PRIMARY KEY (maBienBan),
  KEY fk_bbhh_pxk (maPXK),
  KEY fk_bbhh_nv (nguoiLap),
  CONSTRAINT fk_bbhh_pxk FOREIGN KEY (maPXK) REFERENCES phieuxuatkho (maPXK),
  CONSTRAINT fk_bbhh_nv FOREIGN KEY (nguoiLap) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_bbhh_sl CHECK (soLuongXuLy > 0),
  CONSTRAINT chk_bbhh_tt CHECK (trangThai IN ('Chờ duyệt', 'Đã duyệt', 'Từ chối'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO bienbanxulyhanghong (maBienBan, maPXK, ngayLap, nguoiLap, soLuongXuLy, lyDo, phuongAnXuLy, minhChung, trangThai) VALUES
('BBHH_20261018_001', NULL, '2026-10-18 10:00:00', 'NV004', 20.00, 'Bao bột mì số 8 rách góc và thấm ẩm trong quá trình lưu kho', 'Khóa tồn kho và lập đề nghị tiêu hủy', 'hinh_bot_mi_am_20261018.jpg', 'Đã duyệt'),
('BBHH_20261026_001', 'PXK_20261026_002', '2026-10-26 15:30:00', 'NV003', 15.00, 'Va chạm xe nâng làm móp vỡ 15 hộp thiếc Danisa 200g', 'Cách ly sang Kho Hàng Lỗi X1-K01-T01 và trình tiêu hủy', 'anh_hop_danisa_mop_20261026.jpg', 'Chờ duyệt'),
('BBHH_20261027_001', NULL, '2026-10-27 08:45:00', 'NV003', 40.00, 'Vỡ nứt 40 quả trứng gà tươi trong kho lạnh L1-K03-T01', 'Khóa 40 quả trứng hỏng tại vị trí L1-K03-T01, trình tiêu hủy', 'bienban_trung_vo_20261027.jpg', 'Chờ duyệt');

-- BẢNG 37: chitietxulyhanghong
CREATE TABLE chitietxulyhanghong (
  maChiTiet VARCHAR(30) NOT NULL COMMENT 'PK: CTHH_xxxxx',
  maBienBan VARCHAR(30) NOT NULL,
  maViTri VARCHAR(20) NOT NULL,
  maLoNL VARCHAR(30) DEFAULT NULL,
  maLoTP VARCHAR(30) DEFAULT NULL,
  soLuongHong DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (maChiTiet),
  KEY fk_cthh_bb (maBienBan),
  KEY fk_cthh_vitri (maViTri),
  KEY fk_cthh_lonl (maLoNL),
  KEY fk_cthh_lotp (maLoTP),
  CONSTRAINT fk_cthh_bb FOREIGN KEY (maBienBan) REFERENCES bienbanxulyhanghong (maBienBan) ON DELETE CASCADE,
  CONSTRAINT fk_cthh_vitri FOREIGN KEY (maViTri) REFERENCES vitrikho (maViTri),
  CONSTRAINT fk_cthh_lonl FOREIGN KEY (maLoNL) REFERENCES longuyenlieu (maLoNL),
  CONSTRAINT fk_cthh_lotp FOREIGN KEY (maLoTP) REFERENCES lothanhpham (maLoTP),
  CONSTRAINT chk_cthh_xor CHECK ((maLoNL IS NOT NULL AND maLoTP IS NULL) OR (maLoNL IS NULL AND maLoTP IS NOT NULL)),
  CONSTRAINT chk_cthh_sl CHECK (soLuongHong > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chitietxulyhanghong (maChiTiet, maBienBan, maViTri, maLoNL, maLoTP, soLuongHong) VALUES
('CTHH_00001', 'BBHH_20261018_001', 'A1-K02-T01', 'LONL_20261001_002', NULL, 20.00),
('CTHH_00002', 'BBHH_20261026_001', 'X1-K01-T01', NULL, 'LOTP_20261005_001', 15.00),
('CTHH_00003', 'BBHH_20261027_001', 'L1-K03-T01', 'LONL_20261010_001', NULL, 40.00);

-- BẢNG 38: denghitieuhuy
CREATE TABLE denghitieuhuy (
  maDeNghi VARCHAR(30) NOT NULL COMMENT 'PK: THxxxxxx',
  ngayDeNghi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiDeNghi VARCHAR(20) NOT NULL,
  maTonKho VARCHAR(30) NOT NULL,
  soLuong DECIMAL(12,2) NOT NULL,
  lyDo VARCHAR(500) NOT NULL,
  maBienBanXuLy VARCHAR(30) DEFAULT NULL,
  minhChung VARCHAR(500) DEFAULT NULL,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Nháp' COMMENT 'Nháp | Chờ duyệt | Đã duyệt | Từ chối | Đã tiêu hủy (Duyệt chưa trừ tồn; lập PhieuXuatTieuHuy mới trừ tồn)',
  lanTrinh INT NOT NULL DEFAULT 1,
  PRIMARY KEY (maDeNghi),
  KEY fk_dnth_nv (nguoiDeNghi),
  KEY fk_dnth_tk (maTonKho),
  KEY fk_dnth_xlcl (maBienBanXuLy),
  CONSTRAINT fk_dnth_nv FOREIGN KEY (nguoiDeNghi) REFERENCES nhanvien (maNV),
  CONSTRAINT fk_dnth_tk FOREIGN KEY (maTonKho) REFERENCES tonkho (maTonKho),
  CONSTRAINT fk_dnth_xlcl FOREIGN KEY (maBienBanXuLy) REFERENCES bienbanxulychenhlech (maBienBanXuLy),
  CONSTRAINT chk_dnth_sl CHECK (soLuong > 0),
  CONSTRAINT chk_dnth_tt CHECK (trangThai IN ('Nháp', 'Chờ duyệt', 'Đã duyệt', 'Từ chối', 'Đã tiêu hủy')),
  CONSTRAINT chk_dnth_lt CHECK (lanTrinh >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO denghitieuhuy (maDeNghi, ngayDeNghi, nguoiDeNghi, maTonKho, soLuong, lyDo, maBienBanXuLy, minhChung, trangThai, lanTrinh) VALUES
('TH000001', '2026-10-18 11:00:00', 'NV004', 'TK_20261021_003', 20.00, 'Bột mì số 8 rách bao bị ẩm mốc cục bộ, không đạt ATTP', 'XL000001', 'minhchung_botmi_am_TH01.pdf', 'Đã duyệt', 1),
('TH000002', '2026-10-26 16:15:00', 'NV003', 'TK_20261026_033', 15.00, 'Bánh quy Danisa 200g móp vỡ hộp thiếc nặng tại X1-K01-T01', NULL, 'minhchung_danisa_mop_TH02.pdf', 'Chờ duyệt', 1),
('TH000003', '2026-10-27 09:30:00', 'NV003', 'TK_20261024_015', 40.00, 'Trứng gà tươi vỡ nứt trong kho lạnh L1-K03-T01', NULL, 'minhchung_trung_vo_TH03.pdf', 'Chờ duyệt', 1);

-- BẢNG 39: phieupheduyet
CREATE TABLE phieupheduyet (
  maPheDuyet VARCHAR(30) NOT NULL COMMENT 'PK: PDxxxxxx',
  loaiPheDuyet VARCHAR(50) NOT NULL COMMENT 'Xử lý chênh lệch | Đề nghị tiêu hủy | Xử lý hàng hỏng | Xuất bổ sung',
  maBienBanXuLy VARCHAR(30) DEFAULT NULL,
  maDeNghi VARCHAR(30) DEFAULT NULL,
  maBienBanHangHong VARCHAR(30) DEFAULT NULL,
  maYeuCauBoSung VARCHAR(30) DEFAULT NULL,
  lanTrinh INT NOT NULL DEFAULT 1,
  ngayPheDuyet DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiPheDuyet VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Ban giám đốc',
  ketQua VARCHAR(30) NOT NULL COMMENT 'Đồng ý | Từ chối',
  lyDoTuChoi VARCHAR(500) DEFAULT NULL,
  PRIMARY KEY (maPheDuyet),
  KEY fk_ppd_xlcl (maBienBanXuLy),
  KEY fk_ppd_dnth (maDeNghi),
  KEY fk_ppd_bbhh (maBienBanHangHong),
  KEY fk_ppd_ycbs (maYeuCauBoSung),
  KEY fk_ppd_nv (nguoiPheDuyet),
  CONSTRAINT fk_ppd_xlcl FOREIGN KEY (maBienBanXuLy) REFERENCES bienbanxulychenhlech (maBienBanXuLy),
  CONSTRAINT fk_ppd_dnth FOREIGN KEY (maDeNghi) REFERENCES denghitieuhuy (maDeNghi),
  CONSTRAINT fk_ppd_bbhh FOREIGN KEY (maBienBanHangHong) REFERENCES bienbanxulyhanghong (maBienBan),
  CONSTRAINT fk_ppd_ycbs FOREIGN KEY (maYeuCauBoSung) REFERENCES yeucauxuatbosung (maYeuCau),
  CONSTRAINT fk_ppd_nv FOREIGN KEY (nguoiPheDuyet) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_ppd_loai CHECK (loaiPheDuyet IN ('Xử lý chênh lệch', 'Đề nghị tiêu hủy', 'Xử lý hàng hỏng', 'Xuất bổ sung')),
  CONSTRAINT chk_ppd_kq CHECK (ketQua IN ('Đồng ý', 'Từ chối')),
  CONSTRAINT chk_ppd_lt CHECK (lanTrinh >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO phieupheduyet (maPheDuyet, loaiPheDuyet, maBienBanXuLy, maDeNghi, maBienBanHangHong, maYeuCauBoSung, lanTrinh, ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi) VALUES
('PD000001', 'Xử lý chênh lệch', 'XL000002', NULL, NULL, NULL, 1, '2026-10-01 09:00:00', 'NV015', 'Đồng ý', NULL),
('PD000002', 'Xử lý chênh lệch', 'XL000003', NULL, NULL, NULL, 1, '2026-09-28 14:20:00', 'NV015', 'Từ chối', 'Yêu cầu đính kèm phiếu cân điện tử và chữ ký Nhóm kiểm kê'),
('PD000003', 'Đề nghị tiêu hủy', NULL, 'TH000001', NULL, NULL, 1, '2026-10-19 08:30:00', 'NV015', 'Đồng ý', NULL),
('PD000004', 'Xử lý hàng hỏng', NULL, NULL, 'BBHH_20261018_001', NULL, 1, '2026-10-19 08:35:00', 'NV015', 'Đồng ý', NULL);

-- BẢNG 40: phieuxuattieuhuy
CREATE TABLE phieuxuattieuhuy (
  maPhieuXuatTH VARCHAR(30) NOT NULL COMMENT 'PK: PXTHxxxxxx',
  maDeNghi VARCHAR(30) NOT NULL COMMENT 'FK -> denghitieuhuy(maDeNghi) UNIQUE (đề nghị ở trạng thái Đã duyệt)',
  ngayXuat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nguoiLap VARCHAR(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Nhân viên kho',
  tongSoLuong DECIMAL(12,2) NOT NULL,
  trangThai VARCHAR(50) NOT NULL DEFAULT 'Mới tạo' COMMENT 'Mới tạo | Hoàn tất | Đã hủy',
  PRIMARY KEY (maPhieuXuatTH),
  UNIQUE KEY uq_pxth_dn (maDeNghi),
  KEY fk_pxth_nv (nguoiLap),
  CONSTRAINT fk_pxth_dn FOREIGN KEY (maDeNghi) REFERENCES denghitieuhuy (maDeNghi),
  CONSTRAINT fk_pxth_nv FOREIGN KEY (nguoiLap) REFERENCES nhanvien (maNV),
  CONSTRAINT chk_pxth_sl CHECK (tongSoLuong > 0),
  CONSTRAINT chk_pxth_tt CHECK (trangThai IN ('Mới tạo', 'Hoàn tất', 'Đã hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO phieuxuattieuhuy (maPhieuXuatTH, maDeNghi, ngayXuat, nguoiLap, tongSoLuong, trangThai) VALUES
('PXTH000001', 'TH000001', '2026-10-20 14:00:00', 'NV005', 20.00, 'Mới tạo');

-- BẢNG 41: chitietphieuxuattieuhuy
CREATE TABLE chitietphieuxuattieuhuy (
  maChiTiet VARCHAR(30) NOT NULL COMMENT 'PK: CTTHxxxxxx',
  maPhieuXuatTH VARCHAR(30) NOT NULL,
  maLoNL VARCHAR(30) DEFAULT NULL,
  maLoTP VARCHAR(30) DEFAULT NULL,
  maViTri VARCHAR(20) NOT NULL,
  soLuongXuat DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (maChiTiet),
  KEY fk_ctth_pxth (maPhieuXuatTH),
  KEY fk_ctth_lonl (maLoNL),
  KEY fk_ctth_lotp (maLoTP),
  KEY fk_ctth_vitri (maViTri),
  CONSTRAINT fk_ctth_pxth FOREIGN KEY (maPhieuXuatTH) REFERENCES phieuxuattieuhuy (maPhieuXuatTH) ON DELETE CASCADE,
  CONSTRAINT fk_ctth_lonl FOREIGN KEY (maLoNL) REFERENCES longuyenlieu (maLoNL),
  CONSTRAINT fk_ctth_lotp FOREIGN KEY (maLoTP) REFERENCES lothanhpham (maLoTP),
  CONSTRAINT fk_ctth_vitri FOREIGN KEY (maViTri) REFERENCES vitrikho (maViTri),
  CONSTRAINT chk_ctth_xor CHECK ((maLoNL IS NOT NULL AND maLoTP IS NULL) OR (maLoNL IS NULL AND maLoTP IS NOT NULL)),
  CONSTRAINT chk_ctth_sl CHECK (soLuongXuat > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO chitietphieuxuattieuhuy (maChiTiet, maPhieuXuatTH, maLoNL, maLoTP, maViTri, soLuongXuat) VALUES
('CTTH000001', 'PXTH000001', 'LONL_20261001_002', NULL, 'A1-K02-T01', 20.00);


-- =====================================================================
-- PHẦN 8: 9 VIEWS BÁO CÁO, CẢNH BÁO, FEFO & PHÊ DUYỆT CHUẨN TUẦN 9
-- =====================================================================

-- VIEW 01: Báo cáo chênh lệch nhập kho nguyên liệu
CREATE OR REPLACE VIEW v_BaoCaoChenhLechNhapKhoNguyenLieu AS
SELECT
  pnk.maPNK, pnk.ngayNhapThucTe, pnk.maLenhDieuPhoi, k.tenKho,
  ld.maLoNL AS maLo, nl.tenNL, ld.soLuongPhanBo, pnk.slThucNhap,
  pnk.soLuongChenhLech, pnk.lyDoChenhLech, nv.hoTen AS nguoiLap
FROM phieunhapkho pnk
JOIN lenhdieuphoinhap ld ON pnk.maLenhDieuPhoi = ld.maLenhDieuPhoi
JOIN kho k ON ld.maKhoTiepNhan = k.maKho
JOIN longuyenlieu lo ON ld.maLoNL = lo.maLoNL
JOIN nguyenlieu nl ON lo.maNL = nl.maNL
JOIN nhanvien nv ON pnk.nguoiLap = nv.maNV
WHERE ld.maLoNL IS NOT NULL AND pnk.trangThai = 'Hoàn tất';

-- VIEW 02: Cảnh báo nguyên liệu tồn kho cận hạn
CREATE OR REPLACE VIEW v_NguyenLieuTonKhoCanHan AS
SELECT
  lo.maLoNL, nl.maNL, nl.tenNL, k.tenKho, tk.maViTri, tk.slTon,
  lo.ngaySanXuat, lo.hanSuDung,
  DATEDIFF(lo.hanSuDung, CURDATE()) AS soNgayConLai,
  CASE
    WHEN DATEDIFF(lo.hanSuDung, CURDATE()) < 15 THEN 'Khẩn cấp'
    WHEN DATEDIFF(lo.hanSuDung, CURDATE()) <= 30 THEN 'Cận hạn'
    ELSE 'An toàn'
  END AS mucDoCanhBao
FROM tonkho tk
JOIN longuyenlieu lo ON tk.maLoNL = lo.maLoNL
JOIN nguyenlieu nl ON lo.maNL = nl.maNL
JOIN vitrikho vt ON tk.maViTri = vt.maViTri
JOIN kho k ON vt.maKho = k.maKho
WHERE tk.maLoNL IS NOT NULL AND tk.slTon > 0;

-- VIEW 03: Gợi ý xuất kho theo nguyên tắc FEFO (Cả Nguyên liệu & Thành phẩm)
CREATE OR REPLACE VIEW v_GoiYXuatKhoFEFO AS
SELECT
  t.maMatHang, t.tenMatHang, t.loaiMatHang, t.maLo, t.hanSuDung,
  DATEDIFF(t.hanSuDung, CURDATE()) AS soNgayConLai,
  t.maKho, t.tenKho, t.maViTri, t.slTon, t.slDaGiuCho,
  (t.slTon - t.slDaGiuCho) AS slKhaDung,
  ROW_NUMBER() OVER (
    PARTITION BY t.loaiMatHang, t.maMatHang, t.maKho
    ORDER BY t.hanSuDung ASC, t.ngaySanXuat ASC, t.maLo ASC, t.maViTri ASC
  ) AS thuTuFEFO
FROM (
  SELECT
    nl.maNL AS maMatHang, nl.tenNL AS tenMatHang, 'Nguyên liệu' AS loaiMatHang,
    lo.maLoNL AS maLo, lo.ngaySanXuat, lo.hanSuDung,
    k.maKho, k.tenKho, tk.maViTri, tk.slTon, tk.soLuongTamGiu AS slDaGiuCho
  FROM tonkho tk
  JOIN longuyenlieu lo ON tk.maLoNL = lo.maLoNL
  JOIN nguyenlieu nl ON lo.maNL = nl.maNL
  JOIN vitrikho vt ON tk.maViTri = vt.maViTri
  JOIN kho k ON vt.maKho = k.maKho
  WHERE tk.maLoNL IS NOT NULL
    AND lo.trangThaiKiemDinh = 'Đạt'
    AND lo.trangThai IN ('Đã lưu kho', 'Đang xuất kho')
    AND lo.hanSuDung >= CURDATE()
    AND k.trangThai = 'Hoạt động'
    AND tk.trangThai <> 'Chờ hủy'
    AND (tk.slTon - tk.soLuongTamGiu) > 0
  UNION ALL
  SELECT
    tp.maTP AS maMatHang, tp.tenTP AS tenMatHang, 'Thành phẩm' AS loaiMatHang,
    lo.maLoTP AS maLo, lo.ngaySanXuat, lo.hanSuDung,
    k.maKho, k.tenKho, tk.maViTri, tk.slTon, tk.soLuongTamGiu AS slDaGiuCho
  FROM tonkho tk
  JOIN lothanhpham lo ON tk.maLoTP = lo.maLoTP
  JOIN thanhpham tp ON lo.maTP = tp.maTP
  JOIN vitrikho vt ON tk.maViTri = vt.maViTri
  JOIN kho k ON vt.maKho = k.maKho
  WHERE tk.maLoTP IS NOT NULL
    AND lo.trangThaiKiemDinh = 'Đạt'
    AND lo.trangThai IN ('Đã lưu kho', 'Đang xuất kho')
    AND lo.hanSuDung >= CURDATE()
    AND k.trangThai = 'Hoạt động'
    AND tk.trangThai <> 'Chờ hủy'
    AND (tk.slTon - tk.soLuongTamGiu) > 0
) t;

-- VIEW 04: Báo cáo chênh lệch nhập kho thành phẩm
CREATE OR REPLACE VIEW v_BaoCaoChenhLechNhapKho AS
SELECT
  pnk.maPNK, pnk.ngayNhapThucTe, pnk.maLenhDieuPhoi, k.tenKho,
  ld.maLoTP AS maLo, tp.tenTP, ld.soLuongPhanBo, pnk.slThucNhap,
  pnk.soLuongChenhLech, pnk.lyDoChenhLech, nv.hoTen AS nguoiLap
FROM phieunhapkho pnk
JOIN lenhdieuphoinhap ld ON pnk.maLenhDieuPhoi = ld.maLenhDieuPhoi
JOIN kho k ON ld.maKhoTiepNhan = k.maKho
JOIN lothanhpham lo ON ld.maLoTP = lo.maLoTP
JOIN thanhpham tp ON lo.maTP = tp.maTP
JOIN nhanvien nv ON pnk.nguoiLap = nv.maNV
WHERE ld.maLoTP IS NOT NULL AND pnk.trangThai = 'Hoàn tất';

-- VIEW 05: Cảnh báo thành phẩm tồn kho cận hạn
CREATE OR REPLACE VIEW v_ThanhPhamTonKhoCanHan AS
SELECT
  lo.maLoTP, tp.maTP, tp.tenTP, k.tenKho, tk.maViTri, tk.slTon,
  lo.ngaySanXuat, lo.hanSuDung,
  DATEDIFF(lo.hanSuDung, CURDATE()) AS soNgayConLai,
  CASE
    WHEN DATEDIFF(lo.hanSuDung, CURDATE()) < 15 THEN 'Khẩn cấp'
    WHEN DATEDIFF(lo.hanSuDung, CURDATE()) <= 30 THEN 'Cận hạn'
    ELSE 'An toàn'
  END AS mucDoCanhBao
FROM tonkho tk
JOIN lothanhpham lo ON tk.maLoTP = lo.maLoTP
JOIN thanhpham tp ON lo.maTP = tp.maTP
JOIN vitrikho vt ON tk.maViTri = vt.maViTri
JOIN kho k ON vt.maKho = k.maKho
WHERE tk.maLoTP IS NOT NULL AND tk.slTon > 0;

-- VIEW 06: Tình trạng sức chứa từng vị trí kệ kho
CREATE OR REPLACE VIEW v_TinhTrangSucChuaKeKho AS
SELECT
  k.maKho, k.tenKho, vt.maViTri, vt.day, vt.ke, vt.tang,
  vt.sucChuaKhaDung,
  COUNT(CASE WHEN tk.slTon > 0 THEN 1 END) AS soLoDangChua,
  COALESCE(SUM(tk.slTon), 0.00) AS tongSoLuongTon,
  vt.trangThaiSuDung, vt.trangThaiChuaHang
FROM vitrikho vt
JOIN kho k ON vt.maKho = k.maKho
LEFT JOIN tonkho tk ON vt.maViTri = tk.maViTri
GROUP BY k.maKho, k.tenKho, vt.maViTri, vt.day, vt.ke, vt.tang,
         vt.sucChuaKhaDung, vt.trangThaiSuDung, vt.trangThaiChuaHang;

-- VIEW 07: Danh sách 4 loại hồ sơ đang chờ Ban giám đốc phê duyệt
CREATE OR REPLACE VIEW vw_HoSoChoPheDuyet AS
SELECT 'Xử lý chênh lệch' AS loaiHoSo, bb.maBienBanXuLy AS maHoSo, bb.ngayXuLy AS ngayLap,
       bb.nguoiLap AS maNguoiLap, nv.hoTen AS hoTenNguoiLap, bb.lanTrinh,
       bb.nguyenNhan AS noiDung, CAST(NULL AS DECIMAL(12,2)) AS soLuongDeNghi
FROM bienbanxulychenhlech bb
JOIN nhanvien nv ON bb.nguoiLap = nv.maNV
WHERE bb.trangThai = 'Chờ duyệt'
UNION ALL
SELECT 'Đề nghị tiêu hủy' AS loaiHoSo, dn.maDeNghi AS maHoSo, dn.ngayDeNghi AS ngayLap,
       dn.nguoiDeNghi AS maNguoiLap, nv.hoTen AS hoTenNguoiLap, dn.lanTrinh,
       dn.lyDo AS noiDung, dn.soLuong AS soLuongDeNghi
FROM denghitieuhuy dn
JOIN nhanvien nv ON dn.nguoiDeNghi = nv.maNV
WHERE dn.trangThai = 'Chờ duyệt'
UNION ALL
SELECT 'Xử lý hàng hỏng' AS loaiHoSo, hh.maBienBan AS maHoSo, hh.ngayLap,
       hh.nguoiLap AS maNguoiLap, nv.hoTen AS hoTenNguoiLap, 1 AS lanTrinh,
       hh.lyDo AS noiDung, hh.soLuongXuLy AS soLuongDeNghi
FROM bienbanxulyhanghong hh
JOIN nhanvien nv ON hh.nguoiLap = nv.maNV
WHERE hh.trangThai = 'Chờ duyệt'
UNION ALL
SELECT 'Xuất bổ sung' AS loaiHoSo, bs.maYeuCau AS maHoSo, CAST(bs.ngayYeuCau AS DATETIME) AS ngayLap,
       bs.nguoiYeuCau AS maNguoiLap, nv.hoTen AS hoTenNguoiLap, 1 AS lanTrinh,
       bs.lyDoYeuCau AS noiDung, bs.soLuongXuatBoSung AS soLuongDeNghi
FROM yeucauxuatbosung bs
JOIN nhanvien nv ON bs.nguoiYeuCau = nv.maNV
WHERE bs.trangThai = 'Chờ duyệt';

-- VIEW 08: Kết quả kiểm định chất lượng chi tiết theo từng tiêu chí
CREATE OR REPLACE VIEW vw_KetQuaKiemDinhChiTiet AS
SELECT
  bb.maBienBan, bb.loaiKiemDinh, COALESCE(bb.maLoNL, bb.maLoTP) AS maLo,
  bb.ngayKiemDinh, ct.maTieuChi, tc.tenTieuChi AS tenTieuChiChot,
  tc.quyChuan AS quyChuanChot, ct.giaTriDoThucTe, ct.danhGia AS ketQuaTieuChi,
  bb.ketQuaTongThe, bb.trangThaiBienBan
FROM bienbankiemdinh bb
JOIN chitietkiemdinh ct ON bb.maBienBan = ct.maBienBan
JOIN tieuchikiemdinh tc ON ct.maTieuChi = tc.maTieuChi;

-- VIEW 09: Lịch sử phê duyệt tổng hợp của Ban giám đốc
CREATE OR REPLACE VIEW vw_LichSuPheDuyet AS
SELECT
  pd.maPheDuyet, pd.loaiPheDuyet,
  COALESCE(pd.maBienBanXuLy, pd.maDeNghi, pd.maBienBanHangHong, pd.maYeuCauBoSung) AS maHoSo,
  pd.lanTrinh, pd.ngayPheDuyet, pd.nguoiPheDuyet, nv.hoTen AS hoTenNguoiDuyet,
  pd.ketQua, pd.lyDoTuChoi
FROM phieupheduyet pd
JOIN nhanvien nv ON pd.nguoiPheDuyet = nv.maNV;



-- =====================================================================
-- SCRIPT BỔ SUNG DỮ LIỆU TEST ĐẦY ĐỦ 6 MODULE (BASIC + EXCEPTION FLOWS)
-- Chạy ngay sau khi import file quanlykho_vuotqua.sql (42 bảng (gồm bảng chitietphieunhap))
-- Mốc thời gian test: Cuối tháng 11/2026 (có sẵn dữ liệu Tháng 09, 10, 11)
-- =====================================================================

-- ---------------------------------------------------------------------
-- 1. MODULE 3 & 5: Tài khoản Chờ kích hoạt, Kho Bảo trì, Kệ Khóa
-- ---------------------------------------------------------------------
INSERT INTO nhanvien (maNV, hoTen, vaiTro, soDienThoai, email, maKho) VALUES
('NV017', 'Ngô Quốc Bảo', 'VT03', '0909999007', 'bao.kho@kho.vn', 'KHO_NVL_03');

INSERT INTO taikhoan (maTaiKhoan, maNV, maVaiTro, tenDangNhap, matKhau, ngayTao, trangThai) VALUES
('TK017', 'NV017', 'VT03', 'bao_kho', '123456', '2026-11-25 08:00:00', 'Chờ kích hoạt');

INSERT INTO kho (maKho, tenKho, loaiKho, dieuKienBaoQuan, diaChi, sucChuaToiDa, sucChuaHienTai, trangThai) VALUES
('KHO_NVL_04', 'Kho Nguyên Liệu Khô 3 (Bảo trì)', 'Kho NVL', 'Kho khô', 'Khu A4 - Đang bảo trì hệ thống hút ẩm', 5000, 0, 'Ngừng hoạt động');

INSERT INTO vitrikho (maViTri, maKho, day, ke, tang, sucChuaKhaDung, trangThaiSuDung, trangThaiChuaHang) VALUES
('M1-K01-T03', 'KHO_NVL_03', 'M1', 'K01', 'T03', 1000, 'Trống', 'Khóa');

-- ---------------------------------------------------------------------
-- 2. MODULE 1: Lô Kho mát (dưới Min-stock), Lô Kho mát chờ điều phối,
--    Lô NL đã hết hạn (< 2026-11-28) & PNK nguyên liệu có hao hụt (Tháng 09)
-- ---------------------------------------------------------------------
-- 2.1. Socola NL007 (Kho mát): Tồn 60kg < 100kg Min-stock (test cảnh báo thiếu) + 1 lô Đạt chờ điều phối Kho mát
INSERT INTO longuyenlieu (maLoNL, maNL, maNCC, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LONL_20260915_001', 'NL007', 'NCC05', '2026-09-10', '2027-03-10', 60.00, 60.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261120_001', 'NL007', 'NCC05', '2026-11-15', '2027-05-15', 200.00, 0.00, 'Đạt', 'Chờ điều phối');

INSERT INTO tonkho (maTonKho, maLoNL, maLoTP, maViTri, slTon, soLuongTamGiu, ngayCapNhat, trangThai) VALUES
('TK_20261101_034', 'LONL_20260915_001', NULL, 'M1-K01-T01', 60.00, 0.00, '2026-11-01 09:00:00', 'Khả dụng');

UPDATE nguyenlieu SET soLuongTon = 60.00 WHERE maNL = 'NL007';
UPDATE vitrikho SET trangThaiSuDung = 'Đang chứa' WHERE maViTri = 'M1-K01-T01';

-- 2.2. Men khô NL009 (Kho mát): Lô ĐÃ HẾT HẠN 2026-11-15 (test FEFO loại trừ + Đề nghị tiêu hủy đã duyệt)
INSERT INTO longuyenlieu (maLoNL, maNL, maNCC, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LONL_20260801_099', 'NL009', 'NCC06', '2026-08-01', '2026-11-15', 30.00, 30.00, 'Đạt', 'Đã lưu kho');

INSERT INTO tonkho (maTonKho, maLoNL, maLoTP, maViTri, slTon, soLuongTamGiu, ngayCapNhat, trangThai) VALUES
('TK_20261101_035', 'LONL_20260801_099', NULL, 'M1-K01-T02', 30.00, 30.00, '2026-11-16 08:00:00', 'Chờ hủy');

UPDATE nguyenlieu SET soLuongTon = 30.00 WHERE maNL = 'NL009';
UPDATE vitrikho SET trangThaiSuDung = 'Đang chứa' WHERE maViTri = 'M1-K01-T02';
UPDATE kho SET sucChuaHienTai = 90 WHERE maKho = 'KHO_NVL_03';

-- 2.3. Phiếu nhập kho nguyên liệu Tháng 09 CÓ HAO HỤT (để v_BaoCaoChenhLechNhapKhoNguyenLieu có dữ liệu)
INSERT INTO lenhdieuphoinhap (maLenhDieuPhoi, maPhieuYeuCau, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai) VALUES
('LDPN_20260920_001', 'PYCN_20261021_001', 'LONL_20261001_002', NULL, 'KHO_NVL_01', 1520.00, '2026-09-20 08:30:00', 'NV004', 'Điều phối nhập bột mì số 8 kỳ tháng 09', 'Đã nhập kho');

INSERT INTO phieunhapkho (maPNK, maLenhDieuPhoi, maViTri, ngayNhapThucTe, nguoiLap, slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai) VALUES
('PNK_20260920_001', 'LDPN_20260920_001', 'A1-K02-T01', '2026-09-20 10:15:00', 'NV005', 1500.00, 20.00, 'Rách 1 bao PP 20kg khi hạ container xuống cửa kho', 'Đã ký xác nhận hao hụt với tài xế NCC01', 'Hoàn tất');

-- ---------------------------------------------------------------------
-- 3. MODULE 3: TP dưới Min-stock (Tháng 11), Lô TP quá hạn,
--    Lô TP Không đạt có Lệnh chờ nhập vào Kho Hàng Lỗi
-- ---------------------------------------------------------------------
-- 3.1. TP005 Cosy Mè: Tồn 120 < 250 Min-stock + PNK Tháng 11
INSERT INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LOTP_20261105_001', 'TP005', 'KHSX2026101002', '2026-11-05', '2027-05-05', 120.00, 120.00, 'Đạt', 'Đã lưu kho');

INSERT INTO tonkho (maTonKho, maLoNL, maLoTP, maViTri, slTon, soLuongTamGiu, ngayCapNhat, trangThai) VALUES
('TK_20261105_036', NULL, 'LOTP_20261105_001', 'C1-K01-T02', 120.00, 0.00, '2026-11-05 15:30:00', 'Khả dụng');

UPDATE thanhpham SET soLuongTon = 120.00 WHERE maTP = 'TP005';
UPDATE vitrikho SET trangThaiSuDung = 'Đang chứa' WHERE maViTri = 'C1-K01-T02';
UPDATE kho SET sucChuaHienTai = 820 WHERE maKho = 'KHO_TP_02';

INSERT INTO lenhdieuphoinhap (maLenhDieuPhoi, maPhieuYeuCau, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai) VALUES
('LDPN_20261105_001', 'PYCN_20261026_001', NULL, 'LOTP_20261105_001', 'KHO_TP_02', 120.00, '2026-11-05 14:00:00', 'NV003', 'Nhập mẻ bánh Cosy Mè tháng 11 vào Kho TP 02', 'Đã nhập kho');

INSERT INTO phieunhapkho (maPNK, maLenhDieuPhoi, maViTri, ngayNhapThucTe, nguoiLap, slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai) VALUES
('PNK_20261105_001', 'LDPN_20261105_001', 'C1-K01-T02', '2026-11-05 15:30:00', 'NV012', 120.00, 0.00, NULL, 'Nhập đủ 100%, màng co nguyên vẹn', 'Hoàn tất');

-- 3.2. Lô TP Không đạt đã có lệnh chờ nhập vào Kho Hàng Lỗi KHO_LOI_01
INSERT INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LOTP_20261118_099', 'TP003', 'KHSX2026100101', '2026-11-18', '2027-05-18', 40.00, 0.00, 'Không đạt', 'Chờ nhập kho');

INSERT INTO lenhdieuphoinhap (maLenhDieuPhoi, maPhieuYeuCau, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai) VALUES
('LDPN_20261119_001', 'PYCN_20261025_001', NULL, 'LOTP_20261118_099', 'KHO_LOI_01', 40.00, '2026-11-19 09:00:00', 'NV003', 'Lô hộp thiếc 681g không đạt độ kín khí - nhập Kho Hàng Lỗi cách ly', 'Chờ nhập kho');

-- 3.3. Lô TP hết hạn: 1 lô đã tiêu hủy xong (lịch sử), 1 lô quá hạn còn tồn trên kệ (test FEFO loại trừ & lập ĐNTH mới)
INSERT INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LOTP_20260815_099', 'TP011', 'KHSX2026102004', '2026-08-15', '2026-11-10', 25.00, 0.00, 'Đạt', 'Đã xuất hết'),
('LOTP_20260820_098', 'TP011', 'KHSX2026102004', '2026-08-20', '2026-11-22', 30.00, 30.00, 'Đạt', 'Đã lưu kho');

INSERT INTO tonkho (maTonKho, maLoNL, maLoTP, maViTri, slTon, soLuongTamGiu, ngayCapNhat, trangThai) VALUES
('TK_20261112_037', NULL, 'LOTP_20260815_099', 'X1-K01-T02', 0.00, 0.00, '2026-11-15 16:00:00', 'Khả dụng'),
('TK_20261122_038', NULL, 'LOTP_20260820_098', 'X1-K01-T02', 30.00, 0.00, '2026-11-22 08:30:00', 'Khả dụng');

UPDATE thanhpham SET soLuongTon = 30.00 WHERE maTP = 'TP011';
UPDATE vitrikho SET trangThaiSuDung = 'Đang chứa' WHERE maViTri = 'X1-K01-T02';
UPDATE kho SET sucChuaHienTai = 45 WHERE maKho = 'KHO_LOI_01';

-- ---------------------------------------------------------------------
-- 4. MODULE 2 & 4: PYCX vượt tồn (Exception Flow FEFO), PXK TP xuất đủ
--    Tháng 11 & Yêu cầu xuất bổ sung đủ 3 trạng thái + NULL maPXKGoc
-- ---------------------------------------------------------------------
-- 4.1. Hai phiếu yêu cầu vượt quá tồn khả dụng để test chặn điều phối FEFO
INSERT INTO phieuyeucauxuat (maPhieuYeuCau, loaiYeuCau, maKeHoach, xuongYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai) VALUES
('PYCX_20261125_001', 'Xuất nguyên liệu', 'KHSX2026100101', 'Phân xưởng nướng bánh số 1', '2026-11-25', 'Quản đốc Nguyễn Văn Hùng', 'Yêu cầu 9.000kg bột mì số 8 cho dây chuyền nướng tăng ca', 9000.00, 'Chờ điều phối'),
('PYCX_20261125_002', 'Xuất thành phẩm', NULL, 'Hệ thống AEON Mall Bình Tân', '2026-11-25', 'Phòng Kinh Doanh', 'Đơn hàng 5.000 hộp Danisa 454g cho hệ thống AEON Mall Bình Tân', 5000.00, 'Chờ điều phối');

INSERT INTO chitietyeucauxuat (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh) VALUES
('CTYCX000013', 'PYCX_20261125_001', 'NL001', NULL, 9000.00, 'Kg'),
('CTYCX000014', 'PYCX_20261125_002', NULL, 'TP002', 5000.00, 'Hộp');

-- 4.2. Đơn xuất thành phẩm Tháng 11 hoàn tất đủ 100% (cho báo cáo & danh sách PXK)
INSERT INTO phieuyeucauxuat (maPhieuYeuCau, loaiYeuCau, maKeHoach, xuongYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai) VALUES
('PYCX_20261110_001', 'Xuất thành phẩm', NULL, 'Siêu thị Lotte Mart Quận 7', '2026-11-10', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn định kỳ tuần 46 - Cosy Marie 300g', 300.00, 'Hoàn tất');

INSERT INTO chitietyeucauxuat (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh) VALUES
('CTYCX000015', 'PYCX_20261110_001', NULL, 'TP004', 300.00, 'Gói');

INSERT INTO lenhdieuphoixuat (maLenh, maPhieuYeuCau, maKho, ngayDieuPhoi, nguoiDieuPhoi, trangThai) VALUES
('LDPX_20261110_001', 'PYCX_20261110_001', 'KHO_TP_01', '2026-11-10 08:30:00', 'NV003', 'Hoàn tất xuất kho');

INSERT INTO chitietdieuphoixuat (maChiTiet, maLenh, maLoNL, maLoTP, maViTri, soLuongPhanBo) VALUES
('CTDPX000007', 'LDPX_20261110_001', NULL, 'LOTP_20261004_001', 'B2-K01-T01', 300.00);

INSERT INTO phieuxuatkho (maPXK, maLenh, maKho, donViNhan, ngayXuat, nguoiLap, tongSoLuong, lyDoChenhLech, trangThai) VALUES
('PXK_20261110_001', 'LDPX_20261110_001', 'KHO_TP_01', 'Siêu thị Lotte Mart Quận 7', '2026-11-10 10:00:00', 'NV006', 300.00, NULL, 'Hoàn tất');

INSERT INTO chitietphieuxuat (maChiTiet, maPXK, maLoNL, maLoTP, maViTri, soLuongDuKien, soLuongThucXuat, soLuongPhanBo, lyDoChenhLech) VALUES
('CTPX_00004', 'PXK_20261110_001', NULL, 'LOTP_20261004_001', 'B2-K01-T01', 300.00, 300.00, 300.00, NULL);

-- 4.3. Yêu cầu xuất bổ sung từ Excel UC 1.1: đủ trạng thái Đã duyệt (NULL maPXKGoc) & Từ chối
INSERT INTO yeucauxuatbosung (maYeuCau, maPXKGoc, ngayYeuCau, nguoiYeuCau, soLuongXuatBoSung, lyDoYeuCau, minhChung, trangThai) VALUES
('YCBS_20261112_001', NULL, '2026-11-12', 'NV004', 50.00, 'Xuất bổ sung 50 hộp mẫu hội chợ thương mại', 'PhieuDeNghi_HoiCho_20261112.pdf', 'Đã duyệt'),
('YCBS_20261115_001', 'PXK_20261026_002', '2026-11-15', 'NV003', 100.00, 'Đề nghị xuất bù 100 hộp cho đơn hàng giao thiếu', 'PhieuDeNghi_XuatBu_20261115.pdf', 'Từ chối');

INSERT INTO phieupheduyet (maPheDuyet, loaiPheDuyet, maBienBanXuLy, maDeNghi, maBienBanHangHong, maYeuCauBoSung, lanTrinh, ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi) VALUES
('PD000005', 'Xuất bổ sung', NULL, NULL, NULL, 'YCBS_20261112_001', 1, '2026-11-12 15:00:00', 'NV015', 'Đồng ý', NULL),
('PD000006', 'Xuất bổ sung', NULL, NULL, NULL, 'YCBS_20261115_001', 1, '2026-11-15 16:30:00', 'NV015', 'Từ chối', 'Số lượng đề nghị 100 hộp vượt xa biên bản thiếu hàng thực tế (5 hộp)');

-- ---------------------------------------------------------------------
-- 5. MODULE 5: Đợt kiểm kê Mới tạo & Dòng kiểm kê LỆCH THỪA (+10)
-- ---------------------------------------------------------------------
INSERT INTO dotkiemke (maDotKiemKe, tenDotKiemKe, ngayBatDau, ngayKetThuc, nguoiBanHanh, trangThai) VALUES
('KK_2026_T11_ALL', 'Kiểm kê định kỳ toàn nhà máy cuối Tháng 11/2026', '2026-11-28', '2026-11-30', 'NV015', 'Mới tạo');

INSERT INTO chitietkiemke (maChiTiet, maBienBan, maLoNL, maLoTP, maViTri, soLuongTheoSoSach, soLuongThucTe, soLuongChenhLech, tinhTrang) VALUES
('CTKK_20261026_006', 'BBKK_20261025_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 800.00, 810.00, 10.00, 'Thừa 10 thanh Oreo Vani do ca trước nhập sót lên hệ thống');

-- ---------------------------------------------------------------------
-- 6. MODULE 6: 100% TIÊU CHÍ QC (NL001->NL015 & TP001->TP013),
--    BBKĐ Nháp, XLCL Nháp, ĐNTH Đã duyệt & PXTH Hoàn tất
-- ---------------------------------------------------------------------
-- 6.1. Gộp đủ 100% tiêu chí nguyên liệu (NL001 -> NL015) & thành phẩm (TP002 -> TP013)
--      (Giữ nguyên TC000001..TC000012 đang liên kết chitietkiemdinh)
INSERT INTO tieuchikiemdinh (maTieuChi, tenTieuChi, quyChuan, maNL, maTP, batBuoc, trangThai) VALUES
('TC000013', 'Độ mịn bột mì số 8', 'Bột có độ mịn đồng đều, không lẫn hạt cứng hoặc tạp chất', 'NL001', NULL, 1, 1),
('TC000014', 'Mùi đặc trưng bột mì số 8', 'Mùi bột mì tự nhiên, không có mùi chua, mốc hoặc mùi lạ', 'NL001', NULL, 1, 1),
('TC000015', 'Tình trạng bao bì bột mì số 8', 'Bao bì nguyên vẹn, không rách, không ẩm ướt, thông tin lô rõ ràng', 'NL001', NULL, 1, 1),

('TC000016', 'Độ ẩm bột mì số 11', 'Theo tiêu chuẩn công bố của nhà cung cấp; bột khô, tơi, không vón cục bất thường', 'NL002', NULL, 1, 1),
('TC000017', 'Chỉ số Gluten ướt bột mì số 11', 'Đối chiếu chỉ tiêu Gluten với tài liệu kỹ thuật của nhà cung cấp', 'NL002', NULL, 1, 1),
('TC000018', 'Cảm quan bột mì số 11', 'Màu sắc đặc trưng, không sâu mọt, không tạp chất và không có mùi lạ', 'NL002', NULL, 1, 1),

('TC000019', 'Màu sắc bơ lạt', 'Màu vàng nhạt đồng đều, không có đốm màu hoặc dấu hiệu biến chất', 'NL003', NULL, 1, 1),
('TC000020', 'Mùi vị bơ lạt', 'Mùi thơm bơ sữa tự nhiên, không có mùi ôi hoặc mùi lạ', 'NL003', NULL, 1, 1),
('TC000021', 'Tình trạng bao bì bơ lạt', 'Bao bì kín, không rách, không rò rỉ và không có dấu hiệu tan chảy bất thường', 'NL003', NULL, 1, 1),

('TC000022', 'Màu sắc tinh thể đường', 'Tinh thể trắng sáng, không lẫn tạp chất hoặc có màu bất thường', 'NL004', NULL, 1, 1),
('TC000023', 'Độ khô đường tinh luyện', 'Đường khô, tơi, không ẩm ướt hoặc vón cục bất thường', 'NL004', NULL, 1, 1),
('TC000024', 'Tình trạng bao bì đường', 'Bao bì nguyên vẹn, khô ráo, không rách hoặc nhiễm bẩn', 'NL004', NULL, 1, 1),

('TC000025', 'Độ ẩm sữa bột', 'Theo tiêu chuẩn công bố của nhà cung cấp; bột khô, không vón cục bất thường', 'NL005', NULL, 1, 1),
('TC000026', 'Khả năng hòa tan sữa bột', 'Bột hòa tan theo hướng dẫn nhà cung cấp, không có cặn hoặc vón cục bất thường', 'NL005', NULL, 1, 1),
('TC000027', 'Màu sắc và mùi sữa bột', 'Màu kem tự nhiên, mùi sữa đặc trưng, không có mùi lạ', 'NL005', NULL, 1, 1),

('TC000028', 'Tình trạng vỏ trứng', 'Vỏ trứng sạch, không nứt, không vỡ và không có dấu hiệu rò rỉ', 'NL006', NULL, 1, 1),
('TC000029', 'Mùi trứng gà', 'Không có mùi ôi, thối hoặc mùi lạ khi kiểm tra theo quy trình', 'NL006', NULL, 1, 1),
('TC000030', 'Tình trạng bảo quản trứng', 'Trứng được bảo quản trong điều kiện nhiệt độ phù hợp, không có dấu hiệu hư hỏng', 'NL006', NULL, 1, 1),

('TC000031', 'Màu sắc socola chip', 'Màu nâu đen đồng đều, không có dấu hiệu biến màu bất thường', 'NL007', NULL, 1, 1),
('TC000032', 'Trạng thái hạt socola chip', 'Hạt tương đối đồng đều, không chảy dính hoặc vón cục bất thường', 'NL007', NULL, 1, 1),
('TC000033', 'Mùi socola chip', 'Mùi socola đặc trưng, không có mùi lạ hoặc mùi ôi', 'NL007', NULL, 1, 1),

('TC000034', 'Cảm quan bột nở', 'Bột khô tơi, màu sắc đồng đều, không có tạp chất hoặc vón cục bất thường', 'NL008', NULL, 1, 1),
('TC000035', 'Độ khô bột nở', 'Không ẩm ướt, không có dấu hiệu hút ẩm hoặc biến chất', 'NL008', NULL, 1, 1),
('TC000036', 'Tình trạng bao bì bột nở', 'Bao bì nguyên vẹn, thông tin lô và hạn sử dụng đọc được', 'NL008', NULL, 1, 1),

('TC000037', 'Cảm quan men khô', 'Hạt men khô, màu sắc đặc trưng, không vón cục và không có mùi lạ', 'NL009', NULL, 1, 1),
('TC000038', 'Độ khô và tình trạng men', 'Men không ẩm ướt, bao bì kín và không rách vỡ', 'NL009', NULL, 1, 1),
('TC000039', 'Hoạt lực men', 'Đối chiếu kết quả hoạt lực với tài liệu kỹ thuật của nhà cung cấp', 'NL009', NULL, 1, 1),

('TC000040', 'Màu sắc hương vani', 'Màu sắc đồng nhất theo mẫu chuẩn hoặc tài liệu nhà cung cấp', 'NL010', NULL, 1, 1),
('TC000041', 'Mùi hương vani', 'Mùi vani đặc trưng, không có mùi lạ', 'NL010', NULL, 1, 1),
('TC000042', 'Tình trạng bao bì hương vani', 'Bao bì kín, không rò rỉ, dung dịch không có dấu hiệu biến đổi bất thường', 'NL010', NULL, 1, 1),

('TC000043', 'Độ ẩm bột dừa', 'Theo tiêu chuẩn công bố của nhà cung cấp; bột khô, không ẩm mốc', 'NL011', NULL, 1, 1),
('TC000044', 'Màu sắc bột dừa', 'Màu trắng ngà đến trắng sữa tự nhiên, không có đốm mốc', 'NL011', NULL, 1, 1),
('TC000045', 'Mùi bột dừa', 'Mùi dừa đặc trưng, không có mùi chua, mốc hoặc mùi lạ', 'NL011', NULL, 1, 1),

('TC000046', 'Cảm quan tinh thể muối', 'Tinh thể khô, tương đối đồng đều, không lẫn tạp chất', 'NL012', NULL, 1, 1),
('TC000047', 'Độ khô muối', 'Muối khô, không vón cục do ẩm bất thường', 'NL012', NULL, 1, 1),
('TC000048', 'Hàm lượng I-ốt', 'Đối chiếu hàm lượng I-ốt với tiêu chuẩn công bố hoặc COA của nhà cung cấp', 'NL012', NULL, 1, 1),

('TC000049', 'Màu sắc hạt mè', 'Hạt có màu trắng ngà tự nhiên, tương đối đồng đều', 'NL013', NULL, 1, 1),
('TC000050', 'Độ sạch và tạp chất hạt mè', 'Không lẫn sỏi, cát, vỏ hạt và tạp chất lạ bất thường', 'NL013', NULL, 1, 1),
('TC000051', 'Mùi hạt mè rang', 'Mùi thơm đặc trưng, không có mùi mốc, ôi dầu hoặc mùi lạ', 'NL013', NULL, 1, 1),

('TC000052', 'Màu sắc bột ca cao', 'Màu nâu đặc trưng, đồng đều, không có dấu hiệu ẩm mốc', 'NL014', NULL, 1, 1),
('TC000053', 'Độ ẩm và trạng thái bột ca cao', 'Bột khô, tơi, không vón cục bất thường', 'NL014', NULL, 1, 1),
('TC000054', 'Mùi bột ca cao', 'Mùi ca cao đặc trưng, không có mùi chua, mốc hoặc mùi lạ', 'NL014', NULL, 1, 1),

('TC000055', 'Cảm quan bánh quy bơ Danisa 454g', 'Bánh nướng vàng đều, giòn xốp, thơm bơ sữa tự nhiên, không cháy cạnh', NULL, 'TP002', 1, 1),
('TC000056', 'Độ ẩm bánh quy bơ 454g', 'Độ ẩm bánh <= 3.5% sau khi làm nguội hoàn toàn', NULL, 'TP002', 1, 1),
('TC000057', 'Độ kín & ngoại quan hộp thiếc 454g', 'Hộp thiếc không móp méo, màng co kín, in rõ NSX/HSD và số lô', NULL, 'TP002', 1, 1),

('TC000058', 'Cảm quan bánh quy bơ đại hộp 681g', 'Bánh nguyên vẹn trong khay giấy, màu vàng đặc trưng, không vỡ vụn > 3%', NULL, 'TP003', 1, 1),
('TC000059', 'Độ ẩm bánh quy bơ 681g', 'Độ ẩm bánh <= 3.5%, cấu trúc xốp giòn đồng nhất', NULL, 'TP003', 1, 1),
('TC000060', 'Độ kín mép & niêm phong hộp thiếc 681g', 'Nắp hộp kín khí, băng niêm phong nguyên vẹn, không rỉ sét/móp méo', NULL, 'TP003', 1, 1),

('TC000061', 'Cảm quan bánh quy Cosy Marie 300g', 'Bánh tròn đều, vàng nhạt đặc trưng, giòn xốp, vị ngọt dịu', NULL, 'TP004', 1, 1),
('TC000062', 'Độ ẩm & độ giòn bánh Cosy Marie', 'Độ ẩm <= 4.0%, bánh không ỉu mềm hay gãy vụn bất thường', NULL, 'TP004', 1, 1),
('TC000063', 'Độ kín đường hàn gói bánh 300g', 'Bao bì hàn kín khí, không phồng xì, đúng định lượng 300g', NULL, 'TP004', 1, 1),

('TC000064', 'Cảm quan bánh quy Cosy Mè 250g', 'Hạt mè phân bố đều trên bề mặt, thơm mùi mè rang, không cháy khét', NULL, 'TP005', 1, 1),
('TC000065', 'Độ ẩm bánh quy Cosy Mè', 'Độ ẩm <= 4.0%, không có mùi ôi dầu của hạt mè', NULL, 'TP005', 1, 1),
('TC000066', 'Độ kín bao bì & nhãn mác 250g', 'Gói nguyên vẹn, hàn kín đều, thông tin lô/NSX/HSD rõ nét', NULL, 'TP005', 1, 1),

('TC000067', 'Độ ổn định nhân kem Oreo Vani 133g', 'Lớp kem vani bám chắc giữa 2 vỏ bánh, không chảy lệch hay tách lớp', NULL, 'TP006', 1, 1),
('TC000068', 'Độ kín màng gói thanh Oreo 133g', 'Màng gói hàn kín khí, không rách hở, đúng trọng lượng 133g', NULL, 'TP006', 1, 1),

('TC000069', 'Cảm quan bánh quy kem Socola Oreo 256.5g', 'Vỏ socola giòn đắng nhẹ, nhân kem socola mịn thơm đặc trưng', NULL, 'TP007', 1, 1),
('TC000070', 'Độ ẩm & kết cấu bánh Oreo 256.5g', 'Độ ẩm vỏ <= 3.5%, nhân kem không chảy mềm biến dạng', NULL, 'TP007', 1, 1),
('TC000071', 'Ngoại quan hộp giấy & gói nhỏ bên trong', 'Hộp giấy cứng cáp không móp rách, các gói nhỏ bên trong hàn kín', NULL, 'TP007', 1, 1),

('TC000072', 'Cảm quan bánh cracker AFC Lúa mì 200g', 'Bánh vuông vức, phồng xốp nhẹ, vị mặn ngọt hài hòa, thơm lúa mì', NULL, 'TP008', 1, 1),
('TC000073', 'Độ ẩm bánh cracker AFC Lúa mì', 'Độ ẩm <= 3.5%, bánh giòn tan, tỷ lệ vỡ vụn <= 2%', NULL, 'TP008', 1, 1),
('TC000074', 'Quy cách đóng hộp & gói lẻ AFC 200g', 'Hộp nguyên vẹn, đủ số lượng gói lẻ bên trong, hàn kín khí', NULL, 'TP008', 1, 1),

('TC000075', 'Cảm quan bánh cracker AFC Tảo biển 200g', 'Màu vàng xanh tảo biển tự nhiên, thơm nhẹ mùi rong biển, không tanh', NULL, 'TP009', 1, 1),
('TC000076', 'Độ ẩm bánh cracker Tảo biển', 'Độ ẩm <= 3.5%, không ỉu mềm, không mùi dầu cũ', NULL, 'TP009', 1, 1),
('TC000077', 'Độ kín màng co & hộp giấy AFC 200g', 'Màng co bọc kín, hộp không rách ướt, in rõ NSX/HSD', NULL, 'TP009', 1, 1),

('TC000078', 'Cảm quan bánh quy dừa nướng 180g', 'Thơm béo đặc trưng dừa nướng Bến Tre, bánh giòn đều, không khét', NULL, 'TP010', 1, 1),
('TC000079', 'Độ ẩm & mùi vị bánh quy dừa', 'Độ ẩm <= 3.5%, không có mùi hôi dầu của dừa sấy', NULL, 'TP010', 1, 1),
('TC000080', 'Độ kín bao bì gói 180g', 'Gói kín khí, không thủng rách, đủ định lượng 180g', NULL, 'TP010', 1, 1),

('TC000081', 'Cảm quan bánh quy gừng quế Noel 220g', 'Màu nâu ấm đồng đều, thơm đặc trưng gừng quế, cấu trúc giòn chắc', NULL, 'TP011', 1, 1),
('TC000082', 'Độ ẩm bánh quy gừng quế', 'Độ ẩm <= 4.0%, không biến mùi gia vị', NULL, 'TP011', 1, 1),
('TC000083', 'Ngoại quan hộp quà Noel 220g', 'Hộp in sắc nét không trầy xước, khay bên trong nguyên vẹn', NULL, 'TP011', 1, 1),

('TC000084', 'Cảm quan bánh quy Choreo chip socola 150g', 'Hạt chip socola phân bố đều trên bánh, không chảy lem, bánh giòn xốp', NULL, 'TP012', 1, 1),
('TC000085', 'Độ ẩm bánh Choreo chip socola', 'Độ ẩm <= 3.5%, bảo quản mát không bị chảy socola', NULL, 'TP012', 1, 1),
('TC000086', 'Độ kín bao bì & hộp 150g', 'Hộp và túi lót trong kín khí, đúng định lượng 150g', NULL, 'TP012', 1, 1),

('TC000087', 'Cảm quan & bao bì bánh quy Hạt Điều 250g', 'Bánh thơm bơ hạt điều, giòn đều, hộp nguyên vẹn đạt chuẩn thử nghiệm', NULL, 'TP013', 1, 1),
('TC000088', 'Màu sắc & độ trong hương bơ tổng hợp', 'Dung dịch đồng nhất, không lắng cặn hoặc tách lớp', 'NL015', NULL, 1, 1),
('TC000089', 'Mùi & bao bì hương bơ tổng hợp', 'Can nhựa kín, không rò rỉ, mùi đúng mẫu lưu chuẩn', 'NL015', NULL, 1, 1);

-- 6.4. Đề nghị tiêu hủy ĐÃ DUYỆT chưa lập PXTH (test UC 6.6 tạo phiếu xuất tiêu hủy mới)
--      & 1 Đề nghị ĐÃ TIÊU HỦY + PXTH Hoàn tất (test màn hình lịch sử)
INSERT INTO denghitieuhuy (maDeNghi, ngayDeNghi, nguoiDeNghi, maTonKho, soLuong, lyDo, maBienBanXuLy, minhChung, trangThai, lanTrinh) VALUES
('TH000005', '2026-11-16 09:00:00', 'NV004', 'TK_20261101_035', 30.00, 'Men khô ngọt Mauri quá hạn sử dụng (HSD 15/11/2026) tại kho mát M1-K01-T02', NULL, 'bienban_hethan_NL009.pdf', 'Đã duyệt', 1),
('TH000006', '2026-11-11 09:00:00', 'NV003', 'TK_20261112_037', 25.00, 'Bánh quy gừng quế Noel quá hạn sử dụng (HSD 10/11/2026) tại kho cách ly X1-K01-T02', NULL, 'bienban_hethan_TP011.pdf', 'Đã tiêu hủy', 1);

INSERT INTO phieupheduyet (maPheDuyet, loaiPheDuyet, maBienBanXuLy, maDeNghi, maBienBanHangHong, maYeuCauBoSung, lanTrinh, ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi) VALUES
('PD000007', 'Đề nghị tiêu hủy', NULL, 'TH000005', NULL, NULL, 1, '2026-11-16 14:00:00', 'NV015', 'Đồng ý', NULL),
('PD000008', 'Đề nghị tiêu hủy', NULL, 'TH000006', NULL, NULL, 1, '2026-11-12 09:30:00', 'NV015', 'Đồng ý', NULL);

INSERT INTO phieuxuattieuhuy (maPhieuXuatTH, maDeNghi, ngayXuat, nguoiLap, tongSoLuong, trangThai) VALUES
('PXTH000002', 'TH000006', '2026-11-15 16:00:00', 'NV006', 25.00, 'Hoàn tất');

INSERT INTO chitietphieuxuattieuhuy (maChiTiet, maPhieuXuatTH, maLoNL, maLoTP, maViTri, soLuongXuat) VALUES
('CTTH000002', 'PXTH000002', NULL, 'LOTP_20260815_099', 'X1-K01-T02', 25.00);

-- ---------------------------------------------------------------------
-- 7. MỞ RỘNG DATA DÀY ĐẶN CHO ĐỦ MỌI CASE TEST (MODULE 1 -> 5)
-- ---------------------------------------------------------------------
-- 7.1. MODULE 1 (UC 1.5): Bổ sung hồ sơ nhân viên mới từ HR (chưa cấp tài khoản) để test
INSERT IGNORE INTO nhanvien (maNV, hoTen, vaiTro, soDienThoai, email, maKho) VALUES
('NV018', 'Lý Minh Khang',   'VT03', '0908111222', 'khang.kho@kho.vn',  'KHO_TP_01'),
('NV019', 'Đặng Ngọc Mai',   'VT05', '0908333444', 'mai.qc@kho.vn',     NULL),
('NV020', 'Phan Quốc Huy',   'VT03', '0908555666', 'huy.kho@kho.vn',    'KHO_NVL_01'),
('NV021', 'Bùi Thị Thu Hà',  'VT04', '0908777888', 'ha.kiemke@kho.vn',  NULL),
('NV022', 'Hồ Tuấn Kiệt',    'VT03', '0908999111', 'kiet.kho@kho.vn',   'KHO_NVL_02'),
('NV023', 'Nguyễn Thị Lan',  'VT02', '0908222333', 'lan.qlk@kho.vn',    NULL),
('NV024', 'Võ Hoàng Nam',    'VT03', '0908444555', 'nam.kho@kho.vn',    'KHO_LOI_01'),
('NV025', 'Trịnh Bảo Trâm',  'VT06', '0908666777', 'tram.ksnb@kho.vn',  NULL);

-- 7.2. MODULE 1 (UC 1.1, 1.3, 1.4): PYCN hỗn hợp Đạt + Không đạt + Chờ KĐ, PYCN Đã hủy & LDPN chờ nhập NL
INSERT INTO longuyenlieu (maLoNL, maNL, maNCC, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LONL_20261124_001', 'NL008', 'NCC03', '2026-11-10', '2027-11-10', 120.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LONL_20261124_002', 'NL010', 'NCC07', '2026-11-12', '2027-08-12', 40.00, 0.00, 'Không đạt', 'Chờ nhập kho'),
('LONL_20261124_003', 'NL012', 'NCC08', '2026-11-18', '2028-11-18', 300.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối');

INSERT INTO phieuyeucaunhap (maPhieuYeuCau, ngayYeuCau, ngayGiaoDuKien, nguoiYeuCau, loaiYeuCau, maNCC, maKeHoach, maChungTuGoc, trangThai) VALUES
('PYCN_20261124_001', '2026-11-24', '2026-11-26', 'Trần Thanh Toàn', 'Nhập mới từ NCC', 'NCC03', NULL, 'EXCEL-NCC-20261124-01', 'Đang điều phối'),
('PYCN_20261118_001', '2026-11-18', '2026-11-20', 'Trần Thanh Toàn', 'Nhập bổ sung', 'NCC09', NULL, 'EXCEL-NCC-20261118-HUY', 'Đã hủy');

INSERT INTO chitietyeucaunhap (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh, quyCachDongGoi, maLo, trangThai) VALUES
('CTYCN000012', 'PYCN_20261124_001', 'NL008', NULL, 120.00, 'Kg', 'Thùng 20kg (6 thùng)', 'LONL_20261124_001', 'Đã điều phối'),
('CTYCN000013', 'PYCN_20261124_001', 'NL010', NULL, 40.00, 'Lít', 'Can 10 lít (4 can - Lô lỗi QC)', 'LONL_20261124_002', 'Đã điều phối'),
('CTYCN000014', 'PYCN_20261124_001', 'NL012', NULL, 300.00, 'Kg', 'Bao 50kg (6 bao - Chờ QC)', 'LONL_20261124_003', 'Chờ xử lý'),
('CTYCN000015', 'PYCN_20261118_001', 'NL014', NULL, 100.00, 'Kg', 'Bao 25kg (Đơn hủy)', NULL, 'Chờ xử lý');

INSERT INTO lenhdieuphoinhap (maLenhDieuPhoi, maPhieuYeuCau, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai) VALUES
('LDPN_20261124_001', 'PYCN_20261124_001', 'LONL_20261124_001', NULL, 'KHO_NVL_01', 120.00, '2026-11-24 14:00:00', 'NV004', 'Phân bổ 120kg bột nở Alsa Đạt chuẩn vào Kho khô', 'Chờ nhập kho'),
('LDPN_20261124_002', 'PYCN_20261124_001', 'LONL_20261124_002', NULL, 'KHO_LOI_01', 40.00, '2026-11-24 14:15:00', 'NV004', 'Lô hương vani Không đạt QC - chuyển Kho Hàng Lỗi cách ly', 'Chờ nhập kho'),
('LDPN_20261118_001', 'PYCN_20261118_001', 'LONL_20261025_099', NULL, 'KHO_LOI_01', 50.00, '2026-11-18 09:00:00', 'NV004', 'Lệnh điều phối đã hủy do NCC thu hồi lô trả', 'Đã hủy');

-- 7.3. MODULE 3 (UC 3.1, 3.2, 3.3): Đủ case Hỗn hợp Đạt/Không đạt/Chờ KĐ, Thuần Đạt,
--      Lệnh chờ nhập KHO_TP_01 & KHO_TP_02, và TP014 Ngừng hoạt động
INSERT INTO thanhpham (maTP, tenTP, maNhom, donViTinh, quyCachDongGoi, moTa, soLuongToiThieu, soLuongToiDa, trangThai, soLuongTon) VALUES
('TP014', 'Bánh quy bơ Trà Xanh Uji Matcha 180g', 'NTP04', 'Hộp', '24 hộp/thùng', 'Sản phẩm tạm ngừng sản xuất theo kế hoạch điều chỉnh danh mục.', 50, 800, 'Ngừng hoạt động', 0.00);

INSERT INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LOTP_20261122_001', 'TP002', 'KHSX2026110105', '2026-11-20', '2027-05-20', 480.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261122_002', 'TP008', 'KHSX2026110105', '2026-11-20', '2027-05-20', 120.00, 0.00, 'Không đạt', 'Chờ điều phối'),
('LOTP_20261122_003', 'TP009', 'KHSX2026110105', '2026-11-21', '2027-05-21', 200.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LOTP_20261123_001', 'TP007', 'KHSX2026101503', '2026-11-22', '2027-05-22', 360.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261123_002', 'TP010', 'KHSX2026101503', '2026-11-22', '2027-05-22', 240.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261124_001', 'TP002', 'KHSX2026110105', '2026-11-23', '2027-05-23', 600.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261124_002', 'TP007', 'KHSX2026101503', '2026-11-23', '2027-05-23', 400.00, 0.00, 'Đạt', 'Chờ nhập kho');

-- PYCN_20261122_001: Test UC 3.1 hỗn hợp (Đạt + Không đạt + Chờ kiểm định bị khóa)
-- PYCN_20261123_001: Test UC 3.1 Happy Path thuần Đạt -> chuyển sang Đã điều phối
INSERT INTO phieuyeucaunhap (maPhieuYeuCau, ngayYeuCau, ngayGiaoDuKien, nguoiYeuCau, loaiYeuCau, maNCC, maKeHoach, maChungTuGoc, trangThai) VALUES
('PYCN_20261122_001', '2026-11-22', '2026-11-24', 'Nguyễn Hữu Lộc', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026110105', 'EXCEL-PX4-20261122', 'Đang điều phối'),
('PYCN_20261123_001', '2026-11-23', '2026-11-25', 'Nguyễn Hữu Lộc', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101503', 'EXCEL-PX3-20261123', 'Đã kiểm định - Đạt');

INSERT INTO chitietyeucaunhap (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh, quyCachDongGoi, maLo, trangThai) VALUES
('CTYCN000016', 'PYCN_20261122_001', NULL, 'TP002', 480.00, 'Hộp', '12 hộp/thùng', 'LOTP_20261122_001', 'Chờ xử lý'),
('CTYCN000017', 'PYCN_20261122_001', NULL, 'TP008', 120.00, 'Hộp', '24 hộp/thùng (Lô lỗi QC)', 'LOTP_20261122_002', 'Chờ xử lý'),
('CTYCN000018', 'PYCN_20261122_001', NULL, 'TP009', 200.00, 'Hộp', '24 hộp/thùng (Đang chờ QC)', 'LOTP_20261122_003', 'Chờ xử lý'),
('CTYCN000019', 'PYCN_20261123_001', NULL, 'TP007', 360.00, 'Hộp', '12 hộp/thùng', 'LOTP_20261123_001', 'Chờ xử lý'),
('CTYCN000020', 'PYCN_20261123_001', NULL, 'TP010', 240.00, 'Gói', '20 gói/thùng', 'LOTP_20261123_002', 'Chờ xử lý');

INSERT INTO lenhdieuphoinhap (maLenhDieuPhoi, maPhieuYeuCau, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai) VALUES
('LDPN_20261124_003', 'PYCN_20261122_001', NULL, 'LOTP_20261124_001', 'KHO_TP_01', 600.00, '2026-11-24 15:00:00', 'NV003', 'Nhập 600 hộp Danisa 454g vào Kho Thành Phẩm 1', 'Chờ nhập kho'),
('LDPN_20261124_004', 'PYCN_20261123_001', NULL, 'LOTP_20261124_002', 'KHO_TP_04', 400.00, '2026-11-24 15:30:00', 'NV003', 'Nhập 400 hộp Oreo Socola vào Kho Thành Phẩm Mát 4', 'Chờ nhập kho');

-- 7.4. MODULE 2 & 4: Thêm PXK Tháng 09 (NL), Tháng 11 (PXK thiếu NL + PXK Đã hủy TP),
--      LĐPX đa lô Chờ xuất kho (NL & TP), Biên bản thiếu hàng & Hàng hỏng Từ chối
INSERT INTO phieuyeucauxuat (maPhieuYeuCau, loaiYeuCau, maKeHoach, xuongYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai) VALUES
('PYCX_20260922_001', 'Xuất nguyên liệu', 'KHSX2026100101', 'Phân xưởng nướng bánh số 1', '2026-09-22', 'Quản đốc Nguyễn Văn Hùng', 'Cấp bơ lạt và đường tinh luyện kỳ tháng 09', 600.00, 'Hoàn tất'),
('PYCX_20261118_001', 'Xuất nguyên liệu', 'KHSX2026110105', 'Phân xưởng trộn kem số 3', '2026-11-18', 'Tổ trưởng Lê Thị Lan', 'Cấp bột mì số 8 làm bánh quy bơ tháng 11', 500.00, 'Hoàn tất'),
('PYCX_20261124_001', 'Xuất nguyên liệu', 'KHSX2026110105', 'Phân xưởng nướng bánh số 1', '2026-11-24', 'Quản đốc Nguyễn Văn Hùng', 'Yêu cầu xuất 600kg Bơ lạt Anchor cho phân xưởng nướng', 600.00, 'Đã điều phối'),
('PYCX_20261124_002', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Mega Market', '2026-11-24', 'Trưởng phòng KD Phạm Thu Hà', 'Đơn giao 700 hộp Danisa 200g cho hệ thống Siêu thị Mega Market', 700.00, 'Đã điều phối');

INSERT INTO chitietyeucauxuat (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh) VALUES
('CTYCX000016', 'PYCX_20260922_001', 'NL003', NULL, 200.00, 'Kg'),
('CTYCX000017', 'PYCX_20260922_001', 'NL004', NULL, 400.00, 'Kg'),
('CTYCX000018', 'PYCX_20261118_001', 'NL001', NULL, 500.00, 'Kg'),
('CTYCX000019', 'PYCX_20261124_001', 'NL003', NULL, 600.00, 'Kg'),
('CTYCX000020', 'PYCX_20261124_002', NULL, 'TP001', 700.00, 'Hộp');

INSERT INTO lenhdieuphoixuat (maLenh, maPhieuYeuCau, maKho, ngayDieuPhoi, nguoiDieuPhoi, trangThai) VALUES
('LDPX_20260922_001', 'PYCX_20260922_001', 'KHO_NVL_01', '2026-09-22 08:00:00', 'NV004', 'Hoàn tất xuất kho'),
('LDPX_20261118_001', 'PYCX_20261118_001', 'KHO_NVL_01', '2026-11-18 08:30:00', 'NV004', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20261124_001', 'PYCX_20261124_001', 'KHO_NVL_02', '2026-11-24 09:00:00', 'NV004', 'Chờ xuất kho'),
('LDPX_20261124_002', 'PYCX_20261124_002', 'KHO_TP_01', '2026-11-24 09:30:00', 'NV003', 'Chờ xuất kho');

INSERT INTO chitietdieuphoixuat (maChiTiet, maLenh, maLoNL, maLoTP, maViTri, soLuongPhanBo) VALUES
('CTDPX000008', 'LDPX_20260922_001', 'LONL_20261005_001', NULL, 'L1-K01-T01', 200.00),
('CTDPX000009', 'LDPX_20260922_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 400.00),
('CTDPX000010', 'LDPX_20261118_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00),
('CTDPX000011', 'LDPX_20261124_001', 'LONL_20261005_001', NULL, 'L1-K01-T01', 400.00),
('CTDPX000012', 'LDPX_20261124_001', 'LONL_20261005_002', NULL, 'L1-K01-T02', 200.00),
('CTDPX000013', 'LDPX_20261124_002', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 450.00),
('CTDPX000014', 'LDPX_20261124_002', NULL, 'LOTP_20261005_001', 'B1-K01-T02', 250.00);

INSERT INTO phieuxuatkho (maPXK, maLenh, maKho, donViNhan, ngayXuat, nguoiLap, tongSoLuong, lyDoChenhLech, trangThai) VALUES
('PXK_20260922_001', 'LDPX_20260922_001', 'KHO_NVL_01', 'Phân xưởng nướng bánh số 1', '2026-09-22 10:00:00', 'NV005', 600.00, NULL, 'Hoàn tất'),
('PXK_20261118_001', 'LDPX_20261118_001', 'KHO_NVL_01', 'Phân xưởng trộn kem số 3', '2026-11-18 11:00:00', 'NV005', 475.00, 'Thiếu 1 bao bột mì 25kg bị rách khi bốc dỡ tại cửa kho', 'Hoàn tất'),
('PXK_20261108_001', 'LDPX_20261027_002', 'KHO_TP_01', 'Hệ thống Siêu thị WinMart Toàn Quốc', '2026-11-08 15:00:00', 'NV006', 0.00, 'Khách hàng hoãn lịch nhận hàng sang đầu tháng 12', 'Đã hủy');

INSERT INTO chitietphieuxuat (maChiTiet, maPXK, maLoNL, maLoTP, maViTri, soLuongDuKien, soLuongThucXuat, soLuongPhanBo, lyDoChenhLech) VALUES
('CTPX_00005', 'PXK_20260922_001', 'LONL_20261005_001', NULL, 'L1-K01-T01', 200.00, 200.00, 200.00, NULL),
('CTPX_00006', 'PXK_20260922_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 400.00, 400.00, 400.00, NULL),
('CTPX_00007', 'PXK_20261118_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 475.00, 500.00, 'Rách 1 bao PP 25kg không đủ tiêu chuẩn cấp xưởng');

INSERT INTO bienbanthieuhang (maBienBan, maPXK, ngayLap, nguoiLap, noiDung, soLuongThieu, lyDoThieu) VALUES
('BBTH_20261118_001', 'PXK_20261118_001', '2026-11-18 11:30:00', 'NV005', 'Thiếu 25kg bột mì số 8 khi xuất cấp cho Phân xưởng trộn kem số 3', 25.00, '1 bao bột mì 25kg bị rách thủng tại cửa xuất kho');

INSERT INTO bienbanxulyhanghong (maBienBan, maPXK, ngayLap, nguoiLap, soLuongXuLy, lyDo, phuongAnXuLy, minhChung, trangThai) VALUES
('BBHH_20261117_001', NULL, '2026-11-17 09:00:00', 'NV004', 10.00, 'Đề xuất thanh lý nội bộ 10 gói Cosy Mè bị xì hơi nhẹ', 'Bán thanh lý nội bộ (BGD từ chối do chưa kiểm tra an toàn thực phẩm)', 'anh_cosyme_xihoidon.jpg', 'Từ chối');

INSERT INTO phieupheduyet (maPheDuyet, loaiPheDuyet, maBienBanXuLy, maDeNghi, maBienBanHangHong, maYeuCauBoSung, lanTrinh, ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi) VALUES
('PD000009', 'Xử lý hàng hỏng', NULL, NULL, 'BBHH_20261117_001', NULL, 1, '2026-11-17 15:00:00', 'NV015', 'Từ chối', 'Cần chuyển QC đánh giá lại trước khi quyết định bán thanh lý nội bộ hay tiêu hủy');

-- 7.5. MODULE 5 (UC 5.2): Thêm Biên bản kiểm kê Đang đếm tại KHO_TP_02 (Khớp + Thiếu + Thừa)
INSERT INTO bienbankiemke (maBienBan, maDotKiemKe, maKho, ngayKiemKe, nguoiKiemKe, trangThai) VALUES
('BBKK_20261126_001', 'KK_2026_T10_TP', 'KHO_TP_02', '2026-11-26', 'NV014', 'Đang đếm');

INSERT INTO chitietkiemke (maChiTiet, maBienBan, maLoNL, maLoTP, maViTri, soLuongTheoSoSach, soLuongThucTe, soLuongChenhLech, tinhTrang) VALUES
('CTKK_20261126_001', 'BBKK_20261126_001', NULL, 'LOTP_20261105_001', 'C1-K01-T02', 120.00, 120.00, 0.00, 'Khớp sổ sách, bao bì nguyên vẹn'),
('CTKK_20261126_002', 'BBKK_20261126_001', NULL, 'LOTP_20261004_001', 'C1-K01-T01', 700.00, 695.00, -5.00, 'Thiếu 5 gói do mẫu thử khách hàng chưa lập phiếu'),
('CTKK_20261126_003', 'BBKK_20261126_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 800.00, 808.00, 8.00, 'Thừa 8 thanh Oreo Vani trên kệ B2-K02-T01');



-- ---------------------------------------------------------------------
-- 8. BỔ SUNG DỮ LIỆU DÀY ĐẶN TOÀN BỘ 41 BẢNG (>= 6 DÒNG/BẢNG - PHỤC VỤ THI & TEST PHÂN TRANG)
-- ---------------------------------------------------------------------

-- 8.1. Nhóm thành phẩm & Thành phẩm (6 nhóm, 16 thành phẩm)
INSERT INTO nhomthanhpham (maNhom, tenNhom, moTa, trangThai) VALUES
('NTP05', 'Bánh quy yến mạch & hạt dinh dưỡng', 'Dòng bánh quy bổ sung yến mạch nguyên cám, hạnh nhân, hạt điều giàu chất xơ', 'Hoạt động'),
('NTP06', 'Bánh quy giòn vị mặn cao cấp', 'Dòng cracker mặn vị phô mai, hành lá và thảo mộc Địa Trung Hải', 'Hoạt động');

INSERT INTO thanhpham (maTP, tenTP, maNhom, donViTinh, quyCachDongGoi, moTa, soLuongToiThieu, soLuongToiDa, trangThai, soLuongTon) VALUES
('TP015', 'Bánh quy yến mạch hạnh nhân Goody 240g', 'NTP05', 'Hộp', '12 hộp/thùng', 'Bánh yến mạch nướng giòn kết hợp hạnh nhân lát', 100, 2000, 'Hoạt động', 0.00),
('TP016', 'Bánh cracker AFC Phô mai thơm béo 200g', 'NTP06', 'Hộp', '24 hộp/thùng', 'Cracker vị phô mai Cheddar đậm đà, đóng 8 gói nhỏ/hộp', 150, 3000, 'Hoạt động', 0.00);

INSERT INTO tieuchikiemdinh (maTieuChi, tenTieuChi, quyChuan, maNL, maTP, batBuoc, trangThai) VALUES
('TC000090', 'Cảm quan bánh quy yến mạch hạnh nhân 240g', 'Hạt hạnh nhân phân bố đều, bánh giòn không ỉu', NULL, 'TP015', 1, 1),
('TC000091', 'Độ ẩm & bao bì bánh cracker phô mai 200g', 'Độ ẩm <= 3.5%, màng co hộp kín khí', NULL, 'TP016', 1, 1);

-- 8.2. Làm dày Lệnh điều phối nhập & Phiếu nhập kho (14 PNK: 7 NL + 7 TP đủ Tháng 09, 10, 11)
INSERT INTO longuyenlieu (maLoNL, maNL, maNCC, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LONL_20260905_001', 'NL004', 'NCC03', '2026-09-01', '2027-09-01', 1200.00, 1200.00, 'Đạt', 'Đã lưu kho'),
('LONL_20260910_001', 'NL005', 'NCC02', '2026-09-08', '2027-06-08', 400.00, 400.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261102_001', 'NL006', 'NCC04', '2026-11-01', '2026-12-15', 3000.00, 3000.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261112_001', 'NL013', 'NCC08', '2026-11-10', '2027-08-10', 180.00, 180.00, 'Đạt', 'Đã lưu kho');

INSERT INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LOTP_20260912_001', 'TP002', 'KHSX2026100101', '2026-09-12', '2027-03-12', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20260918_001', 'TP008', 'KHSX2026101002', '2026-09-18', '2027-03-18', 700.00, 700.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261014_001', 'TP009', 'KHSX2026101503', '2026-10-14', '2027-04-14', 450.00, 450.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261114_001', 'TP012', 'KHSX2026110105', '2026-11-14', '2027-05-14', 320.00, 320.00, 'Đạt', 'Đã lưu kho');

INSERT INTO kehoachsanxuat (maKeHoach, maPhanXuong, ngayBatDau, ngayKetThuc, trangThai) VALUES
('KHSX2026111506', 'PX-DONGGOI-02', '2026-11-15', '2026-11-25', 'Hoàn thành');

INSERT INTO lenhdieuphoinhap (maLenhDieuPhoi, maPhieuYeuCau, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai) VALUES
('LDPN_20260905_001', 'PYCN_20261021_001', 'LONL_20260905_001', NULL, 'KHO_NVL_01', 1200.00, '2026-09-05 08:30:00', 'NV004', 'Nhập 1.2 tấn đường tinh luyện Biên Hòa kỳ 09', 'Đã nhập kho'),
('LDPN_20260910_001', 'PYCN_20261022_001', 'LONL_20260910_001', NULL, 'KHO_NVL_01', 400.00, '2026-09-10 09:00:00', 'NV004', 'Nhập 400kg sữa bột béo Fonterra', 'Đã nhập kho'),
('LDPN_20261102_001', 'PYCN_20261027_002', 'LONL_20261102_001', NULL, 'KHO_NVL_02', 3000.00, '2026-11-02 07:45:00', 'NV003', 'Nhập 3.000 trứng gà Ba Huân vào Kho lạnh', 'Đã nhập kho'),
('LDPN_20261112_001', 'PYCN_20261124_001', 'LONL_20261112_001', NULL, 'KHO_NVL_01', 180.00, '2026-11-12 10:00:00', 'NV004', 'Nhập 180kg hạt mè trắng rang', 'Đã nhập kho'),
('LDPN_20260912_001', 'PYCN_20261025_001', NULL, 'LOTP_20260912_001', 'KHO_TP_01', 500.00, '2026-09-12 13:30:00', 'NV003', 'Nhập 500 hộp Danisa 454g kỳ tháng 09', 'Đã nhập kho'),
('LDPN_20260918_001', 'PYCN_20261026_001', NULL, 'LOTP_20260918_001', 'KHO_TP_02', 700.00, '2026-09-18 14:00:00', 'NV003', 'Nhập 700 hộp AFC Lúa mì tháng 09', 'Đã nhập kho'),
('LDPN_20261012_001', 'PYCN_20261026_001', NULL, 'LOTP_20261014_001', 'KHO_TP_02', 450.00, '2026-10-14 15:00:00', 'NV004', 'Nhập 450 hộp AFC Tảo biển tháng 10', 'Đã nhập kho'),
('LDPN_20261114_001', 'PYCN_20261123_001', NULL, 'LOTP_20261114_001', 'KHO_TP_01', 320.00, '2026-11-14 16:00:00', 'NV003', 'Nhập 320 hộp Choreo chip socola tháng 11', 'Đã nhập kho');

INSERT INTO phieunhapkho (maPNK, maLenhDieuPhoi, maViTri, ngayNhapThucTe, nguoiLap, slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai) VALUES
('PNK_20260905_001', 'LDPN_20260905_001', 'A2-K01-T02', '2026-09-05 10:00:00', 'NV005', 1200.00, 0.00, NULL, 'Đủ 24 bao đường 50kg nguyên vẹn', 'Hoàn tất'),
('PNK_20260910_001', 'LDPN_20260910_001', 'A2-K02-T02', '2026-09-10 11:00:00', 'NV005', 395.00, 5.00, 'Hao hụt 5kg do rách 1 túi lót trong khi dỡ pallet', 'Đã lập ghi chú đối soát NCC02', 'Hoàn tất'),
('PNK_20261102_001', 'LDPN_20261102_001', 'L1-K02-T01', '2026-11-02 09:30:00', 'NV016', 2970.00, 30.00, 'Vỡ 1 khay 30 quả khi vận chuyển đường dài', 'Trả lại khay vỡ cho tài xế NCC04', 'Hoàn tất'),
('PNK_20261112_001', 'LDPN_20261112_001', 'A1-K03-T02', '2026-11-12 11:30:00', 'NV005', 180.00, 0.00, NULL, 'Nhập đủ 180kg hạt mè hút chân không', 'Hoàn tất'),
('PNK_20260912_001', 'LDPN_20260912_001', 'B1-K02-T01', '2026-09-12 15:00:00', 'NV006', 500.00, 0.00, NULL, 'Nhập đủ 500 hộp Danisa 454g', 'Hoàn tất'),
('PNK_20260918_001', 'LDPN_20260918_001', 'C1-K01-T01', '2026-09-18 16:00:00', 'NV012', 690.00, 10.00, 'Hao hụt 10 hộp móp góc do dây chuyền đóng thùng', 'Chuyển 10 hộp móp về xưởng đóng lại', 'Hoàn tất'),
('PNK_20261012_001', 'LDPN_20261012_001', 'C1-K01-T03', '2026-10-12 16:30:00', 'NV012', 450.00, 0.00, NULL, 'Nhập đủ 450 hộp AFC Tảo biển', 'Hoàn tất'),
('PNK_20261114_001', 'LDPN_20261114_001', 'B2-K02-T02', '2026-11-14 17:15:00', 'NV006', 320.00, 0.00, NULL, 'Nhập đủ 320 hộp Choreo socola', 'Hoàn tất');

-- 8.3. Làm dày Xuất kho, Chi tiết xuất kho & Biên bản thiếu hàng (12 PXK: 6 NL + 6 TP, 6 BBTH)
INSERT INTO phieuyeucauxuat (maPhieuYeuCau, loaiYeuCau, maKeHoach, xuongYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai) VALUES
('PYCX_20260915_001', 'Xuất nguyên liệu', 'KHSX2026100101', 'Phân xưởng nướng bánh số 1', '2026-09-15', 'Quản đốc Nguyễn Văn Hùng', 'Xuất trứng gà tươi cho ca nướng tháng 09', 1000.00, 'Hoàn tất'),
('PYCX_20261015_001', 'Xuất nguyên liệu', 'KHSX2026101002', 'Phân xưởng đóng gói số 2', '2026-10-15', 'Tổ trưởng Trần Thị Mai', 'Xuất bột mì số 8 bổ sung ca đêm', 400.00, 'Hoàn tất'),
('PYCX_20261116_001', 'Xuất nguyên liệu', 'KHSX2026110105', 'Phân xưởng nướng đặc sản 4', '2026-11-16', 'Trưởng ca Đặng Thanh Tâm', 'Xuất đường tinh luyện làm mẻ Noel', 300.00, 'Hoàn tất'),
('PYCX_20260925_001', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Go! Miền Nam', '2026-09-25', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn hàng bánh quy bơ tháng 09', 200.00, 'Hoàn tất'),
('PYCX_20261018_001', 'Xuất thành phẩm', NULL, 'Hệ thống Bách Hóa Xanh Bình Dương', '2026-10-18', 'Chuyên viên Đỗ Quốc Nam', 'Giao đơn hàng AFC Lúa mì tháng 10', 350.00, 'Hoàn tất'),
('PYCX_20261120_001', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Emart Gò Vấp', '2026-11-20', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn hàng Oreo Vani tháng 11', 400.00, 'Hoàn tất');

INSERT INTO chitietyeucauxuat (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh) VALUES
('CTYCX000021', 'PYCX_20260915_001', 'NL006', NULL, 1000.00, 'Quả'),
('CTYCX000022', 'PYCX_20261015_001', 'NL001', NULL, 400.00, 'Kg'),
('CTYCX000023', 'PYCX_20261116_001', 'NL004', NULL, 300.00, 'Kg'),
('CTYCX000024', 'PYCX_20260925_001', NULL, 'TP002', 200.00, 'Hộp'),
('CTYCX000025', 'PYCX_20261018_001', NULL, 'TP008', 350.00, 'Hộp'),
('CTYCX000026', 'PYCX_20261120_001', NULL, 'TP006', 400.00, 'Thanh');

INSERT INTO lenhdieuphoixuat (maLenh, maPhieuYeuCau, maKho, ngayDieuPhoi, nguoiDieuPhoi, trangThai) VALUES
('LDPX_20260915_001', 'PYCX_20260915_001', 'KHO_NVL_02', '2026-09-15 08:00:00', 'NV004', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20261015_001', 'PYCX_20261015_001', 'KHO_NVL_01', '2026-10-15 09:00:00', 'NV004', 'Hoàn tất xuất kho'),
('LDPX_20261116_001', 'PYCX_20261116_001', 'KHO_NVL_01', '2026-11-16 09:30:00', 'NV004', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20260925_001', 'PYCX_20260925_001', 'KHO_TP_01', '2026-09-25 10:00:00', 'NV003', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20261018_001', 'PYCX_20261018_001', 'KHO_TP_02', '2026-10-18 11:00:00', 'NV003', 'Hoàn tất xuất kho'),
('LDPX_20261120_001', 'PYCX_20261120_001', 'KHO_TP_01', '2026-11-20 13:30:00', 'NV003', 'Hoàn tất xuất kho (Thiếu hàng)');

INSERT INTO chitietdieuphoixuat (maChiTiet, maLenh, maLoNL, maLoTP, maViTri, soLuongPhanBo) VALUES
('CTDPX000015', 'LDPX_20260915_001', 'LONL_20261010_001', NULL, 'L1-K03-T01', 1000.00),
('CTDPX000016', 'LDPX_20261015_001', 'LONL_20261001_001', NULL, 'A1-K01-T02', 400.00),
('CTDPX000017', 'LDPX_20261116_001', 'LONL_20261008_001', NULL, 'A2-K01-T02', 300.00),
('CTDPX000018', 'LDPX_20260925_001', NULL, 'LOTP_20260912_001', 'B1-K02-T01', 200.00),
('CTDPX000019', 'LDPX_20261018_001', NULL, 'LOTP_20260918_001', 'C1-K01-T01', 350.00),
('CTDPX000020', 'LDPX_20261120_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 400.00);

INSERT INTO phieuxuatkho (maPXK, maLenh, maKho, donViNhan, ngayXuat, nguoiLap, tongSoLuong, lyDoChenhLech, trangThai) VALUES
('PXK_20260915_001', 'LDPX_20260915_001', 'KHO_NVL_02', 'Phân xưởng nướng bánh số 1', '2026-09-15 10:00:00', 'NV016', 970.00, 'Thiếu 1 khay 30 quả trứng do nứt vỏ tại cửa kho lạnh', 'Hoàn tất'),
('PXK_20261015_001', 'LDPX_20261015_001', 'KHO_NVL_01', 'Phân xưởng đóng gói số 2', '2026-10-15 11:00:00', 'NV005', 400.00, NULL, 'Hoàn tất'),
('PXK_20261116_001', 'LDPX_20261116_001', 'KHO_NVL_01', 'Phân xưởng nướng đặc sản 4', '2026-11-16 11:30:00', 'NV005', 290.00, 'Thiếu 10kg đường do vón ẩm góc bao', 'Hoàn tất'),
('PXK_20260925_001', 'LDPX_20260925_001', 'KHO_TP_01', 'Hệ thống Siêu thị Go! Miền Nam', '2026-09-25 14:00:00', 'NV006', 192.00, 'Thiếu 8 hộp Danisa 454g do móp nắp thiếc', 'Hoàn tất'),
('PXK_20261018_001', 'LDPX_20261018_001', 'KHO_TP_02', 'Hệ thống Bách Hóa Xanh Bình Dương', '2026-10-18 15:00:00', 'NV012', 350.00, NULL, 'Hoàn tất'),
('PXK_20261120_001', 'LDPX_20261120_001', 'KHO_TP_01', 'Hệ thống Siêu thị Emart Gò Vấp', '2026-11-20 16:00:00', 'NV006', 385.00, 'Thiếu 15 thanh Oreo Vani do rách màng gói', 'Hoàn tất');

INSERT INTO chitietphieuxuat (maChiTiet, maPXK, maLoNL, maLoTP, maViTri, soLuongDuKien, soLuongThucXuat, soLuongPhanBo, lyDoChenhLech) VALUES
('CTPX_00008', 'PXK_20260915_001', 'LONL_20261010_001', NULL, 'L1-K03-T01', 1000.00, 970.00, 1000.00, 'Nứt vỡ 30 quả trứng'),
('CTPX_00009', 'PXK_20261015_001', 'LONL_20261001_001', NULL, 'A1-K01-T02', 400.00, 400.00, 400.00, NULL),
('CTPX_00010', 'PXK_20261116_001', 'LONL_20261008_001', NULL, 'A2-K01-T02', 300.00, 290.00, 300.00, 'Ẩm góc bao 10kg'),
('CTPX_00011', 'PXK_20260925_001', NULL, 'LOTP_20260912_001', 'B1-K02-T01', 200.00, 192.00, 200.00, 'Móp 8 hộp thiếc'),
('CTPX_00012', 'PXK_20261018_001', NULL, 'LOTP_20260918_001', 'C1-K01-T01', 350.00, 350.00, 350.00, NULL),
('CTPX_00013', 'PXK_20261120_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 400.00, 385.00, 400.00, 'Rách màng 15 thanh');

INSERT INTO bienbanthieuhang (maBienBan, maPXK, ngayLap, nguoiLap, noiDung, soLuongThieu, lyDoThieu) VALUES
('BBTH_20260915_001', 'PXK_20260915_001', '2026-09-15 10:30:00', 'NV016', 'Xuất thiếu 30 quả trứng gà Ba Huân cho PX nướng 1', 30.00, 'Khay trứng ngoài cùng bị nứt vỏ khi di chuyển xe đẩy'),
('BBTH_20261116_001', 'PXK_20261116_001', '2026-11-16 11:45:00', 'NV005', 'Xuất thiếu 10kg đường tinh luyện cho PX đặc sản 4', 10.00, 'Phát hiện 10kg đường vón cục ở đáy bao, giữ lại không xuất'),
('BBTH_20260925_001', 'PXK_20260925_001', '2026-09-25 14:30:00', 'NV006', 'Giao thiếu 8 hộp bánh Danisa 454g cho Siêu thị Go!', 8.00, '8 hộp bị móp nắp thiếc khi xếp lên xe tải'),
('BBTH_20261120_001', 'PXK_20261120_001', '2026-11-20 16:20:00', 'NV006', 'Giao thiếu 15 thanh Oreo Vani cho Emart Gò Vấp', 15.00, '15 thanh bị rách màng bọc ngoài trong thùng carton');

-- 8.4. Làm dày Xử lý hàng hỏng (7 BBHH + 7 CTHH) & Yêu cầu xuất bổ sung (7 YCBS)
INSERT INTO bienbanxulyhanghong (maBienBan, maPXK, ngayLap, nguoiLap, soLuongXuLy, lyDo, phuongAnXuLy, minhChung, trangThai) VALUES
('BBHH_20260925_001', 'PXK_20260925_001', '2026-09-25 15:00:00', 'NV003', 8.00, '8 hộp Danisa 454g móp nắp thiếc tại sàn xuất', 'Chuyển Kho hàng lỗi thanh lý nội bộ', 'minhchung_go_0925.jpg', 'Đã duyệt'),
('BBHH_20261116_001', 'PXK_20261116_001', '2026-11-16 13:00:00', 'NV004', 10.00, '10kg đường tinh luyện vón ẩm đáy bao tại A2-K01-T02', 'Khóa tồn chờ tiêu hủy theo quy trình ATTP', 'minhchung_duong_1116.jpg', 'Chờ duyệt'),
('BBHH_20261120_001', 'PXK_20261120_001', '2026-11-20 17:00:00', 'NV003', 15.00, '15 thanh Oreo Vani rách màng bọc không thể giao Emart', 'Cách ly sang Kho hàng lỗi KHO_LOI_01', 'minhchung_oreo_1120.jpg', 'Chờ duyệt');

INSERT INTO chitietxulyhanghong (maChiTiet, maBienBan, maLoNL, maLoTP, maViTri, soLuongHong) VALUES
('CTHH_00004', 'BBHH_20260925_001', NULL, 'LOTP_20260912_001', 'B1-K02-T01', 8.00),
('CTHH_00005', 'BBHH_20261116_001', 'LONL_20261008_001', NULL, 'A2-K01-T02', 10.00),
('CTHH_00006', 'BBHH_20261120_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 15.00),
('CTHH_00007', 'BBHH_20261117_001', NULL, 'LOTP_20261105_001', 'C1-K01-T02', 10.00);

INSERT INTO yeucauxuatbosung (maYeuCau, maPXKGoc, ngayYeuCau, nguoiYeuCau, soLuongXuatBoSung, lyDoYeuCau, minhChung, trangThai) VALUES
('YCBS_20260926_001', 'PXK_20260925_001', '2026-09-26', 'NV003', 8.00, 'Xuất bù 8 hộp Danisa 454g giao bổ sung cho Siêu thị Go!', 'BBTH_20260925_001.pdf', 'Đã duyệt'),
('YCBS_20261119_001', 'PXK_20261118_001', '2026-11-19', 'NV004', 25.00, 'Cấp bù 25kg bột mì số 8 cho Phân xưởng trộn kem số 3', 'BBTH_20261118_001.pdf', 'Chờ duyệt'),
('YCBS_20261121_001', 'PXK_20261120_001', '2026-11-21', 'NV003', 15.00, 'Xuất bù 15 thanh Oreo Vani giao bổ sung cho Emart Gò Vấp', 'BBTH_20261120_001.pdf', 'Chờ duyệt');

-- 8.5. Làm dày Đợt kiểm kê (7), Biên bản kiểm kê (8), Chi tiết kiểm kê (15), Xử lý chênh lệch (7)
INSERT INTO dotkiemke (maDotKiemKe, tenDotKiemKe, ngayBatDau, ngayKetThuc, nguoiBanHanh, trangThai) VALUES
('KK_2026_T08_ALL', 'Kiểm kê định kỳ toàn kho Tháng 08/2026', '2026-08-28', '2026-08-30', 'NV015', 'Hoàn tất'),
('KK_2026_T11_CANCEL', 'Đợt kiểm kê đột xuất kho phụ (Đã hủy do bảo trì)', '2026-11-10', '2026-11-11', 'NV015', 'Hủy');

INSERT INTO phancongkiemke (maDotKiemKe, maNV, vaiTroTrongNhom) VALUES
('KK_2026_T08_ALL',    'NV002', 'Trưởng nhóm'),
('KK_2026_T08_ALL',    'NV014', 'Thành viên'),
('KK_2026_T08_ALL',    'NV021', 'Thành viên'),
('KK_2026_T09_NVL',    'NV002', 'Trưởng nhóm'),
('KK_2026_T09_NVL',    'NV014', 'Thành viên'),
('KK_2026_T09_TP',     'NV002', 'Trưởng nhóm'),
('KK_2026_T09_TP',     'NV021', 'Thành viên'),
('KK_2026_T10_NVL',    'NV002', 'Trưởng nhóm'),
('KK_2026_T10_NVL',    'NV014', 'Thành viên'),
('KK_2026_T10_TP',     'NV002', 'Trưởng nhóm'),
('KK_2026_T10_TP',     'NV014', 'Thành viên'),
('KK_2026_T10_TP',     'NV021', 'Thành viên'),
('KK_2026_T11_ALL',    'NV002', 'Trưởng nhóm'),
('KK_2026_T11_ALL',    'NV014', 'Thành viên'),
('KK_2026_T11_ALL',    'NV021', 'Thành viên'),
('KK_2026_T11_CANCEL', 'NV002', 'Trưởng nhóm'),
('KK_2026_T11_CANCEL', 'NV021', 'Thành viên');

INSERT INTO bienbankiemke (maBienBan, maDotKiemKe, maKho, ngayKiemKe, nguoiKiemKe, trangThai) VALUES
('BBKK_20260828_001', 'KK_2026_T08_ALL', 'KHO_NVL_01', '2026-08-29', 'NV002', 'Đã duyệt'),
('BBKK_20260830_001', 'KK_2026_T08_ALL', 'KHO_TP_01', '2026-08-30', 'NV014', 'Đã duyệt'),
('BBKK_20261127_001', 'KK_2026_T10_NVL', 'KHO_NVL_02', '2026-11-27', 'NV014', 'Đang đếm');

INSERT INTO chitietkiemke (maChiTiet, maBienBan, maLoNL, maLoTP, maViTri, soLuongTheoSoSach, soLuongThucTe, soLuongChenhLech, tinhTrang) VALUES
('CTKK_20260828_001', 'BBKK_20260828_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 495.00, -5.00, 'Hụt 5kg do rơi vãi khi chiết bao'),
('CTKK_20260828_002', 'BBKK_20260828_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_001', 'BBKK_20260830_001', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100%'),
('CTKK_20260830_002', 'BBKK_20260830_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 800.00, 796.00, -4.00, 'Thiếu 4 thanh do lấy mẫu kiểm tra nhanh'),
('CTKK_20261127_001', 'BBKK_20261127_001', 'LONL_20261005_001', NULL, 'L1-K01-T01', 400.00, 400.00, 0.00, 'Kho lạnh bảo quản đạt chuẩn, khớp tồn'),
('CTKK_20261127_002', 'BBKK_20261127_001', 'LONL_20261010_001', NULL, 'L1-K03-T01', 1500.00, 1490.00, -10.00, 'Vỡ 10 quả trứng ở khay dưới cùng');

INSERT INTO bienbanxulychenhlech (maBienBanXuLy, maBienBan, ngayXuLy, nguoiLap, nguyenNhan, phuongAnXuLy, trangThai, lanTrinh) VALUES
('XL000005', 'BBKK_20260828_001', '2026-08-30 10:00:00', 'NV004', 'Hao hụt tự nhiên 5kg bột mì khi chiết mẻ sản xuất', 'Điều chỉnh giảm tồn sổ sách 5kg tại A1-K01-T01', 'Đã duyệt', 1),
('XL000006', 'BBKK_20260830_001', '2026-08-31 11:00:00', 'NV003', 'Lấy mẫu kiểm tra định kỳ chưa lập phiếu xuất nội bộ', 'Bị từ chối lần 1 do thiếu chữ ký xác nhận của QC', 'Từ chối', 1),
('XL000007', 'BBKK_20261127_001', '2026-11-28 08:30:00', 'NV004', 'Hao hụt 10 quả trứng gà nứt vỏ trong kho lạnh', 'Điều chỉnh giảm 10 quả và lập đề nghị tiêu hủy', 'Chờ duyệt', 1);

INSERT INTO chitietxulychenhlech (maChiTiet, maBienBanXuLy, maTonKho, soLuongTheoHeThong, soLuongThucTe, ghiChu) VALUES
('CTXL000005', 'XL000005', 'TK_20261020_001', 500.00, 495.00, 'Đã điều chỉnh khớp sau kiểm kê T08'),
('CTXL000006', 'XL000006', 'TK_20261022_027', 800.00, 796.00, 'Chờ bổ sung phiếu xác nhận QC để trình lại'),
('CTXL000007', 'XL000007', 'TK_20261022_006', 1500.00, 1490.00, 'Chờ BGD phê duyệt giảm 10 đơn vị');

-- 8.6. Làm dày Đề nghị tiêu hủy (9), Phiếu xuất tiêu hủy (6 PXTH + 6 CTTH) & Phê duyệt (17)
INSERT INTO denghitieuhuy (maDeNghi, ngayDeNghi, nguoiDeNghi, maTonKho, soLuong, lyDo, maBienBanXuLy, minhChung, trangThai, lanTrinh) VALUES
('TH000007', '2026-10-10 09:00:00', 'NV004', 'TK_20261020_002', 15.00, '15kg bột mì số 8 bị ướt do rò rỉ mái che khu A1', NULL, 'bienban_dotxuat_1010.pdf', 'Đã tiêu hủy', 1),
('TH000008', '2026-10-14 10:00:00', 'NV003', 'TK_20261021_004', 12.00, '12kg bột mì số 8 cũ cần hủy theo kế hoạch vệ sinh kho', NULL, 'bienban_1014.pdf', 'Đã duyệt', 1),
('TH000009', '2026-11-23 11:00:00', 'NV003', 'TK_20261122_038', 30.00, '30 hộp bánh quy gừng quế Noel quá hạn sử dụng 22/11/2026', NULL, 'bienban_hethan_1123.pdf', 'Chờ duyệt', 1);

INSERT INTO phieuxuattieuhuy (maPhieuXuatTH, maDeNghi, ngayXuat, nguoiLap, tongSoLuong, trangThai) VALUES
('PXTH000003', 'TH000007', '2026-10-12 15:00:00', 'NV005', 15.00, 'Hoàn tất'),
('PXTH000004', 'TH000005', '2026-11-18 09:00:00', 'NV005', 30.00, 'Mới tạo'),
('PXTH000005', 'TH000008', '2026-10-16 14:00:00', 'NV005', 12.00, 'Đã hủy'),
('PXTH000006', 'TH000002', '2026-10-28 10:00:00', 'NV006', 15.00, 'Hoàn tất');

INSERT INTO chitietphieuxuattieuhuy (maChiTiet, maPhieuXuatTH, maLoNL, maLoTP, maViTri, soLuongXuat) VALUES
('CTTH000003', 'PXTH000003', 'LONL_20261001_001', NULL, 'A1-K01-T02', 15.00),
('CTTH000004', 'PXTH000004', 'LONL_20260801_099', NULL, 'M1-K01-T02', 30.00),
('CTTH000005', 'PXTH000005', 'LONL_20261001_002', NULL, 'A1-K02-T02', 12.00),
('CTTH000006', 'PXTH000006', NULL, 'LOTP_20261002_001', 'X1-K01-T01', 15.00);

INSERT INTO phieupheduyet (maPheDuyet, loaiPheDuyet, maBienBanXuLy, maDeNghi, maBienBanHangHong, maYeuCauBoSung, lanTrinh, ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi) VALUES
('PD000010', 'Xử lý hàng hỏng', NULL, NULL, 'BBHH_20260925_001', NULL, 1, '2026-09-25 17:00:00', 'NV015', 'Đồng ý', NULL),
('PD000011', 'Xuất bổ sung', NULL, NULL, NULL, 'YCBS_20260926_001', 1, '2026-09-26 11:00:00', 'NV015', 'Đồng ý', NULL),
('PD000012', 'Xử lý chênh lệch', 'XL000005', NULL, NULL, NULL, 1, '2026-08-30 15:00:00', 'NV015', 'Đồng ý', NULL),
('PD000013', 'Xử lý chênh lệch', 'XL000006', NULL, NULL, NULL, 1, '2026-08-31 16:00:00', 'NV015', 'Từ chối', 'Thiếu chữ ký xác nhận lấy mẫu của Bộ phận QC'),
('PD000014', 'Đề nghị tiêu hủy', NULL, 'TH000007', NULL, NULL, 1, '2026-10-11 09:00:00', 'NV015', 'Đồng ý', NULL),
('PD000015', 'Đề nghị tiêu hủy', NULL, 'TH000008', NULL, NULL, 1, '2026-10-15 09:00:00', 'NV015', 'Đồng ý', NULL);

-- 8.7. Làm dày Biên bản kiểm định (14 BBKĐ + 25 CTKĐ)
INSERT INTO bienbankiemdinh (maBienBan, loaiKiemDinh, maLoNL, maLoTP, ngayKiemDinh, nguoiKiemDinh, ketQuaTongThe, lyDoKhongDat, ghiChu, trangThaiBienBan) VALUES
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('KD000011', 'Nguyên liệu', 'LONL_20260905_001', NULL, '2026-09-04 08:30:00', 'NV001', 'Đạt', NULL, 'Đường tinh luyện đạt độ tinh khiết 99.8%', 'Đã xác nhận'),
('KD000012', 'Nguyên liệu', 'LONL_20261124_002', NULL, '2026-11-24 10:00:00', 'NV013', 'Không đạt', 'Hương vani bị đục nhẹ và rò rỉ nắp 2 can nhựa', 'Yêu cầu cách ly về Kho Hàng Lỗi', 'Đã xác nhận'),
('KD000013', 'Thành phẩm', NULL, 'LOTP_20260912_001', '2026-09-12 10:00:00', 'NV001', 'Đạt', NULL, 'Danisa 454g đạt độ ẩm và độ kín thiếc', 'Đã xác nhận'),
('KD000014', 'Thành phẩm', NULL, 'LOTP_20261122_002', '2026-11-22 11:00:00', 'NV013', 'Không đạt', 'Bánh cracker AFC Lúa mì có độ ẩm 5.2% vượt chuẩn 3.5%', 'Cách ly lô TP lỗi về Kho Hàng Lỗi', 'Đã xác nhận');

<<<<<<< HEAD
-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bienbankiemke`
--

CREATE TABLE `bienbankiemke` (
  `maBienBan` varchar(30) NOT NULL COMMENT 'PK: BBKK_YYYYMMDD_xxx',
  `maDotKiemKe` varchar(30) NOT NULL,
  `maKho` varchar(20) NOT NULL,
  `ngayKiemKe` date NOT NULL,
  `nguoiKiemKe` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Nhóm kiểm kê',
  `trangThai` varchar(50) NOT NULL DEFAULT 'Đang đếm'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `bienbankiemke`
--

INSERT INTO `bienbankiemke` (`maBienBan`, `maDotKiemKe`, `maKho`, `ngayKiemKe`, `nguoiKiemKe`, `trangThai`) VALUES
('BBKK_20260828_001', 'KK_2026_T08_ALL', 'KHO_NVL_01', '2026-08-29', 'NV002', 'Đã duyệt'),
('BBKK_20260830_001', 'KK_2026_T08_ALL', 'KHO_TP_01', '2026-08-30', 'NV014', 'Đã duyệt'),
('BBKK_20260925_001', 'KK_2026_T09_NVL', 'KHO_NVL_01', '2026-09-27', 'NV002', 'Đã duyệt'),
('BBKK_20260928_001', 'KK_2026_T09_TP', 'KHO_TP_01', '2026-09-30', 'NV002', 'Đã duyệt'),
('BBKK_20261025_001', 'KK_2026_T10_TP', 'KHO_TP_01', '2026-10-26', 'NV002', 'Đang đếm'),
('BBKK_20261026_001', 'KK_2026_T10_NVL', 'KHO_NVL_01', '2026-10-26', 'NV002', 'Đang đếm'),
('BBKK_20261126_001', 'KK_2026_T10_TP', 'KHO_TP_02', '2026-11-26', 'NV014', 'Đang đếm'),
('BBKK_20261127_001', 'KK_2026_T10_NVL', 'KHO_NVL_02', '2026-11-27', 'NV014', 'Đang đếm');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bienbanthieuhang`
--

CREATE TABLE `bienbanthieuhang` (
  `maBienBan` varchar(30) NOT NULL COMMENT 'PK: BBTH_YYYYMMDD_xxx',
  `maPXK` varchar(30) NOT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiLap` varchar(20) NOT NULL,
  `noiDung` text NOT NULL,
  `soLuongThieu` decimal(12,2) NOT NULL,
  `lyDoThieu` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `bienbanthieuhang`
--

INSERT INTO `bienbanthieuhang` (`maBienBan`, `maPXK`, `ngayLap`, `nguoiLap`, `noiDung`, `soLuongThieu`, `lyDoThieu`) VALUES
('BBTH_20260915_001', 'PXK_20260915_001', '2026-09-15 10:30:00', 'NV016', 'Xuất thiếu 30 quả trứng gà Ba Huân cho PX nướng 1', 30.00, 'Khay trứng ngoài cùng bị nứt vỏ khi di chuyển xe đẩy'),
('BBTH_20260925_001', 'PXK_20260925_001', '2026-09-25 14:30:00', 'NV006', 'Giao thiếu 8 hộp bánh Danisa 454g cho Siêu thị Go!', 8.00, '8 hộp bị móp nắp thiếc khi xếp lên xe tải'),
('BBTH_20261026_001', 'PXK_20261026_002', '2026-10-26 16:30:00', 'NV006', 'Thực xuất tại cửa kho TP01 cho xe giao Co.opmart thiếu 5 hộp Danisa 200g', 5.00, 'Phát hiện 5 hộp móp nắp ở đáy kiện cuối nên giữ lại không xuất giao'),
('BBTH_20261116_001', 'PXK_20261116_001', '2026-11-16 11:45:00', 'NV005', 'Xuất thiếu 10kg đường tinh luyện cho PX đặc sản 4', 10.00, 'Phát hiện 10kg đường vón cục ở đáy bao, giữ lại không xuất'),
('BBTH_20261118_001', 'PXK_20261118_001', '2026-11-18 11:30:00', 'NV005', 'Thiếu 25kg bột mì số 8 khi xuất cấp cho Phân xưởng trộn kem số 3', 25.00, '1 bao bột mì 25kg bị rách thủng tại cửa xuất kho'),
('BBTH_20261120_001', 'PXK_20261120_001', '2026-11-20 16:20:00', 'NV006', 'Giao thiếu 15 thanh Oreo Vani cho Emart Gò Vấp', 15.00, '15 thanh bị rách màng bọc ngoài trong thùng carton');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bienbanxulychenhlech`
--

CREATE TABLE `bienbanxulychenhlech` (
  `maBienBanXuLy` varchar(30) NOT NULL COMMENT 'PK: XLxxxxxx',
  `maBienBan` varchar(30) NOT NULL,
  `ngayXuLy` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiLap` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Quản lý kho',
  `nguyenNhan` varchar(500) NOT NULL,
  `phuongAnXuLy` varchar(500) NOT NULL,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Nháp',
  `lanTrinh` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `bienbanxulychenhlech`
--

INSERT INTO `bienbanxulychenhlech` (`maBienBanXuLy`, `maBienBan`, `ngayXuLy`, `nguoiLap`, `nguyenNhan`, `phuongAnXuLy`, `trangThai`, `lanTrinh`) VALUES
('XL000001', 'BBKK_20261026_001', '2026-10-26 17:30:00', 'NV004', 'Rách bao PP 25kg bột mì số 8 ở kệ A1-K02-T01 gây rơi vãi hao hụt 5kg và ẩm 20kg', 'Điều chỉnh giảm tồn sổ sách 5kg và lập đề nghị tiêu hủy 20kg bột ẩm', 'Chờ duyệt', 1),
('XL000002', 'BBKK_20260928_001', '2026-09-30 16:00:00', 'NV003', 'Nhầm lẫn mã lô khi xuất giao ca cuối tháng 09 giữa 2 kệ B1-K01-T01 và B1-K01-T02', 'Cân bằng lại số liệu tồn kho giữa 2 vị trí kệ theo biên bản kiểm kê', 'Đã duyệt', 1),
('XL000003', 'BBKK_20260925_001', '2026-09-27 15:00:00', 'NV004', 'Ghi nhận sai đơn vị quy đổi bao 25kg sang Kg kỳ tháng 09', 'Bổ sung chứng từ đối chiếu phiếu cân kho và trình duyệt lại', 'Từ chối', 1),
('XL000005', 'BBKK_20260828_001', '2026-08-30 10:00:00', 'NV004', 'Hao hụt tự nhiên 5kg bột mì khi chiết mẻ sản xuất', 'Điều chỉnh giảm tồn sổ sách 5kg tại A1-K01-T01', 'Đã duyệt', 1),
('XL000006', 'BBKK_20260830_001', '2026-08-31 11:00:00', 'NV003', 'Lấy mẫu kiểm tra định kỳ chưa lập phiếu xuất nội bộ', 'Bị từ chối lần 1 do thiếu chữ ký xác nhận của QC', 'Từ chối', 1),
('XL000007', 'BBKK_20261127_001', '2026-11-28 08:30:00', 'NV004', 'Hao hụt 10 quả trứng gà nứt vỏ trong kho lạnh', 'Điều chỉnh giảm 10 quả và lập đề nghị tiêu hủy', 'Chờ duyệt', 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `bienbanxulyhanghong`
--

CREATE TABLE `bienbanxulyhanghong` (
  `maBienBan` varchar(30) NOT NULL COMMENT 'PK: BBHH_YYYYMMDD_xxx',
  `maPXK` varchar(30) DEFAULT NULL,
  `ngayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiLap` varchar(20) NOT NULL,
  `soLuongXuLy` decimal(12,2) NOT NULL,
  `lyDo` text NOT NULL,
  `phuongAnXuLy` text NOT NULL,
  `minhChung` text DEFAULT NULL,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Chờ duyệt'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `bienbanxulyhanghong`
--

INSERT INTO `bienbanxulyhanghong` (`maBienBan`, `maPXK`, `ngayLap`, `nguoiLap`, `soLuongXuLy`, `lyDo`, `phuongAnXuLy`, `minhChung`, `trangThai`) VALUES
('BBHH_20260925_001', 'PXK_20260925_001', '2026-09-25 15:00:00', 'NV003', 8.00, '8 hộp Danisa 454g móp nắp thiếc tại sàn xuất', 'Chuyển Kho hàng lỗi thanh lý nội bộ', 'minhchung_go_0925.jpg', 'Đã duyệt'),
('BBHH_20261018_001', NULL, '2026-10-18 10:00:00', 'NV004', 20.00, 'Bao bột mì số 8 rách góc và thấm ẩm trong quá trình lưu kho', 'Khóa tồn kho và lập đề nghị tiêu hủy', 'hinh_bot_mi_am_20261018.jpg', 'Đã duyệt'),
('BBHH_20261026_001', 'PXK_20261026_002', '2026-10-26 15:30:00', 'NV003', 15.00, 'Va chạm xe nâng làm móp vỡ 15 hộp thiếc Danisa 200g', 'Cách ly sang Kho Hàng Lỗi X1-K01-T01 và trình tiêu hủy', 'anh_hop_danisa_mop_20261026.jpg', 'Chờ duyệt'),
('BBHH_20261027_001', NULL, '2026-10-27 08:45:00', 'NV003', 40.00, 'Vỡ nứt 40 quả trứng gà tươi trong kho lạnh L1-K03-T01', 'Khóa 40 quả trứng hỏng tại vị trí L1-K03-T01, trình tiêu hủy', 'bienban_trung_vo_20261027.jpg', 'Chờ duyệt'),
('BBHH_20261116_001', 'PXK_20261116_001', '2026-11-16 13:00:00', 'NV004', 10.00, '10kg đường tinh luyện vón ẩm đáy bao tại A2-K01-T02', 'Khóa tồn chờ tiêu hủy theo quy trình ATTP', 'minhchung_duong_1116.jpg', 'Chờ duyệt'),
('BBHH_20261117_001', NULL, '2026-11-17 09:00:00', 'NV004', 10.00, 'Đề xuất thanh lý nội bộ 10 gói Cosy Mè bị xì hơi nhẹ', 'Bán thanh lý nội bộ (BGD từ chối do chưa kiểm tra an toàn thực phẩm)', 'anh_cosyme_xihoidon.jpg', 'Từ chối'),
('BBHH_20261120_001', 'PXK_20261120_001', '2026-11-20 17:00:00', 'NV003', 15.00, '15 thanh Oreo Vani rách màng bọc không thể giao Emart', 'Cách ly sang Kho hàng lỗi KHO_LOI_01', 'minhchung_oreo_1120.jpg', 'Chờ duyệt');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietdieuphoixuat`
--

CREATE TABLE `chitietdieuphoixuat` (
  `maChiTiet` varchar(30) NOT NULL COMMENT 'PK: CTDPXxxxxxx',
  `maLenh` varchar(30) NOT NULL,
  `maLoNL` varchar(30) DEFAULT NULL,
  `maLoTP` varchar(30) DEFAULT NULL,
  `maViTri` varchar(20) NOT NULL,
  `soLuongPhanBo` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietdieuphoixuat`
--

INSERT INTO `chitietdieuphoixuat` (`maChiTiet`, `maLenh`, `maLoNL`, `maLoTP`, `maViTri`, `soLuongPhanBo`) VALUES
=======
INSERT INTO chitietkiemdinh (maChiTiet, maBienBan, maTieuChi, giaTriDoThucTe, danhGia, ghiChu) VALUES
('CTKD000018', 'KD000011', 'TC000022', 'Tinh thể trắng sáng', 1, 'Đạt màu sắc'),
('CTKD000019', 'KD000011', 'TC000023', 'Khô tơi không vón', 1, 'Đạt độ khô'),
('CTKD000020', 'KD000012', 'TC000040', 'Hơi đục lắng cặn nhẹ', 0, 'Không đạt độ trong'),
('CTKD000021', 'KD000012', 'TC000042', 'Rò rỉ nắp 2/4 can', 0, 'Bao bì không kín'),
('CTKD000022', 'KD000013', 'TC000055', 'Vàng đều giòn thơm', 1, 'Đạt cảm quan'),
('CTKD000023', 'KD000013', 'TC000056', '2.9%', 1, 'Đạt độ ẩm <= 3.5%'),
('CTKD000024', 'KD000014', 'TC000072', 'Bánh hơi ỉu, kém giòn', 0, 'Không đạt cảm quan'),
('CTKD000025', 'KD000014', 'TC000073', '5.2%', 0, 'Vượt ngưỡng độ ẩm <= 3.5%');


-- =====================================================================
-- BỔ SUNG 8 PHIẾU YÊU CẦU NHẬP THÀNH PHẨM (ĐỦ 10 DÒNG TEST PHÂN TRANG UC 3.1)
-- Dùng INSERT IGNORE để chạy lại nhiều lần không bị lỗi trùng khóa
-- =====================================================================

-- 1. Thêm 8 Phiếu yêu cầu nhập thành phẩm mới
INSERT IGNORE INTO phieuyeucaunhap
(maPhieuYeuCau, ngayYeuCau, ngayGiaoDuKien, nguoiYeuCau, loaiYeuCau, maNCC, maKeHoach, maChungTuGoc, trangThai) VALUES
('PYCN_20261129_001', '2026-11-29', '2026-11-30', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026110105', 'SX-PX1-20261129', 'Đã kiểm định - Đạt'),
('PYCN_20261128_001', '2026-11-28', '2026-11-29', 'Trần Thanh Toàn', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026100101', 'SX-PX1-20261128', 'Đã kiểm định - Không đạt'),
('PYCN_20261127_001', '2026-11-27', '2026-11-28', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101002', 'SX-PX2-20261127', 'Đã kiểm định - Đạt'),
('PYCN_20261126_001', '2026-11-26', '2026-11-27', 'Trần Thanh Toàn', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101503', 'SX-PX3-20261126', 'Đang điều phối'),
('PYCN_20261125_001', '2026-11-25', '2026-11-26', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026102004', 'SX-PX4-20261125', 'Đang điều phối'),
('PYCN_20261124_002', '2026-11-24', '2026-11-25', 'Trần Thanh Toàn', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101503', 'SX-PX3-20261124', 'Đã kiểm định - Đạt'),
('PYCN_20261123_002', '2026-11-23', '2026-11-24', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026102004', 'SX-PX4-20261123', 'Đã kiểm định - Không đạt'),
('PYCN_20261122_002', '2026-11-22', '2026-11-23', 'Trần Thanh Toàn', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026110105', 'SX-PX1-20261122', 'Đã điều phối');

-- 2. Thêm các Lô thành phẩm tương ứng (Đạt, Không đạt, Chờ kiểm định)
INSERT IGNORE INTO lothanhpham
(maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
-- Phiếu 1: 2 lô Đạt
('LOTP_20261129_001', 'TP001', 'KHSX2026110105', '2026-11-28', '2027-05-28', 800.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261129_002', 'TP002', 'KHSX2026110105', '2026-11-28', '2027-05-28', 450.00, 0.00, 'Đạt', 'Chờ điều phối'),
-- Phiếu 2: 1 lô Không đạt (test điều phối về Kho Hàng lỗi)
('LOTP_20261128_001', 'TP003', 'KHSX2026100101', '2026-11-27', '2027-05-27', 180.00, 0.00, 'Không đạt', 'Chờ điều phối'),
-- Phiếu 3: 1 lô Đạt + 1 lô Không đạt (test phân bổ 2 loại kho trong cùng 1 phiếu)
('LOTP_20261127_001', 'TP004', 'KHSX2026101002', '2026-11-26', '2027-05-26', 1000.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261127_002', 'TP005', 'KHSX2026101002', '2026-11-26', '2027-05-26', 120.00, 0.00, 'Không đạt', 'Chờ điều phối'),
-- Phiếu 4 (Đang điều phối): 1 lô đã điều phối + 1 lô Đạt còn lại chờ điều phối
('LOTP_20261126_001', 'TP006', 'KHSX2026101503', '2026-11-25', '2027-04-25', 1200.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261126_002', 'TP007', 'KHSX2026101503', '2026-11-25', '2027-04-25', 600.00, 0.00, 'Đạt', 'Chờ điều phối'),
-- Phiếu 5 (Đang điều phối): 1 lô Đạt + 1 lô Chờ kiểm định (test khóa dòng chưa QC)
('LOTP_20261125_001', 'TP010', 'KHSX2026102004', '2026-11-24', '2027-03-24', 500.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261125_002', 'TP011', 'KHSX2026102004', '2026-11-24', '2027-02-24', 350.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
-- Phiếu 6: 2 lô Đạt
('LOTP_20261124_011', 'TP008', 'KHSX2026101503', '2026-11-23', '2027-05-23', 900.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261124_012', 'TP009', 'KHSX2026101503', '2026-11-23', '2027-05-23', 750.00, 0.00, 'Đạt', 'Chờ điều phối'),
-- Phiếu 7: 1 lô Không đạt
('LOTP_20261123_011', 'TP012', 'KHSX2026102004', '2026-11-22', '2027-04-22', 200.00, 0.00, 'Không đạt', 'Chờ điều phối'),
-- Phiếu 8 (Đã điều phối xong): 2 lô đã chuyển sang Chờ nhập kho
('LOTP_20261122_011', 'TP001', 'KHSX2026110105', '2026-11-21', '2027-05-21', 700.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261122_012', 'TP004', 'KHSX2026110105', '2026-11-21', '2027-05-21', 850.00, 0.00, 'Đạt', 'Chờ nhập kho');

-- 3. Thêm Chi tiết yêu cầu nhập cho 8 phiếu trên
INSERT IGNORE INTO chitietyeucaunhap
(maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh, quyCachDongGoi, maLo, trangThai) VALUES
('CTYCN000101', 'PYCN_20261129_001', NULL, 'TP001', 800.00, 'Hộp', '24 hộp/thùng', 'LOTP_20261129_001', 'Chờ xử lý'),
('CTYCN000102', 'PYCN_20261129_001', NULL, 'TP002', 450.00, 'Hộp', '12 hộp/thùng', 'LOTP_20261129_002', 'Chờ xử lý'),
('CTYCN000103', 'PYCN_20261128_001', NULL, 'TP003', 180.00, 'Hộp', '6 hộp/thùng (Lỗi kín khí)', 'LOTP_20261128_001', 'Chờ xử lý'),
('CTYCN000104', 'PYCN_20261127_001', NULL, 'TP004', 1000.00, 'Gói', '20 gói/thùng', 'LOTP_20261127_001', 'Chờ xử lý'),
('CTYCN000105', 'PYCN_20261127_001', NULL, 'TP005', 120.00, 'Gói', '24 gói/thùng (Bánh cháy cạnh)', 'LOTP_20261127_002', 'Chờ xử lý'),
('CTYCN000106', 'PYCN_20261126_001', NULL, 'TP006', 1200.00, 'Thanh', '24 thanh/thùng', 'LOTP_20261126_001', 'Đã điều phối'),
('CTYCN000107', 'PYCN_20261126_001', NULL, 'TP007', 600.00, 'Hộp', '12 hộp/thùng', 'LOTP_20261126_002', 'Chờ xử lý'),
('CTYCN000108', 'PYCN_20261125_001', NULL, 'TP010', 500.00, 'Gói', '24 gói/thùng', 'LOTP_20261125_001', 'Chờ xử lý'),
('CTYCN000109', 'PYCN_20261125_001', NULL, 'TP011', 350.00, 'Hộp', '12 hộp/thùng', 'LOTP_20261125_002', 'Chờ xử lý'),
('CTYCN000110', 'PYCN_20261124_002', NULL, 'TP008', 900.00, 'Hộp', '16 hộp/thùng', 'LOTP_20261124_011', 'Chờ xử lý'),
('CTYCN000111', 'PYCN_20261124_002', NULL, 'TP009', 750.00, 'Hộp', '16 hộp/thùng', 'LOTP_20261124_012', 'Chờ xử lý'),
('CTYCN000112', 'PYCN_20261123_002', NULL, 'TP012', 200.00, 'Hộp', '20 hộp/thùng (Chảy chip socola)', 'LOTP_20261123_011', 'Chờ xử lý'),
('CTYCN000113', 'PYCN_20261122_002', NULL, 'TP001', 700.00, 'Hộp', '24 hộp/thùng', 'LOTP_20261122_011', 'Đã điều phối'),
('CTYCN000114', 'PYCN_20261122_002', NULL, 'TP004', 850.00, 'Gói', '20 gói/thùng', 'LOTP_20261122_012', 'Đã điều phối');

-- 4. Thêm Lệnh điều phối nhập tương ứng cho các lô đã điều phối (Phiếu 4 & Phiếu 8)
INSERT IGNORE INTO lenhdieuphoinhap
(maLenhDieuPhoi, maPhieuYeuCau, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai) VALUES
('LDPN_20261126_001', 'PYCN_20261126_001', NULL, 'LOTP_20261126_001', 'KHO_TP_04', 1200.00, '2026-11-26 10:00:00', 'NV004', 'Điều phối trước lô Oreo Vani 133g về Kho TP 04', 'Chờ nhập kho'),
('LDPN_20261122_001', 'PYCN_20261122_002', NULL, 'LOTP_20261122_011', 'KHO_TP_01', 700.00, '2026-11-22 09:30:00', 'NV003', 'Điều phối Danisa 200g vào Kho TP 01', 'Chờ nhập kho'),
('LDPN_20261122_002', 'PYCN_20261122_002', NULL, 'LOTP_20261122_012', 'KHO_TP_02', 850.00, '2026-11-22 09:35:00', 'NV003', 'Tách Cosy Marie 300g sang Kho TP 02', 'Chờ nhập kho');

-- =========================================================================
-- MIGRATION BẢNG THỨ 42: chitietphieunhap (NHẬP ĐA KỆ ĐỐI XỨNG chitietphieuxuat)
-- =========================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Tạo bảng chitietphieunhap
DROP TABLE IF EXISTS chitietphieunhap;
CREATE TABLE chitietphieunhap (
  maChiTiet   VARCHAR(30)   NOT NULL COMMENT 'PK: CTPN_xxxxx',
  maPNK       VARCHAR(30)   NOT NULL COMMENT 'FK -> phieunhapkho(maPNK)',
  maViTri     VARCHAR(20)   NOT NULL COMMENT 'FK -> vitrikho(maViTri) xác định ô kệ cất hàng',
  soLuongNhap DECIMAL(12,2) NOT NULL COMMENT 'Số lượng thực tế xếp vào ô kệ này',
  PRIMARY KEY (maChiTiet),
  UNIQUE KEY uq_ctpn_pnk_vitri (maPNK, maViTri),
  KEY fk_ctpn_vitri (maViTri),
  CONSTRAINT fk_ctpn_pnk   FOREIGN KEY (maPNK)   REFERENCES phieunhapkho (maPNK) ON DELETE CASCADE,
  CONSTRAINT fk_ctpn_vitri FOREIGN KEY (maViTri) REFERENCES vitrikho (maViTri),
  CONSTRAINT chk_ctpn_sl   CHECK (soLuongNhap > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Chi tiết phân bổ hàng thực nhập vào từng vị trí kệ (1 phiếu nhập nhiều kệ)';

-- 2. Chuyển toàn bộ dữ liệu vị trí cũ từ phieunhapkho sang chitietphieunhap
INSERT INTO chitietphieunhap (maChiTiet, maPNK, maViTri, soLuongNhap)
SELECT
  CONCAT('CTPN_', LPAD(ROW_NUMBER() OVER (ORDER BY maPNK), 5, '0')),
  maPNK,
  maViTri,
  slThucNhap
FROM phieunhapkho
WHERE maViTri IS NOT NULL;

-- Gỡ cột maViTri đơn lẻ khỏi bảng cha phieunhapkho
ALTER TABLE phieunhapkho
  DROP FOREIGN KEY fk_pnk_vitri,
  DROP INDEX fk_pnk_vitri,
  DROP COLUMN maViTri;

-- 3. Bổ sung thêm kệ trống để test chia đa kệ nhiều phiếu liên tục
INSERT IGNORE INTO vitrikho (maViTri, maKho, day, ke, tang, sucChuaKhaDung, trangThaiSuDung, trangThaiChuaHang) VALUES
('B3-K01-T01', 'KHO_TP_01', 'B3', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('B3-K01-T02', 'KHO_TP_01', 'B3', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('B3-K01-T03', 'KHO_TP_01', 'B3', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('B3-K02-T01', 'KHO_TP_01', 'B3', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('B3-K02-T02', 'KHO_TP_01', 'B3', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('B3-K02-T03', 'KHO_TP_01', 'B3', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('B3-K03-T01', 'KHO_TP_01', 'B3', 'K03', 'T01', 1000, 'Trống', 'Khả dụng'),
('B3-K03-T02', 'KHO_TP_01', 'B3', 'K03', 'T02', 1000, 'Trống', 'Khả dụng'),
('B3-K03-T03', 'KHO_TP_01', 'B3', 'K03', 'T03', 1000, 'Trống', 'Khả dụng'),
('C2-K01-T01', 'KHO_TP_02', 'C2', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('C2-K01-T02', 'KHO_TP_02', 'C2', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('C2-K01-T03', 'KHO_TP_02', 'C2', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('A3-K01-T01', 'KHO_NVL_01', 'A3', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('A3-K01-T02', 'KHO_NVL_01', 'A3', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('A3-K01-T03', 'KHO_NVL_01', 'A3', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('A3-K02-T01', 'KHO_NVL_01', 'A3', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('A3-K02-T02', 'KHO_NVL_01', 'A3', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('A3-K02-T03', 'KHO_NVL_01', 'A3', 'K02', 'T03', 1000, 'Trống', 'Khả dụng');

-- 4. Làm dày dữ liệu mẫu đa kệ cho các phiếu nhập đã hoàn tất
UPDATE chitietphieunhap
SET soLuongNhap = 800.00
WHERE maPNK = 'PNK_20261006_001' AND maViTri = 'B2-K02-T01';

INSERT IGNORE INTO chitietphieunhap (maChiTiet, maPNK, maViTri, soLuongNhap) VALUES
('CTPN_90001', 'PNK_20261006_001', 'B2-K02-T02', 700.00),
('CTPN_90002', 'PNK_20261006_001', 'B2-K02-T03', 480.00);

INSERT IGNORE INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LOTP_20261015_099', 'TP001', 'KHSX2026100101', '2026-10-14', '2027-04-14', 2400.00, 2400.00, 'Đạt', 'Đã lưu kho');

INSERT IGNORE INTO lenhdieuphoinhap (maLenhDieuPhoi, maPhieuYeuCau, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai) VALUES
('LDPN_20261015_001', 'PYCN_20261025_001', NULL, 'LOTP_20261015_099', 'KHO_TP_01', 2400.00, '2026-10-15 08:00:00', 'NV003', 'Phân bổ mẻ lớn 2.400 hộp chia 3 kệ dãy B1', 'Đã nhập kho');

INSERT IGNORE INTO phieunhapkho (maPNK, maLenhDieuPhoi, ngayNhapThucTe, nguoiLap, slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai) VALUES
('PNK_TP_20261015_001', 'LDPN_20261015_001', '2026-10-15 10:30:00', 'NV006', 2400.00, 0.00, NULL, 'Đã xếp đủ 2.400 hộp lên 3 kệ Dãy B1', 'Hoàn tất');

INSERT IGNORE INTO chitietphieunhap (maChiTiet, maPNK, maViTri, soLuongNhap) VALUES
('CTPN_90003', 'PNK_TP_20261015_001', 'B3-K03-T01', 1000.00),
('CTPN_90004', 'PNK_TP_20261015_001', 'B3-K03-T02', 1000.00),
('CTPN_90005', 'PNK_TP_20261015_001', 'B3-K03-T03', 400.00);

INSERT IGNORE INTO tonkho (maTonKho, maLoNL, maLoTP, maViTri, slTon, soLuongTamGiu, ngayCapNhat, trangThai) VALUES
('TK_TP_MULTI_01', NULL, 'LOTP_20261015_099', 'B3-K03-T01', 1000.00, 0.00, '2026-10-15 10:30:00', 'Khả dụng'),
('TK_TP_MULTI_02', NULL, 'LOTP_20261015_099', 'B3-K03-T02', 1000.00, 0.00, '2026-10-15 10:30:00', 'Khả dụng'),
('TK_TP_MULTI_03', NULL, 'LOTP_20261015_099', 'B3-K03-T03', 400.00, 0.00, '2026-10-15 10:30:00', 'Khả dụng');

UPDATE vitrikho SET trangThaiSuDung = 'Đầy', trangThaiChuaHang = 'Khả dụng'
WHERE maViTri IN ('B3-K03-T01', 'B3-K03-T02');
UPDATE vitrikho SET trangThaiSuDung = 'Đang chứa', trangThaiChuaHang = 'Khả dụng'
WHERE maViTri = 'B3-K03-T03';


INSERT IGNORE INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LOTP_20261128_099', 'TP004', 'KHSX2026110105', '2026-11-28', '2027-05-28', 2500.00, 0.00, 'Đạt', 'Chờ nhập kho');

INSERT IGNORE INTO lenhdieuphoinhap (maLenhDieuPhoi, maPhieuYeuCau, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai) VALUES
('LDPN_20261128_099', 'PYCN_20261122_001', NULL, 'LOTP_20261128_099', 'KHO_TP_05', 2500.00, '2026-11-28 08:30:00', 'NV003', 'Lô xuất khẩu cuối năm 2.500 hộp bánh Cosy Marie', 'Chờ nhập kho');


SET FOREIGN_KEY_CHECKS = 0;

-- =========================================================================
-- TÁCH RÕ 27 CHỨC NĂNG ĐỘC LẬP (1-1 VỚI 27 MÀN HÌNH & ĐÚNG USE CASE DIAGRAM)
-- =========================================================================
DELETE FROM phanquyen;
DELETE FROM chucnang;

INSERT INTO chucnang (maChucNang, tenChucNang, maModule, tenModule) VALUES
-- MOD01: Quản trị hệ thống
('CN005', 'Quản lý tài khoản người dùng',               'MOD01', 'Quản trị hệ thống'),
('CN009', 'Quản lý vai trò và phân quyền',              'MOD01', 'Quản trị hệ thống'),

-- MOD02: Nguyên liệu & Nhập xuất NVL
('CN001', 'Tiếp nhận phiếu yêu cầu từ Excel',     'MOD02', 'Quản lý Nguyên liệu'),
('CN002', 'Quản lý danh mục nguyên liệu',               'MOD02', 'Quản lý Nguyên liệu'),
('CN003', 'Điều phối nhập nguyên liệu',                 'MOD02', 'Quản lý Nguyên liệu'),
('CN004', 'Lập phiếu nhập nguyên liệu',                 'MOD02', 'Quản lý Nguyên liệu'),
('CN008', 'Điều phối xuất nguyên liệu theo FEFO',       'MOD02', 'Quản lý Nguyên liệu'),
('CN007', 'Lập phiếu xuất nguyên liệu',                 'MOD02', 'Quản lý Nguyên liệu'),

-- MOD03: Thành phẩm & Nhập xuất TP
('CN011', 'Quản lý danh mục thành phẩm',                'MOD03', 'Quản lý Thành phẩm'),
('CN010', 'Điều phối nhập thành phẩm',                  'MOD03', 'Quản lý Thành phẩm'),
('CN019', 'Lập phiếu nhập thành phẩm',                  'MOD03', 'Quản lý Thành phẩm'),
('CN012', 'Điều phối xuất thành phẩm theo FEFO',        'MOD03', 'Quản lý Thành phẩm'),
('CN020', 'Lập phiếu xuất thành phẩm',                  'MOD03', 'Quản lý Thành phẩm'),

-- MOD04: Kho bãi & Xử lý sự cố
('CN015', 'Quản lý danh sách kho',                      'MOD04', 'Kho bãi & Xử lý sự cố'),
('CN021', 'Quản lý vị trí hàng hóa',                    'MOD04', 'Kho bãi & Xử lý sự cố'),
('CN013', 'Xử lý hàng hư hỏng / Đề nghị tiêu hủy',      'MOD04', 'Kho bãi & Xử lý sự cố'),
('CN018', 'Xử lý chênh lệch sau kiểm kê',               'MOD04', 'Kho bãi & Xử lý sự cố'),
('CN022', 'Lập phiếu xuất kho tiêu hủy',                'MOD04', 'Kho bãi & Xử lý sự cố'),

-- MOD05: Kiểm định QC & Kiểm kê
('CN017', 'Lập biên bản kiểm định nguyên liệu',         'MOD05', 'Kiểm định QC & Kiểm kê'),
('CN023', 'Lập biên bản kiểm định thành phẩm',          'MOD05', 'Kiểm định QC & Kiểm kê'),
('CN016', 'Lập biên bản kiểm kê thực địa',              'MOD05', 'Kiểm định QC & Kiểm kê'),

-- MOD06: Phê duyệt Ban giám đốc & Báo cáo
('CN014', 'Phê duyệt yêu cầu xuất bổ sung',             'MOD06', 'Phê duyệt & Báo cáo'),
('CN024', 'Phê duyệt xử lý sau kiểm kê và tiêu hủy',    'MOD06', 'Phê duyệt & Báo cáo'),
('CN025', 'Ban hành kế hoạch kiểm kê',                  'MOD06', 'Phê duyệt & Báo cáo'),
('CN006', 'Xem báo cáo thống kê nhập/xuất',             'MOD06', 'Phê duyệt & Báo cáo'),
('CN026', 'Xem báo cáo tồn kho',                        'MOD06', 'Phê duyệt & Báo cáo'),
('CN027', 'Xem báo cáo thống kê tổng hợp (BGD)',        'MOD06', 'Phê duyệt & Báo cáo');

-- Cấp lại ma trận phân quyền chuẩn xác cho 6 vai trò (VT01..VT06)
INSERT INTO phanquyen (maVaiTro, maChucNang, xem, them, sua, xoa, duyet) VALUES
-- VT01: Quản trị viên (2 chức năng)
('VT01', 'CN005', 1, 1, 1, 1, 0),
('VT01', 'CN009', 1, 1, 1, 1, 1),

-- VT02: Quản lý kho (12 chức năng — KHÔNG có CN027 của Ban giám đốc)
('VT02', 'CN001', 1, 1, 1, 1, 0),
('VT02', 'CN002', 1, 1, 1, 1, 0),
('VT02', 'CN003', 1, 1, 1, 0, 1),
('VT02', 'CN008', 1, 1, 1, 0, 1),
('VT02', 'CN011', 1, 1, 1, 1, 0),
('VT02', 'CN010', 1, 1, 1, 0, 1),
('VT02', 'CN012', 1, 1, 1, 0, 1),
('VT02', 'CN015', 1, 1, 1, 0, 0),
('VT02', 'CN021', 1, 1, 1, 0, 0),
('VT02', 'CN013', 1, 1, 1, 0, 0),
('VT02', 'CN018', 1, 1, 1, 0, 0),
('VT02', 'CN006', 1, 0, 0, 0, 0),
('VT02', 'CN026', 1, 0, 0, 0, 0),

-- VT03: Nhân viên kho (6 chức năng thực thi)
('VT03', 'CN004', 1, 1, 0, 0, 0),
('VT03', 'CN007', 1, 1, 0, 0, 0),
('VT03', 'CN019', 1, 1, 0, 0, 0),
('VT03', 'CN020', 1, 1, 0, 0, 0),
('VT03', 'CN022', 1, 1, 0, 0, 0),

-- VT04: Nhóm kiểm kê (1 chức năng)
('VT04', 'CN016', 1, 1, 1, 0, 0),

-- VT05: Bộ phận QC (2 chức năng)
('VT05', 'CN017', 1, 1, 1, 0, 1),
('VT05', 'CN023', 1, 1, 1, 0, 1),

-- VT06: Ban giám đốc (4 chức năng — CHỈ có 1 báo cáo CN027)
('VT06', 'CN014', 1, 0, 0, 0, 1),
('VT06', 'CN024', 1, 0, 0, 0, 1),
('VT06', 'CN025', 1, 1, 1, 0, 1),
('VT06', 'CN027', 1, 0, 0, 0, 0);



-- =========================================================================
-- SEED DATA UC 4.2: LẬP PHIẾU XUẤT THÀNH PHẨM (quanlykho_vuotqua)
-- =========================================================================
SET FOREIGN_KEY_CHECKS = 0;

INSERT IGNORE INTO vitrikho (maViTri, maKho, day, ke, tang, sucChuaKhaDung, trangThaiSuDung, trangThaiChuaHang) VALUES
('B1-K05-T01', 'KHO_TP_01', 'B1', 'K05', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K05-T02', 'KHO_TP_01', 'B1', 'K05', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K05-T03', 'KHO_TP_01', 'B1', 'K05', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K06-T01', 'KHO_TP_01', 'B1', 'K06', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K06-T02', 'KHO_TP_01', 'B1', 'K06', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K06-T03', 'KHO_TP_01', 'B1', 'K06', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K07-T01', 'KHO_TP_01', 'B1', 'K07', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K02-T01', 'KHO_TP_02', 'C1', 'K02', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K02-T02', 'KHO_TP_02', 'C1', 'K02', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K02-T03', 'KHO_TP_02', 'C1', 'K02', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K03-T01', 'KHO_TP_02', 'C1', 'K03', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K03-T02', 'KHO_TP_02', 'C1', 'K03', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K03-T03', 'KHO_TP_02', 'C1', 'K03', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K04-T01', 'KHO_TP_02', 'C1', 'K04', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K04-T02', 'KHO_TP_02', 'C1', 'K04', 'T02', 1000, 'Đang chứa', 'Khả dụng');

UPDATE vitrikho SET trangThaiSuDung = 'Đang chứa', trangThaiChuaHang = 'Khả dụng'
WHERE maViTri IN (
  'B1-K02-T03', 'B1-K05-T01', 'B1-K05-T02', 'B1-K05-T03',
  'B1-K06-T01', 'B1-K06-T02', 'B1-K06-T03', 'B1-K07-T01',
  'C1-K01-T03', 'C1-K02-T01', 'C1-K02-T02', 'C1-K02-T03',
  'C1-K03-T01', 'C1-K03-T02', 'C1-K03-T03', 'C1-K04-T01', 'C1-K04-T02'
);

INSERT IGNORE INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LOTP_20261201_001', 'TP001', 'KHSX2026100101', '2026-10-10', '2027-04-10', 600.00, 600.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_002', 'TP002', 'KHSX2026100101', '2026-10-12', '2027-04-12', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_003', 'TP008', 'KHSX2026101002', '2026-10-14', '2027-04-14', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_004', 'TP004', 'KHSX2026101002', '2026-09-15', '2027-01-15', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_005', 'TP004', 'KHSX2026101002', '2026-10-20', '2027-03-20', 700.00, 700.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_006', 'TP006', 'KHSX2026101503', '2026-10-16', '2027-04-16', 600.00, 600.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_007', 'TP008', 'KHSX2026101002', '2026-10-17', '2027-04-17', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_008', 'TP010', 'KHSX2026102004', '2026-10-18', '2027-04-18', 400.00, 400.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_009', 'TP001', 'KHSX2026100101', '2026-10-01', '2027-04-01', 600.00, 250.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_010', 'TP010', 'KHSX2026102004', '2026-10-18', '2027-04-18', 600.00, 600.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_011', 'TP001', 'KHSX2026100101', '2026-10-19', '2027-04-19', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_012', 'TP006', 'KHSX2026101503', '2026-10-20', '2027-04-20', 700.00, 700.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_013', 'TP004', 'KHSX2026101002', '2026-09-20', '2027-01-20', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_014', 'TP004', 'KHSX2026101002', '2026-10-25', '2027-03-25', 600.00, 600.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_015', 'TP002', 'KHSX2026100101', '2026-10-21', '2027-04-21', 400.00, 400.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_016', 'TP008', 'KHSX2026101002', '2026-10-22', '2027-04-22', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_017', 'TP010', 'KHSX2026102004', '2026-10-23', '2027-04-23', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_018', 'TP006', 'KHSX2026101503', '2026-10-02', '2027-04-02', 700.00, 300.00, 'Đạt', 'Đã lưu kho');

INSERT IGNORE INTO tonkho (maTonKho, maLoNL, maLoTP, maViTri, slTon, soLuongTamGiu, ngayCapNhat, trangThai) VALUES
('TK_20261201_001', NULL, 'LOTP_20261201_001', 'B1-K02-T03', 600.00, 300.00, '2026-12-01 08:00:00', 'Đang giữ'),
('TK_20261201_002', NULL, 'LOTP_20261201_002', 'B1-K05-T01', 500.00, 200.00, '2026-12-01 08:15:00', 'Đang giữ'),
('TK_20261201_003', NULL, 'LOTP_20261201_003', 'B1-K04-T02', 500.00, 250.00, '2026-12-01 08:15:00', 'Đang giữ'),
('TK_20261201_004', NULL, 'LOTP_20261201_004', 'B1-K05-T02', 500.00, 500.00, '2026-12-01 08:30:00', 'Đang giữ'),
('TK_20261201_005', NULL, 'LOTP_20261201_005', 'B1-K05-T03', 700.00, 400.00, '2026-12-01 08:30:00', 'Đang giữ'),
('TK_20261201_006', NULL, 'LOTP_20261201_006', 'B1-K06-T01', 600.00, 300.00, '2026-12-01 08:45:00', 'Đang giữ'),
('TK_20261201_007', NULL, 'LOTP_20261201_007', 'B1-K06-T02', 500.00, 200.00, '2026-12-01 08:45:00', 'Đang giữ'),
('TK_20261201_008', NULL, 'LOTP_20261201_008', 'B1-K06-T03', 400.00, 150.00, '2026-12-01 08:45:00', 'Đang giữ'),
('TK_20261201_009', NULL, 'LOTP_20261201_009', 'B1-K07-T01', 250.00,   0.00, '2026-11-29 15:00:00', 'Khả dụng'),
('TK_20261201_010', NULL, 'LOTP_20261201_010', 'C1-K01-T03', 600.00, 250.00, '2026-12-01 09:00:00', 'Đang giữ'),
('TK_20261201_011', NULL, 'LOTP_20261201_011', 'C1-K02-T01', 500.00, 200.00, '2026-12-01 09:15:00', 'Đang giữ'),
('TK_20261201_012', NULL, 'LOTP_20261201_012', 'C1-K02-T02', 700.00, 350.00, '2026-12-01 09:15:00', 'Đang giữ'),
('TK_20261201_013', NULL, 'LOTP_20261201_013', 'C1-K02-T03', 500.00, 500.00, '2026-12-01 09:30:00', 'Đang giữ'),
('TK_20261201_014', NULL, 'LOTP_20261201_014', 'C1-K03-T01', 600.00, 350.00, '2026-12-01 09:30:00', 'Đang giữ'),
('TK_20261201_015', NULL, 'LOTP_20261201_015', 'C1-K03-T02', 400.00, 150.00, '2026-12-01 09:45:00', 'Đang giữ'),
('TK_20261201_016', NULL, 'LOTP_20261201_016', 'C1-K03-T03', 500.00, 250.00, '2026-12-01 09:45:00', 'Đang giữ'),
('TK_20261201_017', NULL, 'LOTP_20261201_017', 'C1-K04-T01', 500.00, 200.00, '2026-12-01 09:45:00', 'Đang giữ'),
('TK_20261201_018', NULL, 'LOTP_20261201_018', 'C1-K04-T02', 300.00,   0.00, '2026-11-29 16:00:00', 'Khả dụng');

INSERT IGNORE INTO phieuyeucauxuat (maPhieuYeuCau, loaiYeuCau, maKeHoach, xuongYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai) VALUES
('PYCX_20261201_001', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Co.opmart Quận 1',    '2026-12-01', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn hàng 300 hộp Danisa 200g đầu tháng 12', 300.00, 'Đã điều phối'),
('PYCX_20261201_002', 'Xuất thành phẩm', NULL, 'Chuỗi Cửa hàng WinMart+ TP.HCM',       '2026-12-01', 'Chuyên viên Đỗ Quốc Nam',     'Giao đơn combo Danisa 454g và Cracker AFC Lúa mì', 450.00, 'Đã điều phối'),
('PYCX_20261201_003', 'Xuất thành phẩm', NULL, 'Tổng kho Phân phối Miền Đông',        '2026-12-01', 'Giám đốc thu mua Vũ Hồng Quân','Xuất số lượng lớn 900 gói Cosy Marie theo FEFO đa lô', 900.00, 'Đã điều phối'),
('PYCX_20261201_004', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Emart Phan Văn Trị', '2026-12-01', 'Trưởng phòng KD Phạm Thu Hà', 'Đơn hàng combo 3 dòng bánh Oreo, AFC và Bánh quy dừa', 650.00, 'Đã điều phối'),
('PYCX_20261201_005', 'Xuất thành phẩm', NULL, 'Nhà phân phối Đặc sản Bến Tre',        '2026-12-01', 'Chuyên viên Đỗ Quốc Nam',     'Giao 250 gói Bánh quy dừa nướng giòn Bến Tre 180g', 250.00, 'Đã điều phối'),
('PYCX_20261201_006', 'Xuất thành phẩm', NULL, 'Chuỗi Bách Hóa Xanh Thủ Đức',          '2026-12-01', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn combo Danisa 200g và Oreo Vani 133g', 550.00, 'Đã điều phối'),
('PYCX_20261201_007', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Go! Bình Dương',     '2026-12-01', 'Giám đốc thu mua Vũ Hồng Quân','Xuất 850 gói Cosy Marie 300g từ 2 lô theo thứ tự FEFO', 850.00, 'Đã điều phối'),
('PYCX_20261201_008', 'Xuất thành phẩm', NULL, 'Hệ thống AEON Mall Tân Phú',           '2026-12-01', 'Trưởng phòng KD Phạm Thu Hà', 'Đơn hàng combo 3 mặt hàng Danisa 454g, AFC và Bánh quy dừa', 600.00, 'Đã điều phối'),
('PYCX_20261129_001', 'Xuất thành phẩm', NULL, 'Siêu thị Lotte Mart Nam Sài Gòn',      '2026-11-29', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn Danisa 200g đợt cuối tháng 11', 350.00, 'Hoàn tất'),
('PYCX_20261129_002', 'Xuất thành phẩm', NULL, 'Hệ thống Mega Market An Phú',          '2026-11-29', 'Chuyên viên Đỗ Quốc Nam',     'Giao đơn Oreo Vani 133g đợt cuối tháng 11', 400.00, 'Hoàn tất');

INSERT IGNORE INTO chitietyeucauxuat (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh) VALUES
('CTYCX_UC42_001', 'PYCX_20261201_001', NULL, 'TP001', 300.00, 'Hộp'),
('CTYCX_UC42_002', 'PYCX_20261201_002', NULL, 'TP002', 200.00, 'Hộp'),
('CTYCX_UC42_003', 'PYCX_20261201_002', NULL, 'TP008', 250.00, 'Hộp'),
('CTYCX_UC42_004', 'PYCX_20261201_003', NULL, 'TP004', 900.00, 'Gói'),
('CTYCX_UC42_005', 'PYCX_20261201_004', NULL, 'TP006', 300.00, 'Thanh'),
('CTYCX_UC42_006', 'PYCX_20261201_004', NULL, 'TP008', 200.00, 'Hộp'),
('CTYCX_UC42_007', 'PYCX_20261201_004', NULL, 'TP010', 150.00, 'Gói'),
('CTYCX_UC42_008', 'PYCX_20261201_005', NULL, 'TP010', 250.00, 'Gói'),
('CTYCX_UC42_009', 'PYCX_20261201_006', NULL, 'TP001', 200.00, 'Hộp'),
('CTYCX_UC42_010', 'PYCX_20261201_006', NULL, 'TP006', 350.00, 'Thanh'),
('CTYCX_UC42_011', 'PYCX_20261201_007', NULL, 'TP004', 850.00, 'Gói'),
('CTYCX_UC42_012', 'PYCX_20261201_008', NULL, 'TP002', 150.00, 'Hộp'),
('CTYCX_UC42_013', 'PYCX_20261201_008', NULL, 'TP008', 250.00, 'Hộp'),
('CTYCX_UC42_014', 'PYCX_20261201_008', NULL, 'TP010', 200.00, 'Gói'),
('CTYCX_UC42_015', 'PYCX_20261129_001', NULL, 'TP001', 350.00, 'Hộp'),
('CTYCX_UC42_016', 'PYCX_20261129_002', NULL, 'TP006', 400.00, 'Thanh');

INSERT IGNORE INTO lenhdieuphoixuat (maLenh, maPhieuYeuCau, maKho, ngayDieuPhoi, nguoiDieuPhoi, trangThai) VALUES
('LDPX_20261201_001', 'PYCX_20261201_001', 'KHO_TP_01', '2026-12-01 08:00:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261201_002', 'PYCX_20261201_002', 'KHO_TP_01', '2026-12-01 08:15:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261201_003', 'PYCX_20261201_003', 'KHO_TP_01', '2026-12-01 08:30:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261201_004', 'PYCX_20261201_004', 'KHO_TP_01', '2026-12-01 08:45:00', 'NV011', 'Chờ xuất kho'),
('LDPX_20261129_001', 'PYCX_20261129_001', 'KHO_TP_01', '2026-11-29 10:00:00', 'NV003', 'Hoàn tất xuất kho'),
('LDPX_20261201_005', 'PYCX_20261201_005', 'KHO_TP_02', '2026-12-01 09:00:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261201_006', 'PYCX_20261201_006', 'KHO_TP_02', '2026-12-01 09:15:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261201_007', 'PYCX_20261201_007', 'KHO_TP_02', '2026-12-01 09:30:00', 'NV011', 'Chờ xuất kho'),
('LDPX_20261201_008', 'PYCX_20261201_008', 'KHO_TP_02', '2026-12-01 09:45:00', 'NV011', 'Chờ xuất kho'),
('LDPX_20261129_002', 'PYCX_20261129_002', 'KHO_TP_02', '2026-11-29 11:00:00', 'NV003', 'Hoàn tất xuất kho');

INSERT IGNORE INTO chitietdieuphoixuat (maChiTiet, maLenh, maLoNL, maLoTP, maViTri, soLuongPhanBo) VALUES
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('CTDPX_UC42_001', 'LDPX_20261201_001', NULL, 'LOTP_20261201_001', 'B1-K02-T03', 300.00),
('CTDPX_UC42_002', 'LDPX_20261201_002', NULL, 'LOTP_20261201_002', 'B1-K05-T01', 200.00),
('CTDPX_UC42_003', 'LDPX_20261201_002', NULL, 'LOTP_20261201_003', 'B1-K04-T02', 250.00),
('CTDPX_UC42_004', 'LDPX_20261201_003', NULL, 'LOTP_20261201_004', 'B1-K05-T02', 500.00),
('CTDPX_UC42_005', 'LDPX_20261201_003', NULL, 'LOTP_20261201_005', 'B1-K05-T03', 400.00),
('CTDPX_UC42_006', 'LDPX_20261201_004', NULL, 'LOTP_20261201_006', 'B1-K06-T01', 300.00),
('CTDPX_UC42_007', 'LDPX_20261201_004', NULL, 'LOTP_20261201_007', 'B1-K06-T02', 200.00),
('CTDPX_UC42_008', 'LDPX_20261201_004', NULL, 'LOTP_20261201_008', 'B1-K06-T03', 150.00),
('CTDPX_UC42_009', 'LDPX_20261129_001', NULL, 'LOTP_20261201_009', 'B1-K07-T01', 350.00),
('CTDPX_UC42_010', 'LDPX_20261201_005', NULL, 'LOTP_20261201_010', 'C1-K01-T03', 250.00),
('CTDPX_UC42_011', 'LDPX_20261201_006', NULL, 'LOTP_20261201_011', 'C1-K02-T01', 200.00),
('CTDPX_UC42_012', 'LDPX_20261201_006', NULL, 'LOTP_20261201_012', 'C1-K02-T02', 350.00),
('CTDPX_UC42_013', 'LDPX_20261201_007', NULL, 'LOTP_20261201_013', 'C1-K02-T03', 500.00),
('CTDPX_UC42_014', 'LDPX_20261201_007', NULL, 'LOTP_20261201_014', 'C1-K03-T01', 350.00),
('CTDPX_UC42_015', 'LDPX_20261201_008', NULL, 'LOTP_20261201_015', 'C1-K03-T02', 150.00),
('CTDPX_UC42_016', 'LDPX_20261201_008', NULL, 'LOTP_20261201_016', 'C1-K03-T03', 250.00),
('CTDPX_UC42_017', 'LDPX_20261201_008', NULL, 'LOTP_20261201_017', 'C1-K04-T01', 200.00),
<<<<<<< HEAD
('CTDPX_UC42_018', 'LDPX_20261129_002', NULL, 'LOTP_20261201_018', 'C1-K04-T02', 400.00),
('CTDPX000001', 'LDPX_20261026_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00),
('CTDPX000002', 'LDPX_20261026_001', 'LONL_20261001_001', NULL, 'A1-K01-T02', 500.00),
('CTDPX000003', 'LDPX_20261026_002', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00),
('CTDPX000004', 'LDPX_20261027_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 300.00),
('CTDPX000005', 'LDPX_20261027_002', NULL, 'LOTP_20261003_001', 'B1-K03-T01', 500.00),
('CTDPX000006', 'LDPX_20261027_002', NULL, 'LOTP_20261012_001', 'B1-K04-T01', 200.00),
('CTDPX000007', 'LDPX_20261110_001', NULL, 'LOTP_20261004_001', 'B2-K01-T01', 300.00),
('CTDPX000008', 'LDPX_20260922_001', 'LONL_20261005_001', NULL, 'L1-K01-T01', 200.00),
('CTDPX000009', 'LDPX_20260922_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 400.00),
('CTDPX000010', 'LDPX_20261118_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00),
('CTDPX000011', 'LDPX_20261124_001', 'LONL_20261005_001', NULL, 'L1-K01-T01', 400.00),
('CTDPX000012', 'LDPX_20261124_001', 'LONL_20261005_002', NULL, 'L1-K01-T02', 200.00),
('CTDPX000013', 'LDPX_20261124_002', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 450.00),
('CTDPX000014', 'LDPX_20261124_002', NULL, 'LOTP_20261005_001', 'B1-K01-T02', 250.00),
('CTDPX000015', 'LDPX_20260915_001', 'LONL_20261010_001', NULL, 'L1-K03-T01', 1000.00),
('CTDPX000016', 'LDPX_20261015_001', 'LONL_20261001_001', NULL, 'A1-K01-T02', 400.00),
('CTDPX000017', 'LDPX_20261116_001', 'LONL_20261008_001', NULL, 'A2-K01-T02', 300.00),
('CTDPX000018', 'LDPX_20260925_001', NULL, 'LOTP_20260912_001', 'B1-K02-T01', 200.00),
('CTDPX000019', 'LDPX_20261018_001', NULL, 'LOTP_20260918_001', 'C1-K01-T01', 350.00),
('CTDPX000020', 'LDPX_20261120_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 400.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietkiemdinh`
--

CREATE TABLE `chitietkiemdinh` (
  `maChiTiet` varchar(30) NOT NULL COMMENT 'PK: CTKDxxxxxx',
  `maBienBan` varchar(30) NOT NULL,
  `maTieuChi` varchar(20) NOT NULL,
  `giaTriDoThucTe` varchar(100) DEFAULT NULL,
  `danhGia` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1: Đạt, 0: Không đạt',
  `ghiChu` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietkiemdinh`
--

INSERT INTO `chitietkiemdinh` (`maChiTiet`, `maBienBan`, `maTieuChi`, `giaTriDoThucTe`, `danhGia`, `ghiChu`) VALUES
('CTKD000001', 'KD000001', 'TC000001', '13.1%', 1, 'Đạt độ ẩm'),
('CTKD000002', 'KD000001', 'TC000002', '10.5%', 1, 'Gluten tốt'),
('CTKD000003', 'KD000001', 'TC000003', 'Trắng ngà mịn', 1, 'Không tạp chất'),
('CTKD000004', 'KD000002', 'TC000004', '82.6%', 1, 'Đạt độ béo'),
('CTKD000005', 'KD000002', 'TC000005', '3.8°C', 1, 'Nhiệt độ xe lạnh đạt'),
('CTKD000006', 'KD000003', 'TC000006', '99.8%', 1, 'Đường tinh khiết'),
('CTKD000007', 'KD000004', 'TC000007', 'Haugh 76', 1, 'Trứng hạng AA'),
('CTKD000008', 'KD000005', 'TC000001', '16.4%', 0, 'Vượt ngưỡng <= 14.0%'),
('CTKD000009', 'KD000005', 'TC000003', 'Vón cục nhẹ', 0, 'Không đạt cảm quan'),
('CTKD000010', 'KD000006', 'TC000008', 'Vàng giòn thơm bơ', 1, 'Đạt chuẩn'),
('CTKD000011', 'KD000006', 'TC000009', '2.8%', 1, 'Đạt độ ẩm bánh'),
('CTKD000012', 'KD000006', 'TC000010', 'Kín khí 100%', 1, 'Hộp nguyên vẹn'),
('CTKD000013', 'KD000007', 'TC000011', 'Giòn thơm nhân mịn', 1, 'Đạt chuẩn'),
('CTKD000014', 'KD000008', 'TC000008', 'Sẫm màu cháy cạnh', 0, 'Quá nhiệt lò'),
('CTKD000015', 'KD000008', 'TC000010', 'Hở nắp 12 hộp', 0, 'Không đạt kín khí'),
('CTKD000018', 'KD000011', 'TC000022', 'Tinh thể trắng sáng', 1, 'Đạt màu sắc'),
('CTKD000019', 'KD000011', 'TC000023', 'Khô tơi không vón', 1, 'Đạt độ khô'),
('CTKD000020', 'KD000012', 'TC000040', 'Hơi đục lắng cặn nhẹ', 0, 'Không đạt độ trong'),
('CTKD000021', 'KD000012', 'TC000042', 'Rò rỉ nắp 2/4 can', 0, 'Bao bì không kín'),
('CTKD000022', 'KD000013', 'TC000055', 'Vàng đều giòn thơm', 1, 'Đạt cảm quan'),
('CTKD000023', 'KD000013', 'TC000056', '2.9%', 1, 'Đạt độ ẩm <= 3.5%'),
('CTKD000024', 'KD000014', 'TC000072', 'Bánh hơi ỉu, kém giòn', 0, 'Không đạt cảm quan'),
('CTKD000025', 'KD000014', 'TC000073', '5.2%', 0, 'Vượt ngưỡng độ ẩm <= 3.5%');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietkiemke`
--

CREATE TABLE `chitietkiemke` (
  `maChiTiet` varchar(30) NOT NULL COMMENT 'PK: CTKK_YYYYMMDD_xxx',
  `maBienBan` varchar(30) NOT NULL,
  `maLoNL` varchar(30) DEFAULT NULL,
  `maLoTP` varchar(30) DEFAULT NULL,
  `maViTri` varchar(20) DEFAULT NULL,
  `soLuongTheoSoSach` decimal(12,2) NOT NULL DEFAULT 0.00,
  `soLuongThucTe` decimal(12,2) NOT NULL DEFAULT 0.00,
  `soLuongChenhLech` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tinhTrang` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietkiemke`
--

INSERT INTO `chitietkiemke` (`maChiTiet`, `maBienBan`, `maLoNL`, `maLoTP`, `maViTri`, `soLuongTheoSoSach`, `soLuongThucTe`, `soLuongChenhLech`, `tinhTrang`) VALUES
('CTKK_20260828_001', 'BBKK_20260828_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 495.00, -5.00, 'Hụt 5kg do rơi vãi khi chiết bao'),
('CTKK_20260828_002', 'BBKK_20260828_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
=======
('CTDPX_UC42_018', 'LDPX_20261129_002', NULL, 'LOTP_20261201_018', 'C1-K04-T02', 400.00);

INSERT IGNORE INTO phieuxuatkho (maPXK, maLenh, maKho, donViNhan, ngayXuat, nguoiLap, tongSoLuong, lyDoChenhLech, trangThai) VALUES
('PXK_20261129_001', 'LDPX_20261129_001', 'KHO_TP_01', 'Siêu thị Lotte Mart Nam Sài Gòn', '2026-11-29 15:00:00', 'NV006', 350.00, NULL, 'Hoàn tất'),
('PXK_20261129_002', 'LDPX_20261129_002', 'KHO_TP_02', 'Hệ thống Mega Market An Phú',     '2026-11-29 16:00:00', 'NV012', 400.00, NULL, 'Hoàn tất');

INSERT IGNORE INTO chitietphieuxuat (maChiTiet, maPXK, maLoNL, maLoTP, maViTri, soLuongDuKien, soLuongThucXuat, soLuongPhanBo, lyDoChenhLech) VALUES
('CTPX_UC42_001', 'PXK_20261129_001', NULL, 'LOTP_20261201_009', 'B1-K07-T01', 350.00, 350.00, 350.00, NULL),
('CTPX_UC42_002', 'PXK_20261129_002', NULL, 'LOTP_20261201_018', 'C1-K04-T02', 400.00, 400.00, 400.00, NULL);

-- Bổ sung đủ 100% chi tiết kiểm kê cho các biên bản đã Đã duyệt / Hoàn tất
INSERT INTO chitietkiemke (maChiTiet, maBienBan, maLoNL, maLoTP, maViTri, soLuongTheoSoSach, soLuongThucTe, soLuongChenhLech, tinhTrang) VALUES
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('CTKK_20260828_003', 'BBKK_20260828_001', 'LONL_20261001_001', NULL, 'A1-K01-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260828_004', 'BBKK_20260828_001', 'LONL_20261001_002', NULL, 'A1-K02-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260828_005', 'BBKK_20260828_001', 'LONL_20261001_002', NULL, 'A1-K02-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260828_006', 'BBKK_20260828_001', 'LONL_20261001_002', NULL, 'A1-K02-T03', 400.00, 400.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260828_007', 'BBKK_20260828_001', 'LONL_20261001_003', NULL, 'A1-K03-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260828_008', 'BBKK_20260828_001', 'LONL_20261001_003', NULL, 'A1-K03-T02', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260828_009', 'BBKK_20260828_001', 'LONL_20261008_001', NULL, 'A2-K01-T02', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260828_010', 'BBKK_20260828_001', 'LONL_20261008_002', NULL, 'A2-K02-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260828_011', 'BBKK_20260828_001', 'LONL_20261008_002', NULL, 'A2-K02-T02', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
<<<<<<< HEAD
('CTKK_20260830_001', 'BBKK_20260830_001', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100%'),
('CTKK_20260830_002', 'BBKK_20260830_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 800.00, 796.00, -4.00, 'Thiếu 4 thanh do lấy mẫu kiểm tra nhanh'),
=======
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('CTKK_20260830_003', 'BBKK_20260830_001', NULL, 'LOTP_20261005_001', 'B1-K01-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_004', 'BBKK_20260830_001', NULL, 'LOTP_20261005_001', 'B1-K01-T03', 350.00, 350.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_005', 'BBKK_20260830_001', NULL, 'LOTP_20261015_001', 'B1-K02-T01', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_006', 'BBKK_20260830_001', NULL, 'LOTP_20261015_001', 'B1-K02-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_007', 'BBKK_20260830_001', NULL, 'LOTP_20261003_001', 'B1-K03-T01', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_008', 'BBKK_20260830_001', NULL, 'LOTP_20261012_001', 'B1-K04-T01', 400.00, 400.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_009', 'BBKK_20260830_001', NULL, 'LOTP_20261012_001', 'B1-K04-T02', 400.00, 400.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_010', 'BBKK_20260830_001', NULL, 'LOTP_20261004_001', 'B2-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_011', 'BBKK_20260830_001', NULL, 'LOTP_20261004_001', 'B2-K01-T02', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_012', 'BBKK_20260830_001', NULL, 'LOTP_20261006_001', 'B2-K02-T02', 700.00, 700.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_013', 'BBKK_20260830_001', NULL, 'LOTP_20261006_001', 'B2-K02-T03', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_014', 'BBKK_20260830_001', NULL, 'LOTP_20261008_001', 'B2-K03-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_015', 'BBKK_20260830_001', NULL, 'LOTP_20261008_001', 'B2-K03-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_016', 'BBKK_20260830_001', NULL, 'LOTP_20261015_099', 'B3-K03-T01', 1000.00, 1000.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_017', 'BBKK_20260830_001', NULL, 'LOTP_20261015_099', 'B3-K03-T02', 1000.00, 1000.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_018', 'BBKK_20260830_001', NULL, 'LOTP_20261015_099', 'B3-K03-T03', 400.00, 400.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_019', 'BBKK_20260830_001', NULL, 'LOTP_20261201_001', 'B1-K02-T03', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_020', 'BBKK_20260830_001', NULL, 'LOTP_20261201_002', 'B1-K05-T01', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_021', 'BBKK_20260830_001', NULL, 'LOTP_20261201_003', 'B1-K04-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_022', 'BBKK_20260830_001', NULL, 'LOTP_20261201_004', 'B1-K05-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_023', 'BBKK_20260830_001', NULL, 'LOTP_20261201_005', 'B1-K05-T03', 700.00, 700.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_024', 'BBKK_20260830_001', NULL, 'LOTP_20261201_006', 'B1-K06-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_025', 'BBKK_20260830_001', NULL, 'LOTP_20261201_007', 'B1-K06-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_026', 'BBKK_20260830_001', NULL, 'LOTP_20261201_008', 'B1-K06-T03', 400.00, 400.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260830_027', 'BBKK_20260830_001', NULL, 'LOTP_20261201_009', 'B1-K07-T01', 250.00, 250.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_001', 'BBKK_20260925_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_002', 'BBKK_20260925_001', 'LONL_20261001_001', NULL, 'A1-K01-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_003', 'BBKK_20260925_001', 'LONL_20261001_002', NULL, 'A1-K02-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_004', 'BBKK_20260925_001', 'LONL_20261001_002', NULL, 'A1-K02-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_005', 'BBKK_20260925_001', 'LONL_20261001_002', NULL, 'A1-K02-T03', 400.00, 400.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_006', 'BBKK_20260925_001', 'LONL_20261001_003', NULL, 'A1-K03-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_007', 'BBKK_20260925_001', 'LONL_20261001_003', NULL, 'A1-K03-T02', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_008', 'BBKK_20260925_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_009', 'BBKK_20260925_001', 'LONL_20261008_001', NULL, 'A2-K01-T02', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_010', 'BBKK_20260925_001', 'LONL_20261008_002', NULL, 'A2-K02-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260925_011', 'BBKK_20260925_001', 'LONL_20261008_002', NULL, 'A2-K02-T02', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_001', 'BBKK_20260928_001', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_002', 'BBKK_20260928_001', NULL, 'LOTP_20261005_001', 'B1-K01-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_003', 'BBKK_20260928_001', NULL, 'LOTP_20261005_001', 'B1-K01-T03', 350.00, 350.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_004', 'BBKK_20260928_001', NULL, 'LOTP_20261015_001', 'B1-K02-T01', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_005', 'BBKK_20260928_001', NULL, 'LOTP_20261015_001', 'B1-K02-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_006', 'BBKK_20260928_001', NULL, 'LOTP_20261003_001', 'B1-K03-T01', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_007', 'BBKK_20260928_001', NULL, 'LOTP_20261012_001', 'B1-K04-T01', 400.00, 400.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_008', 'BBKK_20260928_001', NULL, 'LOTP_20261012_001', 'B1-K04-T02', 400.00, 400.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_009', 'BBKK_20260928_001', NULL, 'LOTP_20261004_001', 'B2-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_010', 'BBKK_20260928_001', NULL, 'LOTP_20261004_001', 'B2-K01-T02', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_011', 'BBKK_20260928_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 800.00, 800.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_012', 'BBKK_20260928_001', NULL, 'LOTP_20261006_001', 'B2-K02-T02', 700.00, 700.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_013', 'BBKK_20260928_001', NULL, 'LOTP_20261006_001', 'B2-K02-T03', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_014', 'BBKK_20260928_001', NULL, 'LOTP_20261008_001', 'B2-K03-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_015', 'BBKK_20260928_001', NULL, 'LOTP_20261008_001', 'B2-K03-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_016', 'BBKK_20260928_001', NULL, 'LOTP_20261015_099', 'B3-K03-T01', 1000.00, 1000.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_017', 'BBKK_20260928_001', NULL, 'LOTP_20261015_099', 'B3-K03-T02', 1000.00, 1000.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_018', 'BBKK_20260928_001', NULL, 'LOTP_20261015_099', 'B3-K03-T03', 400.00, 400.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_019', 'BBKK_20260928_001', NULL, 'LOTP_20261201_001', 'B1-K02-T03', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_020', 'BBKK_20260928_001', NULL, 'LOTP_20261201_002', 'B1-K05-T01', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_021', 'BBKK_20260928_001', NULL, 'LOTP_20261201_003', 'B1-K04-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_022', 'BBKK_20260928_001', NULL, 'LOTP_20261201_004', 'B1-K05-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_023', 'BBKK_20260928_001', NULL, 'LOTP_20261201_005', 'B1-K05-T03', 700.00, 700.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_024', 'BBKK_20260928_001', NULL, 'LOTP_20261201_006', 'B1-K06-T01', 600.00, 600.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_025', 'BBKK_20260928_001', NULL, 'LOTP_20261201_007', 'B1-K06-T02', 500.00, 500.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20260928_026', 'BBKK_20260928_001', NULL, 'LOTP_20261201_008', 'B1-K06-T03', 400.00, 400.00, 0.00, 'Khớp 100% sổ sách'),
<<<<<<< HEAD
('CTKK_20260928_027', 'BBKK_20260928_001', NULL, 'LOTP_20261201_009', 'B1-K07-T01', 250.00, 250.00, 0.00, 'Khớp 100% sổ sách'),
('CTKK_20261026_001', 'BBKK_20261025_001', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100%, hộp thiếc nguyên vẹn'),
('CTKK_20261026_002', 'BBKK_20261025_001', NULL, 'LOTP_20261005_001', 'B1-K01-T02', 500.00, 500.00, 0.00, 'Tổng 500 hộp, 15 hộp móp nắp do va chạm xe nâng'),
('CTKK_20261026_003', 'BBKK_20261026_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 500.00, 0.00, 'Khớp 100%, bột mì khô ráo'),
('CTKK_20261026_004', 'BBKK_20261026_001', 'LONL_20261001_002', NULL, 'A1-K02-T01', 600.00, 595.00, -5.00, 'Thiếu 5kg rơi vãi + 20kg ẩm góc bao'),
('CTKK_20261026_005', 'BBKK_20261026_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 600.00, 600.00, 0.00, 'Khớp 100%, đường tinh luyện nguyên vẹn'),
('CTKK_20261026_006', 'BBKK_20261025_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 800.00, 810.00, 10.00, 'Thừa 10 thanh Oreo Vani do ca trước nhập sót lên hệ thống'),
('CTKK_20261126_001', 'BBKK_20261126_001', NULL, 'LOTP_20261105_001', 'C1-K01-T02', 120.00, 120.00, 0.00, 'Khớp sổ sách, bao bì nguyên vẹn'),
('CTKK_20261126_002', 'BBKK_20261126_001', NULL, 'LOTP_20261004_001', 'C1-K01-T01', 700.00, 695.00, -5.00, 'Thiếu 5 gói do mẫu thử khách hàng chưa lập phiếu'),
('CTKK_20261126_003', 'BBKK_20261126_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 800.00, 808.00, 8.00, 'Thừa 8 thanh Oreo Vani trên kệ B2-K02-T01'),
('CTKK_20261127_001', 'BBKK_20261127_001', 'LONL_20261005_001', NULL, 'L1-K01-T01', 400.00, 400.00, 0.00, 'Kho lạnh bảo quản đạt chuẩn, khớp tồn'),
('CTKK_20261127_002', 'BBKK_20261127_001', 'LONL_20261010_001', NULL, 'L1-K03-T01', 1500.00, 1490.00, -10.00, 'Vỡ 10 quả trứng ở khay dưới cùng');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietphieunhap`
--

CREATE TABLE `chitietphieunhap` (
  `maChiTiet` varchar(30) NOT NULL COMMENT 'PK: CTPN_xxxxx',
  `maPNK` varchar(30) NOT NULL COMMENT 'FK -> phieunhapkho(maPNK)',
  `maViTri` varchar(20) NOT NULL COMMENT 'FK -> vitrikho(maViTri) xác định ô kệ cất hàng',
  `soLuongNhap` decimal(12,2) NOT NULL COMMENT 'Số lượng thực tế xếp vào ô kệ này'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietphieunhap`
--

INSERT INTO `chitietphieunhap` (`maChiTiet`, `maPNK`, `maViTri`, `soLuongNhap`) VALUES
('CTPN_00001', 'PNK_20260905_001', 'A2-K01-T02', 1200.00),
('CTPN_00002', 'PNK_20260910_001', 'A2-K02-T02', 395.00),
('CTPN_00003', 'PNK_20260912_001', 'B1-K02-T01', 500.00),
('CTPN_00004', 'PNK_20260918_001', 'C1-K01-T01', 690.00),
('CTPN_00005', 'PNK_20260920_001', 'A1-K02-T01', 1500.00),
('CTPN_00006', 'PNK_20261001_001', 'A1-K01-T01', 1000.00),
('CTPN_00007', 'PNK_20261002_001', 'B1-K01-T01', 600.00),
('CTPN_00008', 'PNK_20261005_001', 'L1-K01-T01', 800.00),
('CTPN_00009', 'PNK_20261006_001', 'B2-K02-T01', 800.00),
('CTPN_00010', 'PNK_20261012_001', 'C1-K01-T03', 450.00),
('CTPN_00011', 'PNK_20261102_001', 'L1-K02-T01', 2970.00),
('CTPN_00012', 'PNK_20261105_001', 'C1-K01-T02', 120.00),
('CTPN_00013', 'PNK_20261112_001', 'A1-K03-T02', 180.00),
('CTPN_00014', 'PNK_20261114_001', 'B2-K02-T02', 320.00),
('CTPN_90001', 'PNK_20261006_001', 'B2-K02-T02', 700.00),
('CTPN_90002', 'PNK_20261006_001', 'B2-K02-T03', 480.00),
('CTPN_90003', 'PNK_TP_20261015_001', 'B3-K03-T01', 1000.00),
('CTPN_90004', 'PNK_TP_20261015_001', 'B3-K03-T02', 1000.00),
('CTPN_90005', 'PNK_TP_20261015_001', 'B3-K03-T03', 400.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietphieuxuat`
--

CREATE TABLE `chitietphieuxuat` (
  `maChiTiet` varchar(30) NOT NULL COMMENT 'PK: CTPX_xxxxx',
  `maPXK` varchar(30) NOT NULL,
  `maLoNL` varchar(30) DEFAULT NULL,
  `maLoTP` varchar(30) DEFAULT NULL,
  `maViTri` varchar(20) NOT NULL COMMENT 'FK -> vitrikho(maViTri) xác định chính xác ô kệ trừ tồn',
  `soLuongDuKien` decimal(12,2) NOT NULL,
  `soLuongThucXuat` decimal(12,2) NOT NULL,
  `soLuongPhanBo` decimal(12,2) NOT NULL,
  `lyDoChenhLech` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietphieuxuat`
--

INSERT INTO `chitietphieuxuat` (`maChiTiet`, `maPXK`, `maLoNL`, `maLoTP`, `maViTri`, `soLuongDuKien`, `soLuongThucXuat`, `soLuongPhanBo`, `lyDoChenhLech`) VALUES
('CTPX_00001', 'PXK_20261026_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 500.00, 500.00, NULL),
('CTPX_00002', 'PXK_20261026_001', 'LONL_20261001_001', NULL, 'A1-K01-T02', 500.00, 500.00, 500.00, NULL),
('CTPX_00003', 'PXK_20261026_002', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00, 595.00, 600.00, 'Phát hiện 5 hộp thiếc móp nắp tại cuối kiện hàng'),
('CTPX_00004', 'PXK_20261110_001', NULL, 'LOTP_20261004_001', 'B2-K01-T01', 300.00, 300.00, 300.00, NULL),
('CTPX_00005', 'PXK_20260922_001', 'LONL_20261005_001', NULL, 'L1-K01-T01', 200.00, 200.00, 200.00, NULL),
('CTPX_00006', 'PXK_20260922_001', 'LONL_20261008_001', NULL, 'A2-K01-T01', 400.00, 400.00, 400.00, NULL),
('CTPX_00007', 'PXK_20261118_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 475.00, 500.00, 'Rách 1 bao PP 25kg không đủ tiêu chuẩn cấp xưởng'),
('CTPX_00008', 'PXK_20260915_001', 'LONL_20261010_001', NULL, 'L1-K03-T01', 1000.00, 970.00, 1000.00, 'Nứt vỡ 30 quả trứng'),
('CTPX_00009', 'PXK_20261015_001', 'LONL_20261001_001', NULL, 'A1-K01-T02', 400.00, 400.00, 400.00, NULL),
('CTPX_00010', 'PXK_20261116_001', 'LONL_20261008_001', NULL, 'A2-K01-T02', 300.00, 290.00, 300.00, 'Ẩm góc bao 10kg'),
('CTPX_00011', 'PXK_20260925_001', NULL, 'LOTP_20260912_001', 'B1-K02-T01', 200.00, 192.00, 200.00, 'Móp 8 hộp thiếc'),
('CTPX_00012', 'PXK_20261018_001', NULL, 'LOTP_20260918_001', 'C1-K01-T01', 350.00, 350.00, 350.00, NULL),
('CTPX_00013', 'PXK_20261120_001', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 400.00, 385.00, 400.00, 'Rách màng 15 thanh'),
('CTPX_UC42_001', 'PXK_20261129_001', NULL, 'LOTP_20261201_009', 'B1-K07-T01', 350.00, 350.00, 350.00, NULL),
('CTPX_UC42_002', 'PXK_20261129_002', NULL, 'LOTP_20261201_018', 'C1-K04-T02', 400.00, 400.00, 400.00, NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietphieuxuattieuhuy`
--

CREATE TABLE `chitietphieuxuattieuhuy` (
  `maChiTiet` varchar(30) NOT NULL COMMENT 'PK: CTTHxxxxxx',
  `maPhieuXuatTH` varchar(30) NOT NULL,
  `maLoNL` varchar(30) DEFAULT NULL,
  `maLoTP` varchar(30) DEFAULT NULL,
  `maViTri` varchar(20) NOT NULL,
  `soLuongXuat` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietphieuxuattieuhuy`
--

INSERT INTO `chitietphieuxuattieuhuy` (`maChiTiet`, `maPhieuXuatTH`, `maLoNL`, `maLoTP`, `maViTri`, `soLuongXuat`) VALUES
('CTTH000001', 'PXTH000001', 'LONL_20261001_002', NULL, 'A1-K02-T01', 20.00),
('CTTH000002', 'PXTH000002', NULL, 'LOTP_20260815_099', 'X1-K01-T02', 25.00),
('CTTH000003', 'PXTH000003', 'LONL_20261001_001', NULL, 'A1-K01-T02', 15.00),
('CTTH000004', 'PXTH000004', 'LONL_20260801_099', NULL, 'M1-K01-T02', 30.00),
('CTTH000005', 'PXTH000005', 'LONL_20261001_002', NULL, 'A1-K02-T02', 12.00),
('CTTH000006', 'PXTH000006', NULL, 'LOTP_20261002_001', 'X1-K01-T01', 15.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietxulychenhlech`
--

CREATE TABLE `chitietxulychenhlech` (
  `maChiTiet` varchar(30) NOT NULL COMMENT 'PK: CTXLxxxxxx',
  `maBienBanXuLy` varchar(30) NOT NULL,
  `maTonKho` varchar(30) NOT NULL,
  `soLuongTheoHeThong` decimal(12,2) NOT NULL,
  `soLuongThucTe` decimal(12,2) NOT NULL,
  `soLuongChenhLech` decimal(12,2) GENERATED ALWAYS AS (`soLuongThucTe` - `soLuongTheoHeThong`) STORED,
  `ghiChu` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietxulychenhlech`
--

INSERT INTO `chitietxulychenhlech` (`maChiTiet`, `maBienBanXuLy`, `maTonKho`, `soLuongTheoHeThong`, `soLuongThucTe`, `ghiChu`) VALUES
('CTXL000001', 'XL000001', 'TK_20261021_003', 600.00, 595.00, 'Gồm 575kg bột tốt + 20kg bột ẩm chờ tiêu hủy, hao hụt 5kg'),
('CTXL000002', 'XL000002', 'TK_20261020_017', 600.00, 600.00, 'Đã đối soát khớp sau điều chuyển kệ'),
('CTXL000003', 'XL000003', 'TK_20261020_001', 525.00, 500.00, 'Hồ sơ từ chối lần 1 do thiếu bản sao phiếu cân kho'),
('CTXL000005', 'XL000005', 'TK_20261020_001', 500.00, 495.00, 'Đã điều chỉnh khớp sau kiểm kê T08'),
('CTXL000006', 'XL000006', 'TK_20261022_027', 800.00, 796.00, 'Chờ bổ sung phiếu xác nhận QC để trình lại'),
('CTXL000007', 'XL000007', 'TK_20261022_006', 1500.00, 1490.00, 'Chờ BGD phê duyệt giảm 10 đơn vị');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietxulyhanghong`
--

CREATE TABLE `chitietxulyhanghong` (
  `maChiTiet` varchar(30) NOT NULL COMMENT 'PK: CTHH_xxxxx',
  `maBienBan` varchar(30) NOT NULL,
  `maViTri` varchar(20) NOT NULL,
  `maLoNL` varchar(30) DEFAULT NULL,
  `maLoTP` varchar(30) DEFAULT NULL,
  `soLuongHong` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietxulyhanghong`
--

INSERT INTO `chitietxulyhanghong` (`maChiTiet`, `maBienBan`, `maViTri`, `maLoNL`, `maLoTP`, `soLuongHong`) VALUES
('CTHH_00001', 'BBHH_20261018_001', 'A1-K02-T01', 'LONL_20261001_002', NULL, 20.00),
('CTHH_00002', 'BBHH_20261026_001', 'X1-K01-T01', NULL, 'LOTP_20261005_001', 15.00),
('CTHH_00003', 'BBHH_20261027_001', 'L1-K03-T01', 'LONL_20261010_001', NULL, 40.00),
('CTHH_00004', 'BBHH_20260925_001', 'B1-K02-T01', NULL, 'LOTP_20260912_001', 8.00),
('CTHH_00005', 'BBHH_20261116_001', 'A2-K01-T02', 'LONL_20261008_001', NULL, 10.00),
('CTHH_00006', 'BBHH_20261120_001', 'B2-K02-T01', NULL, 'LOTP_20261006_001', 15.00),
('CTHH_00007', 'BBHH_20261117_001', 'C1-K01-T02', NULL, 'LOTP_20261105_001', 10.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietyeucaunhap`
--

CREATE TABLE `chitietyeucaunhap` (
  `maChiTiet` varchar(30) NOT NULL COMMENT 'PK: CTYCNxxxxxx',
  `maPhieuYeuCau` varchar(30) NOT NULL,
  `maNL` varchar(20) DEFAULT NULL,
  `maTP` varchar(20) DEFAULT NULL,
  `soLuongYeuCau` decimal(12,2) NOT NULL,
  `donViTinh` varchar(20) NOT NULL,
  `quyCachDongGoi` varchar(100) DEFAULT NULL,
  `maLo` varchar(30) DEFAULT NULL,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Chờ xử lý'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietyeucaunhap`
--

INSERT INTO `chitietyeucaunhap` (`maChiTiet`, `maPhieuYeuCau`, `maNL`, `maTP`, `soLuongYeuCau`, `donViTinh`, `quyCachDongGoi`, `maLo`, `trangThai`) VALUES
('CTYCN000001', 'PYCN_20261021_001', 'NL001', NULL, 2000.00, 'Kg', 'Bao PP 25kg (80 bao)', 'LONL_20261022_001', 'Đã điều phối'),
('CTYCN000002', 'PYCN_20261021_001', 'NL002', NULL, 1500.00, 'Kg', 'Bao PP 25kg (60 bao)', 'LONL_20261022_002', 'Đã điều phối'),
('CTYCN000003', 'PYCN_20261022_001', 'NL003', NULL, 900.00, 'Kg', 'Thùng lạnh 25kg', 'LONL_20261023_001', 'Đã điều phối'),
('CTYCN000004', 'PYCN_20261027_001', 'NL001', NULL, 2500.00, 'Kg', 'Bổ sung nguyên liệu ca nướng', 'LONL_20261026_001', 'Chờ xử lý'),
('CTYCN000005', 'PYCN_20261027_001', 'NL002', NULL, 1800.00, 'Kg', 'Bổ sung nguyên liệu quý 4', 'LONL_20261026_002', 'Chờ xử lý'),
('CTYCN000006', 'PYCN_20261027_002', 'NL006', NULL, 4000.00, 'Quả', 'Khay 30 quả - Excel bổ sung', 'LONL_20261026_003', 'Chờ xử lý'),
('CTYCN000007', 'PYCN_20261027_002', 'NL011', NULL, 600.00, 'Kg', 'Bao hút chân không 20kg', 'LONL_20261026_004', 'Chờ xử lý'),
('CTYCN000008', 'PYCN_20261025_001', NULL, 'TP001', 900.00, 'Hộp', '24 hộp/thùng', 'LOTP_20261025_001', 'Chờ xử lý'),
('CTYCN000009', 'PYCN_20261025_001', NULL, 'TP003', 250.00, 'Hộp', '6 hộp/thùng (Lô lỗi QC)', 'LOTP_20261025_002', 'Chờ xử lý'),
('CTYCN000010', 'PYCN_20261026_001', NULL, 'TP001', 1200.00, 'Hộp', '24 hộp/thùng', 'LOTP_20261026_001', 'Đã điều phối'),
('CTYCN000011', 'PYCN_20261026_001', NULL, 'TP004', 1500.00, 'Gói', '20 gói/thùng', 'LOTP_20261026_002', 'Đã điều phối'),
('CTYCN000012', 'PYCN_20261124_001', 'NL008', NULL, 120.00, 'Kg', 'Thùng 20kg (6 thùng)', 'LONL_20261124_001', 'Đã điều phối'),
('CTYCN000013', 'PYCN_20261124_001', 'NL010', NULL, 40.00, 'Lít', 'Can 10 lít (4 can - Lô lỗi QC)', 'LONL_20261124_002', 'Đã điều phối'),
('CTYCN000014', 'PYCN_20261124_001', 'NL012', NULL, 300.00, 'Kg', 'Bao 50kg (6 bao - Chờ QC)', 'LONL_20261124_003', 'Chờ xử lý'),
('CTYCN000015', 'PYCN_20261118_001', 'NL014', NULL, 100.00, 'Kg', 'Bao 25kg (Đơn hủy)', NULL, 'Chờ xử lý'),
('CTYCN000016', 'PYCN_20261122_001', NULL, 'TP002', 480.00, 'Hộp', '12 hộp/thùng', 'LOTP_20261122_001', 'Chờ xử lý'),
('CTYCN000017', 'PYCN_20261122_001', NULL, 'TP008', 120.00, 'Hộp', '24 hộp/thùng (Lô lỗi QC)', 'LOTP_20261122_002', 'Chờ xử lý'),
('CTYCN000018', 'PYCN_20261122_001', NULL, 'TP009', 200.00, 'Hộp', '24 hộp/thùng (Đang chờ QC)', 'LOTP_20261122_003', 'Chờ xử lý'),
('CTYCN000019', 'PYCN_20261123_001', NULL, 'TP007', 360.00, 'Hộp', '12 hộp/thùng', 'LOTP_20261123_001', 'Chờ xử lý'),
('CTYCN000020', 'PYCN_20261123_001', NULL, 'TP010', 240.00, 'Gói', '20 gói/thùng', 'LOTP_20261123_002', 'Chờ xử lý'),
('CTYCN000021', 'PYCN_20261203_001', NULL, 'TP001', 500.00, 'Hộp', '24 hộp/thùng', NULL, 'Chờ xử lý'),
('CTYCN000022', 'PYCN_20261203_002', NULL, 'TP004', 600.00, 'Gói', '20 gói/thùng', NULL, 'Chờ xử lý'),
('CTYCN000101', 'PYCN_20261129_001', NULL, 'TP001', 800.00, 'Hộp', '24 hộp/thùng', 'LOTP_20261129_001', 'Chờ xử lý'),
('CTYCN000102', 'PYCN_20261129_001', NULL, 'TP002', 450.00, 'Hộp', '12 hộp/thùng', 'LOTP_20261129_002', 'Chờ xử lý'),
('CTYCN000103', 'PYCN_20261128_001', NULL, 'TP003', 180.00, 'Hộp', '6 hộp/thùng (Lỗi kín khí)', 'LOTP_20261128_001', 'Chờ xử lý'),
('CTYCN000104', 'PYCN_20261127_001', NULL, 'TP004', 1000.00, 'Gói', '20 gói/thùng', 'LOTP_20261127_001', 'Chờ xử lý'),
('CTYCN000105', 'PYCN_20261127_001', NULL, 'TP005', 120.00, 'Gói', '24 gói/thùng (Bánh cháy cạnh)', 'LOTP_20261127_002', 'Chờ xử lý'),
('CTYCN000106', 'PYCN_20261126_001', NULL, 'TP006', 1200.00, 'Thanh', '24 thanh/thùng', 'LOTP_20261126_001', 'Đã điều phối'),
('CTYCN000107', 'PYCN_20261126_001', NULL, 'TP007', 600.00, 'Hộp', '12 hộp/thùng', 'LOTP_20261126_002', 'Chờ xử lý'),
('CTYCN000108', 'PYCN_20261125_001', NULL, 'TP010', 500.00, 'Gói', '24 gói/thùng', 'LOTP_20261125_001', 'Chờ xử lý'),
('CTYCN000109', 'PYCN_20261125_001', NULL, 'TP011', 350.00, 'Hộp', '12 hộp/thùng', 'LOTP_20261125_002', 'Chờ xử lý'),
('CTYCN000110', 'PYCN_20261124_002', NULL, 'TP008', 900.00, 'Hộp', '16 hộp/thùng', 'LOTP_20261124_011', 'Chờ xử lý'),
('CTYCN000111', 'PYCN_20261124_002', NULL, 'TP009', 750.00, 'Hộp', '16 hộp/thùng', 'LOTP_20261124_012', 'Chờ xử lý'),
('CTYCN000112', 'PYCN_20261123_002', NULL, 'TP012', 200.00, 'Hộp', '20 hộp/thùng (Chảy chip socola)', 'LOTP_20261123_011', 'Chờ xử lý'),
('CTYCN000113', 'PYCN_20261122_002', NULL, 'TP001', 700.00, 'Hộp', '24 hộp/thùng', 'LOTP_20261122_011', 'Đã điều phối'),
('CTYCN000114', 'PYCN_20261122_002', NULL, 'TP004', 850.00, 'Gói', '20 gói/thùng', 'LOTP_20261122_012', 'Đã điều phối');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitietyeucauxuat`
--

CREATE TABLE `chitietyeucauxuat` (
  `maChiTiet` varchar(30) NOT NULL COMMENT 'PK: CTYCXxxxxxx',
  `maPhieuYeuCau` varchar(30) NOT NULL,
  `maNL` varchar(20) DEFAULT NULL,
  `maTP` varchar(20) DEFAULT NULL,
  `soLuongYeuCau` decimal(12,2) NOT NULL,
  `donViTinh` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chitietyeucauxuat`
--

INSERT INTO `chitietyeucauxuat` (`maChiTiet`, `maPhieuYeuCau`, `maNL`, `maTP`, `soLuongYeuCau`, `donViTinh`) VALUES
('CTYCX_UC42_001', 'PYCX_20261201_001', NULL, 'TP001', 300.00, 'Hộp'),
('CTYCX_UC42_002', 'PYCX_20261201_002', NULL, 'TP002', 200.00, 'Hộp'),
('CTYCX_UC42_003', 'PYCX_20261201_002', NULL, 'TP008', 250.00, 'Hộp'),
('CTYCX_UC42_004', 'PYCX_20261201_003', NULL, 'TP004', 900.00, 'Gói'),
('CTYCX_UC42_005', 'PYCX_20261201_004', NULL, 'TP006', 300.00, 'Thanh'),
('CTYCX_UC42_006', 'PYCX_20261201_004', NULL, 'TP008', 200.00, 'Hộp'),
('CTYCX_UC42_007', 'PYCX_20261201_004', NULL, 'TP010', 150.00, 'Gói'),
('CTYCX_UC42_008', 'PYCX_20261201_005', NULL, 'TP010', 250.00, 'Gói'),
('CTYCX_UC42_009', 'PYCX_20261201_006', NULL, 'TP001', 200.00, 'Hộp'),
('CTYCX_UC42_010', 'PYCX_20261201_006', NULL, 'TP006', 350.00, 'Thanh'),
('CTYCX_UC42_011', 'PYCX_20261201_007', NULL, 'TP004', 850.00, 'Gói'),
('CTYCX_UC42_012', 'PYCX_20261201_008', NULL, 'TP002', 150.00, 'Hộp'),
('CTYCX_UC42_013', 'PYCX_20261201_008', NULL, 'TP008', 250.00, 'Hộp'),
('CTYCX_UC42_014', 'PYCX_20261201_008', NULL, 'TP010', 200.00, 'Gói'),
('CTYCX_UC42_015', 'PYCX_20261129_001', NULL, 'TP001', 350.00, 'Hộp'),
('CTYCX_UC42_016', 'PYCX_20261129_002', NULL, 'TP006', 400.00, 'Thanh'),
('CTYCX000001', 'PYCX_20261027_001', 'NL001', NULL, 1000.00, 'Kg'),
('CTYCX000002', 'PYCX_20261027_001', 'NL003', NULL, 500.00, 'Kg'),
('CTYCX000003', 'PYCX_20261027_002', 'NL001', NULL, 1200.00, 'Kg'),
('CTYCX000004', 'PYCX_20261027_002', 'NL004', NULL, 800.00, 'Kg'),
('CTYCX000005', 'PYCX_20261027_003', 'NL004', NULL, 300.00, 'Kg'),
('CTYCX000006', 'PYCX_20261026_001', 'NL001', NULL, 1000.00, 'Kg'),
('CTYCX000007', 'PYCX_20261027_004', NULL, 'TP001', 800.00, 'Hộp'),
('CTYCX000008', 'PYCX_20261027_004', NULL, 'TP004', 500.00, 'Gói'),
('CTYCX000009', 'PYCX_20261027_005', NULL, 'TP006', 1200.00, 'Thanh'),
('CTYCX000010', 'PYCX_20261027_005', NULL, 'TP008', 600.00, 'Hộp'),
('CTYCX000011', 'PYCX_20261027_006', NULL, 'TP002', 700.00, 'Hộp'),
('CTYCX000012', 'PYCX_20261026_002', NULL, 'TP001', 600.00, 'Hộp'),
('CTYCX000013', 'PYCX_20261125_001', 'NL001', NULL, 9000.00, 'Kg'),
('CTYCX000014', 'PYCX_20261125_002', NULL, 'TP002', 5000.00, 'Hộp'),
('CTYCX000015', 'PYCX_20261110_001', NULL, 'TP004', 300.00, 'Gói'),
('CTYCX000016', 'PYCX_20260922_001', 'NL003', NULL, 200.00, 'Kg'),
('CTYCX000017', 'PYCX_20260922_001', 'NL004', NULL, 400.00, 'Kg'),
('CTYCX000018', 'PYCX_20261118_001', 'NL001', NULL, 500.00, 'Kg'),
('CTYCX000019', 'PYCX_20261124_001', 'NL003', NULL, 600.00, 'Kg'),
('CTYCX000020', 'PYCX_20261124_002', NULL, 'TP001', 700.00, 'Hộp'),
('CTYCX000021', 'PYCX_20260915_001', 'NL006', NULL, 1000.00, 'Quả'),
('CTYCX000022', 'PYCX_20261015_001', 'NL001', NULL, 400.00, 'Kg'),
('CTYCX000023', 'PYCX_20261116_001', 'NL004', NULL, 300.00, 'Kg'),
('CTYCX000024', 'PYCX_20260925_001', NULL, 'TP002', 200.00, 'Hộp'),
('CTYCX000025', 'PYCX_20261018_001', NULL, 'TP008', 350.00, 'Hộp'),
('CTYCX000026', 'PYCX_20261120_001', NULL, 'TP006', 400.00, 'Thanh');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chucnang`
--

CREATE TABLE `chucnang` (
  `maChucNang` varchar(20) NOT NULL COMMENT 'PK: CNxxx',
  `tenChucNang` varchar(100) NOT NULL,
  `maModule` varchar(20) NOT NULL COMMENT 'MOD01..MOD06',
  `tenModule` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Danh mục chức năng nghiệp vụ cho ma trận phân quyền RBAC';

--
-- Đang đổ dữ liệu cho bảng `chucnang`
--

INSERT INTO `chucnang` (`maChucNang`, `tenChucNang`, `maModule`, `tenModule`) VALUES
('CN001', 'Tiếp nhận phiếu yêu cầu từ Excel', 'MOD02', 'Quản lý Nguyên liệu'),
('CN002', 'Quản lý danh mục nguyên liệu', 'MOD02', 'Quản lý Nguyên liệu'),
('CN003', 'Điều phối nhập nguyên liệu', 'MOD02', 'Quản lý Nguyên liệu'),
('CN004', 'Lập phiếu nhập nguyên liệu', 'MOD02', 'Quản lý Nguyên liệu'),
('CN005', 'Quản lý tài khoản người dùng', 'MOD01', 'Quản trị hệ thống'),
('CN006', 'Xem báo cáo thống kê nhập/xuất', 'MOD06', 'Phê duyệt & Báo cáo'),
('CN007', 'Lập phiếu xuất nguyên liệu', 'MOD02', 'Quản lý Nguyên liệu'),
('CN008', 'Điều phối xuất nguyên liệu theo FEFO', 'MOD02', 'Quản lý Nguyên liệu'),
('CN009', 'Quản lý vai trò và phân quyền', 'MOD01', 'Quản trị hệ thống'),
('CN010', 'Điều phối nhập thành phẩm', 'MOD03', 'Quản lý Thành phẩm'),
('CN011', 'Quản lý danh mục thành phẩm', 'MOD03', 'Quản lý Thành phẩm'),
('CN012', 'Điều phối xuất thành phẩm theo FEFO', 'MOD03', 'Quản lý Thành phẩm'),
('CN013', 'Xử lý hàng hư hỏng / Đề nghị tiêu hủy', 'MOD04', 'Kho bãi & Xử lý sự cố'),
('CN014', 'Phê duyệt yêu cầu xuất bổ sung', 'MOD06', 'Phê duyệt & Báo cáo'),
('CN015', 'Quản lý danh sách kho', 'MOD04', 'Kho bãi & Xử lý sự cố'),
('CN016', 'Lập biên bản kiểm kê thực địa', 'MOD05', 'Kiểm định QC & Kiểm kê'),
('CN017', 'Lập biên bản kiểm định nguyên liệu', 'MOD05', 'Kiểm định QC & Kiểm kê'),
('CN018', 'Xử lý chênh lệch sau kiểm kê', 'MOD04', 'Kho bãi & Xử lý sự cố'),
('CN019', 'Lập phiếu nhập thành phẩm', 'MOD03', 'Quản lý Thành phẩm'),
('CN020', 'Lập phiếu xuất thành phẩm', 'MOD03', 'Quản lý Thành phẩm'),
('CN021', 'Quản lý vị trí hàng hóa', 'MOD04', 'Kho bãi & Xử lý sự cố'),
('CN022', 'Lập phiếu xuất kho tiêu hủy', 'MOD04', 'Kho bãi & Xử lý sự cố'),
('CN023', 'Lập biên bản kiểm định thành phẩm', 'MOD05', 'Kiểm định QC & Kiểm kê'),
('CN024', 'Phê duyệt xử lý sau kiểm kê và tiêu hủy', 'MOD06', 'Phê duyệt & Báo cáo'),
('CN025', 'Ban hành kế hoạch kiểm kê', 'MOD06', 'Phê duyệt & Báo cáo'),
('CN026', 'Xem báo cáo tồn kho', 'MOD06', 'Phê duyệt & Báo cáo'),
('CN027', 'Xem báo cáo thống kê tổng hợp (BGD)', 'MOD06', 'Phê duyệt & Báo cáo');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `denghitieuhuy`
--

CREATE TABLE `denghitieuhuy` (
  `maDeNghi` varchar(30) NOT NULL COMMENT 'PK: THxxxxxx',
  `ngayDeNghi` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiDeNghi` varchar(20) NOT NULL,
  `maTonKho` varchar(30) NOT NULL,
  `soLuong` decimal(12,2) NOT NULL,
  `lyDo` varchar(500) NOT NULL,
  `maBienBanXuLy` varchar(30) DEFAULT NULL,
  `minhChung` varchar(500) DEFAULT NULL,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Nháp' COMMENT 'Nháp | Chờ duyệt | Đã duyệt | Từ chối | Đã tiêu hủy (Duyệt chưa trừ tồn; lập PhieuXuatTieuHuy mới trừ tồn)',
  `lanTrinh` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `denghitieuhuy`
--

INSERT INTO `denghitieuhuy` (`maDeNghi`, `ngayDeNghi`, `nguoiDeNghi`, `maTonKho`, `soLuong`, `lyDo`, `maBienBanXuLy`, `minhChung`, `trangThai`, `lanTrinh`) VALUES
('TH000001', '2026-10-18 11:00:00', 'NV004', 'TK_20261021_003', 20.00, 'Bột mì số 8 rách bao bị ẩm mốc cục bộ, không đạt ATTP', 'XL000001', 'minhchung_botmi_am_TH01.pdf', 'Đã duyệt', 1),
('TH000002', '2026-10-26 16:15:00', 'NV003', 'TK_20261026_033', 15.00, 'Bánh quy Danisa 200g móp vỡ hộp thiếc nặng tại X1-K01-T01', NULL, 'minhchung_danisa_mop_TH02.pdf', 'Chờ duyệt', 1),
('TH000003', '2026-10-27 09:30:00', 'NV003', 'TK_20261024_015', 40.00, 'Trứng gà tươi vỡ nứt trong kho lạnh L1-K03-T01', NULL, 'minhchung_trung_vo_TH03.pdf', 'Chờ duyệt', 1),
('TH000005', '2026-11-16 09:00:00', 'NV004', 'TK_20261101_035', 30.00, 'Men khô ngọt Mauri quá hạn sử dụng (HSD 15/11/2026) tại kho mát M1-K01-T02', NULL, 'bienban_hethan_NL009.pdf', 'Đã duyệt', 1),
('TH000006', '2026-11-11 09:00:00', 'NV003', 'TK_20261112_037', 25.00, 'Bánh quy gừng quế Noel quá hạn sử dụng (HSD 10/11/2026) tại kho cách ly X1-K01-T02', NULL, 'bienban_hethan_TP011.pdf', 'Đã tiêu hủy', 1),
('TH000007', '2026-10-10 09:00:00', 'NV004', 'TK_20261020_002', 15.00, '15kg bột mì số 8 bị ướt do rò rỉ mái che khu A1', NULL, 'bienban_dotxuat_1010.pdf', 'Đã tiêu hủy', 1),
('TH000008', '2026-10-14 10:00:00', 'NV003', 'TK_20261021_004', 12.00, '12kg bột mì số 8 cũ cần hủy theo kế hoạch vệ sinh kho', NULL, 'bienban_1014.pdf', 'Đã duyệt', 1),
('TH000009', '2026-11-23 11:00:00', 'NV003', 'TK_20261122_038', 30.00, '30 hộp bánh quy gừng quế Noel quá hạn sử dụng 22/11/2026', NULL, 'bienban_hethan_1123.pdf', 'Chờ duyệt', 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dotkiemke`
--

CREATE TABLE `dotkiemke` (
  `maDotKiemKe` varchar(30) NOT NULL COMMENT 'PK: KK_YYYY_xx',
  `tenDotKiemKe` varchar(100) NOT NULL,
  `ngayBatDau` date NOT NULL,
  `ngayKetThuc` date DEFAULT NULL,
  `nguoiBanHanh` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Ban giám đốc ban hành đợt kiểm kê',
  `trangThai` varchar(50) NOT NULL DEFAULT 'Mới tạo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `dotkiemke`
--

INSERT INTO `dotkiemke` (`maDotKiemKe`, `tenDotKiemKe`, `ngayBatDau`, `ngayKetThuc`, `nguoiBanHanh`, `trangThai`) VALUES
('KK_2026_T08_ALL', 'Kiểm kê định kỳ toàn kho Tháng 08/2026', '2026-08-28', '2026-08-30', 'NV015', 'Hoàn tất'),
('KK_2026_T09_NVL', 'Kiểm kê định kỳ Kho Nguyên Liệu Tháng 09/2026', '2026-09-25', '2026-09-27', 'NV015', 'Hoàn tất'),
('KK_2026_T09_TP', 'Kiểm kê định kỳ Kho Thành Phẩm Tháng 09/2026', '2026-09-28', '2026-09-30', 'NV015', 'Hoàn tất'),
('KK_2026_T10_NVL', 'Kiểm kê định kỳ Kho Nguyên Liệu Tháng 10/2026', '2026-10-25', '2026-10-28', 'NV015', 'Đang diễn ra'),
('KK_2026_T10_TP', 'Kiểm kê định kỳ Kho Thành Phẩm Tháng 10/2026', '2026-10-26', '2026-10-29', 'NV015', 'Đang diễn ra'),
('KK_2026_T11_ALL', 'Kiểm kê định kỳ toàn nhà máy cuối Tháng 11/2026', '2026-11-28', '2026-11-30', 'NV015', 'Mới tạo'),
('KK_2026_T11_CANCEL', 'Đợt kiểm kê đột xuất kho phụ (Đã hủy do bảo trì)', '2026-11-10', '2026-11-11', 'NV015', 'Hủy');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `kehoachsanxuat`
--

CREATE TABLE `kehoachsanxuat` (
  `maKeHoach` varchar(20) NOT NULL COMMENT 'PK: KHSX...',
  `maPhanXuong` varchar(20) NOT NULL,
  `ngayBatDau` date NOT NULL,
  `ngayKetThuc` date NOT NULL,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Lập kế hoạch'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `kehoachsanxuat`
--

INSERT INTO `kehoachsanxuat` (`maKeHoach`, `maPhanXuong`, `ngayBatDau`, `ngayKetThuc`, `trangThai`) VALUES
('KHSX2026100101', 'PX-NUONG-01', '2026-10-01', '2026-10-31', 'Đang sản xuất'),
('KHSX2026101002', 'PX-DONGGOI-02', '2026-10-10', '2026-11-10', 'Đang sản xuất'),
('KHSX2026101503', 'PX-KEPKEM-03', '2026-10-15', '2026-11-15', 'Đang sản xuất'),
('KHSX2026102004', 'PX-DACSAN-04', '2026-10-20', '2026-11-20', 'Đang sản xuất'),
('KHSX2026110105', 'PX-NUONG-01', '2026-11-01', '2026-11-30', 'Lập kế hoạch'),
('KHSX2026111506', 'PX-DONGGOI-02', '2026-11-15', '2026-11-25', 'Hoàn thành');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `kho`
--

CREATE TABLE `kho` (
  `maKho` varchar(20) NOT NULL COMMENT 'PK: KHO_xxx',
  `tenKho` varchar(100) NOT NULL,
  `loaiKho` varchar(50) NOT NULL COMMENT 'Kho NVL | Kho Thành phẩm | Kho Hàng lỗi',
  `dieuKienBaoQuan` varchar(50) NOT NULL DEFAULT 'Thường' COMMENT 'Kho khô | Kho mát | Kho lạnh | Thường (đối chiếu với nguyenlieu.loaiKhoBaoQuan)',
  `diaChi` varchar(200) DEFAULT NULL,
  `sucChuaToiDa` int(11) NOT NULL DEFAULT 1000,
  `sucChuaHienTai` int(11) NOT NULL DEFAULT 0,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Hoạt động'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `kho`
--

INSERT INTO `kho` (`maKho`, `tenKho`, `loaiKho`, `dieuKienBaoQuan`, `diaChi`, `sucChuaToiDa`, `sucChuaHienTai`, `trangThai`) VALUES
('KHO_LOI_01', 'Kho Hàng Lỗi & Cách Ly', 'Kho Hàng lỗi', 'Thường', 'Khu C - Nhà máy Bánh Quy', 3000, 45, 'Hoạt động'),
('KHO_LOI_02', 'Kho Hàng Lỗi & Chờ Tiêu Hủy 2', 'Kho Hàng lỗi', 'Thường', 'Khu C2 - Nhà máy Bánh Quy', 4000, 0, 'Hoạt động'),
('KHO_NVL_01', 'Kho Nguyên Liệu Khô 1', 'Kho NVL', 'Kho khô', 'Khu A1 - Nhà máy Bánh Quy', 15000, 6100, 'Hoạt động'),
('KHO_NVL_02', 'Kho Nguyên Liệu Lạnh', 'Kho NVL', 'Kho lạnh', 'Khu A2 - Nhà máy Bánh Quy', 10000, 6700, 'Hoạt động'),
('KHO_NVL_03', 'Kho Nguyên Liệu Mát', 'Kho NVL', 'Kho mát', 'Khu A3 - Nhà máy Bánh Quy', 8000, 90, 'Hoạt động'),
('KHO_NVL_04', 'Kho Nguyên Liệu Phụ 4', 'Kho NVL', 'Kho khô', 'Khu A4 - Đang bảo trì hệ thống hút ẩm', 5000, 0, 'Ngừng hoạt động'),
('KHO_NVL_05', 'Kho Nguyên Liệu Khô 2', 'Kho NVL', 'Kho khô', 'Khu A5 - Nhà máy Bánh Quy', 12000, 0, 'Hoạt động'),
('KHO_TP_01', 'Kho Thành Phẩm Bánh Quy 1', 'Kho Thành phẩm', 'Thường', 'Khu B1 - Nhà máy Bánh Quy', 20000, 8150, 'Hoạt động'),
('KHO_TP_02', 'Kho Thành Phẩm Bánh Quy 2', 'Kho Thành phẩm', 'Thường', 'Khu B2 - Nhà máy Bánh Quy', 15000, 820, 'Hoạt động'),
('KHO_TP_03', 'Kho Thành Phẩm Dự Phòng 3', 'Kho Thành phẩm', 'Thường', 'Khu B3 - Nhà máy Bánh Quy', 8000, 0, 'Ngừng hoạt động'),
('KHO_TP_04', 'Kho Thành Phẩm Bánh Quy 4', 'Kho Thành phẩm', 'Thường', 'Khu B4 - Nhà máy Bánh Quy', 12000, 0, 'Hoạt động'),
('KHO_TP_05', 'Kho Thành Phẩm Xuất Khẩu 5', 'Kho Thành phẩm', 'Thường', 'Khu B5 - Nhà máy Bánh Quy', 15000, 0, 'Hoạt động');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `lenhdieuphoinhap`
--

CREATE TABLE `lenhdieuphoinhap` (
  `maLenhDieuPhoi` varchar(30) NOT NULL COMMENT 'PK: LDPN_YYYYMMDD_xxx',
  `maPhieuYeuCau` varchar(30) NOT NULL,
  `maLoNL` varchar(30) DEFAULT NULL,
  `maLoTP` varchar(30) DEFAULT NULL,
  `maKhoTiepNhan` varchar(20) NOT NULL,
  `soLuongPhanBo` decimal(12,2) NOT NULL,
  `ngayDieuPhoi` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiDieuPhoi` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Quản lý kho',
  `lyDoGiaiTrinh` varchar(255) DEFAULT NULL COMMENT 'Ghi chú điều phối (tùy chọn khi nhập kho thường; bắt buộc giải trình khi tách kho hoặc chuyển Kho Hàng Lỗi)',
  `trangThai` varchar(50) NOT NULL DEFAULT 'Chờ nhập kho'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `lenhdieuphoinhap`
--

INSERT INTO `lenhdieuphoinhap` (`maLenhDieuPhoi`, `maPhieuYeuCau`, `maLoNL`, `maLoTP`, `maKhoTiepNhan`, `soLuongPhanBo`, `ngayDieuPhoi`, `nguoiDieuPhoi`, `lyDoGiaiTrinh`, `trangThai`) VALUES
('LDPN_20260905_001', 'PYCN_20261021_001', 'LONL_20260905_001', NULL, 'KHO_NVL_01', 1200.00, '2026-09-05 08:30:00', 'NV004', 'Nhập 1.2 tấn đường tinh luyện Biên Hòa kỳ 09', 'Đã nhập kho'),
('LDPN_20260910_001', 'PYCN_20261022_001', 'LONL_20260910_001', NULL, 'KHO_NVL_01', 400.00, '2026-09-10 09:00:00', 'NV004', 'Nhập 400kg sữa bột béo Fonterra', 'Đã nhập kho'),
('LDPN_20260912_001', 'PYCN_20261025_001', NULL, 'LOTP_20260912_001', 'KHO_TP_01', 500.00, '2026-09-12 13:30:00', 'NV003', 'Nhập 500 hộp Danisa 454g kỳ tháng 09', 'Đã nhập kho'),
('LDPN_20260918_001', 'PYCN_20261026_001', NULL, 'LOTP_20260918_001', 'KHO_TP_02', 700.00, '2026-09-18 14:00:00', 'NV003', 'Nhập 700 hộp AFC Lúa mì tháng 09', 'Đã nhập kho'),
('LDPN_20260920_001', 'PYCN_20261021_001', 'LONL_20261001_002', NULL, 'KHO_NVL_01', 1520.00, '2026-09-20 08:30:00', 'NV004', 'Điều phối nhập bột mì số 8 kỳ tháng 09', 'Đã nhập kho'),
('LDPN_20261001_001', 'PYCN_20261021_001', 'LONL_20261001_001', NULL, 'KHO_NVL_01', 1000.00, '2026-10-01 08:30:00', 'NV004', 'Đã nhập bột mì số 8 lô 001', 'Đã nhập kho'),
('LDPN_20261002_001', 'PYCN_20261025_001', NULL, 'LOTP_20261002_001', 'KHO_TP_01', 600.00, '2026-10-02 08:30:00', 'NV003', 'Đã nhập mẻ Danisa đầu tháng', 'Đã nhập kho'),
('LDPN_20261005_001', 'PYCN_20261022_001', 'LONL_20261005_001', NULL, 'KHO_NVL_02', 800.00, '2026-10-05 09:45:00', 'NV003', 'Đã nhập bơ Anchor lô 001', 'Đã nhập kho'),
('LDPN_20261006_001', 'PYCN_20261025_001', NULL, 'LOTP_20261006_001', 'KHO_TP_01', 2000.00, '2026-10-06 09:00:00', 'NV004', 'Đã nhập lô Oreo Vani', 'Đã nhập kho'),
('LDPN_20261012_001', 'PYCN_20261026_001', NULL, 'LOTP_20261014_001', 'KHO_TP_02', 450.00, '2026-10-14 15:00:00', 'NV004', 'Nhập 450 hộp AFC Tảo biển tháng 10', 'Đã nhập kho'),
('LDPN_20261015_001', 'PYCN_20261025_001', NULL, 'LOTP_20261015_099', 'KHO_TP_01', 2400.00, '2026-10-15 08:00:00', 'NV003', 'Phân bổ mẻ lớn 2.400 hộp chia 3 kệ dãy B1', 'Đã nhập kho'),
('LDPN_20261022_001', 'PYCN_20261021_001', 'LONL_20261022_001', NULL, 'KHO_NVL_01', 2000.00, '2026-10-22 09:00:00', 'NV004', 'Điều phối 2 tấn bột mì số 8 vào Kho khô', 'Chờ nhập kho'),
('LDPN_20261022_002', 'PYCN_20261021_001', 'LONL_20261022_002', NULL, 'KHO_NVL_01', 1500.00, '2026-10-22 10:30:00', 'NV004', 'Điều phối 1.5 tấn bột mì số 11 vào Kho khô', 'Chờ nhập kho'),
('LDPN_20261023_001', 'PYCN_20261022_001', 'LONL_20261023_001', NULL, 'KHO_NVL_02', 900.00, '2026-10-23 11:15:00', 'NV003', 'Điều phối 900kg bơ Anchor vào Kho lạnh', 'Chờ nhập kho'),
('LDPN_20261026_001', 'PYCN_20261026_001', NULL, 'LOTP_20261026_001', 'KHO_TP_01', 1200.00, '2026-10-26 08:30:00', 'NV003', 'Tiếp nhận mẻ Danisa 200g từ PX1', 'Chờ nhập kho'),
('LDPN_20261026_002', 'PYCN_20261026_001', NULL, 'LOTP_20261026_002', 'KHO_TP_01', 1500.00, '2026-10-26 10:00:00', 'NV004', 'Nhập kho bánh quy Cosy Marie 300g', 'Chờ nhập kho'),
('LDPN_20261026_003', 'PYCN_20261026_001', NULL, 'LOTP_20261026_003', 'KHO_TP_01', 2000.00, '2026-10-26 13:45:00', 'NV003', 'Nhập kho lô Oreo Vani từ PX3', 'Chờ nhập kho'),
('LDPN_20261102_001', 'PYCN_20261027_002', 'LONL_20261102_001', NULL, 'KHO_NVL_02', 3000.00, '2026-11-02 07:45:00', 'NV003', 'Nhập 3.000 trứng gà Ba Huân vào Kho lạnh', 'Đã nhập kho'),
('LDPN_20261105_001', 'PYCN_20261026_001', NULL, 'LOTP_20261105_001', 'KHO_TP_02', 120.00, '2026-11-05 14:00:00', 'NV003', 'Nhập mẻ bánh Cosy Mè tháng 11 vào Kho TP 02', 'Đã nhập kho'),
('LDPN_20261112_001', 'PYCN_20261124_001', 'LONL_20261112_001', NULL, 'KHO_NVL_01', 180.00, '2026-11-12 10:00:00', 'NV004', 'Nhập 180kg hạt mè trắng rang', 'Đã nhập kho'),
('LDPN_20261114_001', 'PYCN_20261123_001', NULL, 'LOTP_20261114_001', 'KHO_TP_01', 320.00, '2026-11-14 16:00:00', 'NV003', 'Nhập 320 hộp Choreo chip socola tháng 11', 'Đã nhập kho'),
('LDPN_20261118_001', 'PYCN_20261118_001', 'LONL_20261025_099', NULL, 'KHO_LOI_01', 50.00, '2026-11-18 09:00:00', 'NV004', 'Lệnh điều phối đã hủy do NCC thu hồi lô trả', 'Đã hủy'),
('LDPN_20261119_001', 'PYCN_20261025_001', NULL, 'LOTP_20261118_099', 'KHO_LOI_01', 40.00, '2026-11-19 09:00:00', 'NV003', 'Lô hộp thiếc 681g không đạt độ kín khí - nhập Kho Hàng Lỗi cách ly', 'Chờ nhập kho'),
('LDPN_20261122_001', 'PYCN_20261122_002', NULL, 'LOTP_20261122_011', 'KHO_TP_01', 700.00, '2026-11-22 09:30:00', 'NV003', 'Điều phối Danisa 200g vào Kho TP 01', 'Chờ nhập kho'),
('LDPN_20261122_002', 'PYCN_20261122_002', NULL, 'LOTP_20261122_012', 'KHO_TP_02', 850.00, '2026-11-22 09:35:00', 'NV003', 'Tách Cosy Marie 300g sang Kho TP 02', 'Chờ nhập kho'),
('LDPN_20261124_001', 'PYCN_20261124_001', 'LONL_20261124_001', NULL, 'KHO_NVL_01', 120.00, '2026-11-24 14:00:00', 'NV004', 'Phân bổ 120kg bột nở Alsa Đạt chuẩn vào Kho khô', 'Chờ nhập kho'),
('LDPN_20261124_002', 'PYCN_20261124_001', 'LONL_20261124_002', NULL, 'KHO_LOI_01', 40.00, '2026-11-24 14:15:00', 'NV004', 'Lô hương vani Không đạt QC - chuyển Kho Hàng Lỗi cách ly', 'Chờ nhập kho'),
('LDPN_20261124_003', 'PYCN_20261122_001', NULL, 'LOTP_20261124_001', 'KHO_TP_01', 600.00, '2026-11-24 15:00:00', 'NV003', 'Nhập 600 hộp Danisa 454g vào Kho Thành Phẩm 1', 'Chờ nhập kho'),
('LDPN_20261124_004', 'PYCN_20261123_001', NULL, 'LOTP_20261124_002', 'KHO_TP_02', 400.00, '2026-11-24 15:30:00', 'NV003', 'Nhập 400 hộp Oreo Socola vào Kho Thành Phẩm 2', 'Chờ nhập kho'),
('LDPN_20261126_001', 'PYCN_20261126_001', NULL, 'LOTP_20261126_001', 'KHO_TP_01', 1200.00, '2026-11-26 10:00:00', 'NV004', 'Điều phối trước lô Oreo Vani 133g về Kho TP 01', 'Chờ nhập kho'),
('LDPN_20261128_099', 'PYCN_20261122_001', NULL, 'LOTP_20261128_099', 'KHO_TP_01', 2500.00, '2026-11-28 08:30:00', 'NV003', 'Lô xuất khẩu cuối năm 2.500 hộp bánh Cosy Marie', 'Chờ nhập kho');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `lenhdieuphoixuat`
--

CREATE TABLE `lenhdieuphoixuat` (
  `maLenh` varchar(30) NOT NULL COMMENT 'PK: LDPX_YYYYMMDD_xxx',
  `maPhieuYeuCau` varchar(30) NOT NULL COMMENT 'App kiểm tra chỉ cho tối đa 1 lệnh trangThai <> Đã hủy mỗi phiếu',
  `maKho` varchar(20) NOT NULL,
  `ngayDieuPhoi` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiDieuPhoi` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Quản lý kho',
  `trangThai` varchar(50) NOT NULL DEFAULT 'Chờ xuất kho'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `lenhdieuphoixuat`
--

INSERT INTO `lenhdieuphoixuat` (`maLenh`, `maPhieuYeuCau`, `maKho`, `ngayDieuPhoi`, `nguoiDieuPhoi`, `trangThai`) VALUES
('LDPX_20260915_001', 'PYCX_20260915_001', 'KHO_NVL_02', '2026-09-15 08:00:00', 'NV004', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20260922_001', 'PYCX_20260922_001', 'KHO_NVL_01', '2026-09-22 08:00:00', 'NV004', 'Hoàn tất xuất kho'),
('LDPX_20260925_001', 'PYCX_20260925_001', 'KHO_TP_01', '2026-09-25 10:00:00', 'NV003', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20261015_001', 'PYCX_20261015_001', 'KHO_NVL_01', '2026-10-15 09:00:00', 'NV004', 'Hoàn tất xuất kho'),
('LDPX_20261018_001', 'PYCX_20261018_001', 'KHO_TP_02', '2026-10-18 11:00:00', 'NV003', 'Hoàn tất xuất kho'),
('LDPX_20261026_001', 'PYCX_20261026_001', 'KHO_NVL_01', '2026-10-26 10:00:00', 'NV004', 'Hoàn tất xuất kho'),
('LDPX_20261026_002', 'PYCX_20261026_002', 'KHO_TP_01', '2026-10-26 14:30:00', 'NV003', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20261027_001', 'PYCX_20261027_003', 'KHO_NVL_01', '2026-10-27 08:30:00', 'NV004', 'Chờ xuất kho'),
('LDPX_20261027_002', 'PYCX_20261027_006', 'KHO_TP_01', '2026-10-27 09:15:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261110_001', 'PYCX_20261110_001', 'KHO_TP_01', '2026-11-10 08:30:00', 'NV003', 'Hoàn tất xuất kho'),
('LDPX_20261116_001', 'PYCX_20261116_001', 'KHO_NVL_01', '2026-11-16 09:30:00', 'NV004', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20261118_001', 'PYCX_20261118_001', 'KHO_NVL_01', '2026-11-18 08:30:00', 'NV004', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20261120_001', 'PYCX_20261120_001', 'KHO_TP_01', '2026-11-20 13:30:00', 'NV003', 'Hoàn tất xuất kho (Thiếu hàng)'),
('LDPX_20261124_001', 'PYCX_20261124_001', 'KHO_NVL_02', '2026-11-24 09:00:00', 'NV004', 'Chờ xuất kho'),
('LDPX_20261124_002', 'PYCX_20261124_002', 'KHO_TP_01', '2026-11-24 09:30:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261129_001', 'PYCX_20261129_001', 'KHO_TP_01', '2026-11-29 10:00:00', 'NV003', 'Hoàn tất xuất kho'),
('LDPX_20261129_002', 'PYCX_20261129_002', 'KHO_TP_02', '2026-11-29 11:00:00', 'NV003', 'Hoàn tất xuất kho'),
('LDPX_20261201_001', 'PYCX_20261201_001', 'KHO_TP_01', '2026-12-01 08:00:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261201_002', 'PYCX_20261201_002', 'KHO_TP_01', '2026-12-01 08:15:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261201_003', 'PYCX_20261201_003', 'KHO_TP_01', '2026-12-01 08:30:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261201_004', 'PYCX_20261201_004', 'KHO_TP_01', '2026-12-01 08:45:00', 'NV011', 'Chờ xuất kho'),
('LDPX_20261201_005', 'PYCX_20261201_005', 'KHO_TP_02', '2026-12-01 09:00:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261201_006', 'PYCX_20261201_006', 'KHO_TP_02', '2026-12-01 09:15:00', 'NV003', 'Chờ xuất kho'),
('LDPX_20261201_007', 'PYCX_20261201_007', 'KHO_TP_02', '2026-12-01 09:30:00', 'NV011', 'Chờ xuất kho'),
('LDPX_20261201_008', 'PYCX_20261201_008', 'KHO_TP_02', '2026-12-01 09:45:00', 'NV011', 'Chờ xuất kho');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `longuyenlieu`
--

CREATE TABLE `longuyenlieu` (
  `maLoNL` varchar(30) NOT NULL COMMENT 'PK: LONL_YYYYMMDD_xxx',
  `maNL` varchar(20) NOT NULL,
  `maNCC` varchar(20) DEFAULT NULL,
  `ngaySanXuat` date NOT NULL,
  `hanSuDung` date NOT NULL,
  `soLuongLo` decimal(12,2) NOT NULL COMMENT 'Số lượng ban đầu của lô khi Import Excel (UC 1.1) để QC kiểm định',
  `soLuongTon` decimal(12,2) NOT NULL DEFAULT 0.00,
  `trangThaiKiemDinh` varchar(50) NOT NULL DEFAULT 'Chờ kiểm định',
  `trangThai` varchar(50) NOT NULL DEFAULT 'Chờ điều phối'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `longuyenlieu`
--

INSERT INTO `longuyenlieu` (`maLoNL`, `maNL`, `maNCC`, `ngaySanXuat`, `hanSuDung`, `soLuongLo`, `soLuongTon`, `trangThaiKiemDinh`, `trangThai`) VALUES
('LONL_20260801_099', 'NL009', 'NCC06', '2026-08-01', '2026-11-15', 30.00, 30.00, 'Đạt', 'Đã lưu kho'),
('LONL_20260905_001', 'NL004', 'NCC03', '2026-09-01', '2027-09-01', 1200.00, 1200.00, 'Đạt', 'Đã lưu kho'),
('LONL_20260910_001', 'NL005', 'NCC02', '2026-09-08', '2027-06-08', 400.00, 400.00, 'Đạt', 'Đã lưu kho'),
('LONL_20260915_001', 'NL007', 'NCC05', '2026-09-10', '2027-03-10', 60.00, 60.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261001_001', 'NL001', 'NCC01', '2026-09-01', '2026-12-08', 1000.00, 1000.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261001_002', 'NL001', 'NCC01', '2026-09-15', '2026-12-20', 1500.00, 1500.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261001_003', 'NL001', 'NCC01', '2026-10-01', '2027-03-15', 2000.00, 1200.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261005_001', 'NL003', 'NCC02', '2026-09-10', '2026-12-10', 800.00, 800.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261005_002', 'NL003', 'NCC02', '2026-10-01', '2027-01-15', 1200.00, 400.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261008_001', 'NL004', 'NCC03', '2026-09-05', '2026-12-15', 2500.00, 1200.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261008_002', 'NL004', 'NCC03', '2026-10-05', '2027-04-10', 3000.00, 1200.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261010_001', 'NL006', 'NCC04', '2026-10-08', '2026-12-05', 5000.00, 2500.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261010_002', 'NL006', 'NCC04', '2026-10-18', '2026-12-25', 6000.00, 3000.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261021_001', 'NL001', 'NCC01', '2026-10-18', '2027-04-18', 1800.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261021_002', 'NL003', 'NCC02', '2026-10-19', '2027-02-19', 700.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261022_001', 'NL001', 'NCC01', '2026-10-15', '2027-04-15', 2000.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LONL_20261022_002', 'NL002', 'NCC01', '2026-10-16', '2027-04-16', 1500.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LONL_20261023_001', 'NL003', 'NCC02', '2026-10-18', '2027-02-18', 900.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LONL_20261023_002', 'NL004', 'NCC03', '2026-10-20', '2027-04-20', 2200.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LONL_20261025_099', 'NL001', 'NCC01', '2026-10-10', '2027-04-10', 500.00, 0.00, 'Không đạt', 'Khóa'),
('LONL_20261026_001', 'NL001', 'NCC01', '2026-10-24', '2027-04-24', 2500.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LONL_20261026_002', 'NL002', 'NCC01', '2026-10-25', '2027-04-25', 1800.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LONL_20261026_003', 'NL006', 'NCC04', '2026-10-26', '2026-12-26', 4000.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LONL_20261026_004', 'NL011', 'NCC09', '2026-10-22', '2027-04-22', 600.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LONL_20261102_001', 'NL006', 'NCC04', '2026-11-01', '2026-12-15', 3000.00, 3000.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261112_001', 'NL013', 'NCC08', '2026-11-10', '2027-08-10', 180.00, 180.00, 'Đạt', 'Đã lưu kho'),
('LONL_20261120_001', 'NL007', 'NCC05', '2026-11-15', '2027-05-15', 200.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261124_001', 'NL008', 'NCC03', '2026-11-10', '2027-11-10', 120.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LONL_20261124_002', 'NL010', 'NCC07', '2026-11-12', '2027-08-12', 40.00, 0.00, 'Không đạt', 'Chờ nhập kho'),
('LONL_20261124_003', 'NL012', 'NCC08', '2026-11-18', '2028-11-18', 300.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `lothanhpham`
--

CREATE TABLE `lothanhpham` (
  `maLoTP` varchar(30) NOT NULL COMMENT 'PK: LOTP_YYYYMMDD_xxx',
  `maTP` varchar(20) NOT NULL,
  `maKeHoach` varchar(20) DEFAULT NULL,
  `ngaySanXuat` date NOT NULL,
  `hanSuDung` date NOT NULL,
  `soLuongLo` decimal(12,2) NOT NULL COMMENT 'Số lượng mẻ bánh phân xưởng bàn giao để QC kiểm định',
  `soLuongTon` decimal(12,2) NOT NULL DEFAULT 0.00,
  `trangThaiKiemDinh` varchar(50) NOT NULL DEFAULT 'Chờ kiểm định',
  `trangThai` varchar(50) NOT NULL DEFAULT 'Chờ điều phối'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `lothanhpham`
--

INSERT INTO `lothanhpham` (`maLoTP`, `maTP`, `maKeHoach`, `ngaySanXuat`, `hanSuDung`, `soLuongLo`, `soLuongTon`, `trangThaiKiemDinh`, `trangThai`) VALUES
('LOTP_20260815_099', 'TP011', 'KHSX2026102004', '2026-08-15', '2026-11-10', 25.00, 0.00, 'Đạt', 'Đã xuất hết'),
('LOTP_20260820_098', 'TP011', 'KHSX2026102004', '2026-08-20', '2026-11-22', 30.00, 30.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20260912_001', 'TP002', 'KHSX2026100101', '2026-09-12', '2027-03-12', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20260918_001', 'TP008', 'KHSX2026101002', '2026-09-18', '2027-03-18', 700.00, 700.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261002_001', 'TP001', 'KHSX2026100101', '2026-10-02', '2026-12-09', 600.00, 600.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261003_001', 'TP002', 'KHSX2026100101', '2026-10-03', '2026-12-11', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261004_001', 'TP004', 'KHSX2026101002', '2026-10-04', '2026-12-07', 1200.00, 1200.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261005_001', 'TP001', 'KHSX2026100101', '2026-10-05', '2026-12-22', 865.00, 865.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261006_001', 'TP006', 'KHSX2026101503', '2026-10-06', '2026-12-18', 2000.00, 2000.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261008_001', 'TP008', 'KHSX2026101002', '2026-10-08', '2026-12-28', 1100.00, 1100.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261009_001', 'TP010', 'KHSX2026102004', '2026-10-09', '2027-02-09', 700.00, 700.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261012_001', 'TP002', 'KHSX2026100101', '2026-10-12', '2027-03-20', 800.00, 800.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261014_001', 'TP009', 'KHSX2026101503', '2026-10-14', '2027-04-14', 450.00, 450.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261015_001', 'TP001', 'KHSX2026100101', '2026-10-15', '2027-04-15', 1000.00, 1000.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261015_099', 'TP001', 'KHSX2026100101', '2026-10-14', '2027-04-14', 2400.00, 2400.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261025_001', 'TP001', 'KHSX2026100101', '2026-10-25', '2027-04-25', 900.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261025_002', 'TP003', 'KHSX2026100101', '2026-10-25', '2027-04-25', 250.00, 0.00, 'Không đạt', 'Chờ điều phối'),
('LOTP_20261026_001', 'TP001', 'KHSX2026100101', '2026-10-25', '2027-04-25', 1200.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261026_002', 'TP004', 'KHSX2026101002', '2026-10-26', '2027-04-26', 1500.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261026_003', 'TP006', 'KHSX2026101503', '2026-10-25', '2027-03-25', 2000.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261027_001', 'TP001', 'KHSX2026100101', '2026-10-27', '2027-04-27', 1000.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LOTP_20261027_002', 'TP006', 'KHSX2026101503', '2026-10-27', '2027-03-27', 1500.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LOTP_20261105_001', 'TP005', 'KHSX2026101002', '2026-11-05', '2027-05-05', 120.00, 120.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261114_001', 'TP012', 'KHSX2026110105', '2026-11-14', '2027-05-14', 320.00, 320.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261118_099', 'TP003', 'KHSX2026100101', '2026-11-18', '2027-05-18', 40.00, 0.00, 'Không đạt', 'Chờ nhập kho'),
('LOTP_20261122_001', 'TP002', 'KHSX2026110105', '2026-11-20', '2027-05-20', 480.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261122_002', 'TP008', 'KHSX2026110105', '2026-11-20', '2027-05-20', 120.00, 0.00, 'Không đạt', 'Chờ điều phối'),
('LOTP_20261122_003', 'TP009', 'KHSX2026110105', '2026-11-21', '2027-05-21', 200.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LOTP_20261122_011', 'TP001', 'KHSX2026110105', '2026-11-21', '2027-05-21', 700.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261122_012', 'TP004', 'KHSX2026110105', '2026-11-21', '2027-05-21', 850.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261123_001', 'TP007', 'KHSX2026101503', '2026-11-22', '2027-05-22', 360.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261123_002', 'TP010', 'KHSX2026101503', '2026-11-22', '2027-05-22', 240.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261123_011', 'TP012', 'KHSX2026102004', '2026-11-22', '2027-04-22', 200.00, 0.00, 'Không đạt', 'Chờ điều phối'),
('LOTP_20261124_001', 'TP002', 'KHSX2026110105', '2026-11-23', '2027-05-23', 600.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261124_002', 'TP007', 'KHSX2026101503', '2026-11-23', '2027-05-23', 400.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261124_011', 'TP008', 'KHSX2026101503', '2026-11-23', '2027-05-23', 900.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261124_012', 'TP009', 'KHSX2026101503', '2026-11-23', '2027-05-23', 750.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261125_001', 'TP010', 'KHSX2026102004', '2026-11-24', '2027-03-24', 500.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261125_002', 'TP011', 'KHSX2026102004', '2026-11-24', '2027-02-24', 350.00, 0.00, 'Chờ kiểm định', 'Chờ điều phối'),
('LOTP_20261126_001', 'TP006', 'KHSX2026101503', '2026-11-25', '2027-04-25', 1200.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261126_002', 'TP007', 'KHSX2026101503', '2026-11-25', '2027-04-25', 600.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261127_001', 'TP004', 'KHSX2026101002', '2026-11-26', '2027-05-26', 1000.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261127_002', 'TP005', 'KHSX2026101002', '2026-11-26', '2027-05-26', 120.00, 0.00, 'Không đạt', 'Chờ điều phối'),
('LOTP_20261128_001', 'TP003', 'KHSX2026100101', '2026-11-27', '2027-05-27', 180.00, 0.00, 'Không đạt', 'Chờ điều phối'),
('LOTP_20261128_099', 'TP004', 'KHSX2026110105', '2026-11-28', '2027-05-28', 2500.00, 0.00, 'Đạt', 'Chờ nhập kho'),
('LOTP_20261129_001', 'TP001', 'KHSX2026110105', '2026-11-28', '2027-05-28', 800.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261129_002', 'TP002', 'KHSX2026110105', '2026-11-28', '2027-05-28', 450.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LOTP_20261201_001', 'TP001', 'KHSX2026100101', '2026-10-10', '2027-04-10', 600.00, 600.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_002', 'TP002', 'KHSX2026100101', '2026-10-12', '2027-04-12', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_003', 'TP008', 'KHSX2026101002', '2026-10-14', '2027-04-14', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_004', 'TP004', 'KHSX2026101002', '2026-09-15', '2027-01-15', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_005', 'TP004', 'KHSX2026101002', '2026-10-20', '2027-03-20', 700.00, 700.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_006', 'TP006', 'KHSX2026101503', '2026-10-16', '2027-04-16', 600.00, 600.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_007', 'TP008', 'KHSX2026101002', '2026-10-17', '2027-04-17', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_008', 'TP010', 'KHSX2026102004', '2026-10-18', '2027-04-18', 400.00, 400.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_009', 'TP001', 'KHSX2026100101', '2026-10-01', '2027-04-01', 600.00, 250.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_010', 'TP010', 'KHSX2026102004', '2026-10-18', '2027-04-18', 600.00, 600.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_011', 'TP001', 'KHSX2026100101', '2026-10-19', '2027-04-19', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_012', 'TP006', 'KHSX2026101503', '2026-10-20', '2027-04-20', 700.00, 700.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_013', 'TP004', 'KHSX2026101002', '2026-09-20', '2027-01-20', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_014', 'TP004', 'KHSX2026101002', '2026-10-25', '2027-03-25', 600.00, 600.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_015', 'TP002', 'KHSX2026100101', '2026-10-21', '2027-04-21', 400.00, 400.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_016', 'TP008', 'KHSX2026101002', '2026-10-22', '2027-04-22', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_017', 'TP010', 'KHSX2026102004', '2026-10-23', '2027-04-23', 500.00, 500.00, 'Đạt', 'Đã lưu kho'),
('LOTP_20261201_018', 'TP006', 'KHSX2026101503', '2026-10-02', '2027-04-02', 700.00, 300.00, 'Đạt', 'Đã lưu kho');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nguyenlieu`
--

CREATE TABLE `nguyenlieu` (
  `maNL` varchar(20) NOT NULL COMMENT 'PK: NLxxx',
  `tenNL` varchar(150) NOT NULL,
  `donViTinh` varchar(20) NOT NULL COMMENT 'Khóa không cho sửa khi đã phát sinh giao dịch',
  `loaiKhoBaoQuan` varchar(50) NOT NULL DEFAULT 'Kho khô' COMMENT 'Kho khô | Kho mát | Kho lạnh (phải khớp kho.dieuKienBaoQuan)',
  `nhietDoTieuChuan` float DEFAULT NULL,
  `doAmTieuChuan` float DEFAULT NULL,
  `dinhMucToiThieu` decimal(12,2) NOT NULL DEFAULT 0.00,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Hoạt động' COMMENT 'Hoạt động | Ngừng sử dụng',
  `soLuongTon` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Tổng tồn dẫn xuất đồng bộ từ tonkho'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nguyenlieu`
--

INSERT INTO `nguyenlieu` (`maNL`, `tenNL`, `donViTinh`, `loaiKhoBaoQuan`, `nhietDoTieuChuan`, `doAmTieuChuan`, `dinhMucToiThieu`, `trangThai`, `soLuongTon`) VALUES
('NL001', 'Bột mì đa dụng thượng hạng số 8', 'Kg', 'Kho khô', 25, 60, 500.00, 'Hoạt động', 3700.00),
('NL002', 'Bột mì chuyên dụng làm bánh quy số 11', 'Kg', 'Kho khô', 25, 60, 400.00, 'Hoạt động', 0.00),
('NL003', 'Bơ lạt Anchor New Zealand (Thùng 25kg)', 'Kg', 'Kho lạnh', 4, 55, 200.00, 'Hoạt động', 1200.00),
('NL004', 'Đường tinh luyện Biên Hòa Pure', 'Kg', 'Kho khô', 26, 55, 600.00, 'Hoạt động', 2400.00),
('NL005', 'Sữa bột béo nguyên kem Fonterra', 'Kg', 'Kho khô', 24, 58, 150.00, 'Hoạt động', 0.00),
('NL006', 'Trứng gà tươi công nghiệp Ba Huân', 'Quả', 'Kho lạnh', 5, 60, 2000.00, 'Hoạt động', 5500.00),
('NL007', 'Socola hạt chip đen nguyên chất Hershey', 'Kg', 'Kho mát', 18, 55, 100.00, 'Hoạt động', 60.00),
('NL008', 'Bột nở làm bánh Alsa Pháp cao cấp', 'Kg', 'Kho khô', 25, 55, 50.00, 'Hoạt động', 0.00),
('NL009', 'Men khô ngọt Mauri Instant', 'Kg', 'Kho mát', 16, 55, 50.00, 'Hoạt động', 30.00),
('NL010', 'Hương vani tự nhiên dạng lỏng Rayner', 'Lít', 'Kho mát', 18, 60, 20.00, 'Hoạt động', 0.00),
('NL011', 'Bột dừa sấy khô béo Bến Tre', 'Kg', 'Kho khô', 25, 60, 100.00, 'Hoạt động', 0.00),
('NL012', 'Muối tinh sấy I-ốt Bạc Liêu', 'Kg', 'Kho khô', 26, 55, 80.00, 'Hoạt động', 0.00),
('NL013', 'Hạt mè trắng rang thơm thượng hạng', 'Kg', 'Kho khô', 24, 58, 60.00, 'Hoạt động', 0.00),
('NL014', 'Bột ca cao nguyên chất Đắk Lắk', 'Kg', 'Kho khô', 24, 58, 100.00, 'Hoạt động', 0.00),
('NL015', 'Hương bơ nhân tạo tổng hợp (Mẫu cũ)', 'Lít', 'Kho khô', 25, 60, 10.00, 'Ngừng sử dụng', 0.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nhacungcap`
--

CREATE TABLE `nhacungcap` (
  `maNCC` varchar(20) NOT NULL COMMENT 'PK: NCCxx',
  `tenNCC` varchar(150) NOT NULL,
  `soDienThoai` varchar(15) DEFAULT NULL,
  `diaChi` varchar(255) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nhacungcap`
--

INSERT INTO `nhacungcap` (`maNCC`, `tenNCC`, `soDienThoai`, `diaChi`, `email`) VALUES
('NCC01', 'Công ty CP Xay Lúa Mì Việt Nam (Flour Mill)', '02838123456', 'KCN Tân Bình, Tân Phú, TP.HCM', 'sales@luami.vn'),
('NCC02', 'Fonterra Brands Vietnam Co., Ltd', '02839998888', 'Tòa nhà Bitexco, Q.1, TP.HCM', 'orders@fonterra.com'),
('NCC03', 'Công ty CP Đường Biên Hòa (SBT)', '02513836123', 'KCN Biên Hòa 1, Đồng Nai', 'contact@ttcsugar.com.vn'),
('NCC04', 'Công ty TNHH Ba Huân (Trứng gà sạch)', '02838555666', 'Huyện Cần Giuộc, Long An', 'kinhdoanh@bahuan.vn'),
('NCC05', 'Puratos Grand-Place Vietnam (Socola & Phụ gia)', '02743782999', 'KCN VSIP 1, Thuận An, Bình Dương', 'info@puratos.vn'),
('NCC06', 'Công ty TNHH Mauri Lafrancaise', '02513891444', 'KCN Amata, Biên Hòa, Đồng Nai', 'sales@abmauri.com.vn'),
('NCC07', 'Công ty TNHH Thực Phẩm Alsa Pháp', '02837772233', 'KCN Cát Lái, TP. Thủ Đức, TP.HCM', 'support@alsa.com.vn'),
('NCC08', 'Công ty Muối Tinh Bạc Liêu (Bacosalt)', '02913822111', 'Phường 2, TP. Bạc Liêu', 'sales@bacosalt.com.vn'),
('NCC09', 'Công ty TNHH Chế Biến Dừa Bến Tre (Betrimex)', '02753822333', 'KCN Giao Long, Châu Thành, Bến Tre', 'sales@betrimex.com.vn');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nhanvien`
--

CREATE TABLE `nhanvien` (
  `maNV` varchar(20) NOT NULL COMMENT 'PK: NVxxx',
  `hoTen` varchar(100) NOT NULL,
  `vaiTro` varchar(20) NOT NULL COMMENT 'Mã chức danh tham chiếu (Phân quyền chính lấy từ taikhoan.maVaiTro)',
  `soDienThoai` varchar(15) NOT NULL,
  `email` varchar(100) NOT NULL,
  `maKho` varchar(20) DEFAULT NULL COMMENT 'FK -> kho(maKho): Kho vật lý nhân viên kho phụ trách (NULL với Admin/QLK/QC/Kiểm kê/BGD)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Hồ sơ nhân viên vận hành kho';

--
-- Đang đổ dữ liệu cho bảng `nhanvien`
--

INSERT INTO `nhanvien` (`maNV`, `hoTen`, `vaiTro`, `soDienThoai`, `email`, `maKho`) VALUES
('NV001', 'Lê Minh Thiện Phúc', 'VT05', '0901000001', 'phuc@iuh.edu.vn', NULL),
('NV002', 'Võ Thị Tuyết Ngân', 'VT04', '0901000002', 'ngan@iuh.edu.vn', NULL),
('NV003', 'Trần Bích Thuận', 'VT02', '0901000003', 'thuan@iuh.edu.vn', NULL),
('NV004', 'Trần Thanh Toàn', 'VT02', '0901000004', 'toan@iuh.edu.vn', NULL),
('NV005', 'Trần Văn Sang', 'VT03', '0901000005', 'sang@iuh.edu.vn', 'KHO_NVL_01'),
('NV006', 'Nguyễn Hữu Lộc', 'VT03', '0901000006', 'loc@iuh.edu.vn', 'KHO_TP_01'),
('NV010', 'Đỗ Thành Đạt', 'VT01', '0909999000', 'admin@kho.vn', NULL),
('NV011', 'Nguyễn Văn An', 'VT02', '0909999001', 'quanly@kho.vn', NULL),
('NV012', 'Trần Thị Bình', 'VT03', '0909999002', 'nhanvienkho@kho.vn', 'KHO_TP_02'),
('NV013', 'Lê Hoàng Cường', 'VT05', '0909999003', 'qc@kho.vn', NULL),
('NV014', 'Phạm Minh Dũng', 'VT04', '0909999004', 'kiemke@kho.vn', NULL),
('NV015', 'Hoàng Văn Giang', 'VT06', '0909999005', 'giamdoc@kho.vn', NULL),
('NV016', 'Vũ Thị Hạnh', 'VT03', '0909999006', 'hanh.kho@kho.vn', 'KHO_NVL_02'),
('NV017', 'Ngô Quốc Bảo', 'VT03', '0909999007', 'bao.kho@kho.vn', 'KHO_NVL_03'),
('NV018', 'Lý Minh Khang', 'VT03', '0908111222', 'khang.kho@kho.vn', 'KHO_TP_01'),
('NV019', 'Đặng Ngọc Mai', 'VT05', '0908333444', 'mai.qc@kho.vn', NULL),
('NV020', 'Phan Quốc Huy', 'VT03', '0908555666', 'huy.kho@kho.vn', 'KHO_NVL_01'),
('NV021', 'Bùi Thị Thu Hà', 'VT04', '0908777888', 'ha.kiemke@kho.vn', NULL),
('NV022', 'Hồ Tuấn Kiệt', 'VT03', '0908999111', 'kiet.kho@kho.vn', 'KHO_NVL_02'),
('NV023', 'Nguyễn Thị Lan', 'VT02', '0908222333', 'lan.qlk@kho.vn', NULL),
('NV024', 'Võ Hoàng Nam', 'VT03', '0908444555', 'nam.kho@kho.vn', 'KHO_LOI_01'),
('NV025', 'Trịnh Bảo Trâm', 'VT06', '0908666777', 'tram.ksnb@kho.vn', NULL),
('NV026', 'Nguyễn Hoàng Long', 'VT04', '0907000026', 'long.kiemke@kho.vn', NULL),
('NV027', 'Trần Thị Minh Châu', 'VT04', '0907000027', 'chau.kiemke@kho.vn', NULL),
('NV028', 'Lê Quốc Khánh', 'VT04', '0907000028', 'khanh.kiemke@kho.vn', NULL),
('NV029', 'Phạm Thị Thanh Thảo', 'VT04', '0907000029', 'thao.kiemke@kho.vn', NULL),
('NV030', 'Huỳnh Tấn Phát', 'VT04', '0907000030', 'phat.kiemke@kho.vn', NULL),
('NV031', 'Đỗ Thị Kim Yến', 'VT04', '0907000031', 'yen.kiemke@kho.vn', NULL),
('NV032', 'Vũ Đức Mạnh', 'VT04', '0907000032', 'manh.kiemke@kho.vn', NULL),
('NV033', 'Nguyễn Văn Tùng', 'VT03', '0907000033', 'tung.kho@kho.vn', 'KHO_NVL_02'),
('NV034', 'Trần Quốc Cường', 'VT03', '0907000034', 'cuong.kho@kho.vn', 'KHO_NVL_03'),
('NV035', 'Lê Thị Mỹ Linh', 'VT03', '0907000035', 'linh.kho@kho.vn', 'KHO_NVL_05'),
('NV036', 'Phạm Gia Bảo', 'VT03', '0907000036', 'giabao.kho@kho.vn', 'KHO_TP_04'),
('NV037', 'Hoàng Thị Ngọc Ánh', 'VT03', '0907000037', 'anh.kho@kho.vn', 'KHO_TP_05'),
('NV038', 'Đặng Văn Tài', 'VT03', '0907000038', 'tai.kho@kho.vn', 'KHO_LOI_01'),
('NV039', 'Bùi Quang Vinh', 'VT03', '0907000039', 'vinh.kho@kho.vn', 'KHO_LOI_02'),
('NV040', 'Ngô Thanh Hải', 'VT03', '0907000040', 'hai.kho@kho.vn', NULL),
('NV041', 'Dương Thị Hồng Nhung', 'VT03', '0907000041', 'nhung.kho@kho.vn', NULL),
('NV042', 'Võ Minh Triết', 'VT03', '0907000042', 'triet.kho@kho.vn', NULL),
('NV043', 'Trương Công Minh', 'VT03', '0907000043', 'minh.kho@kho.vn', NULL),
('NV044', 'Cao Thị Phương Dung', 'VT03', '0907000044', 'dung.kho@kho.vn', NULL),
('NV045', 'Tạ Hữu Nghĩa', 'VT03', '0907000045', 'nghia.kho@kho.vn', NULL),
('NV046', 'Lương Văn Khoa', 'VT03', '0907000046', 'khoa.kho@kho.vn', NULL),
('NV047', 'Châu Thị Cẩm Tú', 'VT03', '0907000047', 'tu.kho@kho.vn', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nhomthanhpham`
--

CREATE TABLE `nhomthanhpham` (
  `maNhom` varchar(20) NOT NULL COMMENT 'PK: NTPxx',
  `tenNhom` varchar(100) NOT NULL,
  `moTa` varchar(255) DEFAULT NULL,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Hoạt động'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nhomthanhpham`
--

INSERT INTO `nhomthanhpham` (`maNhom`, `tenNhom`, `moTa`, `trangThai`) VALUES
('NTP01', 'Bánh quy bơ cao cấp', 'Dòng bánh quy nướng bơ truyền thống hộp thiếc sang trọng', 'Hoạt động'),
('NTP02', 'Bánh quy giòn dinh dưỡng', 'Dòng bánh quy mè, lúa mì dinh dưỡng ít ngọt', 'Hoạt động'),
('NTP03', 'Bánh quy socola kẹp kem', 'Dòng bánh quy đen kẹp kem vani và socola', 'Hoạt động'),
('NTP04', 'Bánh quy dừa & hương vị tự nhiên', 'Dòng bánh quy nướng đặc sản dừa nướng, gừng quế', 'Hoạt động'),
('NTP05', 'Bánh quy yến mạch & hạt dinh dưỡng', 'Dòng bánh quy bổ sung yến mạch nguyên cám, hạnh nhân, hạt điều giàu chất xơ', 'Hoạt động'),
('NTP06', 'Bánh quy giòn vị mặn cao cấp', 'Dòng cracker mặn vị phô mai, hành lá và thảo mộc Địa Trung Hải', 'Hoạt động');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phancongkiemke`
--

CREATE TABLE `phancongkiemke` (
  `maDotKiemKe` varchar(30) NOT NULL COMMENT 'FK -> dotkiemke(maDotKiemKe)',
  `maNV` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) thuộc vai trò Nhóm kiểm kê (VT04)',
  `vaiTroTrongNhom` varchar(30) NOT NULL DEFAULT 'Thành viên' COMMENT 'Trưởng nhóm | Thành viên'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phancongkiemke`
--

INSERT INTO `phancongkiemke` (`maDotKiemKe`, `maNV`, `vaiTroTrongNhom`) VALUES
('KK_2026_T08_ALL', 'NV002', 'Trưởng nhóm'),
('KK_2026_T08_ALL', 'NV014', 'Thành viên'),
('KK_2026_T08_ALL', 'NV021', 'Thành viên'),
('KK_2026_T09_NVL', 'NV002', 'Trưởng nhóm'),
('KK_2026_T09_NVL', 'NV014', 'Thành viên'),
('KK_2026_T09_TP', 'NV002', 'Trưởng nhóm'),
('KK_2026_T09_TP', 'NV021', 'Thành viên'),
('KK_2026_T10_NVL', 'NV002', 'Trưởng nhóm'),
('KK_2026_T10_NVL', 'NV014', 'Thành viên'),
('KK_2026_T10_TP', 'NV002', 'Trưởng nhóm'),
('KK_2026_T10_TP', 'NV014', 'Thành viên'),
('KK_2026_T10_TP', 'NV021', 'Thành viên'),
('KK_2026_T11_ALL', 'NV002', 'Trưởng nhóm'),
('KK_2026_T11_ALL', 'NV014', 'Thành viên'),
('KK_2026_T11_ALL', 'NV021', 'Thành viên'),
('KK_2026_T11_CANCEL', 'NV002', 'Trưởng nhóm'),
('KK_2026_T11_CANCEL', 'NV021', 'Thành viên');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phanquyen`
--

CREATE TABLE `phanquyen` (
  `maVaiTro` varchar(20) NOT NULL,
  `maChucNang` varchar(20) NOT NULL,
  `xem` tinyint(1) NOT NULL DEFAULT 0,
  `them` tinyint(1) NOT NULL DEFAULT 0,
  `sua` tinyint(1) NOT NULL DEFAULT 0,
  `xoa` tinyint(1) NOT NULL DEFAULT 0,
  `duyet` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phanquyen`
--

INSERT INTO `phanquyen` (`maVaiTro`, `maChucNang`, `xem`, `them`, `sua`, `xoa`, `duyet`) VALUES
('VT01', 'CN005', 1, 1, 1, 1, 0),
('VT01', 'CN009', 1, 1, 1, 1, 1),
('VT02', 'CN001', 1, 1, 1, 1, 0),
('VT02', 'CN002', 1, 1, 1, 1, 0),
('VT02', 'CN003', 1, 1, 1, 0, 1),
('VT02', 'CN006', 1, 0, 0, 0, 0),
('VT02', 'CN008', 1, 1, 1, 0, 1),
('VT02', 'CN010', 1, 1, 1, 0, 1),
('VT02', 'CN011', 1, 1, 1, 1, 0),
('VT02', 'CN012', 1, 1, 1, 0, 1),
('VT02', 'CN013', 1, 1, 1, 0, 0),
('VT02', 'CN015', 1, 1, 1, 0, 0),
('VT02', 'CN018', 1, 1, 1, 0, 0),
('VT02', 'CN021', 1, 1, 1, 0, 0),
('VT02', 'CN026', 1, 0, 0, 0, 0),
('VT03', 'CN004', 1, 1, 0, 0, 0),
('VT03', 'CN007', 1, 1, 0, 0, 0),
('VT03', 'CN019', 1, 1, 0, 0, 0),
('VT03', 'CN020', 1, 1, 0, 0, 0),
('VT03', 'CN022', 1, 1, 0, 0, 0),
('VT04', 'CN016', 1, 1, 1, 0, 0),
('VT05', 'CN017', 1, 1, 1, 0, 1),
('VT05', 'CN023', 1, 1, 1, 0, 1),
('VT06', 'CN014', 1, 0, 0, 0, 1),
('VT06', 'CN024', 1, 0, 0, 0, 1),
('VT06', 'CN025', 1, 1, 1, 0, 1),
('VT06', 'CN027', 1, 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phieunhapkho`
--

CREATE TABLE `phieunhapkho` (
  `maPNK` varchar(30) NOT NULL COMMENT 'PK: PNK_YYYYMMDD_xxx',
  `maLenhDieuPhoi` varchar(30) NOT NULL,
  `ngayNhapThucTe` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiLap` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Nhân viên kho',
  `slThucNhap` decimal(12,2) NOT NULL,
  `soLuongChenhLech` decimal(12,2) NOT NULL DEFAULT 0.00,
  `lyDoChenhLech` varchar(255) DEFAULT NULL,
  `ghiChu` varchar(500) DEFAULT NULL,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Hoàn tất'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phieunhapkho`
--

INSERT INTO `phieunhapkho` (`maPNK`, `maLenhDieuPhoi`, `ngayNhapThucTe`, `nguoiLap`, `slThucNhap`, `soLuongChenhLech`, `lyDoChenhLech`, `ghiChu`, `trangThai`) VALUES
('PNK_20260905_001', 'LDPN_20260905_001', '2026-09-05 10:00:00', 'NV005', 1200.00, 0.00, NULL, 'Đủ 24 bao đường 50kg nguyên vẹn', 'Hoàn tất'),
('PNK_20260910_001', 'LDPN_20260910_001', '2026-09-10 11:00:00', 'NV005', 395.00, 5.00, 'Hao hụt 5kg do rách 1 túi lót trong khi dỡ pallet', 'Đã lập ghi chú đối soát NCC02', 'Hoàn tất'),
('PNK_20260912_001', 'LDPN_20260912_001', '2026-09-12 15:00:00', 'NV006', 500.00, 0.00, NULL, 'Nhập đủ 500 hộp Danisa 454g', 'Hoàn tất'),
('PNK_20260918_001', 'LDPN_20260918_001', '2026-09-18 16:00:00', 'NV012', 690.00, 10.00, 'Hao hụt 10 hộp móp góc do dây chuyền đóng thùng', 'Chuyển 10 hộp móp về xưởng đóng lại', 'Hoàn tất'),
('PNK_20260920_001', 'LDPN_20260920_001', '2026-09-20 10:15:00', 'NV005', 1500.00, 20.00, 'Rách 1 bao PP 20kg khi hạ container xuống cửa kho', 'Đã ký xác nhận hao hụt với tài xế NCC01', 'Hoàn tất'),
('PNK_20261001_001', 'LDPN_20261001_001', '2026-10-01 09:15:00', 'NV005', 1000.00, 0.00, NULL, 'Đủ 40 bao 25kg bột mì số 8', 'Hoàn tất'),
('PNK_20261002_001', 'LDPN_20261002_001', '2026-10-02 09:30:00', 'NV006', 600.00, 0.00, NULL, 'Bao bì nguyên vẹn, xếp kệ B1-K01-T01', 'Hoàn tất'),
('PNK_20261005_001', 'LDPN_20261005_001', '2026-10-05 10:30:00', 'NV005', 800.00, 0.00, NULL, 'Bơ lạt Anchor vào kho lạnh 4°C', 'Hoàn tất'),
('PNK_20261006_001', 'LDPN_20261006_001', '2026-10-06 10:45:00', 'NV006', 1980.00, 20.00, 'Hao hụt 20 thanh do móp méo va đập xe nâng', 'Đã ghi nhận hao hụt thực nhập', 'Hoàn tất'),
('PNK_20261012_001', 'LDPN_20261012_001', '2026-10-12 16:30:00', 'NV012', 450.00, 0.00, NULL, 'Nhập đủ 450 hộp AFC Tảo biển', 'Hoàn tất'),
('PNK_20261102_001', 'LDPN_20261102_001', '2026-11-02 09:30:00', 'NV016', 2970.00, 30.00, 'Vỡ 1 khay 30 quả khi vận chuyển đường dài', 'Trả lại khay vỡ cho tài xế NCC04', 'Hoàn tất'),
('PNK_20261105_001', 'LDPN_20261105_001', '2026-11-05 15:30:00', 'NV012', 120.00, 0.00, NULL, 'Nhập đủ 100%, màng co nguyên vẹn', 'Hoàn tất'),
('PNK_20261112_001', 'LDPN_20261112_001', '2026-11-12 11:30:00', 'NV005', 180.00, 0.00, NULL, 'Nhập đủ 180kg hạt mè hút chân không', 'Hoàn tất'),
('PNK_20261114_001', 'LDPN_20261114_001', '2026-11-14 17:15:00', 'NV006', 320.00, 0.00, NULL, 'Nhập đủ 320 hộp Choreo socola', 'Hoàn tất'),
('PNK_TP_20261015_001', 'LDPN_20261015_001', '2026-10-15 10:30:00', 'NV006', 2400.00, 0.00, NULL, 'Đã xếp đủ 2.400 hộp lên 3 kệ Dãy B1', 'Hoàn tất');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phieupheduyet`
--

CREATE TABLE `phieupheduyet` (
  `maPheDuyet` varchar(30) NOT NULL COMMENT 'PK: PDxxxxxx',
  `loaiPheDuyet` varchar(50) NOT NULL COMMENT 'Xử lý chênh lệch | Đề nghị tiêu hủy | Xử lý hàng hỏng | Xuất bổ sung',
  `maBienBanXuLy` varchar(30) DEFAULT NULL,
  `maDeNghi` varchar(30) DEFAULT NULL,
  `maBienBanHangHong` varchar(30) DEFAULT NULL,
  `maYeuCauBoSung` varchar(30) DEFAULT NULL,
  `lanTrinh` int(11) NOT NULL DEFAULT 1,
  `ngayPheDuyet` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiPheDuyet` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Ban giám đốc',
  `ketQua` varchar(30) NOT NULL COMMENT 'Đồng ý | Từ chối',
  `lyDoTuChoi` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phieupheduyet`
--

INSERT INTO `phieupheduyet` (`maPheDuyet`, `loaiPheDuyet`, `maBienBanXuLy`, `maDeNghi`, `maBienBanHangHong`, `maYeuCauBoSung`, `lanTrinh`, `ngayPheDuyet`, `nguoiPheDuyet`, `ketQua`, `lyDoTuChoi`) VALUES
('PD000001', 'Xử lý chênh lệch', 'XL000002', NULL, NULL, NULL, 1, '2026-10-01 09:00:00', 'NV015', 'Đồng ý', NULL),
('PD000002', 'Xử lý chênh lệch', 'XL000003', NULL, NULL, NULL, 1, '2026-09-28 14:20:00', 'NV015', 'Từ chối', 'Yêu cầu đính kèm phiếu cân điện tử và chữ ký Nhóm kiểm kê'),
('PD000003', 'Đề nghị tiêu hủy', NULL, 'TH000001', NULL, NULL, 1, '2026-10-19 08:30:00', 'NV015', 'Đồng ý', NULL),
('PD000004', 'Xử lý hàng hỏng', NULL, NULL, 'BBHH_20261018_001', NULL, 1, '2026-10-19 08:35:00', 'NV015', 'Đồng ý', NULL),
('PD000005', 'Xuất bổ sung', NULL, NULL, NULL, 'YCBS_20261112_001', 1, '2026-11-12 15:00:00', 'NV015', 'Đồng ý', NULL),
('PD000006', 'Xuất bổ sung', NULL, NULL, NULL, 'YCBS_20261115_001', 1, '2026-11-15 16:30:00', 'NV015', 'Từ chối', 'Số lượng đề nghị 100 hộp vượt xa biên bản thiếu hàng thực tế (5 hộp)'),
('PD000007', 'Đề nghị tiêu hủy', NULL, 'TH000005', NULL, NULL, 1, '2026-11-16 14:00:00', 'NV015', 'Đồng ý', NULL),
('PD000008', 'Đề nghị tiêu hủy', NULL, 'TH000006', NULL, NULL, 1, '2026-11-12 09:30:00', 'NV015', 'Đồng ý', NULL),
('PD000009', 'Xử lý hàng hỏng', NULL, NULL, 'BBHH_20261117_001', NULL, 1, '2026-11-17 15:00:00', 'NV015', 'Từ chối', 'Cần chuyển QC đánh giá lại trước khi quyết định bán thanh lý nội bộ hay tiêu hủy'),
('PD000010', 'Xử lý hàng hỏng', NULL, NULL, 'BBHH_20260925_001', NULL, 1, '2026-09-25 17:00:00', 'NV015', 'Đồng ý', NULL),
('PD000011', 'Xuất bổ sung', NULL, NULL, NULL, 'YCBS_20260926_001', 1, '2026-09-26 11:00:00', 'NV015', 'Đồng ý', NULL),
('PD000012', 'Xử lý chênh lệch', 'XL000005', NULL, NULL, NULL, 1, '2026-08-30 15:00:00', 'NV015', 'Đồng ý', NULL),
('PD000013', 'Xử lý chênh lệch', 'XL000006', NULL, NULL, NULL, 1, '2026-08-31 16:00:00', 'NV015', 'Từ chối', 'Thiếu chữ ký xác nhận lấy mẫu của Bộ phận QC'),
('PD000014', 'Đề nghị tiêu hủy', NULL, 'TH000007', NULL, NULL, 1, '2026-10-11 09:00:00', 'NV015', 'Đồng ý', NULL),
('PD000015', 'Đề nghị tiêu hủy', NULL, 'TH000008', NULL, NULL, 1, '2026-10-15 09:00:00', 'NV015', 'Đồng ý', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phieuxuatkho`
--

CREATE TABLE `phieuxuatkho` (
  `maPXK` varchar(30) NOT NULL COMMENT 'PK: PXK_YYYYMMDD_xxx',
  `maLenh` varchar(30) NOT NULL,
  `maKho` varchar(20) NOT NULL,
  `donViNhan` varchar(150) NOT NULL,
  `ngayXuat` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiLap` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Nhân viên kho',
  `tongSoLuong` decimal(12,2) NOT NULL DEFAULT 0.00,
  `lyDoChenhLech` text DEFAULT NULL,
  `trangThai` varchar(30) NOT NULL DEFAULT 'Hoàn tất'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phieuxuatkho`
--

INSERT INTO `phieuxuatkho` (`maPXK`, `maLenh`, `maKho`, `donViNhan`, `ngayXuat`, `nguoiLap`, `tongSoLuong`, `lyDoChenhLech`, `trangThai`) VALUES
('PXK_20260915_001', 'LDPX_20260915_001', 'KHO_NVL_02', 'Phân xưởng nướng bánh số 1', '2026-09-15 10:00:00', 'NV016', 970.00, 'Thiếu 1 khay 30 quả trứng do nứt vỏ tại cửa kho lạnh', 'Hoàn tất'),
('PXK_20260922_001', 'LDPX_20260922_001', 'KHO_NVL_01', 'Phân xưởng nướng bánh số 1', '2026-09-22 10:00:00', 'NV005', 600.00, NULL, 'Hoàn tất'),
('PXK_20260925_001', 'LDPX_20260925_001', 'KHO_TP_01', 'Hệ thống Siêu thị Go! Miền Nam', '2026-09-25 14:00:00', 'NV006', 192.00, 'Thiếu 8 hộp Danisa 454g do móp nắp thiếc', 'Hoàn tất'),
('PXK_20261015_001', 'LDPX_20261015_001', 'KHO_NVL_01', 'Phân xưởng đóng gói số 2', '2026-10-15 11:00:00', 'NV005', 400.00, NULL, 'Hoàn tất'),
('PXK_20261018_001', 'LDPX_20261018_001', 'KHO_TP_02', 'Hệ thống Bách Hóa Xanh Bình Dương', '2026-10-18 15:00:00', 'NV012', 350.00, NULL, 'Hoàn tất'),
('PXK_20261026_001', 'LDPX_20261026_001', 'KHO_NVL_01', 'Phân xưởng nướng bánh số 1', '2026-10-26 11:00:00', 'NV005', 1000.00, NULL, 'Hoàn tất'),
('PXK_20261026_002', 'LDPX_20261026_002', 'KHO_TP_01', 'Hệ thống Siêu thị Co.opmart TP.HCM', '2026-10-26 16:00:00', 'NV006', 595.00, 'Thiếu 5 hộp do móp méo khi bốc xếp lên xe tải', 'Hoàn tất'),
('PXK_20261108_001', 'LDPX_20261027_002', 'KHO_TP_01', 'Hệ thống Siêu thị WinMart Toàn Quốc', '2026-11-08 15:00:00', 'NV006', 0.00, 'Khách hàng hoãn lịch nhận hàng sang đầu tháng 12', 'Đã hủy'),
('PXK_20261110_001', 'LDPX_20261110_001', 'KHO_TP_01', 'Siêu thị Lotte Mart Quận 7', '2026-11-10 10:00:00', 'NV006', 300.00, NULL, 'Hoàn tất'),
('PXK_20261116_001', 'LDPX_20261116_001', 'KHO_NVL_01', 'Phân xưởng nướng đặc sản 4', '2026-11-16 11:30:00', 'NV005', 290.00, 'Thiếu 10kg đường do vón ẩm góc bao', 'Hoàn tất'),
('PXK_20261118_001', 'LDPX_20261118_001', 'KHO_NVL_01', 'Phân xưởng trộn kem số 3', '2026-11-18 11:00:00', 'NV005', 475.00, 'Thiếu 1 bao bột mì 25kg bị rách khi bốc dỡ tại cửa kho', 'Hoàn tất'),
('PXK_20261120_001', 'LDPX_20261120_001', 'KHO_TP_01', 'Hệ thống Siêu thị Emart Gò Vấp', '2026-11-20 16:00:00', 'NV006', 385.00, 'Thiếu 15 thanh Oreo Vani do rách màng gói', 'Hoàn tất'),
('PXK_20261129_001', 'LDPX_20261129_001', 'KHO_TP_01', 'Siêu thị Lotte Mart Nam Sài Gòn', '2026-11-29 15:00:00', 'NV006', 350.00, NULL, 'Hoàn tất'),
('PXK_20261129_002', 'LDPX_20261129_002', 'KHO_TP_02', 'Hệ thống Mega Market An Phú', '2026-11-29 16:00:00', 'NV012', 400.00, NULL, 'Hoàn tất');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phieuxuattieuhuy`
--

CREATE TABLE `phieuxuattieuhuy` (
  `maPhieuXuatTH` varchar(30) NOT NULL COMMENT 'PK: PXTHxxxxxx',
  `maDeNghi` varchar(30) NOT NULL COMMENT 'FK -> denghitieuhuy(maDeNghi) UNIQUE (đề nghị ở trạng thái Đã duyệt)',
  `ngayXuat` datetime NOT NULL DEFAULT current_timestamp(),
  `nguoiLap` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Nhân viên kho',
  `tongSoLuong` decimal(12,2) NOT NULL,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Mới tạo' COMMENT 'Mới tạo | Hoàn tất | Đã hủy'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phieuxuattieuhuy`
--

INSERT INTO `phieuxuattieuhuy` (`maPhieuXuatTH`, `maDeNghi`, `ngayXuat`, `nguoiLap`, `tongSoLuong`, `trangThai`) VALUES
('PXTH000001', 'TH000001', '2026-10-20 14:00:00', 'NV005', 20.00, 'Mới tạo'),
('PXTH000002', 'TH000006', '2026-11-15 16:00:00', 'NV006', 25.00, 'Hoàn tất'),
('PXTH000003', 'TH000007', '2026-10-12 15:00:00', 'NV005', 15.00, 'Hoàn tất'),
('PXTH000004', 'TH000005', '2026-11-18 09:00:00', 'NV005', 30.00, 'Mới tạo'),
('PXTH000005', 'TH000008', '2026-10-16 14:00:00', 'NV005', 12.00, 'Đã hủy'),
('PXTH000006', 'TH000002', '2026-10-28 10:00:00', 'NV006', 15.00, 'Hoàn tất');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phieuyeucaunhap`
--

CREATE TABLE `phieuyeucaunhap` (
  `maPhieuYeuCau` varchar(30) NOT NULL COMMENT 'PK: PYCN_YYYYMMDD_xxx (Nguồn tạo từ Import Excel UC 1.1)',
  `ngayYeuCau` date NOT NULL,
  `ngayGiaoDuKien` date DEFAULT NULL,
  `nguoiYeuCau` varchar(100) NOT NULL,
  `loaiYeuCau` varchar(50) NOT NULL DEFAULT 'Nhập mới từ NCC',
  `maNCC` varchar(20) DEFAULT NULL,
  `maKeHoach` varchar(20) DEFAULT NULL,
  `maChungTuGoc` varchar(50) DEFAULT NULL COMMENT 'Số PO, mã xưởng hoặc mã file Excel Import (UC 1.1)',
  `trangThai` varchar(50) NOT NULL DEFAULT 'Chờ xác nhận'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phieuyeucaunhap`
--

INSERT INTO `phieuyeucaunhap` (`maPhieuYeuCau`, `ngayYeuCau`, `ngayGiaoDuKien`, `nguoiYeuCau`, `loaiYeuCau`, `maNCC`, `maKeHoach`, `maChungTuGoc`, `trangThai`) VALUES
('PYCN_20261021_001', '2026-10-21', '2026-10-23', 'Trần Thanh Toàn', 'Nhập mới từ NCC', 'NCC01', NULL, 'EXCEL-NCC-20261021-01', 'Đã điều phối'),
('PYCN_20261022_001', '2026-10-22', '2026-10-25', 'Trần Bích Thuận', 'Nhập mới từ NCC', 'NCC02', NULL, 'EXCEL-NCC-20261022-01', 'Đã điều phối'),
('PYCN_20261025_001', '2026-10-25', '2026-10-26', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026100101', 'EXCEL-PX1-20261025', 'Đã kiểm định - Đạt'),
('PYCN_20261026_001', '2026-10-26', '2026-10-27', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101002', 'EXCEL-PX2-20261026', 'Đã điều phối'),
('PYCN_20261027_001', '2026-10-27', '2026-10-28', 'Trần Thanh Toàn', 'Nhập bổ sung', 'NCC01', NULL, 'PO-NCC01-20261027-01', 'Chờ xác nhận'),
('PYCN_20261027_002', '2026-10-27', '2026-10-29', 'Trần Thanh Toàn', 'Nhập bổ sung', 'NCC04', NULL, 'PO-NCC04-20261027-02', 'Chờ xác nhận'),
('PYCN_20261118_001', '2026-11-18', '2026-11-20', 'Trần Thanh Toàn', 'Nhập bổ sung', 'NCC09', NULL, 'EXCEL-NCC-20261118-HUY', 'Đã hủy'),
('PYCN_20261122_001', '2026-11-22', '2026-11-24', 'Nguyễn Hữu Lộc', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026110105', 'EXCEL-PX4-20261122', 'Đang điều phối'),
('PYCN_20261122_002', '2026-11-22', '2026-11-23', 'Trần Thanh Toàn', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026110105', 'SX-PX1-20261122', 'Đã điều phối'),
('PYCN_20261123_001', '2026-11-23', '2026-11-25', 'Nguyễn Hữu Lộc', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101503', 'EXCEL-PX3-20261123', 'Đã kiểm định - Đạt'),
('PYCN_20261123_002', '2026-11-23', '2026-11-24', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026102004', 'SX-PX4-20261123', 'Đã kiểm định - Không đạt'),
('PYCN_20261124_001', '2026-11-24', '2026-11-26', 'Trần Thanh Toàn', 'Nhập mới từ NCC', 'NCC03', NULL, 'EXCEL-NCC-20261124-01', 'Đang điều phối'),
('PYCN_20261124_002', '2026-11-24', '2026-11-25', 'Trần Thanh Toàn', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101503', 'SX-PX3-20261124', 'Đã kiểm định - Đạt'),
('PYCN_20261125_001', '2026-11-25', '2026-11-26', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026102004', 'SX-PX4-20261125', 'Đang điều phối'),
('PYCN_20261126_001', '2026-11-26', '2026-11-27', 'Trần Thanh Toàn', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101503', 'SX-PX3-20261126', 'Đang điều phối'),
('PYCN_20261127_001', '2026-11-27', '2026-11-28', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101002', 'SX-PX2-20261127', 'Đã kiểm định - Đạt'),
('PYCN_20261128_001', '2026-11-28', '2026-11-29', 'Trần Thanh Toàn', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026100101', 'SX-PX1-20261128', 'Đã kiểm định - Không đạt'),
('PYCN_20261129_001', '2026-11-29', '2026-11-30', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026110105', 'SX-PX1-20261129', 'Đã kiểm định - Đạt'),
('PYCN_20261203_001', '2026-12-03', '2026-12-04', 'Trần Bích Thuận', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026100101', 'EXCEL-PX1-20261203', 'Chờ xác nhận'),
('PYCN_20261203_002', '2026-12-03', '2026-12-04', 'Trần Thanh Toàn', 'Nhập thành phẩm từ sản xuất', NULL, 'KHSX2026101002', 'EXCEL-PX2-20261203', 'Chờ xác nhận');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phieuyeucauxuat`
--

CREATE TABLE `phieuyeucauxuat` (
  `maPhieuYeuCau` varchar(30) NOT NULL COMMENT 'PK: PYCX_YYYYMMDD_xxx (Nguồn Import Excel từ Xưởng/Phòng KD qua UC 1.1)',
  `loaiYeuCau` varchar(50) NOT NULL DEFAULT 'Xuất nguyên liệu',
  `maKeHoach` varchar(20) DEFAULT NULL,
  `xuongYeuCau` varchar(100) NOT NULL,
  `ngayYeuCau` date NOT NULL,
  `nguoiYeuCau` varchar(100) NOT NULL,
  `lyDoXuat` varchar(255) DEFAULT NULL,
  `tongSoLuong` decimal(12,2) NOT NULL DEFAULT 0.00,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Chờ xác nhận'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `phieuyeucauxuat`
--

INSERT INTO `phieuyeucauxuat` (`maPhieuYeuCau`, `loaiYeuCau`, `maKeHoach`, `xuongYeuCau`, `ngayYeuCau`, `nguoiYeuCau`, `lyDoXuat`, `tongSoLuong`, `trangThai`) VALUES
('PYCX_20260915_001', 'Xuất nguyên liệu', 'KHSX2026100101', 'Phân xưởng nướng bánh số 1', '2026-09-15', 'Quản đốc Nguyễn Văn Hùng', 'Xuất trứng gà tươi cho ca nướng tháng 09', 1000.00, 'Hoàn tất'),
('PYCX_20260922_001', 'Xuất nguyên liệu', 'KHSX2026100101', 'Phân xưởng nướng bánh số 1', '2026-09-22', 'Quản đốc Nguyễn Văn Hùng', 'Cấp bơ lạt và đường tinh luyện kỳ tháng 09', 600.00, 'Hoàn tất'),
('PYCX_20260925_001', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Go! Miền Nam', '2026-09-25', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn hàng bánh quy bơ tháng 09', 200.00, 'Hoàn tất'),
('PYCX_20261015_001', 'Xuất nguyên liệu', 'KHSX2026101002', 'Phân xưởng đóng gói số 2', '2026-10-15', 'Tổ trưởng Trần Thị Mai', 'Xuất bột mì số 8 bổ sung ca đêm', 400.00, 'Hoàn tất'),
('PYCX_20261018_001', 'Xuất thành phẩm', NULL, 'Hệ thống Bách Hóa Xanh Bình Dương', '2026-10-18', 'Chuyên viên Đỗ Quốc Nam', 'Giao đơn hàng AFC Lúa mì tháng 10', 350.00, 'Hoàn tất'),
('PYCX_20261026_001', 'Xuất nguyên liệu', 'KHSX2026100101', 'Phân xưởng nướng bánh số 1', '2026-10-26', 'Quản đốc Nguyễn Văn Hùng', 'Cấp nguyên liệu định kỳ mẻ nướng đầu tuần', 1000.00, 'Hoàn tất'),
('PYCX_20261026_002', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Co.opmart TP.HCM', '2026-10-26', 'Trưởng phòng KD Phạm Thu Hà', 'Đơn giao gấp tuần 43', 600.00, 'Hoàn tất'),
('PYCX_20261027_001', 'Xuất nguyên liệu', 'KHSX2026100101', 'Phân xưởng nướng bánh số 1', '2026-10-27', 'Quản đốc Nguyễn Văn Hùng', 'Cấp bột mì số 8 và bơ lạt cho mẻ nướng Danisa ca sáng', 1500.00, 'Chờ xác nhận'),
('PYCX_20261027_002', 'Xuất nguyên liệu', 'KHSX2026101002', 'Phân xưởng đóng gói số 2', '2026-10-27', 'Tổ trưởng Trần Thị Mai', 'Xuất bột mì số 8 và đường tinh luyện cho bánh Cosy Marie', 2000.00, 'Chờ xác nhận'),
('PYCX_20261027_003', 'Xuất nguyên liệu', 'KHSX2026102004', 'Phân xưởng nướng đặc sản 4', '2026-10-27', 'Trưởng ca Đặng Thanh Tâm', 'Cấp đường tinh luyện làm bánh quy dừa Bến Tre', 300.00, 'Đã điều phối'),
('PYCX_20261027_004', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Co.opmart Miền Nam', '2026-10-27', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn hàng hợp đồng tuần 44 - Danisa & Cosy', 1300.00, 'Chờ xác nhận'),
('PYCX_20261027_005', 'Xuất thành phẩm', NULL, 'Chuỗi Cửa hàng Bách Hóa Xanh TP.HCM', '2026-10-27', 'Chuyên viên Đỗ Quốc Nam', 'Xuất bánh quy Oreo kem vani và cracker AFC', 1800.00, 'Chờ xác nhận'),
('PYCX_20261027_006', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị WinMart Toàn Quốc', '2026-10-27', 'Giám đốc thu mua Vũ Hồng Quân', 'Xuất đơn Danisa hộp thiếc 454g', 700.00, 'Đã điều phối'),
('PYCX_20261110_001', 'Xuất thành phẩm', NULL, 'Siêu thị Lotte Mart Quận 7', '2026-11-10', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn định kỳ tuần 46 - Cosy Marie 300g', 300.00, 'Hoàn tất'),
('PYCX_20261116_001', 'Xuất nguyên liệu', 'KHSX2026110105', 'Phân xưởng nướng đặc sản 4', '2026-11-16', 'Trưởng ca Đặng Thanh Tâm', 'Xuất đường tinh luyện làm mẻ Noel', 300.00, 'Hoàn tất'),
('PYCX_20261118_001', 'Xuất nguyên liệu', 'KHSX2026110105', 'Phân xưởng trộn kem số 3', '2026-11-18', 'Tổ trưởng Lê Thị Lan', 'Cấp bột mì số 8 làm bánh quy bơ tháng 11', 500.00, 'Hoàn tất'),
('PYCX_20261120_001', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Emart Gò Vấp', '2026-11-20', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn hàng Oreo Vani tháng 11', 400.00, 'Hoàn tất'),
('PYCX_20261124_001', 'Xuất nguyên liệu', 'KHSX2026110105', 'Phân xưởng nướng bánh số 1', '2026-11-24', 'Quản đốc Nguyễn Văn Hùng', 'Yêu cầu xuất 600kg Bơ lạt Anchor cho phân xưởng nướng', 600.00, 'Đã điều phối'),
('PYCX_20261124_002', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Mega Market', '2026-11-24', 'Trưởng phòng KD Phạm Thu Hà', 'Đơn giao 700 hộp Danisa 200g cho hệ thống Siêu thị Mega Market', 700.00, 'Đã điều phối'),
('PYCX_20261125_001', 'Xuất nguyên liệu', 'KHSX2026100101', 'Phân xưởng nướng bánh số 1', '2026-11-25', 'Quản đốc Nguyễn Văn Hùng', 'Yêu cầu 9.000kg bột mì số 8 cho dây chuyền nướng tăng ca', 9000.00, 'Chờ điều phối'),
('PYCX_20261125_002', 'Xuất thành phẩm', NULL, 'Hệ thống AEON Mall Bình Tân', '2026-11-25', 'Phòng Kinh Doanh', 'Đơn hàng 5.000 hộp Danisa 454g cho hệ thống AEON Mall Bình Tân', 5000.00, 'Chờ điều phối'),
('PYCX_20261129_001', 'Xuất thành phẩm', NULL, 'Siêu thị Lotte Mart Nam Sài Gòn', '2026-11-29', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn Danisa 200g đợt cuối tháng 11', 350.00, 'Hoàn tất'),
('PYCX_20261129_002', 'Xuất thành phẩm', NULL, 'Hệ thống Mega Market An Phú', '2026-11-29', 'Chuyên viên Đỗ Quốc Nam', 'Giao đơn Oreo Vani 133g đợt cuối tháng 11', 400.00, 'Hoàn tất'),
('PYCX_20261201_001', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Co.opmart Quận 1', '2026-12-01', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn hàng 300 hộp Danisa 200g đầu tháng 12', 300.00, 'Đã điều phối'),
('PYCX_20261201_002', 'Xuất thành phẩm', NULL, 'Chuỗi Cửa hàng WinMart+ TP.HCM', '2026-12-01', 'Chuyên viên Đỗ Quốc Nam', 'Giao đơn combo Danisa 454g và Cracker AFC Lúa mì', 450.00, 'Đã điều phối'),
('PYCX_20261201_003', 'Xuất thành phẩm', NULL, 'Tổng kho Phân phối Miền Đông', '2026-12-01', 'Giám đốc thu mua Vũ Hồng Quân', 'Xuất số lượng lớn 900 gói Cosy Marie theo FEFO đa lô', 900.00, 'Đã điều phối'),
('PYCX_20261201_004', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Emart Phan Văn Trị', '2026-12-01', 'Trưởng phòng KD Phạm Thu Hà', 'Đơn hàng combo 3 dòng bánh Oreo, AFC và Bánh quy dừa', 650.00, 'Đã điều phối'),
('PYCX_20261201_005', 'Xuất thành phẩm', NULL, 'Nhà phân phối Đặc sản Bến Tre', '2026-12-01', 'Chuyên viên Đỗ Quốc Nam', 'Giao 250 gói Bánh quy dừa nướng giòn Bến Tre 180g', 250.00, 'Đã điều phối'),
('PYCX_20261201_006', 'Xuất thành phẩm', NULL, 'Chuỗi Bách Hóa Xanh Thủ Đức', '2026-12-01', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn combo Danisa 200g và Oreo Vani 133g', 550.00, 'Đã điều phối'),
('PYCX_20261201_007', 'Xuất thành phẩm', NULL, 'Hệ thống Siêu thị Go! Bình Dương', '2026-12-01', 'Giám đốc thu mua Vũ Hồng Quân', 'Xuất 850 gói Cosy Marie 300g từ 2 lô theo thứ tự FEFO', 850.00, 'Đã điều phối'),
('PYCX_20261201_008', 'Xuất thành phẩm', NULL, 'Hệ thống AEON Mall Tân Phú', '2026-12-01', 'Trưởng phòng KD Phạm Thu Hà', 'Đơn hàng combo 3 mặt hàng Danisa 454g, AFC và Bánh quy dừa', 600.00, 'Đã điều phối');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `taikhoan`
--

CREATE TABLE `taikhoan` (
  `maTaiKhoan` varchar(20) NOT NULL COMMENT 'PK: TKxxx',
  `maNV` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) 1-1',
  `maVaiTro` varchar(20) NOT NULL COMMENT 'FK -> vaitro(maVaiTro) nguồn phân quyền chính',
  `tenDangNhap` varchar(50) NOT NULL,
  `matKhau` varchar(255) NOT NULL COMMENT 'Mật khẩu (demo 123456; app hỗ trợ password_hash/verify)',
  `ngayTao` datetime NOT NULL DEFAULT current_timestamp(),
  `trangThai` varchar(50) NOT NULL DEFAULT 'Hoạt động' COMMENT 'Hoạt động | Khóa | Chờ kích hoạt'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `taikhoan`
--

INSERT INTO `taikhoan` (`maTaiKhoan`, `maNV`, `maVaiTro`, `tenDangNhap`, `matKhau`, `ngayTao`, `trangThai`) VALUES
('TK001', 'NV001', 'VT05', 'phuc_qc', '123456', '2026-10-01 08:00:00', 'Hoạt động'),
('TK002', 'NV002', 'VT04', 'ngan_kiemke', '123456', '2026-10-01 08:05:00', 'Hoạt động'),
('TK003', 'NV003', 'VT02', 'thuan_qlk', '123456', '2026-10-01 08:10:00', 'Hoạt động'),
('TK004', 'NV004', 'VT02', 'toan_qlk', '123456', '2026-10-01 08:15:00', 'Hoạt động'),
('TK005', 'NV005', 'VT03', 'sang_kho', '123456', '2026-10-01 08:20:00', 'Hoạt động'),
('TK006', 'NV006', 'VT03', 'loc_kho', '123456', '2026-10-01 08:25:00', 'Hoạt động'),
('TK010', 'NV010', 'VT01', 'admin', '123456', '2026-10-01 07:30:00', 'Hoạt động'),
('TK011', 'NV011', 'VT02', 'quanly', '123456', '2026-10-01 07:35:00', 'Hoạt động'),
('TK012', 'NV012', 'VT03', 'nhanvienkho', '123456', '2026-10-01 07:40:00', 'Hoạt động'),
('TK013', 'NV013', 'VT05', 'qc', '123456', '2026-10-01 07:45:00', 'Hoạt động'),
('TK014', 'NV014', 'VT04', 'kiemke', '123456', '2026-10-01 07:50:00', 'Hoạt động'),
('TK015', 'NV015', 'VT06', 'giamdoc', '123456', '2026-10-01 07:55:00', 'Hoạt động'),
('TK016', 'NV016', 'VT03', 'hanh_kho', '123456', '2026-10-05 10:00:00', 'Khóa'),
('TK017', 'NV017', 'VT03', 'bao_kho', '123456', '2026-11-25 08:00:00', 'Chờ kích hoạt'),
('TK026', 'NV026', 'VT04', 'long_kiemke', '123456', '2026-11-28 08:00:00', 'Hoạt động'),
('TK027', 'NV027', 'VT04', 'chau_kiemke', '123456', '2026-11-28 08:05:00', 'Hoạt động'),
('TK028', 'NV028', 'VT04', 'khanh_kiemke', '123456', '2026-11-28 08:10:00', 'Hoạt động'),
('TK029', 'NV029', 'VT04', 'thao_kiemke', '123456', '2026-11-28 08:15:00', 'Hoạt động'),
('TK030', 'NV030', 'VT04', 'phat_kiemke', '123456', '2026-11-28 08:20:00', 'Hoạt động'),
('TK031', 'NV031', 'VT04', 'yen_kiemke', '123456', '2026-11-28 08:25:00', 'Hoạt động'),
('TK032', 'NV032', 'VT04', 'manh_kiemke', '123456', '2026-11-28 08:30:00', 'Hoạt động'),
('TK033', 'NV033', 'VT03', 'tung_kho', '123456', '2026-11-28 08:35:00', 'Hoạt động'),
('TK034', 'NV034', 'VT03', 'cuong_kho', '123456', '2026-11-28 08:40:00', 'Hoạt động'),
('TK035', 'NV035', 'VT03', 'linh_kho', '123456', '2026-11-28 08:45:00', 'Hoạt động'),
('TK036', 'NV036', 'VT03', 'giabao_kho', '123456', '2026-11-28 08:50:00', 'Hoạt động'),
('TK037', 'NV037', 'VT03', 'anh_kho', '123456', '2026-11-28 08:55:00', 'Hoạt động'),
('TK038', 'NV038', 'VT03', 'tai_kho', '123456', '2026-11-28 09:00:00', 'Hoạt động'),
('TK039', 'NV039', 'VT03', 'vinh_kho', '123456', '2026-11-28 09:05:00', 'Hoạt động'),
('TK040', 'NV040', 'VT03', 'hai_kho', '123456', '2026-11-28 09:10:00', 'Hoạt động'),
('TK041', 'NV041', 'VT03', 'nhung_kho', '123456', '2026-11-28 09:15:00', 'Hoạt động'),
('TK042', 'NV042', 'VT03', 'triet_kho', '123456', '2026-11-28 09:20:00', 'Hoạt động'),
('TK043', 'NV043', 'VT03', 'minh_kho', '123456', '2026-11-28 09:25:00', 'Hoạt động'),
('TK044', 'NV044', 'VT03', 'dung_kho', '123456', '2026-11-28 09:30:00', 'Hoạt động'),
('TK045', 'NV045', 'VT03', 'nghia_kho', '123456', '2026-11-28 09:35:00', 'Hoạt động');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `thanhpham`
--

CREATE TABLE `thanhpham` (
  `maTP` varchar(20) NOT NULL COMMENT 'PK: TPxxx',
  `tenTP` varchar(150) NOT NULL,
  `maNhom` varchar(20) NOT NULL,
  `donViTinh` varchar(20) NOT NULL,
  `quyCachDongGoi` varchar(100) DEFAULT NULL,
  `moTa` varchar(500) DEFAULT NULL,
  `soLuongToiThieu` int(11) NOT NULL DEFAULT 0,
  `soLuongToiDa` int(11) NOT NULL DEFAULT 10000,
  `trangThai` varchar(50) NOT NULL DEFAULT 'Hoạt động',
  `soLuongTon` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Tổng tồn dẫn xuất đồng bộ từ tonkho'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `thanhpham`
--

INSERT INTO `thanhpham` (`maTP`, `tenTP`, `maNhom`, `donViTinh`, `quyCachDongGoi`, `moTa`, `soLuongToiThieu`, `soLuongToiDa`, `trangThai`, `soLuongTon`) VALUES
('TP001', 'Bánh quy bơ Danisa Hoàng Gia 200g', 'NTP01', 'Hộp', '24 hộp/thùng', 'Bảo quản nơi khô ráo thoáng mát (< 25°C), tránh móp hộp thiếc.', 200, 5000, 'Hoạt động', 2465.00),
('TP002', 'Bánh quy bơ Danisa Hộp thiếc 454g', 'NTP01', 'Hộp', '12 hộp/thùng', 'Hộp thiếc cao cấp quà biếu, xếp tối đa 5 thùng/pallet.', 150, 4000, 'Hoạt động', 1300.00),
('TP003', 'Bánh quy bơ Danisa Đại Hộp thiếc 681g', 'NTP01', 'Hộp', '6 hộp/thùng', 'Hộp thiếc cỡ đại 681g, lưu trữ kệ tầng thấp Dãy B1.', 100, 2500, 'Hoạt động', 0.00),
('TP004', 'Bánh quy Cosy Marie Kinh Đô 300g', 'NTP02', 'Gói', '20 gói/thùng', 'Tránh đè nén vật nặng lên thùng carton làm vỡ bánh.', 300, 6000, 'Hoạt động', 1200.00),
('TP005', 'Bánh quy Cosy Mè dinh dưỡng 250g', 'NTP02', 'Gói', '24 gói/thùng', 'Dòng bánh quy mè dinh dưỡng ít ngọt, độ ẩm kho < 65%.', 250, 5000, 'Hoạt động', 120.00),
('TP006', 'Bánh quy Socola Oreo Vani 133g', 'NTP03', 'Thanh', '24 thanh/thùng', 'Nhiệt độ kho bảo quản 18°C – 24°C tránh chảy kem vani.', 400, 8000, 'Hoạt động', 2000.00),
('TP007', 'Bánh quy kem Socola Oreo 256.5g', 'NTP03', 'Hộp', '12 hộp/thùng', 'Tránh ánh nắng trực tiếp và nguồn nhiệt cao.', 200, 4000, 'Hoạt động', 0.00),
('TP008', 'Bánh cracker AFC Lúa mì dinh dưỡng 200g', 'NTP02', 'Hộp', '16 hộp/thùng', 'Bảo quản khô thoáng, cách tường tối thiểu 20cm.', 250, 5000, 'Hoạt động', 1100.00),
('TP009', 'Bánh cracker AFC Tảo biển xanh 200g', 'NTP02', 'Hộp', '16 hộp/thùng', 'Kiểm tra độ kín màng co trước khi xếp lên kệ.', 200, 4500, 'Hoạt động', 0.00),
('TP010', 'Bánh quy dừa nướng giòn Bến Tre 180g', 'NTP04', 'Gói', '24 gói/thùng', 'Đặc sản dừa nướng giòn, ưu tiên xuất kho theo FEFO.', 150, 3500, 'Hoạt động', 700.00),
('TP011', 'Bánh quy gừng quế Noel ấm cúng 220g', 'NTP04', 'Hộp', '12 hộp/thùng', 'Sản phẩm mùa vụ Giáng Sinh.', 100, 2000, 'Hoạt động', 30.00),
('TP012', 'Bánh quy Choreo chip socola giòn 150g', 'NTP03', 'Hộp', '20 hộp/thùng', 'Bảo quản mát dưới 28°C tránh mềm hạt chip.', 200, 4000, 'Hoạt động', 0.00),
('TP013', 'Bánh quy bơ Hạt Điều Bình Phước 250g', 'NTP01', 'Hộp', '12 hộp/thùng', 'Sản phẩm mới chuẩn bị đưa vào sản xuất, hiện chưa có tồn kho.', 50, 1000, 'Hoạt động', 0.00),
('TP014', 'Bánh quy bơ Trà Xanh Uji Matcha 180g', 'NTP04', 'Hộp', '24 hộp/thùng', 'Sản phẩm tạm ngừng sản xuất theo kế hoạch điều chỉnh danh mục.', 50, 800, 'Ngừng hoạt động', 0.00),
('TP015', 'Bánh quy yến mạch hạnh nhân Goody 240g', 'NTP05', 'Hộp', '12 hộp/thùng', 'Bánh yến mạch nướng giòn kết hợp hạnh nhân lát', 100, 2000, 'Hoạt động', 0.00),
('TP016', 'Bánh cracker AFC Phô mai thơm béo 200g', 'NTP06', 'Hộp', '24 hộp/thùng', 'Cracker vị phô mai Cheddar đậm đà, đóng 8 gói nhỏ/hộp', 150, 3000, 'Hoạt động', 0.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tieuchikiemdinh`
--

CREATE TABLE `tieuchikiemdinh` (
  `maTieuChi` varchar(20) NOT NULL COMMENT 'PK: TCxxxxxx',
  `tenTieuChi` varchar(100) NOT NULL,
  `quyChuan` varchar(500) NOT NULL,
  `maNL` varchar(20) DEFAULT NULL,
  `maTP` varchar(20) DEFAULT NULL,
  `batBuoc` tinyint(1) NOT NULL DEFAULT 1,
  `trangThai` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `tieuchikiemdinh`
--

INSERT INTO `tieuchikiemdinh` (`maTieuChi`, `tenTieuChi`, `quyChuan`, `maNL`, `maTP`, `batBuoc`, `trangThai`) VALUES
('TC000001', 'Độ ẩm bột mì tiêu chuẩn', 'Độ ẩm <= 14.0%, bột tơi mịn không vón cục', 'NL001', NULL, 1, 1),
('TC000002', 'Chỉ số Gluten ướt', 'Hàm lượng Gluten ướt từ 9.5% đến 11.5%', 'NL001', NULL, 1, 1),
('TC000003', 'Cảm quan màu sắc & tạp chất bột mì', 'Trắng ngà tự nhiên, không sâu mọt, không mùi lạ', 'NL001', NULL, 1, 1),
('TC000004', 'Hàm lượng chất béo bơ lạt', 'Chất béo sữa >= 82.0%, cấu trúc đồng nhất', 'NL003', NULL, 1, 1),
('TC000005', 'Nhiệt độ giao nhận xe lạnh', 'Nhiệt độ tâm sản phẩm từ 2°C đến 6°C', 'NL003', NULL, 1, 1),
('TC000006', 'Độ tinh khiết đường Saccharose', 'Độ Pol >= 99.7%, tinh thể trắng sáng khô ráo', 'NL004', NULL, 1, 1),
('TC000007', 'Độ tươi trứng gà (chỉ số Haugh)', 'Haugh unit >= 72 (Hạng AA), vỏ sạch không nứt vỡ', 'NL006', NULL, 1, 1),
('TC000008', 'Cảm quan độ giòn và mùi vị bánh', 'Bánh nướng vàng đều, giòn xốp, thơm bơ tự nhiên', NULL, 'TP001', 1, 1),
('TC000009', 'Độ ẩm bánh quy thành phẩm', 'Độ ẩm bánh <= 3.5% sau khi làm nguội', NULL, 'TP001', 1, 1),
('TC000010', 'Quy cách đóng gói & độ kín hộp thiếc', 'Hộp thiếc không móp méo, màng co niêm phong kín khí', NULL, 'TP001', 1, 1),
('TC000011', 'Cảm quan vỏ bánh socola & nhân kem', 'Vỏ socola giòn đắng đặc trưng, nhân kem vani mịn', NULL, 'TP006', 1, 1),
('TC000012', 'Ngoại quan thùng carton vận chuyển', 'Thùng carton nguyên vẹn, in rõ NSX/HSD', NULL, 'TP001', 0, 1),
('TC000013', 'Độ mịn bột mì số 8', 'Bột có độ mịn đồng đều, không lẫn hạt cứng hoặc tạp chất', 'NL001', NULL, 1, 1),
('TC000014', 'Mùi đặc trưng bột mì số 8', 'Mùi bột mì tự nhiên, không có mùi chua, mốc hoặc mùi lạ', 'NL001', NULL, 1, 1),
('TC000015', 'Tình trạng bao bì bột mì số 8', 'Bao bì nguyên vẹn, không rách, không ẩm ướt, thông tin lô rõ ràng', 'NL001', NULL, 1, 1),
('TC000016', 'Độ ẩm bột mì số 11', 'Theo tiêu chuẩn công bố của nhà cung cấp; bột khô, tơi, không vón cục bất thường', 'NL002', NULL, 1, 1),
('TC000017', 'Chỉ số Gluten ướt bột mì số 11', 'Đối chiếu chỉ tiêu Gluten với tài liệu kỹ thuật của nhà cung cấp', 'NL002', NULL, 1, 1),
('TC000018', 'Cảm quan bột mì số 11', 'Màu sắc đặc trưng, không sâu mọt, không tạp chất và không có mùi lạ', 'NL002', NULL, 1, 1),
('TC000019', 'Màu sắc bơ lạt', 'Màu vàng nhạt đồng đều, không có đốm màu hoặc dấu hiệu biến chất', 'NL003', NULL, 1, 1),
('TC000020', 'Mùi vị bơ lạt', 'Mùi thơm bơ sữa tự nhiên, không có mùi ôi hoặc mùi lạ', 'NL003', NULL, 1, 1),
('TC000021', 'Tình trạng bao bì bơ lạt', 'Bao bì kín, không rách, không rò rỉ và không có dấu hiệu tan chảy bất thường', 'NL003', NULL, 1, 1),
('TC000022', 'Màu sắc tinh thể đường', 'Tinh thể trắng sáng, không lẫn tạp chất hoặc có màu bất thường', 'NL004', NULL, 1, 1),
('TC000023', 'Độ khô đường tinh luyện', 'Đường khô, tơi, không ẩm ướt hoặc vón cục bất thường', 'NL004', NULL, 1, 1),
('TC000024', 'Tình trạng bao bì đường', 'Bao bì nguyên vẹn, khô ráo, không rách hoặc nhiễm bẩn', 'NL004', NULL, 1, 1),
('TC000025', 'Độ ẩm sữa bột', 'Theo tiêu chuẩn công bố của nhà cung cấp; bột khô, không vón cục bất thường', 'NL005', NULL, 1, 1),
('TC000026', 'Khả năng hòa tan sữa bột', 'Bột hòa tan theo hướng dẫn nhà cung cấp, không có cặn hoặc vón cục bất thường', 'NL005', NULL, 1, 1),
('TC000027', 'Màu sắc và mùi sữa bột', 'Màu kem tự nhiên, mùi sữa đặc trưng, không có mùi lạ', 'NL005', NULL, 1, 1),
('TC000028', 'Tình trạng vỏ trứng', 'Vỏ trứng sạch, không nứt, không vỡ và không có dấu hiệu rò rỉ', 'NL006', NULL, 1, 1),
('TC000029', 'Mùi trứng gà', 'Không có mùi ôi, thối hoặc mùi lạ khi kiểm tra theo quy trình', 'NL006', NULL, 1, 1),
('TC000030', 'Tình trạng bảo quản trứng', 'Trứng được bảo quản trong điều kiện nhiệt độ phù hợp, không có dấu hiệu hư hỏng', 'NL006', NULL, 1, 1),
('TC000031', 'Màu sắc socola chip', 'Màu nâu đen đồng đều, không có dấu hiệu biến màu bất thường', 'NL007', NULL, 1, 1),
('TC000032', 'Trạng thái hạt socola chip', 'Hạt tương đối đồng đều, không chảy dính hoặc vón cục bất thường', 'NL007', NULL, 1, 1),
('TC000033', 'Mùi socola chip', 'Mùi socola đặc trưng, không có mùi lạ hoặc mùi ôi', 'NL007', NULL, 1, 1),
('TC000034', 'Cảm quan bột nở', 'Bột khô tơi, màu sắc đồng đều, không có tạp chất hoặc vón cục bất thường', 'NL008', NULL, 1, 1),
('TC000035', 'Độ khô bột nở', 'Không ẩm ướt, không có dấu hiệu hút ẩm hoặc biến chất', 'NL008', NULL, 1, 1),
('TC000036', 'Tình trạng bao bì bột nở', 'Bao bì nguyên vẹn, thông tin lô và hạn sử dụng đọc được', 'NL008', NULL, 1, 1),
('TC000037', 'Cảm quan men khô', 'Hạt men khô, màu sắc đặc trưng, không vón cục và không có mùi lạ', 'NL009', NULL, 1, 1),
('TC000038', 'Độ khô và tình trạng men', 'Men không ẩm ướt, bao bì kín và không rách vỡ', 'NL009', NULL, 1, 1),
('TC000039', 'Hoạt lực men', 'Đối chiếu kết quả hoạt lực với tài liệu kỹ thuật của nhà cung cấp', 'NL009', NULL, 1, 1),
('TC000040', 'Màu sắc hương vani', 'Màu sắc đồng nhất theo mẫu chuẩn hoặc tài liệu nhà cung cấp', 'NL010', NULL, 1, 1),
('TC000041', 'Mùi hương vani', 'Mùi vani đặc trưng, không có mùi lạ', 'NL010', NULL, 1, 1),
('TC000042', 'Tình trạng bao bì hương vani', 'Bao bì kín, không rò rỉ, dung dịch không có dấu hiệu biến đổi bất thường', 'NL010', NULL, 1, 1),
('TC000043', 'Độ ẩm bột dừa', 'Theo tiêu chuẩn công bố của nhà cung cấp; bột khô, không ẩm mốc', 'NL011', NULL, 1, 1),
('TC000044', 'Màu sắc bột dừa', 'Màu trắng ngà đến trắng sữa tự nhiên, không có đốm mốc', 'NL011', NULL, 1, 1),
('TC000045', 'Mùi bột dừa', 'Mùi dừa đặc trưng, không có mùi chua, mốc hoặc mùi lạ', 'NL011', NULL, 1, 1),
('TC000046', 'Cảm quan tinh thể muối', 'Tinh thể khô, tương đối đồng đều, không lẫn tạp chất', 'NL012', NULL, 1, 1),
('TC000047', 'Độ khô muối', 'Muối khô, không vón cục do ẩm bất thường', 'NL012', NULL, 1, 1),
('TC000048', 'Hàm lượng I-ốt', 'Đối chiếu hàm lượng I-ốt với tiêu chuẩn công bố hoặc COA của nhà cung cấp', 'NL012', NULL, 1, 1),
('TC000049', 'Màu sắc hạt mè', 'Hạt có màu trắng ngà tự nhiên, tương đối đồng đều', 'NL013', NULL, 1, 1),
('TC000050', 'Độ sạch và tạp chất hạt mè', 'Không lẫn sỏi, cát, vỏ hạt và tạp chất lạ bất thường', 'NL013', NULL, 1, 1),
('TC000051', 'Mùi hạt mè rang', 'Mùi thơm đặc trưng, không có mùi mốc, ôi dầu hoặc mùi lạ', 'NL013', NULL, 1, 1),
('TC000052', 'Màu sắc bột ca cao', 'Màu nâu đặc trưng, đồng đều, không có dấu hiệu ẩm mốc', 'NL014', NULL, 1, 1),
('TC000053', 'Độ ẩm và trạng thái bột ca cao', 'Bột khô, tơi, không vón cục bất thường', 'NL014', NULL, 1, 1),
('TC000054', 'Mùi bột ca cao', 'Mùi ca cao đặc trưng, không có mùi chua, mốc hoặc mùi lạ', 'NL014', NULL, 1, 1),
('TC000055', 'Cảm quan bánh quy bơ Danisa 454g', 'Bánh nướng vàng đều, giòn xốp, thơm bơ sữa tự nhiên, không cháy cạnh', NULL, 'TP002', 1, 1),
('TC000056', 'Độ ẩm bánh quy bơ 454g', 'Độ ẩm bánh <= 3.5% sau khi làm nguội hoàn toàn', NULL, 'TP002', 1, 1),
('TC000057', 'Độ kín & ngoại quan hộp thiếc 454g', 'Hộp thiếc không móp méo, màng co kín, in rõ NSX/HSD và số lô', NULL, 'TP002', 1, 1),
('TC000058', 'Cảm quan bánh quy bơ đại hộp 681g', 'Bánh nguyên vẹn trong khay giấy, màu vàng đặc trưng, không vỡ vụn > 3%', NULL, 'TP003', 1, 1),
('TC000059', 'Độ ẩm bánh quy bơ 681g', 'Độ ẩm bánh <= 3.5%, cấu trúc xốp giòn đồng nhất', NULL, 'TP003', 1, 1),
('TC000060', 'Độ kín mép & niêm phong hộp thiếc 681g', 'Nắp hộp kín khí, băng niêm phong nguyên vẹn, không rỉ sét/móp méo', NULL, 'TP003', 1, 1),
('TC000061', 'Cảm quan bánh quy Cosy Marie 300g', 'Bánh tròn đều, vàng nhạt đặc trưng, giòn xốp, vị ngọt dịu', NULL, 'TP004', 1, 1),
('TC000062', 'Độ ẩm & độ giòn bánh Cosy Marie', 'Độ ẩm <= 4.0%, bánh không ỉu mềm hay gãy vụn bất thường', NULL, 'TP004', 1, 1),
('TC000063', 'Độ kín đường hàn gói bánh 300g', 'Bao bì hàn kín khí, không phồng xì, đúng định lượng 300g', NULL, 'TP004', 1, 1),
('TC000064', 'Cảm quan bánh quy Cosy Mè 250g', 'Hạt mè phân bố đều trên bề mặt, thơm mùi mè rang, không cháy khét', NULL, 'TP005', 1, 1),
('TC000065', 'Độ ẩm bánh quy Cosy Mè', 'Độ ẩm <= 4.0%, không có mùi ôi dầu của hạt mè', NULL, 'TP005', 1, 1),
('TC000066', 'Độ kín bao bì & nhãn mác 250g', 'Gói nguyên vẹn, hàn kín đều, thông tin lô/NSX/HSD rõ nét', NULL, 'TP005', 1, 1),
('TC000067', 'Độ ổn định nhân kem Oreo Vani 133g', 'Lớp kem vani bám chắc giữa 2 vỏ bánh, không chảy lệch hay tách lớp', NULL, 'TP006', 1, 1),
('TC000068', 'Độ kín màng gói thanh Oreo 133g', 'Màng gói hàn kín khí, không rách hở, đúng trọng lượng 133g', NULL, 'TP006', 1, 1),
('TC000069', 'Cảm quan bánh quy kem Socola Oreo 256.5g', 'Vỏ socola giòn đắng nhẹ, nhân kem socola mịn thơm đặc trưng', NULL, 'TP007', 1, 1),
('TC000070', 'Độ ẩm & kết cấu bánh Oreo 256.5g', 'Độ ẩm vỏ <= 3.5%, nhân kem không chảy mềm biến dạng', NULL, 'TP007', 1, 1),
('TC000071', 'Ngoại quan hộp giấy & gói nhỏ bên trong', 'Hộp giấy cứng cáp không móp rách, các gói nhỏ bên trong hàn kín', NULL, 'TP007', 1, 1),
('TC000072', 'Cảm quan bánh cracker AFC Lúa mì 200g', 'Bánh vuông vức, phồng xốp nhẹ, vị mặn ngọt hài hòa, thơm lúa mì', NULL, 'TP008', 1, 1),
('TC000073', 'Độ ẩm bánh cracker AFC Lúa mì', 'Độ ẩm <= 3.5%, bánh giòn tan, tỷ lệ vỡ vụn <= 2%', NULL, 'TP008', 1, 1),
('TC000074', 'Quy cách đóng hộp & gói lẻ AFC 200g', 'Hộp nguyên vẹn, đủ số lượng gói lẻ bên trong, hàn kín khí', NULL, 'TP008', 1, 1),
('TC000075', 'Cảm quan bánh cracker AFC Tảo biển 200g', 'Màu vàng xanh tảo biển tự nhiên, thơm nhẹ mùi rong biển, không tanh', NULL, 'TP009', 1, 1),
('TC000076', 'Độ ẩm bánh cracker Tảo biển', 'Độ ẩm <= 3.5%, không ỉu mềm, không mùi dầu cũ', NULL, 'TP009', 1, 1),
('TC000077', 'Độ kín màng co & hộp giấy AFC 200g', 'Màng co bọc kín, hộp không rách ướt, in rõ NSX/HSD', NULL, 'TP009', 1, 1),
('TC000078', 'Cảm quan bánh quy dừa nướng 180g', 'Thơm béo đặc trưng dừa nướng Bến Tre, bánh giòn đều, không khét', NULL, 'TP010', 1, 1),
('TC000079', 'Độ ẩm & mùi vị bánh quy dừa', 'Độ ẩm <= 3.5%, không có mùi hôi dầu của dừa sấy', NULL, 'TP010', 1, 1),
('TC000080', 'Độ kín bao bì gói 180g', 'Gói kín khí, không thủng rách, đủ định lượng 180g', NULL, 'TP010', 1, 1),
('TC000081', 'Cảm quan bánh quy gừng quế Noel 220g', 'Màu nâu ấm đồng đều, thơm đặc trưng gừng quế, cấu trúc giòn chắc', NULL, 'TP011', 1, 1),
('TC000082', 'Độ ẩm bánh quy gừng quế', 'Độ ẩm <= 4.0%, không biến mùi gia vị', NULL, 'TP011', 1, 1),
('TC000083', 'Ngoại quan hộp quà Noel 220g', 'Hộp in sắc nét không trầy xước, khay bên trong nguyên vẹn', NULL, 'TP011', 1, 1),
('TC000084', 'Cảm quan bánh quy Choreo chip socola 150g', 'Hạt chip socola phân bố đều trên bánh, không chảy lem, bánh giòn xốp', NULL, 'TP012', 1, 1),
('TC000085', 'Độ ẩm bánh Choreo chip socola', 'Độ ẩm <= 3.5%, bảo quản mát không bị chảy socola', NULL, 'TP012', 1, 1),
('TC000086', 'Độ kín bao bì & hộp 150g', 'Hộp và túi lót trong kín khí, đúng định lượng 150g', NULL, 'TP012', 1, 1),
('TC000087', 'Cảm quan & bao bì bánh quy Hạt Điều 250g', 'Bánh thơm bơ hạt điều, giòn đều, hộp nguyên vẹn đạt chuẩn thử nghiệm', NULL, 'TP013', 1, 1),
('TC000088', 'Màu sắc & độ trong hương bơ tổng hợp', 'Dung dịch đồng nhất, không lắng cặn hoặc tách lớp', 'NL015', NULL, 1, 1),
('TC000089', 'Mùi & bao bì hương bơ tổng hợp', 'Can nhựa kín, không rò rỉ, mùi đúng mẫu lưu chuẩn', 'NL015', NULL, 1, 1),
('TC000090', 'Cảm quan bánh quy yến mạch hạnh nhân 240g', 'Hạt hạnh nhân phân bố đều, bánh giòn không ỉu', NULL, 'TP015', 1, 1),
('TC000091', 'Độ ẩm & bao bì bánh cracker phô mai 200g', 'Độ ẩm <= 3.5%, màng co hộp kín khí', NULL, 'TP016', 1, 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `tonkho`
--

CREATE TABLE `tonkho` (
  `maTonKho` varchar(30) NOT NULL COMMENT 'PK: TK_YYYYMMDD_xxx',
  `maLoNL` varchar(30) DEFAULT NULL COMMENT 'FK -> longuyenlieu(maLoNL) XOR maLoTP',
  `maLoTP` varchar(30) DEFAULT NULL COMMENT 'FK -> lothanhpham(maLoTP) XOR maLoNL',
  `maViTri` varchar(20) NOT NULL COMMENT 'FK -> vitrikho(maViTri)',
  `slTon` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Tồn vật lý tại ô kệ',
  `soLuongTamGiu` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Cộng khi tạo LenhDieuPhoiXuat (Chờ xuất kho) hoặc khóa hàng hỏng/chờ hủy; trừ khi lập PhieuXuatKho/hủy lệnh',
  `ngayCapNhat` datetime NOT NULL DEFAULT current_timestamp(),
  `trangThai` varchar(50) NOT NULL DEFAULT 'Khả dụng' COMMENT 'Khả dụng | Đang giữ | Chờ hủy'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `tonkho`
--

INSERT INTO `tonkho` (`maTonKho`, `maLoNL`, `maLoTP`, `maViTri`, `slTon`, `soLuongTamGiu`, `ngayCapNhat`, `trangThai`) VALUES
('TK_20261020_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 500.00, 0.00, '2026-10-20 08:30:00', 'Khả dụng'),
('TK_20261020_002', 'LONL_20261001_001', NULL, 'A1-K01-T02', 500.00, 0.00, '2026-10-20 08:30:00', 'Khả dụng'),
('TK_20261020_012', 'LONL_20261005_001', NULL, 'L1-K01-T01', 400.00, 0.00, '2026-10-20 15:30:00', 'Khả dụng'),
('TK_20261020_013', 'LONL_20261005_001', NULL, 'L1-K01-T02', 400.00, 0.00, '2026-10-20 15:30:00', 'Khả dụng'),
('TK_20261020_017', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00, 0.00, '2026-10-20 10:00:00', 'Khả dụng'),
('TK_20261020_022', NULL, 'LOTP_20261003_001', 'B1-K03-T01', 500.00, 500.00, '2026-10-27 09:15:00', 'Đang giữ'),
('TK_20261021_003', 'LONL_20261001_002', NULL, 'A1-K02-T01', 600.00, 20.00, '2026-10-21 09:00:00', 'Đang giữ'),
('TK_20261021_004', 'LONL_20261001_002', NULL, 'A1-K02-T02', 500.00, 0.00, '2026-10-21 09:00:00', 'Khả dụng'),
('TK_20261021_005', 'LONL_20261001_002', NULL, 'A1-K02-T03', 400.00, 0.00, '2026-10-21 09:00:00', 'Khả dụng'),
('TK_20261021_018', NULL, 'LOTP_20261005_001', 'B1-K01-T02', 500.00, 5.00, '2026-10-21 11:30:00', 'Đang giữ'),
('TK_20261021_019', NULL, 'LOTP_20261005_001', 'B1-K01-T03', 350.00, 0.00, '2026-10-21 11:30:00', 'Khả dụng'),
('TK_20261021_025', NULL, 'LOTP_20261004_001', 'B2-K01-T01', 600.00, 0.00, '2026-10-21 16:00:00', 'Khả dụng'),
('TK_20261021_026', NULL, 'LOTP_20261004_001', 'B2-K01-T02', 600.00, 0.00, '2026-10-21 16:00:00', 'Khả dụng'),
('TK_20261022_006', 'LONL_20261001_003', NULL, 'A1-K03-T01', 600.00, 0.00, '2026-10-22 10:15:00', 'Khả dụng'),
('TK_20261022_007', 'LONL_20261001_003', NULL, 'A1-K03-T02', 600.00, 0.00, '2026-10-22 10:15:00', 'Khả dụng'),
('TK_20261022_008', 'LONL_20261008_001', NULL, 'A2-K01-T01', 600.00, 300.00, '2026-10-27 08:30:00', 'Đang giữ'),
('TK_20261022_009', 'LONL_20261008_001', NULL, 'A2-K01-T02', 600.00, 0.00, '2026-10-22 11:00:00', 'Khả dụng'),
('TK_20261022_014', 'LONL_20261005_002', NULL, 'L1-K02-T01', 400.00, 0.00, '2026-10-22 16:00:00', 'Khả dụng'),
('TK_20261022_023', NULL, 'LOTP_20261012_001', 'B1-K04-T01', 400.00, 200.00, '2026-10-27 09:15:00', 'Đang giữ'),
('TK_20261022_024', NULL, 'LOTP_20261012_001', 'B1-K04-T02', 400.00, 0.00, '2026-10-22 15:00:00', 'Khả dụng'),
('TK_20261022_027', NULL, 'LOTP_20261006_001', 'B2-K02-T01', 800.00, 0.00, '2026-10-22 09:30:00', 'Khả dụng'),
('TK_20261022_028', NULL, 'LOTP_20261006_001', 'B2-K02-T02', 700.00, 0.00, '2026-10-22 09:30:00', 'Khả dụng'),
('TK_20261022_029', NULL, 'LOTP_20261006_001', 'B2-K02-T03', 500.00, 0.00, '2026-10-22 09:30:00', 'Khả dụng'),
('TK_20261023_010', 'LONL_20261008_002', NULL, 'A2-K02-T01', 600.00, 0.00, '2026-10-23 14:00:00', 'Khả dụng'),
('TK_20261023_011', 'LONL_20261008_002', NULL, 'A2-K02-T02', 600.00, 0.00, '2026-10-23 14:00:00', 'Khả dụng'),
('TK_20261023_020', NULL, 'LOTP_20261015_001', 'B1-K02-T01', 500.00, 0.00, '2026-10-23 13:00:00', 'Khả dụng'),
('TK_20261023_021', NULL, 'LOTP_20261015_001', 'B1-K02-T02', 500.00, 0.00, '2026-10-23 13:00:00', 'Khả dụng'),
('TK_20261023_030', NULL, 'LOTP_20261008_001', 'B2-K03-T01', 600.00, 0.00, '2026-10-23 10:45:00', 'Khả dụng'),
('TK_20261023_031', NULL, 'LOTP_20261008_001', 'B2-K03-T02', 500.00, 0.00, '2026-10-23 10:45:00', 'Khả dụng'),
('TK_20261023_032', NULL, 'LOTP_20261009_001', 'C1-K01-T01', 700.00, 0.00, '2026-10-23 14:20:00', 'Khả dụng'),
('TK_20261024_015', 'LONL_20261010_001', NULL, 'L1-K03-T01', 2500.00, 40.00, '2026-10-24 08:00:00', 'Chờ hủy'),
('TK_20261025_016', 'LONL_20261010_002', NULL, 'L1-K04-T01', 3000.00, 0.00, '2026-10-25 09:00:00', 'Khả dụng'),
('TK_20261026_033', NULL, 'LOTP_20261005_001', 'X1-K01-T01', 15.00, 15.00, '2026-10-26 15:40:00', 'Chờ hủy'),
('TK_20261101_034', 'LONL_20260915_001', NULL, 'M1-K01-T01', 60.00, 0.00, '2026-11-01 09:00:00', 'Khả dụng'),
('TK_20261101_035', 'LONL_20260801_099', NULL, 'M1-K01-T02', 30.00, 30.00, '2026-11-16 08:00:00', 'Chờ hủy'),
('TK_20261105_036', NULL, 'LOTP_20261105_001', 'C1-K01-T02', 120.00, 0.00, '2026-11-05 15:30:00', 'Khả dụng'),
('TK_20261112_037', NULL, 'LOTP_20260815_099', 'X1-K01-T02', 0.00, 0.00, '2026-11-15 16:00:00', 'Khả dụng'),
('TK_20261122_038', NULL, 'LOTP_20260820_098', 'X1-K01-T02', 30.00, 0.00, '2026-11-22 08:30:00', 'Khả dụng'),
('TK_20261201_001', NULL, 'LOTP_20261201_001', 'B1-K02-T03', 600.00, 300.00, '2026-12-01 08:00:00', 'Đang giữ'),
('TK_20261201_002', NULL, 'LOTP_20261201_002', 'B1-K05-T01', 500.00, 200.00, '2026-12-01 08:15:00', 'Đang giữ'),
('TK_20261201_003', NULL, 'LOTP_20261201_003', 'B1-K04-T02', 500.00, 250.00, '2026-12-01 08:15:00', 'Đang giữ'),
('TK_20261201_004', NULL, 'LOTP_20261201_004', 'B1-K05-T02', 500.00, 500.00, '2026-12-01 08:30:00', 'Đang giữ'),
('TK_20261201_005', NULL, 'LOTP_20261201_005', 'B1-K05-T03', 700.00, 400.00, '2026-12-01 08:30:00', 'Đang giữ'),
('TK_20261201_006', NULL, 'LOTP_20261201_006', 'B1-K06-T01', 600.00, 300.00, '2026-12-01 08:45:00', 'Đang giữ'),
('TK_20261201_007', NULL, 'LOTP_20261201_007', 'B1-K06-T02', 500.00, 200.00, '2026-12-01 08:45:00', 'Đang giữ'),
('TK_20261201_008', NULL, 'LOTP_20261201_008', 'B1-K06-T03', 400.00, 150.00, '2026-12-01 08:45:00', 'Đang giữ'),
('TK_20261201_009', NULL, 'LOTP_20261201_009', 'B1-K07-T01', 250.00, 0.00, '2026-11-29 15:00:00', 'Khả dụng'),
('TK_20261201_010', NULL, 'LOTP_20261201_010', 'C1-K01-T03', 600.00, 250.00, '2026-12-01 09:00:00', 'Đang giữ'),
('TK_20261201_011', NULL, 'LOTP_20261201_011', 'C1-K02-T01', 500.00, 200.00, '2026-12-01 09:15:00', 'Đang giữ'),
('TK_20261201_012', NULL, 'LOTP_20261201_012', 'C1-K02-T02', 700.00, 350.00, '2026-12-01 09:15:00', 'Đang giữ'),
('TK_20261201_013', NULL, 'LOTP_20261201_013', 'C1-K02-T03', 500.00, 500.00, '2026-12-01 09:30:00', 'Đang giữ'),
('TK_20261201_014', NULL, 'LOTP_20261201_014', 'C1-K03-T01', 600.00, 350.00, '2026-12-01 09:30:00', 'Đang giữ'),
('TK_20261201_015', NULL, 'LOTP_20261201_015', 'C1-K03-T02', 400.00, 150.00, '2026-12-01 09:45:00', 'Đang giữ'),
('TK_20261201_016', NULL, 'LOTP_20261201_016', 'C1-K03-T03', 500.00, 250.00, '2026-12-01 09:45:00', 'Đang giữ'),
('TK_20261201_017', NULL, 'LOTP_20261201_017', 'C1-K04-T01', 500.00, 200.00, '2026-12-01 09:45:00', 'Đang giữ'),
('TK_20261201_018', NULL, 'LOTP_20261201_018', 'C1-K04-T02', 300.00, 0.00, '2026-11-29 16:00:00', 'Khả dụng'),
('TK_TP_MULTI_01', NULL, 'LOTP_20261015_099', 'B3-K03-T01', 1000.00, 0.00, '2026-10-15 10:30:00', 'Khả dụng'),
('TK_TP_MULTI_02', NULL, 'LOTP_20261015_099', 'B3-K03-T02', 1000.00, 0.00, '2026-10-15 10:30:00', 'Khả dụng'),
('TK_TP_MULTI_03', NULL, 'LOTP_20261015_099', 'B3-K03-T03', 400.00, 0.00, '2026-10-15 10:30:00', 'Khả dụng');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `vaitro`
--

CREATE TABLE `vaitro` (
  `maVaiTro` varchar(20) NOT NULL COMMENT 'PK: VT01..VT06 (6 vai trò mặc định theo Use Case Diagram)',
  `tenVaiTro` varchar(100) NOT NULL,
  `moTa` varchar(255) DEFAULT NULL,
  `ngayTao` date NOT NULL,
  `laMacDinh` tinyint(1) NOT NULL DEFAULT 0 COMMENT '1: Vai trò mặc định cấm xóa, 0: Vai trò tùy chỉnh',
  `isDeleted` tinyint(1) NOT NULL DEFAULT 0 COMMENT '0: Hoạt động, 1: Xóa mềm'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `vaitro`
--

INSERT INTO `vaitro` (`maVaiTro`, `tenVaiTro`, `moTa`, `ngayTao`, `laMacDinh`, `isDeleted`) VALUES
('VT01', 'Quản trị viên', 'Quản trị hệ thống: quản lý tài khoản, vai trò và ma trận phân quyền, danh mục', '2026-10-01', 1, 0),
('VT02', 'Quản lý kho', 'Tiếp nhận phiếu yêu cầu nhập xuất từ Excel, điều phối nhập/xuất FEFO, quản lý danh mục/kho/vị trí, lập hồ sơ chênh lệch/hàng hỏng/tiêu hủy, xem báo cáo', '2026-10-01', 1, 0),
('VT03', 'Nhân viên kho', 'Trực tiếp lập phiếu nhập kho, phiếu xuất kho, phiếu xuất tiêu hủy, cập nhật vị trí lưu trữ (không điều phối)', '2026-10-01', 1, 0),
('VT04', 'Nhóm kiểm kê', 'Thực hiện kiểm đếm thực địa, lập biên bản kiểm kê và ghi nhận chênh lệch', '2026-10-01', 1, 0),
('VT05', 'Bộ phận QC', 'Kiểm định chất lượng lô nguyên liệu & thành phẩm theo bộ tiêu chí, lập biên bản kiểm định', '2026-10-01', 1, 0),
('VT06', 'Ban giám đốc', 'Ban hành đợt kiểm kê, phê duyệt xử lý chênh lệch/tiêu hủy/hàng hỏng/xuất bổ sung, xem báo cáo thống kê', '2026-10-01', 1, 0);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `vitrikho`
--

CREATE TABLE `vitrikho` (
  `maViTri` varchar(20) NOT NULL COMMENT 'PK: Dx-Kxx-Txx',
  `maKho` varchar(20) NOT NULL,
  `day` varchar(10) NOT NULL,
  `ke` varchar(10) NOT NULL,
  `tang` varchar(10) NOT NULL,
  `sucChuaKhaDung` int(11) NOT NULL DEFAULT 1000,
  `trangThaiSuDung` varchar(50) NOT NULL DEFAULT 'Trống' COMMENT 'Trống | Đang chứa | Đầy',
  `trangThaiChuaHang` varchar(50) NOT NULL DEFAULT 'Khả dụng' COMMENT 'Khả dụng | Khóa | Bảo trì'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `vitrikho`
--

INSERT INTO `vitrikho` (`maViTri`, `maKho`, `day`, `ke`, `tang`, `sucChuaKhaDung`, `trangThaiSuDung`, `trangThaiChuaHang`) VALUES
('A1-K01-T01', 'KHO_NVL_01', 'A1', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K01-T02', 'KHO_NVL_01', 'A1', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K01-T03', 'KHO_NVL_01', 'A1', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('A1-K02-T01', 'KHO_NVL_01', 'A1', 'K02', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K02-T02', 'KHO_NVL_01', 'A1', 'K02', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K02-T03', 'KHO_NVL_01', 'A1', 'K02', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K03-T01', 'KHO_NVL_01', 'A1', 'K03', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K03-T02', 'KHO_NVL_01', 'A1', 'K03', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('A1-K03-T03', 'KHO_NVL_01', 'A1', 'K03', 'T03', 1000, 'Trống', 'Khả dụng'),
('A1-K04-T01', 'KHO_NVL_01', 'A1', 'K04', 'T01', 1000, 'Trống', 'Bảo trì'),
('A2-K01-T01', 'KHO_NVL_01', 'A2', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('A2-K01-T02', 'KHO_NVL_01', 'A2', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('A2-K02-T01', 'KHO_NVL_01', 'A2', 'K02', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('A2-K02-T02', 'KHO_NVL_01', 'A2', 'K02', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('A2-K02-T03', 'KHO_NVL_01', 'A2', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('A3-K01-T01', 'KHO_NVL_01', 'A3', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('A3-K01-T02', 'KHO_NVL_01', 'A3', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('A3-K01-T03', 'KHO_NVL_01', 'A3', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('A3-K02-T01', 'KHO_NVL_01', 'A3', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('A3-K02-T02', 'KHO_NVL_01', 'A3', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('A3-K02-T03', 'KHO_NVL_01', 'A3', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
=======
('CTKK_20260928_027', 'BBKK_20260928_001', NULL, 'LOTP_20261201_009', 'B1-K07-T01', 250.00, 250.00, 0.00, 'Khớp 100% sổ sách');



-- =========================================================================
-- MỞ RỘNG QUY MÔ DỮ LIỆU: 12 KHO (5 NVL - 5 TP - 2 LỖI), 81 KỆ BỔ SUNG,
-- 10 THÀNH VIÊN NHÓM KIỂM KÊ (VT04) & 24 NHÂN VIÊN KHO (VT03)
-- =========================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- -------------------------------------------------------------------------
-- 1. MỞ RỘNG DANH SÁCH KHO LÊN 12 KHO (5 KHO NVL | 5 KHO TP | 2 KHO LỖI)
-- -------------------------------------------------------------------------
INSERT IGNORE INTO kho (maKho, tenKho, loaiKho, dieuKienBaoQuan, diaChi, sucChuaToiDa, sucChuaHienTai, trangThai) VALUES
('KHO_NVL_05', 'Kho Nguyên Liệu Khô 2 (Phụ liệu khô)', 'Kho NVL',        'Kho khô', 'Khu A5 - Nhà máy Bánh Quy', 12000, 0, 'Hoạt động'),
('KHO_TP_04',  'Kho Thành Phẩm Mát 4 (Socola & Kem)',  'Kho Thành phẩm', 'Kho mát', 'Khu B4 - Nhà máy Bánh Quy', 12000, 0, 'Hoạt động'),
('KHO_TP_05',  'Kho Thành Phẩm Xuất Khẩu 5',       'Kho Thành phẩm', 'Thường',  'Khu B5 - Nhà máy Bánh Quy', 15000, 0, 'Hoạt động'),
('KHO_LOI_02', 'Kho Hàng Lỗi & Chờ Tiêu Hủy 2',    'Kho Hàng lỗi',   'Thường',  'Khu C2 - Nhà máy Bánh Quy',  4000, 0, 'Hoạt động');

-- -------------------------------------------------------------------------
-- 2. RÀ SOÁT & BỔ SUNG 81 VỊ TRÍ KỆ (DÃY - KỆ - TẦNG) CHO ĐỦ MỌI KHO
--    (Khắc phục kho thiếu kệ trống + trang bị đầy đủ kệ cho 4 kho mới)
-- -------------------------------------------------------------------------
INSERT IGNORE INTO vitrikho (maViTri, maKho, day, ke, tang, sucChuaKhaDung, trangThaiSuDung, trangThaiChuaHang) VALUES
-- 2.1. Bổ sung 6 kệ trống cho KHO_NVL_02 (Kho lạnh)
('L2-K01-T01', 'KHO_NVL_02', 'L2', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('L2-K01-T02', 'KHO_NVL_02', 'L2', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('L2-K01-T03', 'KHO_NVL_02', 'L2', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('L2-K02-T01', 'KHO_NVL_02', 'L2', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('L2-K02-T02', 'KHO_NVL_02', 'L2', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('L2-K02-T03', 'KHO_NVL_02', 'L2', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),

-- 2.2. Bổ sung 9 kệ trống cho KHO_NVL_03 (Kho mát - trước đây 0 kệ trống khả dụng)
('M1-K02-T01', 'KHO_NVL_03', 'M1', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('M1-K02-T02', 'KHO_NVL_03', 'M1', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('M1-K02-T03', 'KHO_NVL_03', 'M1', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('M2-K01-T01', 'KHO_NVL_03', 'M2', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('M2-K01-T02', 'KHO_NVL_03', 'M2', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('M2-K01-T03', 'KHO_NVL_03', 'M2', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('M2-K02-T01', 'KHO_NVL_03', 'M2', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('M2-K02-T02', 'KHO_NVL_03', 'M2', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('M2-K02-T03', 'KHO_NVL_03', 'M2', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),

-- 2.3. Bổ sung 6 kệ cho KHO_NVL_04 (Phòng trường hợp kích hoạt lại)
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('A4-K01-T01', 'KHO_NVL_04', 'A4', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('A4-K01-T02', 'KHO_NVL_04', 'A4', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('A4-K01-T03', 'KHO_NVL_04', 'A4', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('A4-K02-T01', 'KHO_NVL_04', 'A4', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('A4-K02-T02', 'KHO_NVL_04', 'A4', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('A4-K02-T03', 'KHO_NVL_04', 'A4', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
<<<<<<< HEAD
=======

-- 2.4. Bổ sung 12 kệ (12.000) cho KHO_NVL_05 (Kho Nguyên Liệu Khô 2)
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('A5-K01-T01', 'KHO_NVL_05', 'A5', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('A5-K01-T02', 'KHO_NVL_05', 'A5', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('A5-K01-T03', 'KHO_NVL_05', 'A5', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('A5-K02-T01', 'KHO_NVL_05', 'A5', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('A5-K02-T02', 'KHO_NVL_05', 'A5', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('A5-K02-T03', 'KHO_NVL_05', 'A5', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('A5-K03-T01', 'KHO_NVL_05', 'A5', 'K03', 'T01', 1000, 'Trống', 'Khả dụng'),
('A5-K03-T02', 'KHO_NVL_05', 'A5', 'K03', 'T02', 1000, 'Trống', 'Khả dụng'),
('A5-K03-T03', 'KHO_NVL_05', 'A5', 'K03', 'T03', 1000, 'Trống', 'Khả dụng'),
('A5-K04-T01', 'KHO_NVL_05', 'A5', 'K04', 'T01', 1000, 'Trống', 'Khả dụng'),
('A5-K04-T02', 'KHO_NVL_05', 'A5', 'K04', 'T02', 1000, 'Trống', 'Khả dụng'),
('A5-K04-T03', 'KHO_NVL_05', 'A5', 'K04', 'T03', 1000, 'Trống', 'Khả dụng'),
<<<<<<< HEAD
('B1-K01-T01', 'KHO_TP_01', 'B1', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K01-T02', 'KHO_TP_01', 'B1', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K01-T03', 'KHO_TP_01', 'B1', 'K01', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K02-T01', 'KHO_TP_01', 'B1', 'K02', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K02-T02', 'KHO_TP_01', 'B1', 'K02', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K02-T03', 'KHO_TP_01', 'B1', 'K02', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K03-T01', 'KHO_TP_01', 'B1', 'K03', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K03-T02', 'KHO_TP_01', 'B1', 'K03', 'T02', 1000, 'Trống', 'Khả dụng'),
('B1-K04-T01', 'KHO_TP_01', 'B1', 'K04', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K04-T02', 'KHO_TP_01', 'B1', 'K04', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K05-T01', 'KHO_TP_01', 'B1', 'K05', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K05-T02', 'KHO_TP_01', 'B1', 'K05', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K05-T03', 'KHO_TP_01', 'B1', 'K05', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K06-T01', 'KHO_TP_01', 'B1', 'K06', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K06-T02', 'KHO_TP_01', 'B1', 'K06', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K06-T03', 'KHO_TP_01', 'B1', 'K06', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('B1-K07-T01', 'KHO_TP_01', 'B1', 'K07', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K01-T01', 'KHO_TP_01', 'B2', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K01-T02', 'KHO_TP_01', 'B2', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K02-T01', 'KHO_TP_01', 'B2', 'K02', 'T01', 1000, 'Đầy', 'Khả dụng'),
('B2-K02-T02', 'KHO_TP_01', 'B2', 'K02', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K02-T03', 'KHO_TP_01', 'B2', 'K02', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K03-T01', 'KHO_TP_01', 'B2', 'K03', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K03-T02', 'KHO_TP_01', 'B2', 'K03', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('B2-K03-T03', 'KHO_TP_01', 'B2', 'K03', 'T03', 1000, 'Trống', 'Khả dụng'),
('B3-K01-T01', 'KHO_TP_01', 'B3', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('B3-K01-T02', 'KHO_TP_01', 'B3', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('B3-K01-T03', 'KHO_TP_01', 'B3', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('B3-K02-T01', 'KHO_TP_01', 'B3', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('B3-K02-T02', 'KHO_TP_01', 'B3', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('B3-K02-T03', 'KHO_TP_01', 'B3', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('B3-K03-T01', 'KHO_TP_01', 'B3', 'K03', 'T01', 1000, 'Đầy', 'Khả dụng'),
('B3-K03-T02', 'KHO_TP_01', 'B3', 'K03', 'T02', 1000, 'Đầy', 'Khả dụng'),
('B3-K03-T03', 'KHO_TP_01', 'B3', 'K03', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K01-T01', 'KHO_TP_02', 'C1', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K01-T02', 'KHO_TP_02', 'C1', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K01-T03', 'KHO_TP_02', 'C1', 'K01', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K02-T01', 'KHO_TP_02', 'C1', 'K02', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K02-T02', 'KHO_TP_02', 'C1', 'K02', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K02-T03', 'KHO_TP_02', 'C1', 'K02', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K03-T01', 'KHO_TP_02', 'C1', 'K03', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K03-T02', 'KHO_TP_02', 'C1', 'K03', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K03-T03', 'KHO_TP_02', 'C1', 'K03', 'T03', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K04-T01', 'KHO_TP_02', 'C1', 'K04', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('C1-K04-T02', 'KHO_TP_02', 'C1', 'K04', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('C2-K01-T01', 'KHO_TP_02', 'C2', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('C2-K01-T02', 'KHO_TP_02', 'C2', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('C2-K01-T03', 'KHO_TP_02', 'C2', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('C2-K02-T01', 'KHO_TP_02', 'C2', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('C2-K02-T02', 'KHO_TP_02', 'C2', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('C2-K02-T03', 'KHO_TP_02', 'C2', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
=======

-- 2.5. Bổ sung thêm 3 kệ trống cho KHO_TP_02
('C2-K02-T01', 'KHO_TP_02', 'C2', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('C2-K02-T02', 'KHO_TP_02', 'C2', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('C2-K02-T03', 'KHO_TP_02', 'C2', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),

-- 2.6. Bổ sung 6 kệ cho KHO_TP_03 (Phòng trường hợp kích hoạt lại)
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('D1-K01-T01', 'KHO_TP_03', 'D1', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('D1-K01-T02', 'KHO_TP_03', 'D1', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('D1-K01-T03', 'KHO_TP_03', 'D1', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('D1-K02-T01', 'KHO_TP_03', 'D1', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('D1-K02-T02', 'KHO_TP_03', 'D1', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('D1-K02-T03', 'KHO_TP_03', 'D1', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
<<<<<<< HEAD
=======

-- 2.7. Bổ sung 12 kệ (12.000) cho KHO_TP_04 (Kho Thành Phẩm Bánh Quy 4)
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('E1-K01-T01', 'KHO_TP_04', 'E1', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('E1-K01-T02', 'KHO_TP_04', 'E1', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('E1-K01-T03', 'KHO_TP_04', 'E1', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('E1-K02-T01', 'KHO_TP_04', 'E1', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('E1-K02-T02', 'KHO_TP_04', 'E1', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('E1-K02-T03', 'KHO_TP_04', 'E1', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('E2-K01-T01', 'KHO_TP_04', 'E2', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('E2-K01-T02', 'KHO_TP_04', 'E2', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('E2-K01-T03', 'KHO_TP_04', 'E2', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('E2-K02-T01', 'KHO_TP_04', 'E2', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('E2-K02-T02', 'KHO_TP_04', 'E2', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('E2-K02-T03', 'KHO_TP_04', 'E2', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
<<<<<<< HEAD
=======

-- 2.8. Bổ sung 15 kệ (15.000) cho KHO_TP_05 (Kho Thành Phẩm Xuất Khẩu 5)
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('F1-K01-T01', 'KHO_TP_05', 'F1', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('F1-K01-T02', 'KHO_TP_05', 'F1', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('F1-K01-T03', 'KHO_TP_05', 'F1', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('F1-K02-T01', 'KHO_TP_05', 'F1', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('F1-K02-T02', 'KHO_TP_05', 'F1', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('F1-K02-T03', 'KHO_TP_05', 'F1', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('F1-K03-T01', 'KHO_TP_05', 'F1', 'K03', 'T01', 1000, 'Trống', 'Khả dụng'),
('F1-K03-T02', 'KHO_TP_05', 'F1', 'K03', 'T02', 1000, 'Trống', 'Khả dụng'),
('F1-K03-T03', 'KHO_TP_05', 'F1', 'K03', 'T03', 1000, 'Trống', 'Khả dụng'),
('F2-K01-T01', 'KHO_TP_05', 'F2', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('F2-K01-T02', 'KHO_TP_05', 'F2', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('F2-K01-T03', 'KHO_TP_05', 'F2', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('F2-K02-T01', 'KHO_TP_05', 'F2', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('F2-K02-T02', 'KHO_TP_05', 'F2', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('F2-K02-T03', 'KHO_TP_05', 'F2', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
<<<<<<< HEAD
('L1-K01-T01', 'KHO_NVL_02', 'L1', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('L1-K01-T02', 'KHO_NVL_02', 'L1', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('L1-K02-T01', 'KHO_NVL_02', 'L1', 'K02', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('L1-K02-T02', 'KHO_NVL_02', 'L1', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('L1-K03-T01', 'KHO_NVL_02', 'L1', 'K03', 'T01', 3500, 'Đang chứa', 'Khả dụng'),
('L1-K04-T01', 'KHO_NVL_02', 'L1', 'K04', 'T01', 3500, 'Đang chứa', 'Khả dụng'),
('L2-K01-T01', 'KHO_NVL_02', 'L2', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('L2-K01-T02', 'KHO_NVL_02', 'L2', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('L2-K01-T03', 'KHO_NVL_02', 'L2', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('L2-K02-T01', 'KHO_NVL_02', 'L2', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('L2-K02-T02', 'KHO_NVL_02', 'L2', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('L2-K02-T03', 'KHO_NVL_02', 'L2', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('M1-K01-T01', 'KHO_NVL_03', 'M1', 'K01', 'T01', 1000, 'Đang chứa', 'Khả dụng'),
('M1-K01-T02', 'KHO_NVL_03', 'M1', 'K01', 'T02', 1000, 'Đang chứa', 'Khả dụng'),
('M1-K01-T03', 'KHO_NVL_03', 'M1', 'K01', 'T03', 1000, 'Trống', 'Khóa'),
('M1-K02-T01', 'KHO_NVL_03', 'M1', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('M1-K02-T02', 'KHO_NVL_03', 'M1', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('M1-K02-T03', 'KHO_NVL_03', 'M1', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('M2-K01-T01', 'KHO_NVL_03', 'M2', 'K01', 'T01', 1000, 'Trống', 'Khả dụng'),
('M2-K01-T02', 'KHO_NVL_03', 'M2', 'K01', 'T02', 1000, 'Trống', 'Khả dụng'),
('M2-K01-T03', 'KHO_NVL_03', 'M2', 'K01', 'T03', 1000, 'Trống', 'Khả dụng'),
('M2-K02-T01', 'KHO_NVL_03', 'M2', 'K02', 'T01', 1000, 'Trống', 'Khả dụng'),
('M2-K02-T02', 'KHO_NVL_03', 'M2', 'K02', 'T02', 1000, 'Trống', 'Khả dụng'),
('M2-K02-T03', 'KHO_NVL_03', 'M2', 'K02', 'T03', 1000, 'Trống', 'Khả dụng'),
('X1-K01-T01', 'KHO_LOI_01', 'X1', 'K01', 'T01', 500, 'Đang chứa', 'Khả dụng'),
('X1-K01-T02', 'KHO_LOI_01', 'X1', 'K01', 'T02', 500, 'Đang chứa', 'Khả dụng'),
=======

-- 2.9. Bổ sung 4 kệ trống (tổng 6 kệ x 500 = 3.000) cho KHO_LOI_01
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('X1-K01-T03', 'KHO_LOI_01', 'X1', 'K01', 'T03', 500, 'Trống', 'Khả dụng'),
('X1-K02-T01', 'KHO_LOI_01', 'X1', 'K02', 'T01', 500, 'Trống', 'Khả dụng'),
('X1-K02-T02', 'KHO_LOI_01', 'X1', 'K02', 'T02', 500, 'Trống', 'Khả dụng'),
('X1-K02-T03', 'KHO_LOI_01', 'X1', 'K02', 'T03', 500, 'Trống', 'Khả dụng'),
<<<<<<< HEAD
=======

-- 2.10. Bổ sung 8 kệ trống (8 x 500 = 4.000) cho KHO_LOI_02 (Kho Hàng Lỗi 2)
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
('X2-K01-T01', 'KHO_LOI_02', 'X2', 'K01', 'T01', 500, 'Trống', 'Khả dụng'),
('X2-K01-T02', 'KHO_LOI_02', 'X2', 'K01', 'T02', 500, 'Trống', 'Khả dụng'),
('X2-K01-T03', 'KHO_LOI_02', 'X2', 'K01', 'T03', 500, 'Trống', 'Khả dụng'),
('X2-K02-T01', 'KHO_LOI_02', 'X2', 'K02', 'T01', 500, 'Trống', 'Khả dụng'),
('X2-K02-T02', 'KHO_LOI_02', 'X2', 'K02', 'T02', 500, 'Trống', 'Khả dụng'),
('X2-K02-T03', 'KHO_LOI_02', 'X2', 'K02', 'T03', 500, 'Trống', 'Khả dụng'),
('X2-K03-T01', 'KHO_LOI_02', 'X2', 'K03', 'T01', 500, 'Trống', 'Khả dụng'),
('X2-K03-T02', 'KHO_LOI_02', 'X2', 'K03', 'T02', 500, 'Trống', 'Khả dụng');

<<<<<<< HEAD
-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `vw_hosochopheduyet`
-- (See below for the actual view)
--
CREATE TABLE `vw_hosochopheduyet` (
`loaiHoSo` varchar(16)
,`maHoSo` varchar(30)
,`ngayLap` datetime /* mariadb-5.3 */
,`maNguoiLap` varchar(20)
,`hoTenNguoiLap` varchar(100)
,`lanTrinh` int(11)
,`noiDung` mediumtext
,`soLuongDeNghi` decimal(12,2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `vw_ketquakiemdinhchitiet`
-- (See below for the actual view)
--
CREATE TABLE `vw_ketquakiemdinhchitiet` (
`maBienBan` varchar(30)
,`loaiKiemDinh` varchar(30)
,`maLo` varchar(30)
,`ngayKiemDinh` datetime
,`maTieuChi` varchar(20)
,`tenTieuChiChot` varchar(100)
,`quyChuanChot` varchar(500)
,`giaTriDoThucTe` varchar(100)
,`ketQuaTieuChi` tinyint(1)
,`ketQuaTongThe` varchar(30)
,`trangThaiBienBan` varchar(50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `vw_lichsupheduyet`
-- (See below for the actual view)
--
CREATE TABLE `vw_lichsupheduyet` (
`maPheDuyet` varchar(30)
,`loaiPheDuyet` varchar(50)
,`maHoSo` varchar(30)
,`lanTrinh` int(11)
,`ngayPheDuyet` datetime
,`nguoiPheDuyet` varchar(20)
,`hoTenNguoiDuyet` varchar(100)
,`ketQua` varchar(30)
,`lyDoTuChoi` varchar(500)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `v_baocaochenhlechnhapkho`
-- (See below for the actual view)
--
CREATE TABLE `v_baocaochenhlechnhapkho` (
`maPNK` varchar(30)
,`ngayNhapThucTe` datetime
,`maLenhDieuPhoi` varchar(30)
,`tenKho` varchar(100)
,`maLo` varchar(30)
,`tenTP` varchar(150)
,`soLuongPhanBo` decimal(12,2)
,`slThucNhap` decimal(12,2)
,`soLuongChenhLech` decimal(12,2)
,`lyDoChenhLech` varchar(255)
,`nguoiLap` varchar(100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `v_baocaochenhlechnhapkhonguyenlieu`
-- (See below for the actual view)
--
CREATE TABLE `v_baocaochenhlechnhapkhonguyenlieu` (
`maPNK` varchar(30)
,`ngayNhapThucTe` datetime
,`maLenhDieuPhoi` varchar(30)
,`tenKho` varchar(100)
,`maLo` varchar(30)
,`tenNL` varchar(150)
,`soLuongPhanBo` decimal(12,2)
,`slThucNhap` decimal(12,2)
,`soLuongChenhLech` decimal(12,2)
,`lyDoChenhLech` varchar(255)
,`nguoiLap` varchar(100)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `v_goiyxuatkhofefo`
-- (See below for the actual view)
--
CREATE TABLE `v_goiyxuatkhofefo` (
`maMatHang` varchar(20)
,`tenMatHang` varchar(150)
,`loaiMatHang` varchar(11)
,`maLo` varchar(30)
,`hanSuDung` date
,`soNgayConLai` int(8)
,`maKho` varchar(20)
,`tenKho` varchar(100)
,`maViTri` varchar(20)
,`slTon` decimal(12,2)
,`slDaGiuCho` decimal(12,2)
,`slKhaDung` decimal(13,2)
,`thuTuFEFO` bigint(21)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `v_nguyenlieutonkhocanhan`
-- (See below for the actual view)
--
CREATE TABLE `v_nguyenlieutonkhocanhan` (
`maLoNL` varchar(30)
,`maNL` varchar(20)
,`tenNL` varchar(150)
,`tenKho` varchar(100)
,`maViTri` varchar(20)
,`slTon` decimal(12,2)
,`ngaySanXuat` date
,`hanSuDung` date
,`soNgayConLai` int(8)
,`mucDoCanhBao` varchar(8)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `v_thanhphamtonkhocanhan`
-- (See below for the actual view)
--
CREATE TABLE `v_thanhphamtonkhocanhan` (
`maLoTP` varchar(30)
,`maTP` varchar(20)
,`tenTP` varchar(150)
,`tenKho` varchar(100)
,`maViTri` varchar(20)
,`slTon` decimal(12,2)
,`ngaySanXuat` date
,`hanSuDung` date
,`soNgayConLai` int(8)
,`mucDoCanhBao` varchar(8)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc đóng vai cho view `v_tinhtrangsucchuakekho`
-- (See below for the actual view)
--
CREATE TABLE `v_tinhtrangsucchuakekho` (
`maKho` varchar(20)
,`tenKho` varchar(100)
,`maViTri` varchar(20)
,`day` varchar(10)
,`ke` varchar(10)
,`tang` varchar(10)
,`sucChuaKhaDung` int(11)
,`soLoDangChua` bigint(21)
,`tongSoLuongTon` decimal(34,2)
,`trangThaiSuDung` varchar(50)
,`trangThaiChuaHang` varchar(50)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `yeucauxuatbosung`
--

CREATE TABLE `yeucauxuatbosung` (
  `maYeuCau` varchar(30) NOT NULL COMMENT 'PK: YCBS_YYYYMMDD_xxx (Đẩy vào hệ thống qua Import Excel UC 1.1)',
  `maPXKGoc` varchar(30) DEFAULT NULL COMMENT 'FK -> phieuxuatkho(maPXK); cho phép NULL nếu file Excel Import không gắn phiếu xuất gốc',
  `ngayYeuCau` date NOT NULL,
  `nguoiYeuCau` varchar(20) NOT NULL COMMENT 'FK -> nhanvien(maNV) Quản lý kho tiếp nhận Import Excel UC 1.1',
  `soLuongXuatBoSung` decimal(12,2) NOT NULL,
  `lyDoYeuCau` text NOT NULL,
  `minhChung` text DEFAULT NULL COMMENT 'Tên file Excel Import (UC 1.1) hoặc tài liệu đính kèm',
  `trangThai` varchar(50) NOT NULL DEFAULT 'Chờ duyệt' COMMENT 'Chờ duyệt | Đã duyệt | Từ chối'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `yeucauxuatbosung`
--

INSERT INTO `yeucauxuatbosung` (`maYeuCau`, `maPXKGoc`, `ngayYeuCau`, `nguoiYeuCau`, `soLuongXuatBoSung`, `lyDoYeuCau`, `minhChung`, `trangThai`) VALUES
('YCBS_20260926_001', 'PXK_20260925_001', '2026-09-26', 'NV003', 8.00, 'Xuất bù 8 hộp Danisa 454g giao bổ sung cho Siêu thị Go!', 'BBTH_20260925_001.pdf', 'Đã duyệt'),
('YCBS_20261026_001', 'PXK_20261026_002', '2026-10-26', 'NV004', 5.00, 'Cấp bù 5 hộp Danisa 200g thiếu từ chuyến giao Co.opmart', 'BienBan_CapBu_Coopmart_20261026.pdf', 'Chờ duyệt'),
('YCBS_20261027_001', 'PXK_20261026_002', '2026-10-27', 'NV003', 10.00, 'Xuất bổ sung 10 hộp mẫu trưng bày theo phụ lục đơn hàng', 'PhuLuc_XuatBoSung_20261027.pdf', 'Chờ duyệt'),
('YCBS_20261112_001', NULL, '2026-11-12', 'NV004', 50.00, 'Xuất bổ sung 50 hộp mẫu hội chợ thương mại', 'PhieuDeNghi_HoiCho_20261112.pdf', 'Đã duyệt'),
('YCBS_20261115_001', 'PXK_20261026_002', '2026-11-15', 'NV003', 100.00, 'Đề nghị xuất bù 100 hộp cho đơn hàng giao thiếu', 'PhieuDeNghi_XuatBu_20261115.pdf', 'Từ chối'),
('YCBS_20261119_001', 'PXK_20261118_001', '2026-11-19', 'NV004', 25.00, 'Cấp bù 25kg bột mì số 8 cho Phân xưởng trộn kem số 3', 'BBTH_20261118_001.pdf', 'Chờ duyệt'),
('YCBS_20261121_001', 'PXK_20261120_001', '2026-11-21', 'NV003', 15.00, 'Xuất bù 15 thanh Oreo Vani giao bổ sung cho Emart Gò Vấp', 'BBTH_20261120_001.pdf', 'Chờ duyệt');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `bienbankiemdinh`
--
ALTER TABLE `bienbankiemdinh`
  ADD PRIMARY KEY (`maBienBan`),
  ADD KEY `fk_bbkd_lonl` (`maLoNL`),
  ADD KEY `fk_bbkd_lotp` (`maLoTP`),
  ADD KEY `fk_bbkd_nv` (`nguoiKiemDinh`);

--
-- Chỉ mục cho bảng `bienbankiemke`
--
ALTER TABLE `bienbankiemke`
  ADD PRIMARY KEY (`maBienBan`),
  ADD UNIQUE KEY `uq_bbkk_dot_kho` (`maDotKiemKe`,`maKho`),
  ADD KEY `fk_bbkk_dot` (`maDotKiemKe`),
  ADD KEY `fk_bbkk_kho` (`maKho`),
  ADD KEY `fk_bbkk_nv` (`nguoiKiemKe`);

--
-- Chỉ mục cho bảng `bienbanthieuhang`
--
ALTER TABLE `bienbanthieuhang`
  ADD PRIMARY KEY (`maBienBan`),
  ADD KEY `fk_bbth_pxk` (`maPXK`),
  ADD KEY `fk_bbth_nv` (`nguoiLap`);

--
-- Chỉ mục cho bảng `bienbanxulychenhlech`
--
ALTER TABLE `bienbanxulychenhlech`
  ADD PRIMARY KEY (`maBienBanXuLy`),
  ADD UNIQUE KEY `uq_bbxlcl_bbkk` (`maBienBan`),
  ADD KEY `fk_bbxlcl_nv` (`nguoiLap`);

--
-- Chỉ mục cho bảng `bienbanxulyhanghong`
--
ALTER TABLE `bienbanxulyhanghong`
  ADD PRIMARY KEY (`maBienBan`),
  ADD KEY `fk_bbhh_pxk` (`maPXK`),
  ADD KEY `fk_bbhh_nv` (`nguoiLap`);

--
-- Chỉ mục cho bảng `chitietdieuphoixuat`
--
ALTER TABLE `chitietdieuphoixuat`
  ADD PRIMARY KEY (`maChiTiet`),
  ADD UNIQUE KEY `uq_ctdpx_lonl` (`maLenh`,`maLoNL`,`maViTri`),
  ADD UNIQUE KEY `uq_ctdpx_lotp` (`maLenh`,`maLoTP`,`maViTri`),
  ADD KEY `fk_ctdpx_lonl` (`maLoNL`),
  ADD KEY `fk_ctdpx_lotp` (`maLoTP`),
  ADD KEY `fk_ctdpx_vitri` (`maViTri`);

--
-- Chỉ mục cho bảng `chitietkiemdinh`
--
ALTER TABLE `chitietkiemdinh`
  ADD PRIMARY KEY (`maChiTiet`),
  ADD UNIQUE KEY `uq_ctkd_bb_tc` (`maBienBan`,`maTieuChi`),
  ADD KEY `fk_ctkd_tc` (`maTieuChi`);

--
-- Chỉ mục cho bảng `chitietkiemke`
--
ALTER TABLE `chitietkiemke`
  ADD PRIMARY KEY (`maChiTiet`),
  ADD KEY `fk_ctkk_bb` (`maBienBan`),
  ADD KEY `fk_ctkk_lonl` (`maLoNL`),
  ADD KEY `fk_ctkk_lotp` (`maLoTP`),
  ADD KEY `fk_ctkk_vitri` (`maViTri`);

--
-- Chỉ mục cho bảng `chitietphieunhap`
--
ALTER TABLE `chitietphieunhap`
  ADD PRIMARY KEY (`maChiTiet`),
  ADD UNIQUE KEY `uq_ctpn_pnk_vitri` (`maPNK`,`maViTri`),
  ADD KEY `fk_ctpn_vitri` (`maViTri`);

--
-- Chỉ mục cho bảng `chitietphieuxuat`
--
ALTER TABLE `chitietphieuxuat`
  ADD PRIMARY KEY (`maChiTiet`),
  ADD KEY `fk_ctpx_pxk` (`maPXK`),
  ADD KEY `fk_ctpx_lonl` (`maLoNL`),
  ADD KEY `fk_ctpx_lotp` (`maLoTP`),
  ADD KEY `fk_ctpx_vitri` (`maViTri`);

--
-- Chỉ mục cho bảng `chitietphieuxuattieuhuy`
--
ALTER TABLE `chitietphieuxuattieuhuy`
  ADD PRIMARY KEY (`maChiTiet`),
  ADD KEY `fk_ctth_pxth` (`maPhieuXuatTH`),
  ADD KEY `fk_ctth_lonl` (`maLoNL`),
  ADD KEY `fk_ctth_lotp` (`maLoTP`),
  ADD KEY `fk_ctth_vitri` (`maViTri`);

--
-- Chỉ mục cho bảng `chitietxulychenhlech`
--
ALTER TABLE `chitietxulychenhlech`
  ADD PRIMARY KEY (`maChiTiet`),
  ADD KEY `fk_ctxlcl_bb` (`maBienBanXuLy`),
  ADD KEY `fk_ctxlcl_tk` (`maTonKho`);

--
-- Chỉ mục cho bảng `chitietxulyhanghong`
--
ALTER TABLE `chitietxulyhanghong`
  ADD PRIMARY KEY (`maChiTiet`),
  ADD KEY `fk_cthh_bb` (`maBienBan`),
  ADD KEY `fk_cthh_vitri` (`maViTri`),
  ADD KEY `fk_cthh_lonl` (`maLoNL`),
  ADD KEY `fk_cthh_lotp` (`maLoTP`);

--
-- Chỉ mục cho bảng `chitietyeucaunhap`
--
ALTER TABLE `chitietyeucaunhap`
  ADD PRIMARY KEY (`maChiTiet`),
  ADD KEY `fk_ctycn_phieu` (`maPhieuYeuCau`),
  ADD KEY `fk_ctycn_nl` (`maNL`),
  ADD KEY `fk_ctycn_tp` (`maTP`);

--
-- Chỉ mục cho bảng `chitietyeucauxuat`
--
ALTER TABLE `chitietyeucauxuat`
  ADD PRIMARY KEY (`maChiTiet`),
  ADD KEY `fk_ctycx_phieu` (`maPhieuYeuCau`),
  ADD KEY `fk_ctycx_nl` (`maNL`),
  ADD KEY `fk_ctycx_tp` (`maTP`);

--
-- Chỉ mục cho bảng `chucnang`
--
ALTER TABLE `chucnang`
  ADD PRIMARY KEY (`maChucNang`);

--
-- Chỉ mục cho bảng `denghitieuhuy`
--
ALTER TABLE `denghitieuhuy`
  ADD PRIMARY KEY (`maDeNghi`),
  ADD KEY `fk_dnth_nv` (`nguoiDeNghi`),
  ADD KEY `fk_dnth_tk` (`maTonKho`),
  ADD KEY `fk_dnth_xlcl` (`maBienBanXuLy`);

--
-- Chỉ mục cho bảng `dotkiemke`
--
ALTER TABLE `dotkiemke`
  ADD PRIMARY KEY (`maDotKiemKe`),
  ADD KEY `fk_dkk_nv` (`nguoiBanHanh`);

--
-- Chỉ mục cho bảng `kehoachsanxuat`
--
ALTER TABLE `kehoachsanxuat`
  ADD PRIMARY KEY (`maKeHoach`);

--
-- Chỉ mục cho bảng `kho`
--
ALTER TABLE `kho`
  ADD PRIMARY KEY (`maKho`);

--
-- Chỉ mục cho bảng `lenhdieuphoinhap`
--
ALTER TABLE `lenhdieuphoinhap`
  ADD PRIMARY KEY (`maLenhDieuPhoi`),
  ADD KEY `fk_ldpn_pycn` (`maPhieuYeuCau`),
  ADD KEY `fk_ldpn_lonl` (`maLoNL`),
  ADD KEY `fk_ldpn_lotp` (`maLoTP`),
  ADD KEY `fk_ldpn_kho` (`maKhoTiepNhan`),
  ADD KEY `fk_ldpn_nv` (`nguoiDieuPhoi`);

--
-- Chỉ mục cho bảng `lenhdieuphoixuat`
--
ALTER TABLE `lenhdieuphoixuat`
  ADD PRIMARY KEY (`maLenh`),
  ADD KEY `fk_ldpx_pycx` (`maPhieuYeuCau`),
  ADD KEY `fk_ldpx_kho` (`maKho`),
  ADD KEY `fk_ldpx_nv` (`nguoiDieuPhoi`);

--
-- Chỉ mục cho bảng `longuyenlieu`
--
ALTER TABLE `longuyenlieu`
  ADD PRIMARY KEY (`maLoNL`),
  ADD KEY `fk_lonl_nl` (`maNL`),
  ADD KEY `fk_lonl_ncc` (`maNCC`);

--
-- Chỉ mục cho bảng `lothanhpham`
--
ALTER TABLE `lothanhpham`
  ADD PRIMARY KEY (`maLoTP`),
  ADD KEY `fk_lotp_tp` (`maTP`),
  ADD KEY `fk_lotp_khsx` (`maKeHoach`);

--
-- Chỉ mục cho bảng `nguyenlieu`
--
ALTER TABLE `nguyenlieu`
  ADD PRIMARY KEY (`maNL`),
  ADD UNIQUE KEY `uq_nl_ten` (`tenNL`);

--
-- Chỉ mục cho bảng `nhacungcap`
--
ALTER TABLE `nhacungcap`
  ADD PRIMARY KEY (`maNCC`);

--
-- Chỉ mục cho bảng `nhanvien`
--
ALTER TABLE `nhanvien`
  ADD PRIMARY KEY (`maNV`),
  ADD UNIQUE KEY `uq_nv_sdt` (`soDienThoai`),
  ADD UNIQUE KEY `uq_nv_email` (`email`),
  ADD KEY `fk_nv_kho` (`maKho`);

--
-- Chỉ mục cho bảng `nhomthanhpham`
--
ALTER TABLE `nhomthanhpham`
  ADD PRIMARY KEY (`maNhom`),
  ADD UNIQUE KEY `uq_ntp_ten` (`tenNhom`);

--
-- Chỉ mục cho bảng `phancongkiemke`
--
ALTER TABLE `phancongkiemke`
  ADD PRIMARY KEY (`maDotKiemKe`,`maNV`),
  ADD KEY `fk_pckk_nv` (`maNV`);

--
-- Chỉ mục cho bảng `phanquyen`
--
ALTER TABLE `phanquyen`
  ADD PRIMARY KEY (`maVaiTro`,`maChucNang`),
  ADD KEY `fk_pq_cn` (`maChucNang`);

--
-- Chỉ mục cho bảng `phieunhapkho`
--
ALTER TABLE `phieunhapkho`
  ADD PRIMARY KEY (`maPNK`),
  ADD KEY `fk_pnk_ldpn` (`maLenhDieuPhoi`),
  ADD KEY `fk_pnk_nv` (`nguoiLap`);

--
-- Chỉ mục cho bảng `phieupheduyet`
--
ALTER TABLE `phieupheduyet`
  ADD PRIMARY KEY (`maPheDuyet`),
  ADD KEY `fk_ppd_xlcl` (`maBienBanXuLy`),
  ADD KEY `fk_ppd_dnth` (`maDeNghi`),
  ADD KEY `fk_ppd_bbhh` (`maBienBanHangHong`),
  ADD KEY `fk_ppd_ycbs` (`maYeuCauBoSung`),
  ADD KEY `fk_ppd_nv` (`nguoiPheDuyet`);

--
-- Chỉ mục cho bảng `phieuxuatkho`
--
ALTER TABLE `phieuxuatkho`
  ADD PRIMARY KEY (`maPXK`),
  ADD KEY `fk_pxk_lenh` (`maLenh`),
  ADD KEY `fk_pxk_kho` (`maKho`),
  ADD KEY `fk_pxk_nv` (`nguoiLap`);

--
-- Chỉ mục cho bảng `phieuxuattieuhuy`
--
ALTER TABLE `phieuxuattieuhuy`
  ADD PRIMARY KEY (`maPhieuXuatTH`),
  ADD UNIQUE KEY `uq_pxth_dn` (`maDeNghi`),
  ADD KEY `fk_pxth_nv` (`nguoiLap`);

--
-- Chỉ mục cho bảng `phieuyeucaunhap`
--
ALTER TABLE `phieuyeucaunhap`
  ADD PRIMARY KEY (`maPhieuYeuCau`),
  ADD KEY `fk_pycn_ncc` (`maNCC`),
  ADD KEY `fk_pycn_khsx` (`maKeHoach`);

--
-- Chỉ mục cho bảng `phieuyeucauxuat`
--
ALTER TABLE `phieuyeucauxuat`
  ADD PRIMARY KEY (`maPhieuYeuCau`),
  ADD KEY `fk_pycx_khsx` (`maKeHoach`);

--
-- Chỉ mục cho bảng `taikhoan`
--
ALTER TABLE `taikhoan`
  ADD PRIMARY KEY (`maTaiKhoan`),
  ADD UNIQUE KEY `uq_tk_nv` (`maNV`),
  ADD UNIQUE KEY `uq_tk_user` (`tenDangNhap`),
  ADD KEY `fk_tk_vt` (`maVaiTro`);

--
-- Chỉ mục cho bảng `thanhpham`
--
ALTER TABLE `thanhpham`
  ADD PRIMARY KEY (`maTP`),
  ADD UNIQUE KEY `uq_tp_ten` (`tenTP`),
  ADD KEY `fk_tp_nhom` (`maNhom`);

--
-- Chỉ mục cho bảng `tieuchikiemdinh`
--
ALTER TABLE `tieuchikiemdinh`
  ADD PRIMARY KEY (`maTieuChi`),
  ADD KEY `fk_tckd_nl` (`maNL`),
  ADD KEY `fk_tckd_tp` (`maTP`);

--
-- Chỉ mục cho bảng `tonkho`
--
ALTER TABLE `tonkho`
  ADD PRIMARY KEY (`maTonKho`),
  ADD UNIQUE KEY `uq_tk_lonl_vt` (`maLoNL`,`maViTri`),
  ADD UNIQUE KEY `uq_tk_lotp_vt` (`maLoTP`,`maViTri`),
  ADD KEY `fk_tk_vitri` (`maViTri`);

--
-- Chỉ mục cho bảng `vaitro`
--
ALTER TABLE `vaitro`
  ADD PRIMARY KEY (`maVaiTro`),
  ADD UNIQUE KEY `uq_vaitro_ten` (`tenVaiTro`);

--
-- Chỉ mục cho bảng `vitrikho`
--
ALTER TABLE `vitrikho`
  ADD PRIMARY KEY (`maViTri`),
  ADD KEY `fk_vtk_kho` (`maKho`);

--
-- Chỉ mục cho bảng `yeucauxuatbosung`
--
ALTER TABLE `yeucauxuatbosung`
  ADD PRIMARY KEY (`maYeuCau`),
  ADD KEY `fk_ycbs_pxk` (`maPXKGoc`),
  ADD KEY `fk_ycbs_nv` (`nguoiYeuCau`);

-- --------------------------------------------------------

--
-- Cấu trúc cho view `vw_hosochopheduyet`
--
DROP TABLE IF EXISTS `vw_hosochopheduyet`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `vw_hosochopheduyet`  AS SELECT 'Xử lý chênh lệch' AS `loaiHoSo`, `bb`.`maBienBanXuLy` AS `maHoSo`, `bb`.`ngayXuLy` AS `ngayLap`, `bb`.`nguoiLap` AS `maNguoiLap`, `nv`.`hoTen` AS `hoTenNguoiLap`, `bb`.`lanTrinh` AS `lanTrinh`, `bb`.`nguyenNhan` AS `noiDung`, cast(NULL as decimal(12,2)) AS `soLuongDeNghi` FROM (`bienbanxulychenhlech` `bb` join `nhanvien` `nv` on(`bb`.`nguoiLap` = `nv`.`maNV`)) WHERE `bb`.`trangThai` = 'Chờ duyệt'union all select 'Đề nghị tiêu hủy' AS `loaiHoSo`,`dn`.`maDeNghi` AS `maHoSo`,`dn`.`ngayDeNghi` AS `ngayLap`,`dn`.`nguoiDeNghi` AS `maNguoiLap`,`nv`.`hoTen` AS `hoTenNguoiLap`,`dn`.`lanTrinh` AS `lanTrinh`,`dn`.`lyDo` AS `noiDung`,`dn`.`soLuong` AS `soLuongDeNghi` from (`denghitieuhuy` `dn` join `nhanvien` `nv` on(`dn`.`nguoiDeNghi` = `nv`.`maNV`)) where `dn`.`trangThai` = 'Chờ duyệt' union all select 'Xử lý hàng hỏng' AS `loaiHoSo`,`hh`.`maBienBan` AS `maHoSo`,`hh`.`ngayLap` AS `ngayLap`,`hh`.`nguoiLap` AS `maNguoiLap`,`nv`.`hoTen` AS `hoTenNguoiLap`,1 AS `lanTrinh`,`hh`.`lyDo` AS `noiDung`,`hh`.`soLuongXuLy` AS `soLuongDeNghi` from (`bienbanxulyhanghong` `hh` join `nhanvien` `nv` on(`hh`.`nguoiLap` = `nv`.`maNV`)) where `hh`.`trangThai` = 'Chờ duyệt' union all select 'Xuất bổ sung' AS `loaiHoSo`,`bs`.`maYeuCau` AS `maHoSo`,cast(`bs`.`ngayYeuCau` as datetime) AS `ngayLap`,`bs`.`nguoiYeuCau` AS `maNguoiLap`,`nv`.`hoTen` AS `hoTenNguoiLap`,1 AS `lanTrinh`,`bs`.`lyDoYeuCau` AS `noiDung`,`bs`.`soLuongXuatBoSung` AS `soLuongDeNghi` from (`yeucauxuatbosung` `bs` join `nhanvien` `nv` on(`bs`.`nguoiYeuCau` = `nv`.`maNV`)) where `bs`.`trangThai` = 'Chờ duyệt'  ;

-- --------------------------------------------------------

--
-- Cấu trúc cho view `vw_ketquakiemdinhchitiet`
--
DROP TABLE IF EXISTS `vw_ketquakiemdinhchitiet`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `vw_ketquakiemdinhchitiet`  AS SELECT `bb`.`maBienBan` AS `maBienBan`, `bb`.`loaiKiemDinh` AS `loaiKiemDinh`, coalesce(`bb`.`maLoNL`,`bb`.`maLoTP`) AS `maLo`, `bb`.`ngayKiemDinh` AS `ngayKiemDinh`, `ct`.`maTieuChi` AS `maTieuChi`, `tc`.`tenTieuChi` AS `tenTieuChiChot`, `tc`.`quyChuan` AS `quyChuanChot`, `ct`.`giaTriDoThucTe` AS `giaTriDoThucTe`, `ct`.`danhGia` AS `ketQuaTieuChi`, `bb`.`ketQuaTongThe` AS `ketQuaTongThe`, `bb`.`trangThaiBienBan` AS `trangThaiBienBan` FROM ((`bienbankiemdinh` `bb` join `chitietkiemdinh` `ct` on(`bb`.`maBienBan` = `ct`.`maBienBan`)) join `tieuchikiemdinh` `tc` on(`ct`.`maTieuChi` = `tc`.`maTieuChi`)) ;

-- --------------------------------------------------------

--
-- Cấu trúc cho view `vw_lichsupheduyet`
--
DROP TABLE IF EXISTS `vw_lichsupheduyet`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `vw_lichsupheduyet`  AS SELECT `pd`.`maPheDuyet` AS `maPheDuyet`, `pd`.`loaiPheDuyet` AS `loaiPheDuyet`, coalesce(`pd`.`maBienBanXuLy`,`pd`.`maDeNghi`,`pd`.`maBienBanHangHong`,`pd`.`maYeuCauBoSung`) AS `maHoSo`, `pd`.`lanTrinh` AS `lanTrinh`, `pd`.`ngayPheDuyet` AS `ngayPheDuyet`, `pd`.`nguoiPheDuyet` AS `nguoiPheDuyet`, `nv`.`hoTen` AS `hoTenNguoiDuyet`, `pd`.`ketQua` AS `ketQua`, `pd`.`lyDoTuChoi` AS `lyDoTuChoi` FROM (`phieupheduyet` `pd` join `nhanvien` `nv` on(`pd`.`nguoiPheDuyet` = `nv`.`maNV`)) ;

-- --------------------------------------------------------

--
-- Cấu trúc cho view `v_baocaochenhlechnhapkho`
--
DROP TABLE IF EXISTS `v_baocaochenhlechnhapkho`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_baocaochenhlechnhapkho`  AS SELECT `pnk`.`maPNK` AS `maPNK`, `pnk`.`ngayNhapThucTe` AS `ngayNhapThucTe`, `pnk`.`maLenhDieuPhoi` AS `maLenhDieuPhoi`, `k`.`tenKho` AS `tenKho`, `ld`.`maLoTP` AS `maLo`, `tp`.`tenTP` AS `tenTP`, `ld`.`soLuongPhanBo` AS `soLuongPhanBo`, `pnk`.`slThucNhap` AS `slThucNhap`, `pnk`.`soLuongChenhLech` AS `soLuongChenhLech`, `pnk`.`lyDoChenhLech` AS `lyDoChenhLech`, `nv`.`hoTen` AS `nguoiLap` FROM (((((`phieunhapkho` `pnk` join `lenhdieuphoinhap` `ld` on(`pnk`.`maLenhDieuPhoi` = `ld`.`maLenhDieuPhoi`)) join `kho` `k` on(`ld`.`maKhoTiepNhan` = `k`.`maKho`)) join `lothanhpham` `lo` on(`ld`.`maLoTP` = `lo`.`maLoTP`)) join `thanhpham` `tp` on(`lo`.`maTP` = `tp`.`maTP`)) join `nhanvien` `nv` on(`pnk`.`nguoiLap` = `nv`.`maNV`)) WHERE `ld`.`maLoTP` is not null AND `pnk`.`trangThai` = 'Hoàn tất' ;

-- --------------------------------------------------------

--
-- Cấu trúc cho view `v_baocaochenhlechnhapkhonguyenlieu`
--
DROP TABLE IF EXISTS `v_baocaochenhlechnhapkhonguyenlieu`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_baocaochenhlechnhapkhonguyenlieu`  AS SELECT `pnk`.`maPNK` AS `maPNK`, `pnk`.`ngayNhapThucTe` AS `ngayNhapThucTe`, `pnk`.`maLenhDieuPhoi` AS `maLenhDieuPhoi`, `k`.`tenKho` AS `tenKho`, `ld`.`maLoNL` AS `maLo`, `nl`.`tenNL` AS `tenNL`, `ld`.`soLuongPhanBo` AS `soLuongPhanBo`, `pnk`.`slThucNhap` AS `slThucNhap`, `pnk`.`soLuongChenhLech` AS `soLuongChenhLech`, `pnk`.`lyDoChenhLech` AS `lyDoChenhLech`, `nv`.`hoTen` AS `nguoiLap` FROM (((((`phieunhapkho` `pnk` join `lenhdieuphoinhap` `ld` on(`pnk`.`maLenhDieuPhoi` = `ld`.`maLenhDieuPhoi`)) join `kho` `k` on(`ld`.`maKhoTiepNhan` = `k`.`maKho`)) join `longuyenlieu` `lo` on(`ld`.`maLoNL` = `lo`.`maLoNL`)) join `nguyenlieu` `nl` on(`lo`.`maNL` = `nl`.`maNL`)) join `nhanvien` `nv` on(`pnk`.`nguoiLap` = `nv`.`maNV`)) WHERE `ld`.`maLoNL` is not null AND `pnk`.`trangThai` = 'Hoàn tất' ;

-- --------------------------------------------------------

--
-- Cấu trúc cho view `v_goiyxuatkhofefo`
--
DROP TABLE IF EXISTS `v_goiyxuatkhofefo`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_goiyxuatkhofefo`  AS SELECT `t`.`maMatHang` AS `maMatHang`, `t`.`tenMatHang` AS `tenMatHang`, `t`.`loaiMatHang` AS `loaiMatHang`, `t`.`maLo` AS `maLo`, `t`.`hanSuDung` AS `hanSuDung`, to_days(`t`.`hanSuDung`) - to_days(curdate()) AS `soNgayConLai`, `t`.`maKho` AS `maKho`, `t`.`tenKho` AS `tenKho`, `t`.`maViTri` AS `maViTri`, `t`.`slTon` AS `slTon`, `t`.`slDaGiuCho` AS `slDaGiuCho`, `t`.`slTon`- `t`.`slDaGiuCho` AS `slKhaDung`, row_number() over ( partition by `t`.`loaiMatHang`,`t`.`maMatHang`,`t`.`maKho` order by `t`.`hanSuDung`,`t`.`ngaySanXuat`,`t`.`maLo`,`t`.`maViTri`) AS `thuTuFEFO` FROM (select `nl`.`maNL` AS `maMatHang`,`nl`.`tenNL` AS `tenMatHang`,'Nguyên liệu' AS `loaiMatHang`,`lo`.`maLoNL` AS `maLo`,`lo`.`ngaySanXuat` AS `ngaySanXuat`,`lo`.`hanSuDung` AS `hanSuDung`,`k`.`maKho` AS `maKho`,`k`.`tenKho` AS `tenKho`,`tk`.`maViTri` AS `maViTri`,`tk`.`slTon` AS `slTon`,`tk`.`soLuongTamGiu` AS `slDaGiuCho` from ((((`tonkho` `tk` join `longuyenlieu` `lo` on(`tk`.`maLoNL` = `lo`.`maLoNL`)) join `nguyenlieu` `nl` on(`lo`.`maNL` = `nl`.`maNL`)) join `vitrikho` `vt` on(`tk`.`maViTri` = `vt`.`maViTri`)) join `kho` `k` on(`vt`.`maKho` = `k`.`maKho`)) where `tk`.`maLoNL` is not null and `lo`.`trangThaiKiemDinh` = 'Đạt' and `lo`.`trangThai` in ('Đã lưu kho','Đang xuất kho') and `lo`.`hanSuDung` >= curdate() and `k`.`trangThai` = 'Hoạt động' and `tk`.`trangThai` <> 'Chờ hủy' and `tk`.`slTon` - `tk`.`soLuongTamGiu` > 0 union all select `tp`.`maTP` AS `maMatHang`,`tp`.`tenTP` AS `tenMatHang`,'Thành phẩm' AS `loaiMatHang`,`lo`.`maLoTP` AS `maLo`,`lo`.`ngaySanXuat` AS `ngaySanXuat`,`lo`.`hanSuDung` AS `hanSuDung`,`k`.`maKho` AS `maKho`,`k`.`tenKho` AS `tenKho`,`tk`.`maViTri` AS `maViTri`,`tk`.`slTon` AS `slTon`,`tk`.`soLuongTamGiu` AS `slDaGiuCho` from ((((`tonkho` `tk` join `lothanhpham` `lo` on(`tk`.`maLoTP` = `lo`.`maLoTP`)) join `thanhpham` `tp` on(`lo`.`maTP` = `tp`.`maTP`)) join `vitrikho` `vt` on(`tk`.`maViTri` = `vt`.`maViTri`)) join `kho` `k` on(`vt`.`maKho` = `k`.`maKho`)) where `tk`.`maLoTP` is not null and `lo`.`trangThaiKiemDinh` = 'Đạt' and `lo`.`trangThai` in ('Đã lưu kho','Đang xuất kho') and `lo`.`hanSuDung` >= curdate() and `k`.`trangThai` = 'Hoạt động' and `tk`.`trangThai` <> 'Chờ hủy' and `tk`.`slTon` - `tk`.`soLuongTamGiu` > 0) AS `t` ;

-- --------------------------------------------------------

--
-- Cấu trúc cho view `v_nguyenlieutonkhocanhan`
--
DROP TABLE IF EXISTS `v_nguyenlieutonkhocanhan`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_nguyenlieutonkhocanhan`  AS SELECT `lo`.`maLoNL` AS `maLoNL`, `nl`.`maNL` AS `maNL`, `nl`.`tenNL` AS `tenNL`, `k`.`tenKho` AS `tenKho`, `tk`.`maViTri` AS `maViTri`, `tk`.`slTon` AS `slTon`, `lo`.`ngaySanXuat` AS `ngaySanXuat`, `lo`.`hanSuDung` AS `hanSuDung`, to_days(`lo`.`hanSuDung`) - to_days(curdate()) AS `soNgayConLai`, CASE WHEN to_days(`lo`.`hanSuDung`) - to_days(curdate()) < 15 THEN 'Khẩn cấp' WHEN to_days(`lo`.`hanSuDung`) - to_days(curdate()) <= 30 THEN 'Cận hạn' ELSE 'An toàn' END AS `mucDoCanhBao` FROM ((((`tonkho` `tk` join `longuyenlieu` `lo` on(`tk`.`maLoNL` = `lo`.`maLoNL`)) join `nguyenlieu` `nl` on(`lo`.`maNL` = `nl`.`maNL`)) join `vitrikho` `vt` on(`tk`.`maViTri` = `vt`.`maViTri`)) join `kho` `k` on(`vt`.`maKho` = `k`.`maKho`)) WHERE `tk`.`maLoNL` is not null AND `tk`.`slTon` > 0 ;

-- --------------------------------------------------------

--
-- Cấu trúc cho view `v_thanhphamtonkhocanhan`
--
DROP TABLE IF EXISTS `v_thanhphamtonkhocanhan`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_thanhphamtonkhocanhan`  AS SELECT `lo`.`maLoTP` AS `maLoTP`, `tp`.`maTP` AS `maTP`, `tp`.`tenTP` AS `tenTP`, `k`.`tenKho` AS `tenKho`, `tk`.`maViTri` AS `maViTri`, `tk`.`slTon` AS `slTon`, `lo`.`ngaySanXuat` AS `ngaySanXuat`, `lo`.`hanSuDung` AS `hanSuDung`, to_days(`lo`.`hanSuDung`) - to_days(curdate()) AS `soNgayConLai`, CASE WHEN to_days(`lo`.`hanSuDung`) - to_days(curdate()) < 15 THEN 'Khẩn cấp' WHEN to_days(`lo`.`hanSuDung`) - to_days(curdate()) <= 30 THEN 'Cận hạn' ELSE 'An toàn' END AS `mucDoCanhBao` FROM ((((`tonkho` `tk` join `lothanhpham` `lo` on(`tk`.`maLoTP` = `lo`.`maLoTP`)) join `thanhpham` `tp` on(`lo`.`maTP` = `tp`.`maTP`)) join `vitrikho` `vt` on(`tk`.`maViTri` = `vt`.`maViTri`)) join `kho` `k` on(`vt`.`maKho` = `k`.`maKho`)) WHERE `tk`.`maLoTP` is not null AND `tk`.`slTon` > 0 ;

-- --------------------------------------------------------

--
-- Cấu trúc cho view `v_tinhtrangsucchuakekho`
--
DROP TABLE IF EXISTS `v_tinhtrangsucchuakekho`;

CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `v_tinhtrangsucchuakekho`  AS SELECT `k`.`maKho` AS `maKho`, `k`.`tenKho` AS `tenKho`, `vt`.`maViTri` AS `maViTri`, `vt`.`day` AS `day`, `vt`.`ke` AS `ke`, `vt`.`tang` AS `tang`, `vt`.`sucChuaKhaDung` AS `sucChuaKhaDung`, count(case when `tk`.`slTon` > 0 then 1 end) AS `soLoDangChua`, coalesce(sum(`tk`.`slTon`),0.00) AS `tongSoLuongTon`, `vt`.`trangThaiSuDung` AS `trangThaiSuDung`, `vt`.`trangThaiChuaHang` AS `trangThaiChuaHang` FROM ((`vitrikho` `vt` join `kho` `k` on(`vt`.`maKho` = `k`.`maKho`)) left join `tonkho` `tk` on(`vt`.`maViTri` = `tk`.`maViTri`)) GROUP BY `k`.`maKho`, `k`.`tenKho`, `vt`.`maViTri`, `vt`.`day`, `vt`.`ke`, `vt`.`tang`, `vt`.`sucChuaKhaDung`, `vt`.`trangThaiSuDung`, `vt`.`trangThaiChuaHang` ;

--
-- Ràng buộc đối với các bảng kết xuất
--

--
-- Ràng buộc cho bảng `bienbankiemdinh`
--
ALTER TABLE `bienbankiemdinh`
  ADD CONSTRAINT `fk_bbkd_lonl` FOREIGN KEY (`maLoNL`) REFERENCES `longuyenlieu` (`maLoNL`),
  ADD CONSTRAINT `fk_bbkd_lotp` FOREIGN KEY (`maLoTP`) REFERENCES `lothanhpham` (`maLoTP`),
  ADD CONSTRAINT `fk_bbkd_nv` FOREIGN KEY (`nguoiKiemDinh`) REFERENCES `nhanvien` (`maNV`);

--
-- Ràng buộc cho bảng `bienbankiemke`
--
ALTER TABLE `bienbankiemke`
  ADD CONSTRAINT `fk_bbkk_dot` FOREIGN KEY (`maDotKiemKe`) REFERENCES `dotkiemke` (`maDotKiemKe`),
  ADD CONSTRAINT `fk_bbkk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`),
  ADD CONSTRAINT `fk_bbkk_nv` FOREIGN KEY (`nguoiKiemKe`) REFERENCES `nhanvien` (`maNV`);

--
-- Ràng buộc cho bảng `bienbanthieuhang`
--
ALTER TABLE `bienbanthieuhang`
  ADD CONSTRAINT `fk_bbth_nv` FOREIGN KEY (`nguoiLap`) REFERENCES `nhanvien` (`maNV`),
  ADD CONSTRAINT `fk_bbth_pxk` FOREIGN KEY (`maPXK`) REFERENCES `phieuxuatkho` (`maPXK`);

--
-- Ràng buộc cho bảng `bienbanxulychenhlech`
--
ALTER TABLE `bienbanxulychenhlech`
  ADD CONSTRAINT `fk_bbxlcl_bbkk` FOREIGN KEY (`maBienBan`) REFERENCES `bienbankiemke` (`maBienBan`),
  ADD CONSTRAINT `fk_bbxlcl_nv` FOREIGN KEY (`nguoiLap`) REFERENCES `nhanvien` (`maNV`);

--
-- Ràng buộc cho bảng `bienbanxulyhanghong`
--
ALTER TABLE `bienbanxulyhanghong`
  ADD CONSTRAINT `fk_bbhh_nv` FOREIGN KEY (`nguoiLap`) REFERENCES `nhanvien` (`maNV`),
  ADD CONSTRAINT `fk_bbhh_pxk` FOREIGN KEY (`maPXK`) REFERENCES `phieuxuatkho` (`maPXK`);

--
-- Ràng buộc cho bảng `chitietdieuphoixuat`
--
ALTER TABLE `chitietdieuphoixuat`
  ADD CONSTRAINT `fk_ctdpx_lenh` FOREIGN KEY (`maLenh`) REFERENCES `lenhdieuphoixuat` (`maLenh`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ctdpx_lonl` FOREIGN KEY (`maLoNL`) REFERENCES `longuyenlieu` (`maLoNL`),
  ADD CONSTRAINT `fk_ctdpx_lotp` FOREIGN KEY (`maLoTP`) REFERENCES `lothanhpham` (`maLoTP`),
  ADD CONSTRAINT `fk_ctdpx_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vitrikho` (`maViTri`);

--
-- Ràng buộc cho bảng `chitietkiemdinh`
--
ALTER TABLE `chitietkiemdinh`
  ADD CONSTRAINT `fk_ctkd_bb` FOREIGN KEY (`maBienBan`) REFERENCES `bienbankiemdinh` (`maBienBan`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ctkd_tc` FOREIGN KEY (`maTieuChi`) REFERENCES `tieuchikiemdinh` (`maTieuChi`);

--
-- Ràng buộc cho bảng `chitietkiemke`
--
ALTER TABLE `chitietkiemke`
  ADD CONSTRAINT `fk_ctkk_bb` FOREIGN KEY (`maBienBan`) REFERENCES `bienbankiemke` (`maBienBan`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ctkk_lonl` FOREIGN KEY (`maLoNL`) REFERENCES `longuyenlieu` (`maLoNL`),
  ADD CONSTRAINT `fk_ctkk_lotp` FOREIGN KEY (`maLoTP`) REFERENCES `lothanhpham` (`maLoTP`),
  ADD CONSTRAINT `fk_ctkk_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vitrikho` (`maViTri`);

--
-- Ràng buộc cho bảng `chitietphieunhap`
--
ALTER TABLE `chitietphieunhap`
  ADD CONSTRAINT `fk_ctpn_pnk` FOREIGN KEY (`maPNK`) REFERENCES `phieunhapkho` (`maPNK`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ctpn_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vitrikho` (`maViTri`);

--
-- Ràng buộc cho bảng `chitietphieuxuat`
--
ALTER TABLE `chitietphieuxuat`
  ADD CONSTRAINT `fk_ctpx_lonl` FOREIGN KEY (`maLoNL`) REFERENCES `longuyenlieu` (`maLoNL`),
  ADD CONSTRAINT `fk_ctpx_lotp` FOREIGN KEY (`maLoTP`) REFERENCES `lothanhpham` (`maLoTP`),
  ADD CONSTRAINT `fk_ctpx_pxk` FOREIGN KEY (`maPXK`) REFERENCES `phieuxuatkho` (`maPXK`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ctpx_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vitrikho` (`maViTri`);

--
-- Ràng buộc cho bảng `chitietphieuxuattieuhuy`
--
ALTER TABLE `chitietphieuxuattieuhuy`
  ADD CONSTRAINT `fk_ctth_lonl` FOREIGN KEY (`maLoNL`) REFERENCES `longuyenlieu` (`maLoNL`),
  ADD CONSTRAINT `fk_ctth_lotp` FOREIGN KEY (`maLoTP`) REFERENCES `lothanhpham` (`maLoTP`),
  ADD CONSTRAINT `fk_ctth_pxth` FOREIGN KEY (`maPhieuXuatTH`) REFERENCES `phieuxuattieuhuy` (`maPhieuXuatTH`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ctth_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vitrikho` (`maViTri`);

--
-- Ràng buộc cho bảng `chitietxulychenhlech`
--
ALTER TABLE `chitietxulychenhlech`
  ADD CONSTRAINT `fk_ctxlcl_bb` FOREIGN KEY (`maBienBanXuLy`) REFERENCES `bienbanxulychenhlech` (`maBienBanXuLy`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ctxlcl_tk` FOREIGN KEY (`maTonKho`) REFERENCES `tonkho` (`maTonKho`);

--
-- Ràng buộc cho bảng `chitietxulyhanghong`
--
ALTER TABLE `chitietxulyhanghong`
  ADD CONSTRAINT `fk_cthh_bb` FOREIGN KEY (`maBienBan`) REFERENCES `bienbanxulyhanghong` (`maBienBan`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_cthh_lonl` FOREIGN KEY (`maLoNL`) REFERENCES `longuyenlieu` (`maLoNL`),
  ADD CONSTRAINT `fk_cthh_lotp` FOREIGN KEY (`maLoTP`) REFERENCES `lothanhpham` (`maLoTP`),
  ADD CONSTRAINT `fk_cthh_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vitrikho` (`maViTri`);

--
-- Ràng buộc cho bảng `chitietyeucaunhap`
--
ALTER TABLE `chitietyeucaunhap`
  ADD CONSTRAINT `fk_ctycn_nl` FOREIGN KEY (`maNL`) REFERENCES `nguyenlieu` (`maNL`),
  ADD CONSTRAINT `fk_ctycn_phieu` FOREIGN KEY (`maPhieuYeuCau`) REFERENCES `phieuyeucaunhap` (`maPhieuYeuCau`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ctycn_tp` FOREIGN KEY (`maTP`) REFERENCES `thanhpham` (`maTP`);

--
-- Ràng buộc cho bảng `chitietyeucauxuat`
--
ALTER TABLE `chitietyeucauxuat`
  ADD CONSTRAINT `fk_ctycx_nl` FOREIGN KEY (`maNL`) REFERENCES `nguyenlieu` (`maNL`),
  ADD CONSTRAINT `fk_ctycx_phieu` FOREIGN KEY (`maPhieuYeuCau`) REFERENCES `phieuyeucauxuat` (`maPhieuYeuCau`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ctycx_tp` FOREIGN KEY (`maTP`) REFERENCES `thanhpham` (`maTP`);

--
-- Ràng buộc cho bảng `denghitieuhuy`
--
ALTER TABLE `denghitieuhuy`
  ADD CONSTRAINT `fk_dnth_nv` FOREIGN KEY (`nguoiDeNghi`) REFERENCES `nhanvien` (`maNV`),
  ADD CONSTRAINT `fk_dnth_tk` FOREIGN KEY (`maTonKho`) REFERENCES `tonkho` (`maTonKho`),
  ADD CONSTRAINT `fk_dnth_xlcl` FOREIGN KEY (`maBienBanXuLy`) REFERENCES `bienbanxulychenhlech` (`maBienBanXuLy`);

--
-- Ràng buộc cho bảng `dotkiemke`
--
ALTER TABLE `dotkiemke`
  ADD CONSTRAINT `fk_dkk_nv` FOREIGN KEY (`nguoiBanHanh`) REFERENCES `nhanvien` (`maNV`);

--
-- Ràng buộc cho bảng `lenhdieuphoinhap`
--
ALTER TABLE `lenhdieuphoinhap`
  ADD CONSTRAINT `fk_ldpn_kho` FOREIGN KEY (`maKhoTiepNhan`) REFERENCES `kho` (`maKho`),
  ADD CONSTRAINT `fk_ldpn_lonl` FOREIGN KEY (`maLoNL`) REFERENCES `longuyenlieu` (`maLoNL`),
  ADD CONSTRAINT `fk_ldpn_lotp` FOREIGN KEY (`maLoTP`) REFERENCES `lothanhpham` (`maLoTP`),
  ADD CONSTRAINT `fk_ldpn_nv` FOREIGN KEY (`nguoiDieuPhoi`) REFERENCES `nhanvien` (`maNV`),
  ADD CONSTRAINT `fk_ldpn_pycn` FOREIGN KEY (`maPhieuYeuCau`) REFERENCES `phieuyeucaunhap` (`maPhieuYeuCau`);

--
-- Ràng buộc cho bảng `lenhdieuphoixuat`
--
ALTER TABLE `lenhdieuphoixuat`
  ADD CONSTRAINT `fk_ldpx_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`),
  ADD CONSTRAINT `fk_ldpx_nv` FOREIGN KEY (`nguoiDieuPhoi`) REFERENCES `nhanvien` (`maNV`),
  ADD CONSTRAINT `fk_ldpx_pycx` FOREIGN KEY (`maPhieuYeuCau`) REFERENCES `phieuyeucauxuat` (`maPhieuYeuCau`);

--
-- Ràng buộc cho bảng `longuyenlieu`
--
ALTER TABLE `longuyenlieu`
  ADD CONSTRAINT `fk_lonl_ncc` FOREIGN KEY (`maNCC`) REFERENCES `nhacungcap` (`maNCC`),
  ADD CONSTRAINT `fk_lonl_nl` FOREIGN KEY (`maNL`) REFERENCES `nguyenlieu` (`maNL`);

--
-- Ràng buộc cho bảng `lothanhpham`
--
ALTER TABLE `lothanhpham`
  ADD CONSTRAINT `fk_lotp_khsx` FOREIGN KEY (`maKeHoach`) REFERENCES `kehoachsanxuat` (`maKeHoach`),
  ADD CONSTRAINT `fk_lotp_tp` FOREIGN KEY (`maTP`) REFERENCES `thanhpham` (`maTP`);

--
-- Ràng buộc cho bảng `nhanvien`
--
ALTER TABLE `nhanvien`
  ADD CONSTRAINT `fk_nv_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`);

--
-- Ràng buộc cho bảng `phancongkiemke`
--
ALTER TABLE `phancongkiemke`
  ADD CONSTRAINT `fk_pckk_dot` FOREIGN KEY (`maDotKiemKe`) REFERENCES `dotkiemke` (`maDotKiemKe`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pckk_nv` FOREIGN KEY (`maNV`) REFERENCES `nhanvien` (`maNV`);

--
-- Ràng buộc cho bảng `phanquyen`
--
ALTER TABLE `phanquyen`
  ADD CONSTRAINT `fk_pq_cn` FOREIGN KEY (`maChucNang`) REFERENCES `chucnang` (`maChucNang`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pq_vt` FOREIGN KEY (`maVaiTro`) REFERENCES `vaitro` (`maVaiTro`) ON DELETE CASCADE;

--
-- Ràng buộc cho bảng `phieunhapkho`
--
ALTER TABLE `phieunhapkho`
  ADD CONSTRAINT `fk_pnk_ldpn` FOREIGN KEY (`maLenhDieuPhoi`) REFERENCES `lenhdieuphoinhap` (`maLenhDieuPhoi`),
  ADD CONSTRAINT `fk_pnk_nv` FOREIGN KEY (`nguoiLap`) REFERENCES `nhanvien` (`maNV`);

--
-- Ràng buộc cho bảng `phieupheduyet`
--
ALTER TABLE `phieupheduyet`
  ADD CONSTRAINT `fk_ppd_bbhh` FOREIGN KEY (`maBienBanHangHong`) REFERENCES `bienbanxulyhanghong` (`maBienBan`),
  ADD CONSTRAINT `fk_ppd_dnth` FOREIGN KEY (`maDeNghi`) REFERENCES `denghitieuhuy` (`maDeNghi`),
  ADD CONSTRAINT `fk_ppd_nv` FOREIGN KEY (`nguoiPheDuyet`) REFERENCES `nhanvien` (`maNV`),
  ADD CONSTRAINT `fk_ppd_xlcl` FOREIGN KEY (`maBienBanXuLy`) REFERENCES `bienbanxulychenhlech` (`maBienBanXuLy`),
  ADD CONSTRAINT `fk_ppd_ycbs` FOREIGN KEY (`maYeuCauBoSung`) REFERENCES `yeucauxuatbosung` (`maYeuCau`);

--
-- Ràng buộc cho bảng `phieuxuatkho`
--
ALTER TABLE `phieuxuatkho`
  ADD CONSTRAINT `fk_pxk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`),
  ADD CONSTRAINT `fk_pxk_lenh` FOREIGN KEY (`maLenh`) REFERENCES `lenhdieuphoixuat` (`maLenh`),
  ADD CONSTRAINT `fk_pxk_nv` FOREIGN KEY (`nguoiLap`) REFERENCES `nhanvien` (`maNV`);

--
-- Ràng buộc cho bảng `phieuxuattieuhuy`
--
ALTER TABLE `phieuxuattieuhuy`
  ADD CONSTRAINT `fk_pxth_dn` FOREIGN KEY (`maDeNghi`) REFERENCES `denghitieuhuy` (`maDeNghi`),
  ADD CONSTRAINT `fk_pxth_nv` FOREIGN KEY (`nguoiLap`) REFERENCES `nhanvien` (`maNV`);

--
-- Ràng buộc cho bảng `phieuyeucaunhap`
--
ALTER TABLE `phieuyeucaunhap`
  ADD CONSTRAINT `fk_pycn_khsx` FOREIGN KEY (`maKeHoach`) REFERENCES `kehoachsanxuat` (`maKeHoach`),
  ADD CONSTRAINT `fk_pycn_ncc` FOREIGN KEY (`maNCC`) REFERENCES `nhacungcap` (`maNCC`);

--
-- Ràng buộc cho bảng `phieuyeucauxuat`
--
ALTER TABLE `phieuyeucauxuat`
  ADD CONSTRAINT `fk_pycx_khsx` FOREIGN KEY (`maKeHoach`) REFERENCES `kehoachsanxuat` (`maKeHoach`);

--
-- Ràng buộc cho bảng `taikhoan`
--
ALTER TABLE `taikhoan`
  ADD CONSTRAINT `fk_tk_nv` FOREIGN KEY (`maNV`) REFERENCES `nhanvien` (`maNV`),
  ADD CONSTRAINT `fk_tk_vt` FOREIGN KEY (`maVaiTro`) REFERENCES `vaitro` (`maVaiTro`);

--
-- Ràng buộc cho bảng `thanhpham`
--
ALTER TABLE `thanhpham`
  ADD CONSTRAINT `fk_tp_nhom` FOREIGN KEY (`maNhom`) REFERENCES `nhomthanhpham` (`maNhom`);

--
-- Ràng buộc cho bảng `tieuchikiemdinh`
--
ALTER TABLE `tieuchikiemdinh`
  ADD CONSTRAINT `fk_tckd_nl` FOREIGN KEY (`maNL`) REFERENCES `nguyenlieu` (`maNL`),
  ADD CONSTRAINT `fk_tckd_tp` FOREIGN KEY (`maTP`) REFERENCES `thanhpham` (`maTP`);

--
-- Ràng buộc cho bảng `tonkho`
--
ALTER TABLE `tonkho`
  ADD CONSTRAINT `fk_tk_lonl` FOREIGN KEY (`maLoNL`) REFERENCES `longuyenlieu` (`maLoNL`),
  ADD CONSTRAINT `fk_tk_lotp` FOREIGN KEY (`maLoTP`) REFERENCES `lothanhpham` (`maLoTP`),
  ADD CONSTRAINT `fk_tk_vitri` FOREIGN KEY (`maViTri`) REFERENCES `vitrikho` (`maViTri`);

--
-- Ràng buộc cho bảng `vitrikho`
--
ALTER TABLE `vitrikho`
  ADD CONSTRAINT `fk_vtk_kho` FOREIGN KEY (`maKho`) REFERENCES `kho` (`maKho`);

--
-- Ràng buộc cho bảng `yeucauxuatbosung`
--
ALTER TABLE `yeucauxuatbosung`
  ADD CONSTRAINT `fk_ycbs_nv` FOREIGN KEY (`nguoiYeuCau`) REFERENCES `nhanvien` (`maNV`),
  ADD CONSTRAINT `fk_ycbs_pxk` FOREIGN KEY (`maPXKGoc`) REFERENCES `phieuxuatkho` (`maPXK`);
--

SET FOREIGN_KEY_CHECKS = @OLD_FOREIGN_KEY_CHECKS;
SET SQL_MODE = @OLD_SQL_MODE;
=======
-- -------------------------------------------------------------------------
-- 3. BỔ SUNG NHÂN SỰ: +7 NHÓM KIỂM KÊ (TỔNG 10 VT04) & +15 NHÂN VIÊN KHO (TỔNG 24 VT03)
-- -------------------------------------------------------------------------
INSERT IGNORE INTO nhanvien (maNV, hoTen, vaiTro, soDienThoai, email, maKho) VALUES
-- +7 Thành viên Nhóm kiểm kê (VT04) => Tổng 10 người kiểm kê (NV002, NV014, NV021, NV026..NV032)
('NV026', 'Nguyễn Hoàng Long',    'VT04', '0907000026', 'long.kiemke@kho.vn',  NULL),
('NV027', 'Trần Thị Minh Châu',   'VT04', '0907000027', 'chau.kiemke@kho.vn',  NULL),
('NV028', 'Lê Quốc Khánh',        'VT04', '0907000028', 'khanh.kiemke@kho.vn', NULL),
('NV029', 'Phạm Thị Thanh Thảo',  'VT04', '0907000029', 'thao.kiemke@kho.vn',  NULL),
('NV030', 'Huỳnh Tấn Phát',       'VT04', '0907000030', 'phat.kiemke@kho.vn',  NULL),
('NV031', 'Đỗ Thị Kim Yến',       'VT04', '0907000031', 'yen.kiemke@kho.vn',   NULL),
('NV032', 'Vũ Đức Mạnh',          'VT04', '0907000032', 'manh.kiemke@kho.vn',  NULL),

-- +7 Nhân viên kho (VT03) đứng tên sẵn cho các kho mới & kho đang thiếu người hoạt động
('NV033', 'Nguyễn Văn Tùng',      'VT03', '0907000033', 'tung.kho@kho.vn',     'KHO_NVL_02'),
('NV034', 'Trần Quốc Cường',      'VT03', '0907000034', 'cuong.kho@kho.vn',    'KHO_NVL_03'),
('NV035', 'Lê Thị Mỹ Linh',       'VT03', '0907000035', 'linh.kho@kho.vn',     'KHO_NVL_05'),
('NV036', 'Phạm Gia Bảo',         'VT03', '0907000036', 'giabao.kho@kho.vn',   'KHO_TP_04'),
('NV037', 'Hoàng Thị Ngọc Ánh',   'VT03', '0907000037', 'anh.kho@kho.vn',      'KHO_TP_05'),
('NV038', 'Đặng Văn Tài',         'VT03', '0907000038', 'tai.kho@kho.vn',      'KHO_LOI_01'),
('NV039', 'Bùi Quang Vinh',       'VT03', '0907000039', 'vinh.kho@kho.vn',     'KHO_LOI_02'),

-- +8 Nhân viên kho (VT03) chưa gắn kho (maKho = NULL) -> sẵn sàng gán đứng tên trong CN015
('NV040', 'Ngô Thanh Hải',        'VT03', '0907000040', 'hai.kho@kho.vn',      NULL),
('NV041', 'Dương Thị Hồng Nhung', 'VT03', '0907000041', 'nhung.kho@kho.vn',    NULL),
('NV042', 'Võ Minh Triết',        'VT03', '0907000042', 'triet.kho@kho.vn',    NULL),
('NV043', 'Trương Công Minh',     'VT03', '0907000043', 'minh.kho@kho.vn',     NULL),
('NV044', 'Cao Thị Phương Dung',  'VT03', '0907000044', 'dung.kho@kho.vn',     NULL),
('NV045', 'Tạ Hữu Nghĩa',         'VT03', '0907000045', 'nghia.kho@kho.vn',    NULL),
('NV046', 'Lương Văn Khoa',       'VT03', '0907000046', 'khoa.kho@kho.vn',     NULL),
('NV047', 'Châu Thị Cẩm Tú',      'VT03', '0907000047', 'tu.kho@kho.vn',       NULL);

-- -------------------------------------------------------------------------
-- 4. CẤP TÀI KHOẢN HOẠT ĐỘNG CHO CÁC THÀNH VIÊN MỚI (Mật khẩu demo: 123456)
--    (Giữ nguyên NV018..NV025 và NV046..NV047 chưa cấp TK để test UC 1.5)
-- -------------------------------------------------------------------------
INSERT IGNORE INTO taikhoan (maTaiKhoan, maNV, maVaiTro, tenDangNhap, matKhau, ngayTao, trangThai) VALUES
('TK026', 'NV026', 'VT04', 'long_kiemke',  '123456', '2026-11-28 08:00:00', 'Hoạt động'),
('TK027', 'NV027', 'VT04', 'chau_kiemke',  '123456', '2026-11-28 08:05:00', 'Hoạt động'),
('TK028', 'NV028', 'VT04', 'khanh_kiemke', '123456', '2026-11-28 08:10:00', 'Hoạt động'),
('TK029', 'NV029', 'VT04', 'thao_kiemke',  '123456', '2026-11-28 08:15:00', 'Hoạt động'),
('TK030', 'NV030', 'VT04', 'phat_kiemke',  '123456', '2026-11-28 08:20:00', 'Hoạt động'),
('TK031', 'NV031', 'VT04', 'yen_kiemke',   '123456', '2026-11-28 08:25:00', 'Hoạt động'),
('TK032', 'NV032', 'VT04', 'manh_kiemke',  '123456', '2026-11-28 08:30:00', 'Hoạt động'),
('TK033', 'NV033', 'VT03', 'tung_kho',     '123456', '2026-11-28 08:35:00', 'Hoạt động'),
('TK034', 'NV034', 'VT03', 'cuong_kho',    '123456', '2026-11-28 08:40:00', 'Hoạt động'),
('TK035', 'NV035', 'VT03', 'linh_kho',     '123456', '2026-11-28 08:45:00', 'Hoạt động'),
('TK036', 'NV036', 'VT03', 'giabao_kho',   '123456', '2026-11-28 08:50:00', 'Hoạt động'),
('TK037', 'NV037', 'VT03', 'anh_kho',      '123456', '2026-11-28 08:55:00', 'Hoạt động'),
('TK038', 'NV038', 'VT03', 'tai_kho',      '123456', '2026-11-28 09:00:00', 'Hoạt động'),
('TK039', 'NV039', 'VT03', 'vinh_kho',     '123456', '2026-11-28 09:05:00', 'Hoạt động'),
('TK040', 'NV040', 'VT03', 'hai_kho',      '123456', '2026-11-28 09:10:00', 'Hoạt động'),
('TK041', 'NV041', 'VT03', 'nhung_kho',    '123456', '2026-11-28 09:15:00', 'Hoạt động'),
('TK042', 'NV042', 'VT03', 'triet_kho',    '123456', '2026-11-28 09:20:00', 'Hoạt động'),
('TK043', 'NV043', 'VT03', 'minh_kho',     '123456', '2026-11-28 09:25:00', 'Hoạt động'),
('TK044', 'NV044', 'VT03', 'dung_kho',     '123456', '2026-11-28 09:30:00', 'Hoạt động'),
('TK045', 'NV045', 'VT03', 'nghia_kho',    '123456', '2026-11-28 09:35:00', 'Hoạt động');


-- -------------------------------------------------------------------------
-- 5. BỔ SUNG CỘT nguoiQuanLy CHO BẢNG kho (ĐỒNG BỘ VỚI mKho.php)
-- -------------------------------------------------------------------------
ALTER TABLE kho ADD COLUMN nguoiQuanLy VARCHAR(20) DEFAULT NULL AFTER diaChi;
UPDATE kho k
JOIN (
    SELECT maKho, MIN(maNV) AS maNV
    FROM nhanvien
    WHERE vaiTro = 'VT03' AND maKho IS NOT NULL
    GROUP BY maKho
) nv ON k.maKho = nv.maKho
SET k.nguoiQuanLy = nv.maNV;


-- =========================================================================
-- 6. BỔ SUNG DỮ LIỆU MẪU CHUẨN CHO CÁC MÀN HÌNH QUẢN LÝ KHO (VT02)
-- =========================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- 6.1. Điều phối nhập Nguyên liệu (12 lô NL + 10 phiếu yêu cầu nhập + 12 chi tiết)
INSERT INTO longuyenlieu (maLoNL, maNL, maNCC, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LONL_20261206_001', 'NL001', 'NCC01', '2026-11-20', '2027-08-20', 1200.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261206_002', 'NL002', 'NCC01', '2026-11-21', '2027-08-21', 1000.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261206_003', 'NL003', 'NCC02', '2026-11-22', '2027-05-22', 600.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261206_004', 'NL004', 'NCC03', '2026-11-22', '2027-11-22', 1500.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261206_005', 'NL005', 'NCC02', '2026-11-23', '2027-09-23', 800.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261206_006', 'NL006', 'NCC04', '2026-12-01', '2026-12-25', 3000.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261206_007', 'NL007', 'NCC05', '2026-11-24', '2027-10-24', 500.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261206_008', 'NL008', 'NCC05', '2026-11-25', '2027-11-25', 250.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261206_009', 'NL009', 'NCC05', '2026-11-25', '2027-10-25', 180.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261206_010', 'NL010', 'NCC05', '2026-11-26', '2027-11-26', 120.00, 0.00, 'Đạt', 'Chờ điều phối'),
('LONL_20261206_011', 'NL001', 'NCC01', '2026-11-27', '2027-08-27', 400.00, 0.00, 'Không đạt', 'Chờ điều phối'),
('LONL_20261206_012', 'NL003', 'NCC02', '2026-11-28', '2027-05-28', 300.00, 0.00, 'Không đạt', 'Chờ điều phối');

INSERT INTO phieuyeucaunhap (maPhieuYeuCau, ngayYeuCau, ngayGiaoDuKien, nguoiYeuCau, loaiYeuCau, maNCC, trangThai) VALUES
('PYCN_20261206_001', '2026-12-04', '2026-12-06', 'NV001', 'Nhập mới từ NCC', 'NCC01', 'Đã kiểm định - Đạt'),
('PYCN_20261206_002', '2026-12-04', '2026-12-06', 'NV001', 'Nhập mới từ NCC', 'NCC02', 'Đã kiểm định - Đạt'),
('PYCN_20261206_003', '2026-12-04', '2026-12-07', 'NV001', 'Nhập mới từ NCC', 'NCC03', 'Đã kiểm định - Đạt'),
('PYCN_20261206_004', '2026-12-05', '2026-12-07', 'NV001', 'Nhập mới từ NCC', 'NCC02', 'Đã kiểm định - Đạt'),
('PYCN_20261206_005', '2026-12-05', '2026-12-08', 'NV001', 'Nhập mới từ NCC', 'NCC04', 'Đã kiểm định - Đạt'),
('PYCN_20261206_006', '2026-12-05', '2026-12-08', 'NV001', 'Nhập mới từ NCC', 'NCC05', 'Đã kiểm định - Đạt'),
('PYCN_20261206_007', '2026-12-06', '2026-12-09', 'NV001', 'Nhập mới từ NCC', 'NCC05', 'Đã kiểm định - Đạt'),
('PYCN_20261206_008', '2026-12-06', '2026-12-09', 'NV001', 'Nhập mới từ NCC', 'NCC05', 'Đã kiểm định - Đạt'),
('PYCN_20261206_009', '2026-12-06', '2026-12-10', 'NV001', 'Nhập mới từ NCC', 'NCC01', 'Đã kiểm định - Không đạt'),
('PYCN_20261206_010', '2026-12-06', '2026-12-10', 'NV001', 'Nhập mới từ NCC', 'NCC02', 'Đã kiểm định - Không đạt');

INSERT INTO chitietyeucaunhap (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh, quyCachDongGoi, maLo, trangThai) VALUES
('CTYCN_20261206_01', 'PYCN_20261206_001', 'NL001', NULL, 1200.00, 'Kg', 'Bao PP 25kg (48 bao)', 'LONL_20261206_001', 'Chờ xử lý'),
('CTYCN_20261206_02', 'PYCN_20261206_001', 'NL002', NULL, 1000.00, 'Kg', 'Bao PP 25kg (40 bao)', 'LONL_20261206_002', 'Chờ xử lý'),
('CTYCN_20261206_03', 'PYCN_20261206_002', 'NL003', NULL, 600.00, 'Kg', 'Thùng lạnh 25kg (24 thùng)', 'LONL_20261206_003', 'Chờ xử lý'),
('CTYCN_20261206_04', 'PYCN_20261206_003', 'NL004', NULL, 1500.00, 'Kg', 'Bao 50kg (30 bao)', 'LONL_20261206_004', 'Chờ xử lý'),
('CTYCN_20261206_05', 'PYCN_20261206_004', 'NL005', NULL, 800.00, 'Kg', 'Bao 25kg (32 bao)', 'LONL_20261206_005', 'Chờ xử lý'),
('CTYCN_20261206_06', 'PYCN_20261206_005', 'NL006', NULL, 3000.00, 'Quả', 'Khay 30 quả (100 khay)', 'LONL_20261206_006', 'Chờ xử lý'),
('CTYCN_20261206_07', 'PYCN_20261206_006', 'NL007', NULL, 500.00, 'Kg', 'Thùng 10kg (50 thùng)', 'LONL_20261206_007', 'Chờ xử lý'),
('CTYCN_20261206_08', 'PYCN_20261206_007', 'NL008', NULL, 250.00, 'Kg', 'Thùng 25kg (10 thùng)', 'LONL_20261206_008', 'Chờ xử lý'),
('CTYCN_20261206_09', 'PYCN_20261206_007', 'NL009', NULL, 180.00, 'Kg', 'Thùng 10kg (18 thùng)', 'LONL_20261206_009', 'Chờ xử lý'),
('CTYCN_20261206_10', 'PYCN_20261206_008', 'NL010', NULL, 120.00, 'Lít', 'Can 20 lít (6 can)', 'LONL_20261206_010', 'Chờ xử lý'),
('CTYCN_20261206_11', 'PYCN_20261206_009', 'NL001', NULL, 400.00, 'Kg', 'Bao PP 25kg (16 bao)', 'LONL_20261206_011', 'Chờ xử lý'),
('CTYCN_20261206_12', 'PYCN_20261206_010', 'NL003', NULL, 300.00, 'Kg', 'Thùng lạnh 25kg (12 thùng)', 'LONL_20261206_012', 'Chờ xử lý');

-- 6.2. Điều phối xuất Nguyên liệu (10 phiếu chờ điều phối, nhiều mặt hàng/phiếu + tách 2-3 lô FEFO, tongSoLuong = SUM)
INSERT INTO phieuyeucauxuat (maPhieuYeuCau, loaiYeuCau, xuongYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai) VALUES
('PYCX_NL_20261206_001', 'Xuất nguyên liệu', 'Phân xưởng Trộn Bột - Line 1', '2026-12-04', 'NV001', 'Cấp bột mì + bơ lạt sản xuất bánh Danisa', 800.00, 'Chờ điều phối'),
('PYCX_NL_20261206_002', 'Xuất nguyên liệu', 'Phân xưởng Nướng Bánh - Line 2', '2026-12-04', 'NV001', 'Cấp bơ lạt + đường tinh luyện cho ca sáng', 800.00, 'Chờ điều phối'),
('PYCX_NL_20261206_003', 'Xuất nguyên liệu', 'Phân xưởng Trộn Bột - Line 2', '2026-12-04', 'NV001', 'Cấp combo bột mì + đường + trứng sản xuất Cosy', 1450.00, 'Chờ điều phối'),
('PYCX_NL_20261206_004', 'Xuất nguyên liệu', 'Phân xưởng Trộn Bột - Line 3', '2026-12-05', 'NV001', 'Cấp trứng gà + bột mì công nghiệp Ba Huân', 970.00, 'Chờ điều phối'),
('PYCX_NL_20261206_005', 'Xuất nguyên liệu', 'Phân xưởng Nướng Bánh - Line 1', '2026-12-05', 'NV001', 'Cấp bột mì + bơ lạt + đường ca chiều', 1150.00, 'Chờ điều phối'),
('PYCX_NL_20261206_006', 'Xuất nguyên liệu', 'Phân xưởng Kem & Socola', '2026-12-05', 'NV001', 'Cấp bơ lạt Anchor + đường làm kem phủ', 730.00, 'Chờ điều phối'),
('PYCX_NL_20261206_007', 'Xuất nguyên liệu', 'Phân xưởng Trộn Bột - Line 1', '2026-12-06', 'NV001', 'Cấp đường tinh luyện ca sáng', 410.00, 'Chờ điều phối'),
('PYCX_NL_20261206_008', 'Xuất nguyên liệu', 'Phân xưởng Nướng Bánh - Line 3', '2026-12-06', 'NV001', 'Cấp trứng gà công nghiệp ca chiều', 500.00, 'Chờ điều phối'),
('PYCX_NL_20261206_009', 'Xuất nguyên liệu', 'Phân xưởng Trộn Bột - Line 2', '2026-12-06', 'NV001', 'Cấp bột mì + đường + bơ cho mẻ mới', 1180.00, 'Chờ điều phối'),
('PYCX_NL_20261206_010', 'Xuất nguyên liệu', 'Phân xưởng Nướng Bánh - Line 2', '2026-12-06', 'NV001', 'Cấp bơ lạt bổ sung cuối ngày', 330.00, 'Chờ điều phối');

INSERT INTO chitietyeucauxuat (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh) VALUES
('CTYCX_NL_20261206_01', 'PYCX_NL_20261206_001', 'NL001', NULL, 450.00, 'Kg'),
('CTYCX_NL_20261206_02', 'PYCX_NL_20261206_001', 'NL003', NULL, 350.00, 'Kg'),
('CTYCX_NL_20261206_03', 'PYCX_NL_20261206_002', 'NL003', NULL, 350.00, 'Kg'),
('CTYCX_NL_20261206_04', 'PYCX_NL_20261206_002', 'NL004', NULL, 450.00, 'Kg'),
('CTYCX_NL_20261206_05', 'PYCX_NL_20261206_003', 'NL001', NULL, 450.00, 'Kg'),
('CTYCX_NL_20261206_06', 'PYCX_NL_20261206_003', 'NL004', NULL, 450.00, 'Kg'),
('CTYCX_NL_20261206_07', 'PYCX_NL_20261206_003', 'NL006', NULL, 550.00, 'Quả'),
('CTYCX_NL_20261206_08', 'PYCX_NL_20261206_004', 'NL006', NULL, 550.00, 'Quả'),
('CTYCX_NL_20261206_09', 'PYCX_NL_20261206_004', 'NL001', NULL, 420.00, 'Kg'),
('CTYCX_NL_20261206_10', 'PYCX_NL_20261206_005', 'NL001', NULL, 420.00, 'Kg'),
('CTYCX_NL_20261206_11', 'PYCX_NL_20261206_005', 'NL003', NULL, 320.00, 'Kg'),
('CTYCX_NL_20261206_12', 'PYCX_NL_20261206_005', 'NL004', NULL, 410.00, 'Kg'),
('CTYCX_NL_20261206_13', 'PYCX_NL_20261206_006', 'NL003', NULL, 320.00, 'Kg'),
('CTYCX_NL_20261206_14', 'PYCX_NL_20261206_006', 'NL004', NULL, 410.00, 'Kg'),
('CTYCX_NL_20261206_15', 'PYCX_NL_20261206_007', 'NL004', NULL, 410.00, 'Kg'),
('CTYCX_NL_20261206_16', 'PYCX_NL_20261206_008', 'NL006', NULL, 500.00, 'Quả'),
('CTYCX_NL_20261206_17', 'PYCX_NL_20261206_009', 'NL001', NULL, 440.00, 'Kg'),
('CTYCX_NL_20261206_18', 'PYCX_NL_20261206_009', 'NL004', NULL, 410.00, 'Kg'),
('CTYCX_NL_20261206_19', 'PYCX_NL_20261206_009', 'NL003', NULL, 330.00, 'Kg'),
('CTYCX_NL_20261206_20', 'PYCX_NL_20261206_010', 'NL003', NULL, 330.00, 'Kg');

-- 6.3. Điều phối xuất Thành phẩm (10 phiếu chờ điều phối, nhiều thành phẩm/phiếu + tách 2-3 lô FEFO, tongSoLuong = SUM)
INSERT INTO phieuyeucauxuat (maPhieuYeuCau, loaiYeuCau, xuongYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai) VALUES
('PYCX_TP_20261206_001', 'Xuất thành phẩm', 'Hệ thống Siêu thị Co.opmart TP.HCM', '2026-12-04', 'NV001', 'Giao đơn combo Danisa 200g + 454g tháng 12', 720.00, 'Chờ điều phối'),
('PYCX_TP_20261206_002', 'Xuất thành phẩm', 'Chuỗi Big C / GO! Miền Nam', '2026-12-04', 'NV001', 'Giao combo Danisa 454g + Cosy Marie + AFC', 1160.00, 'Chờ điều phối'),
('PYCX_TP_20261206_003', 'Xuất thành phẩm', 'Hệ thống WinMart+ Hà Nội', '2026-12-04', 'NV001', 'Cấp hàng Cosy Marie + Oreo Vani cho miền Bắc', 940.00, 'Chờ điều phối'),
('PYCX_TP_20261206_004', 'Xuất thành phẩm', 'Lotte Mart Quận 7', '2026-12-05', 'NV001', 'Giao bánh quy Socola Oreo + Cracker AFC', 820.00, 'Chờ điều phối'),
('PYCX_TP_20261206_005', 'Xuất thành phẩm', 'Emart Gò Vấp', '2026-12-05', 'NV001', 'Giao bánh cracker AFC + Danisa Hoàng Gia', 740.00, 'Chờ điều phối'),
('PYCX_TP_20261206_006', 'Xuất thành phẩm', 'Nhà phân phối Minh Khang - Cần Thơ', '2026-12-05', 'NV001', 'Xuất đại lý combo Danisa + Cosy + Oreo', 1250.00, 'Chờ điều phối'),
('PYCX_TP_20261206_007', 'Xuất thành phẩm', 'Bách Hóa Xanh Khu vực Đông Nam Bộ', '2026-12-06', 'NV001', 'Bổ sung tồn kệ Cosy + Oreo cuối tuần', 870.00, 'Chờ điều phối'),
('PYCX_TP_20261206_008', 'Xuất thành phẩm', 'MM Mega Market An Phú', '2026-12-06', 'NV001', 'Giao đơn sỉ bánh quy bơ hộp thiếc', 310.00, 'Chờ điều phối'),
('PYCX_TP_20261206_009', 'Xuất thành phẩm', 'Hệ thống Circle K Việt Nam', '2026-12-06', 'NV001', 'Giao Oreo Vani + AFC toàn hệ thống', 760.00, 'Chờ điều phối'),
('PYCX_TP_20261206_010', 'Xuất thành phẩm', 'Siêu thị Aeon Mall Tân Phú', '2026-12-06', 'NV001', 'Giao bánh quy AFC lúa mì', 340.00, 'Chờ điều phối');

INSERT INTO chitietyeucauxuat (maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh) VALUES
('CTYCX_TP_20261206_01', 'PYCX_TP_20261206_001', NULL, 'TP001', 400.00, 'Hộp'),
('CTYCX_TP_20261206_02', 'PYCX_TP_20261206_001', NULL, 'TP002', 320.00, 'Hộp'),
('CTYCX_TP_20261206_03', 'PYCX_TP_20261206_002', NULL, 'TP002', 320.00, 'Hộp'),
('CTYCX_TP_20261206_04', 'PYCX_TP_20261206_002', NULL, 'TP004', 480.00, 'Gói'),
('CTYCX_TP_20261206_05', 'PYCX_TP_20261206_002', NULL, 'TP008', 360.00, 'Hộp'),
('CTYCX_TP_20261206_06', 'PYCX_TP_20261206_003', NULL, 'TP004', 480.00, 'Gói'),
('CTYCX_TP_20261206_07', 'PYCX_TP_20261206_003', NULL, 'TP006', 460.00, 'Thanh'),
('CTYCX_TP_20261206_08', 'PYCX_TP_20261206_004', NULL, 'TP006', 460.00, 'Thanh'),
('CTYCX_TP_20261206_09', 'PYCX_TP_20261206_004', NULL, 'TP008', 360.00, 'Hộp'),
('CTYCX_TP_20261206_10', 'PYCX_TP_20261206_005', NULL, 'TP008', 360.00, 'Hộp'),
('CTYCX_TP_20261206_11', 'PYCX_TP_20261206_005', NULL, 'TP001', 380.00, 'Hộp'),
('CTYCX_TP_20261206_12', 'PYCX_TP_20261206_006', NULL, 'TP001', 380.00, 'Hộp'),
('CTYCX_TP_20261206_13', 'PYCX_TP_20261206_006', NULL, 'TP004', 450.00, 'Gói'),
('CTYCX_TP_20261206_14', 'PYCX_TP_20261206_006', NULL, 'TP006', 420.00, 'Thanh'),
('CTYCX_TP_20261206_15', 'PYCX_TP_20261206_007', NULL, 'TP004', 450.00, 'Gói'),
('CTYCX_TP_20261206_16', 'PYCX_TP_20261206_007', NULL, 'TP006', 420.00, 'Thanh'),
('CTYCX_TP_20261206_17', 'PYCX_TP_20261206_008', NULL, 'TP002', 310.00, 'Hộp'),
('CTYCX_TP_20261206_18', 'PYCX_TP_20261206_009', NULL, 'TP006', 420.00, 'Thanh'),
('CTYCX_TP_20261206_19', 'PYCX_TP_20261206_009', NULL, 'TP008', 340.00, 'Hộp'),
('CTYCX_TP_20261206_20', 'PYCX_TP_20261206_010', NULL, 'TP008', 340.00, 'Hộp');

-- 6.4. Biên bản kiểm kê phát sinh chênh lệch & Đề nghị tiêu hủy (mỗi màn hình >= 10 bản ghi)
INSERT INTO dotkiemke (maDotKiemKe, tenDotKiemKe, ngayBatDau, ngayKetThuc, nguoiBanHanh, trangThai) VALUES
('KK_2026_T05_TP',  'Kiểm kê định kỳ Kho Thành Phẩm Tháng 05/2026', '2026-05-25', '2026-05-28', 'NV015', 'Hoàn tất'),
('KK_2026_T06_TP',  'Kiểm kê định kỳ Kho Thành Phẩm Tháng 06/2026', '2026-06-25', '2026-06-28', 'NV015', 'Hoàn tất'),
('KK_2026_T07_TP',  'Kiểm kê định kỳ Kho Thành Phẩm Tháng 07/2026', '2026-07-25', '2026-07-28', 'NV015', 'Hoàn tất'),
('KK_2026_T05_NVL', 'Kiểm kê định kỳ Kho Nguyên Liệu Tháng 05/2026', '2026-05-25', '2026-05-28', 'NV015', 'Hoàn tất'),
('KK_2026_T06_NVL', 'Kiểm kê định kỳ Kho Nguyên Liệu Tháng 06/2026', '2026-06-25', '2026-06-28', 'NV015', 'Hoàn tất'),
('KK_2026_T07_NVL', 'Kiểm kê định kỳ Kho Nguyên Liệu Tháng 07/2026', '2026-07-25', '2026-07-28', 'NV015', 'Hoàn tất');

INSERT INTO bienbankiemke (maBienBan, maDotKiemKe, maKho, ngayKiemKe, nguoiKiemKe, trangThai) VALUES
('BBKK_TP_20261206_001', 'KK_2026_T05_TP',  'KHO_TP_01',  '2026-05-26', 'NV004', 'Đã duyệt'),
('BBKK_TP_20261206_002', 'KK_2026_T05_TP',  'KHO_TP_02',  '2026-05-26', 'NV004', 'Đã duyệt'),
('BBKK_TP_20261206_003', 'KK_2026_T06_TP',  'KHO_TP_01',  '2026-06-26', 'NV004', 'Đã duyệt'),
('BBKK_TP_20261206_004', 'KK_2026_T06_TP',  'KHO_TP_02',  '2026-06-26', 'NV004', 'Đã duyệt'),
('BBKK_TP_20261206_005', 'KK_2026_T07_TP',  'KHO_TP_01',  '2026-07-26', 'NV004', 'Đã duyệt'),
('BBKK_TP_20261206_006', 'KK_2026_T07_TP',  'KHO_TP_02',  '2026-07-26', 'NV004', 'Đã duyệt'),
('BBKK_TP_20261206_007', 'KK_2026_T10_TP',  'KHO_TP_03',  '2026-10-26', 'NV004', 'Đang đếm'),
('BBKK_TP_20261206_008', 'KK_2026_T10_TP',  'KHO_TP_04',  '2026-10-26', 'NV004', 'Đang đếm'),
('BBKK_NL_20261206_001', 'KK_2026_T05_NVL', 'KHO_NVL_01', '2026-05-26', 'NV004', 'Đã duyệt'),
('BBKK_NL_20261206_002', 'KK_2026_T05_NVL', 'KHO_NVL_02', '2026-05-26', 'NV004', 'Đã duyệt'),
('BBKK_NL_20261206_003', 'KK_2026_T06_NVL', 'KHO_NVL_01', '2026-06-26', 'NV004', 'Đã duyệt'),
('BBKK_NL_20261206_004', 'KK_2026_T06_NVL', 'KHO_NVL_02', '2026-06-26', 'NV004', 'Đã duyệt'),
('BBKK_NL_20261206_005', 'KK_2026_T07_NVL', 'KHO_NVL_01', '2026-07-26', 'NV004', 'Đã duyệt'),
('BBKK_NL_20261206_006', 'KK_2026_T07_NVL', 'KHO_NVL_02', '2026-07-26', 'NV004', 'Đã duyệt'),
('BBKK_NL_20261206_007', 'KK_2026_T10_NVL', 'KHO_NVL_03', '2026-10-26', 'NV004', 'Đang đếm'),
('BBKK_NL_20261206_008', 'KK_2026_T10_NVL', 'KHO_NVL_04', '2026-10-26', 'NV004', 'Đang đếm');

INSERT INTO chitietkiemke (maChiTiet, maBienBan, maLoNL, maLoTP, maViTri, soLuongTheoSoSach, soLuongThucTe, soLuongChenhLech, tinhTrang) VALUES
('CTKK_TP_20261206_01', 'BBKK_TP_20261206_001', NULL, 'LOTP_20261002_001', 'B1-K01-T01', 600.00, 595.00, -5.00, 'Thiếu 5 hộp khi kiểm đếm'),
('CTKK_TP_20261206_02', 'BBKK_TP_20261206_002', NULL, 'LOTP_20261003_001', 'C1-K01-T01', 500.00, 504.00, 4.00, 'Thừa 4 hộp chưa cập nhật'),
('CTKK_TP_20261206_03', 'BBKK_TP_20261206_003', NULL, 'LOTP_20261004_001', 'B1-K01-T01', 600.00, 592.00, -8.00, 'Móp bao bì / thiếu 8 gói'),
('CTKK_TP_20261206_04', 'BBKK_TP_20261206_004', NULL, 'LOTP_20261005_001', 'C1-K01-T01', 350.00, 347.00, -3.00, 'Thiếu 3 hộp'),
('CTKK_TP_20261206_05', 'BBKK_TP_20261206_005', NULL, 'LOTP_20261006_001', 'B1-K01-T01', 800.00, 806.00, 6.00, 'Thừa 6 thanh'),
('CTKK_TP_20261206_06', 'BBKK_TP_20261206_006', NULL, 'LOTP_20261008_001', 'C1-K01-T01', 400.00, 396.00, -4.00, 'Thiếu 4 hộp'),
('CTKK_TP_20261206_07', 'BBKK_TP_20261206_007', NULL, 'LOTP_20260912_001', 'D1-K01-T01', 200.00, 195.00, -5.00, 'Hao hụt 5 hộp'),
('CTKK_TP_20261206_08', 'BBKK_TP_20261206_008', NULL, 'LOTP_20260918_001', 'E1-K01-T01', 300.00, 303.00, 3.00, 'Thừa 3 hộp'),
('CTKK_NL_20261206_01', 'BBKK_NL_20261206_001', 'LONL_20261001_001', NULL, 'A1-K01-T01', 1000.00, 992.00, -8.00, 'Hao hụt 8 Kg bột mì'),
('CTKK_NL_20261206_02', 'BBKK_NL_20261206_002', 'LONL_20261005_001', NULL, 'L1-K01-T01', 500.00, 505.00, 5.00, 'Thừa 5 Kg bơ'),
('CTKK_NL_20261206_03', 'BBKK_NL_20261206_003', 'LONL_20261008_001', NULL, 'A1-K01-T01', 800.00, 794.00, -6.00, 'Thiếu 6 Kg đường'),
('CTKK_NL_20261206_04', 'BBKK_NL_20261206_004', 'LONL_20260910_001', NULL, 'L1-K01-T01', 400.00, 396.00, -4.00, 'Thiếu 4 Kg sữa bột'),
('CTKK_NL_20261206_05', 'BBKK_NL_20261206_005', 'LONL_20260915_001', NULL, 'A1-K01-T01', 300.00, 304.00, 4.00, 'Thừa 4 Kg socola chip'),
('CTKK_NL_20261206_06', 'BBKK_NL_20261206_006', 'LONL_20261005_002', NULL, 'L1-K01-T01', 450.00, 445.00, -5.00, 'Thiếu 5 Kg bơ'),
('CTKK_NL_20261206_07', 'BBKK_NL_20261206_007', 'LONL_20260905_001', NULL, 'M1-K01-T01', 600.00, 593.00, -7.00, 'Thiếu 7 Kg đường'),
('CTKK_NL_20261206_08', 'BBKK_NL_20261206_008', 'LONL_20261001_003', NULL, 'A4-K01-T01', 700.00, 706.00, 6.00, 'Thừa 6 Kg bột mì');

INSERT INTO denghitieuhuy (maDeNghi, ngayDeNghi, nguoiDeNghi, maTonKho, soLuong, lyDo, trangThai, lanTrinh) VALUES
('TH_20261206_01', '2026-12-04 09:00:00', 'NV003', 'TK_20261020_001', 10.00, 'Bao bì bị ẩm mốc trong quá trình lưu trữ', 'Chờ duyệt', 1),
('TH_20261206_02', '2026-12-04 10:30:00', 'NV004', 'TK_20261020_002', 12.00, 'Sản phẩm móp méo không đạt tiêu chuẩn xuất kho', 'Chờ duyệt', 1),
('TH_20261206_03', '2026-12-05 14:15:00', 'NV003', 'TK_20261021_004', 8.00,  'Hàng quá hạn sử dụng theo cảnh báo FEFO', 'Đã duyệt', 1),
('TH_20261206_04', '2026-12-06 08:45:00', 'NV004', 'TK_20261021_005', 5.00,  'Rách bao bì khi bốc xếp tại kệ', 'Đã duyệt', 1);

-- 6.5. Bổ sung các lớp lô hàng cận hạn + tồn kho FEFO (hạn sử dụng tăng dần để tự động tách 2-3 lô/phiếu)
INSERT INTO longuyenlieu (maLoNL, maNL, maNCC, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LONL_FEFO_NL1_01', 'NL001', 'NCC01', '2026-09-05', '2026-12-05', 120.00, 120.00, 'Đạt', 'Đã lưu kho'),
('LONL_FEFO_NL1_02', 'NL001', 'NCC01', '2026-09-06', '2026-12-06', 200.00, 200.00, 'Đạt', 'Đã lưu kho'),
('LONL_FEFO_NL3_01', 'NL003', 'NCC02', '2026-09-05', '2026-12-05', 100.00, 100.00, 'Đạt', 'Đã lưu kho'),
('LONL_FEFO_NL3_02', 'NL003', 'NCC02', '2026-09-07', '2026-12-07', 180.00, 180.00, 'Đạt', 'Đã lưu kho'),
('LONL_FEFO_NL4_01', 'NL004', 'NCC03', '2026-09-06', '2026-12-06', 140.00, 140.00, 'Đạt', 'Đã lưu kho'),
('LONL_FEFO_NL4_02', 'NL004', 'NCC03', '2026-09-09', '2026-12-09', 220.00, 220.00, 'Đạt', 'Đã lưu kho'),
('LONL_FEFO_NL6_01', 'NL006', 'NCC04', '2026-11-20', '2026-12-07', 150.00, 150.00, 'Đạt', 'Đã lưu kho'),
('LONL_FEFO_NL6_02', 'NL006', 'NCC04', '2026-11-25', '2026-12-12', 250.00, 250.00, 'Đạt', 'Đã lưu kho');

INSERT INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai) VALUES
('LOTP_FEFO_TP1_01', 'TP001', 'KH001', '2026-09-05', '2026-12-05', 110.00, 110.00, 'Đạt', 'Đã lưu kho'),
('LOTP_FEFO_TP1_02', 'TP001', 'KH001', '2026-09-07', '2026-12-07', 190.00, 190.00, 'Đạt', 'Đã lưu kho'),
('LOTP_FEFO_TP2_01', 'TP002', 'KH001', '2026-09-06', '2026-12-06', 100.00, 100.00, 'Đạt', 'Đã lưu kho'),
('LOTP_FEFO_TP2_02', 'TP002', 'KH001', '2026-09-11', '2026-12-11', 160.00, 160.00, 'Đạt', 'Đã lưu kho'),
('LOTP_FEFO_TP4_01', 'TP004', 'KH002', '2026-09-05', '2026-12-05', 130.00, 130.00, 'Đạt', 'Đã lưu kho'),
('LOTP_FEFO_TP4_02', 'TP004', 'KH002', '2026-09-06', '2026-12-06', 210.00, 210.00, 'Đạt', 'Đã lưu kho'),
('LOTP_FEFO_TP6_01', 'TP006', 'KH002', '2026-09-06', '2026-12-06', 140.00, 140.00, 'Đạt', 'Đã lưu kho'),
('LOTP_FEFO_TP6_02', 'TP006', 'KH002', '2026-09-10', '2026-12-10', 220.00, 220.00, 'Đạt', 'Đã lưu kho'),
('LOTP_FEFO_TP8_01', 'TP008', 'KH003', '2026-09-06', '2026-12-06', 120.00, 120.00, 'Đạt', 'Đã lưu kho'),
('LOTP_FEFO_TP8_02', 'TP008', 'KH003', '2026-09-12', '2026-12-12', 180.00, 180.00, 'Đạt', 'Đã lưu kho');

INSERT INTO tonkho (maTonKho, maLoNL, maLoTP, maViTri, slTon, soLuongTamGiu, ngayCapNhat, trangThai) VALUES
('TK_FEFO_NL_01', 'LONL_FEFO_NL1_01', NULL, 'A1-K01-T03', 120.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_NL_02', 'LONL_FEFO_NL1_02', NULL, 'A1-K03-T03', 200.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_NL_03', 'LONL_FEFO_NL3_01', NULL, 'A1-K04-T01', 100.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_NL_04', 'LONL_FEFO_NL3_02', NULL, 'A2-K02-T03', 180.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_NL_05', 'LONL_FEFO_NL4_01', NULL, 'A3-K01-T01', 140.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_NL_06', 'LONL_FEFO_NL4_02', NULL, 'A3-K01-T02', 220.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_NL_07', 'LONL_FEFO_NL6_01', NULL, 'A3-K01-T03', 150.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_NL_08', 'LONL_FEFO_NL6_02', NULL, 'A3-K02-T01', 250.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_TP_01', NULL, 'LOTP_FEFO_TP1_01', 'B1-K03-T02', 110.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_TP_02', NULL, 'LOTP_FEFO_TP1_02', 'B2-K03-T03', 190.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_TP_03', NULL, 'LOTP_FEFO_TP2_01', 'B3-K01-T01', 100.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_TP_04', NULL, 'LOTP_FEFO_TP2_02', 'B3-K01-T02', 160.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_TP_05', NULL, 'LOTP_FEFO_TP4_01', 'B3-K01-T03', 130.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_TP_06', NULL, 'LOTP_FEFO_TP4_02', 'B3-K02-T01', 210.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_TP_07', NULL, 'LOTP_FEFO_TP6_01', 'B3-K02-T02', 140.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_TP_08', NULL, 'LOTP_FEFO_TP6_02', 'B3-K02-T03', 220.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_TP_09', NULL, 'LOTP_FEFO_TP8_01', 'C2-K01-T01', 120.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng'),
('TK_FEFO_TP_10', NULL, 'LOTP_FEFO_TP8_02', 'C2-K01-T02', 180.00, 0.00, '2026-12-06 08:00:00', 'Khả dụng');

-- Đồng bộ lại số lượng tồn trên danh mục, trạng thái kệ và sức chứa kho
UPDATE nguyenlieu nl
LEFT JOIN (
    SELECT l.maNL, SUM(t.slTon) AS tong
    FROM tonkho t
    JOIN longuyenlieu l ON t.maLoNL = l.maLoNL
    GROUP BY l.maNL
) s ON nl.maNL = s.maNL
SET nl.soLuongTon = COALESCE(s.tong, 0);

UPDATE thanhpham tp
LEFT JOIN (
    SELECT l.maTP, SUM(t.slTon) AS tong
    FROM tonkho t
    JOIN lothanhpham l ON t.maLoTP = l.maLoTP
    GROUP BY l.maTP
) s ON tp.maTP = s.maTP
SET tp.soLuongTon = COALESCE(s.tong, 0);

UPDATE vitrikho v
SET v.trangThaiSuDung = 'Đang chứa'
WHERE EXISTS (SELECT 1 FROM tonkho t WHERE t.maViTri = v.maViTri AND t.slTon > 0)
  AND v.trangThaiSuDung = 'Trống';

UPDATE kho k
LEFT JOIN (
    SELECT v.maKho, SUM(t.slTon) AS tong
    FROM tonkho t
    JOIN vitrikho v ON t.maViTri = v.maViTri
    GROUP BY v.maKho
) s ON k.maKho = s.maKho
SET k.sucChuaHienTai = COALESCE(s.tong, 0);

-- =========================================================================
-- MIGRATION BẢNG THỨ 43: chitietdieuphoinhap (1 LỆNH ĐIỀU PHỐI NHẬP ĐA LÔ / ĐA KHO)
-- Đối xứng hoàn toàn với cặp lenhdieuphoixuat + chitietdieuphoixuat
-- =========================================================================
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Tạo bảng chi tiết điều phối nhập (1 lệnh cha -> N dòng lô x kho tiếp nhận)
DROP TABLE IF EXISTS chitietdieuphoinhap;
CREATE TABLE chitietdieuphoinhap (
  maChiTiet      VARCHAR(30)   NOT NULL COMMENT 'PK: CTDPN_xxxxx',
  maLenhDieuPhoi VARCHAR(30)   NOT NULL COMMENT 'FK -> lenhdieuphoinhap(maLenhDieuPhoi)',
  maLoNL         VARCHAR(30)   DEFAULT NULL,
  maLoTP         VARCHAR(30)   DEFAULT NULL,
  maKhoTiepNhan  VARCHAR(20)   NOT NULL,
  soLuongPhanBo  DECIMAL(12,2) NOT NULL,
  trangThai      VARCHAR(50)   NOT NULL DEFAULT 'Chờ nhập kho',
  PRIMARY KEY (maChiTiet),
  KEY fk_ctdpn_ldpn (maLenhDieuPhoi),
  KEY fk_ctdpn_lonl (maLoNL),
  KEY fk_ctdpn_lotp (maLoTP),
  KEY fk_ctdpn_kho  (maKhoTiepNhan),
  CONSTRAINT fk_ctdpn_ldpn FOREIGN KEY (maLenhDieuPhoi) REFERENCES lenhdieuphoinhap (maLenhDieuPhoi) ON DELETE CASCADE,
  CONSTRAINT fk_ctdpn_lonl FOREIGN KEY (maLoNL) REFERENCES longuyenlieu (maLoNL),
  CONSTRAINT fk_ctdpn_lotp FOREIGN KEY (maLoTP) REFERENCES lothanhpham (maLoTP),
  CONSTRAINT fk_ctdpn_kho  FOREIGN KEY (maKhoTiepNhan) REFERENCES kho (maKho),
  CONSTRAINT chk_ctdpn_xor CHECK ((maLoNL IS NOT NULL AND maLoTP IS NULL) OR (maLoNL IS NULL AND maLoTP IS NOT NULL)),
  CONSTRAINT chk_ctdpn_sl  CHECK (soLuongPhanBo > 0),
  CONSTRAINT chk_ctdpn_tt  CHECK (trangThai IN ('Chờ nhập kho', 'Đã nhập kho', 'Đã hủy'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Chi tiết phân bổ từng lô hàng vào kho tiếp nhận (1 lệnh điều phối nhiều lô/nhiều kho)';

-- 2. Chuyển toàn bộ dữ liệu cũ từ lenhdieuphoinhap sang chitietdieuphoinhap
INSERT INTO chitietdieuphoinhap (maChiTiet, maLenhDieuPhoi, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, trangThai)
SELECT
  CONCAT('CTDPN_', LPAD(ROW_NUMBER() OVER (ORDER BY maLenhDieuPhoi), 5, '0')),
  maLenhDieuPhoi,
  maLoNL,
  maLoTP,
  maKhoTiepNhan,
  soLuongPhanBo,
  trangThai
FROM lenhdieuphoinhap;

-- 3. Chuẩn hóa 1 Phiếu Nhập Kho chứa nhiều lô (Master-Detail: phieunhapkho 1-N chitietdieuphoinhap, chitietphieunhap gắn maChiTietLenh)
ALTER TABLE phieunhapkho
  ADD COLUMN maKho VARCHAR(20) DEFAULT NULL COMMENT 'FK -> kho(maKho) Kho tiếp nhận của phiếu nhập' AFTER maLenhDieuPhoi,
  ADD KEY fk_pnk_kho (maKho),
  ADD CONSTRAINT fk_pnk_kho FOREIGN KEY (maKho) REFERENCES kho (maKho);

ALTER TABLE chitietdieuphoinhap
  ADD COLUMN maPNK VARCHAR(30) DEFAULT NULL COMMENT 'FK -> phieunhapkho(maPNK) Phiếu nhập kho thực hiện lô này' AFTER trangThai,
  ADD COLUMN slThucNhap DECIMAL(12,2) DEFAULT NULL COMMENT 'Số lượng thực nhập của riêng lô này' AFTER maPNK,
  ADD COLUMN soLuongChenhLech DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Số lượng chênh lệch của riêng lô này' AFTER slThucNhap,
  ADD COLUMN lyDoChenhLech VARCHAR(255) DEFAULT NULL COMMENT 'Lý do chênh lệch của riêng lô này' AFTER soLuongChenhLech,
  ADD COLUMN ghiChuNhap VARCHAR(500) DEFAULT NULL COMMENT 'Ghi chú nhập kho của riêng lô này' AFTER lyDoChenhLech,
  ADD KEY fk_ctdpn_pnk (maPNK),
  ADD CONSTRAINT fk_ctdpn_pnk FOREIGN KEY (maPNK) REFERENCES phieunhapkho (maPNK);

ALTER TABLE chitietphieunhap
  ADD COLUMN maChiTietLenh VARCHAR(30) DEFAULT NULL COMMENT 'FK -> chitietdieuphoinhap(maChiTiet) Lô hàng xếp vào ô kệ này' AFTER maPNK,
  DROP INDEX uq_ctpn_pnk_vitri,
  ADD UNIQUE KEY uq_ctpn_pnk_ctl_vitri (maPNK, maChiTietLenh, maViTri),
  ADD KEY fk_ctpn_ctdpn (maChiTietLenh),
  ADD CONSTRAINT fk_ctpn_ctdpn FOREIGN KEY (maChiTietLenh) REFERENCES chitietdieuphoinhap (maChiTiet);

UPDATE phieunhapkho pnk
JOIN chitietdieuphoinhap ct ON ct.maLenhDieuPhoi = pnk.maLenhDieuPhoi
SET pnk.maKho = ct.maKhoTiepNhan,
    ct.maPNK = pnk.maPNK,
    ct.slThucNhap = pnk.slThucNhap,
    ct.soLuongChenhLech = pnk.soLuongChenhLech,
    ct.lyDoChenhLech = pnk.lyDoChenhLech,
    ct.ghiChuNhap = pnk.ghiChu;

UPDATE chitietphieunhap ctpn
JOIN chitietdieuphoinhap ct ON ct.maPNK = ctpn.maPNK
SET ctpn.maChiTietLenh = ct.maChiTiet;

-- 4. Gỡ các cột đơn lô/đơn kho khỏi bảng cha lenhdieuphoinhap & mở rộng trạng thái 'Đang nhập kho'
ALTER TABLE lenhdieuphoinhap
  DROP FOREIGN KEY fk_ldpn_lonl,
  DROP FOREIGN KEY fk_ldpn_lotp,
  DROP FOREIGN KEY fk_ldpn_kho,
  DROP INDEX fk_ldpn_lonl,
  DROP INDEX fk_ldpn_lotp,
  DROP INDEX fk_ldpn_kho,
  DROP CONSTRAINT chk_ldpn_xor,
  DROP CONSTRAINT chk_ldpn_sl,
  DROP CONSTRAINT chk_ldpn_tt,
  DROP COLUMN maLoNL,
  DROP COLUMN maLoTP,
  DROP COLUMN maKhoTiepNhan,
  DROP COLUMN soLuongPhanBo,
  ADD CONSTRAINT chk_ldpn_tt CHECK (trangThai IN ('Chờ nhập kho', 'Đang nhập kho', 'Đã nhập kho', 'Đã hủy'));

-- 5. Gộp thử 1 lệnh mẫu đa lô (cùng phiếu PYCN_20261026_001 -> gom LDPN_20261026_001/002/003 về chung LDPN_20261026_001
--    và gom LDPN_20261022_001/002 cùng kho KHO_NVL_01 về chung LDPN_20261022_001) để demo đa lô & đa kho ngay
UPDATE chitietdieuphoinhap
SET maLenhDieuPhoi = 'LDPN_20261026_001'
WHERE maLenhDieuPhoi IN ('LDPN_20261026_002', 'LDPN_20261026_003');
DELETE FROM lenhdieuphoinhap
WHERE maLenhDieuPhoi IN ('LDPN_20261026_002', 'LDPN_20261026_003');

UPDATE chitietdieuphoinhap
SET maLenhDieuPhoi = 'LDPN_20261022_001'
WHERE maLenhDieuPhoi = 'LDPN_20261022_002';
DELETE FROM lenhdieuphoinhap
WHERE maLenhDieuPhoi = 'LDPN_20261022_002';

-- 6. Cập nhật lại 2 VIEW báo cáo chênh lệch nhập kho theo cấu trúc 1 phiếu nhập nhiều lô
CREATE OR REPLACE VIEW v_BaoCaoChenhLechNhapKhoNguyenLieu AS
SELECT
  pnk.maPNK, pnk.ngayNhapThucTe, pnk.maLenhDieuPhoi, k.tenKho,
  ct.maLoNL AS maLo, nl.tenNL, ct.soLuongPhanBo,
  COALESCE(ct.slThucNhap, pnk.slThucNhap) AS slThucNhap,
  ct.soLuongChenhLech, ct.lyDoChenhLech, nv.hoTen AS nguoiLap
FROM phieunhapkho pnk
JOIN chitietdieuphoinhap ct ON ct.maPNK = pnk.maPNK
JOIN kho k ON ct.maKhoTiepNhan = k.maKho
JOIN longuyenlieu lo ON ct.maLoNL = lo.maLoNL
JOIN nguyenlieu nl ON lo.maNL = nl.maNL
JOIN nhanvien nv ON pnk.nguoiLap = nv.maNV
WHERE ct.maLoNL IS NOT NULL AND pnk.trangThai = 'Hoàn tất';

CREATE OR REPLACE VIEW v_BaoCaoChenhLechNhapKho AS
SELECT
  pnk.maPNK, pnk.ngayNhapThucTe, pnk.maLenhDieuPhoi, k.tenKho,
  ct.maLoTP AS maLo, tp.tenTP, ct.soLuongPhanBo,
  COALESCE(ct.slThucNhap, pnk.slThucNhap) AS slThucNhap,
  ct.soLuongChenhLech, ct.lyDoChenhLech, nv.hoTen AS nguoiLap
FROM phieunhapkho pnk
JOIN chitietdieuphoinhap ct ON ct.maPNK = pnk.maPNK
JOIN kho k ON ct.maKhoTiepNhan = k.maKho
JOIN lothanhpham lo ON ct.maLoTP = lo.maLoTP
JOIN thanhpham tp ON lo.maTP = tp.maTP
JOIN nhanvien nv ON pnk.nguoiLap = nv.maNV
WHERE ct.maLoTP IS NOT NULL AND pnk.trangThai = 'Hoàn tất';

-- Bật lại kiểm tra khóa ngoại sau khi đã nạp đủ dữ liệu
SET FOREIGN_KEY_CHECKS = 1;
>>>>>>> 5a8f7fcbb17f090a6c524c1d35a2ab1252559baf
