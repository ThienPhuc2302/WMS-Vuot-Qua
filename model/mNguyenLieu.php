<?php
/**
 * =========================================================================
 * MODEL: mNguyenLieu
 * Chức năng: Quản lý danh mục nguyên liệu, điều kiện bảo quản & định mức tối thiểu
 * Use Case: UC 1.2 (CN002) - Quản lý danh mục nguyên liệu
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * CSDL: quanlykho_vuotqua (nguyenlieu, longuyenlieu, tonkho, vitrikho, kho, nhacungcap)
 * =========================================================================
 */
class mNguyenLieu {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua!");
        }
    }

    /**
     * Lấy toàn bộ danh sách nguyên liệu từ CSDL kèm số lô giao dịch & chứng từ chờ xử lý
     */
    public function getAllNguyenLieu($keyword = '', $loaiKhoBaoQuan = '', $trangThai = '', $stockFilter = '') {
        $sql = "
            SELECT
                nl.maNL,
                nl.tenNL,
                nl.donViTinh,
                nl.loaiKhoBaoQuan,
                nl.nhietDoTieuChuan,
                nl.doAmTieuChuan,
                nl.dinhMucToiThieu,
                nl.soLuongTon,
                nl.trangThai,
                -- Đếm số lô đã phát sinh trong longuyenlieu (nếu > 0 => khóa ĐVT cơ sở)
                (SELECT COUNT(*) FROM longuyenlieu l WHERE l.maNL = nl.maNL) AS transactionCount,
                -- Đếm số phiếu yêu cầu xuất đang mở (chưa hoàn tất / chưa hủy)
                (SELECT COUNT(*)
                 FROM chitietyeucauxuat ctx
                 INNER JOIN phieuyeucauxuat pyx ON ctx.maPhieuYeuCau = pyx.maPhieuYeuCau
                 WHERE ctx.maNL = nl.maNL
                   AND pyx.trangThai IN ('Chờ xác nhận', 'Chờ điều phối', 'Đã điều phối')) AS pendingExportCount,
                -- Đếm số phiếu yêu cầu nhập / lệnh điều phối nhập đang mở
                (SELECT COUNT(*)
                 FROM chitietyeucaunhap ctn
                 INNER JOIN phieuyeucaunhap pyn ON ctn.maPhieuYeuCau = pyn.maPhieuYeuCau
                 WHERE ctn.maNL = nl.maNL
                   AND pyn.trangThai IN ('Chờ xác nhận', 'Chờ kiểm định', 'Đã kiểm định - Đạt', 'Đang điều phối', 'Đã điều phối')) AS pendingImportCount
            FROM nguyenlieu nl
            WHERE 1=1
        ";

        $params = [];

        if (!empty($keyword)) {
            $sql .= " AND (LOWER(nl.maNL) LIKE :kw1 OR LOWER(nl.tenNL) LIKE :kw2)";
            $params[':kw1'] = '%' . strtolower($keyword) . '%';
            $params[':kw2'] = '%' . strtolower($keyword) . '%';
        }

        if (!empty($loaiKhoBaoQuan) && $loaiKhoBaoQuan !== 'ALL') {
            $sql .= " AND nl.loaiKhoBaoQuan = :loaiKho";
            $params[':loaiKho'] = $loaiKhoBaoQuan;
        }

        if (!empty($trangThai) && $trangThai !== 'ALL') {
            $sql .= " AND nl.trangThai = :trangThai";
            $params[':trangThai'] = $trangThai;
        }

        if ($stockFilter === 'BELOW_MIN') {
            $sql .= " AND nl.soLuongTon < nl.dinhMucToiThieu";
        } elseif ($stockFilter === 'ZERO') {
            $sql .= " AND nl.soLuongTon <= 0";
        }

        $sql .= " ORDER BY nl.maNL ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $pendingTotal = (int)$row['pendingExportCount'] + (int)$row['pendingImportCount'];
            $row['hasTransactions']    = ((int)$row['transactionCount'] > 0);
            $row['pendingOrdersCount'] = $pendingTotal;
            $row['hasPendingOrders']   = ($pendingTotal > 0);
            $row['nhietDoTieuChuan']   = ($row['nhietDoTieuChuan'] !== null) ? (float)$row['nhietDoTieuChuan'] : null;
            $row['doAmTieuChuan']      = ($row['doAmTieuChuan'] !== null) ? (float)$row['doAmTieuChuan'] : null;
            $row['dinhMucToiThieu']    = (float)$row['dinhMucToiThieu'];
            $row['soLuongTon']         = (float)$row['soLuongTon'];
        }
        unset($row);

        return $rows;
    }

    /**
     * Lấy chi tiết 1 nguyên liệu theo mã
     */
    public function getNguyenLieuByMa($maNL) {
        $sql = "
            SELECT
                nl.maNL,
                nl.tenNL,
                nl.donViTinh,
                nl.loaiKhoBaoQuan,
                nl.nhietDoTieuChuan,
                nl.doAmTieuChuan,
                nl.dinhMucToiThieu,
                nl.soLuongTon,
                nl.trangThai,
                (SELECT COUNT(*) FROM longuyenlieu l WHERE l.maNL = nl.maNL) AS transactionCount,
                (SELECT COUNT(*)
                 FROM chitietyeucauxuat ctx
                 INNER JOIN phieuyeucauxuat pyx ON ctx.maPhieuYeuCau = pyx.maPhieuYeuCau
                 WHERE ctx.maNL = nl.maNL
                   AND pyx.trangThai IN ('Chờ xác nhận', 'Chờ điều phối', 'Đã điều phối')) AS pendingExportCount,
                (SELECT COUNT(*)
                 FROM chitietyeucaunhap ctn
                 INNER JOIN phieuyeucaunhap pyn ON ctn.maPhieuYeuCau = pyn.maPhieuYeuCau
                 WHERE ctn.maNL = nl.maNL
                   AND pyn.trangThai IN ('Chờ xác nhận', 'Chờ kiểm định', 'Đã kiểm định - Đạt', 'Đang điều phối', 'Đã điều phối')) AS pendingImportCount
            FROM nguyenlieu nl
            WHERE nl.maNL = :maNL
            LIMIT 1
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maNL' => $maNL]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $pendingTotal = (int)$row['pendingExportCount'] + (int)$row['pendingImportCount'];
            $row['hasTransactions']    = ((int)$row['transactionCount'] > 0);
            $row['pendingOrdersCount'] = $pendingTotal;
            $row['hasPendingOrders']   = ($pendingTotal > 0);
            $row['nhietDoTieuChuan']   = ($row['nhietDoTieuChuan'] !== null) ? (float)$row['nhietDoTieuChuan'] : null;
            $row['doAmTieuChuan']      = ($row['doAmTieuChuan'] !== null) ? (float)$row['doAmTieuChuan'] : null;
            $row['dinhMucToiThieu']    = (float)$row['dinhMucToiThieu'];
            $row['soLuongTon']         = (float)$row['soLuongTon'];
        }

        return $row;
    }

    /**
     * Thống kê tổng quan danh mục nguyên liệu từ MySQL
     */
    public function getKpiStats() {
        $sql = "
            SELECT
                COUNT(*) AS totalCount,
                SUM(CASE WHEN trangThai = 'Hoạt động' THEN 1 ELSE 0 END) AS activeCount,
                SUM(CASE WHEN trangThai = 'Ngừng sử dụng' THEN 1 ELSE 0 END) AS inactiveCount,
                SUM(CASE WHEN trangThai = 'Hoạt động' AND soLuongTon < dinhMucToiThieu THEN 1 ELSE 0 END) AS belowMinCount,
                COALESCE(SUM(soLuongTon), 0) AS totalStockUnits
            FROM nguyenlieu
        ";
        $stmt = $this->conn->query($sql);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'totalCount'      => (int)($stats['totalCount'] ?? 0),
            'activeCount'     => (int)($stats['activeCount'] ?? 0),
            'inactiveCount'   => (int)($stats['inactiveCount'] ?? 0),
            'belowMinCount'   => (int)($stats['belowMinCount'] ?? 0),
            'totalStockUnits' => (float)($stats['totalStockUnits'] ?? 0)
        ];
    }

    /**
     * Tự động sinh mã nguyên liệu kế tiếp (VD: NL016)
     */
    public function generateNextMaNL() {
        $sql = "SELECT MAX(CAST(SUBSTRING(maNL, 3) AS UNSIGNED)) FROM nguyenlieu WHERE maNL REGEXP '^NL[0-9]+$'";
        $maxNum = (int)$this->conn->query($sql)->fetchColumn();
        $nextNum = $maxNum + 1;
        $candidate = 'NL' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
        while ($this->checkMaNLExists($candidate)) {
            $nextNum++;
            $candidate = 'NL' . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
        }
        return $candidate;
    }

    /**
     * Kiểm tra mã nguyên liệu tồn tại
     */
    public function checkMaNLExists($maNL) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM nguyenlieu WHERE maNL = :maNL");
        $stmt->execute([':maNL' => $maNL]);
        return ($stmt->fetchColumn() > 0);
    }

    /**
     * Kiểm tra trùng tên nguyên liệu (không phân biệt hoa thường)
     */
    public function checkTenNLExists($tenNL, $excludeMaNL = null) {
        $sql = "SELECT COUNT(*) FROM nguyenlieu WHERE LOWER(tenNL) = LOWER(:tenNL)";
        $params = [':tenNL' => trim($tenNL)];
        if (!empty($excludeMaNL)) {
            $sql .= " AND maNL != :excludeMaNL";
            $params[':excludeMaNL'] = $excludeMaNL;
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return ($stmt->fetchColumn() > 0);
    }

    /**
     * Thêm mới nguyên liệu vào CSDL MySQL
     */
    public function insertNguyenLieu($data) {
        $sql = "
            INSERT INTO nguyenlieu (
                maNL,
                tenNL,
                donViTinh,
                loaiKhoBaoQuan,
                nhietDoTieuChuan,
                doAmTieuChuan,
                dinhMucToiThieu,
                trangThai,
                soLuongTon
            ) VALUES (
                :maNL,
                :tenNL,
                :donViTinh,
                :loaiKhoBaoQuan,
                :nhietDoTieuChuan,
                :doAmTieuChuan,
                :dinhMucToiThieu,
                'Hoạt động',
                0.00
            )
        ";

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':maNL'             => $data['maNL'],
            ':tenNL'            => $data['tenNL'],
            ':donViTinh'        => $data['donViTinh'],
            ':loaiKhoBaoQuan'   => $data['loaiKhoBaoQuan'],
            ':nhietDoTieuChuan' => $data['nhietDoTieuChuan'],
            ':doAmTieuChuan'    => $data['doAmTieuChuan'],
            ':dinhMucToiThieu'  => round((float)$data['dinhMucToiThieu'], 2)
        ]);
    }

    /**
     * Cập nhật thông tin nguyên liệu
     * Nếu đã phát sinh giao dịch/lô -> khóa cố định ĐVT (giữ nguyên ĐVT cũ)
     */
    public function updateNguyenLieu($data) {
        $existing = $this->getNguyenLieuByMa($data['maNL']);
        if (!$existing) {
            throw new Exception("Nguyên liệu '{$data['maNL']}' không tồn tại trong hệ thống!");
        }

        $donViTinh = $existing['hasTransactions'] ? $existing['donViTinh'] : $data['donViTinh'];

        $sql = "
            UPDATE nguyenlieu SET
                tenNL            = :tenNL,
                donViTinh        = :donViTinh,
                loaiKhoBaoQuan   = :loaiKhoBaoQuan,
                nhietDoTieuChuan = :nhietDoTieuChuan,
                doAmTieuChuan    = :doAmTieuChuan,
                dinhMucToiThieu  = :dinhMucToiThieu
            WHERE maNL = :maNL
        ";

        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':tenNL'            => $data['tenNL'],
            ':donViTinh'        => $donViTinh,
            ':loaiKhoBaoQuan'   => $data['loaiKhoBaoQuan'],
            ':nhietDoTieuChuan' => $data['nhietDoTieuChuan'],
            ':doAmTieuChuan'    => $data['doAmTieuChuan'],
            ':dinhMucToiThieu'  => round((float)$data['dinhMucToiThieu'], 2),
            ':maNL'             => $data['maNL']
        ]);
    }

    /**
     * Kiểm tra điều kiện chuyển sang Ngừng sử dụng:
     * 1. Tồn kho hiện tại phải = 0
     * 2. Không còn phiếu yêu cầu nhập/xuất đang chờ xử lý
     */
    public function checkCanDeactivate($maNL) {
        $nl = $this->getNguyenLieuByMa($maNL);
        if (!$nl) {
            throw new Exception("Nguyên liệu '{$maNL}' không tồn tại trong hệ thống!");
        }

        if ($nl['soLuongTon'] > 0) {
            $formattedTon = number_format($nl['soLuongTon'], 0, ',', '.');
            throw new Exception("Nguyên liệu '{$nl['tenNL']}' vẫn còn tồn kho ({$formattedTon} {$nl['donViTinh']}). Không thể chuyển sang Ngừng sử dụng!");
        }

        if ($nl['hasPendingOrders']) {
            throw new Exception("Nguyên liệu '{$nl['tenNL']}' vẫn còn {$nl['pendingOrdersCount']} phiếu yêu cầu nhập/xuất đang chờ xử lý. Không thể ngừng sử dụng!");
        }

        return true;
    }

    /**
     * Chuyển trạng thái sang 'Ngừng sử dụng' (đúng ràng buộc chk_nl_tt)
     */
    public function deactivateNguyenLieu($maNL) {
        $this->checkCanDeactivate($maNL);

        $stmt = $this->conn->prepare("UPDATE nguyenlieu SET trangThai = 'Ngừng sử dụng' WHERE maNL = :maNL");
        return $stmt->execute([':maNL' => $maNL]);
    }

    /**
     * Kích hoạt lại nguyên liệu sang 'Hoạt động'
     */
    public function reactivateNguyenLieu($maNL) {
        if (!$this->checkMaNLExists($maNL)) {
            throw new Exception("Nguyên liệu '{$maNL}' không tồn tại trong hệ thống!");
        }

        $stmt = $this->conn->prepare("UPDATE nguyenlieu SET trangThai = 'Hoạt động' WHERE maNL = :maNL");
        return $stmt->execute([':maNL' => $maNL]);
    }

    /**
     * Lấy phân bổ tồn kho theo từng Lô NL & Vị trí kệ (sắp xếp FEFO - HSD gần nhất trước)
     */
    public function getInventoryBreakdownMap() {
        $sql = "
            SELECT
                lnl.maNL,
                lnl.maLoNL,
                lnl.ngaySanXuat,
                lnl.hanSuDung,
                DATEDIFF(lnl.hanSuDung, CURDATE()) AS soNgayConLai,
                COALESCE(ncc.tenNCC, '—') AS tenNCC,
                k.maKho,
                k.tenKho,
                k.loaiKho,
                k.dieuKienBaoQuan,
                vt.maViTri,
                vt.day,
                vt.ke,
                vt.tang,
                tk.slTon,
                tk.soLuongTamGiu,
                tk.trangThai AS trangThaiTon
            FROM tonkho tk
            INNER JOIN longuyenlieu lnl ON tk.maLoNL = lnl.maLoNL
            INNER JOIN vitrikho vt      ON tk.maViTri = vt.maViTri
            INNER JOIN kho k            ON vt.maKho = k.maKho
            LEFT JOIN nhacungcap ncc    ON lnl.maNCC = ncc.maNCC
            WHERE tk.maLoNL IS NOT NULL
              AND tk.slTon > 0
            ORDER BY lnl.hanSuDung ASC, k.maKho ASC, tk.maViTri ASC
        ";
        $stmt = $this->conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $row) {
            $maNL = $row['maNL'];
            if (!isset($map[$maNL])) {
                $map[$maNL] = [];
            }
            $map[$maNL][] = $row;
        }
        return $map;
    }
}