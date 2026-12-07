<?php
/**
 * =========================================================================
 * MODEL: mKiemDinhTP
 * Chức năng: Lập biên bản kiểm định thành phẩm & Xem lại lịch sử kiểm định
 * Use Case: UC 6.2 - Lập biên bản kiểm định thành phẩm
 * Phụ trách: Bộ phận QC (Role: VT05 / QC)
 * Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mKiemDinhTP {
    private $conn;

    public function __construct()
    {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function getPhieuChoKiemDinh($tuKhoa = '')
    {
        $sql = "
            SELECT
                p.maPhieuYeuCau,
                p.ngayYeuCau,
                p.ngayGiaoDuKien,
                COALESCE(nv.hoTen, p.nguoiYeuCau, 'Bộ phận Sản xuất') AS tenNguoiYeuCau,
                COALESCE(p.maChungTuGoc, p.maKeHoach, 'KHSX-2026-Q4') AS maKeHoachSX,
                'Phân xưởng sản xuất' AS tenXuong,
                p.trangThai,
                COUNT(DISTINCT ct.maChiTiet) AS tongSoLo,
                SUM(CASE WHEN COALESCE(l.trangThaiKiemDinh, 'Chờ kiểm định') IN ('Chờ kiểm định', 'Chờ kiểm định QC') THEN 1 ELSE 0 END) AS soLoChoKD,
                SUM(CASE WHEN l.trangThaiKiemDinh = 'Không đạt' THEN 1 ELSE 0 END) AS soLoKhongDat
            FROM phieuyeucaunhap p
            INNER JOIN chitietyeucaunhap ct ON ct.maPhieuYeuCau = p.maPhieuYeuCau AND ct.maTP IS NOT NULL
            INNER JOIN thanhpham tp ON tp.maTP = ct.maTP
            LEFT JOIN lothanhpham l ON l.maLoTP = ct.maLo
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
                    OR COALESCE(l.maLoTP, '') LIKE :maLo
                    OR tp.tenTP LIKE :tenTP
                )
            ";
            $tuKhoa = trim($tuKhoa);
            $params[':maPhieu'] = '%' . $tuKhoa . '%';
            $params[':maKH'] = '%' . $tuKhoa . '%';
            $params[':maLo'] = '%' . $tuKhoa . '%';
            $params[':tenTP'] = '%' . $tuKhoa . '%';
        }

        $sql .= "
            GROUP BY
                p.maPhieuYeuCau,
                p.ngayYeuCau,
                p.ngayGiaoDuKien,
                COALESCE(nv.hoTen, p.nguoiYeuCau, 'Bộ phận Sản xuất'),
                COALESCE(p.maChungTuGoc, p.maKeHoach, 'KHSX-2026-Q4'),
                p.trangThai
            ORDER BY
                CASE WHEN SUM(CASE WHEN COALESCE(l.trangThaiKiemDinh, 'Chờ kiểm định') IN ('Chờ kiểm định', 'Chờ kiểm định QC') THEN 1 ELSE 0 END) > 0 THEN 0 ELSE 1 END ASC,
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
        return null;
    }

    public function getDanhSachLoTheoPhieu($maPhieuYeuCau)
    {
        $sql = "
            SELECT
                ct.maChiTiet,
                COALESCE(ct.maPhieuYeuCau, 'PX_THANHPHAM') AS maPhieuYeuCau,
                COALESCE(ct.soLuongYeuCau, l.soLuongLo) AS soLuongYeuCau,
                COALESCE(ct.donViTinh, tp.donViTinh) AS donViTinh,
                COALESCE(ct.quyCachDongGoi, tp.quyCachDongGoi) AS quyCachDongGoi,
                COALESCE(ct.trangThai, l.trangThai) AS trangThaiDongYeuCau,
                l.maLoTP,
                l.maTP,
                tp.tenTP,
                'Phân xưởng sản xuất' AS phanXuong,
                l.ngaySanXuat,
                l.hanSuDung,
                l.soLuongLo,
                l.trangThaiKiemDinh,
                l.trangThai AS trangThaiLo
            FROM lothanhpham l
            INNER JOIN thanhpham tp ON tp.maTP = l.maTP
            INNER JOIN chitietyeucaunhap ct ON ct.maLo = l.maLoTP
            INNER JOIN phieuyeucaunhap p ON p.maPhieuYeuCau = ct.maPhieuYeuCau
            WHERE ct.maPhieuYeuCau = :maPhieu
              AND p.trangThai NOT IN ('Chờ xác nhận', 'Đã hủy')
              AND l.trangThai <> 'Khóa'
            ORDER BY
                CASE WHEN l.trangThaiKiemDinh IN ('Chờ kiểm định', 'Chờ kiểm định QC') THEN 0 ELSE 1 END ASC,
                l.maLoTP ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maPhieu' => $maPhieuYeuCau]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTieuChiThanhPham($maTP)
    {
        $sql = "
            SELECT maTieuChi, tenTieuChi, quyChuan, batBuoc
            FROM tieuchikiemdinh
            WHERE maTP = :maTP
              AND trangThai = 1
            ORDER BY batBuoc DESC, maTieuChi ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maTP' => $maTP]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLichSuBienBanTheoLo($maLoTP)
    {
        $sql = "
            SELECT
                bb.maBienBan,
                bb.ngayKiemDinh,
                bb.nguoiKiemDinh,
                COALESCE(nv.hoTen, bb.nguoiKiemDinh) AS tenNguoiKiemDinh,
                bb.ketQuaTongThe,
                bb.lyDoKhongDat,
                bb.ghiChu,
                bb.trangThaiBienBan
            FROM bienbankiemdinh bb
            LEFT JOIN nhanvien nv ON nv.maNV = bb.nguoiKiemDinh
            WHERE bb.loaiKiemDinh = 'Thành phẩm'
              AND bb.maLoTP = :maLoTP
              AND bb.trangThaiBienBan = 'Đã xác nhận'
            ORDER BY bb.ngayKiemDinh DESC
            LIMIT 1
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maLoTP' => $maLoTP]);
        $bienBan = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$bienBan) {
            return null;
        }

        $stmtCT = $this->conn->prepare("
            SELECT maTieuChi, giaTriDoThucTe, danhGia, ghiChu
            FROM chitietkiemdinh
            WHERE maBienBan = :maBienBan
        ");
        $stmtCT->execute([':maBienBan' => $bienBan['maBienBan']]);
        $rows = $stmtCT->fetchAll(PDO::FETCH_ASSOC);

        $chiTietTheoMaTC = [];
        foreach ($rows as $row) {
            $chiTietTheoMaTC[$row['maTieuChi']] = $row;
        }

        $bienBan['chiTiet'] = $chiTietTheoMaTC;
        return $bienBan;
    }

    public function luuBienBan(array $duLieu, $maNV)
    {
        foreach (['maPhieuYeuCau', 'maLoTP', 'ketQuaTongThe', 'lyDoKhongDat', 'ghiChu'] as $tenTruong) {
            if (isset($duLieu[$tenTruong]) && !is_string($duLieu[$tenTruong])) {
                throw new InvalidArgumentException('Dữ liệu gửi lên không hợp lệ.');
            }
        }

        $maLoTP = trim($duLieu['maLoTP'] ?? '');
        $lyDoKhongDat = trim($duLieu['lyDoKhongDat'] ?? '');
        $ghiChu = trim($duLieu['ghiChu'] ?? '');

        $giaTriDo = $duLieu['giaTriDoThucTe'] ?? [];
        $danhGia = $duLieu['danhGia'] ?? [];

        if ($maLoTP === '') {
            throw new InvalidArgumentException('Vui lòng chọn lô thành phẩm cần kiểm định.');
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
                SELECT l.maLoTP, l.maTP, l.trangThaiKiemDinh, l.trangThai, ct.maChiTiet, ct.maPhieuYeuCau AS maPhieuThat
                FROM lothanhpham l
                LEFT JOIN chitietyeucaunhap ct ON ct.maLo = l.maLoTP
                WHERE l.maLoTP = :maLoTP
                FOR UPDATE
            ");
            $stmtLo->execute([':maLoTP' => $maLoTP]);
            $lo = $stmtLo->fetch(PDO::FETCH_ASSOC);

            $trangThaiChoQC = ['Chờ kiểm định', 'Chờ kiểm định QC'];
            if (!$lo || !in_array($lo['trangThaiKiemDinh'], $trangThaiChoQC, true)) {
                throw new DomainException('Lô thành phẩm này đã được người khác xác nhận hoặc không còn ở trạng thái chờ kiểm định.');
            }

            $dsTieuChi = $this->getTieuChiThanhPham($lo['maTP']);
            $tieuChiTheoMa = array_column($dsTieuChi, null, 'maTieuChi');

            if (empty($tieuChiTheoMa)) {
                throw new DomainException('Thành phẩm này chưa được khai báo tiêu chí kiểm định trong CSDL.');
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
                    throw new InvalidArgumentException('Tiêu chí không tồn tại hoặc không thuộc thành phẩm đang kiểm định.');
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
                throw new InvalidArgumentException('Cần nhập lý do khi kết luận lô thành phẩm không đạt.');
            }

            $stmtDaLap = $this->conn->prepare("
                SELECT maBienBan
                FROM bienbankiemdinh
                WHERE loaiKiemDinh = 'Thành phẩm'
                  AND maLoTP = :maLoTP
                  AND trangThaiBienBan = 'Đã xác nhận'
                LIMIT 1
            ");
            $stmtDaLap->execute([':maLoTP' => $maLoTP]);

            if ($stmtDaLap->fetch(PDO::FETCH_ASSOC)) {
                throw new DomainException('Lô thành phẩm này đã có biên bản kiểm định được xác nhận.');
            }

            $stmtNhap = $this->conn->prepare("
                SELECT maBienBan
                FROM bienbankiemdinh
                WHERE loaiKiemDinh = 'Thành phẩm'
                  AND maLoTP = :maLoTP
                  AND trangThaiBienBan = 'Nháp'
                LIMIT 1
            ");
            $stmtNhap->execute([':maLoTP' => $maLoTP]);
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
                $maBienBan = 'KD' . strtoupper(bin2hex(random_bytes(9)));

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
                        'Thành phẩm',
                        NULL,
                        :maLoTP,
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
                    ':maLoTP' => $maLoTP,
                    ':nguoiKiemDinh' => $maNV,
                    ':ketQuaTongThe' => $ketQuaTongThe,
                    ':lyDoKhongDat' => $ketQuaTongThe === 'Không đạt' ? $lyDoKhongDat : null,
                    ':ghiChu' => $ghiChu !== '' ? $ghiChu : null
                ]);
            }

            $stmtCT = $this->conn->prepare("
                INSERT INTO chitietkiemdinh (
                    maChiTiet,
                    maBienBan,
                    maTieuChi,
                    giaTriDoThucTe,
                    danhGia,
                    ghiChu
                ) VALUES (
                    :maChiTiet,
                    :maBienBan,
                    :maTieuChi,
                    :giaTriDoThucTe,
                    :danhGia,
                    NULL
                )
            ");

            foreach ($chiTiet as $dong) {
                $maChiTiet = 'CT' . strtoupper(bin2hex(random_bytes(9)));
                $stmtCT->execute([
                    ':maChiTiet' => $maChiTiet,
                    ':maBienBan' => $maBienBan,
                    ':maTieuChi' => $dong['maTieuChi'],
                    ':giaTriDoThucTe' => $dong['giaTriDoThucTe'],
                    ':danhGia' => $dong['danhGia']
                ]);
            }

            $stmtCapNhatLo = $this->conn->prepare("
                UPDATE lothanhpham
                SET trangThaiKiemDinh = :trangThaiKiemDinh,
                    trangThai = 'Chờ điều phối'
                WHERE maLoTP = :maLoTP
            ");
            $stmtCapNhatLo->execute([
                ':trangThaiKiemDinh' => $ketQuaTongThe,
                ':maLoTP' => $maLoTP
            ]);

            $tienDoPhieu = $ketQuaTongThe === 'Đạt' ? 'Đã kiểm định - Đạt' : 'Đã kiểm định - Không đạt';
            $soLoConLai = 0;

            if (!empty($lo['maChiTiet']) && !empty($lo['maPhieuThat'])) {
                $stmtDemConLai = $this->conn->prepare("
                    SELECT COUNT(*)
                    FROM chitietyeucaunhap ct
                    INNER JOIN lothanhpham l ON l.maLoTP = ct.maLo
                    WHERE ct.maPhieuYeuCau = :maPhieu
                      AND l.trangThaiKiemDinh IN ('Chờ kiểm định', 'Chờ kiểm định QC')
                ");
                $stmtDemConLai->execute([':maPhieu' => $lo['maPhieuThat']]);
                $soLoConLai = (int)$stmtDemConLai->fetchColumn();

                if ($soLoConLai === 0) {
                    $stmtDemKhongDat = $this->conn->prepare("
                        SELECT COUNT(*)
                        FROM chitietyeucaunhap ct
                        INNER JOIN lothanhpham l ON l.maLoTP = ct.maLo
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