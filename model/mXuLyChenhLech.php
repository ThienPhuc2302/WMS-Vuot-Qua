<?php
/**
 * =========================================================================
 * MODEL: mXuLyChenhLech
 * Chức năng: Xử lý chênh lệch sau kiểm kê
 * Use Case: UC 5.3 - Xử lý chênh lệch sau kiểm kê
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * CSDL: quanlykho_vuotqua (Bảng: bienbankiemke, chitietkiemke, bienbanxulychenhlech, chitietxulychenhlech, tonkho)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mXuLyChenhLech {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua!");
        }
    }

    /**
     * Lấy thành phần Ban kiểm kê (Trưởng nhóm, Thành viên từ phancongkiemke; Thủ kho chứng kiến từ nhanvien theo maKho)
     */
    public function getThanhPhanBanKiemKe($maDotKiemKe, $maKho = '') {
        $maDotKiemKe = trim((string)$maDotKiemKe);
        $maKho = trim((string)$maKho);

        $truongNhom = null;
        $thanhVien = [];

        if ($maDotKiemKe !== '') {
            $stmt = $this->conn->prepare("
                SELECT pc.maNV, nv.hoTen, pc.vaiTroTrongNhom
                FROM phancongkiemke pc
                INNER JOIN nhanvien nv ON pc.maNV = nv.maNV
                WHERE pc.maDotKiemKe = :maDot
                ORDER BY (pc.vaiTroTrongNhom = 'Trưởng nhóm') DESC, nv.hoTen ASC
            ");
            $stmt->execute([':maDot' => $maDotKiemKe]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $r) {
                if ($r['vaiTroTrongNhom'] === 'Trưởng nhóm' && $truongNhom === null) {
                    $truongNhom = $r;
                } else {
                    $thanhVien[] = $r;
                }
            }
        }

        $thuKho = null;
        if ($maKho !== '') {
            $stmtTK = $this->conn->prepare("
                SELECT nv.maNV, nv.hoTen
                FROM nhanvien nv
                LEFT JOIN kho k ON k.maKho = :maKho1
                WHERE nv.maKho = :maKho2 OR k.nguoiQuanLy = nv.maNV
                ORDER BY (k.nguoiQuanLy = nv.maNV) DESC, nv.maNV ASC
                LIMIT 1
            ");
            $stmtTK->execute([
                ':maKho1' => $maKho,
                ':maKho2' => $maKho
            ]);
            $rowTK = $stmtTK->fetch(PDO::FETCH_ASSOC);
            if ($rowTK) {
                $thuKho = $rowTK;
            }
        }

        return [
            'truongNhom' => $truongNhom,
            'thanhVien'  => $thanhVien,
            'thuKho'     => $thuKho
        ];
    }

    /**
     * Lấy danh sách biên bản kiểm kê có phát sinh chênh lệch theo loại hàng (NL / TP)
     */
    public function getDanhSachBienBanChenhLech($loaiHang = 'NL') {
        $loaiHang = strtoupper((string)$loaiHang) === 'TP' ? 'TP' : 'NL';
        $isTP = ($loaiHang === 'TP');

        $loFilter = $isTP
            ? "ct.maLoTP IS NOT NULL AND ct.maLoTP != ''"
            : "ct.maLoNL IS NOT NULL AND ct.maLoNL != ''";

        $loCol = $isTP ? 'maLoTP' : 'maLoNL';

        $sql = "
            SELECT *
            FROM (
                SELECT
                    bb.maBienBan,
                    bb.maDotKiemKe,
                    COALESCE(d.tenDotKiemKe, bb.maDotKiemKe) AS tenDotKiemKe,
                    bb.maKho,
                    COALESCE(k.tenKho, bb.maKho) AS tenKho,
                    bb.ngayKiemKe,
                    bb.nguoiKiemKe,
                    bb.trangThai,
                    xl.maBienBanXuLy,
                    xl.trangThai AS trangThaiXuLy,
                    COUNT(DISTINCT ct.{$loCol}) AS soLoChenhLech,
                    COUNT(DISTINCT CASE
                        WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt') AND EXISTS (
                            SELECT 1
                            FROM chitietxulychenhlech ctx
                            INNER JOIN tonkho tk ON ctx.maTonKho = tk.maTonKho
                            WHERE ctx.maBienBanXuLy = xl.maBienBanXuLy
                              AND tk.{$loCol} = ct.{$loCol}
                              AND (ct.maViTri IS NULL OR ct.maViTri = '' OR tk.maViTri = ct.maViTri)
                        )
                        THEN ct.{$loCol}
                        ELSE NULL
                    END) AS soLoDaXuLy
                FROM bienbankiemke bb
                INNER JOIN chitietkiemke ct ON bb.maBienBan = ct.maBienBan
                LEFT JOIN dotkiemke d ON bb.maDotKiemKe = d.maDotKiemKe
                LEFT JOIN kho k ON bb.maKho = k.maKho
                LEFT JOIN bienbanxulychenhlech xl ON bb.maBienBan = xl.maBienBan
                WHERE {$loFilter}
                  AND COALESCE(ct.soLuongChenhLech, 0) != 0
                  AND bb.trangThai IN ('Đang đếm', 'Chờ duyệt', 'Đã duyệt')
                GROUP BY bb.maBienBan, bb.maDotKiemKe, d.tenDotKiemKe, bb.maKho, k.tenKho,
                         bb.ngayKiemKe, bb.nguoiKiemKe, bb.trangThai, xl.maBienBanXuLy, xl.trangThai
            ) AS t
            ORDER BY
                CASE
                    WHEN t.maBienBanXuLy IS NULL
                         OR t.trangThaiXuLy = 'Từ chối'
                         OR t.soLoDaXuLy < t.soLoChenhLech THEN 0
                    WHEN t.trangThaiXuLy = 'Chờ duyệt' THEN 1
                    ELSE 2
                END ASC,
                t.ngayKiemKe DESC,
                t.maBienBan DESC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy thông tin chi tiết 1 biên bản kiểm kê
     */
    public function getBienBanTheoMa($maBienBan, $loaiHang = 'NL') {
        $maBienBan = trim((string)$maBienBan);
        if ($maBienBan === '') {
            return null;
        }

        $sql = "
            SELECT
                bb.*,
                COALESCE(d.tenDotKiemKe, bb.maDotKiemKe) AS tenDotKiemKe,
                COALESCE(k.tenKho, bb.maKho) AS tenKho,
                xl.maBienBanXuLy,
                xl.nguyenNhan AS nguyenNhanBB,
                xl.phuongAnXuLy AS phuongAnBB,
                xl.trangThai AS trangThaiXuLy,
                xl.lanTrinh,
                (
                    SELECT ppd.lyDoTuChoi
                    FROM phieupheduyet ppd
                    WHERE ppd.maBienBanXuLy = xl.maBienBanXuLy
                      AND ppd.ketQua = 'Từ chối'
                    ORDER BY ppd.ngayPheDuyet DESC
                    LIMIT 1
                ) AS lyDoTuChoi
            FROM bienbankiemke bb
            LEFT JOIN dotkiemke d ON bb.maDotKiemKe = d.maDotKiemKe
            LEFT JOIN kho k ON bb.maKho = k.maKho
            LEFT JOIN bienbanxulychenhlech xl ON bb.maBienBan = xl.maBienBan
            WHERE bb.maBienBan = :maBienBan
            LIMIT 1
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maBienBan' => $maBienBan]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Lấy danh sách các mã lô phát sinh chênh lệch thuộc biên bản được chọn
     */
    public function getDanhSachLoChenhLech($maBienBan, $loaiHang = 'NL') {
        $maBienBan = trim((string)$maBienBan);
        if ($maBienBan === '') {
            return [];
        }
        $isTP = (strtoupper((string)$loaiHang) === 'TP');

        if ($isTP) {
            $sql = "
                SELECT
                    ct.maLoTP AS maLo,
                    COALESCE(tp.tenTP, ct.maLoTP) AS tenHang,
                    COALESCE(tp.donViTinh, '') AS donViTinh,
                    GROUP_CONCAT(DISTINCT CONCAT(v.maViTri, ' (Dãy ', v.day, '-Kệ ', v.ke, '-Tầng ', v.tang, ')') ORDER BY v.maViTri SEPARATOR ', ') AS viTri,
                    MIN(ct.maViTri) AS maViTri,
                    SUM(COALESCE(ct.soLuongChenhLech, 0)) AS tongChenhLech,
                    MAX(
                        CASE
                            WHEN EXISTS (
                                SELECT 1
                                FROM bienbanxulychenhlech xl
                                INNER JOIN chitietxulychenhlech ctx ON xl.maBienBanXuLy = ctx.maBienBanXuLy
                                INNER JOIN tonkho tk ON ctx.maTonKho = tk.maTonKho
                                WHERE xl.maBienBan = ct.maBienBan
                                  AND xl.trangThai IN ('Chờ duyệt', 'Đã duyệt')
                                  AND tk.maLoTP = ct.maLoTP
                                  AND (ct.maViTri IS NULL OR ct.maViTri = '' OR tk.maViTri = ct.maViTri)
                            )
                            THEN 1 ELSE 0
                        END
                    ) AS daXuLy,
                    (SELECT xl2.trangThai FROM bienbanxulychenhlech xl2 WHERE xl2.maBienBan = :maBienBan2 LIMIT 1) AS trangThaiXuLy
                FROM chitietkiemke ct
                LEFT JOIN lothanhpham ltp ON ct.maLoTP = ltp.maLoTP
                LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
                LEFT JOIN vitrikho v ON ct.maViTri = v.maViTri
                WHERE ct.maBienBan = :maBienBan
                  AND ct.maLoTP IS NOT NULL AND ct.maLoTP != ''
                  AND COALESCE(ct.soLuongChenhLech, 0) != 0
                GROUP BY ct.maLoTP, tp.tenTP, tp.donViTinh
                ORDER BY ct.maLoTP ASC
            ";
        } else {
            $sql = "
                SELECT
                    ct.maLoNL AS maLo,
                    COALESCE(nl.tenNL, ct.maLoNL) AS tenHang,
                    COALESCE(nl.donViTinh, '') AS donViTinh,
                    GROUP_CONCAT(DISTINCT CONCAT(v.maViTri, ' (Dãy ', v.day, '-Kệ ', v.ke, '-Tầng ', v.tang, ')') ORDER BY v.maViTri SEPARATOR ', ') AS viTri,
                    MIN(ct.maViTri) AS maViTri,
                    SUM(COALESCE(ct.soLuongChenhLech, 0)) AS tongChenhLech,
                    MAX(
                        CASE
                            WHEN EXISTS (
                                SELECT 1
                                FROM bienbanxulychenhlech xl
                                INNER JOIN chitietxulychenhlech ctx ON xl.maBienBanXuLy = ctx.maBienBanXuLy
                                INNER JOIN tonkho tk ON ctx.maTonKho = tk.maTonKho
                                WHERE xl.maBienBan = ct.maBienBan
                                  AND xl.trangThai IN ('Chờ duyệt', 'Đã duyệt')
                                  AND tk.maLoNL = ct.maLoNL
                                  AND (ct.maViTri IS NULL OR ct.maViTri = '' OR tk.maViTri = ct.maViTri)
                            )
                            THEN 1 ELSE 0
                        END
                    ) AS daXuLy,
                    (SELECT xl2.trangThai FROM bienbanxulychenhlech xl2 WHERE xl2.maBienBan = :maBienBan2 LIMIT 1) AS trangThaiXuLy
                FROM chitietkiemke ct
                LEFT JOIN longuyenlieu lnl ON ct.maLoNL = lnl.maLoNL
                LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                LEFT JOIN vitrikho v ON ct.maViTri = v.maViTri
                WHERE ct.maBienBan = :maBienBan
                  AND ct.maLoNL IS NOT NULL AND ct.maLoNL != ''
                  AND COALESCE(ct.soLuongChenhLech, 0) != 0
                GROUP BY ct.maLoNL, nl.tenNL, nl.donViTinh
                ORDER BY ct.maLoNL ASC
            ";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':maBienBan'  => $maBienBan,
            ':maBienBan2' => $maBienBan
        ]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy chi tiết chênh lệch theo từng vị trí/kệ của biên bản (có thể lọc theo mã lô)
     */
    public function getChiTietChenhLech($maBienBan, $loaiHang = 'NL', $maLo = '') {
        $maBienBan = trim((string)$maBienBan);
        if ($maBienBan === '') {
            return [];
        }

        $isTP = (strtoupper((string)$loaiHang) === 'TP');
        $params = [':maBienBan' => $maBienBan];
        $lotCondition = "";

        if ($isTP) {
            $loExpr = "ct.maLoTP";
            $joinSql = "
                LEFT JOIN lothanhpham ltp ON ct.maLoTP = ltp.maLoTP
                LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
                LEFT JOIN tonkho tk ON tk.maLoTP = ct.maLoTP AND tk.maViTri = ct.maViTri
            ";
            $nameExpr = "COALESCE(tp.tenTP, ct.maLoTP)";
            $dvtExpr = "COALESCE(tp.donViTinh, '')";
            $validLotCond = "ct.maLoTP IS NOT NULL AND ct.maLoTP != ''";
            if (!empty($maLo)) {
                $lotCondition = " AND ct.maLoTP = :maLo";
                $params[':maLo'] = $maLo;
            }
        } else {
            $loExpr = "ct.maLoNL";
            $joinSql = "
                LEFT JOIN longuyenlieu lnl ON ct.maLoNL = lnl.maLoNL
                LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                LEFT JOIN tonkho tk ON tk.maLoNL = ct.maLoNL AND tk.maViTri = ct.maViTri
            ";
            $nameExpr = "COALESCE(nl.tenNL, ct.maLoNL)";
            $dvtExpr = "COALESCE(nl.donViTinh, '')";
            $validLotCond = "ct.maLoNL IS NOT NULL AND ct.maLoNL != ''";
            if (!empty($maLo)) {
                $lotCondition = " AND ct.maLoNL = :maLo";
                $params[':maLo'] = $maLo;
            }
        }

        $sql = "
            SELECT
                ct.maChiTiet,
                ct.maBienBan,
                {$loExpr} AS maLo,
                ct.maViTri,
                MIN(tk.maTonKho) AS maTonKho,
                {$nameExpr} AS tenHang,
                {$dvtExpr} AS donViTinh,
                COALESCE(ct.soLuongTheoSoSach, 0) AS soLuongTheoSoSach,
                COALESCE(ct.soLuongThucTe, 0) AS soLuongThucTe,
                COALESCE(ct.soLuongThucTe, 0) AS soLuongTotThucTe,
                0 AS soLuongHongThucTe,
                COALESCE(ct.soLuongChenhLech, 0) AS soLuongChenhLech,
                ct.tinhTrang,
                MAX(xl.maBienBanXuLy) AS maBienBanXuLy,
                MAX(xl.trangThai) AS trangThaiXuLy,
                MAX(
                    CASE
                        WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt') AND ctx.maChiTiet IS NOT NULL
                        THEN 1 ELSE 0
                    END
                ) AS daXuLy,
                MAX(
                    CASE
                        WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt') AND ctx.maChiTiet IS NOT NULL
                        THEN xl.nguyenNhan ELSE ''
                    END
                ) AS nguyenNhan,
                MAX(
                    CASE
                        WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt') AND ctx.maChiTiet IS NOT NULL
                        THEN xl.phuongAnXuLy ELSE ''
                    END
                ) AS phuongAn,
                MAX(
                    CASE
                        WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt') AND ctx.maChiTiet IS NOT NULL
                        THEN COALESCE(ctx.ghiChu, '')
                        ELSE ''
                    END
                ) AS giaiTrinh
            FROM chitietkiemke ct
            {$joinSql}
            LEFT JOIN bienbanxulychenhlech xl ON ct.maBienBan = xl.maBienBan
            LEFT JOIN chitietxulychenhlech ctx ON xl.maBienBanXuLy = ctx.maBienBanXuLy AND ctx.maTonKho = tk.maTonKho
            WHERE ct.maBienBan = :maBienBan
              AND {$validLotCond}
              AND COALESCE(ct.soLuongChenhLech, 0) != 0
              {$lotCondition}
            GROUP BY ct.maChiTiet, ct.maBienBan, {$loExpr}, ct.maViTri,
                     {$nameExpr}, {$dvtExpr}, ct.soLuongTheoSoSach, ct.soLuongThucTe,
                     ct.soLuongChenhLech, ct.tinhTrang
            ORDER BY {$loExpr} ASC, ct.maViTri ASC, ct.maChiTiet ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Tách lại giải trình, nguyên nhân, phương án riêng từng dòng nếu được lưu theo định dạng "giaiTrinh [nguyenNhan | phuongAn]"
        foreach ($rows as &$r) {
            $rawGiaiTrinh = (string)($r['giaiTrinh'] ?? '');
            if ($rawGiaiTrinh !== '' && preg_match('/^(.*?)\s*\[([^|\]]+)\s*\|\s*([^\]]+)\]$/u', $rawGiaiTrinh, $m)) {
                $r['giaiTrinh']  = trim($m[1]);
                $r['nguyenNhan'] = trim($m[2]);
                $r['phuongAn']   = trim($m[3]);
            }
        }
        unset($r);

        return $rows;
    }

    private function resolveMaTonKho($maLo, $maViTri, $isTP) {
        if ($isTP) {
            $stmt = $this->conn->prepare("
                SELECT maTonKho FROM tonkho
                WHERE maLoTP = :maLo AND (:maViTri = '' OR maViTri = :maViTri2)
                ORDER BY (maViTri = :maViTri3) DESC, maTonKho ASC
                LIMIT 1
            ");
        } else {
            $stmt = $this->conn->prepare("
                SELECT maTonKho FROM tonkho
                WHERE maLoNL = :maLo AND (:maViTri = '' OR maViTri = :maViTri2)
                ORDER BY (maViTri = :maViTri3) DESC, maTonKho ASC
                LIMIT 1
            ");
        }
        $stmt->execute([
            ':maLo'     => $maLo,
            ':maViTri'  => $maViTri,
            ':maViTri2' => $maViTri,
            ':maViTri3' => $maViTri
        ]);
        return $stmt->fetchColumn() ?: null;
    }

    /**
     * Lưu biên bản xử lý chênh lệch và gửi Ban Giám đốc phê duyệt (UC 5.3)
     */
    public function luuBienBanXuLyChenhLech($maBienBan, $loaiHang, $items, $maNV) {
        $maBienBan = trim((string)$maBienBan);
        $maNV = trim((string)$maNV);

        if ($maBienBan === '' || !is_array($items) || empty($items)) {
            throw new Exception("Thiếu dữ liệu chi tiết xử lý chênh lệch!");
        }
        if ($maNV === '') {
            throw new Exception("Lỗi xác thực: Không xác định được mã nhân viên lập biên bản xử lý!");
        }

        $isTP = (strtoupper((string)$loaiHang) === 'TP');

        try {
            $this->conn->beginTransaction();

            $stmtBB = $this->conn->prepare("SELECT * FROM bienbankiemke WHERE maBienBan = ? LIMIT 1");
            $stmtBB->execute([$maBienBan]);
            $bb = $stmtBB->fetch(PDO::FETCH_ASSOC);
            if (!$bb) {
                throw new Exception("Không tìm thấy biên bản kiểm kê '{$maBienBan}'!");
            }

            $stmtCheckXL = $this->conn->prepare("
                SELECT maBienBanXuLy, trangThai, lanTrinh
                FROM bienbanxulychenhlech
                WHERE maBienBan = ?
                LIMIT 1
            ");
            $stmtCheckXL->execute([$maBienBan]);
            $existingXL = $stmtCheckXL->fetch(PDO::FETCH_ASSOC);

            $stmtFindCTXL = $this->conn->prepare("
                SELECT maChiTiet FROM chitietxulychenhlech
                WHERE maBienBanXuLy = ? AND maTonKho = ?
                LIMIT 1
            ");

            $validNewItems = [];
            foreach ($items as $item) {
                $maLo = trim((string)($item['maLo'] ?? ''));
                $maViTri = trim((string)($item['maViTri'] ?? ''));
                $maTonKho = trim((string)($item['maTonKho'] ?? ''));
                if ($maTonKho === '') {
                    $maTonKho = (string)$this->resolveMaTonKho($maLo, $maViTri, $isTP);
                }

                if ($existingXL && in_array($existingXL['trangThai'], ['Chờ duyệt', 'Đã duyệt'], true) && $maTonKho !== '') {
                    $stmtFindCTXL->execute([$existingXL['maBienBanXuLy'], $maTonKho]);
                    if ($stmtFindCTXL->fetchColumn()) {
                        continue;
                    }
                }

                $nguyenNhan = trim((string)($item['nguyenNhan'] ?? ''));
                $phuongAn   = trim((string)($item['phuongAn'] ?? ''));
                $giaiTrinh  = trim((string)($item['giaiTrinh'] ?? ''));
                if ($nguyenNhan === '' || $phuongAn === '' || $giaiTrinh === '') {
                    throw new Exception("Vui lòng chọn đầy đủ nguyên nhân, phương án xử lý và nhập giải trình!");
                }

                $item['_maTonKhoResolved'] = $maTonKho;
                $validNewItems[] = $item;
            }

            if (empty($validNewItems)) {
                throw new Exception("Các dòng chênh lệch này đã được xử lý và đang chờ duyệt hoặc đã duyệt!");
            }

            $summaryReasons = [];
            $summaryPlans = [];
            foreach ($validNewItems as $item) {
                $nn = trim((string)$item['nguyenNhan']);
                $pa = trim((string)$item['phuongAn']);
                if (!in_array($nn, $summaryReasons, true)) $summaryReasons[] = $nn;
                if (!in_array($pa, $summaryPlans, true)) $summaryPlans[] = $pa;
            }
            $tongNguyenNhan = mb_substr(implode('; ', $summaryReasons), 0, 500, 'UTF-8');
            $tongPhuongAn   = mb_substr(implode('; ', $summaryPlans), 0, 500, 'UTF-8');

            if ($existingXL) {
                $maBienBanXuLy = $existingXL['maBienBanXuLy'];
                $lanTrinhMoi = ((int)$existingXL['lanTrinh']) + 1;

                $stmtUpdXL = $this->conn->prepare("
                    UPDATE bienbanxulychenhlech
                    SET ngayXuLy = NOW(),
                        nguoiLap = :nguoiLap,
                        nguyenNhan = :nguyenNhan,
                        phuongAnXuLy = :phuongAnXuLy,
                        trangThai = 'Chờ duyệt',
                        lanTrinh = :lanTrinh
                    WHERE maBienBanXuLy = :maBienBanXuLy
                ");
                $stmtUpdXL->execute([
                    ':nguoiLap'      => $maNV,
                    ':nguyenNhan'    => $tongNguyenNhan,
                    ':phuongAnXuLy'  => $tongPhuongAn,
                    ':lanTrinh'      => $lanTrinhMoi,
                    ':maBienBanXuLy' => $maBienBanXuLy
                ]);
            } else {
                $maBienBanXuLy = 'XL' . date('ymdHis') . random_int(10, 99);
                $stmtInsXL = $this->conn->prepare("
                    INSERT INTO bienbanxulychenhlech (
                        maBienBanXuLy, maBienBan, ngayXuLy, nguoiLap,
                        nguyenNhan, phuongAnXuLy, trangThai, lanTrinh
                    ) VALUES (?, ?, NOW(), ?, ?, ?, 'Chờ duyệt', 1)
                ");
                $stmtInsXL->execute([
                    $maBienBanXuLy,
                    $maBienBan,
                    $maNV,
                    $tongNguyenNhan,
                    $tongPhuongAn
                ]);
            }

            $stmtUpdCTXL = $this->conn->prepare("
                UPDATE chitietxulychenhlech
                SET soLuongTheoHeThong = :soSach,
                    soLuongThucTe = :thucTe,
                    ghiChu = :ghiChu
                WHERE maChiTiet = :maChiTiet
            ");
            $stmtInsCTXL = $this->conn->prepare("
                INSERT INTO chitietxulychenhlech (
                    maChiTiet, maBienBanXuLy, maTonKho,
                    soLuongTheoHeThong, soLuongThucTe, ghiChu
                ) VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmtUpdCTKK = $this->conn->prepare("
                UPDATE chitietkiemke
                SET tinhTrang = ?
                WHERE maChiTiet = ? AND maBienBan = ?
            ");

            foreach ($validNewItems as $idx => $item) {
                $maChiTiet = trim((string)($item['maChiTiet'] ?? ''));
                $maTonKho  = (string)($item['_maTonKhoResolved'] ?? '');
                $soSach    = max(0.0, (float)($item['soLuongTheoSoSach'] ?? 0));
                $thucTeRaw = isset($item['soLuongThucTe'])
                    ? (float)$item['soLuongThucTe']
                    : ((float)($item['slTot'] ?? 0) + (float)($item['slHong'] ?? 0));
                $thucTe    = max(0.0, $thucTeRaw);
                $nguyenNhan = trim((string)($item['nguyenNhan'] ?? ''));
                $phuongAn   = trim((string)($item['phuongAn'] ?? ''));
                $giaiTrinh  = trim((string)($item['giaiTrinh'] ?? ''));

                $ghiChuCT = $giaiTrinh . ' [' . $nguyenNhan . ' | ' . $phuongAn . ']';
                if (mb_strlen($ghiChuCT, 'UTF-8') > 500) {
                    $ghiChuCT = mb_substr($ghiChuCT, 0, 497, 'UTF-8') . '...';
                }

                if ($maTonKho !== '') {
                    $stmtFindCTXL->execute([$maBienBanXuLy, $maTonKho]);
                    $existingCTXL = $stmtFindCTXL->fetchColumn();

                    if ($existingCTXL) {
                        $stmtUpdCTXL->execute([
                            ':soSach'    => $soSach,
                            ':thucTe'    => $thucTe,
                            ':ghiChu'    => $ghiChuCT,
                            ':maChiTiet' => $existingCTXL
                        ]);
                    } else {
                        $maCTXL = 'CTX' . date('mdHis') . str_pad((string)$idx, 2, '0', STR_PAD_LEFT) . random_int(10, 99);
                        $stmtInsCTXL->execute([
                            $maCTXL,
                            $maBienBanXuLy,
                            $maTonKho,
                            $soSach,
                            $thucTe,
                            $ghiChuCT
                        ]);
                    }
                }

                if ($maChiTiet !== '') {
                    $tinhTrangMoi = mb_substr('[Đã xử lý - Chờ duyệt] ' . $giaiTrinh . ' (' . $phuongAn . ')', 0, 100, 'UTF-8');
                    $stmtUpdCTKK->execute([$tinhTrangMoi, $maChiTiet, $maBienBan]);
                }
            }

            $stmtUpdBB = $this->conn->prepare("
                UPDATE bienbankiemke
                SET trangThai = 'Chờ duyệt'
                WHERE maBienBan = ?
            ");
            $stmtUpdBB->execute([$maBienBan]);

            $this->conn->commit();

            return [
                'success'       => true,
                'message'       => 'Xử lý chênh lệch thành công, đã gửi chờ Ban Giám đốc phê duyệt',
                'maBienBanXuLy' => $maBienBanXuLy,
                'maBienBan'     => $maBienBan
            ];
        } catch (Throwable $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception($e->getMessage());
        }
    }
}
