<?php
/**
 * =========================================================================
 * MODEL: mVaiTro
 * Chức năng: Quản lý vai trò và phân quyền (UC 2.5 - Module 2)
 * Phụ trách: Quản trị viên (Role: VT01)
 * CSDL: quanlykho_vuotqua (vaitro, chucnang, phanquyen, taikhoan)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks - Transaction & Soft Delete
 * =========================================================================
 */
class mVaiTro {
    private $conn;

    // Mã vai trò quản trị tối cao và mã chức năng Quản lý vai trò & phân quyền
    const ADMIN_ROLE_ID = 'VT01';
    const RBAC_FUNC_ID  = 'CN009';

    // Bản đồ hành động hợp lệ (Capability Map) cho đủ 27 chức năng độc lập
    const CAPABILITY_MAP = [
        'CN001' => ['xem', 'them', 'sua', 'xoa'],
        'CN002' => ['xem', 'them', 'sua', 'xoa'],
        'CN003' => ['xem', 'them', 'sua', 'duyet'],
        'CN004' => ['xem', 'them'],
        'CN005' => ['xem', 'them', 'sua', 'xoa'],
        'CN006' => ['xem'],
        'CN007' => ['xem', 'them'],
        'CN008' => ['xem', 'them', 'sua', 'duyet'],
        'CN009' => ['xem', 'them', 'sua', 'xoa', 'duyet'],
        'CN010' => ['xem', 'them', 'sua', 'duyet'],
        'CN011' => ['xem', 'them', 'sua', 'xoa'],
        'CN012' => ['xem', 'them', 'sua', 'duyet'],
        'CN013' => ['xem', 'them', 'sua'],
        'CN014' => ['xem', 'duyet'],
        'CN015' => ['xem', 'them', 'sua'],
        'CN016' => ['xem', 'them', 'sua'],
        'CN017' => ['xem', 'them', 'sua', 'duyet'],
        'CN018' => ['xem', 'them', 'sua'],
        'CN019' => ['xem', 'them'],
        'CN020' => ['xem', 'them'],
        'CN021' => ['xem', 'them', 'sua'],
        'CN022' => ['xem', 'them'],
        'CN023' => ['xem', 'them', 'sua', 'duyet'],
        'CN024' => ['xem', 'duyet'],
        'CN025' => ['xem', 'them', 'sua', 'duyet'],
        'CN026' => ['xem'],
        'CN027' => ['xem']
    ];

