<?php
/**
 * =========================================================================
 * MODEL: mBaoCaoThongKeTP
 * Chức năng: Báo cáo thống kê tổng hợp toàn nhà máy (Dashboard Ban Giám Đốc)
 *            - Tồn kho & tỷ lệ lấp đầy các kho (Nguyên liệu, Thành phẩm, Hàng lỗi)
 *            - Lưu lượng & xu hướng Nhập - Xuất theo kỳ
 *            - Cảnh báo lô cận hạn / quá hạn FEFO (v_NguyenLieuTonKhoCanHan + v_ThanhPhamTonKhoCanHan)
 *            - Hồ sơ chờ Giám đốc phê duyệt (vw_HoSoChoPheDuyet)
 *            - Thống kê chênh lệch, thiếu hàng, hàng hỏng & tiêu hủy
 * Use Case: UC 3.4 - Xem báo cáo thống kê
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mBaoCaoThongKeTP
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Lấy toàn bộ danh sách kho để đổ bộ lọc & biểu đồ tỷ lệ lấp đầy.
     */
    public function getDSKho(): array
    {
        $sql = "
            SELECT
                k.maKho,
                k.tenKho,
                k.loaiKho,
                k.dieuKienBaoQuan,
                k.sucChuaToiDa,
                k.sucChuaHienTai,
                k.trangThai,
                COALESCE(SUM(tk.slTon), 0) AS tongSlTonThucTe,
                COUNT(DISTINCT CASE WHEN tk.slTon > 0 THEN tk.maTonKho END) AS soViTriDangChua
            FROM kho k
            LEFT JOIN vitrikho vt ON vt.maKho = k.maKho
            LEFT JOIN tonkho tk ON tk.maViTri = vt.maViTri AND tk.slTon > 0
            GROUP BY
                k.maKho, k.tenKho, k.loaiKho, k.dieuKienBaoQuan,
                k.sucChuaToiDa, k.sucChuaHienTai, k.trangThai
            ORDER BY
                FIELD(k.trangThai, 'Hoạt động', 'Bảo trì', 'Tạm đóng'),
                FIELD(k.loaiKho, 'Kho NVL', 'Kho Thành phẩm', 'Kho Hàng lỗi'),
                k.maKho ASC
        ";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * 2.2.1 (Sequence 3.4.3): Tổng tồn kho & sức chứa hiện tại (Snapshot Real-time).
     */
    public function getTongTonKho(string $maKho = 'ALL'): array
    {
        $khoFilter = ($maKho !== 'ALL' && $maKho !== '') ? ' AND vt.maKho = :maKho ' : '';

        $sqlTon = "
            SELECT
                COALESCE(SUM(tk.slTon), 0) AS tongTonKho,
                COALESCE(SUM(tk.soLuongTamGiu), 0) AS tongTamGiu,
                COALESCE(SUM(CASE WHEN tk.maLoNL IS NOT NULL THEN tk.slTon ELSE 0 END), 0) AS tonNguyenLieu,
                COALESCE(SUM(CASE WHEN tk.maLoTP IS NOT NULL THEN tk.slTon ELSE 0 END), 0) AS tonThanhPham,
                COUNT(DISTINCT CASE WHEN tk.maLoNL IS NOT NULL AND tk.slTon > 0 THEN tk.maLoNL END) AS soLoNL,
                COUNT(DISTINCT CASE WHEN tk.maLoTP IS NOT NULL AND tk.slTon > 0 THEN tk.maLoTP END) AS soLoTP
            FROM tonkho tk
            JOIN vitrikho vt ON tk.maViTri = vt.maViTri
            WHERE tk.slTon > 0
            {$khoFilter}
        ";
        $stmtTon = $this->conn->prepare($sqlTon);
        if ($khoFilter !== '') {
            $stmtTon->bindValue(':maKho', $maKho);
        }
        $stmtTon->execute();
        $tonRow = $stmtTon->fetch(PDO::FETCH_ASSOC);

        $khoCapFilter = ($maKho !== 'ALL' && $maKho !== '')
            ? ' WHERE k.maKho = :maKho '
            : " WHERE k.trangThai = 'Hoạt động' ";

        $sqlCap = "
            SELECT
                COALESCE(SUM(k.sucChuaToiDa), 0) AS sucChuaToiDa,
                COALESCE(SUM(k.sucChuaHienTai), 0) AS sucChuaHienTai
            FROM kho k
            {$khoCapFilter}
        ";
        $stmtCap = $this->conn->prepare($sqlCap);
        if ($maKho !== 'ALL' && $maKho !== '') {
            $stmtCap->bindValue(':maKho', $maKho);
        }
        $stmtCap->execute();
        $capRow = $stmtCap->fetch(PDO::FETCH_ASSOC);

        $sucChuaMax = (float)($capRow['sucChuaToiDa'] ?? 0);
        $sucChuaHien = (float)($capRow['sucChuaHienTai'] ?? 0);

        return [
            'tongTonKho'      => (float)($tonRow['tongTonKho'] ?? 0),
            'tongTamGiu'      => (float)($tonRow['tongTamGiu'] ?? 0),
            'tonNguyenLieu'   => (float)($tonRow['tonNguyenLieu'] ?? 0),
            'tonThanhPham'    => (float)($tonRow['tonThanhPham'] ?? 0),
            'soLoNL'          => (int)($tonRow['soLoNL'] ?? 0),
            'soLoTP'          => (int)($tonRow['soLoTP'] ?? 0),
            'sucChuaToiDa'    => $sucChuaMax,
            'sucChuaHienTai'  => $sucChuaHien,
            'tyLeLapDay'      => $sucChuaMax > 0 ? round(($sucChuaHien / $sucChuaMax) * 100, 1) : 0.0,
        ];
    }

    /**
     * 2.2.3 (Sequence 3.4.3): Tổng hợp Nhập - Xuất trong kỳ [tuNgay, denNgay].
     */
    public function getThongKeNhapXuat(string $maKho, string $tuNgay, string $denNgay): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        $sqlNhap = "
            SELECT
                COUNT(*) AS soPhieuNhap,
                COALESCE(SUM(pnk.slThucNhap), 0) AS tongNhap,
                COALESCE(SUM(pnk.soLuongChenhLech), 0) AS tongChenhLechNhap
            FROM phieunhapkho pnk
            JOIN lenhdieuphoinhap ldpn ON pnk.maLenhDieuPhoi = ldpn.maLenhDieuPhoi
            WHERE pnk.trangThai = 'Hoàn tất'
              AND DATE(pnk.ngayNhapThucTe) BETWEEN :tuNgay AND :denNgay
              " . ($hasKho ? " AND ldpn.maKhoTiepNhan = :maKho " : "") . "
        ";
        $stmtNhap = $this->conn->prepare($sqlNhap);
        $stmtNhap->bindValue(':tuNgay', $tuNgay);
        $stmtNhap->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmtNhap->bindValue(':maKho', $maKho);
        }
        $stmtNhap->execute();
        $nhapRow = $stmtNhap->fetch(PDO::FETCH_ASSOC);

        $sqlXuat = "
            SELECT
                COUNT(*) AS soPhieuXuat,
                COALESCE(SUM(pxk.tongSoLuong), 0) AS tongXuat
            FROM phieuxuatkho pxk
            WHERE pxk.trangThai = 'Hoàn tất'
              AND DATE(pxk.ngayXuat) BETWEEN :tuNgay AND :denNgay
              " . ($hasKho ? " AND pxk.maKho = :maKho " : "") . "
        ";
        $stmtXuat = $this->conn->prepare($sqlXuat);
        $stmtXuat->bindValue(':tuNgay', $tuNgay);
        $stmtXuat->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmtXuat->bindValue(':maKho', $maKho);
        }
        $stmtXuat->execute();
        $xuatRow = $stmtXuat->fetch(PDO::FETCH_ASSOC);

        return [
            'soPhieuNhap'       => (int)($nhapRow['soPhieuNhap'] ?? 0),
            'tongNhap'          => (float)($nhapRow['tongNhap'] ?? 0),
            'tongChenhLechNhap' => (float)($nhapRow['tongChenhLechNhap'] ?? 0),
            'soPhieuXuat'       => (int)($xuatRow['soPhieuXuat'] ?? 0),
            'tongXuat'          => (float)($xuatRow['tongXuat'] ?? 0),
        ];
    }

    /**
     * Dữ liệu biểu đồ xu hướng Nhập - Xuất tổng hợp theo ngày trong kỳ lọc.
     */
    public function getXuHuongNhapXuat(string $maKho, string $tuNgay, string $denNgay): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        $sql = "
            SELECT
                ngay,
                SUM(slNhap) AS tongNhap,
                SUM(slXuat) AS tongXuat,
                SUM(phieuNhap) AS soPhieuNhap,
                SUM(phieuXuat) AS soPhieuXuat
            FROM (
                SELECT
                    DATE(pnk.ngayNhapThucTe) AS ngay,
                    pnk.slThucNhap AS slNhap,
                    0 AS slXuat,
                    1 AS phieuNhap,
                    0 AS phieuXuat
                FROM phieunhapkho pnk
                JOIN lenhdieuphoinhap ldpn ON pnk.maLenhDieuPhoi = ldpn.maLenhDieuPhoi
                WHERE pnk.trangThai = 'Hoàn tất'
                  AND DATE(pnk.ngayNhapThucTe) BETWEEN :tuNgayNhap AND :denNgayNhap
                  " . ($hasKho ? " AND ldpn.maKhoTiepNhan = :maKhoNhap " : "") . "

                UNION ALL

                SELECT
                    DATE(pxk.ngayXuat) AS ngay,
                    0 AS slNhap,
                    pxk.tongSoLuong AS slXuat,
                    0 AS phieuNhap,
                    1 AS phieuXuat
                FROM phieuxuatkho pxk
                WHERE pxk.trangThai = 'Hoàn tất'
                  AND DATE(pxk.ngayXuat) BETWEEN :tuNgayXuat AND :denNgayXuat
                  " . ($hasKho ? " AND pxk.maKho = :maKhoXuat " : "") . "
            ) t
            GROUP BY ngay
            ORDER BY ngay ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':tuNgayNhap', $tuNgay);
        $stmt->bindValue(':denNgayNhap', $denNgay);
        $stmt->bindValue(':tuNgayXuat', $tuNgay);
        $stmt->bindValue(':denNgayXuat', $denNgay);
        if ($hasKho) {
            $stmt->bindValue(':maKhoNhap', $maKho);
            $stmt->bindValue(':maKhoXuat', $maKho);
        }
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * 2.2.5 (Sequence 3.4.3): Cảnh báo lô cận hạn / quá hạn (gộp 2 View SQL có sẵn:
     * v_NguyenLieuTonKhoCanHan + v_ThanhPhamTonKhoCanHan).
     */
    public function getDSLoSapHetHan(string $maKho = 'ALL', string $mucHSD = 'CAN_HAN_30'): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        $hsdWhere = '';
        if ($mucHSD === 'CAN_HAN_30') {
            $hsdWhere = ' AND t.soNgayConLai <= 30 ';
        } elseif ($mucHSD === 'KHAN_CAP') {
            $hsdWhere = ' AND t.soNgayConLai < 15 ';
        } elseif ($mucHSD === 'CAN_HAN_15_30') {
            $hsdWhere = ' AND t.soNgayConLai >= 15 AND t.soNgayConLai <= 30 ';
        }

        $sql = "
            SELECT
                t.*,
                k.maKho,
                k.loaiKho
            FROM (
                SELECT
                    'Nguyên liệu' AS loaiHang,
                    nlv.maLoNL AS maLo,
                    nlv.maNL AS maMatHang,
                    nlv.tenNL AS tenMatHang,
                    nl.donViTinh,
                    nlv.tenKho,
                    nlv.maViTri,
                    nlv.slTon,
                    nlv.ngaySanXuat,
                    nlv.hanSuDung,
                    nlv.soNgayConLai,
                    CASE
                        WHEN nlv.soNgayConLai <= 0 THEN 'Quá hạn'
                        ELSE nlv.mucDoCanhBao
                    END AS mucDoCanhBao
                FROM v_NguyenLieuTonKhoCanHan nlv
                JOIN nguyenlieu nl ON nlv.maNL = nl.maNL

                UNION ALL

                SELECT
                    'Thành phẩm' AS loaiHang,
                    tpv.maLoTP AS maLo,
                    tpv.maTP AS maMatHang,
                    tpv.tenTP AS tenMatHang,
                    tp.donViTinh,
                    tpv.tenKho,
                    tpv.maViTri,
                    tpv.slTon,
                    tpv.ngaySanXuat,
                    tpv.hanSuDung,
                    tpv.soNgayConLai,
                    CASE
                        WHEN tpv.soNgayConLai <= 0 THEN 'Quá hạn'
                        ELSE tpv.mucDoCanhBao
                    END AS mucDoCanhBao
                FROM v_ThanhPhamTonKhoCanHan tpv
                JOIN thanhpham tp ON tpv.maTP = tp.maTP
            ) t
            JOIN vitrikho vt ON t.maViTri = vt.maViTri
            JOIN kho k ON vt.maKho = k.maKho
            WHERE 1=1
            " . ($hasKho ? " AND k.maKho = :maKho " : "") . "
            {$hsdWhere}
            ORDER BY t.soNgayConLai ASC, t.slTon DESC, t.maLo ASC
        ";

        $stmt = $this->conn->prepare($sql);
        if ($hasKho) {
            $stmt->bindValue(':maKho', $maKho);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Đếm tổng số lô cận hạn (<= 30 ngày) toàn diện cho thẻ KPI (luôn dùng ngưỡng <= 30 ngày).
     */
    public function getThongKeCanHanKPI(string $maKho = 'ALL'): array
    {
        $rows = $this->getDSLoSapHetHan($maKho, 'CAN_HAN_30');
        $soLoNL = 0;
        $soLoTP = 0;
        $soLoKhanCap = 0;
        $soLoQuaHan = 0;

        foreach ($rows as $r) {
            if (($r['loaiHang'] ?? '') === 'Nguyên liệu') {
                $soLoNL++;
            } else {
                $soLoTP++;
            }
            $days = (int)($r['soNgayConLai'] ?? 0);
            if ($days <= 0) {
                $soLoQuaHan++;
                $soLoKhanCap++;
            } elseif ($days < 15) {
                $soLoKhanCap++;
            }
        }

        return [
            'tongLoCanHan' => count($rows),
            'soLoNL'       => $soLoNL,
            'soLoTP'       => $soLoTP,
            'soLoKhanCap'  => $soLoKhanCap,
            'soLoQuaHan'   => $soLoQuaHan,
        ];
    }

    /**
     * Đếm nhanh hồ sơ chờ Ban Giám Đốc duyệt từ View vw_HoSoChoPheDuyet.
     */
    public function getHoSoChoDuyet(): array
    {
        $sql = "
            SELECT
                loaiHoSo,
                COUNT(*) AS soLuong
            FROM vw_HoSoChoPheDuyet
            GROUP BY loaiHoSo
        ";
        $rows = $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $breakdown = [
            'Xử lý chênh lệch' => 0,
            'Đề nghị tiêu hủy' => 0,
            'Xử lý hàng hỏng'  => 0,
            'Xuất bổ sung'     => 0,
        ];
        $tongChoDuyet = 0;

        foreach ($rows as $row) {
            $loai = (string)$row['loaiHoSo'];
            $cnt  = (int)$row['soLuong'];
            $breakdown[$loai] = $cnt;
            $tongChoDuyet += $cnt;
        }

        return [
            'tongChoDuyet' => $tongChoDuyet,
            'chiTiet'      => $breakdown,
        ];
    }

    /**
     * Tab 2: Tổng hợp chênh lệch nhập/xuất, thiếu hàng, hàng hỏng & tiêu hủy trong kỳ.
     */
    public function getThongKeRuiRoChenhLech(string $maKho, string $tuNgay, string $denNgay): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        $sql = "
            SELECT * FROM (
                SELECT
                    'Hao hụt nhập kho' AS nhomSuCo,
                    pnk.maPNK AS maChungTu,
                    pnk.ngayNhapThucTe AS ngayGhiNhan,
                    k.tenKho,
                    (SELECT GROUP_CONCAT(ct.maViTri ORDER BY ct.maChiTiet SEPARATOR ', ') FROM chitietphieunhap ct WHERE ct.maPNK = pnk.maPNK) AS viTri,
                    pnk.soLuongChenhLech AS soLuongAnhHuong,
                    COALESCE(nl.donViTinh, tp.donViTinh, '') AS donViTinh,
                    COALESCE(pnk.lyDoChenhLech, pnk.ghiChu, 'Chênh lệch thực nhập') AS noiDung,
                    nv.hoTen AS nguoiLap,
                    pnk.trangThai
                FROM phieunhapkho pnk
                JOIN lenhdieuphoinhap ldpn ON pnk.maLenhDieuPhoi = ldpn.maLenhDieuPhoi
                LEFT JOIN longuyenlieu lonl ON ldpn.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON ldpn.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                JOIN kho k ON ldpn.maKhoTiepNhan = k.maKho
                JOIN nhanvien nv ON pnk.nguoiLap = nv.maNV
                WHERE pnk.trangThai = 'Hoàn tất'
                  AND pnk.soLuongChenhLech > 0
                  AND DATE(pnk.ngayNhapThucTe) BETWEEN :tu1 AND :den1
                  " . ($hasKho ? " AND k.maKho = :kho1 " : "") . "

                UNION ALL

                SELECT
                    'Thiếu hàng khi xuất' AS nhomSuCo,
                    bb.maBienBan AS maChungTu,
                    bb.ngayLap AS ngayGhiNhan,
                    k.tenKho,
                    pxk.maPXK AS viTri,
                    bb.soLuongThieu AS soLuongAnhHuong,
                    COALESCE(MAX(COALESCE(nl.donViTinh, tp.donViTinh)), '') AS donViTinh,
                    bb.lyDoThieu AS noiDung,
                    nv.hoTen AS nguoiLap,
                    'Đã ghi nhận' AS trangThai
                FROM bienbanthieuhang bb
                JOIN phieuxuatkho pxk ON bb.maPXK = pxk.maPXK
                JOIN kho k ON pxk.maKho = k.maKho
                JOIN nhanvien nv ON bb.nguoiLap = nv.maNV
                LEFT JOIN chitietphieuxuat ctpx ON pxk.maPXK = ctpx.maPXK
                LEFT JOIN longuyenlieu lonl ON ctpx.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON ctpx.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                WHERE DATE(bb.ngayLap) BETWEEN :tu2 AND :den2
                  " . ($hasKho ? " AND k.maKho = :kho2 " : "") . "
                GROUP BY bb.maBienBan, bb.ngayLap, k.tenKho, pxk.maPXK, bb.soLuongThieu, bb.lyDoThieu, nv.hoTen

                UNION ALL

                SELECT
                    'Xử lý hàng hỏng' AS nhomSuCo,
                    bb.maBienBan AS maChungTu,
                    bb.ngayLap AS ngayGhiNhan,
                    COALESCE(GROUP_CONCAT(DISTINCT k.tenKho SEPARATOR ', '), '--') AS tenKho,
                    COALESCE(GROUP_CONCAT(DISTINCT ct.maViTri SEPARATOR ', '), '--') AS viTri,
                    bb.soLuongXuLy AS soLuongAnhHuong,
                    COALESCE(GROUP_CONCAT(DISTINCT COALESCE(nl.donViTinh, tp.donViTinh) SEPARATOR '/'), '') AS donViTinh,
                    bb.lyDo AS noiDung,
                    nv.hoTen AS nguoiLap,
                    bb.trangThai
                FROM bienbanxulyhanghong bb
                JOIN nhanvien nv ON bb.nguoiLap = nv.maNV
                LEFT JOIN chitietxulyhanghong ct ON bb.maBienBan = ct.maBienBan
                LEFT JOIN longuyenlieu lonl ON ct.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON ct.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN vitrikho vt ON ct.maViTri = vt.maViTri
                LEFT JOIN kho k ON vt.maKho = k.maKho
                WHERE DATE(bb.ngayLap) BETWEEN :tu3 AND :den3
                  " . ($hasKho ? " AND EXISTS (
                        SELECT 1 FROM chitietxulyhanghong ct2
                        JOIN vitrikho vt2 ON ct2.maViTri = vt2.maViTri
                        WHERE ct2.maBienBan = bb.maBienBan AND vt2.maKho = :kho3
                      ) " : "") . "
                GROUP BY bb.maBienBan, bb.ngayLap, bb.soLuongXuLy, bb.lyDo, nv.hoTen, bb.trangThai

                UNION ALL

                SELECT
                    'Đề nghị tiêu hủy' AS nhomSuCo,
                    dn.maDeNghi AS maChungTu,
                    dn.ngayDeNghi AS ngayGhiNhan,
                    k.tenKho,
                    tk.maViTri AS viTri,
                    dn.soLuong AS soLuongAnhHuong,
                    COALESCE(nl.donViTinh, tp.donViTinh, '') AS donViTinh,
                    dn.lyDo AS noiDung,
                    nv.hoTen AS nguoiLap,
                    dn.trangThai
                FROM denghitieuhuy dn
                JOIN tonkho tk ON dn.maTonKho = tk.maTonKho
                LEFT JOIN longuyenlieu lonl ON tk.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON tk.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                JOIN vitrikho vt ON tk.maViTri = vt.maViTri
                JOIN kho k ON vt.maKho = k.maKho
                JOIN nhanvien nv ON dn.nguoiDeNghi = nv.maNV
                WHERE dn.trangThai <> 'Nháp'
                  AND DATE(dn.ngayDeNghi) BETWEEN :tu4 AND :den4
                  " . ($hasKho ? " AND k.maKho = :kho4 " : "") . "

                UNION ALL

                SELECT
                    'Chênh lệch kiểm kê' AS nhomSuCo,
                    xl.maBienBanXuLy AS maChungTu,
                    xl.ngayXuLy AS ngayGhiNhan,
                    COALESCE(GROUP_CONCAT(DISTINCT k.tenKho SEPARATOR ', '), '--') AS tenKho,
                    COALESCE(GROUP_CONCAT(DISTINCT tk.maViTri SEPARATOR ', '), '--') AS viTri,
                    COALESCE(SUM(ct.soLuongChenhLech), 0) AS soLuongAnhHuong,
                    COALESCE(GROUP_CONCAT(DISTINCT COALESCE(nl.donViTinh, tp.donViTinh) SEPARATOR '/'), '') AS donViTinh,
                    xl.nguyenNhan AS noiDung,
                    nv.hoTen AS nguoiLap,
                    xl.trangThai
                FROM bienbanxulychenhlech xl
                JOIN nhanvien nv ON xl.nguoiLap = nv.maNV
                LEFT JOIN chitietxulychenhlech ct ON xl.maBienBanXuLy = ct.maBienBanXuLy
                LEFT JOIN tonkho tk ON ct.maTonKho = tk.maTonKho
                LEFT JOIN longuyenlieu lonl ON tk.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON tk.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN vitrikho vt ON tk.maViTri = vt.maViTri
                LEFT JOIN kho k ON vt.maKho = k.maKho
                WHERE xl.trangThai <> 'Nháp'
                  AND DATE(xl.ngayXuLy) BETWEEN :tu5 AND :den5
                  " . ($hasKho ? " AND EXISTS (
                        SELECT 1 FROM chitietxulychenhlech ct2
                        JOIN tonkho tk2 ON ct2.maTonKho = tk2.maTonKho
                        JOIN vitrikho vt2 ON tk2.maViTri = vt2.maViTri
                        WHERE ct2.maBienBanXuLy = xl.maBienBanXuLy AND vt2.maKho = :kho5
                      ) " : "") . "
                GROUP BY xl.maBienBanXuLy, xl.ngayXuLy, xl.nguyenNhan, nv.hoTen, xl.trangThai
            ) ruiro
            ORDER BY ngayGhiNhan DESC, maChungTu DESC
        ";

        $stmt = $this->conn->prepare($sql);
        for ($i = 1; $i <= 5; $i++) {
            $stmt->bindValue(":tu{$i}", $tuNgay);
            $stmt->bindValue(":den{$i}", $denNgay);
            if ($hasKho) {
                $stmt->bindValue(":kho{$i}", $maKho);
            }
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * 2.2 (Sequence 3.4.3): Tổng hợp trọn bộ dữ liệu Dashboard cho Ban Giám Đốc.
     */
    public function layDuLieuBaoCao(string $maKho, string $tuNgay, string $denNgay, string $mucHSD = 'CAN_HAN_30'): array
    {
        return [
            'filters' => [
                'maKho'   => $maKho,
                'tuNgay'  => $tuNgay,
                'denNgay' => $denNgay,
                'mucHSD'  => $mucHSD,
            ],
            'dsKho'           => $this->getDSKho(),
            'tonKhoKPI'       => $this->getTongTonKho($maKho),
            'nhapXuatKPI'     => $this->getThongKeNhapXuat($maKho, $tuNgay, $denNgay),
            'canHanKPI'       => $this->getThongKeCanHanKPI($maKho),
            'choDuyetKPI'     => $this->getHoSoChoDuyet(),
            'xuHuongNhapXuat' => $this->getXuHuongNhapXuat($maKho, $tuNgay, $denNgay),
            'dsLoCanHan'      => $this->getDSLoSapHetHan($maKho, $mucHSD),
            'dsRuiRoChenhLech'=> $this->getThongKeRuiRoChenhLech($maKho, $tuNgay, $denNgay),
        ];
    }
}
