<?php
/**
 * =========================================================================
 * MODEL: mPheDuyetXuatBoSung
 * Chức năng: Phê duyệt yêu cầu xuất bổ sung
 * Use Case: UC 4.3 - Phê duyệt yêu cầu xuất bổ sung
 * Actor chính: Ban giám đốc (Role: VT06 / VT07 / BanGiamDoc)
 * Bảng dữ liệu sử dụng: yeucauxuatbosung, phieupheduyet, bienbanthieuhang,
 *                       phieuxuatkho, chitietphieuxuat, lenhdieuphoixuat,
 *                       phieuyeucauxuat, chitietyeucauxuat, lothanhpham,
 *                       thanhpham, kho, nhanvien
 * =========================================================================
 */
class mPheDuyetXuatBoSung {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL Singleton từ Database.php
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Sinh mã Phiếu yêu cầu xuất bổ sung có ký hiệu BS tất định từ mã Yêu cầu xuất bổ sung
     * Quy ước: YCBS_YYYYMMDD_XXX -> PYCX_TP_BS_YYYYMMDD_XXX (Tối đa 30 ký tự)
     */
    public function taoMaPhieuYeuCauBoSung($maYeuCau) {
        $clean = trim($maYeuCau);
        if (strpos($clean, 'YCBS_') === 0) {
            $suffix = substr($clean, 5);
        } elseif (strpos($clean, 'BBTH_') === 0) {
            $suffix = substr($clean, 5);
        } else {
            $suffix = preg_replace('/[^A-Za-z0-9_]/', '', $clean);
        }
        return substr('PYCX_TP_BS_' . $suffix, 0, 30);
    }

    /**
     * Sinh mã Chi tiết phiếu yêu cầu xuất bổ sung từ mã Yêu cầu xuất bổ sung
     */
    public function taoMaChiTietYeuCauBoSung($maYeuCau) {
        $clean = trim($maYeuCau);
        if (strpos($clean, 'YCBS_') === 0) {
            $suffix = substr($clean, 5);
        } elseif (strpos($clean, 'BBTH_') === 0) {
            $suffix = substr($clean, 5);
        } else {
            $suffix = preg_replace('/[^A-Za-z0-9_]/', '', $clean);
        }
        return substr('CTYCX_BS_' . $suffix, 0, 30);
    }

