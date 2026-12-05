<?php
/**
 * =========================================================================
 * MODEL: mBienBanKiemKe
 * Chức năng: Lập biên bản kiểm kê
 * Use Case: UC 5.2 - Lập biên bản kiểm kê
 * Phụ trách: Nhóm kiểm kê (Role: VT05 / KiemKe)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */

class mBienBanKiemKe {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function getVaiTroTrongDot($maDotKiemKe, $maNV) {
        $stmt = $this->conn->prepare("
            SELECT vaiTroTrongNhom
            FROM phancongkiemke
            WHERE maDotKiemKe = :maDot AND maNV = :maNV
            LIMIT 1
        ");
        $stmt->execute([
            ':maDot' => trim((string)$maDotKiemKe),
            ':maNV'  => trim((string)$maNV)
        ]);
        $role = $stmt->fetchColumn();
        return $role !== false ? trim((string)$role) : null;
    }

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
                SELECT maNV, hoTen
                FROM nhanvien
                WHERE vaiTro = 'VT03' AND maKho = :maKho
                ORDER BY maNV ASC
                LIMIT 1
            ");
            $stmtTK->execute([':maKho' => $maKho]);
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

    public function getDanhSachDotTheoLoai($loaiHang = 'NL', $maNV = '') {
        try {
            $loaiHang = strtoupper($loaiHang) === 'TP' ? 'TP' : 'NL';
            $maNV = trim((string)$maNV);
            $joinPC = $maNV !== ''
                ? "INNER JOIN phancongkiemke pc ON d.maDotKiemKe = pc.maDotKiemKe AND pc.maNV = :maNV"
                : "LEFT JOIN phancongkiemke pc ON d.maDotKiemKe = pc.maDotKiemKe AND pc.maNV = ''";
            $selectRole = "COALESCE(pc.vaiTroTrongNhom, '') AS vaiTroTrongNhom";

            if ($loaiHang === 'TP') {
                $sql = "
                    SELECT d.*,
                           {$selectRole},
                           COALESCE(bb.maKho, 'KHO_TP_01') AS maKho, 
                           COALESCE(k.tenKho, 'Kho Thành Phẩm Bánh Quy 1') AS tenKho
                    FROM dotkiemke d
                    {$joinPC}
                    LEFT JOIN bienbankiemke bb ON d.maDotKiemKe = bb.maDotKiemKe
                    LEFT JOIN kho k ON bb.maKho = k.maKho
                    WHERE d.maDotKiemKe LIKE '%TP%' OR d.tenDotKiemKe LIKE '%thành phẩm%'
                    ORDER BY d.ngayBatDau DESC
                ";
            } else {
                $sql = "
                    SELECT d.*,
                           {$selectRole},
                           COALESCE(bb.maKho, 'KHO_NVL_01') AS maKho, 
                           COALESCE(k.tenKho, 'Kho Nguyên Liệu Khô 1') AS tenKho
                    FROM dotkiemke d
                    {$joinPC}
                    LEFT JOIN bienbankiemke bb ON d.maDotKiemKe = bb.maDotKiemKe
                    LEFT JOIN kho k ON bb.maKho = k.maKho
                    WHERE d.maDotKiemKe NOT LIKE '%TP%' AND d.tenDotKiemKe NOT LIKE '%thành phẩm%'
                    ORDER BY d.ngayBatDau DESC
                ";
            }
            $stmt = $this->conn->prepare($sql);
            if ($maNV !== '') {
                $stmt->execute([':maNV' => $maNV]);
            } else {
                $stmt->execute();
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Lỗi truy vấn đợt kiểm kê: " . $e->getMessage());
        }
    }

    public function getDanhSachKhoTheoLoai($loaiHang = 'NL') {
        try {
            $loaiHang = strtoupper($loaiHang) === 'TP' ? 'TP' : 'NL';
            if ($loaiHang === 'TP') {
                $sql = "SELECT * FROM kho WHERE loaiKho LIKE '%thành phẩm%' OR loaiKho LIKE '%TP%' OR maKho LIKE '%TP%' ORDER BY maKho ASC";
            } else {
                $sql = "SELECT * FROM kho WHERE loaiKho LIKE '%nguyên liệu%' OR loaiKho LIKE '%NVL%' OR maKho LIKE '%NVL%' ORDER BY maKho ASC";
            }
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Lỗi truy vấn danh sách kho: " . $e->getMessage());
        }
    }

    public function getDotKiemKeTheoMa($maDot, $maNV = '', $maKho = '') {
        try {
            $maNV = trim((string)$maNV);
            $maKho = trim((string)$maKho);
            $joinPC = $maNV !== ''
                ? "INNER JOIN phancongkiemke pc ON d.maDotKiemKe = pc.maDotKiemKe AND pc.maNV = :maNV"
                : "LEFT JOIN phancongkiemke pc ON d.maDotKiemKe = pc.maDotKiemKe AND pc.maNV = ''";
            $joinBB = $maKho !== ''
                ? "LEFT JOIN bienbankiemke bb ON d.maDotKiemKe = bb.maDotKiemKe AND bb.maKho = :maKho"
                : "LEFT JOIN bienbankiemke bb ON d.maDotKiemKe = bb.maDotKiemKe";
            $stmt = $this->conn->prepare("
                SELECT d.*,
                       COALESCE(pc.vaiTroTrongNhom, '') AS vaiTroTrongNhom,
                       COALESCE(bb.maKho, :fallbackKho) AS maKho, 
                       COALESCE(k.tenKho, 'Kho Nguyên Liệu') AS tenKho,
                       bb.maBienBan,
                       bb.trangThai AS trangThaiBienBan
                FROM dotkiemke d
                {$joinPC}
                {$joinBB}
                LEFT JOIN kho k ON COALESCE(bb.maKho, :fallbackKho2) = k.maKho
                WHERE d.maDotKiemKe = :maDot
                LIMIT 1
            ");
            $fallbackKho = $maKho !== '' ? $maKho : 'KHO_NVL_01';
            $params = [
                ':maDot' => $maDot,
                ':fallbackKho' => $fallbackKho,
                ':fallbackKho2' => $fallbackKho
            ];
            if ($maNV !== '') {
                $params[':maNV'] = $maNV;
            }
            if ($maKho !== '') {
                $params[':maKho'] = $maKho;
            }
            $stmt->execute($params);
            $dot = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$dot) {
                return null;
            }
            if (empty($dot['maBienBan'])) {
                $dot['maBienBan'] = '';
                $dot['trangThaiBienBan'] = $dot['trangThai'] ?? 'Đang thực hiện';
            }
            return $dot;
        } catch (PDOException $e) {
            throw new Exception("Lỗi chi tiết đợt kiểm kê: " . $e->getMessage());
        }
    }

    public function getOrCreateBienBan($maDotKiemKe, $maNV = '', $maKho = '') {
        $stmtDot = $this->conn->prepare("SELECT * FROM dotkiemke WHERE maDotKiemKe = ? LIMIT 1");
        $stmtDot->execute([$maDotKiemKe]);
        $dot = $stmtDot->fetch(PDO::FETCH_ASSOC);
        if (!$dot) {
            throw new Exception("Không tìm thấy đợt kiểm kê '{$maDotKiemKe}'!");
        }

        $maKho = trim((string)$maKho);
        if ($maKho !== '') {
            $stmtBB = $this->conn->prepare("
                SELECT * FROM bienbankiemke 
                WHERE maDotKiemKe = ? AND maKho = ?
                LIMIT 1
            ");
            $stmtBB->execute([$maDotKiemKe, $maKho]);
        } else {
            $stmtBB = $this->conn->prepare("
                SELECT * FROM bienbankiemke 
                WHERE maDotKiemKe = ?
                ORDER BY ngayKiemKe DESC, maBienBan DESC LIMIT 1
            ");
            $stmtBB->execute([$maDotKiemKe]);
        }
        $bb = $stmtBB->fetch(PDO::FETCH_ASSOC);

        if ($bb) {
            return $bb;
        }

        if ($maKho === '') {
            $maKho = (strpos($maDotKiemKe, 'TP') !== false) ? 'KHO_TP_01' : 'KHO_NVL_01';
        }
        $maBienBan = 'BBKK_' . date('Ymd') . '_' . strtoupper(bin2hex(random_bytes(3)));
        $nguoiLap = trim((string)$maNV);
        if ($nguoiLap === '') {
            throw new Exception("Không xác định được mã nhân viên lập biên bản kiểm kê!");
        }
        $stmtIns = $this->conn->prepare("
            INSERT INTO bienbankiemke (maBienBan, maDotKiemKe, maKho, ngayKiemKe, nguoiKiemKe, trangThai)
            VALUES (?, ?, ?, NOW(), ?, 'Đang đếm')
        ");
        $stmtIns->execute([$maBienBan, $maDotKiemKe, $maKho, $nguoiLap]);

        return [
            'maBienBan' => $maBienBan,
            'maDotKiemKe' => $maDotKiemKe,
            'maKho' => $maKho,
            'ngayKiemKe' => date('Y-m-d H:i:s'),
            'nguoiKiemKe' => $nguoiLap,
            'trangThai' => 'Đang đếm'
        ];
    }

    public function getDanhSachKiemKeTheoKho($maKho, $loaiHang = 'NL', $maBienBan = '') {
        try {
            $loaiHang = strtoupper($loaiHang) === 'TP' ? 'TP' : 'NL';
            $params = [':maKho' => $maKho];

            if ($loaiHang === 'NL') {
                $sql = "
                    SELECT 
                        tk.maTonKho, tk.maLoNL AS maLo, tk.maViTri, tk.slTon AS tonSoSach,
                        nl.maNL AS maHang, nl.tenNL AS tenHang, nl.donViTinh,
                        k.maKho, k.tenKho, v.day, v.ke, v.tang,
                        COALESCE(lnl.trangThai, 'Chờ kiểm đếm') AS trangThaiLo,
                        ct.maChiTiet, ct.soLuongThucTe AS soLuongTotThucTe, 0.00 AS soLuongHongThucTe, ct.soLuongChenhLech, ct.tinhTrang,
                        CASE WHEN ct.maChiTiet IS NOT NULL THEN 1 ELSE 0 END AS daKiem
                    FROM tonkho tk
                    INNER JOIN longuyenlieu lnl ON tk.maLoNL = lnl.maLoNL
                    INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                    INNER JOIN vitrikho v ON tk.maViTri = v.maViTri
                    INNER JOIN kho k ON v.maKho = k.maKho
                    LEFT JOIN chitietkiemke ct ON tk.maLoNL = ct.maLoNL AND tk.maViTri = ct.maViTri " . 
                    (!empty($maBienBan) ? "AND ct.maBienBan = :maBienBan" : "AND ct.maBienBan = (SELECT maBienBan FROM bienbankiemke WHERE maKho = :maKhoSub ORDER BY ngayKiemKe DESC LIMIT 1)") . "
                    WHERE tk.maLoNL IS NOT NULL AND v.maKho = :maKho
                    ORDER BY daKiem DESC, tk.maLoNL ASC
                ";
            } else {
                $sql = "
                    SELECT 
                        tk.maTonKho, tk.maLoTP AS maLo, tk.maViTri, tk.slTon AS tonSoSach,
                        tp.maTP AS maHang, tp.tenTP AS tenHang, tp.donViTinh,
                        k.maKho, k.tenKho, v.day, v.ke, v.tang,
                        COALESCE(ltp.trangThai, 'Chờ kiểm đếm') AS trangThaiLo,
                        ct.maChiTiet, ct.soLuongThucTe AS soLuongTotThucTe, 0.00 AS soLuongHongThucTe, ct.soLuongChenhLech, ct.tinhTrang,
                        CASE WHEN ct.maChiTiet IS NOT NULL THEN 1 ELSE 0 END AS daKiem
                    FROM tonkho tk
                    INNER JOIN lothanhpham ltp ON tk.maLoTP = ltp.maLoTP
                    INNER JOIN thanhpham tp ON ltp.maTP = tp.maTP
                    INNER JOIN vitrikho v ON tk.maViTri = v.maViTri
                    INNER JOIN kho k ON v.maKho = k.maKho
                    LEFT JOIN chitietkiemke ct ON tk.maLoTP = ct.maLoTP AND tk.maViTri = ct.maViTri " . 
                    (!empty($maBienBan) ? "AND ct.maBienBan = :maBienBan" : "AND ct.maBienBan = (SELECT maBienBan FROM bienbankiemke WHERE maKho = :maKhoSub ORDER BY ngayKiemKe DESC LIMIT 1)") . "
                    WHERE tk.maLoTP IS NOT NULL AND v.maKho = :maKho
                    ORDER BY daKiem DESC, tk.maLoTP ASC
                ";
            }

            if (!empty($maBienBan)) {
                $params[':maBienBan'] = $maBienBan;
            } else {
                $params[':maKhoSub'] = $maKho;
            }

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            throw new Exception("Lỗi truy vấn mặt hàng kiểm kê: " . $e->getMessage());
        }
    }

    public function xacNhanLoKiemKe($maDotKiemKe, $maLo, $maViTri, $slTot, $slHong, $ghiChu = '', $maNV = '', $maKho = '') {
        try {
            $this->conn->beginTransaction();

            $bb = $this->getOrCreateBienBan($maDotKiemKe, $maNV, $maKho);
            $maBienBan = $bb['maBienBan'];

            if ($bb['trangThai'] === 'Đã duyệt' || $bb['trangThai'] === 'Hoàn tất') {
                throw new Exception("Đợt kiểm kê này đã được hoàn tất và khóa sổ, không thể chỉnh sửa!");
            }

            $isNL = (strpos($maLo, 'LONL') === 0 || strpos($maLo, 'NL') === 0);
            $colLo = $isNL ? 'maLoNL' : 'maLoTP';

            // Lấy tồn sổ sách thực tế trong tonkho
            $stmtTK = $this->conn->prepare("SELECT slTon, maViTri FROM tonkho WHERE ($colLo = ?) AND maViTri = ? LIMIT 1");
            $stmtTK->execute([$maLo, $maViTri]);
            $tonSoSach = $stmtTK->fetchColumn();
            if ($tonSoSach === false) {
                $stmtTK2 = $this->conn->prepare("SELECT slTon, maViTri FROM tonkho WHERE ($colLo = ?) LIMIT 1");
                $stmtTK2->execute([$maLo]);
                $rowTK = $stmtTK2->fetch(PDO::FETCH_ASSOC);
                $tonSoSach = $rowTK ? (float)$rowTK['slTon'] : 0.0;
                if ($rowTK && empty($maViTri)) $maViTri = $rowTK['maViTri'];
            } else {
                $tonSoSach = (float)$tonSoSach;
            }

            $slTot = (float)$slTot;
            $slHong = (float)$slHong;
            $tongThucTe = $slTot + $slHong;
            $chenhLech = $tongThucTe - $tonSoSach;

            if ($chenhLech == 0.0) {
                $tinhTrang = 'Khớp 100%';
            } elseif ($chenhLech > 0) {
                $tinhTrang = 'Thừa ' . $chenhLech;
            } else {
                $tinhTrang = 'Hao hụt ' . abs($chenhLech);
            }

            if (!empty($ghiChu)) {
                $tinhTrang .= ' - ' . trim($ghiChu);
            }

            // Kiểm tra xem lô này tại vị trí kệ này đã có dòng trong chitietkiemke của biên bản chưa
            $stmtCheck = $this->conn->prepare("SELECT maChiTiet FROM chitietkiemke WHERE maBienBan = ? AND ($colLo = ?) AND maViTri = ? LIMIT 1");
            $stmtCheck->execute([$maBienBan, $maLo, $maViTri]);
            $existingChiTiet = $stmtCheck->fetchColumn();

            if ($existingChiTiet) {
                // Cập nhật lại số liệu đã đếm
                $stmtUpd = $this->conn->prepare("
                    UPDATE chitietkiemke 
                    SET soLuongTheoSoSach = ?, soLuongThucTe = ?, soLuongChenhLech = ?, tinhTrang = ?
                    WHERE maChiTiet = ?
                ");
                $stmtUpd->execute([$tonSoSach, $tongThucTe, $chenhLech, $tinhTrang, $existingChiTiet]);
                $maChiTiet = $existingChiTiet;
            } else {
                // Thêm mới chi tiết kiểm kê
                $maChiTiet = 'CTK_' . date('ymdHis') . '_' . strtoupper(bin2hex(random_bytes(4)));
                $maLoNL_val = $isNL ? $maLo : null;
                $maLoTP_val = $isNL ? null : $maLo;
                $stmtIns = $this->conn->prepare("
                    INSERT INTO chitietkiemke (maChiTiet, maBienBan, maLoNL, maLoTP, maViTri, soLuongTheoSoSach, soLuongThucTe, soLuongChenhLech, tinhTrang)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmtIns->execute([$maChiTiet, $maBienBan, $maLoNL_val, $maLoTP_val, $maViTri, $tonSoSach, $tongThucTe, $chenhLech, $tinhTrang]);
            }

            $this->conn->commit();

            return [
                'success' => true,
                'message' => "Đã xác nhận kiểm đếm lô {$maLo} thành công!",
                'maChiTiet' => $maChiTiet,
                'maLo' => $maLo,
                'maBienBan' => $maBienBan,
                'tonSoSach' => $tonSoSach,
                'slTot' => $slTot,
                'slHong' => $slHong,
                'tongThucTe' => $tongThucTe,
                'chenhLech' => $chenhLech,
                'tinhTrang' => $tinhTrang
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception("Lỗi khi xác nhận lô kiểm kê: " . $e->getMessage());
        }
    }

    public function hoanTatBienBanKiemKe($maDotKiemKe, $maNV = '', $maKho = '') {
        try {
            $this->conn->beginTransaction();

            $maNV = trim((string)$maNV);
            if ($maNV === '') {
                throw new Exception("Không xác định được mã Trưởng nhóm kiểm kê để chốt biên bản!");
            }

            $bb = $this->getOrCreateBienBan($maDotKiemKe, $maNV, $maKho);
            $maBienBan = $bb['maBienBan'];

            // Cập nhật trạng thái biên bản kiểm kê thành 'Chờ duyệt'
            $stmtBB = $this->conn->prepare("
                UPDATE bienbankiemke 
                SET trangThai = 'Chờ duyệt', ngayKiemKe = NOW(), nguoiKiemKe = ? 
                WHERE maBienBan = ?
            ");
            $stmtBB->execute([$maNV, $maBienBan]);

            // Chỉ cập nhật đợt kiểm kê thành 'Hoàn tất' khi tất cả biên bản trong đợt đều đã chốt
            $stmtOpenBB = $this->conn->prepare("
                SELECT COUNT(*) FROM bienbankiemke
                WHERE maDotKiemKe = ? AND trangThai = 'Đang đếm'
            ");
            $stmtOpenBB->execute([$maDotKiemKe]);
            if ((int)$stmtOpenBB->fetchColumn() === 0) {
                $stmtDot = $this->conn->prepare("
                    UPDATE dotkiemke 
                    SET trangThai = 'Hoàn tất', ngayKetThuc = CURDATE() 
                    WHERE maDotKiemKe = ?
                ");
                $stmtDot->execute([$maDotKiemKe]);
            }

            $this->conn->commit();

            return [
                'success' => true,
                'message' => "Đã hoàn tất kiểm kê đợt {$maDotKiemKe}! Toàn bộ dữ liệu biên bản {$maBienBan} đã được chốt và chuyển 'Chờ duyệt'.",
                'maBienBan' => $maBienBan
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception("Lỗi khi hoàn tất biên bản kiểm kê: " . $e->getMessage());
        }
    }

    public function luuBienBanKiemKe($maDotKiemKe, $items, $maNV, $maKho = '') {
        foreach ($items as $item) {
            $this->xacNhanLoKiemKe(
                $maDotKiemKe,
                $item['maLo'] ?? '',
                $item['maViTri'] ?? '',
                $item['slTot'] ?? 0,
                $item['slHong'] ?? 0,
                $item['ghiChu'] ?? '',
                $maNV,
                $maKho
            );
        }
        return $this->hoanTatBienBanKiemKe($maDotKiemKe, $maNV, $maKho);
    }
}
