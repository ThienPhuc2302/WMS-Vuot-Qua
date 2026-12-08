<?php
/**
 * =========================================================================
 * MODEL: mThongTinKho
 * Chức năng: Truy xuất thông tin kho phụ trách, nhân sự trực kho, đầu việc
 *            đang chờ, thống kê vị trí kệ và tồn kho FEFO theo mã kho.
 * CSDL: quanlykho_vuotqua (100% Real MySQL Data - Zero Defensive Fallbacks)
 * =========================================================================
 */
class mThongTinKho {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua.");
        }
    }

    public function getKhoInfo(string $maKho): ?array {
        $sql = "
            SELECT
                k.maKho,
                k.tenKho,
                k.loaiKho,
                k.dieuKienBaoQuan,
                k.diaChi,
                k.nguoiQuanLy,
                COALESCE(ql.hoTen, k.nguoiQuanLy) AS tenNguoiQuanLy,
                k.sucChuaToiDa,
                k.sucChuaHienTai,
                k.trangThai
            FROM kho k
            LEFT JOIN nhanvien ql ON k.nguoiQuanLy = ql.maNV
            WHERE k.maKho = :maKho
            LIMIT 1
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maKho' => $maKho]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getNhanSuKho(string $maKho): array {
        $sql = "
            SELECT
                nv.maNV,
                nv.hoTen,
                nv.soDienThoai,
                nv.email,
                COALESCE(vt.tenVaiTro, nv.vaiTro) AS vaiTro
            FROM nhanvien nv
            LEFT JOIN taikhoan tk ON nv.maNV = tk.maNV
            LEFT JOIN vaitro vt ON tk.maVaiTro = vt.maVaiTro
            WHERE nv.maKho = :maKho
            ORDER BY nv.hoTen ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maKho' => $maKho]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getViecCanLam(string $maKho): array {
        $stmtNhap = $this->conn->prepare("
            SELECT COUNT(DISTINCT maLenhDieuPhoi)
            FROM chitietdieuphoinhap
            WHERE maKhoTiepNhan = :maKho
              AND trangThai IN ('Chờ nhập kho', 'Chờ nhập')
        ");
        $stmtNhap->execute([':maKho' => $maKho]);
        $lenhChoNhap = (int)$stmtNhap->fetchColumn();

        $stmtXuat = $this->conn->prepare("
            SELECT COUNT(*)
            FROM lenhdieuphoixuat
            WHERE maKho = :maKho
              AND trangThai IN ('Chờ xuất kho', 'Chờ xuất')
        ");
        $stmtXuat->execute([':maKho' => $maKho]);
        $lenhChoXuat = (int)$stmtXuat->fetchColumn();

        $stmtHuy = $this->conn->prepare("
            SELECT COUNT(*)
            FROM denghitieuhuy dn
            INNER JOIN tonkho t ON dn.maTonKho = t.maTonKho
            INNER JOIN vitrikho v ON t.maViTri = v.maViTri
            WHERE v.maKho = :maKho
              AND dn.trangThai = 'Đã duyệt'
        ");
        $stmtHuy->execute([':maKho' => $maKho]);
        $deNghiTieuHuy = (int)$stmtHuy->fetchColumn();

        return [
            'lenhChoNhap'   => $lenhChoNhap,
            'lenhChoXuat'   => $lenhChoXuat,
            'deNghiTieuHuy' => $deNghiTieuHuy
        ];
    }

    public function getThongKeViTri(string $maKho): array {
        $sql = "
            SELECT
                COUNT(*) AS tongKe,
                SUM(CASE WHEN trangThaiChuaHang IN ('Khóa', 'Bảo trì') OR trangThaiSuDung IN ('Khóa', 'Bảo trì') THEN 1 ELSE 0 END) AS khoaBaoTri,
                SUM(CASE WHEN trangThaiChuaHang NOT IN ('Khóa', 'Bảo trì') AND trangThaiSuDung = 'Trống' THEN 1 ELSE 0 END) AS trong,
                SUM(CASE WHEN trangThaiChuaHang NOT IN ('Khóa', 'Bảo trì') AND trangThaiSuDung = 'Đang chứa' THEN 1 ELSE 0 END) AS dangChua,
                SUM(CASE WHEN trangThaiChuaHang NOT IN ('Khóa', 'Bảo trì') AND trangThaiSuDung = 'Đầy' THEN 1 ELSE 0 END) AS day
            FROM vitrikho
            WHERE maKho = :maKho
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maKho' => $maKho]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        return [
            'tongKe'     => (int)($row['tongKe'] ?? 0),
            'trong'      => (int)($row['trong'] ?? 0),
            'dangChua'   => (int)($row['dangChua'] ?? 0),
            'day'        => (int)($row['day'] ?? 0),
            'khoaBaoTri' => (int)($row['khoaBaoTri'] ?? 0)
        ];
    }

    public function getDanhSachLoTonKho(string $maKho): array {
        $sql = "
            SELECT
                t.maTonKho,
                t.maViTri,
                COALESCE(t.maLoNL, t.maLoTP) AS maLo,
                CASE WHEN t.maLoNL IS NOT NULL THEN 'NL' ELSE 'TP' END AS loaiHang,
                COALESCE(nl.maNL, tp.maTP) AS maHang,
                COALESCE(nl.tenNL, tp.tenTP) AS tenHang,
                COALESCE(nl.donViTinh, tp.donViTinh) AS donViTinh,
                t.slTon,
                t.soLuongTamGiu,
                GREATEST(0, t.slTon - t.soLuongTamGiu) AS khaDung,
                COALESCE(lnl.hanSuDung, ltp.hanSuDung) AS hanSuDung,
                t.trangThai
            FROM tonkho t
            INNER JOIN vitrikho v ON t.maViTri = v.maViTri
            LEFT JOIN longuyenlieu lnl ON t.maLoNL = lnl.maLoNL
            LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
            LEFT JOIN lothanhpham ltp ON t.maLoTP = ltp.maLoTP
            LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
            WHERE v.maKho = :maKho
              AND t.slTon > 0
            ORDER BY COALESCE(lnl.hanSuDung, ltp.hanSuDung) ASC, t.maTonKho ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maKho' => $maKho]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