    /**
     * Sinh mã Phiếu phê duyệt duy nhất: PPD_BS_YYYYMMDD_XXX
     */
    private function taoMaPhieuPheDuyet() {
        $today = date('Ymd');
        $prefix = "PPD_BS_{$today}_";
        $stmt = $this->conn->prepare("
            SELECT maPheDuyet FROM phieupheduyet
            WHERE maPheDuyet LIKE :pfx
            ORDER BY maPheDuyet DESC
            LIMIT 1 FOR UPDATE
        ");
        $stmt->execute([':pfx' => $prefix . '%']);
        $last = $stmt->fetchColumn();
        $seq = 1;
        if ($last && preg_match('/_(\d+)$/', $last, $m)) {
            $seq = (int)$m[1] + 1;
        }
        return substr($prefix . str_pad((string)$seq, 3, '0', STR_PAD_LEFT), 0, 30);
    }

    /**
     * Lấy danh sách Yêu cầu xuất bổ sung từ bảng yeucauxuatbosung kết hợp PXK gốc & Biên bản thiếu hàng
     */
    public function getDanhSachYeuCauXuatBoSung($trangThaiFilter = 'CHO_PHE_DUYET', $keyword = '') {
        try {
            $sql = "
                SELECT 
                    yc.maYeuCau AS maBienBan,
                    yc.maYeuCau,
                    yc.maPXKGoc AS maPXK,
                    yc.ngayYeuCau AS ngayLap,
                    yc.nguoiYeuCau AS maNguoiYeuCau,
                    COALESCE(nv_yc.hoTen, yc.nguoiYeuCau) AS nguoiYeuCauHienThi,
                    yc.soLuongXuatBoSung AS soLuongThieu,
                    yc.lyDoYeuCau AS lyDo,
                    yc.minhChung,
                    yc.trangThai AS trangThaiGoc,
                    pxk.maLenh AS maLenhDieuPhoi,
                    pxk.ngayXuat AS ngayXuatThucTe,
                    COALESCE(nv_pxk.hoTen, pxk.nguoiLap) AS nguoiLapPXK,
                    pxk.donViNhan AS donViYeuCau,
                    k.tenKho,
                    bb.maBienBan AS maBienBanThieuHang,
                    bb.soLuongThieu AS soLuongThieuBienBan,
                    (
                        SELECT ctpx.maLoTP FROM chitietphieuxuat ctpx
                        WHERE ctpx.maPXK = pxk.maPXK AND ctpx.maLoTP IS NOT NULL
                        ORDER BY ctpx.maChiTiet ASC LIMIT 1
                    ) AS maLo,
                    (
                        SELECT tp.tenTP FROM chitietphieuxuat ctpx
                        INNER JOIN lothanhpham lotp ON ctpx.maLoTP = lotp.maLoTP
                        INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                        WHERE ctpx.maPXK = pxk.maPXK AND ctpx.maLoTP IS NOT NULL
                        ORDER BY ctpx.maChiTiet ASC LIMIT 1
                    ) AS tenTP,
                    (
                        SELECT tp.donViTinh FROM chitietphieuxuat ctpx
                        INNER JOIN lothanhpham lotp ON ctpx.maLoTP = lotp.maLoTP
                        INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                        WHERE ctpx.maPXK = pxk.maPXK AND ctpx.maLoTP IS NOT NULL
                        ORDER BY ctpx.maChiTiet ASC LIMIT 1
                    ) AS donViTinh,
                    ppd.maPheDuyet,
                    ppd.ngayPheDuyet,
                    ppd.ketQua,
                    ppd.lyDoTuChoi,
                    pyc_bs.maPhieuYeuCau AS maPhieuYeuCauBoSung,
                    pyc_bs.trangThai AS trangThaiPhieuBoSung
                FROM yeucauxuatbosung yc
                LEFT JOIN nhanvien nv_yc ON yc.nguoiYeuCau = nv_yc.maNV
                LEFT JOIN phieuxuatkho pxk ON yc.maPXKGoc = pxk.maPXK
                LEFT JOIN nhanvien nv_pxk ON pxk.nguoiLap = nv_pxk.maNV
                LEFT JOIN kho k ON pxk.maKho = k.maKho
                LEFT JOIN bienbanthieuhang bb ON pxk.maPXK = bb.maPXK
                LEFT JOIN phieupheduyet ppd ON ppd.maYeuCauBoSung = yc.maYeuCau
                LEFT JOIN phieuyeucauxuat pyc_bs ON pyc_bs.maPhieuYeuCau = LEFT(
                    CASE 
                        WHEN yc.maYeuCau LIKE 'YCBS_%' THEN CONCAT('PYCX_TP_BS_', SUBSTRING(yc.maYeuCau, 6))
                        ELSE CONCAT('PYCX_TP_BS_', yc.maYeuCau)
                    END, 30
                )
                ORDER BY 
                    CASE WHEN yc.trangThai = 'Chờ duyệt' THEN 0 ELSE 1 END ASC,
                    yc.ngayYeuCau DESC,
                    yc.maYeuCau DESC
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $result = [];
            $kw = mb_strtolower(trim($keyword), 'UTF-8');

            foreach ($rows as $r) {
                $statusRaw = $r['trangThaiGoc'] ?? 'Chờ duyệt';
                $isChoDuyet = ($statusRaw === 'Chờ duyệt');
                $isDaDuyet = ($statusRaw === 'Đã duyệt');
                $isTuChoi = ($statusRaw === 'Từ chối');

                if ($trangThaiFilter === 'CHO_PHE_DUYET' && !$isChoDuyet) {
                    continue;
                }
                if ($trangThaiFilter === 'DA_PHE_DUYET' && !$isDaDuyet) {
                    continue;
                }
                if ($trangThaiFilter === 'TU_CHOI' && !$isTuChoi) {
                    continue;
                }

                if ($kw !== '') {
                    $haystack = mb_strtolower(implode(' ', [
                        $r['maYeuCau'] ?? '',
                        $r['maPXK'] ?? '',
                        $r['maLo'] ?? '',
                        $r['tenTP'] ?? '',
                        $r['donViYeuCau'] ?? '',
                        $r['nguoiYeuCauHienThi'] ?? '',
                        $r['lyDo'] ?? ''
                    ]), 'UTF-8');
                    if (mb_strpos($haystack, $kw, 0, 'UTF-8') === false) {
                        continue;
                    }
                }

                $r['trangThaiYeuCau'] = $isChoDuyet ? 'Chờ phê duyệt' : ($isDaDuyet ? 'Đã phê duyệt' : $statusRaw);
                $r['isChoPheDuyet'] = $isChoDuyet;
                $r['isDaPheDuyet'] = $isDaDuyet;
                $r['isTuChoi'] = $isTuChoi;
                $result[] = $r;
            }

            return $result;
        } catch (PDOException $e) {
            error_log("Lỗi mPheDuyetXuatBoSung::getDanhSachYeuCauXuatBoSung: " . $e->getMessage());
            throw new Exception("Lỗi truy vấn danh sách yêu cầu xuất bổ sung.");
        }
    }

    /**
     * Lấy thông tin chi tiết một Yêu cầu xuất bổ sung (theo maYeuCau)
     */
    public function getChiTietYeuCau($maYeuCau) {
        try {
            $maPYCBS = $this->taoMaPhieuYeuCauBoSung($maYeuCau);
            $sql = "
                SELECT 
                    yc.maYeuCau AS maBienBan,
                    yc.maYeuCau,
                    yc.maPXKGoc AS maPXK,
                    yc.ngayYeuCau AS ngayLap,
                    yc.nguoiYeuCau AS maNguoiYeuCau,
                    COALESCE(nv_yc.hoTen, yc.nguoiYeuCau) AS nguoiYeuCauHienThi,
                    yc.soLuongXuatBoSung AS soLuongThieu,
                    yc.lyDoYeuCau AS lyDo,
                    yc.minhChung,
                    yc.trangThai AS trangThaiGoc,
                    pxk.maLenh AS maLenhDieuPhoi,
                    pxk.ngayXuat AS ngayXuatThucTe,
                    COALESCE(nv_pxk.hoTen, pxk.nguoiLap) AS nguoiLapPXK,
                    pxk.lyDoChenhLech AS ghiChuPXK,
                    pxk.donViNhan AS donViYeuCau,
                    l.maPhieuYeuCau AS maPhieuYeuCauGoc,
                    l.maKho,
                    l.ngayDieuPhoi,
                    l.nguoiDieuPhoi,
                    nv_dp.hoTen AS tenNguoiDieuPhoi,
                    k.tenKho,
                    k.diaChi AS diaChiKho,
                    bb.maBienBan AS maBienBanThieuHang,
                    bb.soLuongThieu AS soLuongThieuBienBan,
                    bb.lyDoThieu,
                    (
                        SELECT ctpx.maLoTP FROM chitietphieuxuat ctpx
                        WHERE ctpx.maPXK = pxk.maPXK AND ctpx.maLoTP IS NOT NULL
                        ORDER BY ctpx.maChiTiet ASC LIMIT 1
                    ) AS maLo,
                    (
                        SELECT lotp.maTP FROM chitietphieuxuat ctpx
                        INNER JOIN lothanhpham lotp ON ctpx.maLoTP = lotp.maLoTP
                        WHERE ctpx.maPXK = pxk.maPXK AND ctpx.maLoTP IS NOT NULL
                        ORDER BY ctpx.maChiTiet ASC LIMIT 1
                    ) AS maTP,
                    (
                        SELECT tp.tenTP FROM chitietphieuxuat ctpx
                        INNER JOIN lothanhpham lotp ON ctpx.maLoTP = lotp.maLoTP
                        INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                        WHERE ctpx.maPXK = pxk.maPXK AND ctpx.maLoTP IS NOT NULL
                        ORDER BY ctpx.maChiTiet ASC LIMIT 1
                    ) AS tenTP,
                    (
                        SELECT tp.donViTinh FROM chitietphieuxuat ctpx
                        INNER JOIN lothanhpham lotp ON ctpx.maLoTP = lotp.maLoTP
                        INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                        WHERE ctpx.maPXK = pxk.maPXK AND ctpx.maLoTP IS NOT NULL
                        ORDER BY ctpx.maChiTiet ASC LIMIT 1
                    ) AS donViTinh,
                    ppd.maPheDuyet,
                    ppd.ngayPheDuyet,
                    ppd.ketQua,
                    ppd.lyDoTuChoi,
                    pyc_bs.maPhieuYeuCau AS maPhieuYeuCauBoSung,
                    pyc_bs.ngayYeuCau AS ngayTaoPhieuBoSung,
                    pyc_bs.trangThai AS trangThaiPhieuBoSung
                FROM yeucauxuatbosung yc
                LEFT JOIN nhanvien nv_yc ON yc.nguoiYeuCau = nv_yc.maNV
                LEFT JOIN phieuxuatkho pxk ON yc.maPXKGoc = pxk.maPXK
                LEFT JOIN nhanvien nv_pxk ON pxk.nguoiLap = nv_pxk.maNV
                LEFT JOIN lenhdieuphoixuat l ON pxk.maLenh = l.maLenh
                LEFT JOIN nhanvien nv_dp ON l.nguoiDieuPhoi = nv_dp.maNV
                LEFT JOIN kho k ON pxk.maKho = k.maKho
                LEFT JOIN bienbanthieuhang bb ON pxk.maPXK = bb.maPXK
                LEFT JOIN phieupheduyet ppd ON ppd.maYeuCauBoSung = yc.maYeuCau
                LEFT JOIN phieuyeucauxuat pyc_bs ON pyc_bs.maPhieuYeuCau = :maPYCBS
                WHERE yc.maYeuCau = :maYeuCau
                LIMIT 1
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':maPYCBS'  => $maPYCBS,
                ':maYeuCau' => $maYeuCau
            ]);
            $detail = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$detail) {
                return null;
            }

