<?php
/**
 * =========================================================================
 * MODEL: mDeNghiTieuHuy
 * Use Case: UC 4.4 - Xử lý hàng hư hỏng / tiêu hủy
 * Actor chính: Quản lý kho (Role: VT02 / QuanLyKho)
 * Bảng dữ liệu sử dụng: tonkho, lothanhpham, thanhpham, longuyenlieu,
 *                       nguyenlieu, vitrikho, kho, chitietdieuphoixuat,
 *                       lenhdieuphoixuat, bienbanxulyhanghong, denghitieuhuy
 * =========================================================================
 */
class mDeNghiTieuHuy {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL Singleton từ Database.php
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Xây dựng điều kiện WHERE và câu truy vấn cơ sở dùng chung cho đếm và lấy danh sách tồn kho theo Tab
     */
    private function buildQueryTonKhoTheoTab($loaiHangTab = 'TP', $keyword = '', $maKhoFilter = '') {
        $tab = ($loaiHangTab === 'NL') ? 'NL' : 'TP';
        $params = [];
        $where = ["tk.slTon > 0"];

        if (!empty($maKhoFilter)) {
            $where[] = "vk.maKho = :maKho";
            $params[':maKho'] = trim($maKhoFilter);
        }

        if ($tab === 'TP') {
            $where[] = "tk.maLoTP IS NOT NULL";
            if (!empty($keyword)) {
                $where[] = "(
                    tk.maLoTP LIKE :kw1
                    OR tp.tenTP LIKE :kw2
                    OR tp.maTP LIKE :kw3
                    OR tk.maViTri LIKE :kw4
                    OR k.tenKho LIKE :kw5
                )";
                $kwVal = '%' . trim($keyword) . '%';
                $params[':kw1'] = $kwVal;
                $params[':kw2'] = $kwVal;
                $params[':kw3'] = $kwVal;
                $params[':kw4'] = $kwVal;
                $params[':kw5'] = $kwVal;
            }
            $whereSql = implode(' AND ', $where);
            $fromJoin = "
                FROM tonkho tk
                INNER JOIN lothanhpham lotp ON tk.maLoTP = lotp.maLoTP
                INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                INNER JOIN vitrikho vk ON tk.maViTri = vk.maViTri
                INNER JOIN kho k ON vk.maKho = k.maKho
                WHERE {$whereSql}
            ";
        } else {
            $where[] = "tk.maLoNL IS NOT NULL";
            if (!empty($keyword)) {
                $where[] = "(
                    tk.maLoNL LIKE :kw1
                    OR nl.tenNL LIKE :kw2
                    OR nl.maNL LIKE :kw3
                    OR tk.maViTri LIKE :kw4
                    OR k.tenKho LIKE :kw5
                )";
                $kwVal = '%' . trim($keyword) . '%';
                $params[':kw1'] = $kwVal;
                $params[':kw2'] = $kwVal;
                $params[':kw3'] = $kwVal;
                $params[':kw4'] = $kwVal;
                $params[':kw5'] = $kwVal;
            }
            $whereSql = implode(' AND ', $where);
            $fromJoin = "
                FROM tonkho tk
                INNER JOIN longuyenlieu lonl ON tk.maLoNL = lonl.maLoNL
                INNER JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN nhacungcap ncc ON lonl.maNCC = ncc.maNCC
                INNER JOIN vitrikho vk ON tk.maViTri = vk.maViTri
                INNER JOIN kho k ON vk.maKho = k.maKho
                WHERE {$whereSql}
            ";
        }

        return [
            'tab'      => $tab,
            'fromJoin' => $fromJoin,
            'params'   => $params
        ];
    }

    /**
     * Đếm tổng số dòng tồn kho (Lô – Vị trí) theo Tab phục vụ phân trang server-side
     */
    public function countDanhSachTonKhoTheoTab($loaiHangTab = 'TP', $keyword = '', $maKhoFilter = '') {
        try {
            $q = $this->buildQueryTonKhoTheoTab($loaiHangTab, $keyword, $maKhoFilter);
            $sql = "SELECT COUNT(*) {$q['fromJoin']}";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($q['params']);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Lỗi mDeNghiTieuHuy::countDanhSachTonKhoTheoTab: " . $e->getMessage());
            throw new Exception("Lỗi khi đếm danh sách tồn kho.");
        }
    }

    /**
     * Lấy danh sách lô hàng đang tồn kho theo loại hàng ('TP' hoặc 'NL'), hỗ trợ LIMIT/OFFSET
     * Chỉ lấy các dòng tồn kho thực tế > 0 (tk.slTon > 0)
     * Tính toán rõ:
     * - slTonThucTe = tk.slTon
     * - slDaGiuXuat = Tổng soLuongPhanBo của các lệnh điều phối xuất đang 'Chờ xuất' / 'Chờ xuất kho' tại đúng (maLo, maViTri)
     * - slDaKhoaChatLuong = max(0, tk.soLuongTamGiu - slDaGiuXuat)
     * - slKhaDung = max(0, tk.slTon - tk.soLuongTamGiu)
     */
    public function getDanhSachTonKhoTheoTab($loaiHangTab = 'TP', $keyword = '', $maKhoFilter = '', $limit = null, $offset = 0) {
        try {
            $q = $this->buildQueryTonKhoTheoTab($loaiHangTab, $keyword, $maKhoFilter);
            $tab = $q['tab'];
            $fromJoin = $q['fromJoin'];
            $params = $q['params'];

            $limitSql = '';
            if ($limit !== null && (int)$limit > 0) {
                $limitSql = " LIMIT :limit OFFSET :offset";
            }

            if ($tab === 'TP') {
                $sql = "
                    SELECT 
                        tk.maTonKho,
                        'TP' AS loaiHang,
                        'Thành phẩm' AS tenLoaiHang,
                        tk.maLoTP AS maLo,
                        tk.maViTri,
                        tk.slTon AS slTonThucTe,
                        tk.soLuongTamGiu,
                        tk.ngayCapNhat,
                        tk.trangThai AS trangThaiTonKho,
                        lotp.maTP AS maMatHang,
                        tp.tenTP AS tenMatHang,
                        tp.donViTinh,
                        tp.quyCachDongGoi,
                        lotp.maKeHoach AS nguonGoc,
                        lotp.ngaySanXuat,
                        lotp.hanSuDung,
                        lotp.trangThaiKiemDinh AS trangThaiQC,
                        lotp.trangThai AS trangThaiLo,
                        vk.maKho,
                        k.tenKho,
                        vk.day,
                        vk.ke,
                        vk.tang,
                        DATEDIFF(lotp.hanSuDung, CURDATE()) AS soNgayConHan,
                        COALESCE((
                            SELECT SUM(ct.soLuongPhanBo)
                            FROM chitietdieuphoixuat ct
                            INNER JOIN lenhdieuphoixuat l ON ct.maLenh = l.maLenh
                            WHERE ct.maLoTP = tk.maLoTP
                              AND ct.maViTri = tk.maViTri
                              AND l.trangThai IN ('Chờ xuất', 'Chờ xuất kho')
                        ), 0) AS slDaGiuXuatRaw
                    {$fromJoin}
                    ORDER BY lotp.hanSuDung ASC, tk.maLoTP ASC, tk.maViTri ASC{$limitSql}
                ";
            } else {
                $sql = "
                    SELECT 
                        tk.maTonKho,
                        'NL' AS loaiHang,
                        'Nguyên liệu' AS tenLoaiHang,
                        tk.maLoNL AS maLo,
                        tk.maViTri,
                        tk.slTon AS slTonThucTe,
                        tk.soLuongTamGiu,
                        tk.ngayCapNhat,
                        tk.trangThai AS trangThaiTonKho,
                        lonl.maNL AS maMatHang,
                        nl.tenNL AS tenMatHang,
                        nl.donViTinh,
                        nl.loaiKhoBaoQuan AS quyCachDongGoi,
                        COALESCE(ncc.tenNCC, lonl.maNCC) AS nguonGoc,
                        lonl.ngaySanXuat,
                        lonl.hanSuDung,
                        lonl.trangThaiKiemDinh AS trangThaiQC,
                        lonl.trangThai AS trangThaiLo,
                        vk.maKho,
                        k.tenKho,
                        vk.day,
                        vk.ke,
                        vk.tang,
                        DATEDIFF(lonl.hanSuDung, CURDATE()) AS soNgayConHan,
                        COALESCE((
                            SELECT SUM(ct.soLuongPhanBo)
                            FROM chitietdieuphoixuat ct
                            INNER JOIN lenhdieuphoixuat l ON ct.maLenh = l.maLenh
                            WHERE ct.maLoNL = tk.maLoNL
                              AND ct.maViTri = tk.maViTri
                              AND l.trangThai IN ('Chờ xuất', 'Chờ xuất kho')
                        ), 0) AS slDaGiuXuatRaw
                    {$fromJoin}
                    ORDER BY lonl.hanSuDung ASC, tk.maLoNL ASC, tk.maViTri ASC{$limitSql}
                ";
            }

            $stmt = $this->conn->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, PDO::PARAM_STR);
            }
            if ($limitSql !== '') {
                $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
                $stmt->bindValue(':offset', max(0, (int)$offset), PDO::PARAM_INT);
            }
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $result = [];
            foreach ($rows as $r) {
                $slTon = (float)$r['slTonThucTe'];
                $slTamGiu = (float)$r['soLuongTamGiu'];
                $slDaGiuXuat = min($slTamGiu, (float)$r['slDaGiuXuatRaw']);
                $slDaKhoa = max(0.0, $slTamGiu - $slDaGiuXuat);
                $slKhaDung = max(0.0, round($slTon - $slTamGiu, 2));

                $r['slTonThucTe'] = $slTon;
                $r['slDaGiuXuat'] = $slDaGiuXuat;
                $r['slDaKhoaChatLuong'] = $slDaKhoa;
                $r['slKhaDung'] = $slKhaDung;
                $r['viTriHienThi'] = "Dãy {$r['day']} • Kệ {$r['ke']} • Tầng {$r['tang']}";
                $result[] = $r;
            }

            return $result;
        } catch (PDOException $e) {
            error_log("Lỗi mDeNghiTieuHuy::getDanhSachTonKhoTheoTab: " . $e->getMessage());
            throw new Exception("Lỗi khi tải danh sách tồn kho: " . $e->getMessage());
        }
    }

    /**
     * Lấy thông tin chi tiết 1 dòng tồn kho (Lô – Vị trí) theo maTonKho
     */
    public function getChiTietTonKhoById($maTonKho) {
        try {
            $stmtType = $this->conn->prepare("SELECT maLoTP, maLoNL FROM tonkho WHERE maTonKho = :id LIMIT 1");
            $stmtType->execute([':id' => $maTonKho]);
            $row = $stmtType->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return null;
            }
            $loai = !empty($row['maLoTP']) ? 'TP' : 'NL';

            $list = $this->getDanhSachTonKhoTheoTab($loai);
            foreach ($list as $item) {
                if ($item['maTonKho'] === $maTonKho) {
                    return $item;
                }
            }
            return null;
        } catch (PDOException $e) {
            error_log("Lỗi mDeNghiTieuHuy::getChiTietTonKhoById: " . $e->getMessage());
            throw new Exception("Lỗi khi tải thông tin lô – vị trí tồn kho.");
        }
    }

    /**
     * Lấy danh sách kho theo loại hàng ('TP' hoặc 'NL') để phục vụ bộ lọc
     */
    public function getDanhSachKhoTheoLoai($loaiHangTab = 'TP') {
        try {
            $loaiKho = ($loaiHangTab === 'NL') ? 'Kho NVL' : 'Kho Thành phẩm';
            $stmt = $this->conn->prepare("
                SELECT maKho, tenKho, loaiKho 
                FROM kho 
                WHERE loaiKho = :loaiKho AND trangThai = 'Hoạt động'
                ORDER BY maKho ASC
            ");
            $stmt->execute([':loaiKho' => $loaiKho]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Lỗi mDeNghiTieuHuy::getDanhSachKhoTheoLoai: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy danh sách các giá trị trạng thái thực tế có trong bảng denghitieuhuy theo tab ('TP' hoặc 'NL')
     */
    public function getDanhSachTrangThaiDeNghi($loaiHangTab = '') {
        try {
            $where = ["d.trangThai IS NOT NULL", "d.trangThai <> ''"];
            if ($loaiHangTab === 'TP') {
                $where[] = "tk.maLoTP IS NOT NULL";
            } elseif ($loaiHangTab === 'NL') {
                $where[] = "tk.maLoNL IS NOT NULL";
            }

            $whereSql = 'WHERE ' . implode(' AND ', $where);
            $sql = "
                SELECT DISTINCT d.trangThai
                FROM denghitieuhuy d
                INNER JOIN tonkho tk ON d.maTonKho = tk.maTonKho
                {$whereSql}
                ORDER BY
                    FIELD(d.trangThai, 'Chờ duyệt', 'Đã duyệt', 'Đã tiêu hủy', 'Từ chối', 'Nháp'),
                    d.trangThai ASC
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_COLUMN);
        } catch (PDOException $e) {
            error_log("Lỗi mDeNghiTieuHuy::getDanhSachTrangThaiDeNghi: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Xây dựng điều kiện WHERE dùng chung cho đếm và lấy lịch sử Đề nghị tiêu hủy
     */
    private function buildWhereDeNghiDaLap($loaiHangTab = '', $trangThaiFilter = '', $keywordHist = '') {
        $where = [];
        $params = [];

        if ($loaiHangTab === 'TP') {
            $where[] = "tk.maLoTP IS NOT NULL";
        } elseif ($loaiHangTab === 'NL') {
            $where[] = "tk.maLoNL IS NOT NULL";
        }

        $trangThaiClean = trim((string)$trangThaiFilter);
        if ($trangThaiClean !== '') {
            $where[] = "d.trangThai = :trangThaiHist";
            $params[':trangThaiHist'] = $trangThaiClean;
        }

        $kwClean = trim((string)$keywordHist);
        if ($kwClean !== '') {
            $kwVal = '%' . $kwClean . '%';
            $where[] = "(
                d.maDeNghi LIKE :hkw1
                OR COALESCE(tk.maLoTP, tk.maLoNL) LIKE :hkw2
                OR d.lyDo LIKE :hkw3
                OR COALESCE(nv.hoTen, d.nguoiDeNghi) LIKE :hkw4
                OR COALESCE(b.maBienBan, d.maBienBanXuLy, '') LIKE :hkw5
            )";
            $params[':hkw1'] = $kwVal;
            $params[':hkw2'] = $kwVal;
            $params[':hkw3'] = $kwVal;
            $params[':hkw4'] = $kwVal;
            $params[':hkw5'] = $kwVal;
        }

        return [
            'whereSql' => !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '',
            'params'   => $params
        ];
    }

    /**
     * Đếm tổng số Đề nghị tiêu hủy theo bộ lọc phục vụ phân trang server-side
     */
    public function countDanhSachDeNghiDaLap($loaiHangTab = '', $trangThaiFilter = '', $keywordHist = '') {
        try {
            $filter = $this->buildWhereDeNghiDaLap($loaiHangTab, $trangThaiFilter, $keywordHist);
            $sql = "
                SELECT COUNT(*)
                FROM denghitieuhuy d
                INNER JOIN tonkho tk ON d.maTonKho = tk.maTonKho
                LEFT JOIN bienbanxulyhanghong b ON (
                    (d.maDeNghi LIKE 'DNTH\_%' AND b.maBienBan = REPLACE(d.maDeNghi, 'DNTH_', 'BBHH_'))
                    OR b.maBienBan = d.maBienBanXuLy
                )
                LEFT JOIN nhanvien nv ON d.nguoiDeNghi = nv.maNV
                {$filter['whereSql']}
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($filter['params']);
            return (int)$stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Lỗi mDeNghiTieuHuy::countDanhSachDeNghiDaLap: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Lấy lịch sử các Đề nghị tiêu hủy / Biên bản xử lý hàng hỏng đã lập (có lọc trạng thái, tìm kiếm và LIMIT/OFFSET)
     */
    public function getDanhSachDeNghiDaLap($loaiHangTab = '', $trangThaiFilter = '', $keywordHist = '', $limit = null, $offset = 0) {
        try {
            $filter = $this->buildWhereDeNghiDaLap($loaiHangTab, $trangThaiFilter, $keywordHist);
            $whereSql = $filter['whereSql'];
            $params = $filter['params'];

            $limitSql = '';
            if ($limit !== null && (int)$limit > 0) {
                $limitSql = " LIMIT :limit OFFSET :offset";
            }

            $sql = "
                SELECT 
                    d.maDeNghi,
                    d.maTonKho,
                    COALESCE(d.lanTrinh, 1) AS lanTrinh,
                    COALESCE(tk.maLoTP, tk.maLoNL) AS maLo,
                    CASE WHEN tk.maLoTP IS NOT NULL THEN 'Thành phẩm' ELSE 'Nguyên liệu' END AS loaiHang,
                    d.soLuong,
                    d.lyDo,
                    d.minhChung,
                    COALESCE(nv.hoTen, d.nguoiDeNghi) AS nguoiDeNghi,
                    d.ngayDeNghi,
                    d.trangThai,
                    CASE
                        WHEN d.trangThai = 'Từ chối' THEN (
                            SELECT ppd.lyDoTuChoi
                            FROM phieupheduyet ppd
                            WHERE ppd.maDeNghi = d.maDeNghi
                              AND ppd.ketQua = 'Từ chối'
                            ORDER BY ppd.ngayPheDuyet DESC, ppd.maPheDuyet DESC
                            LIMIT 1
                        )
                        ELSE NULL
                    END AS lyDoTuChoi,
                    COALESCE(
                        b.maBienBan,
                        NULLIF(d.maBienBanXuLy, ''),
                        (
                            SELECT b2.maBienBan
                            FROM bienbanxulyhanghong b2
                            INNER JOIN chitietxulyhanghong ct ON b2.maBienBan = ct.maBienBan
                            WHERE ct.maViTri = tk.maViTri
                              AND (
                                  (tk.maLoNL IS NOT NULL AND ct.maLoNL = tk.maLoNL)
                                  OR (tk.maLoTP IS NOT NULL AND ct.maLoTP = tk.maLoTP)
                              )
                            ORDER BY ABS(TIMESTAMPDIFF(SECOND, b2.ngayLap, d.ngayDeNghi)) ASC
                            LIMIT 1
                        )
                    ) AS maBienBan,
                    b.lyDo AS nguyenNhan,
                    b.phuongAnXuLy AS bienPhapXuLy,
                    b.ngayLap
                FROM denghitieuhuy d
                INNER JOIN tonkho tk ON d.maTonKho = tk.maTonKho
                LEFT JOIN bienbanxulyhanghong b ON (
                    (d.maDeNghi LIKE 'DNTH\_%' AND b.maBienBan = REPLACE(d.maDeNghi, 'DNTH_', 'BBHH_'))
                    OR b.maBienBan = d.maBienBanXuLy
                )
                LEFT JOIN nhanvien nv ON d.nguoiDeNghi = nv.maNV
                {$whereSql}
                ORDER BY d.ngayDeNghi DESC, d.maDeNghi DESC{$limitSql}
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
            error_log("Lỗi mDeNghiTieuHuy::getDanhSachDeNghiDaLap: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Lấy thông tin chi tiết một Đề nghị tiêu hủy (kèm lý do từ chối của Ban giám đốc & tồn kho mới nhất)
     * Phục vụ xem chi tiết và chỉnh sửa gửi lại khi bị từ chối
     */
    public function getChiTietDeNghiById($maDeNghi) {
        $maDeNghiClean = trim((string)$maDeNghi);
        if ($maDeNghiClean === '') {
            return null;
        }

        try {
            $sql = "
                SELECT
                    d.maDeNghi,
                    d.ngayDeNghi,
                    d.nguoiDeNghi AS maNguoiDeNghi,
                    COALESCE(nv.hoTen, d.nguoiDeNghi) AS tenNguoiDeNghi,
                    d.maTonKho,
                    d.soLuong,
                    d.lyDo,
                    d.maBienBanXuLy,
                    d.minhChung,
                    d.trangThai,
                    COALESCE(d.lanTrinh, 1) AS lanTrinh,
                    COALESCE(tk.maLoTP, tk.maLoNL) AS maLo,
                    CASE WHEN tk.maLoTP IS NOT NULL THEN 'TP' ELSE 'NL' END AS loaiHang,
                    COALESCE(
                        b.maBienBan,
                        NULLIF(d.maBienBanXuLy, ''),
                        ''
                    ) AS maBienBan,
                    b.phuongAnXuLy AS bienPhapXuLy
                FROM denghitieuhuy d
                INNER JOIN tonkho tk ON d.maTonKho = tk.maTonKho
                LEFT JOIN bienbanxulyhanghong b ON (
                    (d.maDeNghi LIKE 'DNTH\_%' AND b.maBienBan = REPLACE(d.maDeNghi, 'DNTH_', 'BBHH_'))
                    OR b.maBienBan = d.maBienBanXuLy
                )
                LEFT JOIN nhanvien nv ON d.nguoiDeNghi = nv.maNV
                WHERE d.maDeNghi = :maDeNghi
                LIMIT 1
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':maDeNghi' => $maDeNghiClean]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                return null;
            }

            // Trích xuất phương án xử lý gốc ('Tiêu hủy' hoặc 'Chuyển kho lỗi') từ chuỗi lưu trong biên bản
            $phuongAnChon = 'Tiêu hủy';
            $rawMethod = trim((string)($row['bienPhapXuLy'] ?? ''));
            if ($rawMethod !== '') {
                $firstPart = trim(explode('|', $rawMethod)[0]);
                if (in_array($firstPart, ['Tiêu hủy', 'Chuyển kho lỗi'], true)) {
                    $phuongAnChon = $firstPart;
                }
            }
            $row['phuongAnChon'] = $phuongAnChon;

            // Lấy lịch sử phê duyệt / từ chối từ bảng phieupheduyet
            $stmtPD = $this->conn->prepare("
                SELECT
                    ppd.maPheDuyet,
                    ppd.lanTrinh,
                    ppd.ngayPheDuyet,
                    ppd.nguoiPheDuyet,
                    COALESCE(nv.hoTen, ppd.nguoiPheDuyet) AS tenNguoiPheDuyet,
                    ppd.ketQua,
                    ppd.lyDoTuChoi
                FROM phieupheduyet ppd
                LEFT JOIN nhanvien nv ON ppd.nguoiPheDuyet = nv.maNV
                WHERE ppd.maDeNghi = :maDeNghi
                ORDER BY ppd.ngayPheDuyet DESC, ppd.maPheDuyet DESC
            ");
            $stmtPD->execute([':maDeNghi' => $maDeNghiClean]);
            $lichSuDuyet = $stmtPD->fetchAll(PDO::FETCH_ASSOC);
            $row['lichSuPheDuyet'] = $lichSuDuyet;

            $latestReject = null;
            if (($row['trangThai'] ?? '') === 'Từ chối') {
                foreach ($lichSuDuyet as $pd) {
                    if (($pd['ketQua'] ?? '') === 'Từ chối') {
                        $latestReject = $pd;
                        break;
                    }
                }
            }
            $row['tuChoiGanNhat'] = $latestReject;
            $row['lyDoTuChoi'] = $latestReject['lyDoTuChoi'] ?? '';

            // Nạp dữ liệu tồn kho mới nhất của đúng lô – vị trí gắn với đề nghị
            $row['tonKho'] = $this->getChiTietTonKhoById($row['maTonKho']);

            return $row;
        } catch (PDOException $e) {
            error_log("Lỗi mDeNghiTieuHuy::getChiTietDeNghiById: " . $e->getMessage());
            throw new Exception("Lỗi khi tải chi tiết đề nghị tiêu hủy.");
        }
    }

    /**
     * CẬP NHẬT & TRÌNH LẠI ĐỀ NGHỊ TIÊU HỦY SAU KHI BỊ TỪ CHỐI (TRANSACTION TOÀN VẸN CSDL)
     * - Chỉ cho phép đối với đề nghị đang ở trạng thái 'Từ chối' (đã được Ban giám đốc mở khóa tồn kho trước đó).
     * - Kiểm tra lại tồn khả dụng mới nhất (FOR UPDATE) và KHÓA LẠI số lượng hàng hỏng mới trong tonkho.soLuongTamGiu.
     * - Cập nhật lại thông tin đề nghị, đồng bộ biên bản xử lý hàng hỏng, tăng lanTrinh + 1, chuyển trạng thái về 'Chờ duyệt'.
     */
    public function capNhatVaTrinhLaiDeNghi($maDeNghi, $soLuongHongInput, $lyDoInput, $phuongAnInput, $nguoiLap, $fileInfo = null, $initialAvailableClient = null) {
        $maDeNghiClean = trim((string)$maDeNghi);
        if ($maDeNghiClean === '') {
            return [
                'success'   => false,
                'errorCode' => 'MISSING_PROPOSAL_ID',
                'message'   => 'Không xác định được mã đề nghị cần chỉnh sửa và gửi lại!'
            ];
        }

        if ($soLuongHongInput === '' || $soLuongHongInput === null || !is_numeric($soLuongHongInput)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_QUANTITY',
                'field'     => 'soLuongHong',
                'message'   => 'Số lượng hàng hỏng cần xử lý phải là một số hợp lệ!'
            ];
        }

        $soLuongHong = round((float)$soLuongHongInput, 2);
        if ($soLuongHong <= 0) {
            return [
                'success'   => false,
                'errorCode' => 'NON_POSITIVE_QUANTITY',
                'field'     => 'soLuongHong',
                'message'   => 'Số lượng hàng hỏng cần xử lý phải lớn hơn 0!'
            ];
        }

        $lyDoClean = trim((string)$lyDoInput);
        if ($lyDoClean === '') {
            return [
                'success'   => false,
                'errorCode' => 'EMPTY_REASON',
                'field'     => 'lyDo',
                'message'   => 'Vui lòng nhập lý do hàng hư hỏng / quá hạn cần xử lý!'
            ];
        }
        if (mb_strlen($lyDoClean, 'UTF-8') > 255) {
            return [
                'success'   => false,
                'errorCode' => 'REASON_TOO_LONG',
                'field'     => 'lyDo',
                'message'   => 'Lý do hàng hỏng không được vượt quá 255 ký tự!'
            ];
        }
        if (preg_match('/<\s*script/i', $lyDoClean)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_REASON_CONTENT',
                'field'     => 'lyDo',
                'message'   => 'Nội dung lý do xử lý chứa ký tự không hợp lệ!'
            ];
        }

        $phuongAnClean = trim((string)$phuongAnInput);
        $allowedMethods = ['Tiêu hủy', 'Chuyển kho lỗi'];
        if ($phuongAnClean === '' || !in_array($phuongAnClean, $allowedMethods, true)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_METHOD',
                'field'     => 'phuongAnXuLy',
                'message'   => 'Vui lòng chọn phương án xử lý hợp lệ (Tiêu hủy hoặc Chuyển kho lỗi)!'
            ];
        }

        $fileCheck = $this->validateFileMinhChung($fileInfo);
        if (!$fileCheck['valid']) {
            return [
                'success'   => false,
                'errorCode' => $fileCheck['errorCode'],
                'field'     => 'minhChung',
                'message'   => $fileCheck['message']
            ];
        }

        $savedFilePath = null;
        $fileCreatedByThisTx = false;

        try {
            $this->conn->beginTransaction();

            // 1. Khóa bản ghi denghitieuhuy bằng FOR UPDATE
            $stmtLockDN = $this->conn->prepare("
                SELECT maDeNghi, maTonKho, soLuong, minhChung, maBienBanXuLy, trangThai, COALESCE(lanTrinh, 1) AS lanTrinh
                FROM denghitieuhuy
                WHERE maDeNghi = :maDeNghi
                LIMIT 1
                FOR UPDATE
            ");
            $stmtLockDN->execute([':maDeNghi' => $maDeNghiClean]);
            $dnRow = $stmtLockDN->fetch(PDO::FETCH_ASSOC);

            if (!$dnRow) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'NOT_FOUND',
                    'message'   => "Không tìm thấy đề nghị tiêu hủy '{$maDeNghiClean}' trong hệ thống!"
                ];
            }

            if ($dnRow['trangThai'] !== 'Từ chối') {
                $this->conn->rollBack();
                return [
                    'success'       => false,
                    'errorCode'     => 'INVALID_STATUS',
                    'requireReload' => true,
                    'message'       => "Đề nghị '{$maDeNghiClean}' hiện đang ở trạng thái '{$dnRow['trangThai']}', chỉ có thể chỉnh sửa và gửi lại khi ở trạng thái 'Từ chối'!"
                ];
            }

            // 2. Khóa dòng tồn kho tương ứng (FOR UPDATE)
            $stmtLockTon = $this->conn->prepare("
                SELECT
                    tk.maTonKho,
                    tk.maLoNL,
                    tk.maLoTP,
                    tk.maViTri,
                    tk.slTon,
                    tk.soLuongTamGiu,
                    tk.trangThai,
                    vk.maKho
                FROM tonkho tk
                INNER JOIN vitrikho vk ON tk.maViTri = vk.maViTri
                WHERE tk.maTonKho = :maTonKho
                LIMIT 1
                FOR UPDATE
            ");
            $stmtLockTon->execute([':maTonKho' => $dnRow['maTonKho']]);
            $ton = $stmtLockTon->fetch(PDO::FETCH_ASSOC);

            if (!$ton) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'STOCK_NOT_FOUND',
                    'message'   => 'Không tìm thấy bản ghi tồn kho gắn với đề nghị này!'
                ];
            }

            $isTP = !empty($ton['maLoTP']);
            $maLo = $isTP ? $ton['maLoTP'] : $ton['maLoNL'];

            $slTonHienTai = (float)$ton['slTon'];
            $slTamGiuHienTai = (float)$ton['soLuongTamGiu'];
            $slKhaDungHienTai = max(0.0, round($slTonHienTai - $slTamGiuHienTai, 2));

            // Vì khi bị từ chối Ban giám đốc đã mở khóa lượng hàng hỏng cũ, kiểm tra lại khả dụng mới nhất để khóa lại
            if ($soLuongHong > $slKhaDungHienTai) {
                $this->conn->rollBack();
                if ($initialAvailableClient !== null && is_numeric($initialAvailableClient) && $soLuongHong <= (float)$initialAvailableClient && $slKhaDungHienTai < (float)$initialAvailableClient) {
                    return [
                        'success'       => false,
                        'errorCode'     => 'CONCURRENT_STOCK_CHANGED',
                        'requireReload' => true,
                        'message'       => 'Số lượng hàng khả dụng tại lô–vị trí đã thay đổi, không đủ để khóa lại số lượng hàng hỏng cần xử lý. Vui lòng kiểm tra lại số lượng.'
                    ];
                }
                return [
                    'success'   => false,
                    'errorCode' => 'EXCEEDS_AVAILABLE_STOCK',
                    'field'     => 'soLuongHong',
                    'message'   => 'Số lượng đề xuất vượt quá số lượng hàng khả dụng hiện tại tại lô–vị trí. Vui lòng kiểm tra lại số lượng.'
                ];
            }

            // 3. Xử lý file minh chứng mới (nếu có tải lên; nếu không thì giữ nguyên file cũ)
            $finalFileName = !empty($dnRow['minhChung']) ? $dnRow['minhChung'] : null;
            if ($fileCheck['hasFile']) {
                $uploadDir = __DIR__ . '/../uploads/minhchung';
                if (!is_dir($uploadDir)) {
                    if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                        throw new Exception('Không thể khởi tạo thư mục lưu trữ file minh chứng!');
                    }
                }
                if (!is_writable($uploadDir)) {
                    throw new Exception('Thư mục lưu trữ file minh chứng không có quyền ghi!');
                }

                $today = date('Ymd');
                $randHex = bin2hex(random_bytes(3));
                $finalFileName = "MC_{$today}_R{$randHex}." . $fileCheck['ext'];
                $savedFilePath = $uploadDir . '/' . $finalFileName;

                while (file_exists($savedFilePath)) {
                    $randHex = bin2hex(random_bytes(3));
                    $finalFileName = "MC_{$today}_R{$randHex}." . $fileCheck['ext'];
                    $savedFilePath = $uploadDir . '/' . $finalFileName;
                }

                $moved = is_uploaded_file($fileCheck['tmpPath'])
                    ? move_uploaded_file($fileCheck['tmpPath'], $savedFilePath)
                    : copy($fileCheck['tmpPath'], $savedFilePath);

                if (!$moved || !is_file($savedFilePath)) {
                    throw new Exception('Không thể lưu file minh chứng mới lên máy chủ!');
                }
                $fileCreatedByThisTx = true;
            }

            // 4. Chuẩn bị chuỗi phuongAnXuLy đồng bộ
            $bienPhapParts = [
                $phuongAnClean,
                "Vị trí: {$ton['maViTri']}"
            ];
            if ($finalFileName !== null) {
                $bienPhapParts[] = "Minh chứng: {$finalFileName}";
            }
            $bienPhapXuLyDB = implode(' | ', $bienPhapParts);
            if (mb_strlen($bienPhapXuLyDB, 'UTF-8') > 255) {
                throw new Exception('Thông tin phương án xử lý vượt quá độ dài cột dữ liệu (255 ký tự)!');
            }

            // 5. KHÓA LẠI số lượng hàng hỏng mới trong tonkho.soLuongTamGiu & đồng bộ trạng thái tồn kho
            // Chỉ đặt 'Chờ hủy' nếu toàn bộ tồn trên kệ đã bị khóa chờ hủy; khóa một phần đặt 'Đang giữ' để phần tốt còn lại vẫn khả dụng FEFO
            $newTamGiu = round($slTamGiuHienTai + $soLuongHong, 2);
            $newTrangThaiTon = ($slTonHienTai > 0 && $newTamGiu + 0.0001 >= $slTonHienTai)
                ? 'Chờ hủy'
                : 'Đang giữ';
            $this->conn->prepare("
                UPDATE tonkho
                SET soLuongTamGiu = :newTamGiu,
                    trangThai = :trangThaiTon,
                    ngayCapNhat = NOW()
                WHERE maTonKho = :maTonKho
            ")->execute([
                ':newTamGiu'    => $newTamGiu,
                ':trangThaiTon' => $newTrangThaiTon,
                ':maTonKho'     => $ton['maTonKho']
            ]);

            // 6. Cập nhật đề nghị tiêu hủy -> trạng thái 'Chờ duyệt' & tăng lanTrinh
            $nguoiLapNV = trim((string)$nguoiLap);
            $newLanTrinh = (int)$dnRow['lanTrinh'] + 1;

            $this->conn->prepare("
                UPDATE denghitieuhuy
                SET ngayDeNghi  = NOW(),
                    nguoiDeNghi = :nguoiDeNghi,
                    soLuong     = :soLuong,
                    lyDo        = :lyDo,
                    minhChung   = :minhChung,
                    trangThai   = 'Chờ duyệt',
                    lanTrinh    = :lanTrinh
                WHERE maDeNghi = :maDeNghi
            ")->execute([
                ':nguoiDeNghi' => $nguoiLapNV,
                ':soLuong'     => $soLuongHong,
                ':lyDo'        => $lyDoClean,
                ':minhChung'   => $finalFileName,
                ':lanTrinh'    => $newLanTrinh,
                ':maDeNghi'    => $maDeNghiClean
            ]);

            // 7. Đồng bộ Biên bản xử lý hàng hỏng & Chi tiết xử lý hàng hỏng liên kết (nếu có)
            $maBienBanLinked = '';
            if (strpos($maDeNghiClean, 'DNTH_') === 0) {
                $maBienBanLinked = 'BBHH_' . substr($maDeNghiClean, 5);
            } elseif (!empty($dnRow['maBienBanXuLy'])) {
                $maBienBanLinked = $dnRow['maBienBanXuLy'];
            }

            if ($maBienBanLinked !== '') {
                $stmtUpdBB = $this->conn->prepare("
                    UPDATE bienbanxulyhanghong
                    SET ngayLap      = NOW(),
                        nguoiLap     = :nguoiLap,
                        soLuongXuLy  = :soLuongXuLy,
                        lyDo         = :lyDo,
                        phuongAnXuLy = :phuongAnXuLy,
                        minhChung    = :minhChung,
                        trangThai    = 'Chờ duyệt'
                    WHERE maBienBan = :maBienBan
                ");
                $stmtUpdBB->execute([
                    ':nguoiLap'     => $nguoiLapNV,
                    ':soLuongXuLy'  => $soLuongHong,
                    ':lyDo'         => $lyDoClean,
                    ':phuongAnXuLy' => $bienPhapXuLyDB,
                    ':minhChung'    => $finalFileName,
                    ':maBienBan'    => $maBienBanLinked
                ]);

                if ($stmtUpdBB->rowCount() > 0) {
                    $this->conn->prepare("
                        UPDATE chitietxulyhanghong
                        SET soLuongHong = :soLuongHong
                        WHERE maBienBan = :maBienBan
                    ")->execute([
                        ':soLuongHong' => $soLuongHong,
                        ':maBienBan'   => $maBienBanLinked
                    ]);
                }
            }

            $this->conn->commit();

            return [
                'success'             => true,
                'maDeNghi'            => $maDeNghiClean,
                'maBienBan'           => $maBienBanLinked,
                'maTonKho'            => $ton['maTonKho'],
                'maLo'                => $maLo,
                'maViTri'             => $ton['maViTri'],
                'soLuongKhoa'         => $soLuongHong,
                'lanTrinh'            => $newLanTrinh,
                'minhChungFile'       => $finalFileName,
                'notifyDirectorBoard' => true,
                'message'             => "Đã cập nhật đề nghị {$maDeNghiClean} (Lần trình {$newLanTrinh}), khóa lại {$soLuongHong} đơn vị hàng hỏng tại lô {$maLo} (Vị trí {$ton['maViTri']}) và gửi lại Ban giám đốc phê duyệt!"
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            if ($fileCreatedByThisTx && $savedFilePath !== null && is_file($savedFilePath)) {
                @unlink($savedFilePath);
            }

            error_log("Lỗi mDeNghiTieuHuy::capNhatVaTrinhLaiDeNghi: " . $e->getMessage());
            return [
                'success'   => false,
                'errorCode' => 'DB_TRANSACTION_ERROR',
                'message'   => 'Không thể cập nhật và gửi lại đề nghị xử lý hàng hỏng do sự cố hệ thống. Dữ liệu tồn kho chưa bị thay đổi!'
            ];
        }
    }

    /**
     * Kiểm tra tính hợp lệ của file minh chứng (nếu người dùng có đính kèm)
     * - Kiểm tra mã lỗi upload
     * - Kiểm tra dung lượng (> 0 và <= 5MB)
     * - Kiểm tra phần mở rộng thuộc whitelist: jpg, jpeg, png, webp, pdf
     * - Kiểm tra MIME type thực tế bằng finfo_file
     */
    public function validateFileMinhChung($fileInfo) {
        if (empty($fileInfo) || !isset($fileInfo['error']) || $fileInfo['error'] === UPLOAD_ERR_NO_FILE) {
            return ['hasFile' => false, 'valid' => true];
        }

        if ($fileInfo['error'] !== UPLOAD_ERR_OK) {
            return [
                'hasFile'   => true,
                'valid'     => false,
                'errorCode' => 'INVALID_FILE_UPLOAD',
                'message'   => 'Tải file minh chứng thất bại (Mã lỗi upload: ' . (int)$fileInfo['error'] . '). Vui lòng kiểm tra lại file!'
            ];
        }

        $fileSize = (int)($fileInfo['size'] ?? 0);
        $maxSize = 5 * 1024 * 1024; // 5MB
        if ($fileSize <= 0 || $fileSize > $maxSize) {
            return [
                'hasFile'   => true,
                'valid'     => false,
                'errorCode' => 'INVALID_FILE_SIZE',
                'message'   => 'File minh chứng không hợp lệ: Dung lượng file phải lớn hơn 0 và không vượt quá 5MB!'
            ];
        }

        $origName = (string)($fileInfo['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedMap = [
            'jpg'  => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'png'  => ['image/png'],
            'webp' => ['image/webp'],
            'pdf'  => ['application/pdf']
        ];

        if (!isset($allowedMap[$ext])) {
            return [
                'hasFile'   => true,
                'valid'     => false,
                'errorCode' => 'INVALID_FILE_EXTENSION',
                'message'   => 'Định dạng file minh chứng không được hỗ trợ! Chỉ chấp nhận các định dạng: JPG, JPEG, PNG, WEBP hoặc PDF.'
            ];
        }

        $tmpPath = $fileInfo['tmp_name'] ?? '';
        if (empty($tmpPath) || !is_file($tmpPath)) {
            return [
                'hasFile'   => true,
                'valid'     => false,
                'errorCode' => 'INVALID_TMP_FILE',
                'message'   => 'Không tìm thấy dữ liệu file minh chứng tạm trên máy chủ!'
            ];
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $realMime = $finfo ? finfo_file($finfo, $tmpPath) : '';
        if ($finfo) {
            finfo_close($finfo);
        }

        if (!in_array($realMime, $allowedMap[$ext], true)) {
            return [
                'hasFile'   => true,
                'valid'     => false,
                'errorCode' => 'INVALID_FILE_MIME',
                'message'   => "Nội dung thực tế của file minh chứng ({$realMime}) không khớp với định dạng {$ext} được phép!"
            ];
        }

        return [
            'hasFile' => true,
            'valid'   => true,
            'ext'     => $ext,
            'mime'    => $realMime,
            'tmpPath' => $tmpPath
        ];
    }

    /**
     * TRÌNH PHÊ DUYỆT & KHÓA HÀNG HƯ HỎNG (TRANSACTION TOÀN VẸN CSDL - MỤC 3.5 -> 3.8 & 4)
     * Các bước thực hiện trong cùng 1 Transaction:
     * 1. Kiểm tra dữ liệu đầu vào: maTonKho, soLuongHong > 0, lyDo không trống (<= 255 ký tự),
     *    phuongAnXuLy chỉ thuộc ['Tiêu hủy', 'Chuyển kho lỗi'], file minh chứng hợp lệ.
     * 2. Mở Transaction và khóa bản ghi tonkho bằng SELECT ... FOR UPDATE.
     * 3. Kiểm tra lại số lượng khả dụng mới nhất tại thời điểm thực thi:
     *    - Nếu người dùng nhập vượt khả dụng hoặc tồn kho đã thay đổi đồng thời không đủ để khóa:
     *      Rollback toàn bộ transaction, không lưu biên bản, không tạo đề nghị, không khóa hàng.
     * 4. Sinh cặp mã đồng bộ 1-1 có khóa FOR UPDATE:
     *    - maBienBan: BBHH_YYYYMMDD_XX
     *    - maDeNghi:  DNTH_YYYYMMDD_XX
     * 5. Nếu có file minh chứng: tạo tên file chuẩn an toàn MC_YYYYMMDD_XX_rand.ext và lưu vào uploads/minhchung/.
     *    Nếu lưu file thất bại -> Rollback ngay lập tức.
     * 6. Khóa số lượng hàng hỏng tại đúng lô – vị trí:
     *    - UPDATE tonkho SET soLuongTamGiu = soLuongTamGiu + :soLuongHong, ngayCapNhat = NOW() WHERE maTonKho = :maTonKho
     *    - Tuyệt đối KHÔNG trừ tonkho.slTon, KHÔNG trừ lothanhpham.soLuongTon hay longuyenlieu.soLuongTon.
     * 7. Lưu Biên bản xử lý hàng hỏng vào bảng bienbanxulyhanghong.
     * 8. Lưu Đề nghị tiêu hủy vào bảng denghitieuhuy ở trạng thái 'Chờ phê duyệt'.
     * 9. Commit Transaction. Nếu xảy ra bất kỳ lỗi nào -> Rollback và chỉ xóa đúng file mới được tạo bởi giao dịch này.
     */
    public function trinhPheDuyetVaKhoaHang($maTonKho, $soLuongHongInput, $lyDoInput, $phuongAnInput, $nguoiLap, $fileInfo = null, $initialAvailableClient = null) {
        $maTonKhoClean = trim((string)$maTonKho);
        if ($maTonKhoClean === '') {
            return [
                'success'   => false,
                'errorCode' => 'MISSING_STOCK_ID',
                'message'   => 'Vui lòng chọn lô hàng và vị trí lưu trữ cần lập đề xuất xử lý!'
            ];
        }

        // Kiểm tra số lượng hàng hỏng
        if ($soLuongHongInput === '' || $soLuongHongInput === null || !is_numeric($soLuongHongInput)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_QUANTITY',
                'field'     => 'soLuongHong',
                'message'   => 'Số lượng hàng hỏng cần xử lý phải là một số hợp lệ!'
            ];
        }

        $soLuongHong = round((float)$soLuongHongInput, 2);
        if ($soLuongHong <= 0) {
            return [
                'success'   => false,
                'errorCode' => 'NON_POSITIVE_QUANTITY',
                'field'     => 'soLuongHong',
                'message'   => 'Số lượng hàng hỏng cần xử lý phải lớn hơn 0!'
            ];
        }

        // Kiểm tra Lý do hàng hỏng (Mục 3.5.6 & 4.3)
        $lyDoClean = trim((string)$lyDoInput);
        if ($lyDoClean === '') {
            return [
                'success'   => false,
                'errorCode' => 'EMPTY_REASON',
                'field'     => 'lyDo',
                'message'   => 'Vui lòng nhập lý do hàng hư hỏng / quá hạn cần xử lý!'
            ];
        }

        if (mb_strlen($lyDoClean, 'UTF-8') > 255) {
            return [
                'success'   => false,
                'errorCode' => 'REASON_TOO_LONG',
                'field'     => 'lyDo',
                'message'   => 'Lý do hàng hỏng không được vượt quá 255 ký tự!'
            ];
        }

        if (preg_match('/<\s*script/i', $lyDoClean)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_REASON_CONTENT',
                'field'     => 'lyDo',
                'message'   => 'Nội dung lý do xử lý chứa ký tự không hợp lệ!'
            ];
        }

        // Kiểm tra Phương án xử lý (Mục 3.4, 3.5.7 & 4.3: Chỉ gồm 'Tiêu hủy' hoặc 'Chuyển kho lỗi')
        $phuongAnClean = trim((string)$phuongAnInput);
        $allowedMethods = ['Tiêu hủy', 'Chuyển kho lỗi'];
        if ($phuongAnClean === '' || !in_array($phuongAnClean, $allowedMethods, true)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_METHOD',
                'field'     => 'phuongAnXuLy',
                'message'   => 'Vui lòng chọn phương án xử lý hợp lệ (Tiêu hủy hoặc Chuyển kho lỗi)!'
            ];
        }

        // Kiểm tra File minh chứng (nếu có) trước khi mở Transaction (Mục 3.5.8 & 4.4)
        $fileCheck = $this->validateFileMinhChung($fileInfo);
        if (!$fileCheck['valid']) {
            return [
                'success'   => false,
                'errorCode' => $fileCheck['errorCode'],
                'field'     => 'minhChung',
                'message'   => $fileCheck['message']
            ];
        }

        $savedFilePath = null;
        $fileCreatedByThisTx = false;

        try {
            $this->conn->beginTransaction();

            // 1. Khóa dòng tồn kho (FOR UPDATE) để kiểm soát cập nhật đồng thời (Mục 3.5.9 & 3.8)
            $sqlLockTon = "
                SELECT 
                    tk.maTonKho,
                    tk.maLoNL,
                    tk.maLoTP,
                    tk.maViTri,
                    tk.slTon,
                    tk.soLuongTamGiu,
                    tk.trangThai,
                    vk.maKho
                FROM tonkho tk
                INNER JOIN vitrikho vk ON tk.maViTri = vk.maViTri
                WHERE tk.maTonKho = :maTonKho
                LIMIT 1
                FOR UPDATE
            ";
            $stmtLock = $this->conn->prepare($sqlLockTon);
            $stmtLock->execute([':maTonKho' => $maTonKhoClean]);
            $ton = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$ton) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'NOT_FOUND',
                    'message'   => 'Không tìm thấy bản ghi tồn kho tại lô – vị trí đã chọn!'
                ];
            }

            $isTP = !empty($ton['maLoTP']);
            $maLo = $isTP ? $ton['maLoTP'] : $ton['maLoNL'];
            if (empty($maLo)) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'LOT_NOT_FOUND',
                    'message'   => 'Bản ghi tồn kho không gắn với mã lô thành phẩm hoặc nguyên liệu hợp lệ!'
                ];
            }

            // Kiểm tra lô hàng gốc trong bảng lothanhpham hoặc longuyenlieu vẫn tồn tại
            if ($isTP) {
                $stmtCheckLot = $this->conn->prepare("SELECT maLoTP FROM lothanhpham WHERE maLoTP = :maLo LIMIT 1");
            } else {
                $stmtCheckLot = $this->conn->prepare("SELECT maLoNL FROM longuyenlieu WHERE maLoNL = :maLo LIMIT 1");
            }
            $stmtCheckLot->execute([':maLo' => $maLo]);
            if (!$stmtCheckLot->fetchColumn()) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'LOT_NOT_FOUND',
                    'message'   => "Lô hàng '{$maLo}' không tồn tại trong danh mục lô!"
                ];
            }

            $slTonHienTai = (float)$ton['slTon'];
            $slTamGiuHienTai = (float)$ton['soLuongTamGiu'];
            $slKhaDungHienTai = max(0.0, round($slTonHienTai - $slTamGiuHienTai, 2));

            // Kiểm tra số lượng khả dụng mới nhất (Mục 4.2 & 4.5)
            if ($soLuongHong > $slKhaDungHienTai) {
                $this->conn->rollBack();

                // Phân biệt rõ trường hợp người dùng nhập vượt khả dụng ban đầu (4.2) và tồn kho bị thay đổi đồng thời (4.5)
                if ($initialAvailableClient !== null && is_numeric($initialAvailableClient) && $soLuongHong <= (float)$initialAvailableClient && $slKhaDungHienTai < (float)$initialAvailableClient) {
                    return [
                        'success'       => false,
                        'errorCode'     => 'CONCURRENT_STOCK_CHANGED',
                        'requireReload' => true,
                        'message'       => 'Số lượng hàng khả dụng tại lô–vị trí đã thay đổi, không đủ để khóa số lượng hàng hỏng cần xử lý. Vui lòng kiểm tra lại số lượng và thực hiện lại.'
                    ];
                }

                return [
                    'success'   => false,
                    'errorCode' => 'EXCEEDS_AVAILABLE_STOCK',
                    'field'     => 'soLuongHong',
                    'message'   => 'Số lượng đề xuất vượt quá số lượng hàng khả dụng tại lô–vị trí. Vui lòng kiểm tra lại số lượng.'
                ];
            }

            // 2. Sinh cặp mã đồng bộ BBHH_YYYYMMDD_XX và DNTH_YYYYMMDD_XX có khóa FOR UPDATE chống trùng
            $today = date('Ymd');
            $prefixBB = "BBHH_{$today}_";
            $prefixDN = "DNTH_{$today}_";

            $stmtMaxBB = $this->conn->prepare("
                SELECT maBienBan 
                FROM bienbanxulyhanghong 
                WHERE maBienBan LIKE :pfx 
                ORDER BY maBienBan DESC 
                LIMIT 1 
                FOR UPDATE
            ");
            $stmtMaxBB->execute([':pfx' => $prefixBB . '%']);
            $lastBB = $stmtMaxBB->fetchColumn();

            $stmtMaxDN = $this->conn->prepare("
                SELECT maDeNghi 
                FROM denghitieuhuy 
                WHERE maDeNghi LIKE :pfx 
                ORDER BY maDeNghi DESC 
                LIMIT 1 
                FOR UPDATE
            ");
            $stmtMaxDN->execute([':pfx' => $prefixDN . '%']);
            $lastDN = $stmtMaxDN->fetchColumn();

            $seqBB = 0;
            if ($lastBB && preg_match('/_(\d+)$/', $lastBB, $m1)) {
                $seqBB = (int)$m1[1];
            }
            $seqDN = 0;
            if ($lastDN && preg_match('/_(\d+)$/', $lastDN, $m2)) {
                $seqDN = (int)$m2[1];
            }

            $nextSeq = max($seqBB, $seqDN) + 1;
            $seqStr = str_pad((string)$nextSeq, 2, '0', STR_PAD_LEFT);

            $maBienBan = $prefixBB . $seqStr;
            $maDeNghi = $prefixDN . $seqStr;

            // 3. Xử lý lưu file minh chứng (nếu có) với tên file chuẩn hóa an toàn vào uploads/minhchung/
            $savedFileName = null;
            if ($fileCheck['hasFile']) {
                $uploadDir = __DIR__ . '/../uploads/minhchung';
                if (!is_dir($uploadDir)) {
                    if (!mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                        throw new Exception('Không thể khởi tạo thư mục lưu trữ file minh chứng!');
                    }
                }
                if (!is_writable($uploadDir)) {
                    throw new Exception('Thư mục lưu trữ file minh chứng không có quyền ghi!');
                }

                $randHex = bin2hex(random_bytes(2));
                $savedFileName = "MC_{$today}_{$seqStr}_{$randHex}." . $fileCheck['ext'];
                $savedFilePath = $uploadDir . '/' . $savedFileName;

                // Đảm bảo không ghi đè file đã tồn tại
                while (file_exists($savedFilePath)) {
                    $randHex = bin2hex(random_bytes(2));
                    $savedFileName = "MC_{$today}_{$seqStr}_{$randHex}." . $fileCheck['ext'];
                    $savedFilePath = $uploadDir . '/' . $savedFileName;
                }

                $moved = false;
                if (is_uploaded_file($fileCheck['tmpPath'])) {
                    $moved = move_uploaded_file($fileCheck['tmpPath'], $savedFilePath);
                } else {
                    // Hỗ trợ kiểm thử nội bộ với file tạm hợp lệ
                    $moved = copy($fileCheck['tmpPath'], $savedFilePath);
                }

                if (!$moved || !is_file($savedFilePath)) {
                    throw new Exception('Không thể lưu file minh chứng lên máy chủ!');
                }
                $fileCreatedByThisTx = true;
            }

            // 4. Chuẩn bị chuỗi bienPhapXuLy theo đúng định dạng thống nhất và kiểm tra độ dài <= 255 ký tự
            $bienPhapParts = [
                $phuongAnClean,
                "Vị trí: {$ton['maViTri']}"
            ];
            if ($savedFileName !== null) {
                $bienPhapParts[] = "Minh chứng: {$savedFileName}";
            }
            $bienPhapXuLyDB = implode(' | ', $bienPhapParts);

            if (mb_strlen($bienPhapXuLyDB, 'UTF-8') > 255) {
                throw new Exception('Thông tin phương án xử lý vượt quá độ dài cột dữ liệu (255 ký tự)!');
            }

            // 5. Khóa số lượng hàng hỏng tại đúng lô – vị trí (Mục 3.6.1 & 3.7)
            // KHÔNG trừ slTon, tăng soLuongTamGiu đúng bằng soLuongHong & đồng bộ trangThai ('Đang giữ' nếu khóa một phần, 'Chờ hủy' nếu khóa toàn bộ kệ)
            $newTamGiu = round($slTamGiuHienTai + $soLuongHong, 2);
            $newTrangThaiTon = ($slTonHienTai > 0 && $newTamGiu + 0.0001 >= $slTonHienTai)
                ? 'Chờ hủy'
                : 'Đang giữ';
            $sqlUpdateTon = "
                UPDATE tonkho
                SET soLuongTamGiu = :newTamGiu,
                    trangThai = :trangThaiTon,
                    ngayCapNhat = NOW()
                WHERE maTonKho = :maTonKho
            ";
            $stmtUpdateTon = $this->conn->prepare($sqlUpdateTon);
            $stmtUpdateTon->execute([
                ':newTamGiu'    => $newTamGiu,
                ':trangThaiTon' => $newTrangThaiTon,
                ':maTonKho'     => $ton['maTonKho']
            ]);

            // 6. Lưu Biên bản xử lý hàng hỏng vào bảng bienbanxulyhanghong
            $nguoiLapNV = trim((string)$nguoiLap);
            $sqlInsertBB = "
                INSERT INTO bienbanxulyhanghong (
                    maBienBan, maPXK, ngayLap, nguoiLap, soLuongXuLy, lyDo, phuongAnXuLy, minhChung, trangThai
                ) VALUES (
                    :maBienBan, NULL, NOW(), :nguoiLap, :soLuongXuLy, :lyDo, :phuongAnXuLy, :minhChung, 'Chờ duyệt'
                )
            ";
            $stmtInsertBB = $this->conn->prepare($sqlInsertBB);
            $stmtInsertBB->execute([
                ':maBienBan'    => $maBienBan,
                ':nguoiLap'     => $nguoiLapNV,
                ':soLuongXuLy'  => $soLuongHong,
                ':lyDo'         => $lyDoClean,
                ':phuongAnXuLy' => $bienPhapXuLyDB,
                ':minhChung'    => $savedFileName
            ]);

            // 6b. Lưu Chi tiết xử lý hàng hỏng vào bảng chitietxulyhanghong
            $maChiTietHH = "CTHH_{$today}_{$seqStr}";
            $sqlInsertCTHH = "
                INSERT INTO chitietxulyhanghong (
                    maChiTiet, maBienBan, maViTri, maLoNL, maLoTP, soLuongHong
                ) VALUES (
                    :maChiTiet, :maBienBan, :maViTri, :maLoNL, :maLoTP, :soLuongHong
                )
            ";
            $stmtInsertCTHH = $this->conn->prepare($sqlInsertCTHH);
            $stmtInsertCTHH->execute([
                ':maChiTiet'   => $maChiTietHH,
                ':maBienBan'   => $maBienBan,
                ':maViTri'     => $ton['maViTri'],
                ':maLoNL'      => $isTP ? null : $maLo,
                ':maLoTP'      => $isTP ? $maLo : null,
                ':soLuongHong' => $soLuongHong
            ]);

            // 7. Tạo Đề nghị tiêu hủy ở trạng thái 'Chờ duyệt' trong bảng denghitieuhuy
            $sqlInsertDN = "
                INSERT INTO denghitieuhuy (
                    maDeNghi, ngayDeNghi, nguoiDeNghi, maTonKho, soLuong, lyDo, maBienBanXuLy, minhChung, trangThai, lanTrinh
                ) VALUES (
                    :maDeNghi, NOW(), :nguoiDeNghi, :maTonKho, :soLuong, :lyDo, :maBienBanXuLy, :minhChung, 'Chờ duyệt', 1
                )
            ";
            $stmtInsertDN = $this->conn->prepare($sqlInsertDN);
            $stmtInsertDN->execute([
                ':maDeNghi'      => $maDeNghi,
                ':nguoiDeNghi'   => $nguoiLapNV,
                ':maTonKho'      => $ton['maTonKho'],
                ':soLuong'       => $soLuongHong,
                ':lyDo'          => $lyDoClean,
                ':maBienBanXuLy' => null,
                ':minhChung'     => $savedFileName
            ]);

            // 8. Commit toàn bộ Transaction
            $this->conn->commit();

            return [
                'success'             => true,
                'maBienBan'           => $maBienBan,
                'maDeNghi'            => $maDeNghi,
                'maTonKho'            => $ton['maTonKho'],
                'maLo'                => $maLo,
                'maViTri'             => $ton['maViTri'],
                'soLuongKhoa'         => $soLuongHong,
                'minhChungFile'       => $savedFileName,
                'notifyDirectorBoard' => true,
                'message'             => "Thành công! Đã khóa {$soLuongHong} đơn vị hàng hỏng tại lô {$maLo} (Vị trí {$ton['maViTri']}), lưu Biên bản {$maBienBan} và gửi Đề nghị {$maDeNghi} (trạng thái 'Chờ duyệt') đến Ban giám đốc."
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            // Chỉ xóa đúng file mới được tạo bởi transaction bị lỗi này
            if ($fileCreatedByThisTx && $savedFilePath !== null && is_file($savedFilePath)) {
                @unlink($savedFilePath);
            }

            error_log("Lỗi mDeNghiTieuHuy::trinhPheDuyetVaKhoaHang: " . $e->getMessage());
            return [
                'success'   => false,
                'errorCode' => 'DB_TRANSACTION_ERROR',
                'message'   => 'Không thể lưu đề xuất xử lý hàng hỏng do sự cố hệ thống. Dữ liệu tồn kho chưa bị thay đổi!'
            ];
        }
    }

    /**
     * Truy xuất đường dẫn thực tế an toàn của file minh chứng (không cho phép path traversal)
     * Hỗ trợ thư mục chuẩn uploads/minhchung/ và tương thích ngược assets/uploads/minhchung/
     */
    public function resolveMinhChungPath($fileName) {
        $base = basename(trim((string)$fileName));
        if ($base === '' || !preg_match('/^[A-Za-z0-9_.-]+\.(jpg|jpeg|png|webp|pdf)$/i', $base)) {
            return null;
        }

        $candidates = [
            __DIR__ . '/../uploads/minhchung/' . $base,
            __DIR__ . '/../assets/uploads/minhchung/' . $base
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }
}