    /**
     * Trả về bản đồ hành động hợp lệ cho từng chức năng (dùng chung Backend & Frontend)
     */
    public function getCapabilityMap() {
        return self::CAPABILITY_MAP;
    }

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua!");
        }
    }

    /**
     * Lấy danh sách vai trò chưa bị xóa mềm kèm số người dùng (kể cả TK khóa) và số chức năng được cấp
     */
    public function getDSVaiTro() {
        $sql = "
            SELECT
                vt.maVaiTro,
                vt.tenVaiTro,
                vt.moTa,
                vt.ngayTao,
                vt.laMacDinh,
                vt.isDeleted,
                (SELECT COUNT(*) FROM taikhoan tk WHERE tk.maVaiTro = vt.maVaiTro) AS soNguoiDung,
                (SELECT COUNT(*) FROM phanquyen pq WHERE pq.maVaiTro = vt.maVaiTro AND pq.xem = 1) AS soChucNang
            FROM vaitro vt
            WHERE vt.isDeleted = 0
            ORDER BY vt.laMacDinh DESC, vt.maVaiTro ASC
        ";
        $stmt = $this->conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $r['laMacDinh']   = (int)$r['laMacDinh'];
            $r['isDeleted']   = (int)$r['isDeleted'];
            $r['soNguoiDung'] = (int)$r['soNguoiDung'];
            $r['soChucNang']  = (int)$r['soChucNang'];
        }
        unset($r);

        return $rows;
    }

    /**
     * Lấy chi tiết 1 vai trò (chưa bị xóa mềm)
     */
    public function getVaiTroById($maVaiTro) {
        $sql = "
            SELECT
                vt.maVaiTro,
                vt.tenVaiTro,
                vt.moTa,
                vt.ngayTao,
                vt.laMacDinh,
                vt.isDeleted,
                (SELECT COUNT(*) FROM taikhoan tk WHERE tk.maVaiTro = vt.maVaiTro) AS soNguoiDung,
                (SELECT COUNT(*) FROM phanquyen pq WHERE pq.maVaiTro = vt.maVaiTro AND pq.xem = 1) AS soChucNang
            FROM vaitro vt
            WHERE vt.maVaiTro = :maVT AND vt.isDeleted = 0
            LIMIT 1
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maVT' => $maVaiTro]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $row['laMacDinh']   = (int)$row['laMacDinh'];
        $row['isDeleted']   = (int)$row['isDeleted'];
        $row['soNguoiDung'] = (int)$row['soNguoiDung'];
        $row['soChucNang']  = (int)$row['soChucNang'];
        return $row;
    }

    /**
     * Lấy toàn bộ danh mục chức năng thuộc các phân hệ
     */
    public function getDSChucNang() {
        $sql = "
            SELECT maChucNang, tenChucNang, maModule, tenModule
            FROM chucnang
            ORDER BY maModule ASC, maChucNang ASC
        ";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy ma trận phân quyền của toàn bộ vai trò đang hoạt động (dạng map: maVaiTro => [maChucNang => {...}])
     */
    public function getAllPhanQuyenMap() {
        $sql = "
            SELECT pq.maVaiTro, pq.maChucNang, pq.xem, pq.them, pq.sua, pq.xoa, pq.duyet
            FROM phanquyen pq
            INNER JOIN vaitro vt ON pq.maVaiTro = vt.maVaiTro
            WHERE vt.isDeleted = 0
        ";
        $stmt = $this->conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $r) {
            $map[$r['maVaiTro']][$r['maChucNang']] = [
                'xem'   => (int)$r['xem'],
                'them'  => (int)$r['them'],
                'sua'   => (int)$r['sua'],
                'xoa'   => (int)$r['xoa'],
                'duyet' => (int)$r['duyet']
            ];
        }
        return $map;
    }

    /**
     * Lấy ma trận phân quyền của riêng 1 vai trò (dùng cho AJAX hoặc làm mới cache session)
     */
    public function getQuyenTheoVaiTro($maVaiTro) {
        $sql = "
            SELECT maChucNang, xem, them, sua, xoa, duyet
            FROM phanquyen
            WHERE maVaiTro = :maVT
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maVT' => $maVaiTro]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $result = [];
        foreach ($rows as $r) {
            $result[$r['maChucNang']] = [
                'xem'   => (int)$r['xem'],
                'them'  => (int)$r['them'],
                'sua'   => (int)$r['sua'],
                'xoa'   => (int)$r['xoa'],
                'duyet' => (int)$r['duyet']
            ];
        }
        return $result;
    }

    /**
     * Sinh mã vai trò tiếp theo theo chuẩn VTxx (tính cả vai trò đã xóa mềm để không trùng PK)
     */
    public function generateNextMaVaiTro($forUpdate = false) {
        $sql = "
            SELECT MAX(CAST(SUBSTRING(maVaiTro, 3) AS UNSIGNED)) AS maxNum
            FROM vaitro
            WHERE maVaiTro REGEXP '^VT[0-9]+$'
        " . ($forUpdate ? " FOR UPDATE" : "");

        $stmt   = $this->conn->query($sql);
        $maxNum = (int)($stmt->fetchColumn() ?: 0);
        return 'VT' . str_pad((string)($maxNum + 1), 2, '0', STR_PAD_LEFT);
    }

    /**
     * Kiểm tra trùng tên vai trò (không phân biệt hoa thường, tính cả vai trò đã xóa mềm)
     */
    public function kiemTraTrungTen($tenVaiTro, $excludeMaVaiTro = null) {
        $sql = "SELECT maVaiTro FROM vaitro WHERE LOWER(TRIM(tenVaiTro)) = LOWER(:ten)";
        $params = [':ten' => trim($tenVaiTro)];

        if ($excludeMaVaiTro !== null && $excludeMaVaiTro !== '') {
            $sql .= " AND maVaiTro <> :excludeMaVT";
            $params[':excludeMaVT'] = $excludeMaVaiTro;
        }
        $sql .= " LIMIT 1";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Đếm số tài khoản đang gắn với vai trò (tính cả tài khoản bị khóa)
     */
    public function demSoUserDangDung($maVaiTro) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM taikhoan WHERE maVaiTro = :maVT");
        $stmt->execute([':maVT' => $maVaiTro]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Subflow 1: Thêm vai trò mới
     */
    public function themVaiTro($tenVaiTro, $moTa = '') {
        $tenVaiTro = trim((string)$tenVaiTro);
        $moTa      = trim((string)$moTa);

        if ($tenVaiTro === '') {
            throw new Exception("Vui lòng không bỏ trống trường này.");
        }
        if (mb_strlen($tenVaiTro, 'UTF-8') > 100) {
            throw new Exception("Tên vai trò không được vượt quá 100 ký tự.");
        }
        if (mb_strlen($moTa, 'UTF-8') > 255) {
            throw new Exception("Mô tả vai trò không được vượt quá 255 ký tự.");
        }

        $this->conn->beginTransaction();
        try {
            if ($this->kiemTraTrungTen($tenVaiTro)) {
                throw new Exception("Tên vai trò đã tồn tại trong hệ thống. Vui lòng chọn tên khác.");
            }

            $maVaiTroMoi = $this->generateNextMaVaiTro(true);

            $stmtInsert = $this->conn->prepare("
                INSERT INTO vaitro (maVaiTro, tenVaiTro, moTa, ngayTao, laMacDinh, isDeleted)
                VALUES (:maVT, :tenVT, :moTa, CURDATE(), 0, 0)
            ");
            $stmtInsert->execute([
                ':maVT'  => $maVaiTroMoi,
                ':tenVT' => $tenVaiTro,
                ':moTa'  => ($moTa !== '' ? $moTa : null)
            ]);

            $this->conn->commit();
            return $this->getVaiTroById($maVaiTroMoi);
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Subflow 2: Sửa thông tin vai trò
     * Vai trò mặc định (laMacDinh = 1): khóa cứng Tên vai trò, chỉ cập nhật Mô tả
     */
    public function suaVaiTro($maVaiTro, $tenVaiTro, $moTa = '') {
        $maVaiTro  = trim((string)$maVaiTro);
        $tenVaiTro = trim((string)$tenVaiTro);
        $moTa      = trim((string)$moTa);

        if ($maVaiTro === '') {
            throw new Exception("Không xác định được vai trò cần cập nhật.");
        }
        if (mb_strlen($moTa, 'UTF-8') > 255) {
            throw new Exception("Mô tả vai trò không được vượt quá 255 ký tự.");
        }

        $this->conn->beginTransaction();
        try {
            $stmtLock = $this->conn->prepare("
                SELECT maVaiTro, tenVaiTro, laMacDinh, isDeleted
                FROM vaitro
                WHERE maVaiTro = :maVT
                FOR UPDATE
            ");
            $stmtLock->execute([':maVT' => $maVaiTro]);
            $existing = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$existing || (int)$existing['isDeleted'] === 1) {
                throw new Exception("Vai trò không tồn tại hoặc đã bị xóa.");
            }

            $laMacDinh = (int)$existing['laMacDinh'] === 1;

            if ($laMacDinh) {
                $stmtUpdate = $this->conn->prepare("
                    UPDATE vaitro SET moTa = :moTa WHERE maVaiTro = :maVT
                ");
                $stmtUpdate->execute([
                    ':moTa' => ($moTa !== '' ? $moTa : null),
                    ':maVT' => $maVaiTro
                ]);
            } else {
                if ($tenVaiTro === '') {
                    throw new Exception("Vui lòng không bỏ trống trường này.");
                }
                if (mb_strlen($tenVaiTro, 'UTF-8') > 100) {
                    throw new Exception("Tên vai trò không được vượt quá 100 ký tự.");
                }
                if ($this->kiemTraTrungTen($tenVaiTro, $maVaiTro)) {
                    throw new Exception("Tên vai trò đã tồn tại trong hệ thống. Vui lòng chọn tên khác.");
                }

                $stmtUpdate = $this->conn->prepare("
                    UPDATE vaitro
                    SET tenVaiTro = :tenVT, moTa = :moTa
                    WHERE maVaiTro = :maVT
                ");
                $stmtUpdate->execute([
                    ':tenVT' => $tenVaiTro,
                    ':moTa'  => ($moTa !== '' ? $moTa : null),
                    ':maVT'  => $maVaiTro
                ]);
            }

            $this->conn->commit();
            return $this->getVaiTroById($maVaiTro);
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Subflow 3: Xóa mềm vai trò (isDeleted = 1)
     * Chặn xóa vai trò mặc định hoặc vai trò vẫn còn tài khoản gán (kể cả TK khóa)
     */
    public function xoaMemVaiTro($maVaiTro) {
        $maVaiTro = trim((string)$maVaiTro);
        if ($maVaiTro === '') {
            throw new Exception("Không xác định được vai trò cần xóa.");
        }

        $this->conn->beginTransaction();
        try {
            $stmtLock = $this->conn->prepare("
                SELECT maVaiTro, tenVaiTro, laMacDinh, isDeleted
                FROM vaitro
                WHERE maVaiTro = :maVT
                FOR UPDATE
            ");
            $stmtLock->execute([':maVT' => $maVaiTro]);
            $existing = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$existing || (int)$existing['isDeleted'] === 1) {
                throw new Exception("Vai trò không tồn tại hoặc đã bị xóa trước đó.");
            }

            if ((int)$existing['laMacDinh'] === 1) {
                throw new Exception("Không thể xóa vai trò mặc định của hệ thống.");
            }

            $soNguoiDung = $this->demSoUserDangDung($maVaiTro);
            if ($soNguoiDung > 0) {
                throw new Exception("Không thể xóa! Đang có {$soNguoiDung} người dùng mang vai trò này. Vui lòng gán người dùng sang vai trò khác trước khi xóa.");
            }

            $stmtSoftDelete = $this->conn->prepare("UPDATE vaitro SET isDeleted = 1 WHERE maVaiTro = :maVT");
            $stmtSoftDelete->execute([':maVT' => $maVaiTro]);

            $stmtClearPerm = $this->conn->prepare("DELETE FROM phanquyen WHERE maVaiTro = :maVT");
            $stmtClearPerm->execute([':maVT' => $maVaiTro]);

            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Subflow 4: Lưu ma trận phân quyền của vai trò trong 1 Transaction
     * - Bắt buộc đảm bảo ràng buộc chk_pq_logic: có Thêm/Sửa/Xóa/Duyệt thì Xem = 1
     * - Chặn gỡ quyền Quản lý vai trò và phân quyền (CN009) của Quản trị viên (VT01)
     */
    public function luuMaTranPhanQuyen($maVaiTro, array $matrixInput) {
        $maVaiTro = trim((string)$maVaiTro);
        if ($maVaiTro === '') {
            throw new Exception("Không xác định được vai trò cần phân quyền.");
        }

        $this->conn->beginTransaction();
        try {
            $stmtLock = $this->conn->prepare("
                SELECT maVaiTro, tenVaiTro, isDeleted
                FROM vaitro
                WHERE maVaiTro = :maVT
                FOR UPDATE
            ");
            $stmtLock->execute([':maVT' => $maVaiTro]);
            $role = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$role || (int)$role['isDeleted'] === 1) {
                throw new Exception("Vai trò không tồn tại hoặc đã bị xóa.");
            }

            $validFuncs = $this->conn->query("SELECT maChucNang FROM chucnang")->fetchAll(PDO::FETCH_COLUMN);
            $validMap   = array_flip($validFuncs);

            $normalizedRows = [];
            foreach ($matrixInput as $maCN => $perms) {
                $maCN = trim((string)$maCN);
                if (!isset($validMap[$maCN]) || !is_array($perms)) {
                    continue;
                }

                $allowedCols = self::CAPABILITY_MAP[$maCN] ?? ['xem', 'them', 'sua', 'xoa', 'duyet'];
                $them  = in_array('them', $allowedCols, true)  && !empty($perms['them'])  ? 1 : 0;
                $sua   = in_array('sua', $allowedCols, true)   && !empty($perms['sua'])   ? 1 : 0;
                $xoa   = in_array('xoa', $allowedCols, true)   && !empty($perms['xoa'])   ? 1 : 0;
                $duyet = in_array('duyet', $allowedCols, true) && !empty($perms['duyet']) ? 1 : 0;
                $xem   = ($them || $sua || $xoa || $duyet)
                    ? 1
                    : (in_array('xem', $allowedCols, true) && !empty($perms['xem']) ? 1 : 0);

                if ($xem === 1) {
                    $normalizedRows[$maCN] = [
                        'xem'   => 1,
                        'them'  => $them,
                        'sua'   => $sua,
                        'xoa'   => $xoa,
                        'duyet' => $duyet
                    ];
                }
            }

            if ($maVaiTro === self::ADMIN_ROLE_ID) {
                $adminRbac = $normalizedRows[self::RBAC_FUNC_ID] ?? null;
                if (!$adminRbac || $adminRbac['xem'] !== 1 || $adminRbac['sua'] !== 1) {
                    throw new Exception("Không thể gỡ quyền Quản lý vai trò và phân quyền của Quản trị viên.");
                }
            }

            $stmtDelete = $this->conn->prepare("DELETE FROM phanquyen WHERE maVaiTro = :maVT");
            $stmtDelete->execute([':maVT' => $maVaiTro]);

            if (!empty($normalizedRows)) {
                $stmtInsert = $this->conn->prepare("
                    INSERT INTO phanquyen (maVaiTro, maChucNang, xem, them, sua, xoa, duyet)
                    VALUES (:maVT, :maCN, :xem, :them, :sua, :xoa, :duyet)
                ");
                foreach ($normalizedRows as $maCN => $p) {
                    $stmtInsert->execute([
                        ':maVT'  => $maVaiTro,
                        ':maCN'  => $maCN,
                        ':xem'   => $p['xem'],
                        ':them'  => $p['them'],
                        ':sua'   => $p['sua'],
                        ':xoa'   => $p['xoa'],
                        ':duyet' => $p['duyet']
                    ]);
                }
            }

            $this->conn->commit();
            return [
                'role'        => $this->getVaiTroById($maVaiTro),
                'permissions' => $this->getQuyenTheoVaiTro($maVaiTro)
            ];
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}
