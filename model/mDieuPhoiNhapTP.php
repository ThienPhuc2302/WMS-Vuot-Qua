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
                ldp.maKhoTiepNhan,
                ldp.trangThai AS trangThaiLenh,
                ldp.lyDoGiaiTrinh AS lenhGhiChu
            FROM chitietyeucaunhap ct
            INNER JOIN thanhpham tp ON ct.maTP = tp.maTP
            LEFT JOIN lothanhpham ltp ON ct.maLo = ltp.maLoTP
            LEFT JOIN lenhdieuphoinhap ldp
                ON ldp.maPhieuYeuCau = ct.maPhieuYeuCau
                AND ldp.maLoTP = ct.maLo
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
     */
    public function getDSKhoTiepNhanHoatDong() {
        $sql = "
            SELECT
                maKho,
                tenKho,
                loaiKho,
                dieuKienBaoQuan,
                diaChi,
                sucChuaToiDa,
                sucChuaHienTai,
                trangThai
            FROM kho
            WHERE trangThai = 'Hoạt động'
              AND loaiKho IN ('Kho Thành phẩm', 'Kho Hàng lỗi')
            ORDER BY
                CASE WHEN loaiKho = 'Kho Thành phẩm' THEN 0 ELSE 1 END ASC,
                maKho ASC
        ";
        $stmt = $this->conn->query($sql);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['sucChuaToiDa'] = (int)$row['sucChuaToiDa'];
            $row['sucChuaHienTai'] = (int)$row['sucChuaHienTai'];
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

            // 2. Lấy map kho hoạt động
            $stmtKho = $this->conn->query("
                SELECT maKho, tenKho, loaiKho
                FROM kho
                WHERE trangThai = 'Hoạt động'
                  AND loaiKho IN ('Kho Thành phẩm', 'Kho Hàng lỗi')
            ");
            $khoMap = [];
            foreach ($stmtKho->fetchAll(PDO::FETCH_ASSOC) as $k) {
                $khoMap[$k['maKho']] = $k;
            }

            // 3. Chuẩn bị các câu lệnh truy vấn/cập nhật
            $stmtCheckLo = $this->conn->prepare("
                SELECT
                    ct.maChiTiet,
                    ct.soLuongYeuCau,
                    ct.trangThai AS chiTietTrangThai,
                    ltp.maLoTP,
                    COALESCE(ltp.trangThaiKiemDinh, 'Chờ kiểm định') AS trangThaiKiemDinh
                FROM chitietyeucaunhap ct
                INNER JOIN lothanhpham ltp ON ct.maLo = ltp.maLoTP
                WHERE ct.maPhieuYeuCau = :maPhieu
                  AND ct.maLo = :maLoTP
                FOR UPDATE
            ");

            $stmtInsertLenh = $this->conn->prepare("
                INSERT INTO lenhdieuphoinhap (
                    maLenhDieuPhoi,
                    maPhieuYeuCau,
                    maLoNL,
                    maLoTP,
                    maKhoTiepNhan,
                    soLuongPhanBo,
                    ngayDieuPhoi,
                    nguoiDieuPhoi,
                    lyDoGiaiTrinh,
                    trangThai
                ) VALUES (
                    :maLenhDieuPhoi,
                    :maPhieuYeuCau,
                    NULL,
                    :maLoTP,
                    :maKhoTiepNhan,
                    :soLuongPhanBo,
                    NOW(),
                    :nguoiDieuPhoi,
                    :lyDoGiaiTrinh,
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

            // Tính số thứ tự mã lệnh LDPN_YYYYMMDD_NNN trong ngày
            $todayPrefix = 'LDPN_' . date('Ymd') . '_';
            $stmtMaxSeq = $this->conn->prepare("
                SELECT MAX(CAST(SUBSTRING_INDEX(maLenhDieuPhoi, '_', -1) AS UNSIGNED)) AS maxSeq
                FROM lenhdieuphoinhap
                WHERE maLenhDieuPhoi LIKE :prefix
                FOR UPDATE
            ");
            $stmtMaxSeq->execute([':prefix' => $todayPrefix . '%']);
            $seq = (int)($stmtMaxSeq->fetchColumn() ?: 0);

            $dsMaLenhMoi = [];
            $ghiChuClean = trim((string)$lyDoGiaiTrinh);
            $ghiChuValue = ($ghiChuClean === '') ? null : $ghiChuClean;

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

                if (!isset($khoMap[$maKhoTiepNhan])) {
                    throw new Exception("Kho tiếp nhận '{$maKhoTiepNhan}' không tồn tại hoặc không ở trạng thái Hoạt động!");
                }

                $loaiKho = $khoMap[$maKhoTiepNhan]['loaiKho'];
                if ($qcStatus === 'Đạt' && $loaiKho !== 'Kho Thành phẩm') {
                    throw new Exception("Lô '{$maLoTP}' đạt chuẩn bắt buộc phải điều phối về Kho Thành phẩm.");
                }
                if ($qcStatus === 'Không đạt' && $loaiKho !== 'Kho Hàng lỗi') {
                    throw new Exception("Lô '{$maLoTP}' không đạt chuẩn bắt buộc phải điều phối về Kho Hàng lỗi.");
                }

                $seq++;
                $maLenhMoi = $todayPrefix . str_pad((string)$seq, 3, '0', STR_PAD_LEFT);
                $soLuongPhanBo = (float)$loRow['soLuongYeuCau'];

                $stmtInsertLenh->execute([
                    ':maLenhDieuPhoi' => $maLenhMoi,
                    ':maPhieuYeuCau'  => $maPhieuYeuCau,
                    ':maLoTP'         => $maLoTP,
                    ':maKhoTiepNhan'  => $maKhoTiepNhan,
                    ':soLuongPhanBo'  => $soLuongPhanBo,
                    ':nguoiDieuPhoi'  => $nguoiDieuPhoi,
                    ':lyDoGiaiTrinh'  => $ghiChuValue
                ]);

                $stmtUpdateCT->execute([':maChiTiet' => $loRow['maChiTiet']]);
                $stmtUpdateLoTP->execute([':maLoTP' => $maLoTP]);

                $dsMaLenhMoi[] = $maLenhMoi;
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
