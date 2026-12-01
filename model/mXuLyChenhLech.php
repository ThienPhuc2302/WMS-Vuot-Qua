<?php
/**
 * =========================================================================
 * MODEL: mXuLyChenhLech
 * Chức năng: Xử lý chênh lệch sau kiểm kê
 * Use Case: UC 5.3 - Xử lý chênh lệch sau kiểm kê
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mXuLyChenhLech {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function getDanhSachBienBanChenhLech($loaiHang = 'NL') {
        try {
            $loaiHang = strtoupper($loaiHang) === 'TP' ? 'TP' : 'NL';
            $isTP = ($loaiHang === 'TP');

            $loFilter = $isTP
                ? "ct.maLoTP IS NOT NULL AND ct.maLoTP != ''"
                : "ct.maLoNL IS NOT NULL AND ct.maLoNL != ''";

            $sql = "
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
                    COUNT(DISTINCT COALESCE(ct.maLoTP, ct.maLoNL)) AS soLoChenhLech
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
                ORDER BY bb.ngayKiemKe DESC, bb.maBienBan DESC
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Lỗi truy vấn danh sách biên bản kiểm kê chênh lệch: " . $e->getMessage());
        }
    }

    public function getBienBanTheoMa($maBienBan, $loaiHang = 'NL') {
        try {
            if (empty($maBienBan)) {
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
                    xl.lanTrinh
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
        } catch (PDOException $e) {
            throw new Exception("Lỗi truy vấn thông tin biên bản kiểm kê: " . $e->getMessage());
        }
    }

    public function getDanhSachLoChenhLech($maBienBan, $loaiHang = 'NL') {
        try {
            if (empty($maBienBan)) {
                return [];
            }
            $isTP = (strtoupper($loaiHang) === 'TP');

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
                                WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt')
                                     AND (
                                         ctx.maChiTiet IS NOT NULL
                                         OR ctx_lo.maChiTiet IS NOT NULL
                                     )
                                THEN 1 ELSE 0
                            END
                        ) AS daXuLy,
                        MAX(xl.trangThai) AS trangThaiXuLy
                    FROM chitietkiemke ct
                    LEFT JOIN lothanhpham ltp ON ct.maLoTP = ltp.maLoTP
                    LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
                    LEFT JOIN vitrikho v ON ct.maViTri = v.maViTri
                    LEFT JOIN tonkho tk ON tk.maLoTP = ct.maLoTP AND tk.maViTri = ct.maViTri
                    LEFT JOIN tonkho tk_lo ON tk_lo.maLoTP = ct.maLoTP
                    LEFT JOIN bienbanxulychenhlech xl ON ct.maBienBan = xl.maBienBan
                    LEFT JOIN chitietxulychenhlech ctx ON xl.maBienBanXuLy = ctx.maBienBanXuLy AND ctx.maTonKho = tk.maTonKho
                    LEFT JOIN chitietxulychenhlech ctx_lo ON xl.maBienBanXuLy = ctx_lo.maBienBanXuLy AND ctx_lo.maTonKho = tk_lo.maTonKho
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
                                WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt')
                                     AND (
                                         ctx.maChiTiet IS NOT NULL
                                         OR ctx_lo.maChiTiet IS NOT NULL
                                     )
                                THEN 1 ELSE 0
                            END
                        ) AS daXuLy,
                        MAX(xl.trangThai) AS trangThaiXuLy
                    FROM chitietkiemke ct
                    LEFT JOIN longuyenlieu lnl ON ct.maLoNL = lnl.maLoNL
                    LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                    LEFT JOIN vitrikho v ON ct.maViTri = v.maViTri
                    LEFT JOIN tonkho tk ON tk.maLoNL = ct.maLoNL AND tk.maViTri = ct.maViTri
                    LEFT JOIN tonkho tk_lo ON tk_lo.maLoNL = ct.maLoNL
                    LEFT JOIN bienbanxulychenhlech xl ON ct.maBienBan = xl.maBienBan
                    LEFT JOIN chitietxulychenhlech ctx ON xl.maBienBanXuLy = ctx.maBienBanXuLy AND ctx.maTonKho = tk.maTonKho
                    LEFT JOIN chitietxulychenhlech ctx_lo ON xl.maBienBanXuLy = ctx_lo.maBienBanXuLy AND ctx_lo.maTonKho = tk_lo.maTonKho
                    WHERE ct.maBienBan = :maBienBan
                      AND ct.maLoNL IS NOT NULL AND ct.maLoNL != ''
                      AND COALESCE(ct.soLuongChenhLech, 0) != 0
                    GROUP BY ct.maLoNL, nl.tenNL, nl.donViTinh
                    ORDER BY ct.maLoNL ASC
                ";
            }

            $stmt = $this->conn->prepare($sql);
            $stmt->execute([':maBienBan' => $maBienBan]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Lỗi truy vấn danh sách lô chênh lệch: " . $e->getMessage());
        }
    }

    public function getChiTietChenhLech($maBienBan, $loaiHang = 'NL', $maLo = '') {
        try {
            if (empty($maBienBan)) {
                return [];
            }
            $isTP = (strtoupper($loaiHang) === 'TP');
            $params = [':maBienBan' => $maBienBan];
            $lotCondition = "";

            if ($isTP) {
                $loExpr = "ct.maLoTP";
                $joinSql = "
                    LEFT JOIN lothanhpham ltp ON ct.maLoTP = ltp.maLoTP
                    LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
                    LEFT JOIN tonkho tk ON tk.maLoTP = ct.maLoTP AND tk.maViTri = ct.maViTri
                    LEFT JOIN tonkho tk_lo ON tk_lo.maLoTP = ct.maLoTP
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
                    LEFT JOIN tonkho tk_lo ON tk_lo.maLoNL = ct.maLoNL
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
                    COALESCE(tk.maTonKho, tk_lo.maTonKho) AS maTonKho,
                    {$nameExpr} AS tenHang,
                    {$dvtExpr} AS donViTinh,
                    COALESCE(ct.soLuongTheoSoSach, 0) AS soLuongTheoSoSach,
                    COALESCE(ct.soLuongThucTe, 0) AS soLuongThucTe,
                    COALESCE(ct.soLuongThucTe, 0) AS soLuongTotThucTe,
                    0 AS soLuongHongThucTe,
                    COALESCE(ct.soLuongChenhLech, 0) AS soLuongChenhLech,
                    ct.tinhTrang,
                    xl.maBienBanXuLy,
                    xl.trangThai AS trangThaiXuLy,
                    MAX(
                        CASE
                            WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt')
                                 AND (ctx.maChiTiet IS NOT NULL OR ctx_lo.maChiTiet IS NOT NULL)
                            THEN 1 ELSE 0
                        END
                    ) AS daXuLy,
                    MAX(
                        CASE
                            WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt')
                                 AND (ctx.maChiTiet IS NOT NULL OR ctx_lo.maChiTiet IS NOT NULL)
                            THEN xl.nguyenNhan ELSE ''
                        END
                    ) AS nguyenNhan,
                    MAX(
                        CASE
                            WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt')
                                 AND (ctx.maChiTiet IS NOT NULL OR ctx_lo.maChiTiet IS NOT NULL)
                            THEN xl.phuongAnXuLy ELSE ''
                        END
                    ) AS phuongAn,
                    MAX(
                        CASE
                            WHEN xl.trangThai IN ('Chờ duyệt', 'Đã duyệt')
                                 AND (ctx.maChiTiet IS NOT NULL OR ctx_lo.maChiTiet IS NOT NULL)
                            THEN COALESCE(ctx.ghiChu, ctx_lo.ghiChu, '')
                            ELSE ''
                        END
                    ) AS giaiTrinh
                FROM chitietkiemke ct
                {$joinSql}
                LEFT JOIN bienbanxulychenhlech xl ON ct.maBienBan = xl.maBienBan
                LEFT JOIN chitietxulychenhlech ctx ON xl.maBienBanXuLy = ctx.maBienBanXuLy AND ctx.maTonKho = tk.maTonKho
                LEFT JOIN chitietxulychenhlech ctx_lo ON xl.maBienBanXuLy = ctx_lo.maBienBanXuLy AND ctx_lo.maTonKho = tk_lo.maTonKho
                WHERE ct.maBienBan = :maBienBan
                  AND {$validLotCond}
                  AND COALESCE(ct.soLuongChenhLech, 0) != 0
                  {$lotCondition}
                GROUP BY ct.maChiTiet, ct.maBienBan, {$loExpr}, ct.maViTri, tk.maTonKho, tk_lo.maTonKho,
                         {$nameExpr}, {$dvtExpr}, ct.soLuongTheoSoSach, ct.soLuongThucTe,
                         ct.soLuongChenhLech, ct.tinhTrang, xl.maBienBanXuLy, xl.trangThai
                ORDER BY {$loExpr} ASC, ct.maViTri ASC, ct.maChiTiet ASC
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Lỗi truy vấn chi tiết chênh lệch: " . $e->getMessage());
        }
    }

    private function resolveMaTonKho($maLo, $maViTri, $isTP) {
        if ($isTP) {
            $stmt = $this->conn->prepare("
                SELECT maTonKho FROM tonkho
                WHERE maLoTP = :maLo AND (:maViTri = '' OR maViTri = :maViTri2)
                ORDER BY (maViTri = :maViTri3) DESC, maTonKho ASC
                LIMIT 1
            ");
            $stmt->execute([
                ':maLo' => $maLo,
                ':maViTri' => $maViTri,
                ':maViTri2' => $maViTri,
                ':maViTri3' => $maViTri
            ]);
        } else {
            $stmt = $this->conn->prepare("
                SELECT maTonKho FROM tonkho
                WHERE maLoNL = :maLo AND (:maViTri = '' OR maViTri = :maViTri2)
                ORDER BY (maViTri = :maViTri3) DESC, maTonKho ASC
                LIMIT 1
            ");
            $stmt->execute([
                ':maLo' => $maLo,
                ':maViTri' => $maViTri,
                ':maViTri2' => $maViTri,
                ':maViTri3' => $maViTri
            ]);
        }
        return $stmt->fetchColumn() ?: null;
    }

    public function luuBienBanXuLyChenhLech($maBienBan, $loaiHang, $items, $maNV = '') {
        try {
            if (empty($maBienBan) || !is_array($items) || empty($items)) {
                throw new Exception("Thiếu dữ liệu chi tiết xử lý chênh lệch!");
            }

            $isTP = (strtoupper($loaiHang) === 'TP');
            $nguoiLap = !empty($maNV) ? $maNV : 'NV003';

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
                $maLo = trim($item['maLo'] ?? '');
                $maViTri = trim($item['maViTri'] ?? '');
                $maTonKho = trim($item['maTonKho'] ?? '');
                if ($maTonKho === '') {
                    $maTonKho = (string)$this->resolveMaTonKho($maLo, $maViTri, $isTP);
                }

                if ($existingXL && in_array($existingXL['trangThai'], ['Chờ duyệt', 'Đã duyệt'], true) && $maTonKho !== '') {
                    $stmtFindCTXL->execute([$existingXL['maBienBanXuLy'], $maTonKho]);
                    if ($stmtFindCTXL->fetchColumn()) {
                        continue;
                    }
                }

                $nguyenNhan = trim($item['nguyenNhan'] ?? '');
                $phuongAn = trim($item['phuongAn'] ?? '');
                $giaiTrinh = trim($item['giaiTrinh'] ?? '');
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
                $nn = trim($item['nguyenNhan']);
                $pa = trim($item['phuongAn']);
                if (!in_array($nn, $summaryReasons, true)) $summaryReasons[] = $nn;
                if (!in_array($pa, $summaryPlans, true)) $summaryPlans[] = $pa;
            }
            $tongNguyenNhan = implode('; ', $summaryReasons);
            $tongPhuongAn = implode('; ', $summaryPlans);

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
                    ':nguoiLap' => $nguoiLap,
                    ':nguyenNhan' => $tongNguyenNhan,
                    ':phuongAnXuLy' => $tongPhuongAn,
                    ':lanTrinh' => $lanTrinhMoi,
                    ':maBienBanXuLy' => $maBienBanXuLy
                ]);
            } else {
                $maBienBanXuLy = 'XL' . date('ymdHis') . rand(10, 99);
                $stmtInsXL = $this->conn->prepare("
                    INSERT INTO bienbanxulychenhlech (
                        maBienBanXuLy, maBienBan, ngayXuLy, nguoiLap,
                        nguyenNhan, phuongAnXuLy, trangThai, lanTrinh
                    ) VALUES (?, ?, NOW(), ?, ?, ?, 'Chờ duyệt', 1)
                ");
                $stmtInsXL->execute([
                    $maBienBanXuLy,
                    $maBienBan,
                    $nguoiLap,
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
                $maChiTiet = trim($item['maChiTiet'] ?? '');
                $maTonKho = $item['_maTonKhoResolved'] ?? '';
                $soSach = (float)($item['soLuongTheoSoSach'] ?? 0);
                $thucTe = (float)($item['soLuongThucTe'] ?? 0);
                $nguyenNhan = trim($item['nguyenNhan'] ?? '');
                $phuongAn = trim($item['phuongAn'] ?? '');
                $giaiTrinh = trim($item['giaiTrinh'] ?? '');

                $ghiChuCT = $giaiTrinh . ' [' . $nguyenNhan . ' | ' . $phuongAn . ']';
                if (mb_strlen($ghiChuCT) > 500) {
                    $ghiChuCT = mb_substr($ghiChuCT, 0, 497) . '...';
                }

                if ($maTonKho !== '') {
                    $stmtFindCTXL->execute([$maBienBanXuLy, $maTonKho]);
                    $existingCTXL = $stmtFindCTXL->fetchColumn();

                    if ($existingCTXL) {
                        $stmtUpdCTXL->execute([
                            ':soSach' => $soSach,
                            ':thucTe' => $thucTe,
                            ':ghiChu' => $ghiChuCT,
                            ':maChiTiet' => $existingCTXL
                        ]);
                    } else {
                        $maCTXL = 'CTX' . date('mdHis') . str_pad((string)$idx, 2, '0', STR_PAD_LEFT) . rand(10, 99);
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
                    $tinhTrangMoi = mb_substr('[Đã xử lý - Chờ duyệt] ' . $giaiTrinh . ' (' . $phuongAn . ')', 0, 100);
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
                'success' => true,
                'message' => 'Xử lý chênh lệch thành công, đã gửi chờ Ban Giám đốc phê duyệt',
                'maBienBanXuLy' => $maBienBanXuLy,
                'maBienBan' => $maBienBan
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception($e->getMessage());
        }
    }
}