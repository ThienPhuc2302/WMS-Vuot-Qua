<?php
/**
 * =========================================================================
 * MODEL: mThongBao
 * Chức năng: Tổng hợp thông báo / đầu việc theo vai trò, quyền xem (phanquyen),
 *            nhân viên và phạm vi kho của người dùng đang đăng nhập.
 * CSDL: quanlykho_vuotqua - KHÔNG tạo thêm bảng mới, 100% truy vấn dữ liệu thật.
 * Lưu ý: Mỗi khối truy vấn được cô lập; nếu 1 khối lỗi, lỗi được ghi nhận minh bạch
 *        vào getErrors() (trả về trong JSON) thay vì nuốt lỗi âm thầm.
 * =========================================================================
 */
class mThongBao {
    private $conn;
    private $errors = [];

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua.");
        }
    }

    public function getErrors(): array {
        return $this->errors;
    }

    /**
     * Tổng hợp toàn bộ thông báo cho người dùng hiện tại.
     */
    public function tongHop(array $user, array $perms): array {
        $this->errors = [];
        $items = [];

        $maVaiTro = (string)($user['maVaiTro'] ?? '');
        $maNV     = (string)($user['maNV'] ?? '');
        $maKho    = trim((string)($user['maKho'] ?? ''));
        $loaiKho  = trim((string)($user['loaiKho'] ?? ''));
        $isVT03   = ($maVaiTro === 'VT03');

        // Bổ sung loaiKho từ CSDL nếu phiên đăng nhập cũ chưa có
        if ($isVT03 && $maKho !== '' && $loaiKho === '') {
            $row = $this->row("SELECT loaiKho FROM kho WHERE maKho = :maKho LIMIT 1", [':maKho' => $maKho], 'kho.loaiKho');
            $loaiKho = trim((string)($row['loaiKho'] ?? ''));
        }

        $can = function (string $cn) use ($perms): bool {
            return !empty($perms[$cn]['xem']);
        };

        // ---------------------------------------------------------------
        // 1. CN001 - Phiếu yêu cầu nhập / xuất chờ xác nhận
        // ---------------------------------------------------------------
        if ($can('CN001')) {
            $r = $this->row("SELECT COUNT(*) AS c, MAX(maPhieuYeuCau) AS latest, MAX(ngayYeuCau) AS d
                             FROM phieuyeucaunhap WHERE trangThai = 'Chờ xác nhận'", [], 'CN001.nhap');
            $this->push($items, 'pycn_cho_xac_nhan', 'task', 'info', 'fa-solid fa-file-import',
                'Phiếu yêu cầu nhập chờ xác nhận', 'phiếu yêu cầu nhập đang chờ tiếp nhận & xác nhận',
                $r, 'index.php?page=vPhieuYeuCauNhapXuat');

            $r = $this->row("SELECT COUNT(*) AS c, MAX(maPhieuYeuCau) AS latest, MAX(ngayYeuCau) AS d
                             FROM phieuyeucauxuat WHERE trangThai = 'Chờ xác nhận'", [], 'CN001.xuat');
            $this->push($items, 'pycx_cho_xac_nhan', 'task', 'info', 'fa-solid fa-file-export',
                'Phiếu yêu cầu xuất chờ xác nhận', 'phiếu yêu cầu xuất đang chờ tiếp nhận & xác nhận',
                $r, 'index.php?page=vPhieuYeuCauNhapXuat');
        }

        // ---------------------------------------------------------------
        // 2. CN017 / CN023 - Lô chờ kiểm định (QC)
        // ---------------------------------------------------------------
        if ($can('CN017')) {
            $r = $this->row("SELECT COUNT(DISTINCT l.maLoNL) AS c, MAX(l.maLoNL) AS latest, NULL AS d
                             FROM longuyenlieu l
                             INNER JOIN chitietyeucaunhap ct ON ct.maLo = l.maLoNL
                             INNER JOIN phieuyeucaunhap p ON p.maPhieuYeuCau = ct.maPhieuYeuCau
                             WHERE l.trangThaiKiemDinh IN ('Chờ kiểm định', 'Chờ kiểm định QC')
                               AND l.trangThai <> 'Khóa'
                               AND p.trangThai NOT IN ('Chờ xác nhận', 'Đã hủy')", [], 'CN017');
            $this->push($items, 'qc_nl_cho_kiem_dinh', 'task', 'warning', 'fa-solid fa-clipboard-check',
                'Lô nguyên liệu chờ kiểm định', 'lô nguyên liệu đang chờ QC kiểm định',
                $r, 'index.php?page=vKiemDinhNL');
        }
        if ($can('CN023')) {
            $r = $this->row("SELECT COUNT(DISTINCT l.maLoTP) AS c, MAX(l.maLoTP) AS latest, NULL AS d
                             FROM lothanhpham l
                             INNER JOIN chitietyeucaunhap ct ON ct.maLo = l.maLoTP
                             INNER JOIN phieuyeucaunhap p ON p.maPhieuYeuCau = ct.maPhieuYeuCau
                             WHERE l.trangThaiKiemDinh IN ('Chờ kiểm định', 'Chờ kiểm định QC')
                               AND l.trangThai <> 'Khóa'
                               AND p.trangThai NOT IN ('Chờ xác nhận', 'Đã hủy')", [], 'CN023');
            $this->push($items, 'qc_tp_cho_kiem_dinh', 'task', 'warning', 'fa-solid fa-vial-circle-check',
                'Lô thành phẩm chờ kiểm định', 'lô thành phẩm đang chờ QC kiểm định',
                $r, 'index.php?page=vKiemDinhTP');
        }

        // ---------------------------------------------------------------
        // 3. CN003 / CN010 - Lô đã QC chờ điều phối nhập
        // ---------------------------------------------------------------
        if ($can('CN003')) {
            $r = $this->row("SELECT COUNT(DISTINCT l.maLoNL) AS c, MAX(l.maLoNL) AS latest, NULL AS d
                             FROM longuyenlieu l
                             LEFT JOIN chitietyeucaunhap ct ON ct.maLo = l.maLoNL
                             LEFT JOIN phieuyeucaunhap p ON p.maPhieuYeuCau = ct.maPhieuYeuCau
                             WHERE l.trangThai = 'Chờ điều phối'
                               AND l.trangThaiKiemDinh IN ('Đạt', 'Không đạt')
                               AND COALESCE(p.trangThai, '') NOT IN ('Chờ xác nhận', 'Đã hủy')", [], 'CN003');
            $this->push($items, 'dpn_nl_cho_dieu_phoi', 'task', 'warning', 'fa-solid fa-diagram-project',
                'Lô nguyên liệu chờ điều phối nhập', 'lô nguyên liệu đã QC, chờ phân bổ kho tiếp nhận',
                $r, 'index.php?page=vDieuPhoiNhapNL');
        }
        if ($can('CN010')) {
            $r = $this->row("SELECT COUNT(DISTINCT l.maLoTP) AS c, MAX(l.maLoTP) AS latest, NULL AS d
                             FROM lothanhpham l
                             LEFT JOIN chitietyeucaunhap ct ON ct.maLo = l.maLoTP
                             LEFT JOIN phieuyeucaunhap p ON p.maPhieuYeuCau = ct.maPhieuYeuCau
                             WHERE l.trangThai = 'Chờ điều phối'
                               AND l.trangThaiKiemDinh IN ('Đạt', 'Không đạt')
                               AND COALESCE(p.trangThai, '') NOT IN ('Chờ xác nhận', 'Đã hủy')", [], 'CN010');
            $this->push($items, 'dpn_tp_cho_dieu_phoi', 'task', 'warning', 'fa-solid fa-route',
                'Lô thành phẩm chờ điều phối nhập', 'lô thành phẩm đã QC, chờ phân bổ kho tiếp nhận',
                $r, 'index.php?page=vDieuPhoiNhapTP');
        }

        // ---------------------------------------------------------------
        // 4. CN008 / CN012 - Phiếu yêu cầu xuất chờ điều phối
        // ---------------------------------------------------------------
        if ($can('CN008')) {
            $r = $this->row("SELECT COUNT(*) AS c, MAX(maPhieuYeuCau) AS latest, MAX(ngayYeuCau) AS d
                             FROM phieuyeucauxuat
                             WHERE trangThai = 'Chờ điều phối' AND loaiYeuCau = 'Xuất nguyên liệu'", [], 'CN008');
            $this->push($items, 'dpx_nl_cho_dieu_phoi', 'task', 'warning', 'fa-solid fa-box-open',
                'Yêu cầu xuất nguyên liệu chờ điều phối', 'phiếu yêu cầu xuất nguyên liệu chờ điều phối FEFO',
                $r, 'index.php?page=vDieuPhoiXuatNL');
        }
        if ($can('CN012')) {
            $r = $this->row("SELECT COUNT(*) AS c, MAX(maPhieuYeuCau) AS latest, MAX(ngayYeuCau) AS d
                             FROM phieuyeucauxuat
                             WHERE trangThai = 'Chờ điều phối' AND loaiYeuCau = 'Xuất thành phẩm'", [], 'CN012');
            $this->push($items, 'dpx_tp_cho_dieu_phoi', 'task', 'warning', 'fa-solid fa-truck-fast',
                'Yêu cầu xuất thành phẩm chờ điều phối', 'phiếu yêu cầu xuất thành phẩm chờ điều phối FEFO',
                $r, 'index.php?page=vDieuPhoiXuatTP');
        }

        // ---------------------------------------------------------------
        // 5. CN004 / CN019 / CN007 / CN020 / CN022 - Việc của thủ kho
        //    (VT03: bắt buộc lọc theo maKho & loaiKho)
        // ---------------------------------------------------------------
        $khoNL_nhap = true;  $khoTP_nhap = true;
        $khoNL_xuat = true;  $khoTP_xuat = true;
        $khoScoped  = false;
        if ($isVT03) {
            if ($maKho === '') {
                $this->pushRaw($items, 'vt03_chua_gan_kho', 'info', 'warning', 'fa-solid fa-triangle-exclamation',
                    'Chưa được phân công kho phụ trách',
                    'Tài khoản chưa được gán mã kho. Vui lòng liên hệ Quản lý kho hoặc Quản trị viên.',
                    1, 'Cần cập nhật', 'index.php?page=vThongTinKho');
                $khoNL_nhap = $khoTP_nhap = $khoNL_xuat = $khoTP_xuat = false;
            } else {
                $khoScoped = true;
                if ($loaiKho === 'Kho NVL') {
                    $khoTP_nhap = false; $khoTP_xuat = false;
                } elseif ($loaiKho === 'Kho Thành phẩm') {
                    $khoNL_nhap = false; $khoNL_xuat = false;
                } elseif ($loaiKho === 'Kho Hàng lỗi') {
                    $khoNL_xuat = false; $khoTP_xuat = false;
                }
            }
        }

        $scopeParams = $khoScoped ? [':maKho' => $maKho] : [];

        // Lệnh chờ nhập kho (tách NL / TP)
        foreach ([
            ['CN004', 'maLoNL', $khoNL_nhap, 'kho_nhap_nl', 'Lệnh chờ nhập kho nguyên liệu', 'fa-solid fa-dolly', 'vPhieuNhapNL'],
            ['CN019', 'maLoTP', $khoTP_nhap, 'kho_nhap_tp', 'Lệnh chờ nhập kho thành phẩm', 'fa-solid fa-box-archive', 'vPhieuNhapTP'],
        ] as [$cn, $colLo, $allow, $key, $title, $icon, $page]) {
            if (!$can($cn) || !$allow) {
                continue;
            }
            $sql = "SELECT COUNT(DISTINCT ctdp.maLenhDieuPhoi) AS c, MAX(ldp.maLenhDieuPhoi) AS latest, MAX(ldp.ngayDieuPhoi) AS d
                    FROM chitietdieuphoinhap ctdp
                    INNER JOIN lenhdieuphoinhap ldp ON ctdp.maLenhDieuPhoi = ldp.maLenhDieuPhoi
                    WHERE ctdp.trangThai = 'Chờ nhập kho' AND ctdp.{$colLo} IS NOT NULL"
                 . ($khoScoped ? " AND ctdp.maKhoTiepNhan = :maKho" : "");
            $r = $this->row($sql, $scopeParams, $cn);
            $this->push($items, $key, 'task', 'warning', $icon, $title,
                'lệnh điều phối đang chờ lập phiếu nhập kho' . ($khoScoped ? ' tại kho ' . $maKho : ''),
                $r, 'index.php?page=' . $page);
        }

        // Lệnh chờ xuất kho (tách NL / TP theo loaiYeuCau)
        foreach ([
            ['CN007', 'Xuất nguyên liệu', $khoNL_xuat, 'kho_xuat_nl', 'Lệnh chờ xuất kho nguyên liệu', 'fa-solid fa-truck-ramp-box', 'vPhieuXuatNL'],
            ['CN020', 'Xuất thành phẩm', $khoTP_xuat, 'kho_xuat_tp', 'Lệnh chờ xuất kho thành phẩm', 'fa-solid fa-truck-moving', 'vPhieuXuatTP'],
        ] as [$cn, $loaiYC, $allow, $key, $title, $icon, $page]) {
            if (!$can($cn) || !$allow) {
                continue;
            }
            $params = [':loai' => $loaiYC];
            $sql = "SELECT COUNT(DISTINCT l.maLenh) AS c, MAX(l.maLenh) AS latest, MAX(l.ngayDieuPhoi) AS d
                    FROM lenhdieuphoixuat l
                    INNER JOIN phieuyeucauxuat p ON p.maPhieuYeuCau = l.maPhieuYeuCau
                    WHERE l.trangThai = 'Chờ xuất kho' AND p.loaiYeuCau = :loai";
            if ($khoScoped) {
                $sql .= " AND (l.maKho = :maKho1 OR EXISTS (
                              SELECT 1 FROM chitietdieuphoixuat ct
                              INNER JOIN vitrikho v ON v.maViTri = ct.maViTri
                              WHERE ct.maLenh = l.maLenh AND v.maKho = :maKho2))";
                $params[':maKho1'] = $maKho;
                $params[':maKho2'] = $maKho;
            }
            $r = $this->row($sql, $params, $cn);
            $this->push($items, $key, 'task', 'warning', $icon, $title,
                'lệnh điều phối đang chờ lập phiếu xuất kho' . ($khoScoped ? ' tại kho ' . $maKho : ''),
                $r, 'index.php?page=' . $page);
        }

        // Đề nghị chờ xuất tiêu hủy
        if ($can('CN022') && !($isVT03 && $maKho === '')) {
            $sql = "SELECT COUNT(*) AS c, MAX(dn.maDeNghi) AS latest, MAX(dn.ngayDeNghi) AS d
                    FROM denghitieuhuy dn";
            if ($khoScoped) {
                $sql .= " INNER JOIN tonkho t ON t.maTonKho = dn.maTonKho
                          INNER JOIN vitrikho v ON v.maViTri = t.maViTri";
            }
            $sql .= " WHERE dn.trangThai = 'Đã duyệt'" . ($khoScoped ? " AND v.maKho = :maKho" : "");
            $r = $this->row($sql, $scopeParams, 'CN022');
            $this->push($items, 'kho_xuat_tieu_huy', 'task', 'warning', 'fa-solid fa-file-circle-xmark',
                'Đề nghị chờ xuất kho tiêu hủy', 'đề nghị đã được duyệt, chờ lập phiếu xuất tiêu hủy',
                $r, 'index.php?page=vPhieuXuatTieuHuy');
        }

        // ---------------------------------------------------------------
        // 6. CN016 - Đợt kiểm kê được phân công cho nhân viên hiện tại
        // ---------------------------------------------------------------
        if ($can('CN016') && $maNV !== '') {
            $r = $this->row("SELECT COUNT(DISTINCT d.maDotKiemKe) AS c, MAX(d.maDotKiemKe) AS latest, MAX(d.ngayKetThuc) AS d,
                                    COALESCE(SUM(pc.vaiTroTrongNhom = 'Trưởng nhóm'), 0) AS truongNhom
                             FROM dotkiemke d
                             INNER JOIN phancongkiemke pc ON pc.maDotKiemKe = d.maDotKiemKe AND pc.maNV = :maNV
                             WHERE d.trangThai NOT IN ('Mới tạo', 'Hoàn tất', 'Hoàn thành', 'Đã hoàn tất', 'Hủy', 'Đã hủy')",
                [':maNV' => $maNV], 'CN016');
            if ($r && (int)$r['c'] > 0) {
                $tn = (int)($r['truongNhom'] ?? 0);
                $roleNote = $tn > 0
                    ? "Bạn là Trưởng nhóm ở {$tn} đợt"
                    : 'Bạn tham gia với vai trò Thành viên';
                $this->pushRaw($items, 'kiem_ke_dot_dang_chay', 'task', 'warning', 'fa-solid fa-list-check',
                    'Đợt kiểm kê đang thực hiện',
                    "{$r['c']} đợt kiểm kê đang diễn ra (mới nhất: {$r['latest']}). {$roleNote}.",
                    (int)$r['c'], $this->fmtDate($r['d'], 'Hạn '), 'index.php?page=vBienBanKiemKe', (string)$r['latest']);
            }
        }

        // ---------------------------------------------------------------
        // 7. CN018 / CN013 - Chênh lệch, hồ sơ bị từ chối
        // ---------------------------------------------------------------
        if ($can('CN018')) {
            $r = $this->row("SELECT COUNT(DISTINCT bb.maBienBan) AS c, MAX(bb.maBienBan) AS latest, MAX(bb.ngayKiemKe) AS d
                             FROM bienbankiemke bb
                             WHERE bb.trangThai IN ('Đang đếm', 'Chờ duyệt', 'Đã duyệt')
                               AND EXISTS (SELECT 1 FROM chitietkiemke ct
                                           WHERE ct.maBienBan = bb.maBienBan AND COALESCE(ct.soLuongChenhLech, 0) <> 0)
                               AND NOT EXISTS (SELECT 1 FROM bienbanxulychenhlech xl WHERE xl.maBienBan = bb.maBienBan)",
                [], 'CN018.chua_xu_ly');
            $this->push($items, 'chenh_lech_chua_lap_xu_ly', 'task', 'warning', 'fa-solid fa-scale-unbalanced',
                'Biên bản kiểm kê có chênh lệch chưa xử lý', 'biên bản có chênh lệch chưa lập biên bản xử lý',
                $r, 'index.php?page=vXuLyChenhLech');

            $r = $this->row("SELECT COUNT(*) AS c, MAX(maBienBanXuLy) AS latest, MAX(ngayXuLy) AS d
                             FROM bienbanxulychenhlech WHERE trangThai = 'Từ chối'", [], 'CN018.tu_choi');
            $this->push($items, 'chenh_lech_bi_tu_choi', 'alert', 'danger', 'fa-solid fa-circle-xmark',
                'Hồ sơ xử lý chênh lệch bị từ chối', 'hồ sơ bị Ban giám đốc từ chối, cần chỉnh sửa và trình lại',
                $r, 'index.php?page=vXuLyChenhLech');
        }
        if ($can('CN013')) {
            $r = $this->row("SELECT COUNT(*) AS c, MAX(maDeNghi) AS latest, MAX(ngayDeNghi) AS d
                             FROM denghitieuhuy WHERE trangThai = 'Từ chối'", [], 'CN013.dntd');
            $this->push($items, 'de_nghi_tieu_huy_bi_tu_choi', 'alert', 'danger', 'fa-solid fa-circle-xmark',
                'Đề nghị tiêu hủy bị từ chối', 'đề nghị bị từ chối, cần chỉnh sửa và trình lại',
                $r, 'index.php?page=vDeNghiTieuHuy');

            $r = $this->row("SELECT COUNT(*) AS c, MAX(maBienBan) AS latest, MAX(ngayLap) AS d
                             FROM bienbanxulyhanghong WHERE trangThai = 'Từ chối'", [], 'CN013.bbhh');
            $this->push($items, 'bien_ban_hang_hong_bi_tu_choi', 'alert', 'danger', 'fa-solid fa-circle-xmark',
                'Biên bản xử lý hàng hỏng bị từ chối', 'biên bản bị từ chối, cần chỉnh sửa và trình lại',
                $r, 'index.php?page=vDeNghiTieuHuy');
        }

        // ---------------------------------------------------------------
        // 8. CN024 / CN014 - Hồ sơ chờ Ban giám đốc phê duyệt
        // ---------------------------------------------------------------
        if ($can('CN024')) {
            $a = $this->row("SELECT COUNT(*) AS c, MAX(maBienBanXuLy) AS latest, MAX(ngayXuLy) AS d
                             FROM bienbanxulychenhlech WHERE trangThai = 'Chờ duyệt'", [], 'CN024.chenh_lech');
            $b = $this->row("SELECT COUNT(*) AS c, MAX(maDeNghi) AS latest, MAX(ngayDeNghi) AS d
                             FROM denghitieuhuy WHERE trangThai = 'Chờ duyệt'", [], 'CN024.tieu_huy');
            $c = $this->row("SELECT COUNT(*) AS c, MAX(maBienBan) AS latest, MAX(ngayLap) AS d
                             FROM bienbanxulyhanghong WHERE trangThai = 'Chờ duyệt'", [], 'CN024.hang_hong');
            $na = (int)($a['c'] ?? 0); $nb = (int)($b['c'] ?? 0); $nc = (int)($c['c'] ?? 0);
            $total = $na + $nb + $nc;
            if ($total > 0) {
                $parts = [];
                if ($na > 0) $parts[] = "{$na} xử lý chênh lệch";
                if ($nb > 0) $parts[] = "{$nb} đề nghị tiêu hủy";
                if ($nc > 0) $parts[] = "{$nc} xử lý hàng hỏng";
                $latestDate = max(array_filter([(string)($a['d'] ?? ''), (string)($b['d'] ?? ''), (string)($c['d'] ?? '')]) ?: ['']);
                $this->pushRaw($items, 'phe_duyet_cho_duyet', 'task', 'warning', 'fa-solid fa-check-double',
                    'Hồ sơ chờ phê duyệt',
                    'Cần phê duyệt: ' . implode(', ', $parts) . '.',
                    $total, $this->fmtDate($latestDate, 'Mới nhất '), 'index.php?page=vPhieuPheDuyet');
            }
        }
        if ($can('CN014')) {
            $r = $this->row("SELECT COUNT(*) AS c, MAX(maYeuCau) AS latest, MAX(ngayYeuCau) AS d
                             FROM yeucauxuatbosung WHERE trangThai = 'Chờ duyệt'", [], 'CN014');
            $this->push($items, 'xuat_bo_sung_cho_duyet', 'task', 'warning', 'fa-solid fa-file-circle-check',
                'Yêu cầu xuất bổ sung chờ phê duyệt', 'yêu cầu xuất bổ sung đang chờ Ban giám đốc duyệt',
                $r, 'index.php?page=vPheDuyetXuatBoSung');
        }

        // ---------------------------------------------------------------
        // 9. Cảnh báo vận hành: hạn sử dụng & tồn tối thiểu
        // ---------------------------------------------------------------
        $canTonKho   = $can('CN026') || $can('CN027');
        $alertScoped = ($isVT03 && $maKho !== '');
        if ($canTonKho || $alertScoped) {
            if ($alertScoped) {
                $urlTon = 'index.php?page=vThongTinKho';
            } elseif ($can('CN026')) {
                $urlTon = 'index.php?page=vTonKho';
            } else {
                $urlTon = 'index.php?page=vBaoCaoThongKeTP';
            }

            $baseHsd = "SELECT COUNT(DISTINCT t.maTonKho) AS c,
                               MAX(COALESCE(t.maLoNL, t.maLoTP)) AS latest,
                               MIN(COALESCE(lnl.hanSuDung, ltp.hanSuDung)) AS d
                        FROM tonkho t
                        INNER JOIN vitrikho v ON v.maViTri = t.maViTri
                        LEFT JOIN longuyenlieu lnl ON lnl.maLoNL = t.maLoNL
                        LEFT JOIN lothanhpham ltp ON ltp.maLoTP = t.maLoTP
                        WHERE t.slTon > 0 AND t.trangThai <> 'Chờ hủy'";
            $hsdParams = [];
            if ($alertScoped) {
                $baseHsd .= " AND v.maKho = :maKho";
                $hsdParams[':maKho'] = $maKho;
            }

            $r = $this->row($baseHsd . " AND COALESCE(lnl.hanSuDung, ltp.hanSuDung) <= CURDATE()", $hsdParams, 'canh_bao.qua_han');
            $this->push($items, 'canh_bao_qua_han', 'alert', 'danger', 'fa-solid fa-hourglass-end',
                'Lô hàng đã quá hạn sử dụng', 'vị trí lưu trữ còn tồn lô hàng quá hạn' . ($alertScoped ? ' tại kho ' . $maKho : ''),
                $r, $urlTon);

            $r = $this->row($baseHsd . " AND COALESCE(lnl.hanSuDung, ltp.hanSuDung) > CURDATE()
                                         AND COALESCE(lnl.hanSuDung, ltp.hanSuDung) <= DATE_ADD(CURDATE(), INTERVAL 14 DAY)",
                $hsdParams, 'canh_bao.can_han');
            $this->push($items, 'canh_bao_can_han', 'alert', 'warning', 'fa-solid fa-hourglass-half',
                'Lô hàng cận hạn khẩn cấp (≤ 14 ngày)', 'vị trí lưu trữ còn tồn lô hàng sắp hết hạn' . ($alertScoped ? ' tại kho ' . $maKho : ''),
                $r, $urlTon);
        }

        if ($can('CN002')) {
            $r = $this->row("SELECT COUNT(*) AS c, MAX(maNL) AS latest, NULL AS d
                             FROM nguyenlieu WHERE trangThai = 'Hoạt động' AND soLuongTon < dinhMucToiThieu",
                [], 'CN002.ton_toi_thieu');
            $this->push($items, 'nl_duoi_dinh_muc', 'alert', 'warning', 'fa-solid fa-arrow-trend-down',
                'Nguyên liệu dưới định mức tối thiểu', 'nguyên liệu có tồn kho thấp hơn định mức tối thiểu',
                $r, 'index.php?page=vNguyenLieu');
        }
        if ($can('CN011')) {
            $r = $this->row("SELECT COUNT(*) AS c, MAX(maTP) AS latest, NULL AS d
                             FROM thanhpham WHERE trangThai = 'Hoạt động' AND soLuongTon < soLuongToiThieu",
                [], 'CN011.ton_toi_thieu');
            $this->push($items, 'tp_duoi_dinh_muc', 'alert', 'warning', 'fa-solid fa-arrow-trend-down',
                'Thành phẩm dưới mức tồn tối thiểu', 'thành phẩm có tồn kho thấp hơn mức tối thiểu',
                $r, 'index.php?page=vThanhPham');
        }

        // ---------------------------------------------------------------
        // 10. CN005 - Quản trị tài khoản
        // ---------------------------------------------------------------
        if ($can('CN005')) {
            $r = $this->row("SELECT COUNT(*) AS c, MAX(nv.maNV) AS latest, NULL AS d
                             FROM nhanvien nv
                             LEFT JOIN taikhoan tk ON tk.maNV = nv.maNV
                             WHERE tk.maNV IS NULL", [], 'CN005.chua_co_tk');
            $this->push($items, 'nv_chua_co_tai_khoan', 'task', 'info', 'fa-solid fa-user-plus',
                'Nhân viên chưa có tài khoản', 'nhân viên chưa được cấp tài khoản đăng nhập',
                $r, 'index.php?page=vTaiKhoan');

            $r = $this->row("SELECT COUNT(*) AS c, MAX(maTaiKhoan) AS latest, NULL AS d
                             FROM taikhoan WHERE trangThai = 'Chờ kích hoạt'", [], 'CN005.cho_kich_hoat');
            $this->push($items, 'tk_cho_kich_hoat', 'task', 'info', 'fa-solid fa-user-clock',
                'Tài khoản chờ kích hoạt', 'tài khoản đang chờ kích hoạt',
                $r, 'index.php?page=vTaiKhoan');
        }

        // Sắp xếp ưu tiên: danger -> warning -> info, sau đó theo số lượng giảm dần
        $rank = ['danger' => 0, 'warning' => 1, 'info' => 2];
        usort($items, function ($x, $y) use ($rank) {
            $rx = $rank[$x['severity']] ?? 3;
            $ry = $rank[$y['severity']] ?? 3;
            if ($rx !== $ry) {
                return $rx <=> $ry;
            }
            return $y['count'] <=> $x['count'];
        });

        return $items;
    }

    // ------------------------------------------------------------------
    // Tiện ích nội bộ
    // ------------------------------------------------------------------

    /**
     * Chạy 1 truy vấn Prepared Statement lấy 1 dòng. Nếu lỗi: ghi nhận minh bạch vào $this->errors.
     */
    private function row(string $sql, array $params, string $label): ?array {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (PDOException $e) {
            error_log("mThongBao[{$label}]: " . $e->getMessage());
            $this->errors[] = ['source' => $label, 'message' => $e->getMessage()];
            return null;
        }
    }

    private function fmtDate($value, string $prefix = ''): string {
        $value = trim((string)$value);
        if ($value === '' || $value === '0000-00-00') {
            return 'Đang chờ xử lý';
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return 'Đang chờ xử lý';
        }
        $format = (strlen($value) > 10) ? 'd/m/Y H:i' : 'd/m/Y';
        return $prefix . date($format, $ts);
    }

    /**
     * Thêm thông báo từ 1 dòng kết quả COUNT (bỏ qua nếu count <= 0 hoặc truy vấn lỗi).
     */
    private function push(array &$items, string $key, string $category, string $severity, string $icon,
                          string $title, string $descTail, ?array $r, string $url): void {
        if (!$r) {
            return;
        }
        $count = (int)($r['c'] ?? 0);
        if ($count <= 0) {
            return;
        }
        $latest = trim((string)($r['latest'] ?? ''));
        $desc = "{$count} {$descTail}" . ($latest !== '' ? " (mới nhất: {$latest})" : '') . '.';
        $dateLabel = $this->fmtDate($r['d'] ?? '', '');
        $this->pushRaw($items, $key, $category, $severity, $icon, $title, $desc, $count, $dateLabel, $url, $latest);
    }

    private function pushRaw(array &$items, string $key, string $category, string $severity, string $icon,
                             string $title, string $description, int $count, string $timeLabel,
                             string $url, string $latest = ''): void {
        $items[] = [
            'id'          => $key . ':' . $count . ($latest !== '' ? ':' . $latest : ''),
            'key'         => $key,
            'category'    => $category,
            'severity'    => $severity,
            'icon'        => $icon,
            'title'       => $title,
            'description' => $description,
            'count'       => $count,
            'timeLabel'   => $timeLabel,
            'url'         => $url
        ];
    }
}
