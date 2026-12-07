<?php
/**
 * MODEL: mViTriKho - Quản lý vị trí hàng hóa (UC 6.3)
 * Chỉ sử dụng các cột/trạng thái đã có trong bảng vitrikho.
 */
class mViTriKho {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function getKhoDuocPhanBo($maNV = '') {
        $sql = "SELECT k.maKho, k.tenKho, k.loaiKho, k.diaChi,
                       k.sucChuaToiDa, k.sucChuaHienTai, k.trangThai,
                       (SELECT GROUP_CONCAT(DISTINCT nv_k.hoTen ORDER BY nv_k.hoTen SEPARATOR ', ') FROM nhanvien nv_k WHERE nv_k.maKho = k.maKho) AS nguoiPhuTrachKho,
                       'Xưởng sản xuất' AS tenXuong,
                       COUNT(vt.maViTri) AS soViTriHienCo,
                       COALESCE(SUM(CASE WHEN vt.trangThaiSuDung = 'Trống' THEN 1 ELSE 0 END), 0) AS soViTriTrong
                FROM kho k
                LEFT JOIN vitrikho vt ON vt.maKho = k.maKho
                GROUP BY k.maKho, k.tenKho, k.loaiKho, k.diaChi,
                         k.sucChuaToiDa, k.sucChuaHienTai, k.trangThai
                ORDER BY k.maKho ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTomTatViTriTheoKho() {
        $stmt = $this->conn->prepare(
            "SELECT maKho, maViTri, day FROM vitrikho ORDER BY maKho ASC, maViTri DESC"
        );
        $stmt->execute();
        $tomTat = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $viTri) {
            $maKho = $viTri['maKho'];
            if (!isset($tomTat[$maKho])) {
                $tomTat[$maKho] = ['cacDay' => [], 'viTriGanNhat' => []];
            }
            $tomTat[$maKho]['cacDay'][$viTri['day']] = true;
            if (count($tomTat[$maKho]['viTriGanNhat']) < 5) {
                $tomTat[$maKho]['viTriGanNhat'][] = $viTri['maViTri'];
            }
        }
        foreach ($tomTat as &$thongTin) {
            $thongTin['cacDay'] = array_keys($thongTin['cacDay']);
            sort($thongTin['cacDay'], SORT_NATURAL | SORT_FLAG_CASE);
        }
        unset($thongTin);
        return $tomTat;
    }
    public function demTongViTriTheoKho($dsMaKho, $filterKho = '', $filterDay = '', $filterKe = '', $filterTang = '') {
        $sql = "SELECT COUNT(*) AS tong FROM vitrikho WHERE 1=1";
        $params = [];
        if ($filterKho !== '') {
            $sql .= " AND maKho = ?";
            $params[] = $filterKho;
        } elseif (!empty($dsMaKho)) {
            $sql .= " AND maKho IN (" . implode(',', array_fill(0, count($dsMaKho), '?')) . ")";
            $params = array_values($dsMaKho);
        }
        foreach (['day' => $filterDay, 'ke' => $filterKe, 'tang' => $filterTang] as $column => $value) {
            if ($value !== '') {
                $sql .= " AND UPPER($column) LIKE UPPER(?)";
                $params[] = '%' . $value . '%';
            }
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return (int)$stmt->fetchColumn();
    }

    public function getDanhSachViTriPhanTrang($dsMaKho, $filterKho = '', $limit = 6, $offset = 0, $filterDay = '', $filterKe = '', $filterTang = '') {
        $sql = "SELECT vt.maViTri, vt.maKho, vt.day, vt.ke, vt.tang,
                       vt.sucChuaKhaDung, vt.trangThaiSuDung, vt.trangThaiChuaHang,
                       k.tenKho, k.loaiKho, k.trangThai AS trangThaiKho,
                       COALESCE(SUM(tk.slTon), 0) AS tongTonHienTai
                FROM vitrikho vt
                INNER JOIN kho k ON k.maKho = vt.maKho
                LEFT JOIN tonkho tk ON tk.maViTri = vt.maViTri AND tk.slTon > 0
                WHERE 1=1";
        $params = [];
        if ($filterKho !== '') {
            $sql .= " AND vt.maKho = ?";
            $params[] = $filterKho;
        } elseif (!empty($dsMaKho)) {
            $sql .= " AND vt.maKho IN (" . implode(',', array_fill(0, count($dsMaKho), '?')) . ")";
            $params = array_merge($params, array_values($dsMaKho));
        }
        foreach (['day' => $filterDay, 'ke' => $filterKe, 'tang' => $filterTang] as $column => $value) {
            if ($value !== '') {
                $sql .= " AND UPPER(vt.$column) LIKE UPPER(?)";
                $params[] = '%' . $value . '%';
            }
        }
        $sql .= " GROUP BY vt.maViTri, vt.maKho, vt.day, vt.ke, vt.tang,
                           vt.sucChuaKhaDung, vt.trangThaiSuDung, vt.trangThaiChuaHang,
                           k.tenKho, k.loaiKho, k.trangThai
                  ORDER BY vt.maKho, vt.day, vt.ke, vt.tang
                  LIMIT ? OFFSET ?";
        $stmt = $this->conn->prepare($sql);
        $i = 1;
        foreach ($params as $value) $stmt->bindValue($i++, $value, PDO::PARAM_STR);
        $stmt->bindValue($i++, (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue($i, (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function themViTri($maKho, $day, $ke, $tang, $sucChuaKhaDung, $dsMaKhoPhanBo = []) {
        $maKho = trim($maKho);
        $day = strtoupper(trim($day));
        $ke = strtoupper(trim($ke));
        $tang = strtoupper(trim($tang));
        $sucChuaKhaDung = (int)$sucChuaKhaDung;

        if ($maKho === '' || $day === '' || $ke === '' || $tang === '') {
            return ['success' => false, 'message' => 'Vui lòng nhập đầy đủ thông tin vị trí.'];
        }

        if (!preg_match('/^[A-Z]+[0-9]+$/', $day)) {
            return ['success' => false, 'message' => 'Mã Dãy phải gồm ký tự chữ cái và kết thúc bằng số (Ví dụ: A1, A01).'];
        }
        if (!preg_match('/^[A-Z]+[0-9]+$/', $ke)) {
            return ['success' => false, 'message' => 'Mã Kệ phải gồm ký tự chữ cái và kết thúc bằng số (Ví dụ: K1, K01).'];
        }
        if (!preg_match('/^[A-Z]+[0-9]+$/', $tang)) {
            return ['success' => false, 'message' => 'Mã Tầng phải gồm ký tự chữ cái và kết thúc bằng số (Ví dụ: T1, T01).'];
        }

        if ($sucChuaKhaDung <= 0) {
            return ['success' => false, 'message' => 'Sức chứa khả dụng phải lớn hơn 0.'];
        }

        $stmtKho = $this->conn->prepare("SELECT maKho, trangThai FROM kho WHERE maKho = ? LIMIT 1");
        $stmtKho->execute([$maKho]);
        $kho = $stmtKho->fetch(PDO::FETCH_ASSOC);
        if (!$kho) {
            return ['success' => false, 'message' => 'Kho không tồn tại trong hệ thống.'];
        }

        if (mb_strtolower(trim($kho['trangThai']), 'UTF-8') !== 'hoạt động') {
            return ['success' => false, 'message' => 'Kho không ở trạng thái Hoạt động nên không thể thêm vị trí.'];
        }

        $maViTri = $day . '-' . $ke . '-' . $tang;

        $stmtCheckToaDo = $this->conn->prepare(
            "SELECT maViTri FROM vitrikho
             WHERE maKho = ? AND UPPER(day) = UPPER(?)
               AND UPPER(ke) = UPPER(?) AND UPPER(tang) = UPPER(?)
             LIMIT 1"
        );
        $stmtCheckToaDo->execute([$maKho, $day, $ke, $tang]);
        $existsToaDo = $stmtCheckToaDo->fetch(PDO::FETCH_ASSOC);
        if ($existsToaDo) {
            return [
                'success' => false,
                'message' => "Tọa độ Dãy {$day} - Kệ {$ke} - Tầng {$tang} đã tồn tại trong kho này (Mã: {$existsToaDo['maViTri']})."
            ];
        }

        $stmtCheckMa = $this->conn->prepare(
            "SELECT maViTri FROM vitrikho WHERE maViTri = ? LIMIT 1"
        );
        $stmtCheckMa->execute([$maViTri]);
        $existsMa = $stmtCheckMa->fetch(PDO::FETCH_ASSOC);
        if ($existsMa) {
            return [
                'success' => false,
                'message' => "Mã vị trí {$maViTri} đã tồn tại trong hệ thống. Vui lòng kiểm tra lại Dãy, Kệ và Tầng."
            ];
        }

        $sql = "INSERT INTO vitrikho
                (maViTri, maKho, day, ke, tang, sucChuaKhaDung, trangThaiSuDung, trangThaiChuaHang)
                VALUES (?, ?, ?, ?, ?, ?, 'Trống', 'Khả dụng')";
        $stmtInsert = $this->conn->prepare($sql);
        $stmtInsert->execute([$maViTri, $maKho, $day, $ke, $tang, $sucChuaKhaDung]);

        return [
            'success' => true,
            'maViTri' => $maViTri,
            'message' => "Thêm vị trí thành công! Mã vị trí: {$maViTri}"
        ];
    }

    public function capNhatTrangThaiViTri($maViTri, $trangThaiMoi, $dsMaKhoPhanBo = []) {
        // Giá trị hợp lệ theo ràng buộc chk_vtk_ch của bảng vitrikho
        $hopLe = ['Khả dụng', 'Khóa', 'Bảo trì'];
        if (!in_array($trangThaiMoi, $hopLe, true)) {
            return ['success' => false, 'message' => 'Trạng thái mới không hợp lệ.'];
        }

        $stmt = $this->conn->prepare(
            "SELECT vt.maViTri, vt.maKho, vt.trangThaiSuDung, vt.trangThaiChuaHang,
                    COALESCE(SUM(tk.slTon), 0) AS tongTon
             FROM vitrikho vt
             LEFT JOIN tonkho tk ON tk.maViTri = vt.maViTri AND tk.slTon > 0
             WHERE vt.maViTri = ?
             GROUP BY vt.maViTri, vt.maKho, vt.trangThaiSuDung, vt.trangThaiChuaHang LIMIT 1"
        );
        $stmt->execute([$maViTri]);
        $viTri = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$viTri) {
            return ['success' => false, 'message' => 'Không tìm thấy vị trí trong hệ thống.'];
        }

        if ($viTri['trangThaiChuaHang'] === $trangThaiMoi) {
            return ['success' => false, 'noChange' => true, 'message' => 'Không có thông tin cần cập nhật do trạng thái không thay đổi.'];
        }

        $upd = $this->conn->prepare("UPDATE vitrikho SET trangThaiChuaHang = ? WHERE maViTri = ?");
        $upd->execute([$trangThaiMoi, $maViTri]);

        // Alternative flow 6.1: Vị trí còn hàng nhưng bị chuyển sang Khóa / Bảo trì -> chặn nhập mới & cảnh báo
        if ($trangThaiMoi !== 'Khả dụng' && ((float)$viTri['tongTon'] > 0 || $viTri['trangThaiSuDung'] !== 'Trống')) {
            return [
                'success' => true,
                'warning' => true,
                'message' => "Đã cập nhật trạng thái {$trangThaiMoi} cho {$maViTri} và chặn nhập mới. Cảnh báo: Vị trí đang chứa hàng, cần di chuyển hoặc xử lý hàng tại vị trí."
            ];
        }

        return ['success' => true, 'message' => "Cập nhật trạng thái vị trí {$maViTri} thành công!"];
    }

    public function traCuuViTriHangHoa($tuKhoa, $filterKho = '', $filterTrangThai = '', $dsMaKhoPhanBo = [], $filterDay = '', $filterKe = '', $filterTang = '') {
        $tuKhoa = trim($tuKhoa);
        $params = [];
        $sql = "SELECT COALESCE(nl.maNL, tp.maTP) AS maHangHoa,
                       COALESCE(nl.tenNL, tp.tenTP) AS tenHangHoa,
                       CASE WHEN tk.maLoNL IS NOT NULL AND tk.maLoNL <> '' THEN 'Nguyên liệu' ELSE 'Thành phẩm' END AS loaiHangHoa,
                       COALESCE(NULLIF(tk.maLoNL, ''), tk.maLoTP) AS maLo,
                       tk.slTon AS soLuongTon,
                       tk.soLuongTamGiu,
                       tk.trangThai AS trangThaiTon,
                       tk.ngayCapNhat,
                       COALESCE(lnl.ngaySanXuat, ltp.ngaySanXuat) AS ngaySanXuat,
                       COALESCE(lnl.hanSuDung, ltp.hanSuDung) AS hanSuDung,
                       DATEDIFF(COALESCE(lnl.hanSuDung, ltp.hanSuDung), CURDATE()) AS soNgayConLai,
                       COALESCE(nl.donViTinh, tp.donViTinh, 'Đơn vị') AS donViTinh,
                       vt.maViTri, vt.day, vt.ke, vt.tang, vt.sucChuaKhaDung, vt.trangThaiSuDung, vt.trangThaiChuaHang,
                       k.maKho, k.tenKho, k.loaiKho, k.dieuKienBaoQuan,
                       (SELECT GROUP_CONCAT(DISTINCT nv_k.hoTen ORDER BY nv_k.hoTen SEPARATOR ', ') FROM nhanvien nv_k WHERE nv_k.maKho = k.maKho) AS nguoiPhuTrachKho
                FROM tonkho tk
                INNER JOIN vitrikho vt ON vt.maViTri = tk.maViTri
                INNER JOIN kho k ON k.maKho = vt.maKho
                LEFT JOIN longuyenlieu lnl ON lnl.maLoNL = tk.maLoNL
                LEFT JOIN nguyenlieu nl ON nl.maNL = lnl.maNL
                LEFT JOIN lothanhpham ltp ON ltp.maLoTP = tk.maLoTP
                LEFT JOIN thanhpham tp ON tp.maTP = ltp.maTP
                WHERE tk.slTon > 0";

        if ($tuKhoa !== '') {
            $like = '%' . $tuKhoa . '%';
            $sql .= " AND (
                COALESCE(nl.maNL, tp.maTP) LIKE ? OR
                COALESCE(nl.tenNL, tp.tenTP) LIKE ? OR
                COALESCE(NULLIF(tk.maLoNL, ''), tk.maLoTP) LIKE ? OR
                vt.maViTri LIKE ?
            )";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($filterKho !== '') {
            $sql .= " AND vt.maKho = ?";
            $params[] = $filterKho;
        } elseif (!empty($dsMaKhoPhanBo)) {
            $sql .= " AND vt.maKho IN (" . implode(',', array_fill(0, count($dsMaKhoPhanBo), '?')) . ")";
            $params = array_merge($params, array_values($dsMaKhoPhanBo));
        }

        if ($filterTrangThai !== '') {
            $sql .= " AND vt.trangThaiChuaHang = ?";
            $params[] = $filterTrangThai;
        }

        foreach (['day' => $filterDay, 'ke' => $filterKe, 'tang' => $filterTang] as $column => $value) {
            if ($value !== '') {
                $sql .= " AND UPPER(vt.$column) LIKE UPPER(?)";
                $params[] = '%' . $value . '%';
            }
        }

        $sql .= " ORDER BY k.maKho, vt.day, vt.ke, vt.tang";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
