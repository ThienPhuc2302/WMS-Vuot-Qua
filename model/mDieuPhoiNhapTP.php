<?php
/**
 * =========================================================================
 * MODEL: mDieuPhoiNhapTP
 * Chức năng: Điều phối nhập thành phẩm (UC 3.1 - Module 3)
 * Use Case: UC 3.1 - Điều phối nhập thành phẩm
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * CSDL: quanlykho_vuotqua (phieuyeucaunhap, chitietyeucaunhap, lothanhpham, thanhpham, kehoachsanxuat, kho, lenhdieuphoinhap)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */

class mDieuPhoiNhapTP {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua!");
        }
    }

    /**
     * Lấy danh sách phiếu yêu cầu nhập thành phẩm kèm chi tiết các lô TP
     */
    public function getDSPhieuChoDieuPhoi() {
        $sqlPhieu = "
            SELECT
                pycn.maPhieuYeuCau,
                pycn.ngayYeuCau,
                pycn.ngayGiaoDuKien,
                pycn.nguoiYeuCau,
                pycn.loaiYeuCau,
                pycn.maKeHoach,
                pycn.maChungTuGoc,
                pycn.trangThai,
                khsx.maPhanXuong
            FROM phieuyeucaunhap pycn
            LEFT JOIN kehoachsanxuat khsx ON pycn.maKeHoach = khsx.maKeHoach
            WHERE (
                pycn.loaiYeuCau = 'Nhập thành phẩm từ sản xuất'
                OR EXISTS (
                    SELECT 1 FROM chitietyeucaunhap ct
                    WHERE ct.maPhieuYeuCau = pycn.maPhieuYeuCau AND ct.maTP IS NOT NULL
                )
            )
            AND (
                pycn.trangThai IN (
                    'Đã kiểm định - Đạt',
                    'Đã kiểm định - Không đạt',
                    'Đang điều phối',
                    'Đã điều phối'
                )
                OR EXISTS (
                    SELECT 1
                    FROM chitietyeucaunhap ct2
                    INNER JOIN lothanhpham ltp2 ON ct2.maLo = ltp2.maLoTP
                    WHERE ct2.maPhieuYeuCau = pycn.maPhieuYeuCau
                      AND ltp2.trangThaiKiemDinh IN ('Đạt', 'Không đạt')
                )
            )
            ORDER BY
                CASE WHEN pycn.trangThai = 'Đã điều phối' THEN 1 ELSE 0 END ASC,
                pycn.ngayYeuCau DESC,
                pycn.maPhieuYeuCau DESC
        ";

        $stmt = $this->conn->query($sqlPhieu);
        $dsPhieu = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($dsPhieu)) {
            return [];
        }

        $sqlLo = "
            SELECT
                ct.maChiTiet,
                ct.maPhieuYeuCau,
                ct.maTP,
                tp.tenTP,
                tp.loaiKhoBaoQuan,
                ct.soLuongYeuCau,
                ct.donViTinh,
                COALESCE(ct.quyCachDongGoi, tp.quyCachDongGoi) AS quyCachDongGoi,
                ct.maLo AS maLoTP,
                ct.trangThai,
                ltp.ngaySanXuat,
                ltp.hanSuDung,
                ltp.soLuongLo,
                COALESCE(ltp.trangThaiKiemDinh, 'Chờ kiểm định') AS trangThaiKiemDinh,
                ldp.maLenhDieuPhoi,
                ctdp.maChiTiet AS maChiTietLenh,
                ctdp.maKhoTiepNhan,
                ctdp.trangThai AS trangThaiLenh,
                ldp.lyDoGiaiTrinh AS lenhGhiChu
            FROM chitietyeucaunhap ct
            INNER JOIN thanhpham tp ON ct.maTP = tp.maTP
            LEFT JOIN lothanhpham ltp ON ct.maLo = ltp.maLoTP
            LEFT JOIN chitietdieuphoinhap ctdp
                ON ctdp.maLoTP = ct.maLo
                AND ctdp.trangThai <> 'Đã hủy'
            LEFT JOIN lenhdieuphoinhap ldp
                ON ldp.maLenhDieuPhoi = ctdp.maLenhDieuPhoi
                AND ldp.maPhieuYeuCau = ct.maPhieuYeuCau
                AND ldp.trangThai <> 'Đã hủy'
            WHERE ct.maPhieuYeuCau = :maPhieu
              AND ct.maTP IS NOT NULL
            ORDER BY ct.maChiTiet ASC
        ";
        $stmtLo = $this->conn->prepare($sqlLo);

        foreach ($dsPhieu as &$phieu) {
            $stmtLo->execute([':maPhieu' => $phieu['maPhieuYeuCau']]);
            $dsLo = $stmtLo->fetchAll(PDO::FETCH_ASSOC);

            $tongSoLo = count($dsLo);
            $soLoDaKiemDinh = 0;
            $ghiChuLenh = '';

            foreach ($dsLo as &$lo) {
                $lo['soLuongYeuCau'] = (float)$lo['soLuongYeuCau'];
                $lo['soLuongLo'] = isset($lo['soLuongLo']) ? (float)$lo['soLuongLo'] : $lo['soLuongYeuCau'];
                if ($lo['trangThaiKiemDinh'] === 'Đạt' || $lo['trangThaiKiemDinh'] === 'Không đạt') {
                    $soLoDaKiemDinh++;
                }
                if ($ghiChuLenh === '' && !empty($lo['lenhGhiChu'])) {
                    $ghiChuLenh = $lo['lenhGhiChu'];
                }
            }
            unset($lo);

            $phieu['dsLo'] = $dsLo;
            $phieu['tongSoLo'] = $tongSoLo;
            $phieu['soLoDaKiemDinh'] = $soLoDaKiemDinh;
            $phieu['lyDoGiaiTrinh'] = $ghiChuLenh;
        }
        unset($phieu);

        return $dsPhieu;
    }

    /**
     * Lấy danh sách kho tiếp nhận thành phẩm & hàng lỗi đang hoạt động
     * Kèm sức chứa còn trống dự kiến = sucChuaToiDa - sucChuaHienTai - SUM(lenhdieuphoinhap.soLuongPhanBo WHERE trangThai = 'Chờ nhập kho')
     */
    public function getDSKhoTiepNhanHoatDong() {
        $sql = "
            SELECT
                k.maKho,
                k.tenKho,
                k.loaiKho,
                k.dieuKienBaoQuan,
                k.diaChi,
                k.sucChuaToiDa,
                k.sucChuaHienTai,
                COALESCE(pending.slChoNhap, 0) AS sucChuaChoNhap,
                GREATEST(0, k.sucChuaToiDa - k.sucChuaHienTai - COALESCE(pending.slChoNhap, 0)) AS sucChuaConLai,
                (SELECT GROUP_CONCAT(DISTINCT nv_k.hoTen ORDER BY nv_k.hoTen SEPARATOR ', ') FROM nhanvien nv_k WHERE nv_k.maKho = k.maKho) AS nguoiPhuTrachKho,
                k.trangThai
            FROM kho k
            LEFT JOIN (
                SELECT maKhoTiepNhan, COALESCE(SUM(soLuongPhanBo), 0) AS slChoNhap
                FROM chitietdieuphoinhap
                WHERE trangThai = 'Chờ nhập kho'
                GROUP BY maKhoTiepNhan
            ) pending ON pending.maKhoTiepNhan = k.maKho
            WHERE k.trangThai = 'Hoạt động'
              AND k.loaiKho IN ('Kho Thành phẩm', 'Kho Hàng lỗi')
            ORDER BY
                CASE WHEN k.loaiKho = 'Kho Thành phẩm' THEN 0 ELSE 1 END ASC,
                k.maKho ASC
        ";
        $stmt = $this->conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['sucChuaToiDa']   = (int)$row['sucChuaToiDa'];
            $row['sucChuaHienTai'] = (int)$row['sucChuaHienTai'];
            $row['sucChuaChoNhap'] = (float)$row['sucChuaChoNhap'];
            $row['sucChuaConLai']  = (float)$row['sucChuaConLai'];
        }
        unset($row);

        return $rows;
    }

    /**
     * Lấy toàn bộ danh sách Lệnh điều phối nhập thành phẩm đã ban hành (Tab 2)
     */
    public function getDanhSachLenhDieuPhoiTP() {
        $sql = "
            SELECT
                ldp.maLenhDieuPhoi,
                ctdp.maChiTiet AS maChiTietLenh,
                ldp.maPhieuYeuCau,
                ctdp.maLoTP,
                tp.maTP,
                tp.tenTP,
                tp.donViTinh,
                ctdp.maKhoTiepNhan,
                k.tenKho,
                (SELECT GROUP_CONCAT(DISTINCT nv_k.hoTen ORDER BY nv_k.hoTen SEPARATOR ', ') FROM nhanvien nv_k WHERE nv_k.maKho = k.maKho) AS nguoiPhuTrachKho,
                ctdp.soLuongPhanBo,
                ldp.ngayDieuPhoi,
                ldp.nguoiDieuPhoi,
                COALESCE(nv.hoTen, tk.tenDangNhap, ldp.nguoiDieuPhoi) AS tenNguoiDieuPhoi,
                ldp.lyDoGiaiTrinh,
                ctdp.trangThai,
                ldp.trangThai AS trangThaiLenh
            FROM chitietdieuphoinhap ctdp
            INNER JOIN lenhdieuphoinhap ldp ON ctdp.maLenhDieuPhoi = ldp.maLenhDieuPhoi
            INNER JOIN lothanhpham ltp ON ctdp.maLoTP = ltp.maLoTP
            INNER JOIN thanhpham tp ON ltp.maTP = tp.maTP
            LEFT JOIN kho k ON ctdp.maKhoTiepNhan = k.maKho
            LEFT JOIN nhanvien nv ON ldp.nguoiDieuPhoi = nv.maNV
            LEFT JOIN taikhoan tk ON ldp.nguoiDieuPhoi = tk.maNV
            WHERE ctdp.maLoTP IS NOT NULL
            ORDER BY ldp.ngayDieuPhoi DESC, ldp.maLenhDieuPhoi DESC, ctdp.maChiTiet ASC
        ";
        $stmt = $this->conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['soLuongPhanBo'] = (float)$row['soLuongPhanBo'];
        }
        unset($row);

        return $rows;
    }

    /**
     * Lưu phân bổ điều phối nhập thành phẩm (Transaction toàn vẹn)
     *
     * @return array ['dsMaLenh' => string[], 'trangThaiPhieu' => string]
     */
    public function luuDieuPhoiNhap($maPhieuYeuCau, array $dsPhanBo, $nguoiDieuPhoi, $lyDoGiaiTrinh = '') {
        if (empty($maPhieuYeuCau)) {
            throw new Exception("Thiếu mã phiếu yêu cầu nhập cần điều phối!");
        }
        if (empty($dsPhanBo)) {
            throw new Exception("Danh sách phân bổ lô thành phẩm không được để trống!");
        }
        if (empty($nguoiDieuPhoi)) {
            throw new Exception("Không xác định được mã nhân viên điều phối từ phiên đăng nhập!");
        }

        $this->conn->beginTransaction();
        try {
            // 1. Khóa phiếu yêu cầu nhập
            $stmtPhieu = $this->conn->prepare("
                SELECT maPhieuYeuCau, trangThai
                FROM phieuyeucaunhap
                WHERE maPhieuYeuCau = :maPhieu
                FOR UPDATE
            ");
            $stmtPhieu->execute([':maPhieu' => $maPhieuYeuCau]);
            $phieu = $stmtPhieu->fetch(PDO::FETCH_ASSOC);

            if (!$phieu) {
                throw new Exception("Không tìm thấy phiếu yêu cầu nhập '{$maPhieuYeuCau}' trong hệ thống!");
            }
            if (in_array($phieu['trangThai'], ['Đã điều phối', 'Hoàn tất', 'Đã hủy'], true)) {
                throw new Exception("Phiếu '{$maPhieuYeuCau}' đang ở trạng thái '{$phieu['trangThai']}', không thể điều phối lại!");
            }

            // 2. Chuẩn bị truy vấn khóa kho & kiểm tra sức chứa còn trống dự kiến
            $stmtKho = $this->conn->prepare("
                SELECT maKho, tenKho, loaiKho, dieuKienBaoQuan, sucChuaToiDa, sucChuaHienTai, trangThai
                FROM kho
                WHERE maKho = :maKho
                FOR UPDATE
            ");
            $stmtPendingKho = $this->conn->prepare("
                SELECT COALESCE(SUM(soLuongPhanBo), 0)
                FROM chitietdieuphoinhap
                WHERE maKhoTiepNhan = :maKho
                  AND trangThai = 'Chờ nhập kho'
                FOR UPDATE
            ");
            $khoCache = [];
            $tongCongDonKho = [];

            // 3. Chuẩn bị các câu lệnh truy vấn/cập nhật
            $stmtCheckLo = $this->conn->prepare("
                SELECT
                    ct.maChiTiet,
                    ct.soLuongYeuCau,
                    ct.trangThai AS chiTietTrangThai,
                    ltp.maLoTP,
                    tp.tenTP,
                    tp.loaiKhoBaoQuan,
                    COALESCE(ltp.trangThaiKiemDinh, 'Chờ kiểm định') AS trangThaiKiemDinh
                FROM chitietyeucaunhap ct
                INNER JOIN lothanhpham ltp ON ct.maLo = ltp.maLoTP
                INNER JOIN thanhpham tp ON ct.maTP = tp.maTP
                WHERE ct.maPhieuYeuCau = :maPhieu
                  AND ct.maLo = :maLoTP
                FOR UPDATE
            ");

            $stmtInsertLenh = $this->conn->prepare("
                INSERT INTO lenhdieuphoinhap (
                    maLenhDieuPhoi,
                    maPhieuYeuCau,
                    ngayDieuPhoi,
                    nguoiDieuPhoi,
                    lyDoGiaiTrinh,
                    trangThai
                ) VALUES (
                    :maLenhDieuPhoi,
                    :maPhieuYeuCau,
                    NOW(),
                    :nguoiDieuPhoi,
                    :lyDoGiaiTrinh,
                    'Chờ nhập kho'
                )
            ");

            $stmtInsertCT = $this->conn->prepare("
                INSERT INTO chitietdieuphoinhap (
                    maChiTiet,
                    maLenhDieuPhoi,
                    maLoNL,
                    maLoTP,
                    maKhoTiepNhan,
                    soLuongPhanBo,
                    trangThai
                ) VALUES (
                    :maChiTiet,
                    :maLenhDieuPhoi,
                    NULL,
                    :maLoTP,
                    :maKhoTiepNhan,
                    :soLuongPhanBo,
                    'Chờ nhập kho'
                )
            ");

            $stmtUpdateCT = $this->conn->prepare("
                UPDATE chitietyeucaunhap
                SET trangThai = 'Đã điều phối'
                WHERE maChiTiet = :maChiTiet
            ");

            $stmtUpdateLoTP = $this->conn->prepare("
                UPDATE lothanhpham
                SET trangThai = 'Chờ nhập kho'
                WHERE maLoTP = :maLoTP
            ");

            // Tính số thứ tự mã lệnh LDPN_YYYYMMDD_NNN trong ngày -> tạo ĐÚNG 1 LỆNH DUY NHẤT cho cả phiếu
            $todayPrefix = 'LDPN_' . date('Ymd') . '_';
            $stmtMaxSeq = $this->conn->prepare("
                SELECT MAX(CAST(SUBSTRING_INDEX(maLenhDieuPhoi, '_', -1) AS UNSIGNED)) AS maxSeq
                FROM lenhdieuphoinhap
                WHERE maLenhDieuPhoi LIKE :prefix
                FOR UPDATE
            ");
            $stmtMaxSeq->execute([':prefix' => $todayPrefix . '%']);
            $seq = (int)($stmtMaxSeq->fetchColumn() ?: 0) + 1;
            $maLenhMoi = $todayPrefix . str_pad((string)$seq, 3, '0', STR_PAD_LEFT);

            $stmtMaxCTSeq = $this->conn->prepare("
                SELECT COALESCE(MAX(CAST(SUBSTRING(maChiTiet, 7) AS UNSIGNED)), 0)
                FROM chitietdieuphoinhap
                WHERE maChiTiet REGEXP '^CTDPN_[0-9]+$'
                FOR UPDATE
            ");
            $stmtMaxCTSeq->execute();
            $ctSeq = (int)$stmtMaxCTSeq->fetchColumn();

            $dsMaLenhMoi = [];
            $ghiChuClean = trim((string)$lyDoGiaiTrinh);
            $ghiChuValue = ($ghiChuClean === '') ? null : $ghiChuClean;
            $headerInserted = false;

            foreach ($dsPhanBo as $item) {
                $maLoTP = trim((string)($item['maLoTP'] ?? ''));
                $maKhoTiepNhan = trim((string)($item['maKhoTiepNhan'] ?? ''));

                if ($maLoTP === '' || $maKhoTiepNhan === '') {
                    throw new Exception("Vui lòng chọn đầy đủ kho tiếp nhận cho tất cả các lô thành phẩm đã kiểm định.");
                }

                $stmtCheckLo->execute([
                    ':maPhieu' => $maPhieuYeuCau,
                    ':maLoTP'  => $maLoTP
                ]);
                $loRow = $stmtCheckLo->fetch(PDO::FETCH_ASSOC);

                if (!$loRow) {
                    throw new Exception("Không tìm thấy lô thành phẩm '{$maLoTP}' trong phiếu '{$maPhieuYeuCau}'!");
                }

                $qcStatus = $loRow['trangThaiKiemDinh'];
                if ($qcStatus !== 'Đạt' && $qcStatus !== 'Không đạt') {
                    throw new Exception("Lô '{$maLoTP}' đang ở trạng thái '{$qcStatus}', chưa được phép điều phối!");
                }

                if (in_array($loRow['chiTietTrangThai'], ['Chờ nhập kho', 'Hoàn tất nhập kho', 'Đã điều phối'], true)) {
                    throw new Exception("Lô '{$maLoTP}' đã được điều phối trước đó!");
                }

                if (!isset($khoCache[$maKhoTiepNhan])) {
                    $stmtKho->execute([':maKho' => $maKhoTiepNhan]);
                    $khoRow = $stmtKho->fetch(PDO::FETCH_ASSOC);
                    if (!$khoRow || $khoRow['trangThai'] !== 'Hoạt động' || !in_array($khoRow['loaiKho'], ['Kho Thành phẩm', 'Kho Hàng lỗi'], true)) {
                        throw new Exception("Kho tiếp nhận '{$maKhoTiepNhan}' không tồn tại hoặc không ở trạng thái Hoạt động!");
                    }
                    $stmtPendingKho->execute([':maKho' => $maKhoTiepNhan]);
                    $khoRow['slChoNhap'] = (float)$stmtPendingKho->fetchColumn();
                    $khoCache[$maKhoTiepNhan] = $khoRow;
                }
                $khoInfo = $khoCache[$maKhoTiepNhan];

                $loaiKho = $khoInfo['loaiKho'];
                if ($qcStatus === 'Đạt' && $loaiKho !== 'Kho Thành phẩm') {
                    throw new Exception("Lô '{$maLoTP}' đạt chuẩn bắt buộc phải điều phối về Kho Thành phẩm.");
                }
                if ($qcStatus === 'Đạt') {
                    $reqCondition = $loRow['loaiKhoBaoQuan'] ?? 'Thường';
                    $khoCondition = $khoInfo['dieuKienBaoQuan'] ?? 'Thường';
                    if ($khoCondition !== $reqCondition) {
                        throw new Exception(
                            "Lô '{$maLoTP}' ({$loRow['tenTP']}) yêu cầu điều kiện bảo quản '{$reqCondition}', " .
                            "không thể điều phối vào {$khoInfo['tenKho']} (điều kiện: '{$khoCondition}')."
                        );
                    }
                }
                if ($qcStatus === 'Không đạt' && $loaiKho !== 'Kho Hàng lỗi') {
                    throw new Exception("Lô '{$maLoTP}' không đạt chuẩn bắt buộc phải điều phối về Kho Hàng lỗi.");
                }

                $soLuongPhanBo = (float)$loRow['soLuongYeuCau'];
                $daCapTrongPhien = $tongCongDonKho[$maKhoTiepNhan] ?? 0.0;
                $sucChuaConLai = (float)$khoInfo['sucChuaToiDa'] - (float)$khoInfo['sucChuaHienTai'] - (float)$khoInfo['slChoNhap'] - $daCapTrongPhien;
                if ($sucChuaConLai + 0.001 < $soLuongPhanBo) {
                    throw new Exception(
                        "Sức chứa còn lại của {$khoInfo['tenKho']} (" . number_format(max(0, $sucChuaConLai), 2, ',', '.') . ") " .
                        "không đủ cho lô '{$maLoTP}' (" . number_format($soLuongPhanBo, 2, ',', '.') . ")."
                    );
                }
                $tongCongDonKho[$maKhoTiepNhan] = round($daCapTrongPhien + $soLuongPhanBo, 2);

                if (!$headerInserted) {
                    $stmtInsertLenh->execute([
                        ':maLenhDieuPhoi' => $maLenhMoi,
                        ':maPhieuYeuCau'  => $maPhieuYeuCau,
                        ':nguoiDieuPhoi'  => $nguoiDieuPhoi,
                        ':lyDoGiaiTrinh'  => $ghiChuValue
                    ]);
                    $headerInserted = true;
                    $dsMaLenhMoi[] = $maLenhMoi;
                }

                $ctSeq++;
                $maChiTietLenh = 'CTDPN_' . str_pad((string)$ctSeq, 5, '0', STR_PAD_LEFT);
                $stmtInsertCT->execute([
                    ':maChiTiet'      => $maChiTietLenh,
                    ':maLenhDieuPhoi' => $maLenhMoi,
                    ':maLoTP'         => $maLoTP,
                    ':maKhoTiepNhan'  => $maKhoTiepNhan,
                    ':soLuongPhanBo'  => $soLuongPhanBo
                ]);

                $stmtUpdateCT->execute([':maChiTiet' => $loRow['maChiTiet']]);
                $stmtUpdateLoTP->execute([':maLoTP' => $maLoTP]);
            }

            // 4. Kiểm tra còn dòng nào chưa điều phối trong phiếu không (vd lô đang chờ kiểm định)
            $stmtRemain = $this->conn->prepare("
                SELECT COUNT(*)
                FROM chitietyeucaunhap
                WHERE maPhieuYeuCau = :maPhieu
                  AND trangThai = 'Chờ xử lý'
            ");
            $stmtRemain->execute([':maPhieu' => $maPhieuYeuCau]);
            $remainCount = (int)$stmtRemain->fetchColumn();

            $trangThaiPhieuMoi = ($remainCount === 0) ? 'Đã điều phối' : 'Đang điều phối';

            $stmtUpdatePhieu = $this->conn->prepare("
                UPDATE phieuyeucaunhap
                SET trangThai = :trangThai
                WHERE maPhieuYeuCau = :maPhieu
            ");
            $stmtUpdatePhieu->execute([
                ':trangThai' => $trangThaiPhieuMoi,
                ':maPhieu'   => $maPhieuYeuCau
            ]);

            $this->conn->commit();

            return [
                'dsMaLenh'       => $dsMaLenhMoi,
                'trangThaiPhieu' => $trangThaiPhieuMoi
            ];
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}
