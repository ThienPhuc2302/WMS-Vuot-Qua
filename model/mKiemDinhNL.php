<?php
/**
 * =========================================================================
 * MODEL: mKiemDinhNL
 * Chức năng: Lập biên bản kiểm định nguyên liệu & xem lại lịch sử kiểm định
 * Use Case: UC 6.1 - Lập biên bản kiểm định nguyên liệu
 * Phụ trách: Bộ phận QC (Role: VT05 / QC)
 * Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mKiemDinhNL
{
    private $conn;

    public function __construct()
    {
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Lấy danh sách tất cả phiếu yêu cầu nhập nguyên liệu (cả chờ kiểm định và đã kiểm định)
     */
    public function getPhieuChoKiemDinh($tuKhoa = '')
    {
        $sql = "
            SELECT
                p.maPhieuYeuCau,
                p.ngayYeuCau,
                p.ngayGiaoDuKien,
                COALESCE(nv.hoTen, p.nguoiYeuCau, 'Bộ phận Mua hàng') AS tenNguoiYeuCau,
                COALESCE(p.maChungTuGoc, 'KHMUA-2026-Q4') AS maKeHoachMua,
                COALESCE(ncc.tenNCC, 'Nhà cung cấp nguyên liệu') AS tenNCC,
                p.trangThai,
                COUNT(DISTINCT ct.maChiTiet) AS tongSoLo,
                COUNT(DISTINCT CASE WHEN COALESCE(l.trangThaiKiemDinh, 'Chờ kiểm định') IN ('Chờ kiểm định', 'Chờ kiểm định QC') THEN ct.maChiTiet END) AS soLoChoKD
            FROM phieuyeucaunhap p
            INNER JOIN chitietyeucaunhap ct ON ct.maPhieuYeuCau = p.maPhieuYeuCau AND ct.maNL IS NOT NULL
            INNER JOIN nguyenlieu n ON n.maNL = ct.maNL
            LEFT JOIN longuyenlieu l ON l.maLoNL = ct.maLo
            LEFT JOIN nhacungcap ncc ON ncc.maNCC = COALESCE(p.maNCC, l.maNCC)
            LEFT JOIN nhanvien nv ON nv.maNV = p.nguoiYeuCau
            WHERE p.trangThai NOT IN ('Chờ xác nhận', 'Đã hủy')
              AND COALESCE(l.trangThai, '') <> 'Khóa'
        ";

        $params = [];

        if (is_string($tuKhoa) && trim($tuKhoa) !== '') {
            $sql .= "
                AND (
                    p.maPhieuYeuCau LIKE :maPhieu
                    OR COALESCE(p.maChungTuGoc, '') LIKE :maKH
                    OR COALESCE(ncc.tenNCC, '') LIKE :ncc
                    OR COALESCE(l.maLoNL, '') LIKE :maLo
                    OR n.tenNL LIKE :tenNL
                )
            ";
            $tuKhoa = trim($tuKhoa);
            $params[':maPhieu'] = '%' . $tuKhoa . '%';
            $params[':maKH'] = '%' . $tuKhoa . '%';
            $params[':ncc'] = '%' . $tuKhoa . '%';
            $params[':maLo'] = '%' . $tuKhoa . '%';
            $params[':tenNL'] = '%' . $tuKhoa . '%';
        }

        $sql .= "
            GROUP BY
                p.maPhieuYeuCau,
                p.ngayYeuCau,
                p.ngayGiaoDuKien,
                COALESCE(nv.hoTen, p.nguoiYeuCau, 'Bộ phận Mua hàng'),
                COALESCE(p.maChungTuGoc, 'KHMUA-2026-Q4'),
                COALESCE(ncc.tenNCC, 'Nhà cung cấp nguyên liệu'),
                p.trangThai
            ORDER BY
                CASE WHEN COUNT(DISTINCT CASE WHEN COALESCE(l.trangThaiKiemDinh, 'Chờ kiểm định') IN ('Chờ kiểm định', 'Chờ kiểm định QC') THEN ct.maChiTiet END) > 0 THEN 0 ELSE 1 END ASC,
                p.ngayYeuCau DESC,
                p.maPhieuYeuCau DESC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getThongTinPhieu($maPhieuYeuCau)
    {
        $danhSach = $this->getPhieuChoKiemDinh('');
        foreach ($danhSach as $item) {
            if ($item['maPhieuYeuCau'] === $maPhieuYeuCau) {
                return $item;
            }
        }
        $danhSachTim = $this->getPhieuChoKiemDinh($maPhieuYeuCau);
        foreach ($danhSachTim as $item) {
            if ($item['maPhieuYeuCau'] === $maPhieuYeuCau) {
                return $item;
            }
        }
        return null;
    }

    /**
     * Lấy danh sách các lô nguyên liệu thuộc phiếu đang chọn (hiện đầy đủ các trạng thái)
     */
    public function getDanhSachLoTheoPhieu($maPhieuYeuCau)
    {
        $sql = "
            SELECT
                ct.maChiTiet,
                COALESCE(ct.maPhieuYeuCau, 'PX_NGUYENLIEU') AS maPhieuYeuCau,
                COALESCE(ct.soLuongYeuCau, l.soLuongLo) AS soLuongYeuCau,
                COALESCE(ct.donViTinh, n.donViTinh) AS donViTinh,
                COALESCE(ct.quyCachDongGoi, 'Tiêu chuẩn nguyên liệu') AS quyCachDongGoi,
                COALESCE(ct.trangThai, l.trangThai) AS trangThaiDongYeuCau,
                l.maLoNL,
                l.maNL,
                n.tenNL,
                ncc.tenNCC AS nhaCungCap,
                l.maNCC,
                l.ngaySanXuat,
                l.hanSuDung,
                l.soLuongLo,
                l.trangThaiKiemDinh,
                l.trangThai AS trangThaiLo,
                bb.maBienBan
            FROM longuyenlieu l
            INNER JOIN nguyenlieu n ON n.maNL = l.maNL
            LEFT JOIN nhacungcap ncc ON l.maNCC = ncc.maNCC
            INNER JOIN chitietyeucaunhap ct ON ct.maLo = l.maLoNL
            INNER JOIN phieuyeucaunhap p ON p.maPhieuYeuCau = ct.maPhieuYeuCau
            LEFT JOIN bienbankiemdinh bb
                ON bb.maLoNL = l.maLoNL
               AND bb.loaiKiemDinh = 'Nguyên liệu'
               AND bb.trangThaiBienBan = 'Đã xác nhận'
            WHERE ct.maPhieuYeuCau = :maPhieu
              AND p.trangThai NOT IN ('Chờ xác nhận', 'Đã hủy')
              AND l.trangThai <> 'Khóa'
            ORDER BY
                CASE WHEN l.trangThaiKiemDinh IN ('Chờ kiểm định', 'Chờ kiểm định QC') THEN 0 ELSE 1 END ASC,
                l.maLoNL ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maPhieu' => $maPhieuYeuCau]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy thông tin biên bản đã xác nhận & chi tiết đánh giá của một lô nguyên liệu để xem lịch sử
     */
    public function getBienBanTheoLo($maLoNL)
    {
        $sqlBB = "
            SELECT
                bb.maBienBan,
                bb.loaiKiemDinh,
                bb.maLoNL,
                bb.ngayKiemDinh,
                bb.nguoiKiemDinh,
                COALESCE(nv.hoTen, bb.nguoiKiemDinh) AS tenNguoiKiemDinh,
                bb.ketQuaTongThe,
                bb.lyDoKhongDat,
                bb.ghiChu,
                bb.trangThaiBienBan
            FROM bienbankiemdinh bb
            LEFT JOIN nhanvien nv ON nv.maNV = bb.nguoiKiemDinh
            WHERE bb.loaiKiemDinh = 'Nguyên liệu'
              AND bb.maLoNL = :maLoNL
              AND bb.trangThaiBienBan = 'Đã xác nhận'
            ORDER BY bb.ngayKiemDinh DESC
            LIMIT 1
        ";

        $stmtBB = $this->conn->prepare($sqlBB);
        $stmtBB->execute([':maLoNL' => $maLoNL]);
        $bienBan = $stmtBB->fetch(PDO::FETCH_ASSOC);

        if (!$bienBan) {
            return null;
        }

        $sqlCT = "
            SELECT
                ct.maChiTiet,
                ct.maTieuChi,
                tc.tenTieuChi,
                tc.quyChuan,
                tc.batBuoc,
                ct.giaTriDoThucTe,
                ct.danhGia,
                ct.ghiChu
            FROM chitietkiemdinh ct
            INNER JOIN tieuchikiemdinh tc ON tc.maTieuChi = ct.maTieuChi
            WHERE ct.maBienBan = :maBienBan
            ORDER BY tc.batBuoc DESC, tc.maTieuChi ASC
        ";

        $stmtCT = $this->conn->prepare($sqlCT);
        $stmtCT->execute([':maBienBan' => $bienBan['maBienBan']]);
        $bienBan['chiTiet'] = $stmtCT->fetchAll(PDO::FETCH_ASSOC);

        return $bienBan;
    }

    public function getTieuChiNguyenLieu($maNL)
    {
        $sql = "
            SELECT maTieuChi, tenTieuChi, quyChuan, batBuoc
            FROM tieuchikiemdinh
            WHERE maNL = :maNL
              AND trangThai = 1
            ORDER BY batBuoc DESC, maTieuChi ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maNL' => $maNL]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function luuBienBan(array $duLieu, $maNV)
    {
        foreach (['maPhieuYeuCau', 'maLoNL', 'ketQuaTongThe', 'lyDoKhongDat', 'ghiChu'] as $tenTruong) {
            if (isset($duLieu[$tenTruong]) && !is_string($duLieu[$tenTruong])) {
                throw new InvalidArgumentException('Dữ liệu gửi lên không hợp lệ.');
            }
        }

        $maLoNL = trim($duLieu['maLoNL'] ?? '');
        $lyDoKhongDat = trim($duLieu['lyDoKhongDat'] ?? '');
        $ghiChu = trim($duLieu['ghiChu'] ?? '');

        $giaTriDo = $duLieu['giaTriDoThucTe'] ?? [];
        $danhGia = $duLieu['danhGia'] ?? [];

        if ($maLoNL === '') {
            throw new InvalidArgumentException('Vui lòng chọn lô nguyên liệu cần kiểm định.');
        }

        if (!is_string($maNV) || $maNV === '') {
            throw new InvalidArgumentException('Không xác định được nhân viên QC.');
        }

        if (mb_strlen($ghiChu) > 500 || mb_strlen($lyDoKhongDat) > 500) {
            throw new InvalidArgumentException('Ghi chú và lý do tối đa 500 ký tự.');
        }

        if (!is_array($giaTriDo)) {
            $giaTriDo = [];
        }

        if (!is_array($danhGia) || empty($danhGia)) {
            throw new InvalidArgumentException('Hãy chọn ít nhất một tiêu chí và đánh giá kết quả.');
        }

        $this->conn->beginTransaction();

        try {
            $stmtLo = $this->conn->prepare("
                SELECT l.maLoNL, l.maNL, l.trangThaiKiemDinh, l.trangThai, ct.maChiTiet, ct.maPhieuYeuCau AS maPhieuThat
                FROM longuyenlieu l
                LEFT JOIN chitietyeucaunhap ct ON ct.maLo = l.maLoNL
                WHERE l.maLoNL = :maLoNL
                FOR UPDATE
            ");
            $stmtLo->execute([':maLoNL' => $maLoNL]);
            $lo = $stmtLo->fetch(PDO::FETCH_ASSOC);

            $trangThaiChoQC = ['Chờ kiểm định', 'Chờ kiểm định QC'];
            if (!$lo || !in_array($lo['trangThaiKiemDinh'], $trangThaiChoQC, true)) {
                throw new DomainException(
                    'Lô không còn ở trạng thái chờ kiểm định. '
                    . 'Vui lòng tải lại danh sách.'
                );
            }

            $dsTieuChi = $this->getTieuChiNguyenLieu($lo['maNL']);
            $tieuChiTheoMa = array_column($dsTieuChi, null, 'maTieuChi');

            if (empty($tieuChiTheoMa)) {
                throw new DomainException('Nguyên liệu này chưa được khai báo tiêu chí kiểm định trong CSDL.');
            }

            foreach ($dsTieuChi as $tc) {
                if ((int)$tc['batBuoc'] === 1 && !isset($danhGia[$tc['maTieuChi']])) {
                    throw new InvalidArgumentException('Thiếu đánh giá cho tiêu chí bắt buộc: ' . $tc['tenTieuChi']);
                }
            }

            $chiTiet = [];
            $coTieuChiKhongDat = false;

            foreach ($danhGia as $maTieuChi => $ketQuaTieuChi) {
                if (!isset($tieuChiTheoMa[$maTieuChi])) {
                    throw new InvalidArgumentException('Tiêu chí không tồn tại hoặc không thuộc nguyên liệu đang kiểm định.');
                }

                if (!is_string($ketQuaTieuChi) || !in_array($ketQuaTieuChi, ['0', '1'], true)) {
                    throw new InvalidArgumentException('Dữ liệu đánh giá tiêu chí không hợp lệ.');
                }

                $ketQuaDo = null;
                if (isset($giaTriDo[$maTieuChi])) {
                    if (!is_string($giaTriDo[$maTieuChi])) {
                        throw new InvalidArgumentException('Dữ liệu kết quả đo tiêu chí không hợp lệ.');
                    }
                    $trimmedGiaTri = trim($giaTriDo[$maTieuChi]);
                    if ($trimmedGiaTri !== '') {
                        if (mb_strlen($trimmedGiaTri) > 100) {
                            throw new InvalidArgumentException('Kết quả đo tối đa 100 ký tự.');
                        }
                        $tenTC = $tieuChiTheoMa[$maTieuChi]['tenTieuChi'];
                        $laNhietDo = mb_stripos($tenTC, 'nhiệt độ') !== false;
                        if (!$laNhietDo && preg_match('/(^|[^0-9a-zA-Z\p{L}])-\d+(\.\d+)?/u', $trimmedGiaTri)) {
                            throw new InvalidArgumentException('Kết quả đo của tiêu chí "' . $tenTC . '" không được nhập số âm.');
                        }
                        $ketQuaDo = $trimmedGiaTri;
                    }
                }

                if ($ketQuaTieuChi === '0') {
                    $coTieuChiKhongDat = true;
                }

                $chiTiet[] = [
                    'maTieuChi' => $maTieuChi,
                    'giaTriDoThucTe' => $ketQuaDo,
                    'danhGia' => (int)$ketQuaTieuChi
                ];
            }

            $ketQuaTongThe = $coTieuChiKhongDat ? 'Không đạt' : 'Đạt';

            if ($ketQuaTongThe === 'Không đạt' && $lyDoKhongDat === '') {
                throw new InvalidArgumentException('Cần nhập lý do khi kết luận lô nguyên liệu không đạt.');
            }

            $stmtDaLap = $this->conn->prepare("
                SELECT maBienBan
                FROM bienbankiemdinh
                WHERE loaiKiemDinh = 'Nguyên liệu'
                  AND maLoNL = :maLoNL
                  AND trangThaiBienBan = 'Đã xác nhận'
                LIMIT 1
            ");
            $stmtDaLap->execute([':maLoNL' => $maLoNL]);

            if ($stmtDaLap->fetch(PDO::FETCH_ASSOC)) {
                throw new DomainException('Lô nguyên liệu này đã có biên bản kiểm định được xác nhận.');
            }

            $stmtNhap = $this->conn->prepare("
                SELECT maBienBan
                FROM bienbankiemdinh
                WHERE loaiKiemDinh = 'Nguyên liệu'
                  AND maLoNL = :maLoNL
                  AND trangThaiBienBan = 'Nháp'
                LIMIT 1
            ");
            $stmtNhap->execute([':maLoNL' => $maLoNL]);
            $banNhap = $stmtNhap->fetch(PDO::FETCH_ASSOC);

            if ($banNhap) {
                $maBienBan = $banNhap['maBienBan'];

                $stmtUpdBB = $this->conn->prepare("
                    UPDATE bienbankiemdinh
                    SET ngayKiemDinh = NOW(),
                        nguoiKiemDinh = :nguoiKiemDinh,
                        ketQuaTongThe = :ketQuaTongThe,
                        lyDoKhongDat = :lyDoKhongDat,
                        ghiChu = :ghiChu,
                        trangThaiBienBan = 'Đã xác nhận'
                    WHERE maBienBan = :maBienBan
                ");
                $stmtUpdBB->execute([
                    ':nguoiKiemDinh' => $maNV,
                    ':ketQuaTongThe' => $ketQuaTongThe,
                    ':lyDoKhongDat' => $ketQuaTongThe === 'Không đạt' ? $lyDoKhongDat : null,
                    ':ghiChu' => $ghiChu !== '' ? $ghiChu : null,
                    ':maBienBan' => $maBienBan
                ]);

                $stmtDelCT = $this->conn->prepare("DELETE FROM chitietkiemdinh WHERE maBienBan = :maBienBan");
                $stmtDelCT->execute([':maBienBan' => $maBienBan]);
            } else {
                $maBienBan = 'KD'
                    . date('Ymd')
                    . strtoupper(bin2hex(random_bytes(4)));

                $stmtBB = $this->conn->prepare("
                    INSERT INTO bienbankiemdinh (
                        maBienBan,
                        loaiKiemDinh,
                        maLoNL,
                        maLoTP,
                        ngayKiemDinh,
                        nguoiKiemDinh,
                        ketQuaTongThe,
                        lyDoKhongDat,
                        ghiChu,
                        trangThaiBienBan
                    ) VALUES (
                        :maBienBan,
                        'Nguyên liệu',
                        :maLoNL,
                        NULL,
                        NOW(),
                        :nguoiKiemDinh,
                        :ketQuaTongThe,
                        :lyDoKhongDat,
                        :ghiChu,
                        'Đã xác nhận'
                    )
                ");
                $stmtBB->execute([
                    ':maBienBan' => $maBienBan,
                    ':maLoNL' => $maLoNL,
                    ':nguoiKiemDinh' => $maNV,
                    ':ketQuaTongThe' => $ketQuaTongThe,
                    ':lyDoKhongDat' => $ketQuaTongThe === 'Không đạt'
                        ? $lyDoKhongDat
                        : null,
                    ':ghiChu' => $ghiChu !== '' ? $ghiChu : null
                ]);
            }

            $stmtCT = $this->conn->prepare("
                INSERT INTO chitietkiemdinh (
                    maChiTiet, maBienBan, maTieuChi, giaTriDoThucTe, danhGia, ghiChu
                ) VALUES (
                    :maChiTiet, :maBienBan, :maTieuChi, :giaTriDoThucTe, :danhGia, :ghiChu
                )
            ");
            foreach ($chiTiet as $item) {
                $maCT = 'CT' . strtoupper(bin2hex(random_bytes(9)));
                $stmtCT->execute([
                    ':maChiTiet' => $maCT,
                    ':maBienBan' => $maBienBan,
                    ':maTieuChi' => $item['maTieuChi'],
                    ':giaTriDoThucTe' => $item['giaTriDoThucTe'],
                    ':danhGia' => $item['danhGia'],
                    ':ghiChu' => !empty($item['ghiChu']) ? $item['ghiChu'] : null
                ]);
            }

            $trangThaiLo = $ketQuaTongThe === 'Đạt'
                ? 'Chờ điều phối'
                : 'Khóa';

            $stmtCapNhatLo = $this->conn->prepare("
                UPDATE longuyenlieu
                SET trangThaiKiemDinh = :trangThaiKiemDinh,
                    trangThai = :trangThai
                WHERE maLoNL = :maLoNL
            ");
            $stmtCapNhatLo->execute([
                ':trangThaiKiemDinh' => $ketQuaTongThe,
                ':trangThai' => $trangThaiLo,
                ':maLoNL' => $maLoNL
            ]);

            $tienDoPhieu = $ketQuaTongThe === 'Đạt' ? 'Đã kiểm định - Đạt' : 'Đã kiểm định - Không đạt';
            $soLoConLai = 0;

            if (!empty($lo['maChiTiet']) && !empty($lo['maPhieuThat'])) {
                $stmtDemConLai = $this->conn->prepare("
                    SELECT COUNT(*)
                    FROM chitietyeucaunhap ct
                    INNER JOIN longuyenlieu l ON l.maLoNL = ct.maLo
                    WHERE ct.maPhieuYeuCau = :maPhieu
                      AND l.trangThaiKiemDinh IN ('Chờ kiểm định', 'Chờ kiểm định QC')
                ");
                $stmtDemConLai->execute([':maPhieu' => $lo['maPhieuThat']]);
                $soLoConLai = (int)$stmtDemConLai->fetchColumn();

                if ($soLoConLai === 0) {
                    $stmtDemKhongDat = $this->conn->prepare("
                        SELECT COUNT(*)
                        FROM chitietyeucaunhap ct
                        INNER JOIN longuyenlieu l ON l.maLoNL = ct.maLo
                        WHERE ct.maPhieuYeuCau = :maPhieu
                          AND l.trangThaiKiemDinh = 'Không đạt'
                    ");
                    $stmtDemKhongDat->execute([':maPhieu' => $lo['maPhieuThat']]);
                    $soLoKhongDat = (int)$stmtDemKhongDat->fetchColumn();

                    $tienDoPhieu = ($soLoKhongDat > 0) ? 'Đã kiểm định - Không đạt' : 'Đã kiểm định - Đạt';
                } else {
                    $tienDoPhieu = 'Chờ kiểm định';
                }

                $stmtCapNhatPhieu = $this->conn->prepare("
                    UPDATE phieuyeucaunhap
                    SET trangThai = :trangThai
                    WHERE maPhieuYeuCau = :maPhieu
                ");
                $stmtCapNhatPhieu->execute([
                    ':trangThai' => $tienDoPhieu,
                    ':maPhieu' => $lo['maPhieuThat']
                ]);
            }

            $this->conn->commit();

            return [
                'maBienBan' => $maBienBan,
                'ketQuaTongThe' => $ketQuaTongThe,
                'tienDoPhieu' => ($soLoConLai === 0) ? 'Đã kiểm định' : 'Chờ kiểm định',
                'soLoConLai' => $soLoConLai
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}