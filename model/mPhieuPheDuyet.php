<?php
/**
 * =========================================================================
 * MODEL: mPhieuPheDuyet
 * Chức năng: Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Use Case: UC 5.4 - Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Phụ trách: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC
 * =========================================================================
 */
class mPhieuPheDuyet {
    private $conn;
    private $tableCache = [];
    private $columnCache = [];
    private $columnMetaCache = [];

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    private function hasTable($tableName) {
        if (array_key_exists($tableName, $this->tableCache)) {
            return $this->tableCache[$tableName];
        }
        try {
            $stmt = $this->conn->prepare("
                SELECT COUNT(*)
                FROM INFORMATION_SCHEMA.TABLES
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = :tableName
            ");
            $stmt->execute([':tableName' => $tableName]);
            $exists = ((int)$stmt->fetchColumn()) > 0;
            $this->tableCache[$tableName] = $exists;
            return $exists;
        } catch (Throwable $e) {
            $this->tableCache[$tableName] = false;
            return false;
        }
    }

    private function getTableColumns($tableName) {
        if (array_key_exists($tableName, $this->columnCache)) {
            return $this->columnCache[$tableName];
        }
        if (!$this->hasTable($tableName)) {
            $this->columnCache[$tableName] = [];
            return [];
        }
        try {
            $stmt =$this->conn->prepare("
                SELECT COLUMN_NAME, EXTRA, COLUMN_KEY
                FROM INFORMATION_SCHEMA.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND TABLE_NAME = :tableName
            ");
            $stmt->execute([':tableName' =>$tableName]);
            $rows =$stmt->fetchAll(PDO::FETCH_ASSOC);
            $cols = [];$meta = [];
            foreach ($rows as$r) {
                $cName =$r['COLUMN_NAME'];
                $cols[] =$cName;
                $meta[strtolower($cName)] =$r;
            }
            $this->columnCache[$tableName] =$cols;
            $this->columnMetaCache[$tableName] =$meta;
            return $cols;
        } catch (Throwable $e) {
            $this->columnCache[$tableName] = [];
            $this->columnMetaCache[$tableName] = [];
            return [];
        }
    }

    private function isAutoIncrementColumn($tableName,$colName) {
        if (!$colName) return false;
        $this->getTableColumns($tableName);
        $meta =$this->columnMetaCache[$tableName][strtolower($colName)] ?? null;
        if (!$meta) return false;
        return stripos((string)($meta['EXTRA'] ?? ''), 'auto_increment') !== false;
    }

    private function pickColumn($tableName, $candidates) {$cols = $this->getTableColumns($tableName);
        if (empty($cols)) {
            return null;
        }$lowerMap = [];
        foreach ($cols as $c) {$lowerMap[strtolower($c)] =$c;
        }
        foreach ($candidates as$cand) {
            $key = strtolower($cand);
            if (isset($lowerMap[$key])) {
                return $lowerMap[$key];
            }
        }
        return null;
    }

    private function normalizeStatus($status) {
        $s = mb_strtolower(trim((string)$status), 'UTF-8');
        $s = str_replace(['_', '-'], ' ',$s);
        return preg_replace('/\s+/u', ' ', $s);
    }

    private function isApprovedStatus($status) {$norm = $this->normalizeStatus($status);
        return in_array($norm, [
            'đã duyệt',
            'da duyet',
            'daduyet',
            'đồng ý',
            'dong y',
            'approved',
            'approve'
        ], true);
    }

    private function isRejectedStatus($status) {$norm = $this->normalizeStatus($status);
        return in_array($norm, [
            'bị từ chối',
            'bi tu choi',
            'bituchoi',
            'từ chối',
            'tu choi',
            'tuchoi',
            'rejected',
            'reject'
        ], true);
    }

    private function isPendingStatus($status) {$norm = $this->normalizeStatus($status);
        return in_array($norm, ['chờ duyệt', 'cho duyet', 'choduyet', 'pending'], true);
    }

    private function isAllowedDirectorStatus($status) {
        return $this->isPendingStatus($status) || $this->isApprovedStatus($status) || $this->isRejectedStatus($status);
    }

    /**
     * Tìm mã nhân viên hợp lệ trong bảng nhanvien để thỏa mãn FK
     */
    private function resolveNguoiPheDuyet($nguoiDuyet = '') {
        if (!$this->hasTable('nhanvien')) {
            return trim((string)$nguoiDuyet) ?: 'NV001';
        }

        $colMaNV = $this->pickColumn('nhanvien', ['maNV', 'maNhanVien', 'id']);
        $colTenNV = $this->pickColumn('nhanvien', ['hoTen', 'tenNV', 'tenNhanVien']);
        if (!$colMaNV) {
            return trim((string)$nguoiDuyet) ?: 'NV001';
        }

        $candidate = trim((string)$nguoiDuyet);
        if ($candidate !== '') {
            $stmt = $this->conn->prepare("SELECT `{$colMaNV}` FROM `nhanvien` WHERE `{$colMaNV}` = :val LIMIT 1");
            $stmt->execute([':val' => $candidate]);
            $found = $stmt->fetchColumn();
            if ($found) {
                return (string)$found;
            }

            if ($colTenNV) {
                $stmtName = $this->conn->prepare("SELECT `{$colMaNV}` FROM `nhanvien` WHERE `{$colTenNV}` = :ten LIMIT 1");
                $stmtName->execute([':ten' => $candidate]);
                $foundByName = $stmtName->fetchColumn();
                if ($foundByName) {
                    return (string)$foundByName;
                }
            }
        }

        $stmtDefault = $this->conn->query("SELECT `{$colMaNV}` FROM `nhanvien` ORDER BY `{$colMaNV}` ASC LIMIT 1");
        $defaultMaNV = $stmtDefault ? $stmtDefault->fetchColumn() : false;
        return $defaultMaNV ? (string)$defaultMaNV : ($candidate ?: 'NV001');
    }

    public function isLockedForDecision($status) {
        return $this->isApprovedStatus($status) || $this->isRejectedStatus($status);
    }

    private function findChenhLechTable() {
        $candidates = [
            'bienbansulychenhlech',
            'bienbanxulichenhlech',
            'bienbanxulychenhlech',
            'bienban_xuly_chenhlech',
            'xulychenhlech',
            'bienbankiemke'
        ];
        foreach ($candidates as $tbl) {
            if ($this->hasTable($tbl)) {
                return $tbl;
            }
        }
        return null;
    }

    private function findHangHongTable() {
        $candidates = [
            'bienbanxulyhanghong',
            'bienbansulyhanghong',
            'bienban_xuly_hang_hong',
            'xulyhanghong',
            'hanghong'
        ];
        foreach ($candidates as $tbl) {
            if ($this->hasTable($tbl)) {
                return $tbl;
            }
        }
        return null;
    }

    private function findTieuHuyTable() {
        $candidates = [
            'denghitieuhuy',
            'de_nghi_tieu_huy',
            'phieutieuhuy',
            'tieuhuy'
        ];
        foreach ($candidates as $tbl) {
            if ($this->hasTable($tbl)) {
                return $tbl;
            }
        }
        return null;
    }

    private function getStatusCandidates($tableName, $decisionType) {
        if ($decisionType === 'APPROVE') {
            return ['Đã duyệt', 'DaDuyet', 'da_duyet', 'DA_DUYET', 'Đồng ý', 'Duyet'];
        }
        return ['Từ chối', 'Bị từ chối', 'TuChoi', 'BiTuChoi', 'tu_choi', 'bi_tu_choi', 'TU_CHOI', 'BI_TU_CHOI'];
    }

    private function updateHoSoStatusWithConstraint($tbl, $colId, $colStatus, $maHoSo, $decisionType, $colReason, $lyDoTuChoi, $colNguoiDuyet, $nguoiDuyet, $colNgayDuyet) {
        $statusCandidates = $this->getStatusCandidates($tbl, $decisionType);
        $lastErr = null;

        foreach ($statusCandidates as $stVal) {
            try {
                $setParts = ["`{$colStatus}` = :trangThai"];
                $params = [
                    ':trangThai' => $stVal,
                    ':id' => $maHoSo
                ];

                if ($decisionType === 'REJECT' && $colReason) {
                    $setParts[] = "`{$colReason}` = :lyDoTuChoi";
                    $params[':lyDoTuChoi'] = $lyDoTuChoi;
                }
                if ($colNguoiDuyet && $nguoiDuyet !== '') {
                    $setParts[] = "`{$colNguoiDuyet}` = :nguoiDuyet";
                    $params[':nguoiDuyet'] = $nguoiDuyet;
                }
                if ($colNgayDuyet) {
                    $setParts[] = "`{$colNgayDuyet}` = NOW()";
                }

                $sql = "UPDATE `{$tbl}` SET " . implode(', ', $setParts) . " WHERE `{$colId}` = :id";
                $stmt = $this->conn->prepare($sql);
                $stmt->execute($params);
                return $stVal;
            } catch (Throwable $e) {
                $lastErr = $e;
                $msg = $e->getMessage();
                if (stripos($msg, '4025') !== false || stripos($msg, 'CONSTRAINT') !== false || stripos($msg, 'chk_') !== false) {
                    continue;
                }
                throw $e;
            }
        }

        if ($lastErr) {
            throw $lastErr;
        }
        throw new Exception("Không thể cập nhật trạng thái hồ sơ.");
    }

    /**
     * Tính thống kê trên các hồ sơ hợp lệ (Chờ duyệt, Đã duyệt, Từ chối)
     */
    public function getThongKePhieu() {
        $all = $this->getDanhSachPhieu(['loaiPhieu' => 'ALL', 'trangThai' => 'ALL']);
        $stats = [
            'tongHoSo' => count($all),
            'dangChoDuyet' => 0,
            'bienBanChenhLech' => 0,
            'bienBanHangHong' => 0,
            'deNghiTieuHuy' => 0,
            'daDuyetTuChoi' => 0
        ];

        foreach ($all as $row) {
            $st = $row['trangThai'] ?? '';
            if (!$this->isAllowedDirectorStatus($st)) {
                continue;
            }
            $loaiKey = $row['loaiKey'] ?? '';

            if ($loaiKey === 'CHENH_LECH') {
                $stats['bienBanChenhLech']++;
            } elseif ($loaiKey === 'HANG_HONG') {
                $stats['bienBanHangHong']++;
            } elseif ($loaiKey === 'TIEU_HUY') {
                $stats['deNghiTieuHuy']++;
            }

            if ($this->isPendingStatus($st)) {
                $stats['dangChoDuyet']++;
            } elseif ($this->isApprovedStatus($st) || $this->isRejectedStatus($st)) {
                $stats['daDuyetTuChoi']++;
            }
        }

        return $stats;
    }

    /**
     * Lấy danh sách tổng hợp Biên bản xử lý chênh lệch, Biên bản xử lý hàng hỏng & Đề nghị tiêu hủy
     * Chỉ lấy các bản ghi có trạng thái thuộc nhóm Chờ duyệt / Đã duyệt / Từ chối.
     */
    public function getDanhSachPhieu($filters = []) {
        try {
            $loaiFilter = strtoupper(trim((string)($filters['loaiPhieu'] ?? 'ALL')));
            $ttFilter = strtoupper(trim((string)($filters['trangThai'] ?? 'ALL')));
            $keyword = $this->normalizeStatus($filters['keyword'] ?? '');

            $list = [];

            if ($loaiFilter === '' || $loaiFilter === 'ALL' || in_array($loaiFilter, ['CHENH_LECH', 'BBCL'], true)) {
                $list = array_merge($list, $this->fetchBienBanChenhLech());
            }

            if ($loaiFilter === '' || $loaiFilter === 'ALL' || in_array($loaiFilter, ['HANG_HONG', 'BBHH'], true)) {
                $list = array_merge($list, $this->fetchBienBanHangHong());
            }

            if ($loaiFilter === '' || $loaiFilter === 'ALL' || in_array($loaiFilter, ['TIEU_HUY', 'DNTH'], true)) {
                $list = array_merge($list, $this->fetchDeNghiTieuHuy());
            }

            // Loại bỏ mọi trạng thái ngoài 3 trạng thái của Ban giám đốc (vd: Nháp)
            $list = array_values(array_filter($list, function ($row) {
                return $this->isAllowedDirectorStatus($row['trangThai'] ?? '');
            }));

            if ($ttFilter !== '' && $ttFilter !== 'ALL') {
                $list = array_values(array_filter($list, function ($row) use ($ttFilter) {
                    $st = $row['trangThai'] ?? '';
                    if ($ttFilter === 'CHO_DUYET') {
                        return $this->isPendingStatus($st);
                    }
                    if ($ttFilter === 'DA_DUYET') {
                        return $this->isApprovedStatus($st);
                    }
                    if ($ttFilter === 'BI_TU_CHOI' || $ttFilter === 'TU_CHOI') {
                        return $this->isRejectedStatus($st);
                    }
                    if ($ttFilter === 'DA_XU_LY') {
                        return $this->isApprovedStatus($st) || $this->isRejectedStatus($st);
                    }
                    return $this->normalizeStatus($st) === $this->normalizeStatus($ttFilter);
                }));
            }

            if ($keyword !== '') {
                $list = array_values(array_filter($list, function ($row) use ($keyword) {
                    $text = $this->normalizeStatus(implode(' ', [
                        $row['maHoSo'] ?? '',
                        $row['loaiPhieu'] ?? '',
                        $row['maLo'] ?? '',
                        $row['maLoNL'] ?? '',
                        $row['maLoTP'] ?? '',
                        $row['maViTri'] ?? '',
                        $row['nguyenNhan'] ?? '',
                        $row['phuongAnXuLy'] ?? '',
                        $row['lyDoTieuHuy'] ?? '',
                        $row['trangThai'] ?? ''
                    ]));
                    return mb_strpos($text, $keyword, 0, 'UTF-8') !== false;
                }));
            }

            usort($list, function ($a, $b) {
                $aPending = $this->isPendingStatus($a['trangThai'] ?? '') ? 0 : 1;
                $bPending = $this->isPendingStatus($b['trangThai'] ?? '') ? 0 : 1;
                if ($aPending !== $bPending) {
                    return $aPending <=> $bPending;
                }
                return strcmp((string)($b['maHoSo'] ?? ''), (string)($a['maHoSo'] ?? ''));
            });

            return $list;
        } catch (Throwable $e) {
            throw new Exception("Lỗi lấy danh sách phiếu phê duyệt: " . $e->getMessage());
        }
    }

    private function fetchBienBanChenhLech() {
        $tbl = $this->findChenhLechTable();
        if (!$tbl) {
            return [];
        }

        $colId = $this->pickColumn($tbl, ['maBienBanXuLy', 'maBienBan', 'maXuLy', 'maPhieu', 'id']);
        $colLoNL = $this->pickColumn($tbl, ['maLoNL', 'maLoNguyenLieu', 'loNL']);
        $colLoTP = $this->pickColumn($tbl, ['maLoTP', 'maLoThanhPham', 'loTP']);
        $colLo = $this->pickColumn($tbl, ['maLo', 'loHang']);
        $colViTri = $this->pickColumn($tbl, ['maViTri', 'viTri']);
        $colNgay = $this->pickColumn($tbl, ['ngayXuLy', 'ngayLap', 'ngayTao', 'createdAt', 'ngayKiemKe']);
        $colNguyenNhan = $this->pickColumn($tbl, ['nguyenNhan', 'ghiChu', 'moTa']);
        $colPhuongAn = $this->pickColumn($tbl, ['phuongAnXuLy', 'phuongAnDeXuat', 'huongXuLy', 'deXuatXuLy']);
        $colSys = $this->pickColumn($tbl, ['soLuongHeThong', 'soLuongTheoSoSach', 'tonSoSach', 'slHeThong']);
        $colAct = $this->pickColumn($tbl, ['soLuongThucTe', 'tonThucTe', 'slThucTe']);
        $colDiff = $this->pickColumn($tbl, ['soLuongChenhLech', 'chenhLech', 'slChenhLech']);
        $colStatus = $this->pickColumn($tbl, ['trangThai', 'trangThaiDuyet', 'tinhTrang']);
        $colReason = $this->pickColumn($tbl, ['lyDoTuChoi', 'lyDo', 'ghiChuDuyet']);

        if (!$colId) {
            return [];
        }

        $stmt = $this->conn->query("SELECT * FROM `{$tbl}`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];

        foreach ($rows as $r) {
            $maHS = trim((string)($r[$colId] ?? ''));
            if ($maHS === '') continue;

            $trangThai = $colStatus ? trim((string)($r[$colStatus] ?? '')) : '';
            if (!$this->isAllowedDirectorStatus($trangThai)) continue;

            $maLoNL = $colLoNL ? trim((string)($r[$colLoNL] ?? '')) : '';
            $maLoTP = $colLoTP ? trim((string)($r[$colLoTP] ?? '')) : '';
            $maLo = $colLo ? trim((string)($r[$colLo] ?? '')) : ($maLoNL ?: $maLoTP);
            $maVT = $colViTri ? trim((string)($r[$colViTri] ?? '')) : '';
            $ngay = $colNgay ? trim((string)($r[$colNgay] ?? '')) : '';
            $nguyenNhan = $colNguyenNhan ? (string)($r[$colNguyenNhan] ?? '') : '';
            $phuongAn = $colPhuongAn ? (string)($r[$colPhuongAn] ?? '') : '';
            $sysQty = $colSys ? (float)($r[$colSys] ?? 0) : 0;
            $actQty = $colAct ? (float)($r[$colAct] ?? 0) : 0;
            $diffQty = ($colDiff && $r[$colDiff] !== null && $r[$colDiff] !== '')
                ? (float)$r[$colDiff]
                : ($actQty - $sysQty);
            $lyDoTuChoi = $colReason ? (string)($r[$colReason] ?? '') : '';

            $result[] = [
                'maHoSo' => $maHS,
                'loaiPhieu' => 'Biên bản xử lý chênh lệch',
                'loaiKey' => 'CHENH_LECH',
                'bangNguon' => $tbl,
                'maLo' => $maLo,
                'maLoNL' => $maLoNL,
                'maLoTP' => $maLoTP,
                'maViTri' => $maVT,
                'ngayXuLy' => $ngay,
                'nguyenNhan' => $nguyenNhan,
                'phuongAnXuLy' => $phuongAn,
                'soLuongHeThong' => $sysQty,
                'soLuongThucTe' => $actQty,
                'soLuongChenhLech' => $diffQty,
                'trangThai' => $trangThai,
                'lyDoTuChoi' => $lyDoTuChoi,
                'daKhoaXuLy' => $this->isLockedForDecision($trangThai)
            ];
        }

        return $result;
    }

    private function fetchBienBanHangHong() {
        $tbl = $this->findHangHongTable();
        if (!$tbl) {
            return [];
        }

        $colId = $this->pickColumn($tbl, ['maBienBan', 'maBienBanXuLy', 'maXuLy', 'maPhieu', 'id']);
        $colLoNL = $this->pickColumn($tbl, ['maLoNL', 'maLoNguyenLieu', 'loNL']);
        $colLoTP = $this->pickColumn($tbl, ['maLoTP', 'maLoThanhPham', 'loTP']);
        $colLo = $this->pickColumn($tbl, ['maLo', 'loHang']);
        $colViTri = $this->pickColumn($tbl, ['maViTri', 'viTri']);
        $colNgay = $this->pickColumn($tbl, ['ngayLap', 'ngayXuLy', 'ngayTao', 'createdAt']);
        $colQty = $this->pickColumn($tbl, ['soLuongXuLy', 'soLuongHong', 'soLuong', 'slHong']);
        $colLyDo = $this->pickColumn($tbl, ['lyDo', 'nguyenNhan', 'moTa', 'ghiChu']);
        $colPhuongAn = $this->pickColumn($tbl, ['phuongAnXuLy', 'phuongAnDeXuat', 'huongXuLy']);
        $colStatus = $this->pickColumn($tbl, ['trangThai', 'trangThaiDuyet', 'tinhTrang']);
        $colReason = $this->pickColumn($tbl, ['lyDoTuChoi', 'ghiChuDuyet']);

        if (!$colId) {
            return [];
        }

        $stmt = $this->conn->query("SELECT * FROM `{$tbl}`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];

        foreach ($rows as $r) {
            $maHS = trim((string)($r[$colId] ?? ''));
            if ($maHS === '') continue;

            $trangThai = $colStatus ? trim((string)($r[$colStatus] ?? '')) : '';
            if (!$this->isAllowedDirectorStatus($trangThai)) continue;

            $maLoNL = $colLoNL ? trim((string)($r[$colLoNL] ?? '')) : '';
            $maLoTP = $colLoTP ? trim((string)($r[$colLoTP] ?? '')) : '';
            $maLo = $colLo ? trim((string)($r[$colLo] ?? '')) : ($maLoNL ?: $maLoTP);
            $maVT = $colViTri ? trim((string)($r[$colViTri] ?? '')) : '';
            $ngay = $colNgay ? trim((string)($r[$colNgay] ?? '')) : '';
            $slHong = $colQty ? (float)($r[$colQty] ?? 0) : 0;
            $lyDo = $colLyDo ? (string)($r[$colLyDo] ?? '') : '';
            $phuongAn = $colPhuongAn ? (string)($r[$colPhuongAn] ?? '') : '';
            $lyDoTuChoi = $colReason ? (string)($r[$colReason] ?? '') : '';

            $result[] = [
                'maHoSo' => $maHS,
                'loaiPhieu' => 'Biên bản xử lý hàng hỏng',
                'loaiKey' => 'HANG_HONG',
                'bangNguon' => $tbl,
                'maLo' => $maLo,
                'maLoNL' => $maLoNL,
                'maLoTP' => $maLoTP,
                'maViTri' => $maVT,
                'ngayLap' => $ngay,
                'ngayXuLy' => $ngay,
                'soLuongHong' => $slHong,
                'soLuongChenhLech' => $slHong,
                'nguyenNhan' => $lyDo,
                'lyDoTieuHuy' => $lyDo,
                'phuongAnXuLy' => $phuongAn,
                'trangThai' => $trangThai,
                'lyDoTuChoi' => $lyDoTuChoi,
                'daKhoaXuLy' => $this->isLockedForDecision($trangThai)
            ];
        }

        return $result;
    }

    private function fetchDeNghiTieuHuy() {
        $tbl = $this->findTieuHuyTable();
        if (!$tbl) {
            return [];
        }

        $colId = $this->pickColumn($tbl, ['maDeNghiTieuHuy', 'maDeNghi', 'maPhieuTieuHuy', 'maPhieu', 'id']);
        $colLoNL = $this->pickColumn($tbl, ['maLoNL', 'maLoNguyenLieu', 'loNL']);
        $colLoTP = $this->pickColumn($tbl, ['maLoTP', 'maLoThanhPham', 'loTP']);
        $colLo = $this->pickColumn($tbl, ['maLo', 'loHang']);
        $colViTri = $this->pickColumn($tbl, ['maViTri', 'viTri']);
        $colNgay = $this->pickColumn($tbl, ['ngayDeNghi', 'ngayTao', 'ngayLap', 'createdAt']);
        $colHong = $this->pickColumn($tbl, ['soLuongHong', 'soLuongTieuHuy', 'soLuong', 'slHong']);
        $colLyDo = $this->pickColumn($tbl, ['lyDoTieuHuy', 'lyDo', 'nguyenNhan', 'moTa']);
        $colStatus = $this->pickColumn($tbl, ['trangThai', 'trangThaiDuyet', 'tinhTrang']);
        $colReason = $this->pickColumn($tbl, ['lyDoTuChoi', 'ghiChuDuyet']);

        if (!$colId) {
            return [];
        }

        $stmt = $this->conn->query("SELECT * FROM `{$tbl}`");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $result = [];

        foreach ($rows as $r) {
            $maHS = trim((string)($r[$colId] ?? ''));
            if ($maHS === '') continue;

            $trangThai = $colStatus ? trim((string)($r[$colStatus] ?? '')) : '';
            if (!$this->isAllowedDirectorStatus($trangThai)) continue;

            $maLoNL = $colLoNL ? trim((string)($r[$colLoNL] ?? '')) : '';
            $maLoTP = $colLoTP ? trim((string)($r[$colLoTP] ?? '')) : '';
            $maLo = $colLo ? trim((string)($r[$colLo] ?? '')) : ($maLoNL ?: $maLoTP);
            $maVT = $colViTri ? trim((string)($r[$colViTri] ?? '')) : '';
            $ngay = $colNgay ? trim((string)($r[$colNgay] ?? '')) : '';
            $slHong = $colHong ? (float)($r[$colHong] ?? 0) : 0;
            $lyDo = $colLyDo ? (string)($r[$colLyDo] ?? '') : '';
            $lyDoTuChoi = $colReason ? (string)($r[$colReason] ?? '') : '';

            $result[] = [
                'maHoSo' => $maHS,
                'loaiPhieu' => 'Đề nghị tiêu hủy',
                'loaiKey' => 'TIEU_HUY',
                'bangNguon' => $tbl,
                'maLo' => $maLo,
                'maLoNL' => $maLoNL,
                'maLoTP' => $maLoTP,
                'maViTri' => $maVT,
                'ngayDeNghi' => $ngay,
                'soLuongHong' => $slHong,
                'lyDoTieuHuy' => $lyDo,
                'trangThai' => $trangThai,
                'lyDoTuChoi' => $lyDoTuChoi,
                'daKhoaXuLy' => $this->isLockedForDecision($trangThai)
            ];
        }

        return $result;
    }

    private function findPhieuById($maHoSo, $loaiHint = '') {
        $maHoSo = trim((string)$maHoSo);
        if ($maHoSo === '') {
            return null;
        }

        $all = $this->getDanhSachPhieu([
            'loaiPhieu' => $loaiHint ?: 'ALL',
            'trangThai' => 'ALL'
        ]);
        foreach ($all as $item) {
            if (strcasecmp((string)$item['maHoSo'], $maHoSo) === 0) {
                return $item;
            }
        }

        if ($loaiHint !== '' && strtoupper($loaiHint) !== 'ALL') {
            $fallback = $this->getDanhSachPhieu(['loaiPhieu' => 'ALL', 'trangThai' => 'ALL']);
            foreach ($fallback as $item) {
                if (strcasecmp((string)$item['maHoSo'], $maHoSo) === 0) {
                    return $item;
                }
            }
        }

        return null;
    }

    public function pheDuyetPhieu($maHoSo, $loaiHint = '', $nguoiDuyet = '') {
        try {
            $maHoSo = trim((string)$maHoSo);
            if ($maHoSo === '') {
                throw new Exception("Thiếu mã hồ sơ cần phê duyệt.");
            }

            $phieu = $this->findPhieuById($maHoSo, $loaiHint);
            if (!$phieu) {
                throw new Exception("Không tìm thấy hồ sơ cần phê duyệt.");
            }

            if ($this->isLockedForDecision($phieu['trangThai'] ?? '')) {
                throw new Exception("Hồ sơ đã ở trạng thái '" . ($phieu['trangThai'] ?? '') . "' và đã bị khóa thao tác phê duyệt.");
            }

            $maNV = $this->resolveNguoiPheDuyet($nguoiDuyet);
            $this->conn->beginTransaction();

            $tbl = $phieu['bangNguon'];
            $colId = $this->pickColumn($tbl, [
                'maBienBanXuLy', 'maBienBan', 'maDeNghiTieuHuy', 'maDeNghi', 'maXuLy', 'maPhieu', 'id'
            ]);
            $colStatus = $this->pickColumn($tbl, ['trangThai', 'trangThaiDuyet', 'tinhTrang']);
            $colNguoiDuyet = $this->pickColumn($tbl, ['nguoiPheDuyet', 'nguoiDuyet', 'maNguoiDuyet', 'maBanGiamDoc']);
            $colNgayDuyet = $this->pickColumn($tbl, ['ngayDuyet', 'thoiGianDuyet', 'updatedAt']);

            if (!$tbl || !$colId || !$colStatus) {
                throw new Exception("Không tìm thấy cột cập nhật trạng thái trong bảng {$tbl}.");
            }

            $savedStatus = $this->updateHoSoStatusWithConstraint(
                $tbl,
                $colId,
                $colStatus,
                $phieu['maHoSo'],
                'APPROVE',
                null,
                '',
                $colNguoiDuyet,
                $maNV,
                $colNgayDuyet
            );

            if (in_array($phieu['loaiKey'], ['CHENH_LECH', 'HANG_HONG'], true)) {
                $this->capNhatTonKhoChenhLech($phieu);
                $this->ghiLichSu($phieu, 'APPROVE', $savedStatus, $maNV, '');
                $this->conn->commit();

                return [
                    'success' => true,
                    'message' => 'Phê duyệt thành công và đã cập nhật tồn kho sổ sách',
                    'maHoSo' => $phieu['maHoSo'],
                    'trangThai' => $savedStatus,
                    'daKhoaXuLy' => true
                ];
            }

            $this->ghiLichSu($phieu, 'APPROVE', $savedStatus, $maNV, '');
            $this->conn->commit();

            return [
                'success' => true,
                'message' => 'Phê duyệt đề nghị tiêu hủy thành công',
                'maHoSo' => $phieu['maHoSo'],
                'trangThai' => $savedStatus,
                'daKhoaXuLy' => true
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception($e->getMessage());
        }
    }

    public function tuChoiPhieu($maHoSo, $lyDoTuChoi, $loaiHint = '', $nguoiDuyet = '') {
        try {
            $maHoSo = trim((string)$maHoSo);
            $lyDoTuChoi = trim((string)$lyDoTuChoi);

            if ($maHoSo === '') {
                throw new Exception("Thiếu mã hồ sơ cần từ chối.");
            }
            if ($lyDoTuChoi === '') {
                throw new Exception("Vui lòng nhập lý do từ chối.");
            }

            $phieu = $this->findPhieuById($maHoSo, $loaiHint);
            if (!$phieu) {
                throw new Exception("Không tìm thấy hồ sơ cần từ chối.");
            }

            if ($this->isLockedForDecision($phieu['trangThai'] ?? '')) {
                throw new Exception("Hồ sơ đã ở trạng thái '" . ($phieu['trangThai'] ?? '') . "' và đã bị khóa thao tác.");
            }

            $maNV = $this->resolveNguoiPheDuyet($nguoiDuyet);
            $this->conn->beginTransaction();

            $tbl = $phieu['bangNguon'];
            $colId = $this->pickColumn($tbl, [
                'maBienBanXuLy', 'maBienBan', 'maDeNghiTieuHuy', 'maDeNghi', 'maXuLy', 'maPhieu', 'id'
            ]);
            $colStatus = $this->pickColumn($tbl, ['trangThai', 'trangThaiDuyet', 'tinhTrang']);
            $colReason = $this->pickColumn($tbl, ['lyDoTuChoi', 'lyDo', 'ghiChuDuyet']);
            $colNguoiDuyet = $this->pickColumn($tbl, ['nguoiPheDuyet', 'nguoiDuyet', 'maNguoiDuyet', 'maBanGiamDoc']);
            $colNgayDuyet = $this->pickColumn($tbl, ['ngayDuyet', 'thoiGianDuyet', 'updatedAt']);

            if (!$tbl || !$colId || !$colStatus) {
                throw new Exception("Không tìm thấy cột cập nhật trạng thái trong bảng {$tbl}.");
            }

            $savedStatus = $this->updateHoSoStatusWithConstraint(
                $tbl,
                $colId,
                $colStatus,
                $phieu['maHoSo'],
                'REJECT',
                $colReason,
                $lyDoTuChoi,
                $colNguoiDuyet,
                $maNV,
                $colNgayDuyet
            );

            $this->ghiLichSu($phieu, 'REJECT', $savedStatus, $maNV, $lyDoTuChoi);
            $this->guiThongBaoQuanLyKho($phieu, $lyDoTuChoi);

            $this->conn->commit();

            return [
                'success' => true,
                'message' => 'Đã từ chối hồ sơ và gửi thông báo đến Quản lý kho',
                'maHoSo' => $phieu['maHoSo'],
                'trangThai' => $savedStatus,
                'daKhoaXuLy' => true
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception($e->getMessage());
        }
    }

    private function capNhatTonKhoChenhLech($phieu) {
        if (!$this->hasTable('tonkho')) {
            return;
        }

        $colQty = $this->pickColumn('tonkho', ['soLuongTon', 'soLuong', 'tonKho', 'soLuongTheoSoSach', 'soLuongThucTe']);
        $colViTri = $this->pickColumn('tonkho', ['maViTri', 'viTri']);
        $colLoNL = $this->pickColumn('tonkho', ['maLoNL', 'maLoNguyenLieu', 'loNL']);
        $colLoTP = $this->pickColumn('tonkho', ['maLoTP', 'maLoThanhPham', 'loTP']);
        $colLo = $this->pickColumn('tonkho', ['maLo', 'loHang']);

        if (!$colQty) {
            return;
        }

        $maViTri = trim((string)($phieu['maViTri'] ?? ''));
        $maLoNL = trim((string)($phieu['maLoNL'] ?? ''));
        $maLoTP = trim((string)($phieu['maLoTP'] ?? ''));
        $maLo = trim((string)($phieu['maLo'] ?? ''));

        $where = [];
        $params = [];

        if ($maViTri !== '' && $colViTri) {
            $where[] = "`{$colViTri}` = :maViTri";
            $params[':maViTri'] = $maViTri;
        }

        if ($maLoNL !== '' && $colLoNL) {
            $where[] = "`{$colLoNL}` = :maLoNL";
            $params[':maLoNL'] = $maLoNL;
        } elseif ($maLoTP !== '' && $colLoTP) {
            $where[] = "`{$colLoTP}` = :maLoTP";
            $params[':maLoTP'] = $maLoTP;
        } elseif ($maLo !== '' && $colLo) {
            $where[] = "`{$colLo}` = :maLo";
            $params[':maLo'] = $maLo;
        }

        if (empty($where)) {
            return;
        }

        $actQty = (float)($phieu['soLuongThucTe'] ?? 0);
        $sysQty = (float)($phieu['soLuongHeThong'] ?? 0);
        $diffQty = (float)($phieu['soLuongChenhLech'] ?? ($actQty - $sysQty));

        if ($actQty > 0 || ($sysQty === 0 && $diffQty === 0)) {
            $params[':qty'] = max(0, $actQty);
            $sql = "UPDATE `tonkho` SET `{$colQty}` = :qty WHERE " . implode(' AND ', $where);
        } else {
            $params[':diff'] = $diffQty;
            $sql = "UPDATE `tonkho` SET `{$colQty}` = GREATEST(0, COALESCE(`{$colQty}`, 0) + :diff) WHERE " . implode(' AND ', $where);
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
    }

    private function generateUniqueHistoryId($tbl, $colPk) {
        for ($i = 0; $i < 15; $i++) {
            $candidate = 'PD' . substr(date('ymdHis'), -6) . str_pad((string)random_int(0, 999), 3, '0', STR_PAD_LEFT);
            $stmt = $this->conn->prepare("SELECT COUNT(*) FROM `{$tbl}` WHERE `{$colPk}` = :id");
            $stmt->execute([':id' => $candidate]);
            if ((int)$stmt->fetchColumn() === 0) {
                return $candidate;
            }
        }
        return 'PD' . uniqid();
    }

    private function ghiLichSu($phieu, $decisionType, $trangThaiMoi, $maNV, $lyDo) {
        $candidates = ['phieupheduyet', 'lichsupheduyet', 'lich_su_phe_duyet', 'lichsuxuly'];
        foreach ($candidates as $tbl) {
            if (!$this->hasTable($tbl)) {
                continue;
            }

            $isTieuHuy = (($phieu['loaiKey'] ?? 'CHENH_LECH') === 'TIEU_HUY');
            $isHangHong = (($phieu['loaiKey'] ?? '') === 'HANG_HONG');

            $colPk = $this->pickColumn($tbl, ['maPhieuDuyet', 'maPhieuPheDuyet', 'maLichSu', 'id']);
            $colDeNghi = $this->pickColumn($tbl, ['maDeNghi', 'maDeNghiTieuHuy']);
            $colBienBan = $this->pickColumn($tbl, ['maBienBanXuLy', 'maBienBan', 'maXuLy']);
            $colHoSo = $this->pickColumn($tbl, ['maHoSo', 'maPhieu', 'maDoiTuong']);
            $colLoai = $this->pickColumn($tbl, ['loaiPheDuyet', 'loaiPhieu', 'loaiHoSo', 'loai']);
            $colKetQua = $this->pickColumn($tbl, ['ketQua']);
            $colLanTrinh = $this->pickColumn($tbl, ['lanTrinh']);
            $colTT = $this->pickColumn($tbl, ['trangThai', 'hanhDong']);
            $colLyDo = $this->pickColumn($tbl, ['lyDoTuChoi', 'lyDo', 'ghiChu']);
            $colNguoi = $this->pickColumn($tbl, ['nguoiPheDuyet', 'nguoiDuyet', 'maNguoiDuyet', 'nguoiThucHien']);
            $colNgay = $this->pickColumn($tbl, ['ngayDuyet', 'thoiGian', 'ngayTao', 'createdAt']);

            $cols = [];
            $vals = [];
            $params = [];

            if ($colPk && !$this->isAutoIncrementColumn($tbl, $colPk)) {
                $cols[] = "`{$colPk}`";
                $vals[] = ":maPhieuDuyet";
                $params[':maPhieuDuyet'] = $this->generateUniqueHistoryId($tbl, $colPk);
            }

            if ($isTieuHuy && $colDeNghi) {
                $cols[] = "`{$colDeNghi}`";
                $vals[] = ":maDeNghi";
                $params[':maDeNghi'] = $phieu['maHoSo'];
            } elseif (!$isTieuHuy && $colBienBan) {
                $cols[] = "`{$colBienBan}`";
                $vals[] = ":maBienBan";
                $params[':maBienBan'] = $phieu['maHoSo'];
            } elseif ($colHoSo) {
                $cols[] = "`{$colHoSo}`";
                $vals[] = ":maHoSo";
                $params[':maHoSo'] = $phieu['maHoSo'];
            }

            if ($colLoai) {
                $cols[] = "`{$colLoai}`";
                $vals[] = ":loaiPheDuyet";
                if ($isTieuHuy) {
                    $params[':loaiPheDuyet'] = 'Đề nghị tiêu hủy';
                } elseif ($isHangHong) {
                    $params[':loaiPheDuyet'] = 'Xử lý hàng hỏng';
                } else {
                    $params[':loaiPheDuyet'] = 'Xử lý chênh lệch';
                }
            }

            if ($colLanTrinh) {
                $cols[] = "`{$colLanTrinh}`";
                $vals[] = ":lanTrinh";
                $params[':lanTrinh'] = 1;
            }

            if ($colKetQua) {
                $cols[] = "`{$colKetQua}`";
                $vals[] = ":ketQua";
                $params[':ketQua'] = ($decisionType === 'APPROVE') ? 'Đồng ý' : 'Từ chối';
            }

            if ($colTT) {
                $cols[] = "`{$colTT}`";
                $vals[] = ":trangThai";
                $params[':trangThai'] = $trangThaiMoi;
            }

            if ($colLyDo) {
                $cols[] = "`{$colLyDo}`";
                $vals[] = ":lyDo";
                $params[':lyDo'] = $lyDo;
            }
            if ($colNguoi) {
                $cols[] = "`{$colNguoi}`";
                $vals[] = ":nguoiPheDuyet";
                $params[':nguoiPheDuyet'] = $maNV;
            }
            if ($colNgay) {
                $cols[] = "`{$colNgay}`";
                $vals[] = "NOW()";
            }

            if (empty($cols)) {
                continue;
            }

            try {
                $sql = "INSERT INTO `{$tbl}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
                $stmt = $this->conn->prepare($sql);
                $stmt->execute($params);
            } catch (Throwable $e) {
                // Tránh lỗi 1062 Duplicate entry trên bảng lịch sử làm chặn thao tác duyệt/từ chối chính
                if (stripos($e->getMessage(), '1062') !== false) {
                    break;
                }
                throw $e;
            }
            break;
        }
    }

    private function guiThongBaoQuanLyKho($phieu, $lyDoTuChoi) {
        $candidates = ['thongbao', 'thong_bao', 'notifications'];
        foreach ($candidates as $tbl) {
            if (!$this->hasTable($tbl)) {
                continue;
            }
            $colPk = $this->pickColumn($tbl, ['maThongBao', 'id']);
            $colRole = $this->pickColumn($tbl, ['maVaiTro', 'vaiTro', 'role', 'nguoiNhanRole', 'maNguoiNhan']);
            $colTitle = $this->pickColumn($tbl, ['tieuDe', 'title', 'loaiThongBao']);
            $colMsg = $this->pickColumn($tbl, ['noiDung', 'message', 'moTa']);
            $colRef = $this->pickColumn($tbl, ['maThamChieu', 'maHoSo', 'maLienKet']);
            $colDate = $this->pickColumn($tbl, ['ngayTao', 'thoiGian', 'createdAt']);

            if (!$colMsg) {
                continue;
            }

            $cols = [];
            $vals = [];
            $params = [];

            if ($colPk && !$this->isAutoIncrementColumn($tbl, $colPk)) {
                $cols[] = "`{$colPk}`";
                $vals[] = ":maThongBao";
                $params[':maThongBao'] = 'TB' . substr(date('ymdHis'), -6) . random_int(10, 99);
            }

            $cols[] = "`{$colMsg}`";
            $vals[] = ":noiDung";
            $params[':noiDung'] = "Hồ sơ {$phieu['maHoSo']} ({$phieu['loaiPhieu']}) bị Ban giám đốc từ chối. Lý do: {$lyDoTuChoi}";

            if ($colRole) {
                $cols[] = "`{$colRole}`";
                $vals[] = ":roleNhan";
                $params[':roleNhan'] = 'VT02';
            }
            if ($colTitle) {
                $cols[] = "`{$colTitle}`";
                $vals[] = ":tieuDe";
                $params[':tieuDe'] = 'Từ chối phê duyệt xử lý';
            }
            if ($colRef) {
                $cols[] = "`{$colRef}`";
                $vals[] = ":maThamChieu";
                $params[':maThamChieu'] = $phieu['maHoSo'];
            }
            if ($colDate) {
                $cols[] = "`{$colDate}`";
                $vals[] = "NOW()";
            }

            try {
                $sql = "INSERT INTO `{$tbl}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ")";
                $stmt = $this->conn->prepare($sql);
                $stmt->execute($params);
            } catch (Throwable $e) {
                if (stripos($e->getMessage(), '1062') !== false) {
                    break;
                }
                throw $e;
            }
            break;
        }
    }
}