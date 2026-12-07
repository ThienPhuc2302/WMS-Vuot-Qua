<?php
/**
 * =========================================================================
 * MODEL: mTaiKhoan
 * Chức năng: Quản lý tài khoản người dùng & Xác thực đăng nhập
 * Use Case: UC 1.5 - Quản lý tài khoản người dùng (Module 1)
 * Phụ trách: Quản trị viên (Role: VT01)
 * CSDL: quanlykho_vuotqua (taikhoan, nhanvien, vaitro, phanquyen, chucnang, kho)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks - Transaction & BCrypt
 * =========================================================================
 */
class mTaiKhoan {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua! Vui lòng kiểm tra dịch vụ MySQL trong XAMPP.");
        }
    }

    /**
     * Xác thực thông tin đăng nhập trực tiếp từ CSDL MySQL (dùng cho login.php)
     */
    public function kiemTraDangNhap($usernameOrEmail, $password) {
        if (empty($usernameOrEmail) || empty($password)) {
            return null;
        }

        $u = strtolower(trim($usernameOrEmail));

        try {
            $sql = "
                SELECT
                    tk.maTaiKhoan,
                    nv.maNV,
                    nv.hoTen,
                    tk.tenDangNhap,
                    tk.matKhau,
                    tk.maVaiTro,
                    vt.tenVaiTro,
                    nv.soDienThoai,
                    nv.email,
                    nv.maKho,
                    k.tenKho,
                    k.loaiKho,
                    k.dieuKienBaoQuan,
                    tk.trangThai
                FROM taikhoan tk
                INNER JOIN nhanvien nv ON tk.maNV = nv.maNV
                INNER JOIN vaitro vt ON tk.maVaiTro = vt.maVaiTro
                LEFT JOIN kho k ON nv.maKho = k.maKho
                WHERE (LOWER(tk.tenDangNhap) = :u1 OR LOWER(nv.email) = :u2)
                  AND tk.trangThai = 'Hoạt động'
                  AND vt.isDeleted = 0
                LIMIT 1
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':u1' => $u, ':u2' => $u]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && !empty($user['matKhau'])) {
                $isMatched = ($password === $user['matKhau']) || password_verify($password, $user['matKhau']);
                if ($isMatched) {
                    $maKho = ($user['maKho'] !== null && trim((string)$user['maKho']) !== '')
                        ? trim((string)$user['maKho'])
                        : null;
                    return [
                        'maTaiKhoan'  => $user['maTaiKhoan'],
                        'maNV'        => $user['maNV'],
                        'hoTen'       => $user['hoTen'],
                        'tenDangNhap' => $user['tenDangNhap'],
                        'email'       => $user['email'],
                        'soDienThoai' => $user['soDienThoai'] ?? '',
                        'maVaiTro'    => $user['maVaiTro'],
                        'vaiTro'      => $user['tenVaiTro'],
                        'maKho'           => $maKho,
                        'tenKho'          => $user['tenKho'] ?? null,
                        'loaiKho'         => $user['loaiKho'] ?? null,
                        'dieuKienBaoQuan' => $user['dieuKienBaoQuan'] ?? null
                    ];
                }
            }

            return null;
        } catch (PDOException $e) {
            throw new Exception("LỖI TRUY VẤN CSDL XÁC THỰC: " . $e->getMessage());
        }
    }

    /**
     * Alias giữ tương thích ngược
     */
    public function getAll() {
        return $this->getDSTaiKhoan();
    }

    /**
     * Lấy danh sách toàn bộ tài khoản kèm thông tin nhân viên, vai trò và kho phụ trách
     * (Tuyệt đối không SELECT cột matKhau trả ra giao diện)
     */
    public function getDSTaiKhoan() {
        $sql = "
            SELECT
                tk.maTaiKhoan,
                tk.maNV,
                tk.maVaiTro,
                tk.tenDangNhap,
                tk.ngayTao,
                tk.trangThai,
                nv.hoTen,
                nv.soDienThoai,
                nv.email,
                nv.maKho,
                k.tenKho,
                vt.tenVaiTro,
                vt.moTa AS moTaVaiTro
            FROM taikhoan tk
            INNER JOIN nhanvien nv ON tk.maNV = nv.maNV
            INNER JOIN vaitro vt ON tk.maVaiTro = vt.maVaiTro
            LEFT JOIN kho k ON nv.maKho = k.maKho
            ORDER BY tk.ngayTao DESC, tk.maTaiKhoan ASC
        ";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy chi tiết 1 tài khoản theo mã tài khoản (không gồm matKhau)
     */
    public function getTaiKhoanById($maTaiKhoan) {
        $sql = "
            SELECT
                tk.maTaiKhoan,
                tk.maNV,
                tk.maVaiTro,
                tk.tenDangNhap,
                tk.ngayTao,
                tk.trangThai,
                nv.hoTen,
                nv.soDienThoai,
                nv.email,
                nv.maKho,
                k.tenKho,
                vt.tenVaiTro,
                vt.moTa AS moTaVaiTro
            FROM taikhoan tk
            INNER JOIN nhanvien nv ON tk.maNV = nv.maNV
            INNER JOIN vaitro vt ON tk.maVaiTro = vt.maVaiTro
            LEFT JOIN kho k ON nv.maKho = k.maKho
            WHERE tk.maTaiKhoan = :maTK
            LIMIT 1
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maTK' => $maTaiKhoan]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /**
     * Tra mã tài khoản từ mã nhân viên (dùng xác định phiên Admin hiện tại nếu session chỉ có maNV)
     */
    public function getMaTaiKhoanByMaNV($maNV) {
        if (empty($maNV)) {
            return '';
        }
        $stmt = $this->conn->prepare("SELECT maTaiKhoan FROM taikhoan WHERE maNV = :maNV LIMIT 1");
        $stmt->execute([':maNV' => $maNV]);
        return (string)($stmt->fetchColumn() ?: '');
    }

    /**
     * Lấy danh sách vai trò đang hoạt động (isDeleted = 0)
     */
    public function getDSVaiTro() {
        $sql = "
            SELECT
                vt.maVaiTro,
                vt.tenVaiTro,
                vt.moTa,
                vt.laMacDinh
            FROM vaitro vt
            WHERE vt.isDeleted = 0
            ORDER BY vt.maVaiTro ASC
        ";
        $stmt = $this->conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['laMacDinh'] = (int)$r['laMacDinh'];
        }
        unset($r);
        return $rows;
    }

    /**
     * Đếm tổng số chức năng thực tế trong bảng chucnang
     */
    public function getTongSoChucNang() {
        $stmt = $this->conn->query("SELECT COUNT(*) FROM chucnang");
        return (int)$stmt->fetchColumn();
    }

    /**
     * Lấy danh sách nhân viên CHƯA được cấp tài khoản (đảm bảo ràng buộc 1-1 uq_tk_nv)
     */
    public function getDSNhanVienChuaCoTaiKhoan() {
        $sql = "
            SELECT
                nv.maNV,
                nv.hoTen,
                nv.vaiTro,
                nv.soDienThoai,
                nv.email,
                nv.maKho,
                k.tenKho
            FROM nhanvien nv
            LEFT JOIN taikhoan tk ON nv.maNV = tk.maNV
            LEFT JOIN kho k ON nv.maKho = k.maKho
            WHERE tk.maTaiKhoan IS NULL
            ORDER BY nv.maNV ASC
        ";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy danh sách kho vật lý cho bộ lọc phạm vi kho và gán kho nhân viên
     */
    public function getDSKho() {
        $sql = "SELECT maKho, tenKho, loaiKho, trangThai FROM kho ORDER BY maKho ASC";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Sinh mã tài khoản tiếp theo theo chuẩn TKxxx (TK001, TK002...)
     */
    public function generateNextMaTaiKhoan($forUpdate = false) {
        $sql = "
            SELECT MAX(CAST(SUBSTRING(maTaiKhoan, 3) AS UNSIGNED)) AS maxNum
            FROM taikhoan
            WHERE maTaiKhoan REGEXP '^TK[0-9]+$'
        " . ($forUpdate ? " FOR UPDATE" : "");

        $stmt = $this->conn->query($sql);
        $maxNum = (int)($stmt->fetchColumn() ?: 0);
        return 'TK' . str_pad((string)($maxNum + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Subflow 1: Thêm tài khoản mới (Transaction + BCrypt + Chọn nhân viên đã có hồ sơ)
     */
    public function themTaiKhoan(array $data) {
        $tenDangNhap    = trim((string)($data['tenDangNhap'] ?? ''));
        $maNV           = trim((string)($data['maNV'] ?? ''));
        $maVaiTro       = trim((string)($data['maVaiTro'] ?? ''));
        $trangThai      = trim((string)($data['trangThai'] ?? 'Hoạt động'));
        $matKhau        = (string)($data['matKhau'] ?? '');
        $xacNhanMatKhau = (string)($data['xacNhanMatKhau'] ?? '');

        $validStatuses = ['Hoạt động', 'Khóa', 'Chờ kích hoạt'];

        if ($tenDangNhap === '' || $maNV === '' || $maVaiTro === '' || $matKhau === '' || $xacNhanMatKhau === '') {
            throw new Exception("Vui lòng điền đầy đủ các thông tin bắt buộc (*).");
        }
        if (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $tenDangNhap)) {
            throw new Exception("Tên đăng nhập phải từ 3–50 ký tự, chỉ gồm chữ không dấu, số và ký tự '_', '.', '-'.");
        }
        if (strlen($matKhau) < 6) {
            throw new Exception("Mật khẩu phải có tối thiểu 6 ký tự.");
        }
        if ($matKhau !== $xacNhanMatKhau) {
            throw new Exception("Mật khẩu xác nhận không khớp. Vui lòng kiểm tra lại.");
        }
        if (!in_array($trangThai, $validStatuses, true)) {
            throw new Exception("Trạng thái tài khoản không hợp lệ.");
        }

        $this->conn->beginTransaction();
        try {
            // 1. Kiểm tra vai trò tồn tại và chưa bị xóa mềm
            $stmtVT = $this->conn->prepare("SELECT maVaiTro FROM vaitro WHERE maVaiTro = :maVT AND isDeleted = 0 LIMIT 1");
            $stmtVT->execute([':maVT' => $maVaiTro]);
            if (!$stmtVT->fetchColumn()) {
                throw new Exception("Vai trò phân quyền '{$maVaiTro}' không tồn tại hoặc đã bị vô hiệu hóa.");
            }

            // 2. Kiểm tra trùng tên đăng nhập (UNIQUE uq_tk_user)
            $stmtCheckUser = $this->conn->prepare("SELECT maTaiKhoan FROM taikhoan WHERE LOWER(tenDangNhap) = LOWER(:username) LIMIT 1");
            $stmtCheckUser->execute([':username' => $tenDangNhap]);
            if ($stmtCheckUser->fetchColumn()) {
                throw new Exception("Tên đăng nhập '{$tenDangNhap}' đã tồn tại trong CSDL. Vui lòng chọn tên khác.");
            }

            // 3. Kiểm tra nhân viên tồn tại và chưa có tài khoản
            $stmtNV = $this->conn->prepare("SELECT maNV FROM nhanvien WHERE maNV = :maNV FOR UPDATE");
            $stmtNV->execute([':maNV' => $maNV]);
            if (!$stmtNV->fetch(PDO::FETCH_ASSOC)) {
                throw new Exception("Hồ sơ nhân viên '{$maNV}' không tồn tại trong hệ thống.");
            }

            $stmtCheckNV = $this->conn->prepare("SELECT maTaiKhoan FROM taikhoan WHERE maNV = :maNV LIMIT 1");
            $stmtCheckNV->execute([':maNV' => $maNV]);
            if ($stmtCheckNV->fetchColumn()) {
                throw new Exception("Nhân viên '{$maNV}' đã được cấp tài khoản trước đó.");
            }

            // 4. Sinh mã tài khoản mới & mã hóa mật khẩu
            $maTaiKhoanMoi = $this->generateNextMaTaiKhoan(true);
            $matKhauHash   = password_hash($matKhau, PASSWORD_BCRYPT);

            $stmtInsert = $this->conn->prepare("
                INSERT INTO taikhoan (maTaiKhoan, maNV, maVaiTro, tenDangNhap, matKhau, ngayTao, trangThai)
                VALUES (:maTK, :maNV, :maVT, :username, :passwordHash, NOW(), :trangThai)
            ");
            $stmtInsert->execute([
                ':maTK'         => $maTaiKhoanMoi,
                ':maNV'         => $maNV,
                ':maVT'         => $maVaiTro,
                ':username'     => $tenDangNhap,
                ':passwordHash' => $matKhauHash,
                ':trangThai'    => $trangThai
            ]);

            // 5. Đồng bộ chức danh tham chiếu trong bảng nhanvien
            $stmtSyncNV = $this->conn->prepare("UPDATE nhanvien SET vaiTro = :maVT WHERE maNV = :maNV");
            $stmtSyncNV->execute([
                ':maVT' => $maVaiTro,
                ':maNV' => $maNV
            ]);

            $this->conn->commit();
            return $this->getTaiKhoanById($maTaiKhoanMoi);
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Subflow 2: Cập nhật thông tin tài khoản (Vai trò, Trạng thái, Đặt lại mật khẩu tùy chọn)
     * Khóa cố định maTaiKhoan, tenDangNhap và maNV theo nghiệp vụ
     */
    public function capNhatTaiKhoan($maTaiKhoan, array $data, $currentAdminMaTK = '') {
        $maTaiKhoan     = trim((string)$maTaiKhoan);
        $maVaiTro       = trim((string)($data['maVaiTro'] ?? ''));
        $trangThai      = trim((string)($data['trangThai'] ?? ''));
        $matKhauMoi     = (string)($data['matKhau'] ?? '');
        $xacNhanMatKhau = (string)($data['xacNhanMatKhau'] ?? '');

        $validStatuses = ['Hoạt động', 'Khóa', 'Chờ kích hoạt'];

        if ($maTaiKhoan === '' || $maVaiTro === '' || $trangThai === '') {
            throw new Exception("Thiếu thông tin bắt buộc khi cập nhật tài khoản.");
        }
        if (!in_array($trangThai, $validStatuses, true)) {
            throw new Exception("Trạng thái tài khoản không hợp lệ.");
        }
        if ($currentAdminMaTK !== '' && $maTaiKhoan === $currentAdminMaTK && $trangThai !== 'Hoạt động') {
            throw new Exception("Không thể tự khóa hoặc vô hiệu hóa tài khoản Quản trị viên đang đăng nhập phiên hiện tại.");
        }
        if ($currentAdminMaTK !== '' && $maTaiKhoan === $currentAdminMaTK && $maVaiTro !== 'VT01') {
            throw new Exception("Không thể tự thay đổi vai trò Quản trị viên của tài khoản đang đăng nhập phiên hiện tại.");
        }

        $coDoiMatKhau = ($matKhauMoi !== '' || $xacNhanMatKhau !== '');
        if ($coDoiMatKhau) {
            if (strlen($matKhauMoi) < 6) {
                throw new Exception("Mật khẩu mới phải có tối thiểu 6 ký tự.");
            }
            if ($matKhauMoi !== $xacNhanMatKhau) {
                throw new Exception("Mật khẩu mới nhập lại không khớp.");
            }
        }

        $this->conn->beginTransaction();
        try {
            $stmtLock = $this->conn->prepare("
                SELECT maTaiKhoan, maNV, trangThai
                FROM taikhoan
                WHERE maTaiKhoan = :maTK
                FOR UPDATE
            ");
            $stmtLock->execute([':maTK' => $maTaiKhoan]);
            $existing = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                throw new Exception("Không tìm thấy tài khoản '{$maTaiKhoan}' trong hệ thống.");
            }

            $stmtVT = $this->conn->prepare("SELECT maVaiTro FROM vaitro WHERE maVaiTro = :maVT AND isDeleted = 0 LIMIT 1");
            $stmtVT->execute([':maVT' => $maVaiTro]);
            if (!$stmtVT->fetchColumn()) {
                throw new Exception("Vai trò phân quyền '{$maVaiTro}' không tồn tại hoặc đã bị vô hiệu hóa.");
            }

            if ($coDoiMatKhau) {
                $stmtUpdate = $this->conn->prepare("
                    UPDATE taikhoan
                    SET maVaiTro = :maVT, trangThai = :trangThai, matKhau = :passwordHash
                    WHERE maTaiKhoan = :maTK
                ");
                $stmtUpdate->execute([
                    ':maVT'         => $maVaiTro,
                    ':trangThai'    => $trangThai,
                    ':passwordHash' => password_hash($matKhauMoi, PASSWORD_BCRYPT),
                    ':maTK'         => $maTaiKhoan
                ]);
            } else {
                $stmtUpdate = $this->conn->prepare("
                    UPDATE taikhoan
                    SET maVaiTro = :maVT, trangThai = :trangThai
                    WHERE maTaiKhoan = :maTK
                ");
                $stmtUpdate->execute([
                    ':maVT'      => $maVaiTro,
                    ':trangThai' => $trangThai,
                    ':maTK'      => $maTaiKhoan
                ]);
            }

            // Đồng bộ vaiTro tham chiếu trên nhanvien
            $stmtSyncNV = $this->conn->prepare("UPDATE nhanvien SET vaiTro = :maVT WHERE maNV = :maNV");
            $stmtSyncNV->execute([
                ':maVT' => $maVaiTro,
                ':maNV' => $existing['maNV']
            ]);

            $this->conn->commit();
            return $this->getTaiKhoanById($maTaiKhoan);
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Subflow 3: Khóa / Mở khóa (hoặc kích hoạt) tài khoản
     */
    public function doiTrangThaiKhoa($maTaiKhoan, $trangThaiMoi, $currentAdminMaTK = '') {
        $maTaiKhoan   = trim((string)$maTaiKhoan);
        $trangThaiMoi = trim((string)$trangThaiMoi);

        if ($maTaiKhoan === '' || !in_array($trangThaiMoi, ['Hoạt động', 'Khóa'], true)) {
            throw new Exception("Yêu cầu thay đổi trạng thái tài khoản không hợp lệ.");
        }
        if ($currentAdminMaTK !== '' && $maTaiKhoan === $currentAdminMaTK && $trangThaiMoi === 'Khóa') {
            throw new Exception("Không thể tự khóa tài khoản Quản trị viên đang đăng nhập hệ thống!");
        }

        $this->conn->beginTransaction();
        try {
            $stmtLock = $this->conn->prepare("
                SELECT maTaiKhoan, tenDangNhap, trangThai
                FROM taikhoan
                WHERE maTaiKhoan = :maTK
                FOR UPDATE
            ");
            $stmtLock->execute([':maTK' => $maTaiKhoan]);
            $existing = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$existing) {
                throw new Exception("Không tìm thấy tài khoản '{$maTaiKhoan}' trong hệ thống.");
            }

            $stmtUpdate = $this->conn->prepare("
                UPDATE taikhoan
                SET trangThai = :trangThai
                WHERE maTaiKhoan = :maTK
            ");
            $stmtUpdate->execute([
                ':trangThai' => $trangThaiMoi,
                ':maTK'      => $maTaiKhoan
            ]);

            $this->conn->commit();
            return $this->getTaiKhoanById($maTaiKhoan);
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}
