<?php
/**
 * =========================================================================
 * MODEL: mPhieuXuatTP
 * Chức năng: Lập phiếu xuất thành phẩm
 * Use Case: UC 4.2 - Lập phiếu xuất thành phẩm
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mPhieuXuatTP {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL Singleton từ Database.php
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Kiểm tra nhân viên có thuộc vai trò Nhân viên kho (VT03) hay không
     */
    private function isNhanVienKhoVt03($maNV) {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $sessionUser = $_SESSION['user'] ?? null;
        if (is_array($sessionUser) && trim((string)($sessionUser['maNV'] ?? '')) === trim((string)$maNV)) {
            return trim((string)($sessionUser['maVaiTro'] ?? '')) === 'VT03';
        }
        if (empty($maNV)) {
            return false;
        }
        $stmt = $this->conn->prepare("
            SELECT COALESCE(tk.maVaiTro, nv.vaiTro) AS roleCode
            FROM nhanvien nv
            LEFT JOIN taikhoan tk ON tk.maNV = nv.maNV
            WHERE nv.maNV = :maNV
            LIMIT 1
        ");
        $stmt->execute([':maNV' => trim((string)$maNV)]);
        $role = $stmt->fetchColumn();
        return $role === 'VT03';
    }

    /**
     * Lấy mã kho được phân công của Nhân viên kho từ session hoặc bảng nhanvien
     */
    private function getMaKhoPhanCongCuaNhanVien($maNV) {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $sessionUser = $_SESSION['user'] ?? null;
        if (
            is_array($sessionUser)
            && trim((string)($sessionUser['maNV'] ?? '')) === trim((string)$maNV)
            && array_key_exists('maKho', $sessionUser)
        ) {
            $sessKho = $sessionUser['maKho'] !== null ? trim((string)$sessionUser['maKho']) : '';
            return $sessKho !== '' ? $sessKho : null;
        }
        if (empty($maNV)) {
            return null;
        }
        $stmt = $this->conn->prepare("SELECT maKho FROM nhanvien WHERE maNV = :maNV LIMIT 1");
        $stmt->execute([':maNV' => trim((string)$maNV)]);
        $maKho = $stmt->fetchColumn();
        return ($maKho !== false && $maKho !== null && trim((string)$maKho) !== '') ? trim((string)$maKho) : null;
    }

    /**
     * Lấy danh sách các Kho thành phẩm được phân công cho Nhân viên kho
     */
    public function getDanhSachKhoDuocPhanCong($maNV = '') {
        try {
            $params = [];
            $where = ["loaiKho = 'Kho Thành phẩm'", "trangThai = 'Hoạt động'"];

            if (!empty($maNV) && $this->isNhanVienKhoVt03($maNV)) {
                $assignedKho = $this->getMaKhoPhanCongCuaNhanVien($maNV);
                if ($assignedKho === null) {
                    return [];
                }
                $where[] = "maKho = :assignedKho";
                $params[':assignedKho'] = $assignedKho;
            }

            $whereSql = implode(' AND ', $where);
            $sql = "
                SELECT maKho, tenKho, loaiKho, dieuKienBaoQuan, diaChi, sucChuaToiDa, sucChuaHienTai, trangThai
                FROM kho
                WHERE {$whereSql}
                ORDER BY maKho ASC
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Lỗi mPhieuXuatTP::getDanhSachKhoDuocPhanCong: " . $e->getMessage());
            throw new Exception("Lỗi khi tải danh sách kho được phân công: " . $e->getMessage());
        }
    }

    /**
     * Xây dựng điều kiện WHERE dùng chung cho đếm và lấy danh sách Lệnh điều phối xuất kho
     */
    private function buildWhereLenhDieuPhoi($keyword = '', $trangThaiFilter = 'CHO_XUAT', $maKhoFilter = '', $maNV = '') {
        $params = [];
        $where = [
            "k.loaiKho = 'Kho Thành phẩm'",
            "p.loaiYeuCau = 'Xuất thành phẩm'"
        ];

        if (!empty($maNV) && $this->isNhanVienKhoVt03($maNV)) {
            $assignedKho = $this->getMaKhoPhanCongCuaNhanVien($maNV);
            if ($assignedKho === null) {
                return ['empty' => true, 'whereSql' => '1 = 0', 'params' => []];
            }
            $where[] = "l.maKho = :assignedKho";
            $params[':assignedKho'] = $assignedKho;
        }

        if ($trangThaiFilter === 'CHO_XUAT') {
            $where[] = "l.trangThai IN ('Chờ xuất', 'Chờ xuất kho')";
        } elseif ($trangThaiFilter === 'DA_HOAN_TAT') {
            $where[] = "l.trangThai IN ('Đã hoàn tất', 'Đã xuất kho', 'Hoàn tất xuất kho', 'Hoàn tất xuất kho (Thiếu hàng)')";
        } elseif (!empty($trangThaiFilter) && $trangThaiFilter !== 'ALL') {
            $where[] = "l.trangThai = :trangThai";
            $params[':trangThai'] = trim($trangThaiFilter);
        }

        if (!empty($maKhoFilter)) {
            $where[] = "l.maKho = :maKho";
            $params[':maKho'] = trim($maKhoFilter);
        }

        if (!empty($keyword)) {
            $where[] = "(
                l.maLenh LIKE :kw1
                OR l.maPhieuYeuCau LIKE :kw2
                OR p.xuongYeuCau LIKE :kw3
                OR k.tenKho LIKE :kw4
                OR EXISTS (
                    SELECT 1 FROM chitietdieuphoixuat ct
                    INNER JOIN lothanhpham lotp ON ct.maLoTP = lotp.maLoTP
                    INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                    WHERE ct.maLenh = l.maLenh
                      AND (ct.maLoTP LIKE :kw5 OR ct.maViTri LIKE :kw6 OR tp.tenTP LIKE :kw7 OR tp.maTP LIKE :kw8)
                )
            )";
            $kwVal = '%' . trim($keyword) . '%';
            $params[':kw1'] = $kwVal;
            $params[':kw2'] = $kwVal;
            $params[':kw3'] = $kwVal;
            $params[':kw4'] = $kwVal;
            $params[':kw5'] = $kwVal;
            $params[':kw6'] = $kwVal;
            $params[':kw7'] = $kwVal;
            $params[':kw8'] = $kwVal;
        }

        return [
            'empty'    => false,
            'whereSql' => implode(' AND ', $where),
            'params'   => $params
        ];
    }

    /**
     * Đếm tổng số Lệnh điều phối xuất kho phục vụ phân trang server-side
     */
    public function countDanhSachLenhDieuPhoi($keyword = '', $trangThaiFilter = 'CHO_XUAT', $maKhoFilter = '', $maNV = '') {
        try {
            $filter = $this->buildWhereLenhDieuPhoi($keyword, $trangThaiFilter, $maKhoFilter, $maNV);
            if ($filter['empty']) {
                return 0;
            }
            $sql = "
                SELECT COUNT(*)
                FROM lenhdieuphoixuat l
                INNER JOIN kho k ON l.maKho = k.maKho
                INNER JOIN phieuyeucauxuat p ON l.maPhieuYeuCau = p.maPhieuYeuCau
                WHERE {$filter['whereSql']}
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($filter['params']);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Lỗi mPhieuXuatTP::countDanhSachLenhDieuPhoi: " . $e->getMessage());
            throw new Exception("Lỗi khi đếm danh sách lệnh điều phối xuất kho.");
        }
    }

    /**
     * Lấy danh sách Lệnh điều phối xuất kho thuộc Kho thành phẩm được phân công (hỗ trợ LIMIT/OFFSET)
     * Mặc định lọc trạng thái 'Chờ xuất' ('Chờ xuất', 'Chờ xuất kho') theo mục 3.1 UC 4.2
     */
    public function getDanhSachLenhDieuPhoi($keyword = '', $trangThaiFilter = 'CHO_XUAT', $maKhoFilter = '', $maNV = '', $limit = null, $offset = 0) {
        try {
            $filter = $this->buildWhereLenhDieuPhoi($keyword, $trangThaiFilter, $maKhoFilter, $maNV);
            if ($filter['empty']) {
                return [];
            }
            $whereSql = $filter['whereSql'];
            $params = $filter['params'];

            $limitSql = '';
            if ($limit !== null && (int)$limit > 0) {
                $limitSql = " LIMIT :limit OFFSET :offset";
            }

            $sql = "
                SELECT 
                    l.maLenh,
                    l.maPhieuYeuCau,
                    l.maKho,
                    k.tenKho,
                    k.loaiKho,
                    l.ngayDieuPhoi,
                    l.nguoiDieuPhoi,
                    COALESCE(nv.hoTen, l.nguoiDieuPhoi) AS tenNguoiDieuPhoi,
                    '' AS ghiChu,
                    l.trangThai,
                    p.xuongYeuCau AS donViYeuCau,
                    p.nguoiYeuCau,
                    p.lyDoXuat,
                    p.ngayYeuCau,
                    p.tongSoLuong AS tongSoLuongYeuCau,
                    COUNT(ct.maChiTiet) AS soDongPhanBo,
                    COALESCE(SUM(ct.soLuongPhanBo), 0) AS tongSoLuongPhanBo,
                    GROUP_CONCAT(DISTINCT CONCAT(tp.tenTP, ' (Lô: ', ct.maLoTP, ' - ', FORMAT(ct.soLuongPhanBo, 0), ' ', tp.donViTinh, ')') SEPARATOR '; ') AS tomTatMatHang,
                    pxk.maPXK,
                    pxk.ngayXuat AS ngayXuatThucTe,
                    COALESCE(nv_pxk.hoTen, pxk.nguoiLap) AS nguoiXuat,
                    pxk.lyDoChenhLech AS ghiChuPhieuXuat
                FROM lenhdieuphoixuat l
                INNER JOIN kho k ON l.maKho = k.maKho
                INNER JOIN phieuyeucauxuat p ON l.maPhieuYeuCau = p.maPhieuYeuCau
                LEFT JOIN nhanvien nv ON l.nguoiDieuPhoi = nv.maNV
                LEFT JOIN chitietdieuphoixuat ct ON l.maLenh = ct.maLenh
                LEFT JOIN lothanhpham lotp ON ct.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN phieuxuatkho pxk ON l.maLenh = pxk.maLenh
                LEFT JOIN nhanvien nv_pxk ON pxk.nguoiLap = nv_pxk.maNV
                WHERE {$whereSql}
                GROUP BY l.maLenh
                ORDER BY 
                    CASE 
                        WHEN l.trangThai IN ('Chờ xuất', 'Chờ xuất kho') THEN 0 
                        ELSE 1 
                    END ASC,
                    l.ngayDieuPhoi DESC,
                    l.maLenh DESC{$limitSql}
            ";

            $stmt = $this->conn->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, PDO::PARAM_STR);
            }
            if ($limitSql !== '') {
                $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', max(0, (int)$offset), PDO::PARAM_INT);
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Lỗi mPhieuXuatTP::getDanhSachLenhDieuPhoi: " . $e->getMessage());
            throw new Exception("Lỗi khi tải danh sách lệnh điều phối xuất kho: " . $e->getMessage());
        }
    }

    /**
     * Xây dựng điều kiện WHERE dùng chung cho đếm và lấy Lịch sử phiếu xuất kho thành phẩm đã lập
     */
    private function buildWhereLichSuPhieuXuat($keywordHist = '', $trangThaiHist = '', $maKhoFilter = '', $maNV = '') {
        $params = [];
        $where = [
            "k.loaiKho = 'Kho Thành phẩm'",
            "p.loaiYeuCau = 'Xuất thành phẩm'"
        ];

        if (!empty($maNV) && $this->isNhanVienKhoVt03($maNV)) {
            $assignedKho = $this->getMaKhoPhanCongCuaNhanVien($maNV);
            if ($assignedKho === null) {
                return ['empty' => true, 'whereSql' => '1 = 0', 'params' => []];
            }
            $where[] = "pxk.maKho = :assignedKho";
            $params[':assignedKho'] = $assignedKho;
        }

        if (!empty($maKhoFilter)) {
            $where[] = "pxk.maKho = :maKho";
            $params[':maKho'] = trim($maKhoFilter);
        }

        $trangThaiClean = trim((string)$trangThaiHist);
        if ($trangThaiClean === 'Hoàn tất xuất kho (Thiếu hàng)') {
            $where[] = "pxk.trangThai = 'Hoàn tất'";
            $where[] = "l.trangThai = 'Hoàn tất xuất kho (Thiếu hàng)'";
        } elseif ($trangThaiClean !== '') {
            $where[] = "pxk.trangThai = :trangThaiHist";
            $params[':trangThaiHist'] = $trangThaiClean;
        }

        $kwClean = trim((string)$keywordHist);
        if ($kwClean !== '') {
            $kwVal = '%' . $kwClean . '%';
            $where[] = "(
                pxk.maPXK LIKE :hkw1
                OR pxk.maLenh LIKE :hkw2
                OR pxk.donViNhan LIKE :hkw3
                OR COALESCE(nv.hoTen, pxk.nguoiLap) LIKE :hkw4
                OR COALESCE(pxk.lyDoChenhLech, '') LIKE :hkw5
            )";
            $params[':hkw1'] = $kwVal;
            $params[':hkw2'] = $kwVal;
            $params[':hkw3'] = $kwVal;
            $params[':hkw4'] = $kwVal;
            $params[':hkw5'] = $kwVal;
        }

        return [
            'empty'    => false,
            'whereSql' => implode(' AND ', $where),
            'params'   => $params
        ];
    }

    /**
     * Đếm tổng số Phiếu xuất kho thành phẩm đã lập phục vụ phân trang server-side
     */
    public function countLichSuPhieuXuat($keywordHist = '', $trangThaiHist = '', $maKhoFilter = '', $maNV = '') {
        try {
            $filter = $this->buildWhereLichSuPhieuXuat($keywordHist, $trangThaiHist, $maKhoFilter, $maNV);
            if ($filter['empty']) {
                return 0;
            }
            $sql = "
                SELECT COUNT(*)
                FROM phieuxuatkho pxk
                INNER JOIN lenhdieuphoixuat l ON pxk.maLenh = l.maLenh
                INNER JOIN kho k ON pxk.maKho = k.maKho
                INNER JOIN phieuyeucauxuat p ON l.maPhieuYeuCau = p.maPhieuYeuCau
                LEFT JOIN nhanvien nv ON pxk.nguoiLap = nv.maNV
                WHERE {$filter['whereSql']}
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($filter['params']);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Lỗi mPhieuXuatTP::countLichSuPhieuXuat: " . $e->getMessage());
            throw new Exception("Lỗi khi đếm lịch sử phiếu xuất kho thành phẩm: " . $e->getMessage());
        }
    }

    /**
     * Lấy lịch sử danh sách Phiếu xuất kho thành phẩm đã lập (hỗ trợ lọc trạng thái, tìm kiếm và LIMIT/OFFSET)
     */
    public function getLichSuPhieuXuat($keywordHist = '', $trangThaiHist = '', $maKhoFilter = '', $maNV = '', $limit = null, $offset = 0) {
        try {
            $filter = $this->buildWhereLichSuPhieuXuat($keywordHist, $trangThaiHist, $maKhoFilter, $maNV);
            if ($filter['empty']) {
                return [];
            }
            $whereSql = $filter['whereSql'];
            $params = $filter['params'];

            $limitSql = '';
            if ($limit !== null && (int)$limit > 0) {
                $limitSql = " LIMIT :limit OFFSET :offset";
            }

            $sql = "
                SELECT 
                    pxk.maPXK,
                    pxk.maLenh,
                    pxk.maKho,
                    k.tenKho,
                    pxk.donViNhan,
                    pxk.ngayXuat,
                    pxk.nguoiLap,
                    COALESCE(nv.hoTen, pxk.nguoiLap) AS tenNguoiLap,
                    pxk.tongSoLuong,
                    pxk.lyDoChenhLech AS ghiChu,
                    pxk.trangThai
                FROM phieuxuatkho pxk
                INNER JOIN lenhdieuphoixuat l ON pxk.maLenh = l.maLenh
                INNER JOIN kho k ON pxk.maKho = k.maKho
                INNER JOIN phieuyeucauxuat p ON l.maPhieuYeuCau = p.maPhieuYeuCau
                LEFT JOIN nhanvien nv ON pxk.nguoiLap = nv.maNV
                WHERE {$whereSql}
                ORDER BY pxk.ngayXuat DESC, pxk.maPXK DESC{$limitSql}
            ";

            $stmt = $this->conn->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, PDO::PARAM_STR);
            }
            if ($limitSql !== '') {
                $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', max(0, (int)$offset), PDO::PARAM_INT);
            }
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Lỗi mPhieuXuatTP::getLichSuPhieuXuat: " . $e->getMessage());
            throw new Exception("Lỗi khi tải lịch sử phiếu xuất kho thành phẩm: " . $e->getMessage());
        }
    }

    /**
     * Lấy thông tin chi tiết một Lệnh điều phối xuất kho kèm danh sách từng Lô – Vị trí
     * và kiểm tra tình trạng tồn kho hiện tại tại từng Lô – Vị trí (Mục 3.2 & 3.3)
     */
    public function getChiTietLenhDieuPhoi($maLenh, $maNV = '') {
        try {
            $sqlLenh = "
                SELECT 
                    l.maLenh,
                    l.maPhieuYeuCau,
                    l.maKho,
                    k.tenKho,
                    k.loaiKho,
                    k.diaChi AS diaChiKho,
                    l.ngayDieuPhoi,
                    l.nguoiDieuPhoi,
                    COALESCE(nv.hoTen, l.nguoiDieuPhoi) AS tenNguoiDieuPhoi,
                    nv.soDienThoai AS sdtNguoiDieuPhoi,
                    '' AS ghiChu,
                    l.trangThai,
                    p.loaiYeuCau,
                    p.xuongYeuCau AS donViYeuCau,
                    p.nguoiYeuCau,
                    p.lyDoXuat,
                    p.ngayYeuCau,
                    p.tongSoLuong AS tongSoLuongYeuCau,
                    p.trangThai AS trangThaiPhieuYeuCau,
                    pxk.maPXK,
                    pxk.ngayXuat AS ngayXuatThucTe,
                    COALESCE(nv_pxk.hoTen, pxk.nguoiLap) AS nguoiXuat,
                    pxk.lyDoChenhLech AS ghiChuPhieuXuat
                FROM lenhdieuphoixuat l
                INNER JOIN kho k ON l.maKho = k.maKho
                INNER JOIN phieuyeucauxuat p ON l.maPhieuYeuCau = p.maPhieuYeuCau
                LEFT JOIN nhanvien nv ON l.nguoiDieuPhoi = nv.maNV
                LEFT JOIN phieuxuatkho pxk ON l.maLenh = pxk.maLenh
                LEFT JOIN nhanvien nv_pxk ON pxk.nguoiLap = nv_pxk.maNV
                WHERE l.maLenh = :maLenh
                LIMIT 1
            ";
            $stmt = $this->conn->prepare($sqlLenh);
            $stmt->execute([':maLenh' => $maLenh]);
            $lenh = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$lenh) {
                return null;
            }

            // Kiểm tra kho của lệnh có thuộc kho được phân công cho Nhân viên kho thành phẩm không
            $isKhoDuocPhanCong = (mb_strtolower(trim($lenh['loaiKho']), 'UTF-8') === 'kho thành phẩm');
            if ($isKhoDuocPhanCong && !empty($maNV) && $this->isNhanVienKhoVt03($maNV)) {
                $assignedKho = $this->getMaKhoPhanCongCuaNhanVien($maNV);
                $isKhoDuocPhanCong = ($assignedKho !== null && $lenh['maKho'] === $assignedKho);
            }
            $lenh['isKhoDuocPhanCong'] = $isKhoDuocPhanCong;
            $lenh['isChoXuat'] = in_array($lenh['trangThai'], ['Chờ xuất', 'Chờ xuất kho'], true);
            $lenh['isDaHoanTat'] = in_array($lenh['trangThai'], ['Đã hoàn tất', 'Đã xuất kho', 'Hoàn tất xuất kho', 'Hoàn tất xuất kho (Thiếu hàng)'], true);

            // Lấy chi tiết phân bổ theo từng Lô – Vị trí
            $sqlCT = "
                SELECT 
                    ct.maChiTiet,
                    ct.maLenh,
                    ct.maLoTP AS maLo,
                    ct.maViTri,
                    ct.soLuongPhanBo,
                    lotp.maTP,
                    tp.tenTP,
                    tp.donViTinh,
                    tp.quyCachDongGoi,
                    ntp.tenNhom,
                    lotp.maKeHoach AS phanXuong,
                    lotp.ngaySanXuat,
                    lotp.hanSuDung,
                    lotp.soLuongTon AS soLuongTonLo,
                    lotp.trangThaiKiemDinh,
                    lotp.trangThai AS trangThaiLo,
                    vk.maKho AS maKhoViTri,
                    k_vt.tenKho AS tenKhoViTri,
                    vk.day,
                    vk.ke,
                    vk.tang,
                    vk.trangThaiSuDung,
                    vk.trangThaiChuaHang,
                    tk.maTonKho,
                    COALESCE(tk.slTon, 0) AS slTonHienTai,
                    COALESCE(tk.soLuongTamGiu, 0) AS soLuongTamGiuHienTai,
                    COALESCE(tk.trangThai, 'Không xác định') AS trangThaiTonKho,
                    DATEDIFF(lotp.hanSuDung, CURDATE()) AS soNgayConHan
                FROM chitietdieuphoixuat ct
                INNER JOIN lothanhpham lotp ON ct.maLoTP = lotp.maLoTP
                INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN nhomthanhpham ntp ON tp.maNhom = ntp.maNhom
                INNER JOIN vitrikho vk ON ct.maViTri = vk.maViTri
                INNER JOIN kho k_vt ON vk.maKho = k_vt.maKho
                LEFT JOIN tonkho tk ON (tk.maLoTP = ct.maLoTP AND tk.maViTri = ct.maViTri)
                WHERE ct.maLenh = :maLenh
                ORDER BY lotp.hanSuDung ASC, ct.maChiTiet ASC
            ";
            $stmtCT = $this->conn->prepare($sqlCT);
            $stmtCT->execute([':maLenh' => $maLenh]);
            $rows = $stmtCT->fetchAll(PDO::FETCH_ASSOC);

            $chiTiet = [];
            $tongSoLuongPhanBo = 0.0;
            $isDuTonToanBo = true;
            $danhSachCanhBaoTon = [];

            foreach ($rows as $idx => $r) {
                $slPhanBo = (float)$r['soLuongPhanBo'];
                $slTon = (float)$r['slTonHienTai'];
                $slTamGiu = (float)$r['soLuongTamGiuHienTai'];

                // Tính số lượng tồn khả dụng phục vụ cho lệnh này:
                // Khi UC 4.1 điều phối, hệ thống đã cộng soLuongPhanBo vào soLuongTamGiu của dòng tồn kho đó.
                // Do đó lượng tồn thực tế trên kệ có thể xuất cho lệnh này là slTon (và phần khả dụng tự do ngoài các lệnh khác là slTon - max(0, slTamGiu - slPhanBo)).
                // Để đảm bảo chặt chẽ: kệ phải ở trạng thái 'Khả dụng' và slTon >= slPhanBo và (slTon - max(0, slTamGiu - slPhanBo)) >= slPhanBo.
                $slTamGiuLenhKhac = max(0.0, $slTamGiu - ($lenh['isChoXuat'] ? $slPhanBo : 0.0));
                $slKhaDungChoLenh = max(0.0, $slTon - $slTamGiuLenhKhac);

                $isDuTonDong = true;
                $lyDoThieu = '';

                if ($lenh['isChoXuat']) {
                    if (empty($r['maTonKho'])) {
                        $isDuTonDong = false;
                        $lyDoThieu = "Không tìm thấy bản ghi tồn kho tại vị trí {$r['maViTri']}";
                    } elseif (!in_array($r['trangThaiTonKho'], ['Khả dụng', 'Đang giữ'], true)) {
                        $isDuTonDong = false;
                        $lyDoThieu = "Tồn kho tại vị trí {$r['maViTri']} đang bị khóa ({$r['trangThaiTonKho']})";
                    } elseif ($slTon < $slPhanBo || $slKhaDungChoLenh < $slPhanBo) {
                        $isDuTonDong = false;
                        $thieu = $slPhanBo - min($slTon, $slKhaDungChoLenh);
                        $lyDoThieu = "Thiếu " . number_format($thieu, 0) . " {$r['donViTinh']} (Cần xuất: " . number_format($slPhanBo, 0) . ", Khả dụng tại kệ: " . number_format(min($slTon, $slKhaDungChoLenh), 0) . ")";
                    }
                }

                if (!$isDuTonDong) {
                    $isDuTonToanBo = false;
                    $danhSachCanhBaoTon[] = "Lô {$r['maLo']} ({$r['tenTP']}) tại vị trí {$r['maViTri']}: {$lyDoThieu}";
                }

                $tongSoLuongPhanBo += $slPhanBo;

                $chiTiet[] = [
                    'stt'                  => $idx + 1,
                    'maChiTiet'            => $r['maChiTiet'],
                    'maLenh'               => $r['maLenh'],
                    'maLo'                 => $r['maLo'],
                    'maTP'                 => $r['maTP'],
                    'tenTP'                => $r['tenTP'],
                    'donViTinh'            => $r['donViTinh'],
                    'quyCachDongGoi'       => $r['quyCachDongGoi'],
                    'phanXuong'            => $r['phanXuong'],
                    'ngaySanXuat'          => $r['ngaySanXuat'],
                    'hanSuDung'            => $r['hanSuDung'],
                    'soNgayConHan'         => (int)$r['soNgayConHan'],
                    'maViTri'              => $r['maViTri'],
                    'maKhoViTri'           => $r['maKhoViTri'],
                    'tenKhoViTri'          => $r['tenKhoViTri'],
                    'day'                  => $r['day'],
                    'ke'                   => $r['ke'],
                    'tang'                 => $r['tang'],
                    'viTriHienThi'         => "Dãy {$r['day']} • Kệ {$r['ke']} • Tầng {$r['tang']}",
                    'maTonKho'             => $r['maTonKho'],
                    'slTonHienTai'         => $slTon,
                    'soLuongTamGiuHienTai' => $slTamGiu,
                    'slKhaDungChoLenh'     => $slKhaDungChoLenh,
                    'soLuongPhanBo'        => $slPhanBo,
                    'soLuongCanThucXuat'   => $slPhanBo,
                    'trangThaiTonKho'      => $r['trangThaiTonKho'],
                    'isDuTon'              => $isDuTonDong,
                    'lyDoThieu'            => $lyDoThieu
                ];
            }

            // Dự kiến mã Phiếu xuất kho mới nếu lệnh đang chờ xuất
            $today = date('Ymd');
            $lenh['maPXKDuKien'] = $lenh['maPXK'] ?: ("PXK_TP_{$today}_AUTO");
            $lenh['tongSoLuongPhanBo'] = $tongSoLuongPhanBo;
            $lenh['isDuTonToanBo'] = $isDuTonToanBo;
            $lenh['danhSachCanhBaoTon'] = $danhSachCanhBaoTon;
            $lenh['chiTiet'] = $chiTiet;

            return $lenh;
        } catch (PDOException $e) {
            error_log("Lỗi mPhieuXuatTP::getChiTietLenhDieuPhoi: " . $e->getMessage());
            throw new Exception("Lỗi khi tải chi tiết lệnh điều phối xuất kho: " . $e->getMessage());
        }
    }

    /**
     * XÁC NHẬN XUẤT KHO THÀNH PHẨM (TRANSACTION TOÀN VẸN CSDL - MỤC 3.4 & 4 UC 4.2)
     * Các bước thực hiện trong 1 Transaction:
     * 1. Kiểm tra thông tin nhân viên kho đang đăng nhập.
     * 2. Khóa bản ghi lenhdieuphoixuat (FOR UPDATE) để chống xung đột đồng thời.
     * 3. Kiểm tra lệnh thuộc Kho thành phẩm được phân công cho Nhân viên kho.
     * 4. Kiểm tra lệnh vẫn ở trạng thái 'Chờ xuất' ('Chờ xuất' hoặc 'Chờ xuất kho') và chưa có Phiếu xuất kho.
     * 5. Lấy danh sách chitietdieuphoixuat của lệnh.
     * 6. Kiểm tra số lượng thực xuất người dùng gửi lên:
     *    - Phải là số dương (> 0).
     *    - Phải khớp 100% với số lượng được điều phối tại từng lô – vị trí (Luồng 8.2).
     * 7. Khóa các dòng tonkho liên quan (FOR UPDATE) và kiểm tra lượng tồn khả dụng mới nhất tại từng lô – vị trí:
     *    - Nếu bất kỳ lô – vị trí nào không đủ tồn khả dụng -> Rollback, không trừ tồn, không giải phóng lượng giữ,
     *      trả về thông báo từ chối xuất và báo cáo Quản lý kho (Luồng 8.1).
     * 8. Sinh mã Phiếu xuất kho duy nhất: PXK_TP_YYYYMMDD_XXX.
     * 9. Lưu Phiếu xuất kho vào bảng phieuxuatkho.
     * 10. Trừ tồn kho tại đúng lô – vị trí (tonkho.slTon) và giải phóng lượng hàng tạm giữ tương ứng (tonkho.soLuongTamGiu).
     * 11. Cập nhật đồng bộ số lượng tồn của Lô thành phẩm (lothanhpham.soLuongTon) và danh mục Thành phẩm (thanhpham.soLuongTon),
     *     cập nhật trạng thái vị trí kệ nếu tồn tại kệ về 0.
     * 12. Cập nhật trạng thái Lệnh điều phối xuất kho thành 'Đã hoàn tất' và Phiếu yêu cầu xuất thành 'Đã hoàn tất'.
     * 13. Commit Transaction.
     */
    public function xacNhanXuatKho($maLenh, $maNV, $tenNguoiXuat, $danhSachThucXuat = [], $ghiChu = '', $lyDoTheoDong = []) {
        if (empty($maNV)) {
            return [
                'success'   => false,
                'errorCode' => 'UNAUTHORIZED',
                'message'   => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'
            ];
        }

        if (empty($maLenh)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_INPUT',
                'message'   => 'Mã lệnh điều phối xuất kho không được để trống!'
            ];
        }

        try {
            $this->conn->beginTransaction();

            // 1. Khóa và kiểm tra Lệnh điều phối xuất kho kèm thông tin Kho
            $sqlLenh = "
                SELECT 
                    l.maLenh,
                    l.maPhieuYeuCau,
                    l.maKho,
                    l.trangThai,
                    k.tenKho,
                    k.loaiKho,
                    p.loaiYeuCau,
                    p.xuongYeuCau AS donViYeuCau
                FROM lenhdieuphoixuat l
                INNER JOIN kho k ON l.maKho = k.maKho
                INNER JOIN phieuyeucauxuat p ON l.maPhieuYeuCau = p.maPhieuYeuCau
                WHERE l.maLenh = :maLenh
                LIMIT 1
                FOR UPDATE
            ";
            $stmtLenh = $this->conn->prepare($sqlLenh);
            $stmtLenh->execute([':maLenh' => $maLenh]);
            $lenh = $stmtLenh->fetch(PDO::FETCH_ASSOC);

            if (!$lenh) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'NOT_FOUND',
                    'message'   => "Không tìm thấy lệnh điều phối xuất kho '{$maLenh}' trong cơ sở dữ liệu!"
                ];
            }

            // 2. Kiểm tra kho được phân công (Mục 3.1 & 3.4.1: Không cho VT03 thực hiện lệnh thuộc kho không được phân công)
            $isKhoTPValid = (mb_strtolower(trim($lenh['loaiKho']), 'UTF-8') === 'kho thành phẩm' && $lenh['loaiYeuCau'] === 'Xuất thành phẩm');
            if (!$isKhoTPValid) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'FORBIDDEN_WAREHOUSE',
                    'message'   => "Từ chối truy cập: Lệnh '{$maLenh}' thuộc '{$lenh['tenKho']}' ({$lenh['loaiKho']}), không phải lệnh xuất Kho thành phẩm!"
                ];
            }
            if ($this->isNhanVienKhoVt03($maNV)) {
                $assignedKho = $this->getMaKhoPhanCongCuaNhanVien($maNV);
                if ($assignedKho === null || $lenh['maKho'] !== $assignedKho) {
                    $this->conn->rollBack();
                    return [
                        'success'   => false,
                        'errorCode' => 'FORBIDDEN_WAREHOUSE',
                        'message'   => "Từ chối truy cập: Lệnh '{$maLenh}' thuộc '{$lenh['tenKho']}' ({$lenh['loaiKho']}), không thuộc Kho thành phẩm được phân công cho bạn!"
                    ];
                }
            }

            // 3. Kiểm tra lệnh vẫn ở trạng thái 'Chờ xuất' (Mục 3.4.2 & Ngoại lệ: Lệnh đã bị xử lý trước)
            if (!in_array($lenh['trangThai'], ['Chờ xuất', 'Chờ xuất kho'], true)) {
                $this->conn->rollBack();
                return [
                    'success'       => false,
                    'errorCode'     => 'ALREADY_PROCESSED',
                    'requireReload' => true,
                    'message'       => "Lệnh điều phối '{$maLenh}' đã được xử lý trước đó (Trạng thái hiện tại: '{$lenh['trangThai']}'). Hệ thống sẽ tải lại dữ liệu mới nhất!"
                ];
            }

            // Kiểm tra xem đã có Phiếu xuất kho hoàn tất cho lệnh này chưa
            $stmtCheckPXK = $this->conn->prepare("SELECT maPXK FROM phieuxuatkho WHERE maLenh = :maLenh AND trangThai = 'Hoàn tất' LIMIT 1 FOR UPDATE");
            $stmtCheckPXK->execute([':maLenh' => $maLenh]);
            $existingPXK = $stmtCheckPXK->fetchColumn();
            if ($existingPXK) {
                $this->conn->rollBack();
                return [
                    'success'       => false,
                    'errorCode'     => 'ALREADY_PROCESSED',
                    'requireReload' => true,
                    'message'       => "Lệnh điều phối '{$maLenh}' đã được lập Phiếu xuất kho ({$existingPXK}) trước đó. Hệ thống sẽ tải lại dữ liệu!"
                ];
            }

            // 4. Lấy danh sách chi tiết điều phối xuất kho
            $sqlCT = "
                SELECT 
                    ct.maChiTiet,
                    ct.maLenh,
                    ct.maLoTP AS maLo,
                    ct.maViTri,
                    ct.soLuongPhanBo,
                    lotp.maTP,
                    tp.tenTP,
                    tp.donViTinh
                FROM chitietdieuphoixuat ct
                INNER JOIN lothanhpham lotp ON ct.maLoTP = lotp.maLoTP
                INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                WHERE ct.maLenh = :maLenh
                ORDER BY ct.maChiTiet ASC
                FOR UPDATE
            ";
            $stmtCT = $this->conn->prepare($sqlCT);
            $stmtCT->execute([':maLenh' => $maLenh]);
            $chiTietList = $stmtCT->fetchAll(PDO::FETCH_ASSOC);

            if (empty($chiTietList)) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'EMPTY_DETAILS',
                    'message'   => "Lệnh điều phối '{$maLenh}' không có chi tiết lô – vị trí nào để xuất kho!"
                ];
            }

            // 5. Kiểm tra số lượng thực xuất hợp lệ (cho phép 0 <= thực xuất <= điều phối, ghi nhận thiếu hàng nếu thực xuất < điều phối)
            if (!is_array($danhSachThucXuat) || empty($danhSachThucXuat)) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'INVALID_QUANTITY',
                    'message'   => 'Vui lòng nhập đầy đủ số lượng thực xuất cho từng lô – vị trí trong phiếu xuất!'
                ];
            }

            $ghiChuTrim = trim((string)$ghiChu);
            $thucXuatMap = [];
            $lyDoDongMap = [];
            $shortLines = [];
            $tongPhanBo = 0.0;
            $tongXuat = 0.0;

            foreach ($chiTietList as $ct) {
                $maCT = $ct['maChiTiet'];
                $slPhanBo = round((float)$ct['soLuongPhanBo'], 2);
                $tongPhanBo = round($tongPhanBo + $slPhanBo, 2);

                if (!array_key_exists($maCT, $danhSachThucXuat) || $danhSachThucXuat[$maCT] === '' || $danhSachThucXuat[$maCT] === null) {
                    $this->conn->rollBack();
                    return [
                        'success'   => false,
                        'errorCode' => 'INVALID_QUANTITY',
                        'message'   => "Dữ liệu xuất kho không hợp lệ: Chưa nhập số lượng thực xuất cho lô '{$ct['maLo']}' tại vị trí '{$ct['maViTri']}'!"
                    ];
                }

                $rawVal = $danhSachThucXuat[$maCT];
                if (!is_numeric($rawVal)) {
                    $this->conn->rollBack();
                    return [
                        'success'   => false,
                        'errorCode' => 'INVALID_QUANTITY',
                        'message'   => "Dữ liệu xuất kho không hợp lệ: Số lượng thực xuất của lô '{$ct['maLo']}' tại vị trí '{$ct['maViTri']}' phải là số!"
                    ];
                }

                $slThucXuat = round((float)$rawVal, 2);

                if (!is_finite($slThucXuat) || $slThucXuat < 0) {
                    $this->conn->rollBack();
                    return [
                        'success'   => false,
                        'errorCode' => 'INVALID_QUANTITY',
                        'message'   => "Dữ liệu xuất kho không hợp lệ: Số lượng thực xuất của lô '{$ct['maLo']}' tại vị trí '{$ct['maViTri']}' không được âm!"
                    ];
                }

                if ($slThucXuat > $slPhanBo + 0.001) {
                    $this->conn->rollBack();
                    return [
                        'success'   => false,
                        'errorCode' => 'QUANTITY_MISMATCH',
                        'message'   => "Số lượng thực xuất không được vượt quá điều phối tại lô '{$ct['maLo']}' (Vị trí {$ct['maViTri']}): Số lượng điều phối là " . number_format($slPhanBo, 0) . " {$ct['donViTinh']}, số lượng nhập là " . number_format($slThucXuat, 0) . " {$ct['donViTinh']}. Vui lòng kiểm tra lại!"
                    ];
                }

                $thucXuatMap[$maCT] = $slThucXuat;
                $tongXuat = round($tongXuat + $slThucXuat, 2);

                if ($slThucXuat + 0.001 < $slPhanBo) {
                    $shortQty = round($slPhanBo - $slThucXuat, 2);
                    $rowReason = is_array($lyDoTheoDong) ? trim((string)($lyDoTheoDong[$maCT] ?? '')) : '';
                    if ($rowReason === '') {
                        $rowReason = $ghiChuTrim !== '' ? $ghiChuTrim : 'Xuất thiếu theo thực tế kiểm đếm tại kho';
                    }
                    $lyDoDongMap[$maCT] = $rowReason;
                    $shortLines[] = [
                        'maLo'      => $ct['maLo'],
                        'tenTP'     => $ct['tenTP'],
                        'maViTri'   => $ct['maViTri'],
                        'donViTinh' => $ct['donViTinh'],
                        'shortQty'  => $shortQty,
                        'reason'    => $rowReason
                    ];
                } else {
                    $lyDoDongMap[$maCT] = null;
                }
            }

            // 6. Kiểm tra số lượng tồn khả dụng mới nhất tại từng lô – vị trí (Mục 3.4.4 - Luồng 8.1)
            $sqlTonLock = "
                SELECT maTonKho, slTon, soLuongTamGiu, trangThai
                FROM tonkho
                WHERE maLoTP = :maLo AND maViTri = :maViTri
                LIMIT 1
                FOR UPDATE
            ";
            $stmtTonLock = $this->conn->prepare($sqlTonLock);

            $tonKhoUpdates = [];
            $thieuTonDetails = [];
            $lotCodesTouched = [];

            foreach ($chiTietList as $ct) {
                $maCT = $ct['maChiTiet'];
                $slPhanBo = round((float)$ct['soLuongPhanBo'], 2);
                $slThucXuat = $thucXuatMap[$maCT];

                $stmtTonLock->execute([
                    ':maLo'    => $ct['maLo'],
                    ':maViTri' => $ct['maViTri']
                ]);
                $tk = $stmtTonLock->fetch(PDO::FETCH_ASSOC);

                if (!$tk) {
                    $thieuTonDetails[] = "Lô {$ct['maLo']} ({$ct['tenTP']}) tại vị trí {$ct['maViTri']}: Không tìm thấy bản ghi tồn kho.";
                    continue;
                }

                $slTon = round((float)$tk['slTon'], 2);
                $slTamGiu = round((float)$tk['soLuongTamGiu'], 2);
                // Lượng tạm giữ của các lệnh khác (nếu có) ngoài lệnh hiện tại
                $slTamGiuLenhKhac = max(0.0, round($slTamGiu - $slPhanBo, 2));
                $slKhaDungChoLenh = max(0.0, round($slTon - $slTamGiuLenhKhac, 2));

                if ($slThucXuat > 0.001 && !in_array($tk['trangThai'], ['Khả dụng', 'Đang giữ'], true)) {
                    $thieuTonDetails[] = "Lô {$ct['maLo']} ({$ct['tenTP']}) tại vị trí {$ct['maViTri']}: Tồn kho đang ở trạng thái '{$tk['trangThai']}' (không khả dụng để xuất).";
                } elseif ($slThucXuat > 0.001 && ($slTon + 0.001 < $slThucXuat || $slKhaDungChoLenh + 0.001 < $slThucXuat)) {
                    $khaDungHienCo = min($slTon, $slKhaDungChoLenh);
                    $thieu = $slThucXuat - $khaDungHienCo;
                    $thieuTonDetails[] = "Lô {$ct['maLo']} ({$ct['tenTP']}) tại vị trí {$ct['maViTri']}: Cần xuất " . number_format($slThucXuat, 0) . " {$ct['donViTinh']}, tồn khả dụng hiện có " . number_format($khaDungHienCo, 0) . " {$ct['donViTinh']} (Thiếu " . number_format($thieu, 0) . " {$ct['donViTinh']}).";
                } else {
                    $slTonMoi = max(0.0, round($slTon - $slThucXuat, 2));
                    $slTamGiuMoi = max(0.0, round($slTamGiu - $slPhanBo, 2));
                    $trangThaiMoi = ($tk['trangThai'] === 'Chờ hủy')
                        ? 'Chờ hủy'
                        : (($slTamGiuMoi <= 0) ? 'Khả dụng' : 'Đang giữ');
                    $tonKhoUpdates[] = [
                        'maTonKho'       => $tk['maTonKho'],
                        'maLo'           => $ct['maLo'],
                        'maTP'           => $ct['maTP'],
                        'maViTri'        => $ct['maViTri'],
                        'slPhanBo'       => $slPhanBo,
                        'slXuat'         => $slThucXuat,
                        'slTonMoi'       => $slTonMoi,
                        'slTamGiuMoi'    => $slTamGiuMoi,
                        'trangThaiMoi'   => $trangThaiMoi,
                        'lyDoChenhLech'  => $lyDoDongMap[$maCT],
                        'tenTP'          => $ct['tenTP'],
                        'donViTinh'      => $ct['donViTinh']
                    ];
                    $lotCodesTouched[$ct['maLo']] = $ct['maLo'];
                }
            }

            // Luồng 8.1: Tồn khả dụng không đủ -> Từ chối xuất, không trừ tồn, không giải phóng lượng giữ, thông báo Quản lý kho
            if (!empty($thieuTonDetails)) {
                $this->conn->rollBack();
                $chiTietLoi = implode(' | ', $thieuTonDetails);
                return [
                    'success'         => false,
                    'errorCode'       => 'INSUFFICIENT_STOCK',
                    'notifyManager'   => true,
                    'shortageDetails' => $thieuTonDetails,
                    'message'         => "Không đủ tồn kho khả dụng để xuất: {$chiTietLoi}"
                ];
            }

            // 7. Sinh mã Phiếu xuất kho duy nhất: PXK_TP_YYYYMMDD_XXX
            $today = date('Ymd');
            $prefix = "PXK_TP_{$today}_";
            $stmtMaxPXK = $this->conn->prepare("
                SELECT maPXK 
                FROM phieuxuatkho 
                WHERE maPXK LIKE :prefix 
                ORDER BY maPXK DESC 
                LIMIT 1 
                FOR UPDATE
            ");
            $stmtMaxPXK->execute([':prefix' => $prefix . '%']);
            $lastMaPXK = $stmtMaxPXK->fetchColumn();

            $seq = 1;
            if ($lastMaPXK && preg_match('/_(\d+)$/', $lastMaPXK, $m)) {
                $seq = (int)$m[1] + 1;
            }
            $maPXK = $prefix . str_pad($seq, 3, '0', STR_PAD_LEFT);

            $tongThieu = round($tongPhanBo - $tongXuat, 2);
            $isThieuHang = ($tongThieu > 0.001);

            $summaryShortage = !empty($shortLines)
                ? implode('; ', array_map(
                    fn($x) => $x['maLo'] . ' (-' . number_format($x['shortQty'], 2, '.', '') . ' ' . $x['donViTinh'] . '): ' . $x['reason'],
                    $shortLines
                ))
                : '';

            $lyDoChenhLechPXK = $ghiChuTrim;
            if ($lyDoChenhLechPXK === '') {
                $lyDoChenhLechPXK = $isThieuHang
                    ? $summaryShortage
                    : "Xuất kho thành phẩm theo lệnh điều phối {$maLenh} cho {$lenh['donViYeuCau']} (Tổng SL: " . number_format($tongXuat, 0) . ")";
            }

            // 8. Lưu Phiếu xuất kho vào bảng phieuxuatkho (Mục 3.4.6 & 3.4.7)
            $sqlInsertPXK = "
                INSERT INTO phieuxuatkho (
                    maPXK, maLenh, maKho, donViNhan, ngayXuat, nguoiLap, tongSoLuong, lyDoChenhLech, trangThai
                ) VALUES (
                    :maPXK, :maLenh, :maKho, :donViNhan, NOW(), :nguoiLap, :tongSoLuong, :lyDoChenhLech, 'Hoàn tất'
                )
            ";
            $stmtInsertPXK = $this->conn->prepare($sqlInsertPXK);
            $stmtInsertPXK->execute([
                ':maPXK'         => $maPXK,
                ':maLenh'        => $maLenh,
                ':maKho'         => $lenh['maKho'],
                ':donViNhan'     => $lenh['donViYeuCau'],
                ':nguoiLap'      => $maNV,
                ':tongSoLuong'   => $tongXuat,
                ':lyDoChenhLech' => $lyDoChenhLechPXK
            ]);

            // 8b. Lưu Chi tiết phiếu xuất vào bảng chitietphieuxuat
            $prefixCTPX = "CTPX_{$today}_";
            $stmtMaxCTPX = $this->conn->prepare("
                SELECT maChiTiet FROM chitietphieuxuat WHERE maChiTiet LIKE :pfx ORDER BY maChiTiet DESC LIMIT 1 FOR UPDATE
            ");
            $stmtMaxCTPX->execute([':pfx' => $prefixCTPX . '%']);
            $lastCTPX = $stmtMaxCTPX->fetchColumn();
            $seqCTPX = 1;
            if ($lastCTPX && preg_match('/_(\d+)$/', $lastCTPX, $mCTPX)) {
                $seqCTPX = (int)$mCTPX[1] + 1;
            }
            $sqlInsertCTPX = "
                INSERT INTO chitietphieuxuat (
                    maChiTiet, maPXK, maLoTP, maViTri, soLuongDuKien, soLuongThucXuat, soLuongPhanBo, lyDoChenhLech
                ) VALUES (
                    :maChiTiet, :maPXK, :maLoTP, :maViTri, :soLuongDuKien, :soLuongThucXuat, :soLuongPhanBo, :lyDoChenhLech
                )
            ";
            $stmtInsertCTPX = $this->conn->prepare($sqlInsertCTPX);
            foreach ($tonKhoUpdates as $u) {
                $maCTPX = $prefixCTPX . str_pad($seqCTPX++, 3, '0', STR_PAD_LEFT);
                $stmtInsertCTPX->execute([
                    ':maChiTiet'       => $maCTPX,
                    ':maPXK'           => $maPXK,
                    ':maLoTP'          => $u['maLo'],
                    ':maViTri'         => $u['maViTri'],
                    ':soLuongDuKien'   => $u['slPhanBo'],
                    ':soLuongThucXuat' => $u['slXuat'],
                    ':soLuongPhanBo'   => $u['slPhanBo'],
                    ':lyDoChenhLech'   => $u['lyDoChenhLech']
                ]);
            }

            // 9. Trừ tồn kho tại đúng lô – vị trí và giải phóng lượng hàng đã giữ tương ứng (Mục 3.4.8 & 3.4.9)
            $sqlUpdateTonKho = "
                UPDATE tonkho
                SET slTon = :slTonMoi,
                    soLuongTamGiu = :slTamGiuMoi,
                    trangThai = :trangThaiMoi,
                    ngayCapNhat = NOW()
                WHERE maTonKho = :maTonKho
            ";
            $stmtUpdateTonKho = $this->conn->prepare($sqlUpdateTonKho);

            $sqlUpdateLoTP = "
                UPDATE lothanhpham
                SET soLuongTon = GREATEST(0, soLuongTon - :slXuat)
                WHERE maLoTP = :maLo
            ";
            $stmtUpdateLoTP = $this->conn->prepare($sqlUpdateLoTP);

            $sqlUpdateTP = "
                UPDATE thanhpham
                SET soLuongTon = GREATEST(0, soLuongTon - :slXuat)
                WHERE maTP = :maTP
            ";
            $stmtUpdateTP = $this->conn->prepare($sqlUpdateTP);

            $sqlCheckViTriTon = "
                SELECT COALESCE(SUM(slTon), 0) 
                FROM tonkho 
                WHERE maViTri = :maViTri
            ";
            $stmtCheckViTriTon = $this->conn->prepare($sqlCheckViTriTon);

            $sqlUpdateViTri = "
                UPDATE vitrikho
                SET trangThaiSuDung = CASE
                    WHEN :q1 <= 0 THEN 'Trống'
                    WHEN :q2 >= sucChuaKhaDung THEN 'Đầy'
                    ELSE 'Đang chứa'
                END
                WHERE maViTri = :maViTri
            ";
            $stmtUpdateViTri = $this->conn->prepare($sqlUpdateViTri);

            foreach ($tonKhoUpdates as $u) {
                // Trừ tồn và giải phóng tạm giữ tại bảng tonkho
                $stmtUpdateTonKho->execute([
                    ':slTonMoi'     => $u['slTonMoi'],
                    ':slTamGiuMoi'  => $u['slTamGiuMoi'],
                    ':trangThaiMoi' => $u['trangThaiMoi'],
                    ':maTonKho'     => $u['maTonKho']
                ]);

                if ($u['slXuat'] > 0.001) {
                    // Cập nhật số lượng tồn tại bảng lothanhpham
                    $stmtUpdateLoTP->execute([
                        ':slXuat' => $u['slXuat'],
                        ':maLo'   => $u['maLo']
                    ]);

                    // Cập nhật số lượng tồn tại bảng thanhpham
                    $stmtUpdateTP->execute([
                        ':slXuat' => $u['slXuat'],
                        ':maTP'   => $u['maTP']
                    ]);
                }

                // Cập nhật trạng thái sử dụng kệ theo tổng tồn còn lại thực tế
                $stmtCheckViTriTon->execute([':maViTri' => $u['maViTri']]);
                $tongTonTrenKe = (float)$stmtCheckViTriTon->fetchColumn();
                $stmtUpdateViTri->execute([
                    ':q1'      => $tongTonTrenKe,
                    ':q2'      => $tongTonTrenKe,
                    ':maViTri' => $u['maViTri']
                ]);
            }

            // Đồng bộ trạng thái các lô thành phẩm đã tham gia xuất kho
            $stmtSyncLoStatus = $this->conn->prepare("
                UPDATE lothanhpham l
                SET l.trangThai = CASE
                    WHEN l.trangThai = 'Khóa' THEN 'Khóa'
                    WHEN l.soLuongTon <= 0 THEN 'Đã xuất hết'
                    WHEN EXISTS (SELECT 1 FROM tonkho t WHERE t.maLoTP = l.maLoTP AND t.soLuongTamGiu > 0) THEN 'Đang xuất kho'
                    ELSE 'Đã lưu kho'
                END
                WHERE l.maLoTP = :maLo
            ");
            foreach ($lotCodesTouched as $maLoTouch) {
                $stmtSyncLoStatus->execute([':maLo' => $maLoTouch]);
            }

            // Cập nhật sức chứa hiện tại của Kho xuất
            $sqlUpdateKho = "
                UPDATE kho
                SET sucChuaHienTai = GREATEST(0, sucChuaHienTai - :tongXuat)
                WHERE maKho = :maKho
            ";
            $stmtUpdateKho = $this->conn->prepare($sqlUpdateKho);
            $stmtUpdateKho->execute([
                ':tongXuat' => (int)round($tongXuat),
                ':maKho'    => $lenh['maKho']
            ]);

            // 10. Cập nhật trạng thái lệnh điều phối xuất kho
            $trangThaiLenhMoi = $isThieuHang ? 'Hoàn tất xuất kho (Thiếu hàng)' : 'Hoàn tất xuất kho';
            $sqlUpdateLenh = "
                UPDATE lenhdieuphoixuat
                SET trangThai = :trangThaiLenh
                WHERE maLenh = :maLenh
            ";
            $stmtUpdateLenh = $this->conn->prepare($sqlUpdateLenh);
            $stmtUpdateLenh->execute([
                ':trangThaiLenh' => $trangThaiLenhMoi,
                ':maLenh'        => $maLenh
            ]);

            // Cập nhật trạng thái phiếu yêu cầu xuất tương ứng
            $sqlUpdatePYC = "
                UPDATE phieuyeucauxuat
                SET trangThai = 'Hoàn tất'
                WHERE maPhieuYeuCau = :maPYC
            ";
            $stmtUpdatePYC = $this->conn->prepare($sqlUpdatePYC);
            $stmtUpdatePYC->execute([':maPYC' => $lenh['maPhieuYeuCau']]);

            // 10b. Nếu xuất thiếu (soLuongThucXuat < soLuongPhanBo) -> tự động lập Biên bản thiếu hàng
            $maBienBan = null;
            if ($isThieuHang) {
                $maBienBan = 'BBTH_' . date('Ymd') . '_' . strtoupper(bin2hex(random_bytes(4)));
                $noiDungBB = "Ghi nhận thiếu hàng khi xuất thành phẩm theo lệnh {$maLenh} cho {$lenh['donViYeuCau']}.";
                $lyDoBB = $ghiChuTrim !== ''
                    ? $ghiChuTrim
                    : ($summaryShortage !== '' ? $summaryShortage : 'Xuất thiếu theo thực tế kiểm đếm tại kho');
                $stmtInsertBBTH = $this->conn->prepare("
                    INSERT INTO bienbanthieuhang (maBienBan, maPXK, ngayLap, nguoiLap, noiDung, soLuongThieu, lyDoThieu)
                    VALUES (:maBB, :maPXK, CURRENT_TIMESTAMP, :nguoiLap, :noiDung, :soLuongThieu, :lyDoThieu)
                ");
                $stmtInsertBBTH->execute([
                    ':maBB'         => $maBienBan,
                    ':maPXK'        => $maPXK,
                    ':nguoiLap'     => $maNV,
                    ':noiDung'      => $noiDungBB,
                    ':soLuongThieu' => $tongThieu,
                    ':lyDoThieu'    => $lyDoBB
                ]);
            }

            // 11. Commit toàn bộ Transaction
            $this->conn->commit();

            return [
                'success'      => true,
                'maPXK'        => $maPXK,
                'maLenh'       => $maLenh,
                'maBienBan'    => $maBienBan,
                'soLuongThieu' => $tongThieu,
                'trangThai'    => $trangThaiLenhMoi,
                'message'      => $isThieuHang
                    ? "Xác nhận xuất kho (Thiếu hàng) thành công! Đã lưu Phiếu xuất kho {$maPXK}, lập Biên bản thiếu hàng {$maBienBan} và cập nhật lệnh {$maLenh} thành 'Hoàn tất xuất kho (Thiếu hàng)'."
                    : "Xác nhận xuất kho thành công! Đã lưu Phiếu xuất kho {$maPXK}, trừ tồn kho thành phẩm, giải phóng lượng hàng giữ và cập nhật lệnh {$maLenh} thành 'Hoàn tất xuất kho'."
            ];
        } catch (Exception $e) {
            // Ngoại lệ 9.1: Rollback toàn bộ khi xảy ra lỗi lưu hoặc cập nhật tồn
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Lỗi mPhieuXuatTP::xacNhanXuatKho: " . $e->getMessage());
            return [
                'success'   => false,
                'errorCode' => 'DB_TRANSACTION_ERROR',
                'message'   => 'Thao tác xuất kho thất bại do lỗi hệ thống cơ sở dữ liệu: ' . $e->getMessage()
            ];
        }
    }
}
