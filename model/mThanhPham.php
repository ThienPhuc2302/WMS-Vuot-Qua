<?php
/**
 * =========================================================================
 * MODEL: mThanhPham
 * Chức năng: Quản lý danh mục thành phẩm & Định mức tồn kho (Min / Max)
 * Use Case: UC 3.3 - Quản lý thành phẩm
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * CSDL: quanlykho_vuotqua (Bảng: thanhpham, nhomthanhpham, lothanhpham, chitietyeucauxuat, phieuyeucauxuat)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mThanhPham {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua!");
        }
    }

    /**
     * Lấy toàn bộ danh sách thành phẩm từ CSDL kèm thông tin giao dịch & đơn chờ xuất
     */
    public function getAllThanhPham($keyword = '', $maNhom = '', $trangThai = '') {
        $sql = "
            SELECT 
                tp.maTP,
                tp.tenTP,
                tp.maNhom,
                ntp.tenNhom,
                tp.donViTinh,
                tp.quyCachDongGoi,
                tp.loaiKhoBaoQuan,
                tp.moTa,
                tp.soLuongToiThieu,
                tp.soLuongToiDa,
                tp.soLuongTon,
                tp.trangThai,
                -- Đếm số lô đã phát sinh trong lothanhpham (nếu > 0 => đã có giao dịch kho, khóa ĐVT)
                (SELECT COUNT(*) FROM lothanhpham l WHERE l.maTP = tp.maTP) AS transactionCount,
                -- Đếm số yêu cầu xuất đang chờ điều phối hoặc chờ xuất kho
                (SELECT COUNT(*) FROM chitietyeucauxuat ctx 
                 INNER JOIN phieuyeucauxuat pyc ON ctx.maPhieuYeuCau = pyc.maPhieuYeuCau 
                 WHERE ctx.maTP = tp.maTP AND pyc.trangThai IN ('Chờ điều phối', 'Chờ xuất kho')) AS pendingOrdersCount
            FROM thanhpham tp
            LEFT JOIN nhomthanhpham ntp ON tp.maNhom = ntp.maNhom
            WHERE 1=1
        ";

        $params = [];

        if (!empty($keyword)) {
            $sql .= " AND (LOWER(tp.maTP) LIKE :kw1 OR LOWER(tp.tenTP) LIKE :kw2)";
            $params[':kw1'] = '%' . strtolower($keyword) . '%';
            $params[':kw2'] = '%' . strtolower($keyword) . '%';
        }

        if (!empty($maNhom) && $maNhom !== 'ALL') {
            $sql .= " AND (tp.maNhom = :maNhom OR ntp.tenNhom = :tenNhom)";
            $params[':maNhom'] = $maNhom;
            $params[':tenNhom'] = $maNhom;
        }

        if (!empty($trangThai) && $trangThai !== 'ALL') {
            $sql .= " AND tp.trangThai = :trangThai";
            $params[':trangThai'] = $trangThai;
        }

        $sql .= " ORDER BY tp.maTP ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['hasTransactions'] = ((int)$row['transactionCount'] > 0);
            $row['hasPendingOrders'] = ((int)$row['pendingOrdersCount'] > 0);
            $row['soLuongToiThieu'] = (int)$row['soLuongToiThieu'];
            $row['soLuongToiDa'] = (int)$row['soLuongToiDa'];
            $row['soLuongTon'] = (float)$row['soLuongTon'];
        }
        unset($row);

        return $rows;
    }

    /**
     * Lấy danh mục nhóm thành phẩm đang hoạt động để nạp vào dropdown
     */
    public function getAllNhomThanhPham() {
        $sql = "
            SELECT maNhom, tenNhom, moTa, trangThai
            FROM nhomthanhpham
            WHERE trangThai = 'Hoạt động'
            ORDER BY maNhom ASC
        ";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy chi tiết 1 thành phẩm theo mã
     */
    public function getThanhPhamByMa($maTP) {
        $sql = "
            SELECT 
                tp.maTP,
                tp.tenTP,
                tp.maNhom,
                ntp.tenNhom,
                tp.donViTinh,
                tp.quyCachDongGoi,
                tp.loaiKhoBaoQuan,
                tp.moTa,
                tp.soLuongToiThieu,
                tp.soLuongToiDa,
                tp.soLuongTon,
                tp.trangThai,
                (SELECT COUNT(*) FROM lothanhpham l WHERE l.maTP = tp.maTP) AS transactionCount,
                (SELECT COUNT(*) FROM chitietyeucauxuat ctx 
                 INNER JOIN phieuyeucauxuat pyc ON ctx.maPhieuYeuCau = pyc.maPhieuYeuCau 
                 WHERE ctx.maTP = tp.maTP AND pyc.trangThai IN ('Chờ điều phối', 'Chờ xuất kho')) AS pendingOrdersCount
            FROM thanhpham tp
            LEFT JOIN nhomthanhpham ntp ON tp.maNhom = ntp.maNhom
            WHERE tp.maTP = :maTP
            LIMIT 1
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maTP' => $maTP]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $row['hasTransactions'] = ((int)$row['transactionCount'] > 0);
            $row['hasPendingOrders'] = ((int)$row['pendingOrdersCount'] > 0);
            $row['soLuongToiThieu'] = (int)$row['soLuongToiThieu'];
            $row['soLuongToiDa'] = (int)$row['soLuongToiDa'];
            $row['soLuongTon'] = (float)$row['soLuongTon'];
        }

        return $row;
    }

    /**
     * Thống kê KPI Master Data thành phẩm thực tế từ MySQL
     */
    public function getKpiStats() {
        $sql = "
            SELECT 
                COUNT(*) AS totalCount,
                SUM(CASE WHEN trangThai = 'Hoạt động' THEN 1 ELSE 0 END) AS activeCount,
                SUM(CASE WHEN trangThai = 'Ngừng hoạt động' THEN 1 ELSE 0 END) AS inactiveCount,
                COALESCE(SUM(soLuongTon), 0) AS totalStockUnits,
                (SELECT COUNT(*) FROM nhomthanhpham WHERE trangThai = 'Hoạt động') AS groupCount
            FROM thanhpham
        ";
        $stmt = $this->conn->query($sql);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'totalCount' => (int)($stats['totalCount'] ?? 0),
            'activeCount' => (int)($stats['activeCount'] ?? 0),
            'inactiveCount' => (int)($stats['inactiveCount'] ?? 0),
            'totalStockUnits' => (float)($stats['totalStockUnits'] ?? 0),
            'groupCount' => (int)($stats['groupCount'] ?? 0)
        ];
    }

    /**
     * Tự động sinh mã thành phẩm kế tiếp (VD: TP017) khi thêm mới
     */
    public function generateNextMaTP() {
        $sql = "SELECT MAX(CAST(SUBSTRING(maTP, 3) AS UNSIGNED)) FROM thanhpham WHERE maTP REGEXP '^TP[0-9]+$'";
        $maxNum = (int)$this->conn->query($sql)->fetchColumn();
        $nextNum = $maxNum + 1;
        $candidate = 'TP' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
        while ($this->checkMaTPExists($candidate)) {
            $nextNum++;
            $candidate = 'TP' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
        }
        return $candidate;
    }

    /**
     * Kiểm tra mã thành phẩm đã tồn tại trong CSDL chưa
     */
    public function checkMaTPExists($maTP) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM thanhpham WHERE maTP = :maTP");
        $stmt->execute([':maTP' => $maTP]);
        return ($stmt->fetchColumn() > 0);
    }

    /**
     * Kiểm tra tên thành phẩm đã tồn tại trong CSDL chưa (loại trừ mã thành phẩm đang sửa nếu có)
     */
    public function checkTenTPExists($tenTP, $excludeMaTP = null) {
        $sql = "SELECT COUNT(*) FROM thanhpham WHERE LOWER(tenTP) = LOWER(:tenTP)";
        $params = [':tenTP' => trim($tenTP)];
        if (!empty($excludeMaTP)) {
            $sql .= " AND maTP != :excludeMaTP";
            $params[':excludeMaTP'] = $excludeMaTP;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return ($stmt->fetchColumn() > 0);
    }

    /**
     * Thêm mới thành phẩm vào CSDL MySQL (Luồng 3.1)
     */
    public function insertThanhPham($data) {
        $sql = "
            INSERT INTO thanhpham (
                maTP,
                tenTP,
                maNhom,
                donViTinh,
                quyCachDongGoi,
                loaiKhoBaoQuan,
                moTa,
                soLuongToiThieu,
                soLuongToiDa,
                soLuongTon,
                trangThai
            ) VALUES (
                :maTP,
                :tenTP,
                :maNhom,
                :donViTinh,
                :quyCachDongGoi,
                :loaiKhoBaoQuan,
                :moTa,
                :soLuongToiThieu,
                :soLuongToiDa,
                0.00,
                'Hoạt động'
            )
        ";

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':maTP'            => $data['maTP'],
            ':tenTP'           => $data['tenTP'],
            ':maNhom'          => $data['maNhom'],
            ':donViTinh'       => $data['donViTinh'],
            ':quyCachDongGoi'  => $data['quyCachDongGoi'] ?? null,
            ':loaiKhoBaoQuan'  => $data['loaiKhoBaoQuan'] ?? 'Thường',
            ':moTa'            => $data['moTa'] ?? null,
            ':soLuongToiThieu' => (int)$data['soLuongToiThieu'],
            ':soLuongToiDa'    => (int)$data['soLuongToiDa']
        ]);
    }

    /**
     * Cập nhật thông tin thành phẩm & định mức tồn kho Min - Max (Luồng 3.1)
     * Quy tắc 3.1: Nếu đã phát sinh giao dịch, khóa cố định ĐVT (giữ nguyên ĐVT cũ)
     */
    public function updateThanhPham($data) {
        $existing = $this->getThanhPhamByMa($data['maTP']);
        if (!$existing) {
            throw new Exception("Thành phẩm '{$data['maTP']}' không tồn tại trong hệ thống!");
        }

        $donViTinh = $existing['hasTransactions'] ? $existing['donViTinh'] : $data['donViTinh'];

        $sql = "
            UPDATE thanhpham SET
                tenTP = :tenTP,
                maNhom = :maNhom,
                donViTinh = :donViTinh,
                quyCachDongGoi = :quyCachDongGoi,
                loaiKhoBaoQuan = :loaiKhoBaoQuan,
                moTa = :moTa,
                soLuongToiThieu = :soLuongToiThieu,
                soLuongToiDa = :soLuongToiDa
            WHERE maTP = :maTP
        ";

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':tenTP'           => $data['tenTP'],
            ':maNhom'          => $data['maNhom'],
            ':donViTinh'       => $donViTinh,
            ':quyCachDongGoi'  => $data['quyCachDongGoi'] ?? null,
            ':loaiKhoBaoQuan'  => $data['loaiKhoBaoQuan'] ?? 'Thường',
            ':moTa'            => $data['moTa'] ?? null,
            ':soLuongToiThieu' => (int)$data['soLuongToiThieu'],
            ':soLuongToiDa'    => (int)$data['soLuongToiDa'],
            ':maTP'            => $data['maTP']
        ]);
    }

    /**
     * Kiểm tra điều kiện ngừng hoạt động thành phẩm (Luồng 3.2 & Ngoại lệ 3.3)
     * Điều kiện 1: Số lượng tồn kho phải = 0
     * Điều kiện 2: Không còn đơn yêu cầu xuất kho đang chờ xử lý
     */
    public function checkCanDeactivate($maTP) {
        $tp = $this->getThanhPhamByMa($maTP);
        if (!$tp) {
            throw new Exception("Thành phẩm '{$maTP}' không tồn tại trong hệ thống!");
        }

        if ($tp['soLuongTon'] > 0) {
            $formattedTon = number_format($tp['soLuongTon'], 0, ',', '.');
            throw new Exception("Thành phẩm '{$tp['tenTP']}' vẫn còn số lượng tồn kho ({$formattedTon} {$tp['donViTinh']}). Không thể ngừng hoạt động!");
        }

        if ($tp['hasPendingOrders']) {
            throw new Exception("Thành phẩm '{$tp['tenTP']}' vẫn còn {$tp['pendingOrdersCount']} đơn hàng/yêu cầu xuất kho đang chờ xử lý. Không thể ngừng hoạt động!");
        }

        return true;
    }

    /**
     * Chuyển trạng thái sang Ngừng hoạt động (Luồng 3.2)
     */
    public function deactivateThanhPham($maTP) {
        $this->checkCanDeactivate($maTP);

        $stmt = $this->conn->prepare("UPDATE thanhpham SET trangThai = 'Ngừng hoạt động' WHERE maTP = :maTP");
        return $stmt->execute([':maTP' => $maTP]);
    }

    /**
     * Kích hoạt lại thành phẩm sang Hoạt động
     */
    public function reactivateThanhPham($maTP) {
        $stmt = $this->conn->prepare("UPDATE thanhpham SET trangThai = 'Hoạt động' WHERE maTP = :maTP");
        return $stmt->execute([':maTP' => $maTP]);
    }

    /**
     * Lấy danh sách phân bổ tồn kho theo từng Lô & Vị trí kệ (gồm cả tên Kho)
     * Gom nhóm theo maTP, sắp xếp FEFO (hạn sử dụng gần nhất lên trên)
     */
    public function getInventoryBreakdownMap() {
        $sql = "
            SELECT 
                ltp.maTP,
                ltp.maLoTP,
                ltp.hanSuDung,
                DATEDIFF(ltp.hanSuDung, CURDATE()) AS soNgayConLai,
                k.maKho,
                k.tenKho,
                k.loaiKho,
                vt.maViTri,
                vt.day,
                vt.ke,
                vt.tang,
                tk.slTon
            FROM tonkho tk
            INNER JOIN lothanhpham ltp ON tk.maLoTP = ltp.maLoTP
            INNER JOIN vitrikho vt     ON tk.maViTri = vt.maViTri
            INNER JOIN kho k           ON vt.maKho = k.maKho
            WHERE tk.slTon > 0
            ORDER BY ltp.hanSuDung ASC, k.maKho ASC, tk.maViTri ASC
        ";
        $stmt = $this->conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $row) {
            $maTP = $row['maTP'];
            if (!isset($map[$maTP])) {
                $map[$maTP] = [];
            }
            $map[$maTP][] = $row;
        }
        return $map;
    }
}
