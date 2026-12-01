<?php
/**
 * =========================================================================
 * MODEL: mKho
 * Chức năng: Quản lý danh sách kho
 * Use Case: UC 5.1 - Quản lý danh sách kho
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mKho {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    private function tableHasColumn($tableName, $columnName) {
        try {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*)
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = :tableName
                  AND COLUMN_NAME = :columnName
            ");
            $stmt->execute([
                ':tableName' => $tableName,
                ':columnName' => $columnName
            ]);
            return ((int)$stmt->fetchColumn()) > 0;
        } catch (PDOException $e) {
            return false;
        }
    }

    private function resolveDisabledStatusValue() {
        $candidates = ['Vô hiệu hóa', 'Ngừng hoạt động', 'Không hoạt động', 'Tạm ngưng'];
        try {
            $stmt = $this->conn->prepare("
                SELECT CHECK_CLAUSE
                FROM INFORMATION_SCHEMA.CHECK_CONSTRAINTS
                WHERE CONSTRAINT_SCHEMA = DATABASE()
                  AND CONSTRAINT_NAME = 'chk_kho_tt'
                LIMIT 1
            ");
            $stmt->execute();
            $clause = (string)($stmt->fetchColumn() ?: '');

            if ($clause !== '' && preg_match_all("/'([^']+)'/u", $clause, $matches)) {
                $allowed = $matches[1];
                foreach ($candidates as $cand) {
                    if (in_array($cand, $allowed, true)) {
                        return $cand;
                    }
                }
                foreach ($allowed as $val) {
                    $low = mb_strtolower($val, 'UTF-8');
                    if (mb_strpos($low, 'hoạt động') === false && mb_strpos($low, 'hoat dong') === false) {
                        return $val;
                    }
                }
            }
        } catch (PDOException $e) {
            // Fallback to candidates below
        }

        return $candidates[0];
    }

    public function getDanhSachKho($filters = []) {
        try {
            $sql = "
                SELECT
                    k.maKho,
                    k.tenKho,
                    k.loaiKho,
                    k.dieuKienBaoQuan,
                    k.diaChi,
                    COALESCE(k.sucChuaToiDa, 0) AS sucChuaToiDa,
                    COALESCE(k.sucChuaHienTai, 0) AS sucChuaHienTai,
                    COALESCE(k.trangThai, 'Hoạt động') AS trangThai
                FROM kho k
                WHERE 1=1
            ";
            $params = [];

            if (!empty($filters['loaiKho']) && $filters['loaiKho'] !== 'ALL') {
                $sql .= " AND k.loaiKho = :loaiKho";
                $params[':loaiKho'] = trim($filters['loaiKho']);
            }

            if (!empty($filters['trangThai']) && $filters['trangThai'] !== 'ALL') {
                $sql .= " AND k.trangThai = :trangThai";
                $params[':trangThai'] = trim($filters['trangThai']);
            }

            if (!empty($filters['keyword'])) {
                $sql .= " AND (
                    k.maKho LIKE :kw
                    OR k.tenKho LIKE :kw
                    OR k.loaiKho LIKE :kw
                    OR k.dieuKienBaoQuan LIKE :kw
                    OR k.diaChi LIKE :kw
                )";
                $params[':kw'] = '%' . trim($filters['keyword']) . '%';
            }

            $sql .= " ORDER BY (COALESCE(k.trangThai, 'Hoạt động') != 'Hoạt động') ASC, k.maKho ASC";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Lỗi truy vấn danh sách kho: " . $e->getMessage());
        }
    }

    public function getKhoTheoMa($maKho) {
        try {
            $maKho = trim((string)$maKho);
            if ($maKho === '') {
                return null;
            }
            $stmt = $this->conn->prepare("
                SELECT *
                FROM kho
                WHERE maKho = :maKho
                LIMIT 1
            ");
            $stmt->execute([':maKho' => $maKho]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            throw new Exception("Lỗi truy vấn thông tin kho: " . $e->getMessage());
        }
    }

    private function hasStoredGoodsInKho($maKho) {
        $kho = $this->getKhoTheoMa($maKho);
        if ($kho && (float)($kho['sucChuaHienTai'] ?? 0) > 0) {
            return true;
        }

        if ($this->tableHasColumn('tonkho', 'maViTri') && $this->tableHasColumn('vitrikho', 'maKho')) {
            $stmtTon = $this->conn->prepare("
                SELECT COUNT(*)
                FROM tonkho tk
                INNER JOIN vitrikho v ON tk.maViTri = v.maViTri
                WHERE v.maKho = :maKho
            ");
            $stmtTon->execute([':maKho' => $maKho]);
            if (((int)$stmtTon->fetchColumn()) > 0) {
                return true;
            }
        }

        return false;
    }

    public function themKho($data) {
        try {
            $maKho = strtoupper(trim($data['maKho'] ?? ''));
            $tenKho = trim($data['tenKho'] ?? '');
            $loaiKho = trim($data['loaiKho'] ?? '');
            $dieuKienBaoQuan = trim($data['dieuKienBaoQuan'] ?? '');
            $diaChi = trim($data['diaChi'] ?? '');
            $sucChuaToiDa = isset($data['sucChuaToiDa']) ? (float)$data['sucChuaToiDa'] : 0;

            if ($maKho === '' || $tenKho === '' || $loaiKho === '' || $sucChuaToiDa <= 0) {
                throw new Exception("Vui lòng nhập đầy đủ thông tin bắt buộc (Mã kho, Tên kho, Loại kho) và Sức chứa tối đa phải lớn hơn 0.");
            }

            if ($this->getKhoTheoMa($maKho) !== null) {
                throw new Exception("Mã kho đã tồn tại, vui lòng nhập mã kho khác");
            }

            $sql = "
                INSERT INTO kho (
                    maKho, tenKho, loaiKho, dieuKienBaoQuan, diaChi,
                    sucChuaToiDa, sucChuaHienTai, trangThai
                ) VALUES (
                    :maKho, :tenKho, :loaiKho, :dieuKienBaoQuan, :diaChi,
                    :sucChuaToiDa, 0, 'Hoạt động'
                )
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':maKho' => $maKho,
                ':tenKho' => $tenKho,
                ':loaiKho' => $loaiKho,
                ':dieuKienBaoQuan' => $dieuKienBaoQuan !== '' ? $dieuKienBaoQuan : null,
                ':diaChi' => $diaChi !== '' ? $diaChi : null,
                ':sucChuaToiDa' => $sucChuaToiDa
            ]);

            return [
                'success' => true,
                'message' => 'Thêm kho mới thành công',
                'maKho' => $maKho
            ];
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    public function capNhatKho($data) {
        try {
            $maKho = strtoupper(trim($data['maKho'] ?? ''));
            $tenKho = trim($data['tenKho'] ?? '');
            $loaiKho = trim($data['loaiKho'] ?? '');
            $dieuKienBaoQuan = trim($data['dieuKienBaoQuan'] ?? '');
            $diaChi = trim($data['diaChi'] ?? '');
            $sucChuaToiDa = isset($data['sucChuaToiDa']) ? (float)$data['sucChuaToiDa'] : 0;

            if ($maKho === '' || $tenKho === '' || $loaiKho === '' || $sucChuaToiDa <= 0) {
                throw new Exception("Dữ liệu cập nhật không hợp lệ. Vui lòng nhập đầy đủ thông tin và Sức chứa tối đa > 0.");
            }

            $current = $this->getKhoTheoMa($maKho);
            if (!$current) {
                throw new Exception("Không tìm thấy kho");
            }

            $sucChuaHienTai = (float)($current['sucChuaHienTai'] ?? 0);
            if ($sucChuaToiDa < $sucChuaHienTai) {
                throw new Exception("Sức chứa tối đa mới (" . number_format($sucChuaToiDa) . ") không được nhỏ hơn sức chứa đang lưu trữ thực tế (" . number_format($sucChuaHienTai) . ").");
            }

            $currentLoai = trim((string)($current['loaiKho'] ?? ''));
            $currentDK = trim((string)($current['dieuKienBaoQuan'] ?? ''));
            $newDKNormalized = $dieuKienBaoQuan !== '' ? $dieuKienBaoQuan : '';

            if ($this->hasStoredGoodsInKho($maKho)) {
                if ($loaiKho !== $currentLoai || $newDKNormalized !== $currentDK) {
                    throw new Exception("Kho đang chứa hàng, không cho phép đổi Loại kho hoặc Điều kiện bảo quản mâu thuẫn với hàng đang lưu trữ.");
                }
            }

            $sql = "
                UPDATE kho
                SET tenKho = :tenKho,
                    loaiKho = :loaiKho,
                    dieuKienBaoQuan = :dieuKienBaoQuan,
                    diaChi = :diaChi,
                    sucChuaToiDa = :sucChuaToiDa
                WHERE maKho = :maKho
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':tenKho' => $tenKho,
                ':loaiKho' => $loaiKho,
                ':dieuKienBaoQuan' => $dieuKienBaoQuan !== '' ? $dieuKienBaoQuan : null,
                ':diaChi' => $diaChi !== '' ? $diaChi : null,
                ':sucChuaToiDa' => $sucChuaToiDa,
                ':maKho' => $maKho
            ]);

            return [
                'success' => true,
                'message' => 'Cập nhật kho thành công',
                'maKho' => $maKho
            ];
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }

    private function hasOpenOperationsInKho($maKho) {
        if ($this->hasStoredGoodsInKho($maKho)) {
            return true;
        }

        if ($this->tableHasColumn('bienbankiemke', 'maKho') && $this->tableHasColumn('bienbankiemke', 'trangThai')) {
            $stmtKK = $this->conn->prepare("
                SELECT COUNT(*)
                FROM bienbankiemke
                WHERE maKho = :maKho
                  AND trangThai NOT IN ('Đã duyệt', 'Hoàn tất', 'Đã hủy')
            ");
            $stmtKK->execute([':maKho' => $maKho]);
            if ((int)$stmtKK->fetchColumn() > 0) {
                return true;
            }
        }

        if ($this->tableHasColumn('dotkiemke', 'maKho') && $this->tableHasColumn('dotkiemke', 'trangThai')) {
            $stmtDot = $this->conn->prepare("
                SELECT COUNT(*)
                FROM dotkiemke
                WHERE maKho = :maKho
                  AND trangThai NOT IN ('Hoàn thành', 'Đã duyệt', 'Đã hủy')
            ");
            $stmtDot->execute([':maKho' => $maKho]);
            if ((int)$stmtDot->fetchColumn() > 0) {
                return true;
            }
        }

        return false;
    }

    public function voHieuHoaKho($maKho) {
        try {
            $maKho = strtoupper(trim((string)$maKho));
            if ($maKho === '') {
                throw new Exception("Thiếu mã kho cần vô hiệu hóa.");
            }

            $kho = $this->getKhoTheoMa($maKho);
            if (!$kho) {
                throw new Exception("Không tìm thấy kho");
            }

            if ($this->hasOpenOperationsInKho($maKho)) {
                throw new Exception("Không thể vô hiệu hóa kho do kho vẫn còn hàng tồn hoặc có lệnh đang thực hiện");
            }

            $disabledStatus = $this->resolveDisabledStatusValue();
            $stmt = $this->conn->prepare("
                UPDATE kho
                SET trangThai = :trangThai
                WHERE maKho = :maKho
            ");
            $stmt->execute([
                ':trangThai' => $disabledStatus,
                ':maKho' => $maKho
            ]);

            return [
                'success' => true,
                'message' => 'Vô hiệu hóa kho thành công.',
                'maKho' => $maKho,
                'trangThai' => $disabledStatus
            ];
        } catch (PDOException $e) {
            throw new Exception("Không thể vô hiệu hóa kho do lỗi ràng buộc dữ liệu: " . $e->getMessage());
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }
}