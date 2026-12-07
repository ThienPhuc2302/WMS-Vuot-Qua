<?php
/**
 * =========================================================================
 * MODEL: mPhieuPheDuyet
 * Chức năng: Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Use Case: UC 5.4 - Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * CSDL: quanlykho_vuotqua (bienbanxulychenhlech, chitietxulychenhlech, denghitieuhuy, bienbanxulyhanghong, chitietxulyhanghong, phieupheduyet, tonkho)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mPhieuPheDuyet {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua!");
        }
    }

    public function isLockedForDecision($status) {
        $st = trim((string)$status);
        return $st !== 'Chờ duyệt';
    }

    /**
     * Lấy danh sách tổng hợp hồ sơ chờ phê duyệt & lịch sử phê duyệt (Chênh lệch, Đề nghị tiêu hủy, Hàng hỏng)
     */
    public function getDanhSachPhieu($filters = []) {
        $list = [];

        // 1. Biên bản xử lý chênh lệch sau kiểm kê
        $sqlXL = "
            SELECT
                xl.maBienBanXuLy AS maHoSo,
                'CHENH_LECH' AS loaiKey,
                'XLCL' AS subLoaiKey,
                'Biên bản xử lý chênh lệch' AS loaiPhieu,
                xl.maBienBan AS maThamChieu,
                xl.ngayXuLy AS ngayLap,
                COALESCE(nv.hoTen, xl.nguoiLap) AS nguoiLap,
                xl.nguyenNhan,
                xl.phuongAnXuLy,
                xl.trangThai,
                xl.lanTrinh,
                k.maKho,
                k.tenKho,
                GROUP_CONCAT(DISTINCT COALESCE(tk.maLoTP, tk.maLoNL) ORDER BY tk.maTonKho SEPARATOR ', ') AS maLo,
                GROUP_CONCAT(DISTINCT tk.maViTri ORDER BY tk.maViTri SEPARATOR ', ') AS maViTri,
                COALESCE(SUM(ctx.soLuongTheoHeThong), 0) AS soLuongTheoSoSach,
                COALESCE(SUM(ctx.soLuongThucTe), 0) AS soLuongThucTe,
                COALESCE(SUM(ctx.soLuongChenhLech), 0) AS soLuongChenhLech,
                0 AS soLuongHong,
                CASE
                    WHEN xl.trangThai = 'Từ chối' THEN (
                        SELECT ppd.lyDoTuChoi
                        FROM phieupheduyet ppd
                        WHERE ppd.maBienBanXuLy = xl.maBienBanXuLy
                          AND ppd.ketQua = 'Từ chối'
                        ORDER BY ppd.ngayPheDuyet DESC, ppd.maPheDuyet DESC
                        LIMIT 1
                    )
                    ELSE NULL
                END AS lyDoTuChoi
            FROM bienbanxulychenhlech xl
            INNER JOIN bienbankiemke bb ON xl.maBienBan = bb.maBienBan
            LEFT JOIN kho k ON bb.maKho = k.maKho
            LEFT JOIN nhanvien nv ON xl.nguoiLap = nv.maNV
            LEFT JOIN chitietxulychenhlech ctx ON xl.maBienBanXuLy = ctx.maBienBanXuLy
            LEFT JOIN tonkho tk ON ctx.maTonKho = tk.maTonKho
            WHERE xl.trangThai IN ('Chờ duyệt', 'Đã duyệt', 'Từ chối')
            GROUP BY xl.maBienBanXuLy, xl.maBienBan, xl.ngayXuLy, nv.hoTen, xl.nguoiLap,
                     xl.nguyenNhan, xl.phuongAnXuLy, xl.trangThai, xl.lanTrinh, k.maKho, k.tenKho
        ";
        $rowsXL = $this->conn->query($sqlXL)->fetchAll(PDO::FETCH_ASSOC);

        // Nạp chi tiết từng dòng của các biên bản xử lý chênh lệch
        $chiTietXLMap = $this->getChiTietXuLyChenhLechMap();
        foreach ($rowsXL as $r) {
            $r['chiTietItems'] = $chiTietXLMap[$r['maHoSo']] ?? [];
            $list[] = $r;
        }

        // 2. Đề nghị tiêu hủy
        $sqlTH = "
            SELECT
                dth.maDeNghi AS maHoSo,
                'TIEU_HUY' AS loaiKey,
                'TIEU_HUY' AS subLoaiKey,
                'Đề nghị tiêu hủy' AS loaiPhieu,
                COALESCE(dth.maBienBanXuLy, dth.maTonKho) AS maThamChieu,
                dth.ngayDeNghi AS ngayLap,
                COALESCE(nv.hoTen, dth.nguoiDeNghi) AS nguoiLap,
                dth.lyDo AS nguyenNhan,
                'Tiêu hủy lô hàng hư hỏng / hết hạn' AS phuongAnXuLy,
                CASE
                    WHEN dth.trangThai = 'Đã tiêu hủy' THEN 'Đã duyệt'
                    ELSE dth.trangThai
                END AS trangThai,
                COALESCE(dth.lanTrinh, 1) AS lanTrinh,
                k.maKho,
                k.tenKho,
                COALESCE(tk.maLoTP, tk.maLoNL, '') AS maLo,
                tk.maViTri,
                COALESCE(tk.slTon, 0) AS soLuongTheoSoSach,
                GREATEST(0, COALESCE(tk.slTon, 0) - dth.soLuong) AS soLuongThucTe,
                -dth.soLuong AS soLuongChenhLech,
                dth.soLuong AS soLuongHong,
                COALESCE(tp.tenTP, nl.tenNL, '') AS tenHang,
                COALESCE(tp.donViTinh, nl.donViTinh, '') AS donViTinh,
                dth.minhChung,
                CASE
                    WHEN dth.trangThai = 'Từ chối' THEN (
                        SELECT ppd.lyDoTuChoi
                        FROM phieupheduyet ppd
                        WHERE ppd.maDeNghi = dth.maDeNghi
                          AND ppd.ketQua = 'Từ chối'
                        ORDER BY ppd.ngayPheDuyet DESC, ppd.maPheDuyet DESC
                        LIMIT 1
                    )
                    ELSE NULL
                END AS lyDoTuChoi
            FROM denghitieuhuy dth
            INNER JOIN tonkho tk ON dth.maTonKho = tk.maTonKho
            INNER JOIN vitrikho v ON tk.maViTri = v.maViTri
            INNER JOIN kho k ON v.maKho = k.maKho
            LEFT JOIN nhanvien nv ON dth.nguoiDeNghi = nv.maNV
            LEFT JOIN lothanhpham ltp ON tk.maLoTP = ltp.maLoTP
            LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
            LEFT JOIN longuyenlieu lnl ON tk.maLoNL = lnl.maLoNL
            LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
            WHERE dth.trangThai IN ('Chờ duyệt', 'Đã duyệt', 'Từ chối', 'Đã tiêu hủy')
        ";
        $rowsTH = $this->conn->query($sqlTH)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rowsTH as $r) {
            $r['chiTietItems'] = [[
                'maLo'               => $r['maLo'],
                'tenHang'            => $r['tenHang'],
                'donViTinh'          => $r['donViTinh'],
                'maViTri'            => $r['maViTri'],
                'soLuongTheoHeThong' => (float)$r['soLuongTheoSoSach'],
                'soLuongThucTe'      => (float)$r['soLuongThucTe'],
                'soLuongChenhLech'   => (float)$r['soLuongChenhLech'],
                'ghiChu'             => $r['nguyenNhan']
            ]];
            $list[] = $r;
        }

        // 3. Biên bản xử lý hàng hỏng (nếu có)
        $sqlHH = "
            SELECT
                bbhh.maBienBan AS maHoSo,
                'CHENH_LECH' AS loaiKey,
                'HANG_HONG' AS subLoaiKey,
                'Biên bản xử lý hàng hỏng' AS loaiPhieu,
                COALESCE(bbhh.maPXK, '') AS maThamChieu,
                bbhh.ngayLap,
                COALESCE(nv.hoTen, bbhh.nguoiLap) AS nguoiLap,
                bbhh.lyDo AS nguyenNhan,
                bbhh.phuongAnXuLy,
                bbhh.trangThai,
                1 AS lanTrinh,
                MAX(k.maKho) AS maKho,
                MAX(k.tenKho) AS tenKho,
                GROUP_CONCAT(DISTINCT COALESCE(cthh.maLoTP, cthh.maLoNL) SEPARATOR ', ') AS maLo,
                GROUP_CONCAT(DISTINCT cthh.maViTri SEPARATOR ', ') AS maViTri,
                bbhh.soLuongXuLy AS soLuongTheoSoSach,
                0 AS soLuongThucTe,
                -bbhh.soLuongXuLy AS soLuongChenhLech,
                bbhh.soLuongXuLy AS soLuongHong,
                CASE
                    WHEN bbhh.trangThai = 'Từ chối' THEN (
                        SELECT ppd.lyDoTuChoi
                        FROM phieupheduyet ppd
                        WHERE ppd.maBienBanHangHong = bbhh.maBienBan
                          AND ppd.ketQua = 'Từ chối'
                        ORDER BY ppd.ngayPheDuyet DESC, ppd.maPheDuyet DESC
                        LIMIT 1
                    )
                    ELSE NULL
                END AS lyDoTuChoi
            FROM bienbanxulyhanghong bbhh
            LEFT JOIN nhanvien nv ON bbhh.nguoiLap = nv.maNV
            LEFT JOIN chitietxulyhanghong cthh ON bbhh.maBienBan = cthh.maBienBan
            LEFT JOIN vitrikho v ON cthh.maViTri = v.maViTri
            LEFT JOIN kho k ON v.maKho = k.maKho
            WHERE bbhh.trangThai IN ('Chờ duyệt', 'Đã duyệt', 'Từ chối')
            GROUP BY bbhh.maBienBan, bbhh.maPXK, bbhh.ngayLap, nv.hoTen, bbhh.nguoiLap,
                     bbhh.soLuongXuLy, bbhh.lyDo, bbhh.phuongAnXuLy, bbhh.trangThai
        ";
        $rowsHH = $this->conn->query($sqlHH)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rowsHH as $r) {
            $r['chiTietItems'] = [];
            $list[] = $r;
        }

        // Lọc theo tham số nếu có
        if (!empty($filters['loaiPhieu']) && $filters['loaiPhieu'] !== 'ALL') {
            $fLoai = strtoupper(trim((string)$filters['loaiPhieu']));
            $list = array_values(array_filter($list, function ($item) use ($fLoai) {
                return ($item['loaiKey'] ?? '') === $fLoai;
            }));
        }

        if (!empty($filters['trangThai']) && $filters['trangThai'] !== 'ALL') {
            $fTT = trim((string)$filters['trangThai']);
            $list = array_values(array_filter($list, function ($item) use ($fTT) {
                return ($item['trangThai'] ?? '') === $fTT;
            }));
        }

        // Sắp xếp ưu tiên: Chờ duyệt lên đầu, sau đó mới nhất trước
        usort($list, function ($a, $b) {
            $pa = (($a['trangThai'] ?? '') === 'Chờ duyệt') ? 0 : 1;
            $pb = (($b['trangThai'] ?? '') === 'Chờ duyệt') ? 0 : 1;
            if ($pa !== $pb) {
                return $pa <=> $pb;
            }
            return strcmp((string)($b['ngayLap'] ?? ''), (string)($a['ngayLap'] ?? ''));
        });

        return $list;
    }

    private function getChiTietXuLyChenhLechMap() {
        $sql = "
            SELECT
                ctx.maBienBanXuLy,
                ctx.maChiTiet,
                ctx.maTonKho,
                COALESCE(tk.maLoTP, tk.maLoNL, '') AS maLo,
                tk.maViTri,
                COALESCE(tp.tenTP, nl.tenNL, '') AS tenHang,
                COALESCE(tp.donViTinh, nl.donViTinh, '') AS donViTinh,
                ctx.soLuongTheoHeThong,
                ctx.soLuongThucTe,
                ctx.soLuongChenhLech,
                ctx.ghiChu
            FROM chitietxulychenhlech ctx
            INNER JOIN tonkho tk ON ctx.maTonKho = tk.maTonKho
            LEFT JOIN lothanhpham ltp ON tk.maLoTP = ltp.maLoTP
            LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
            LEFT JOIN longuyenlieu lnl ON tk.maLoNL = lnl.maLoNL
            LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
            ORDER BY ctx.maChiTiet ASC
        ";
        $rows = $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($rows as $r) {
            $map[$r['maBienBanXuLy']][] = $r;
        }
        return $map;
    }

    /**
     * Phê duyệt hồ sơ (UC 5.4)
     */
    public function pheDuyetPhieu($maHoSo, $loaiHint = '', $nguoiDuyet = '') {
        $maHoSo = trim((string)$maHoSo);
        $nguoiDuyet = trim((string)$nguoiDuyet);

        if ($maHoSo === '') {
            throw new Exception("Thiếu mã hồ sơ cần phê duyệt.");
        }
        if ($nguoiDuyet === '') {
            throw new Exception("Lỗi xác thực: Không xác định được mã Ban Giám đốc phê duyệt!");
        }

        $record = $this->findHoSoRecord($maHoSo, $loaiHint);
        if (!$record) {
            throw new Exception("Không tìm thấy hồ sơ '{$maHoSo}' trong hệ thống.");
        }
        if ($this->isLockedForDecision($record['trangThai'])) {
            throw new Exception("Hồ sơ '{$maHoSo}' đã ở trạng thái '{$record['trangThai']}' và đã khóa thao tác phê duyệt.");
        }

        try {
            $this->conn->beginTransaction();

            $source = $record['source'];
            $maPheDuyet = 'PD' . date('ymdHis') . random_int(10, 99);

            if ($source === 'XLCL') {
                // Khóa bản ghi xử lý chênh lệch để tránh duyệt trùng đồng thời
                $stmtLockXL = $this->conn->prepare("
                    SELECT trangThai, maBienBan, lanTrinh
                    FROM bienbanxulychenhlech
                    WHERE maBienBanXuLy = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $stmtLockXL->execute([$maHoSo]);
                $lockedXL = $stmtLockXL->fetch(PDO::FETCH_ASSOC);
                if (!$lockedXL) {
                    throw new Exception("Không tìm thấy hồ sơ '{$maHoSo}' trong hệ thống.");
                }
                if ($this->isLockedForDecision($lockedXL['trangThai'])) {
                    throw new Exception("Hồ sơ '{$maHoSo}' đã ở trạng thái '{$lockedXL['trangThai']}' và đã khóa thao tác phê duyệt.");
                }

                // 1. Cập nhật biên bản xử lý chênh lệch -> Đã duyệt
                $stmtUpdXL = $this->conn->prepare("
                    UPDATE bienbanxulychenhlech
                    SET trangThai = 'Đã duyệt'
                    WHERE maBienBanXuLy = ?
                ");
                $stmtUpdXL->execute([$maHoSo]);

                // 2. Cập nhật biên bản kiểm kê gốc -> Đã duyệt
                if (!empty($lockedXL['maBienBan'])) {
                    $stmtUpdBB = $this->conn->prepare("
                        UPDATE bienbankiemke
                        SET trangThai = 'Đã duyệt'
                        WHERE maBienBan = ?
                    ");
                    $stmtUpdBB->execute([$lockedXL['maBienBan']]);
                }

                // 3. Cập nhật tồn kho sổ sách theo số lượng thực tế kiểm kê & đồng bộ lô, mặt hàng, kho, vị trí
                $this->capNhatTonKhoTheoXuLyChenhLech($maHoSo);

                // 4. Ghi lịch sử vào bảng phieupheduyet
                $stmtPD = $this->conn->prepare("
                    INSERT INTO phieupheduyet (
                        maPheDuyet, loaiPheDuyet, maBienBanXuLy, lanTrinh,
                        ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                    ) VALUES (?, 'Xử lý chênh lệch', ?, ?, NOW(), ?, 'Đồng ý', NULL)
                ");
                $stmtPD->execute([$maPheDuyet, $maHoSo, (int)($lockedXL['lanTrinh'] ?? 1), $nguoiDuyet]);

                $this->conn->commit();
                return [
                    'success'    => true,
                    'message'    => 'Phê duyệt thành công và đã cập nhật tồn kho sổ sách',
                    'maHoSo'     => $maHoSo,
                    'trangThai'  => 'Đã duyệt',
                    'maPheDuyet' => $maPheDuyet
                ];
            }

            if ($source === 'TIEU_HUY') {
                $stmtLockTH = $this->conn->prepare("
                    SELECT trangThai, COALESCE(lanTrinh, 1) AS lanTrinh, maBienBanXuLy
                    FROM denghitieuhuy
                    WHERE maDeNghi = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $stmtLockTH->execute([$maHoSo]);
                $lockedTH = $stmtLockTH->fetch(PDO::FETCH_ASSOC);
                if (!$lockedTH) {
                    throw new Exception("Không tìm thấy hồ sơ '{$maHoSo}' trong hệ thống.");
                }
                if ($this->isLockedForDecision($lockedTH['trangThai'])) {
                    throw new Exception("Hồ sơ '{$maHoSo}' đã ở trạng thái '{$lockedTH['trangThai']}' và đã khóa thao tác phê duyệt.");
                }

                // Cập nhật đề nghị tiêu hủy -> Đã duyệt (giữ nguyên khóa lô hàng chờ xuất tiêu hủy)
                $stmtUpdTH = $this->conn->prepare("
                    UPDATE denghitieuhuy
                    SET trangThai = 'Đã duyệt'
                    WHERE maDeNghi = ?
                ");
                $stmtUpdTH->execute([$maHoSo]);

                // Đồng bộ biên bản xử lý hàng hỏng liên kết (nếu có) sang 'Đã duyệt'
                $maBBLinked = (strpos($maHoSo, 'DNTH_') === 0)
                    ? ('BBHH_' . substr($maHoSo, 5))
                    : trim((string)($lockedTH['maBienBanXuLy'] ?? ''));
                if ($maBBLinked !== '') {
                    $this->conn->prepare("
                        UPDATE bienbanxulyhanghong
                        SET trangThai = 'Đã duyệt'
                        WHERE maBienBan = ? AND trangThai = 'Chờ duyệt'
                    ")->execute([$maBBLinked]);
                }

                $stmtPD = $this->conn->prepare("
                    INSERT INTO phieupheduyet (
                        maPheDuyet, loaiPheDuyet, maDeNghi, lanTrinh,
                        ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                    ) VALUES (?, 'Đề nghị tiêu hủy', ?, ?, NOW(), ?, 'Đồng ý', NULL)
                ");
                $stmtPD->execute([$maPheDuyet, $maHoSo, (int)$lockedTH['lanTrinh'], $nguoiDuyet]);

                $this->conn->commit();
                return [
                    'success'    => true,
                    'message'    => 'Phê duyệt đề nghị tiêu hủy thành công',
                    'maHoSo'     => $maHoSo,
                    'trangThai'  => 'Đã duyệt',
                    'maPheDuyet' => $maPheDuyet
                ];
            }

            // HANG_HONG
            $stmtLockHH = $this->conn->prepare("
                SELECT trangThai
                FROM bienbanxulyhanghong
                WHERE maBienBan = ?
                LIMIT 1
                FOR UPDATE
            ");
            $stmtLockHH->execute([$maHoSo]);
            $lockedStatusHH = $stmtLockHH->fetchColumn();
            if ($lockedStatusHH === false) {
                throw new Exception("Không tìm thấy hồ sơ '{$maHoSo}' trong hệ thống.");
            }
            if ($this->isLockedForDecision($lockedStatusHH)) {
                throw new Exception("Hồ sơ '{$maHoSo}' đã ở trạng thái '{$lockedStatusHH}' và đã khóa thao tác phê duyệt.");
            }

            $stmtUpdHH = $this->conn->prepare("
                UPDATE bienbanxulyhanghong
                SET trangThai = 'Đã duyệt'
                WHERE maBienBan = ?
            ");
            $stmtUpdHH->execute([$maHoSo]);

            $stmtPD = $this->conn->prepare("
                INSERT INTO phieupheduyet (
                    maPheDuyet, loaiPheDuyet, maBienBanHangHong, lanTrinh,
                    ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                ) VALUES (?, 'Xử lý hàng hỏng', ?, 1, NOW(), ?, 'Đồng ý', NULL)
            ");
            $stmtPD->execute([$maPheDuyet, $maHoSo, $nguoiDuyet]);

            $this->conn->commit();
            return [
                'success'    => true,
                'message'    => 'Phê duyệt biên bản xử lý hàng hỏng thành công',
                'maHoSo'     => $maHoSo,
                'trangThai'  => 'Đã duyệt',
                'maPheDuyet' => $maPheDuyet
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception($e->getMessage());
        }
    }

    /**
     * Từ chối hồ sơ (UC 5.4 - Alternative flow 5.1)
     */
    public function tuChoiPhieu($maHoSo, $lyDoTuChoi, $loaiHint = '', $nguoiDuyet = '') {
        $maHoSo = trim((string)$maHoSo);
        $lyDoTuChoi = trim((string)$lyDoTuChoi);
        $nguoiDuyet = trim((string)$nguoiDuyet);

        if ($maHoSo === '') {
            throw new Exception("Thiếu mã hồ sơ cần từ chối.");
        }
        if ($lyDoTuChoi === '') {
            throw new Exception("Vui lòng nhập lý do từ chối.");
        }
        if ($nguoiDuyet === '') {
            throw new Exception("Lỗi xác thực: Không xác định được mã Ban Giám đốc phê duyệt!");
        }

        $record = $this->findHoSoRecord($maHoSo, $loaiHint);
        if (!$record) {
            throw new Exception("Không tìm thấy hồ sơ '{$maHoSo}' trong hệ thống.");
        }
        if ($this->isLockedForDecision($record['trangThai'])) {
            throw new Exception("Hồ sơ '{$maHoSo}' đã ở trạng thái '{$record['trangThai']}' và đã khóa thao tác.");
        }

        try {
            $this->conn->beginTransaction();

            $source = $record['source'];
            $maPheDuyet = 'PD' . date('ymdHis') . random_int(10, 99);

            if ($source === 'XLCL') {
                $this->conn->prepare("UPDATE bienbanxulychenhlech SET trangThai = 'Từ chối' WHERE maBienBanXuLy = ?")
                    ->execute([$maHoSo]);

                $this->conn->prepare("
                    INSERT INTO phieupheduyet (
                        maPheDuyet, loaiPheDuyet, maBienBanXuLy, lanTrinh,
                        ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                    ) VALUES (?, 'Xử lý chênh lệch', ?, ?, NOW(), ?, 'Từ chối', ?)
                ")->execute([$maPheDuyet, $maHoSo, (int)($record['lanTrinh'] ?? 1), $nguoiDuyet, $lyDoTuChoi]);
            } elseif ($source === 'TIEU_HUY') {
                $stmtLockTH = $this->conn->prepare("
                    SELECT trangThai, maTonKho, soLuong, COALESCE(lanTrinh, 1) AS lanTrinh, maBienBanXuLy
                    FROM denghitieuhuy
                    WHERE maDeNghi = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $stmtLockTH->execute([$maHoSo]);
                $lockedTH = $stmtLockTH->fetch(PDO::FETCH_ASSOC);
                if (!$lockedTH) {
                    throw new Exception("Không tìm thấy hồ sơ '{$maHoSo}' trong hệ thống.");
                }
                if ($this->isLockedForDecision($lockedTH['trangThai'])) {
                    throw new Exception("Hồ sơ '{$maHoSo}' đã ở trạng thái '{$lockedTH['trangThai']}' và đã khóa thao tác.");
                }

                $this->conn->prepare("UPDATE denghitieuhuy SET trangThai = 'Từ chối' WHERE maDeNghi = ?")
                    ->execute([$maHoSo]);

                // Đồng bộ biên bản xử lý hàng hỏng liên kết (nếu có) về 'Từ chối'
                $maBBLinked = (strpos($maHoSo, 'DNTH_') === 0)
                    ? ('BBHH_' . substr($maHoSo, 5))
                    : trim((string)($lockedTH['maBienBanXuLy'] ?? ''));
                if ($maBBLinked !== '') {
                    $this->conn->prepare("
                        UPDATE bienbanxulyhanghong
                        SET trangThai = 'Từ chối'
                        WHERE maBienBan = ? AND trangThai = 'Chờ duyệt'
                    ")->execute([$maBBLinked]);
                }

                // Giải phóng lượng hàng đã khóa trên tonkho của đề nghị tiêu hủy bị bác bỏ (có FOR UPDATE)
                $maTonKho = trim((string)($lockedTH['maTonKho'] ?? ''));
                $soLuongHuy = max(0.0, (float)($lockedTH['soLuong'] ?? 0));
                if ($maTonKho !== '' && $soLuongHuy > 0) {
                    $stmtTK = $this->conn->prepare("
                        SELECT slTon, COALESCE(soLuongTamGiu, 0) AS soLuongTamGiu
                        FROM tonkho
                        WHERE maTonKho = ?
                        LIMIT 1
                        FOR UPDATE
                    ");
                    $stmtTK->execute([$maTonKho]);
                    $tkRow = $stmtTK->fetch(PDO::FETCH_ASSOC);
                    if ($tkRow !== false) {
                        $slTonCur = round((float)$tkRow['slTon'], 2);
                        $newTamGiu = max(0.0, round((float)$tkRow['soLuongTamGiu'] - $soLuongHuy, 2));

                        $stmtOtherTH = $this->conn->prepare("
                            SELECT COUNT(*) FROM denghitieuhuy
                            WHERE maTonKho = ? AND maDeNghi <> ? AND trangThai IN ('Nháp', 'Chờ duyệt', 'Đã duyệt')
                        ");
                        $stmtOtherTH->execute([$maTonKho, $maHoSo]);
                        $hasOtherPendingTH = ((int)$stmtOtherTH->fetchColumn() > 0);

                        if ($newTamGiu <= 0) {
                            $newTrangThaiTK = 'Khả dụng';
                        } elseif ($hasOtherPendingTH && $slTonCur > 0 && $newTamGiu + 0.0001 >= $slTonCur) {
                            $newTrangThaiTK = 'Chờ hủy';
                        } else {
                            $newTrangThaiTK = 'Đang giữ';
                        }

                        $this->conn->prepare("
                            UPDATE tonkho
                            SET soLuongTamGiu = ?, trangThai = ?, ngayCapNhat = NOW()
                            WHERE maTonKho = ?
                        ")->execute([$newTamGiu, $newTrangThaiTK, $maTonKho]);
                    }
                }

                $this->conn->prepare("
                    INSERT INTO phieupheduyet (
                        maPheDuyet, loaiPheDuyet, maDeNghi, lanTrinh,
                        ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                    ) VALUES (?, 'Đề nghị tiêu hủy', ?, ?, NOW(), ?, 'Từ chối', ?)
                ")->execute([$maPheDuyet, $maHoSo, (int)$lockedTH['lanTrinh'], $nguoiDuyet, $lyDoTuChoi]);
            } else {
                $this->conn->prepare("UPDATE bienbanxulyhanghong SET trangThai = 'Từ chối' WHERE maBienBan = ?")
                    ->execute([$maHoSo]);

                $this->conn->prepare("
                    INSERT INTO phieupheduyet (
                        maPheDuyet, loaiPheDuyet, maBienBanHangHong, lanTrinh,
                        ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                    ) VALUES (?, 'Xử lý hàng hỏng', ?, 1, NOW(), ?, 'Từ chối', ?)
                ")->execute([$maPheDuyet, $maHoSo, $nguoiDuyet, $lyDoTuChoi]);
            }

            $this->conn->commit();
            $msg = ($source === 'TIEU_HUY')
                ? 'Đã từ chối đề nghị tiêu hủy và giải phóng khóa tồn kho để Quản lý kho xử lý theo phương án khác.'
                : 'Đã từ chối hồ sơ và gửi thông báo đến Quản lý kho để điều chỉnh';
            return [
                'success'    => true,
                'message'    => $msg,
                'maHoSo'     => $maHoSo,
                'trangThai'  => 'Từ chối',
                'maPheDuyet' => $maPheDuyet
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception($e->getMessage());
        }
    }

    private function findHoSoRecord($maHoSo, $loaiHint = '') {
        $hint = strtoupper(trim((string)$loaiHint));

        if ($hint !== 'TIEU_HUY') {
            $stmtXL = $this->conn->prepare("SELECT *, 'XLCL' AS source FROM bienbanxulychenhlech WHERE maBienBanXuLy = ? LIMIT 1");
            $stmtXL->execute([$maHoSo]);
            $row = $stmtXL->fetch(PDO::FETCH_ASSOC);
            if ($row) return $row;

            $stmtHH = $this->conn->prepare("SELECT *, 'HANG_HONG' AS source FROM bienbanxulyhanghong WHERE maBienBan = ? LIMIT 1");
            $stmtHH->execute([$maHoSo]);
            $row = $stmtHH->fetch(PDO::FETCH_ASSOC);
            if ($row) return $row;
        }

        $stmtTH = $this->conn->prepare("SELECT *, 'TIEU_HUY' AS source FROM denghitieuhuy WHERE maDeNghi = ? LIMIT 1");
        $stmtTH->execute([$maHoSo]);
        $row = $stmtTH->fetch(PDO::FETCH_ASSOC);
        if ($row) return $row;

        return null;
    }

    /**
     * Cập nhật tồn kho sổ sách (tonkho.slTon) theo soLuongThucTe đã duyệt
     * và đồng bộ delta +/- sang longuyenlieu/lothanhpham, nguyenlieu/thanhpham,
     * kho.sucChuaHienTai và vitrikho.trangThaiSuDung trong cùng Transaction.
     */
    private function capNhatTonKhoTheoXuLyChenhLech($maBienBanXuLy) {
        $stmt = $this->conn->prepare("
            SELECT maChiTiet, maTonKho, soLuongTheoHeThong, soLuongThucTe
            FROM chitietxulychenhlech
            WHERE maBienBanXuLy = ?
            ORDER BY maChiTiet ASC
        ");
        $stmt->execute([$maBienBanXuLy]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($items)) {
            return;
        }

        $stmtLockTK = $this->conn->prepare("
            SELECT
                tk.maTonKho,
                tk.maLoNL,
                tk.maLoTP,
                tk.maViTri,
                tk.slTon,
                vk.maKho,
                vk.sucChuaKhaDung,
                lnl.maNL,
                ltp.maTP
            FROM tonkho tk
            INNER JOIN vitrikho vk ON tk.maViTri = vk.maViTri
            LEFT JOIN longuyenlieu lnl ON tk.maLoNL = lnl.maLoNL
            LEFT JOIN lothanhpham ltp ON tk.maLoTP = ltp.maLoTP
            WHERE tk.maTonKho = :maTonKho
            LIMIT 1
            FOR UPDATE
        ");

        $stmtUpdTK = $this->conn->prepare("
            UPDATE tonkho
            SET slTon = :slTon, ngayCapNhat = NOW()
            WHERE maTonKho = :maTonKho
        ");

        $deltaLoNL = [];
        $deltaLoTP = [];
        $deltaNL = [];
        $deltaTP = [];
        $deltaKho = [];
        $affectedViTri = [];

        foreach ($items as $it) {
            $maTonKho = trim((string)($it['maTonKho'] ?? ''));
            if ($maTonKho === '') {
                throw new Exception("Thiếu mã tồn kho trong chi tiết xử lý chênh lệch '{$maBienBanXuLy}'.");
            }

            $rawThucTe = $it['soLuongThucTe'] ?? null;
            if ($rawThucTe === null || !is_numeric($rawThucTe) || (float)$rawThucTe < 0) {
                throw new Exception("Số lượng thực tế không hợp lệ tại bản ghi tồn kho '{$maTonKho}'.");
            }

            $stmtLockTK->execute([':maTonKho' => $maTonKho]);
            $tk = $stmtLockTK->fetch(PDO::FETCH_ASSOC);
            if (!$tk) {
                throw new Exception("Không tìm thấy bản ghi tồn kho '{$maTonKho}' để đồng bộ sau kiểm kê.");
            }

            $oldSlTon = round((float)$tk['slTon'], 2);
            $newSlTon = round((float)$rawThucTe, 2);
            $delta    = round($newSlTon - $oldSlTon, 2);

            $stmtUpdTK->execute([
                ':slTon'    => $newSlTon,
                ':maTonKho' => $maTonKho
            ]);

            $affectedViTri[$tk['maViTri']] = (float)$tk['sucChuaKhaDung'];

            if (abs($delta) >= 0.0001) {
                if (!empty($tk['maLoNL']) && empty($tk['maLoTP'])) {
                    if (empty($tk['maNL'])) {
                        throw new Exception("Không tìm thấy mã nguyên liệu cho lô '{$tk['maLoNL']}'.");
                    }
                    $deltaLoNL[$tk['maLoNL']] = round(($deltaLoNL[$tk['maLoNL']] ?? 0.0) + $delta, 2);
                    $deltaNL[$tk['maNL']]     = round(($deltaNL[$tk['maNL']] ?? 0.0) + $delta, 2);
                } elseif (!empty($tk['maLoTP']) && empty($tk['maLoNL'])) {
                    if (empty($tk['maTP'])) {
                        throw new Exception("Không tìm thấy mã thành phẩm cho lô '{$tk['maLoTP']}'.");
                    }
                    $deltaLoTP[$tk['maLoTP']] = round(($deltaLoTP[$tk['maLoTP']] ?? 0.0) + $delta, 2);
                    $deltaTP[$tk['maTP']]     = round(($deltaTP[$tk['maTP']] ?? 0.0) + $delta, 2);
                } else {
                    throw new Exception("Bản ghi tồn kho '{$maTonKho}' không liên kết lô nguyên liệu hoặc thành phẩm hợp lệ.");
                }

                $deltaKho[$tk['maKho']] = round(($deltaKho[$tk['maKho']] ?? 0.0) + $delta, 2);
            }
        }

        if (!empty($deltaLoNL)) {
            $stmtUpdLoNL = $this->conn->prepare("
                UPDATE longuyenlieu
                SET soLuongTon = GREATEST(0, ROUND(soLuongTon + :delta, 2))
                WHERE maLoNL = :maLoNL
            ");
            foreach ($deltaLoNL as $maLoNL => $d) {
                if (abs($d) < 0.0001) {
                    continue;
                }
                $stmtUpdLoNL->execute([':delta' => $d, ':maLoNL' => $maLoNL]);
            }
        }

        if (!empty($deltaLoTP)) {
            $stmtUpdLoTP = $this->conn->prepare("
                UPDATE lothanhpham
                SET soLuongTon = GREATEST(0, ROUND(soLuongTon + :delta, 2))
                WHERE maLoTP = :maLoTP
            ");
            foreach ($deltaLoTP as $maLoTP => $d) {
                if (abs($d) < 0.0001) {
                    continue;
                }
                $stmtUpdLoTP->execute([':delta' => $d, ':maLoTP' => $maLoTP]);
            }
        }

        if (!empty($deltaNL)) {
            $stmtUpdNL = $this->conn->prepare("
                UPDATE nguyenlieu
                SET soLuongTon = GREATEST(0, ROUND(soLuongTon + :delta, 2))
                WHERE maNL = :maNL
            ");
            foreach ($deltaNL as $maNL => $d) {
                if (abs($d) < 0.0001) {
                    continue;
                }
                $stmtUpdNL->execute([':delta' => $d, ':maNL' => $maNL]);
            }
        }

        if (!empty($deltaTP)) {
            $stmtUpdTP = $this->conn->prepare("
                UPDATE thanhpham
                SET soLuongTon = GREATEST(0, ROUND(soLuongTon + :delta, 2))
                WHERE maTP = :maTP
            ");
            foreach ($deltaTP as $maTP => $d) {
                if (abs($d) < 0.0001) {
                    continue;
                }
                $stmtUpdTP->execute([':delta' => $d, ':maTP' => $maTP]);
            }
        }

        if (!empty($deltaKho)) {
            $stmtUpdKho = $this->conn->prepare("
                UPDATE kho
                SET sucChuaHienTai = GREATEST(0, ROUND(sucChuaHienTai + :delta))
                WHERE maKho = :maKho
            ");
            foreach ($deltaKho as $maKho => $d) {
                if (abs($d) < 0.0001) {
                    continue;
                }
                $stmtUpdKho->execute([':delta' => $d, ':maKho' => $maKho]);
            }
        }

        if (!empty($affectedViTri)) {
            $stmtSumVT = $this->conn->prepare("
                SELECT COALESCE(SUM(slTon), 0)
                FROM tonkho
                WHERE maViTri = :maViTri
            ");
            $stmtUpdVT = $this->conn->prepare("
                UPDATE vitrikho
                SET trangThaiSuDung = :trangThaiSuDung
                WHERE maViTri = :maViTri
            ");
            foreach ($affectedViTri as $maViTri => $sucChuaKe) {
                $stmtSumVT->execute([':maViTri' => $maViTri]);
                $tongTonKe = round((float)$stmtSumVT->fetchColumn(), 2);

                if ($tongTonKe <= 0) {
                    $trangThaiKe = 'Trống';
                } elseif ($tongTonKe >= round((float)$sucChuaKe, 2)) {
                    $trangThaiKe = 'Đầy';
                } else {
                    $trangThaiKe = 'Đang chứa';
                }

                $stmtUpdVT->execute([
                    ':trangThaiSuDung' => $trangThaiKe,
                    ':maViTri'         => $maViTri
                ]);
            }
        }
    }
}
