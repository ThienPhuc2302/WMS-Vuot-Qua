<?php
/**
 * =========================================================================
 * MODEL: mHoSo
 * Chức năng: Truy vấn và cập nhật hồ sơ cá nhân & mật khẩu người dùng
 *            (100% MySQL thật trên các bảng taikhoan, nhanvien, vaitro, kho)
 * =========================================================================
 */
class mHoSo {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Lấy đầy đủ thông tin hồ sơ của nhân viên đang đăng nhập.
     */
    public function getProfileByMaNV(string $maNV): ?array {
        $sql = "
            SELECT
                nv.maNV,
                nv.hoTen,
                nv.soDienThoai,
                nv.email,
                nv.maKho,
                tk.maTaiKhoan,
                tk.tenDangNhap,
                tk.maVaiTro,
                tk.ngayTao,
                tk.trangThai,
                vt.tenVaiTro,
                k.tenKho,
                k.loaiKho
            FROM taikhoan tk
            INNER JOIN nhanvien nv ON tk.maNV = nv.maNV
            INNER JOIN vaitro vt ON tk.maVaiTro = vt.maVaiTro
            LEFT JOIN kho k ON nv.maKho = k.maKho
            WHERE tk.maNV = :maNV
            LIMIT 1
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maNV' => $maNV]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Kiểm tra số điện thoại đã tồn tại ở nhân viên khác chưa (UNIQUE uq_nv_sdt).
     */
    public function isPhoneTaken(string $soDienThoai, string $excludeMaNV): bool {
        $sql = "SELECT 1 FROM nhanvien WHERE soDienThoai = :soDienThoai AND maNV <> :maNV LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':soDienThoai' => $soDienThoai,
            ':maNV'        => $excludeMaNV,
        ]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Kiểm tra email đã tồn tại ở nhân viên khác chưa (UNIQUE uq_nv_email).
     */
    public function isEmailTaken(string $email, string $excludeMaNV): bool {
        $sql = "SELECT 1 FROM nhanvien WHERE LOWER(email) = LOWER(:email) AND maNV <> :maNV LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':email' => $email,
            ':maNV'  => $excludeMaNV,
        ]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Cập nhật họ tên, số điện thoại, email trong bảng nhanvien.
     */
    public function updateInfo(string $maNV, string $hoTen, string $soDienThoai, string $email): bool {
        $sql = "
            UPDATE nhanvien
            SET hoTen = :hoTen,
                soDienThoai = :soDienThoai,
                email = :email
            WHERE maNV = :maNV
        ";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':hoTen'       => $hoTen,
            ':soDienThoai' => $soDienThoai,
            ':email'       => $email,
            ':maNV'        => $maNV,
        ]);
    }

    /**
     * Lấy mật khẩu hiện tại trong bảng taikhoan theo maNV.
     */
    public function getPasswordByMaNV(string $maNV): ?string {
        $sql = "SELECT matKhau FROM taikhoan WHERE maNV = :maNV LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maNV' => $maNV]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string)$val : null;
    }

    /**
     * Cập nhật mật khẩu đã băm (password_hash) vào bảng taikhoan.
     */
    public function updatePassword(string $maNV, string $hashedPassword): bool {
        $sql = "UPDATE taikhoan SET matKhau = :matKhau WHERE maNV = :maNV";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':matKhau' => $hashedPassword,
            ':maNV'    => $maNV,
        ]);
    }
}