            $statusRaw = $detail['trangThaiGoc'] ?? 'Chờ duyệt';
            $isChoDuyet = ($statusRaw === 'Chờ duyệt');
            $isDaDuyet = ($statusRaw === 'Đã duyệt');

            $detail['maPhieuYeuCauBoSungDuKien'] = $maPYCBS;
            $detail['trangThaiYeuCau'] = $isChoDuyet ? 'Chờ phê duyệt' : ($isDaDuyet ? 'Đã phê duyệt' : $statusRaw);
            $detail['isChoPheDuyet'] = $isChoDuyet;
            $detail['isDaPheDuyet'] = $isDaDuyet;
            $detail['isTuChoi'] = ($statusRaw === 'Từ chối');

            return $detail;
        } catch (PDOException $e) {
            error_log("Lỗi mPheDuyetXuatBoSung::getChiTietYeuCau: " . $e->getMessage());
            throw new Exception("Lỗi truy vấn chi tiết yêu cầu xuất bổ sung.");
        }
    }

    /**
     * PHÊ DUYỆT YÊU CẦU XUẤT BỔ SUNG (TRANSACTION TOÀN VẸN CSDL)
     */
    public function pheDuyetYeuCau($maYeuCau, $maNV, $tenNguoiPheDuyet) {
        if (empty($maNV)) {
            return [
                'success'   => false,
                'errorCode' => 'UNAUTHORIZED',
                'message'   => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'
            ];
        }

        if (empty($maYeuCau)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_INPUT',
                'message'   => 'Mã yêu cầu xuất bổ sung không được để trống!'
            ];
        }

        try {
            $this->conn->beginTransaction();

            // 1. Khóa bản ghi yeucauxuatbosung (FOR UPDATE)
            $stmtLock = $this->conn->prepare("
                SELECT 
                    yc.maYeuCau,
                    yc.maPXKGoc,
                    yc.nguoiYeuCau,
                    yc.soLuongXuatBoSung,
                    yc.lyDoYeuCau,
                    yc.trangThai,
                    pxk.donViNhan,
                    COALESCE(nv_yc.hoTen, yc.nguoiYeuCau) AS tenNguoiYeuCau
                FROM yeucauxuatbosung yc
                LEFT JOIN nhanvien nv_yc ON yc.nguoiYeuCau = nv_yc.maNV
                LEFT JOIN phieuxuatkho pxk ON yc.maPXKGoc = pxk.maPXK
                WHERE yc.maYeuCau = :maYeuCau
                LIMIT 1
                FOR UPDATE
            ");
            $stmtLock->execute([':maYeuCau' => $maYeuCau]);
            $yc = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$yc) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'NOT_FOUND',
                    'message'   => "Không tìm thấy yêu cầu xuất bổ sung '{$maYeuCau}' trong cơ sở dữ liệu!"
                ];
            }

            if ($yc['trangThai'] !== 'Chờ duyệt') {
                $this->conn->rollBack();
                return [
                    'success'       => false,
                    'errorCode'     => 'ALREADY_PROCESSED',
                    'requireReload' => true,
                    'message'       => "Yêu cầu '{$maYeuCau}' đã được xử lý trước đó (Trạng thái hiện tại: {$yc['trangThai']}). Hệ thống sẽ tải lại dữ liệu mới nhất!"
                ];
            }

            $soLuongBoSung = (float)$yc['soLuongXuatBoSung'];
            if ($soLuongBoSung <= 0) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'INVALID_QUANTITY',
                    'message'   => 'Số lượng đề nghị xuất bổ sung phải lớn hơn 0!'
                ];
            }

            $maPYCBS = $this->taoMaPhieuYeuCauBoSung($maYeuCau);
            $stmtCheckDup = $this->conn->prepare("
                SELECT maPhieuYeuCau FROM phieuyeucauxuat WHERE maPhieuYeuCau = :maPYCBS LIMIT 1 FOR UPDATE
            ");
            $stmtCheckDup->execute([':maPYCBS' => $maPYCBS]);
            if ($stmtCheckDup->fetchColumn()) {
                $this->conn->rollBack();
                return [
                    'success'       => false,
                    'errorCode'     => 'ALREADY_PROCESSED',
                    'requireReload' => true,
                    'message'       => "Phiếu yêu cầu xuất bổ sung '{$maPYCBS}' đã tồn tại trong hệ thống!"
                ];
            }

            // 2. Cập nhật trạng thái yeucauxuatbosung thành 'Đã duyệt'
            $stmtUpdYC = $this->conn->prepare("
                UPDATE yeucauxuatbosung SET trangThai = 'Đã duyệt' WHERE maYeuCau = :maYeuCau
            ");
            $stmtUpdYC->execute([':maYeuCau' => $maYeuCau]);

            // 3. Lưu Phiếu phê duyệt vào bảng phieupheduyet
            $maPheDuyet = $this->taoMaPhieuPheDuyet();
            $stmtInsertPPD = $this->conn->prepare("
                INSERT INTO phieupheduyet (
                    maPheDuyet, loaiPheDuyet, maYeuCauBoSung, lanTrinh, ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                ) VALUES (
                    :maPheDuyet, 'Xuất bổ sung', :maYeuCau, 1, NOW(), :nguoiPheDuyet, 'Đồng ý', NULL
                )
            ");
            $stmtInsertPPD->execute([
                ':maPheDuyet'    => $maPheDuyet,
                ':maYeuCau'      => $maYeuCau,
                ':nguoiPheDuyet' => $maNV
            ]);

            // 4. Tạo Phiếu yêu cầu xuất bổ sung ở trạng thái 'Chờ điều phối' trong bảng phieuyeucauxuat
            $xuongNhan = !empty($yc['donViNhan'])
                ? $yc['donViNhan']
                : (!empty($yc['maPXKGoc']) ? ('Đơn vị nhận theo PXK ' . $yc['maPXKGoc']) : 'Xuất bổ sung theo ' . $maYeuCau);
            $nguoiYeuCauDisplay = !empty($yc['tenNguoiYeuCau']) ? $yc['tenNguoiYeuCau'] : $tenNguoiPheDuyet;
            $refPXK = !empty($yc['maPXKGoc']) ? " (PXK gốc: {$yc['maPXKGoc']})" : '';
            $lyDoXuatMoi = "Xuất bổ sung theo {$maYeuCau}{$refPXK} - " . trim((string)$yc['lyDoYeuCau']);
            if (mb_strlen($lyDoXuatMoi, 'UTF-8') > 255) {
                $lyDoXuatMoi = mb_substr($lyDoXuatMoi, 0, 252, 'UTF-8') . '...';
            }

            $stmtInsertPYC = $this->conn->prepare("
                INSERT INTO phieuyeucauxuat (
                    maPhieuYeuCau, loaiYeuCau, maKeHoach, xuongYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai
                ) VALUES (
                    :maPhieuYeuCau, 'Xuất thành phẩm', NULL, :xuongYeuCau, CURDATE(), :nguoiYeuCau, :lyDoXuat, :tongSoLuong, 'Chờ điều phối'
                )
            ");
            $stmtInsertPYC->execute([
                ':maPhieuYeuCau' => $maPYCBS,
                ':xuongYeuCau'   => $xuongNhan,
                ':nguoiYeuCau'   => $nguoiYeuCauDisplay,
                ':lyDoXuat'      => $lyDoXuatMoi,
                ':tongSoLuong'   => $soLuongBoSung
            ]);

            // 5. Tạo Chi tiết phiếu yêu cầu xuất bổ sung nếu xác định được thành phẩm từ PXK gốc
            if (!empty($yc['maPXKGoc'])) {
                $stmtItem = $this->conn->prepare("
                    SELECT lotp.maTP, tp.donViTinh
                    FROM chitietphieuxuat ctpx
                    INNER JOIN lothanhpham lotp ON ctpx.maLoTP = lotp.maLoTP
                    INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                    WHERE ctpx.maPXK = :maPXK AND ctpx.maLoTP IS NOT NULL
                    ORDER BY ctpx.maChiTiet ASC
                    LIMIT 1
                ");
                $stmtItem->execute([':maPXK' => $yc['maPXKGoc']]);
                $itemInfo = $stmtItem->fetch(PDO::FETCH_ASSOC);

                if ($itemInfo && !empty($itemInfo['maTP'])) {
                    $maChiTietBS = $this->taoMaChiTietYeuCauBoSung($maYeuCau);
                    $stmtInsertCT = $this->conn->prepare("
                        INSERT INTO chitietyeucauxuat (
                            maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh
                        ) VALUES (
                            :maChiTiet, :maPhieuYeuCau, NULL, :maTP, :soLuongYeuCau, :donViTinh
                        )
                    ");
                    $stmtInsertCT->execute([
                        ':maChiTiet'     => $maChiTietBS,
                        ':maPhieuYeuCau' => $maPYCBS,
                        ':maTP'          => $itemInfo['maTP'],
                        ':soLuongYeuCau' => $soLuongBoSung,
                        ':donViTinh'     => $itemInfo['donViTinh'] ?: 'Hộp'
                    ]);
                }
            }

            $this->conn->commit();

            return [
                'success'             => true,
                'maBienBan'           => $maYeuCau,
                'maPheDuyet'          => $maPheDuyet,
                'maPhieuYeuCauBoSung' => $maPYCBS,
                'maPXKGoc'            => $yc['maPXKGoc'],
                'notifyWarehouseMgr'  => true,
                'message'             => "Phê duyệt thành công! Đã lưu phiếu duyệt {$maPheDuyet}, tạo Phiếu yêu cầu xuất bổ sung {$maPYCBS} ở trạng thái 'Chờ điều phối' và gửi thông báo đến Quản lý kho."
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Lỗi mPheDuyetXuatBoSung::pheDuyetYeuCau: " . $e->getMessage());
            return [
                'success'   => false,
                'errorCode' => 'DB_TRANSACTION_ERROR',
                'message'   => 'Thao tác phê duyệt thất bại do lỗi cơ sở dữ liệu (Đã rollback toàn bộ thay đổi).'
            ];
        }
    }

    /**
     * TỪ CHỐI YÊU CẦU XUẤT BỔ SUNG (TRANSACTION TOÀN VẸN CSDL)
     */
    public function tuChoiYeuCau($maYeuCau, $lyDoTuChoi, $maNV) {
        if (empty($maNV)) {
            return [
                'success'   => false,
                'errorCode' => 'UNAUTHORIZED',
                'message'   => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'
            ];
        }

        if (empty($maYeuCau)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_INPUT',
                'message'   => 'Mã yêu cầu cần từ chối không được để trống!'
            ];
        }

        $lyDoClean = trim((string)($lyDoTuChoi ?? ''));
        if ($lyDoClean === '') {
            return [
                'success'   => false,
                'errorCode' => 'EMPTY_REASON',
                'message'   => 'Vui lòng nhập lý do từ chối yêu cầu xuất bổ sung (Lý do từ chối không được để trống)!'
            ];
        }

        if (mb_strlen($lyDoClean, 'UTF-8') > 255) {
            return [
                'success'   => false,
                'errorCode' => 'REASON_TOO_LONG',
                'message'   => 'Lý do từ chối vượt quá giới hạn cho phép (Tối đa 255 ký tự)!'
            ];
        }

        if (preg_match('/<[^>]*>/', $lyDoClean)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_CONTENT',
                'message'   => 'Nội dung lý do từ chối không được chứa thẻ HTML hoặc mã script!'
            ];
        }

        try {
            $this->conn->beginTransaction();

            $stmtLock = $this->conn->prepare("
                SELECT maYeuCau, trangThai FROM yeucauxuatbosung WHERE maYeuCau = :maYeuCau LIMIT 1 FOR UPDATE
            ");
            $stmtLock->execute([':maYeuCau' => $maYeuCau]);
            $yc = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$yc) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'NOT_FOUND',
                    'message'   => "Không tìm thấy yêu cầu xuất bổ sung '{$maYeuCau}' trong cơ sở dữ liệu!"
                ];
            }

            if ($yc['trangThai'] !== 'Chờ duyệt') {
                $this->conn->rollBack();
                return [
                    'success'       => false,
                    'errorCode'     => 'ALREADY_PROCESSED',
                    'requireReload' => true,
                    'message'       => "Yêu cầu '{$maYeuCau}' đã được xử lý trước đó (Trạng thái: {$yc['trangThai']}). Hệ thống sẽ tải lại dữ liệu!"
                ];
            }

            $stmtUpdate = $this->conn->prepare("
                UPDATE yeucauxuatbosung SET trangThai = 'Từ chối' WHERE maYeuCau = :maYeuCau
            ");
            $stmtUpdate->execute([':maYeuCau' => $maYeuCau]);

            $maPheDuyet = $this->taoMaPhieuPheDuyet();
            $stmtInsertPPD = $this->conn->prepare("
                INSERT INTO phieupheduyet (
                    maPheDuyet, loaiPheDuyet, maYeuCauBoSung, lanTrinh, ngayPheDuyet, nguoiPheDuyet, ketQua, lyDoTuChoi
                ) VALUES (
                    :maPheDuyet, 'Xuất bổ sung', :maYeuCau, 1, NOW(), :nguoiPheDuyet, 'Từ chối', :lyDoTuChoi
                )
            ");
            $stmtInsertPPD->execute([
                ':maPheDuyet'    => $maPheDuyet,
                ':maYeuCau'      => $maYeuCau,
                ':nguoiPheDuyet' => $maNV,
                ':lyDoTuChoi'    => $lyDoClean
            ]);

            $this->conn->commit();

            return [
                'success'    => true,
                'maPheDuyet' => $maPheDuyet,
                'message'    => "Đã từ chối yêu cầu xuất bổ sung '{$maYeuCau}' (Phiếu duyệt {$maPheDuyet}) và gửi thông báo cho Quản lý kho."
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Lỗi mPheDuyetXuatBoSung::tuChoiYeuCau: " . $e->getMessage());
            return [
                'success'   => false,
                'errorCode' => 'DB_ERROR',
                'message'   => 'Lỗi cơ sở dữ liệu khi xử lý từ chối.'
            ];
        }
    }
}
