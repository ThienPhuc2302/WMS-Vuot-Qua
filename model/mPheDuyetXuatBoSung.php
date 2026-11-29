<?php
/**
 * =========================================================================
 * MODEL: mPheDuyetXuatBoSung
 * Use Case: UC 4.3 - Phê duyệt yêu cầu xuất bổ sung
 * Actor chính: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Bảng dữ liệu sử dụng: bienbanthieuhang, phieuxuatkho, lenhdieuphoixuat,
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
     * Sinh mã Phiếu yêu cầu xuất bổ sung có ký hiệu BS tất định từ mã Biên bản thiếu hàng
     * Quy ước: BBTH_YYYYMMDD_XX -> PYCX_TP_BS_YYYYMMDD_XX (Tối đa 30 ký tự)
     * Giúp liên kết 1-1 chính xác với Biên bản thiếu hàng và chống tạo trùng qua PRIMARY KEY
     */
    public function taoMaPhieuYeuCauBoSung($maBienBan) {
        $clean = trim($maBienBan);
        if (strpos($clean, 'BBTH_') === 0) {
            $suffix = substr($clean, 5);
        } else {
            $suffix = preg_replace('/[^A-Za-z0-9_]/', '', $clean);
        }
        $maPYC = 'PYCX_TP_BS_' . $suffix;
        return substr($maPYC, 0, 30);
    }

    /**
     * Sinh mã Chi tiết phiếu yêu cầu xuất bổ sung có ký hiệu BS từ mã Biên bản thiếu hàng
     * Quy ước: BBTH_YYYYMMDD_XX -> CTYCX_BS_YYYYMMDD_XX (Tối đa 30 ký tự)
     */
    public function taoMaChiTietYeuCauBoSung($maBienBan) {
        $clean = trim($maBienBan);
        if (strpos($clean, 'BBTH_') === 0) {
            $suffix = substr($clean, 5);
        } else {
            $suffix = preg_replace('/[^A-Za-z0-9_]/', '', $clean);
        }
        $maCT = 'CTYCX_BS_' . $suffix;
        return substr($maCT, 0, 30);
    }

    /**
     * Lấy danh sách Yêu cầu xuất bổ sung từ bảng bienbanthieuhang kết hợp thông tin PXK gốc
     * Mặc định lọc các yêu cầu đang ở trạng thái "Chờ phê duyệt" (chưa được tạo Phiếu yêu cầu xuất bổ sung)
     */
    public function getDanhSachYeuCauXuatBoSung($trangThaiFilter = 'CHO_PHE_DUYET', $keyword = '') {
        try {
            $sql = "
                SELECT 
                    bb.maBienBan,
                    bb.maPXK,
                    bb.maLo,
                    bb.soLuongThieu,
                    bb.lyDo,
                    bb.ngayLap,
                    pxk.maLenhDieuPhoi,
                    pxk.ngayXuatThucTe,
                    pxk.nguoiXuat AS nguoiLapPXK,
                    pxk.ghiChu AS ghiChuPXK,
                    l.maPhieuYeuCau AS maPhieuYeuCauGoc,
                    l.maKho,
                    k.tenKho,
                    p_goc.donViYeuCau,
                    p_goc.nguoiYeuCau AS nguoiYeuCauGoc,
                    lotp.maTP,
                    lotp.ngaySanXuat,
                    lotp.hanSuDung,
                    lotp.phanXuong,
                    tp.tenTP,
                    tp.donViTinh,
                    tp.quyCachDongGoi,
                    pyc_bs.maPhieuYeuCau AS maPhieuYeuCauBoSung,
                    pyc_bs.ngayYeuCau AS ngayPheDuyet,
                    pyc_bs.trangThai AS trangThaiPhieuBoSung
                FROM bienbanthieuhang bb
                LEFT JOIN phieuxuatkho pxk ON bb.maPXK = pxk.maPXK
                LEFT JOIN lenhdieuphoixuat l ON pxk.maLenhDieuPhoi = l.maLenh
                LEFT JOIN kho k ON l.maKho = k.maKho
                LEFT JOIN phieuyeucauxuat p_goc ON l.maPhieuYeuCau = p_goc.maPhieuYeuCau
                LEFT JOIN lothanhpham lotp ON bb.maLo = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN phieuyeucauxuat pyc_bs ON pyc_bs.maPhieuYeuCau = CASE
                    WHEN bb.maBienBan LIKE 'BBTH_%' THEN CONCAT('PYCX_TP_BS_', SUBSTRING(bb.maBienBan, 6))
                    ELSE CONCAT('PYCX_TP_BS_', bb.maBienBan)
                END
                ORDER BY bb.ngayLap DESC, bb.maBienBan DESC
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $result = [];
            $kw = mb_strtolower(trim($keyword), 'UTF-8');

            foreach ($rows as $r) {
                $isApproved = !empty($r['maPhieuYeuCauBoSung']);
                $trangThaiYeuCau = $isApproved ? 'Đã phê duyệt' : 'Chờ phê duyệt';
                $nguoiYeuCau = !empty($r['nguoiLapPXK'])
                    ? $r['nguoiLapPXK']
                    : (!empty($r['nguoiYeuCauGoc']) ? $r['nguoiYeuCauGoc'] : null);

                // Lọc theo trạng thái
                if ($trangThaiFilter === 'CHO_PHE_DUYET' && $isApproved) {
                    continue;
                }
                if ($trangThaiFilter === 'DA_PHE_DUYET' && !$isApproved) {
                    continue;
                }

                // Lọc theo từ khóa tìm kiếm
                if ($kw !== '') {
                    $haystack = mb_strtolower(implode(' ', [
                        $r['maBienBan'] ?? '',
                        $r['maPXK'] ?? '',
                        $r['maLo'] ?? '',
                        $r['tenTP'] ?? '',
                        $r['donViYeuCau'] ?? '',
                        $nguoiYeuCau ?? '',
                        $r['lyDo'] ?? ''
                    ]), 'UTF-8');
                    if (mb_strpos($haystack, $kw, 0, 'UTF-8') === false) {
                        continue;
                    }
                }

                $r['nguoiYeuCauHienThi'] = $nguoiYeuCau;
                $r['trangThaiYeuCau'] = $trangThaiYeuCau;
                $r['isChoPheDuyet'] = !$isApproved;
                $r['isDaPheDuyet'] = $isApproved;
                $result[] = $r;
            }

            return $result;
        } catch (PDOException $e) {
            error_log("Lỗi mPheDuyetXuatBoSung::getDanhSachYeuCauXuatBoSung: " . $e->getMessage());
            throw new Exception("Lỗi truy vấn danh sách yêu cầu xuất bổ sung: " . $e->getMessage());
        }
    }

    /**
     * Lấy thông tin chi tiết một Yêu cầu xuất bổ sung (theo maBienBan)
     * Gồm: Thông tin Biên bản thiếu hàng, Phiếu xuất kho gốc, Lô thành phẩm bị thiếu và trạng thái phê duyệt
     */
    public function getChiTietYeuCau($maBienBan) {
        try {
            $sql = "
                SELECT 
                    bb.maBienBan,
                    bb.maPXK,
                    bb.maLo,
                    bb.soLuongThieu,
                    bb.lyDo,
                    bb.ngayLap,
                    pxk.maLenhDieuPhoi,
                    pxk.ngayXuatThucTe,
                    pxk.nguoiXuat AS nguoiLapPXK,
                    pxk.ghiChu AS ghiChuPXK,
                    l.maPhieuYeuCau AS maPhieuYeuCauGoc,
                    l.maKho,
                    l.ngayDieuPhoi,
                    l.nguoiDieuPhoi,
                    nv_dp.hoTen AS tenNguoiDieuPhoi,
                    k.tenKho,
                    k.diaChi AS diaChiKho,
                    p_goc.donViYeuCau,
                    p_goc.nguoiYeuCau AS nguoiYeuCauGoc,
                    p_goc.lyDoXuat AS lyDoXuatGoc,
                    p_goc.ngayYeuCau AS ngayYeuCauGoc,
                    p_goc.tongSoLuong AS tongSoLuongGoc,
                    lotp.maTP,
                    lotp.ngaySanXuat,
                    lotp.hanSuDung,
                    lotp.phanXuong,
                    lotp.soLuongTon AS soLuongTonLo,
                    tp.tenTP,
                    tp.donViTinh,
                    tp.quyCachDongGoi,
                    pyc_bs.maPhieuYeuCau AS maPhieuYeuCauBoSung,
                    pyc_bs.ngayYeuCau AS ngayTaoPhieuBoSung,
                    pyc_bs.nguoiYeuCau AS nguoiYeuCauBoSung,
                    pyc_bs.lyDoXuat AS lyDoXuatBoSung,
                    pyc_bs.tongSoLuong AS tongSoLuongBoSung,
                    pyc_bs.trangThai AS trangThaiPhieuBoSung
                FROM bienbanthieuhang bb
                LEFT JOIN phieuxuatkho pxk ON bb.maPXK = pxk.maPXK
                LEFT JOIN lenhdieuphoixuat l ON pxk.maLenhDieuPhoi = l.maLenh
                LEFT JOIN nhanvien nv_dp ON l.nguoiDieuPhoi = nv_dp.maNV
                LEFT JOIN kho k ON l.maKho = k.maKho
                LEFT JOIN phieuyeucauxuat p_goc ON l.maPhieuYeuCau = p_goc.maPhieuYeuCau
                LEFT JOIN lothanhpham lotp ON bb.maLo = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN phieuyeucauxuat pyc_bs ON pyc_bs.maPhieuYeuCau = :maPYCBS
                WHERE bb.maBienBan = :maBienBan
                LIMIT 1
            ";

            $maPYCBS = $this->taoMaPhieuYeuCauBoSung($maBienBan);
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':maPYCBS'   => $maPYCBS,
                ':maBienBan' => $maBienBan
            ]);
            $detail = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$detail) {
                return null;
            }

            $isApproved = !empty($detail['maPhieuYeuCauBoSung']);
            $detail['maPhieuYeuCauBoSungDuKien'] = $maPYCBS;
            $detail['nguoiYeuCauHienThi'] = !empty($detail['nguoiLapPXK'])
                ? $detail['nguoiLapPXK']
                : (!empty($detail['nguoiYeuCauGoc']) ? $detail['nguoiYeuCauGoc'] : null);
            $detail['trangThaiYeuCau'] = $isApproved ? 'Đã phê duyệt' : 'Chờ phê duyệt';
            $detail['isChoPheDuyet'] = !$isApproved;
            $detail['isDaPheDuyet'] = $isApproved;

            return $detail;
        } catch (PDOException $e) {
            error_log("Lỗi mPheDuyetXuatBoSung::getChiTietYeuCau: " . $e->getMessage());
            throw new Exception("Lỗi truy vấn chi tiết yêu cầu xuất bổ sung: " . $e->getMessage());
        }
    }

    /**
     * PHÊ DUYỆT YÊU CẦU XUẤT BỔ SUNG (TRANSACTION TOÀN VẸN CSDL - MỤC 8 & 10)
     * Thực hiện trong 1 Transaction:
     * 1. Khóa bản ghi bienbanthieuhang (FOR UPDATE) để chống thao tác đồng thời.
     * 2. Kiểm tra dữ liệu liên quan hợp lệ (Phiếu xuất kho gốc, Lô thành phẩm, Mặt hàng, Đơn vị nhận, Số lượng thiếu > 0).
     * 3. Kiểm tra yêu cầu chưa được phê duyệt trước đó (tránh tạo trùng Phiếu yêu cầu xuất bổ sung).
     * 4. Tạo Phiếu yêu cầu xuất bổ sung trong bảng phieuyeucauxuat:
     *    - maPhieuYeuCau: có ký hiệu BS (PYCX_TP_BS_...)
     *    - loaiYeuCau: 'TP' (để nối tiếp trực tiếp vào quy trình Điều phối xuất thành phẩm UC 4.1)
     *    - donViYeuCau: lấy đúng từ đơn vị nhận của Phiếu xuất kho gốc
     *    - ngayYeuCau: CURDATE()
     *    - nguoiYeuCau: người yêu cầu từ PXK gốc
     *    - lyDoXuat: tham chiếu rõ mã Phiếu xuất kho gốc (maPXK) và Biên bản thiếu hàng (maBienBan)
     *    - tongSoLuong: lấy đúng soLuongThieu từ Biên bản thiếu hàng
     *    - trangThai: 'Chờ xử lý'
     * 5. Tạo chi tiết mặt hàng trong bảng chitietyeucauxuat (lấy đúng thành phẩm từ maLo bị thiếu).
     * 6. Không sửa Phiếu xuất kho gốc, không sửa Biên bản thiếu hàng gốc.
     * 7. Commit Transaction và trả về thông báo gửi Quản lý kho.
     */
    public function pheDuyetYeuCau($maBienBan, $maNV, $tenNguoiPheDuyet) {
        if (empty($maNV)) {
            return [
                'success'   => false,
                'errorCode' => 'UNAUTHORIZED',
                'message'   => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'
            ];
        }

        if (empty($maBienBan)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_INPUT',
                'message'   => 'Mã yêu cầu / biên bản thiếu hàng không được để trống!'
            ];
        }

        try {
            $this->conn->beginTransaction();

            // 1. Khóa bản ghi bienbanthieuhang (FOR UPDATE)
            $sqlLock = "
                SELECT 
                    bb.maBienBan,
                    bb.maPXK,
                    bb.maLo,
                    bb.soLuongThieu,
                    bb.lyDo,
                    bb.ngayLap,
                    pxk.maLenhDieuPhoi,
                    pxk.nguoiXuat AS nguoiLapPXK,
                    l.maPhieuYeuCau AS maPhieuYeuCauGoc,
                    p_goc.donViYeuCau,
                    p_goc.nguoiYeuCau AS nguoiYeuCauGoc,
                    lotp.maTP,
                    tp.tenTP,
                    tp.donViTinh
                FROM bienbanthieuhang bb
                LEFT JOIN phieuxuatkho pxk ON bb.maPXK = pxk.maPXK
                LEFT JOIN lenhdieuphoixuat l ON pxk.maLenhDieuPhoi = l.maLenh
                LEFT JOIN phieuyeucauxuat p_goc ON l.maPhieuYeuCau = p_goc.maPhieuYeuCau
                LEFT JOIN lothanhpham lotp ON bb.maLo = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                WHERE bb.maBienBan = :maBienBan
                LIMIT 1
                FOR UPDATE
            ";
            $stmtLock = $this->conn->prepare($sqlLock);
            $stmtLock->execute([':maBienBan' => $maBienBan]);
            $yc = $stmtLock->fetch(PDO::FETCH_ASSOC);

            if (!$yc) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'NOT_FOUND',
                    'message'   => "Không tìm thấy yêu cầu xuất bổ sung '{$maBienBan}' trong cơ sở dữ liệu!"
                ];
            }

            // 2. Kiểm tra yêu cầu đã được phê duyệt trước đó chưa (Ngăn tạo trùng & xử lý xung đột đồng thời)
            $maPYCBS = $this->taoMaPhieuYeuCauBoSung($maBienBan);
            $stmtCheckDup = $this->conn->prepare("
                SELECT maPhieuYeuCau, trangThai 
                FROM phieuyeucauxuat 
                WHERE maPhieuYeuCau = :maPYCBS 
                   OR lyDoXuat LIKE :refPattern
                LIMIT 1
                FOR UPDATE
            ");
            $stmtCheckDup->execute([
                ':maPYCBS'    => $maPYCBS,
                ':refPattern' => "%{$maBienBan}%"
            ]);
            $existingPYC = $stmtCheckDup->fetch(PDO::FETCH_ASSOC);

            if ($existingPYC) {
                $this->conn->rollBack();
                return [
                    'success'       => false,
                    'errorCode'     => 'ALREADY_PROCESSED',
                    'requireReload' => true,
                    'message'       => "Yêu cầu xuất bổ sung '{$maBienBan}' đã được xử lý trước đó (Đã tạo Phiếu yêu cầu xuất bổ sung: {$existingPYC['maPhieuYeuCau']}). Hệ thống sẽ tải lại dữ liệu mới nhất!"
                ];
            }

            // 3. Kiểm tra tính hợp lệ của dữ liệu liên quan (PXK gốc, Lô thành phẩm, Số lượng thiếu)
            if (empty($yc['maPXK']) || empty($yc['maLenhDieuPhoi'])) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'INVALID_ORIGINAL_PXK',
                    'message'   => "Dữ liệu không hợp lệ: Không tìm thấy thông tin Phiếu xuất kho gốc '{$yc['maPXK']}' liên kết với yêu cầu '{$maBienBan}'!"
                ];
            }

            if (empty($yc['maTP']) || empty($yc['tenTP'])) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'INVALID_PRODUCT',
                    'message'   => "Dữ liệu không hợp lệ: Không xác định được thành phẩm từ mã lô '{$yc['maLo']}'!"
                ];
            }

            $soLuongBoSung = (float)$yc['soLuongThieu'];
            if ($soLuongBoSung <= 0) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'INVALID_QUANTITY',
                    'message'   => "Dữ liệu không hợp lệ: Số lượng đề nghị xuất bổ sung phải lớn hơn 0!"
                ];
            }

            $donViNhan = !empty($yc['donViYeuCau']) ? $yc['donViYeuCau'] : 'Đơn vị nhận theo PXK ' . $yc['maPXK'];
            $nguoiYeuCau = !empty($yc['nguoiLapPXK'])
                ? $yc['nguoiLapPXK']
                : (!empty($yc['nguoiYeuCauGoc']) ? $yc['nguoiYeuCauGoc'] : $tenNguoiPheDuyet);

            // Nội dung lý do xuất của Phiếu yêu cầu xuất bổ sung mới: tham chiếu rõ Phiếu xuất kho gốc và Biên bản thiếu hàng
            $lyDoGoc = !empty($yc['lyDo']) ? trim($yc['lyDo']) : 'Bù hàng thiếu khi giao nhận';
            $lyDoXuatMoi = "Xuất bổ sung theo {$yc['maBienBan']} (Tham chiếu PXK gốc: {$yc['maPXK']}) - {$lyDoGoc}";
            if (mb_strlen($lyDoXuatMoi, 'UTF-8') > 255) {
                $lyDoXuatMoi = mb_substr($lyDoXuatMoi, 0, 252, 'UTF-8') . '...';
            }

            // 4. Tạo Phiếu yêu cầu xuất bổ sung ở trạng thái 'Chờ xử lý' trong bảng phieuyeucauxuat
            $sqlInsertPYC = "
                INSERT INTO phieuyeucauxuat (
                    maPhieuYeuCau, loaiYeuCau, donViYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai
                ) VALUES (
                    :maPhieuYeuCau, 'TP', :donViYeuCau, CURDATE(), :nguoiYeuCau, :lyDoXuat, :tongSoLuong, 'Chờ xử lý'
                )
            ";
            $stmtInsertPYC = $this->conn->prepare($sqlInsertPYC);
            $stmtInsertPYC->execute([
                ':maPhieuYeuCau' => $maPYCBS,
                ':donViYeuCau'   => $donViNhan,
                ':nguoiYeuCau'   => $nguoiYeuCau,
                ':lyDoXuat'      => $lyDoXuatMoi,
                ':tongSoLuong'   => $soLuongBoSung
            ]);

            // 5. Tạo Chi tiết phiếu yêu cầu xuất bổ sung trong bảng chitietyeucauxuat
            $maChiTietBS = $this->taoMaChiTietYeuCauBoSung($maBienBan);
            $sqlInsertCT = "
                INSERT INTO chitietyeucauxuat (
                    maChiTiet, maPhieuYeuCau, maMatHang, tenMatHang, soLuongYeuCau, donViTinh
                ) VALUES (
                    :maChiTiet, :maPhieuYeuCau, :maMatHang, :tenMatHang, :soLuongYeuCau, :donViTinh
                )
            ";
            $stmtInsertCT = $this->conn->prepare($sqlInsertCT);
            $stmtInsertCT->execute([
                ':maChiTiet'     => $maChiTietBS,
                ':maPhieuYeuCau' => $maPYCBS,
                ':maMatHang'     => $yc['maTP'],
                ':tenMatHang'    => $yc['tenTP'],
                ':soLuongYeuCau' => $soLuongBoSung,
                ':donViTinh'     => $yc['donViTinh'] ?: 'Hộp'
            ]);

            // 6. Commit Transaction
            $this->conn->commit();

            return [
                'success'             => true,
                'maBienBan'           => $maBienBan,
                'maPhieuYeuCauBoSung' => $maPYCBS,
                'maPXKGoc'            => $yc['maPXK'],
                'notifyWarehouseMgr'  => true,
                'message'             => "Phê duyệt thành công! Đã tạo Phiếu yêu cầu xuất bổ sung {$maPYCBS} (tham chiếu PXK gốc {$yc['maPXK']}) ở trạng thái 'Chờ xử lý' và gửi thông báo đến Quản lý kho."
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Lỗi mPheDuyetXuatBoSung::pheDuyetYeuCau: " . $e->getMessage());
            return [
                'success'   => false,
                'errorCode' => 'DB_TRANSACTION_ERROR',
                'message'   => 'Thao tác phê duyệt thất bại do lỗi cơ sở dữ liệu (Đã rollback toàn bộ thay đổi): ' . $e->getMessage()
            ];
        }
    }

    /**
     * TỪ CHỐI YÊU CẦU XUẤT BỔ SUNG (MỤC 9 & 11)
     * Kiểm tra:
     * 1. Quyền người dùng.
     * 2. Lý do từ chối bắt buộc, không vượt quá 255 ký tự và không chứa mã độc.
     * 3. Kiểm tra trạng thái yêu cầu mới nhất trong CSDL.
     * 4. Kiểm tra khả năng lưu kết quả từ chối và lý do từ chối của schema hiện tại:
     *    - Tuân thủ tuyệt đối Mục 2.2, 2.3, 2.4 & Mục 9:
     *      + Không tự ý thêm cột/bảng vào database.
     *      + Không sửa dữ liệu Biên bản thiếu hàng gốc.
     *      + Không ghi nhét lý do từ chối hoặc trạng thái vào cột `lyDo` hay `lyDoXuat` sai mục đích.
     *    - Nếu bảng `bienbanthieuhang` chưa có cột `trangThai` / `lyDoTuChoi` và chưa có bảng `phieupheduyet`,
     *      hệ thống báo cáo rõ ngoại lệ `SCHEMA_NOT_SUPPORTED` để không làm hỏng dữ liệu gốc.
     */
    public function tuChoiYeuCau($maBienBan, $lyDoTuChoi, $maNV) {
        if (empty($maNV)) {
            return [
                'success'   => false,
                'errorCode' => 'UNAUTHORIZED',
                'message'   => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'
            ];
        }

        if (empty($maBienBan)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_INPUT',
                'message'   => 'Mã yêu cầu cần từ chối không được để trống!'
            ];
        }

        // Kiểm tra lý do từ chối bắt buộc và giới hạn ký tự (Luồng 5.1 & 8.1)
        $lyDoClean = trim($lyDoTuChoi ?? '');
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

        if (preg_match('/<\s*script/i', $lyDoClean)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_CONTENT',
                'message'   => 'Nội dung lý do từ chối chứa ký tự hoặc thẻ không hợp lệ!'
            ];
        }

        try {
            // Kiểm tra trạng thái yêu cầu mới nhất từ CSDL
            $yc = $this->getChiTietYeuCau($maBienBan);
            if (!$yc) {
                return [
                    'success'   => false,
                    'errorCode' => 'NOT_FOUND',
                    'message'   => "Không tìm thấy yêu cầu xuất bổ sung '{$maBienBan}' trong cơ sở dữ liệu!"
                ];
            }

            if ($yc['isDaPheDuyet']) {
                return [
                    'success'       => false,
                    'errorCode'     => 'ALREADY_PROCESSED',
                    'requireReload' => true,
                    'message'       => "Yêu cầu '{$maBienBan}' đã được xử lý trước đó (Phiếu xuất bổ sung: {$yc['maPhieuYeuCauBoSung']}). Hệ thống sẽ tải lại dữ liệu!"
                ];
            }

            // Kiểm tra thực tế trong CSDL xem có bảng phieupheduyet hoặc cột trangThai/lyDoTuChoi trong bienbanthieuhang không
            $stmtCols = $this->conn->query("SHOW COLUMNS FROM bienbanthieuhang");
            $cols = $stmtCols->fetchAll(PDO::FETCH_COLUMN);
            $hasStatusCol = in_array('trangThai', $cols, true);
            $hasRejectReasonCol = in_array('lyDoTuChoi', $cols, true);

            if (!$hasStatusCol || !$hasRejectReasonCol) {
                // Tuân thủ Mục 2.4, 9 & 11: Không ghi đè vào cột lyDo của biên bản thiếu hàng gốc, không tự ý ALTER TABLE
                return [
                    'success'   => false,
                    'errorCode' => 'SCHEMA_NOT_SUPPORTED',
                    'message'   => "Cấu trúc CSDL hiện tại (bảng 'bienbanthieuhang') chưa có trường 'trangThai' và 'lyDoTuChoi' (và chưa có bảng 'phieupheduyet') để lưu kết quả từ chối mà không làm thay đổi nội dung Biên bản thiếu hàng gốc. Dữ liệu gốc được giữ nguyên an toàn!"
                ];
            }

            // Nếu sau này CSDL được bổ sung cột trangThai & lyDoTuChoi thì tự động thực thi UPDATE chuẩn trong Transaction
            $this->conn->beginTransaction();
            $stmtUpdate = $this->conn->prepare("
                UPDATE bienbanthieuhang 
                SET trangThai = 'Đã từ chối', lyDoTuChoi = :lyDoTuChoi 
                WHERE maBienBan = :maBienBan
            ");
            $stmtUpdate->execute([
                ':lyDoTuChoi' => $lyDoClean,
                ':maBienBan'  => $maBienBan
            ]);
            $this->conn->commit();

            return [
                'success' => true,
                'message' => "Đã từ chối yêu cầu xuất bổ sung '{$maBienBan}' và gửi thông báo cho Quản lý kho."
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Lỗi mPheDuyetXuatBoSung::tuChoiYeuCau: " . $e->getMessage());
            return [
                'success'   => false,
                'errorCode' => 'DB_ERROR',
                'message'   => 'Lỗi cơ sở dữ liệu khi xử lý từ chối: ' . $e->getMessage()
            ];
        }
    }
}
