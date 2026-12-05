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
                (
                    SELECT ppd.lyDoTuChoi
                    FROM phieupheduyet ppd
                    WHERE ppd.maBienBanXuLy = xl.maBienBanXuLy
                      AND ppd.ketQua = 'Từ chối'
                    ORDER BY ppd.ngayPheDuyet DESC
                    LIMIT 1
                ) AS lyDoTuChoi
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
                (
                    SELECT ppd.lyDoTuChoi
                    FROM phieupheduyet ppd
                    WHERE ppd.maDeNghi = dth.maDeNghi
                      AND ppd.ketQua = 'Từ chối'
                    ORDER BY ppd.ngayPheDuyet DESC
                    LIMIT 1
                ) AS lyDoTuChoi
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
                (
                    SELECT ppd.lyDoTuChoi
                    FROM phieupheduyet ppd
                    WHERE ppd.maBienBanHangHong = bbhh.maBienBan
                      AND ppd.ketQua = 'Từ chối'
                    ORDER BY ppd.ngayPheDuyet DESC
                    LIMIT 1
                ) AS lyDoTuChoi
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
                // 1. Cập nhật biên bản xử lý chênh lệch -> Đã duyệt
                $stmtUpdXL = $this->conn->prepare("
                    UPDATE bienbanxulychenhlech
                    SET trangThai = 'Đã duyệt'
                    WHERE maBienBanXuLy = ?
                ");
                $stmtUpdXL->execute([$maHoSo]);

                // 2. Cập nhật biên bản kiểm kê gốc -> Đã duyệt
                if (!empty($record['maBienBan'])) {
                    $stmtUpdBB = $this->conn->prepare("
                        UPDATE bienbankiemke
                        SET trangThai = 'Đã duyệt'
                        WHERE maBienBan = ?
                    ");
                    $stmtUpdBB->execute([$record['maBienBan']]);
                }

                // 3. Cập nhật tồn kho sổ sách theo số lượng thực tế kiểm kê (tonkho.slTon)
                $this->capNhatTonKhoTheoXuLyChenhLech($maHoSo);

                // 4. Ghi lịch sử vào bảng phieupheduyet
                $stmtPD = $this->conn->prepare("
                    INSERT INTO phieupheduyet (
                        maPheDuyet, loaiPheDuyet, maBienBanXuLy, lanTrinh,
                        ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                    ) VALUES (?, 'Xử lý chênh lệch', ?, ?, NOW(), ?, 'Đồng ý', NULL)
                ");
                $stmtPD->execute([$maPheDuyet, $maHoSo, (int)($record['lanTrinh'] ?? 1), $nguoiDuyet]);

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
                // Cập nhật đề nghị tiêu hủy -> Đã duyệt (giữ nguyên khóa lô hàng chờ xuất tiêu hủy)
                $stmtUpdTH = $this->conn->prepare("
                    UPDATE denghitieuhuy
                    SET trangThai = 'Đã duyệt'
                    WHERE maDeNghi = ?
                ");
                $stmtUpdTH->execute([$maHoSo]);

                // Đồng bộ trạng thái biên bản xử lý hàng hỏng liên kết (nếu có)
                if (strpos($maHoSo, 'DNTH_') === 0) {
                    $maBBLinked = 'BBHH_' . substr($maHoSo, 5);
                    $this->conn->prepare("UPDATE bienbanxulyhanghong SET trangThai = 'Đã duyệt' WHERE maBienBan = ?")
                        ->execute([$maBBLinked]);
                }

                $lanTrinhTH = (int)($record['lanTrinh'] ?? 1);
                $stmtPD = $this->conn->prepare("
                    INSERT INTO phieupheduyet (
                        maPheDuyet, loaiPheDuyet, maDeNghi, lanTrinh,
                        ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                    ) VALUES (?, 'Đề nghị tiêu hủy', ?, ?, NOW(), ?, 'Đồng ý', NULL)
                ");
                $stmtPD->execute([$maPheDuyet, $maHoSo, $lanTrinhTH, $nguoiDuyet]);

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
                // Khóa bản ghi đề nghị tiêu hủy để đọc chính xác maTonKho, soLuong, lanTrinh
                $stmtLockTH = $this->conn->prepare("
                    SELECT maDeNghi, maTonKho, soLuong, trangThai, COALESCE(lanTrinh, 1) AS lanTrinh
                    FROM denghitieuhuy
                    WHERE maDeNghi = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $stmtLockTH->execute([$maHoSo]);
                $thRow = $stmtLockTH->fetch(PDO::FETCH_ASSOC);
                if (!$thRow || $this->isLockedForDecision($thRow['trangThai'])) {
                    throw new Exception("Hồ sơ '{$maHoSo}' đã được xử lý trước đó.");
                }

                // 1. Cập nhật trạng thái Đề nghị tiêu hủy -> Từ chối
                $this->conn->prepare("UPDATE denghitieuhuy SET trangThai = 'Từ chối' WHERE maDeNghi = ?")
                    ->execute([$maHoSo]);

                // 2. Mở khóa lượng hàng hỏng đã tạm giữ trong tonkho để trả về tồn khả dụng
                $slMoKhoa = max(0.0, (float)$thRow['soLuong']);
                if (!empty($thRow['maTonKho']) && $slMoKhoa > 0) {
                    $this->conn->prepare("
                        UPDATE tonkho
                        SET soLuongTamGiu = GREATEST(0, soLuongTamGiu - ?),
                            ngayCapNhat = NOW()
                        WHERE maTonKho = ?
                    ")->execute([$slMoKhoa, $thRow['maTonKho']]);
                }

                // 3. Đồng bộ trạng thái biên bản xử lý hàng hỏng liên kết (nếu có)
                if (strpos($maHoSo, 'DNTH_') === 0) {
                    $maBBLinked = 'BBHH_' . substr($maHoSo, 5);
                    $this->conn->prepare("UPDATE bienbanxulyhanghong SET trangThai = 'Từ chối' WHERE maBienBan = ?")
                        ->execute([$maBBLinked]);
                }

                // 4. Ghi nhận Phiếu phê duyệt kết quả Từ chối kèm lý do và đúng lanTrinh
                $this->conn->prepare("
                    INSERT INTO phieupheduyet (
                        maPheDuyet, loaiPheDuyet, maDeNghi, lanTrinh,
                        ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                    ) VALUES (?, 'Đề nghị tiêu hủy', ?, ?, NOW(), ?, 'Từ chối', ?)
                ")->execute([$maPheDuyet, $maHoSo, (int)$thRow['lanTrinh'], $nguoiDuyet, $lyDoTuChoi]);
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
            return [
                'success'    => true,
                'message'    => 'Đã từ chối hồ sơ và gửi thông báo đến Quản lý kho để điều chỉnh',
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
     * Cập nhật lại số lượng tồn kho sổ sách (tonkho.slTon) theo soLuongThucTe đã duyệt
     */
    private function capNhatTonKhoTheoXuLyChenhLech($maBienBanXuLy) {
        $stmt = $this->conn->prepare("
            SELECT maTonKho, soLuongThucTe
            FROM chitietxulychenhlech
            WHERE maBienBanXuLy = ?
        ");
        $stmt->execute([$maBienBanXuLy]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $stmtUpdTK = $this->conn->prepare("
            UPDATE tonkho
            SET slTon = :slTon, ngayCapNhat = NOW()
            WHERE maTonKho = :maTonKho
        ");

        foreach ($items as $it) {
            $stmtUpdTK->execute([
                ':slTon'    => max(0.0, (float)$it['soLuongThucTe']),
                ':maTonKho' => $it['maTonKho']
            ]);
        }
    }
}
