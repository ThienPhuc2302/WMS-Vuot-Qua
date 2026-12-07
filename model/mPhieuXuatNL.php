<?php
/**
 * =========================================================================
 * MODEL: mPhieuXuatNL.php
 * Chức năng: Lập phiếu xuất nguyên liệu (hỗ trợ xuất đủ & xuất thiếu + BBTH)
 * Use Case: CN007 - Lập phiếu xuất nguyên liệu
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * =========================================================================
 */
class mPhieuXuatNL {
    private PDO $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    private function resolveVt03WarehouseScope(): array {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;
        if (!is_array($user)) {
            return ['scoped' => false, 'maKho' => null];
        }
        $maVaiTro = trim((string)($user['maVaiTro'] ?? ''));
        if ($maVaiTro !== 'VT03') {
            return ['scoped' => false, 'maKho' => null];
        }
        if (array_key_exists('maKho', $user)) {
            $maKho = $user['maKho'] !== null ? trim((string)$user['maKho']) : '';
            return ['scoped' => true, 'maKho' => ($maKho !== '' ? $maKho : null)];
        }
        $maNV = trim((string)($user['maNV'] ?? ''));
        if ($maNV !== '') {
            $stmt = $this->conn->prepare('SELECT maKho FROM nhanvien WHERE maNV = :maNV LIMIT 1');
            $stmt->execute([':maNV' => $maNV]);
            $dbKho = $stmt->fetchColumn();
            $maKho = ($dbKho !== false && $dbKho !== null) ? trim((string)$dbKho) : '';
            return ['scoped' => true, 'maKho' => ($maKho !== '' ? $maKho : null)];
        }
        return ['scoped' => true, 'maKho' => null];
    }

    public function selectAllLenhDieuPhoiXuat(string $search = '', string $status = 'Tất cả'): array {
        $scope = $this->resolveVt03WarehouseScope();
        if ($scope['scoped'] && $scope['maKho'] === null) {
            return [];
        }

        $where = ["p.loaiYeuCau = 'Xuất nguyên liệu'"];
        $params = [];
        if ($scope['scoped']) {
            $where[] = 'l.maKho = :vt03Kho';
            $params[':vt03Kho'] = $scope['maKho'];
        }
        $valid = ['Chờ xuất kho', 'Hoàn tất xuất kho', 'Hoàn tất xuất kho (Thiếu hàng)', 'Đã hủy'];
        if (in_array($status, $valid, true)) {
            $where[] = 'l.trangThai = :status';
            $params[':status'] = $status;
        }
        if ($search !== '') {
            $where[] = '(l.maLenh LIKE :s1 OR l.maPhieuYeuCau LIKE :s2 OR p.xuongYeuCau LIKE :s3 OR k.tenKho LIKE :s4 OR n.tenNL LIKE :s5)';
            $q = '%' . $search . '%';
            $params += [':s1' => $q, ':s2' => $q, ':s3' => $q, ':s4' => $q, ':s5' => $q];
        }
        $sql = 'SELECT l.maLenh, l.maPhieuYeuCau, l.maKho, l.ngayDieuPhoi, l.trangThai,
                p.xuongYeuCau AS donViYeuCau, p.lyDoXuat, p.nguoiYeuCau, k.tenKho,
                COUNT(DISTINCT v.maKho) AS soKhoNguon,
                GROUP_CONCAT(DISTINCT ks.tenKho ORDER BY ks.tenKho SEPARATOR \' / \') AS cacKhoNguon,
                GROUP_CONCAT(DISTINCT n.tenNL ORDER BY n.tenNL SEPARATOR \' \') AS cacNguyenLieu,
                COALESCE(SUM(d.soLuongPhanBo), 0) AS tongPhanBo
            FROM lenhdieuphoixuat l
            JOIN phieuyeucauxuat p ON p.maPhieuYeuCau = l.maPhieuYeuCau
            LEFT JOIN kho k ON k.maKho = l.maKho
            LEFT JOIN chitietdieuphoixuat d ON d.maLenh = l.maLenh
            LEFT JOIN vitrikho v ON v.maViTri = d.maViTri
            LEFT JOIN kho ks ON ks.maKho = v.maKho
            LEFT JOIN longuyenlieu lo ON lo.maLoNL = d.maLoNL
            LEFT JOIN nguyenlieu n ON n.maNL = lo.maNL
            WHERE ' . implode(' AND ', $where) . '
            GROUP BY l.maLenh, l.maPhieuYeuCau, l.maKho, l.ngayDieuPhoi, l.trangThai,
                     p.xuongYeuCau, p.lyDoXuat, p.nguoiYeuCau, k.tenKho
            ORDER BY l.ngayDieuPhoi DESC, l.maLenh DESC';
        $st = $this->conn->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['tenKhoHienThi'] = (int)$r['soKhoNguon'] > 1
                ? 'Nhiều kho (' . $r['cacKhoNguon'] . ')'
                : ($r['cacKhoNguon'] ?: $r['tenKho']);
        }
        unset($r);
        return $rows;
    }

    public function selectChiTietDieuPhoiXuat(string $id): ?array {
        $scope = $this->resolveVt03WarehouseScope();
        if ($scope['scoped'] && $scope['maKho'] === null) {
            return null;
        }

        $params = [':id' => $id];
        $whereScope = '';
        if ($scope['scoped']) {
            $whereScope = ' AND l.maKho = :vt03Kho';
            $params[':vt03Kho'] = $scope['maKho'];
        }

        $sql = 'SELECT l.*, p.xuongYeuCau AS donViYeuCau, p.lyDoXuat, p.nguoiYeuCau, k.tenKho,
                (SELECT GROUP_CONCAT(DISTINCT ks.tenKho ORDER BY ks.tenKho SEPARATOR \' / \')
                 FROM chitietdieuphoixuat d2
                 JOIN vitrikho v2 ON v2.maViTri = d2.maViTri
                 JOIN kho ks ON ks.maKho = v2.maKho
                 WHERE d2.maLenh = l.maLenh) AS cacKhoNguon,
                nv.hoTen AS tenNguoiDieuPhoi
            FROM lenhdieuphoixuat l
            JOIN phieuyeucauxuat p ON p.maPhieuYeuCau = l.maPhieuYeuCau
            LEFT JOIN kho k ON k.maKho = l.maKho
            LEFT JOIN nhanvien nv ON nv.maNV = l.nguoiDieuPhoi
            WHERE l.maLenh = :id AND p.loaiYeuCau = \'Xuất nguyên liệu\'' . $whereScope;
        $st = $this->conn->prepare($sql);
        $st->execute($params);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    public function selectDanhSachChiTietXuat(string $id): array {
        $scope = $this->resolveVt03WarehouseScope();
        if ($scope['scoped'] && $scope['maKho'] === null) {
            return [];
        }

        $params = [':id' => $id];
        $joinScope = '';
        $whereScope = '';
        if ($scope['scoped']) {
            $joinScope = ' JOIN lenhdieuphoixuat ldp_sc ON ldp_sc.maLenh = d.maLenh';
            $whereScope = ' AND ldp_sc.maKho = :vt03Kho';
            $params[':vt03Kho'] = $scope['maKho'];
        }

        $sql = "SELECT d.maChiTiet, d.maLoNL AS maLo, d.maViTri, d.soLuongPhanBo AS soLuongDuKien,
                n.maNL, n.tenNL, n.donViTinh, l.hanSuDung, l.trangThai AS trangThaiLo,
                v.day, v.ke, v.tang, v.maKho, k.tenKho,
                t.maTonKho, COALESCE(t.slTon, 0) AS slTon, COALESCE(t.soLuongTamGiu, 0) AS soLuongTamGiu,
                (
                    SELECT SUM(c2.soLuongThucXuat)
                    FROM chitietphieuxuat c2
                    JOIN phieuxuatkho p2 ON p2.maPXK = c2.maPXK
                    WHERE p2.maLenh = d.maLenh
                      AND p2.trangThai = 'Hoàn tất'
                      AND c2.maLoNL = d.maLoNL
                      AND c2.maViTri = d.maViTri
                ) AS soLuongThucXuat,
                (
                    SELECT GROUP_CONCAT(DISTINCT NULLIF(TRIM(c3.lyDoChenhLech), '') SEPARATOR '; ')
                    FROM chitietphieuxuat c3
                    JOIN phieuxuatkho p3 ON p3.maPXK = c3.maPXK
                    WHERE p3.maLenh = d.maLenh
                      AND p3.trangThai = 'Hoàn tất'
                      AND c3.maLoNL = d.maLoNL
                      AND c3.maViTri = d.maViTri
                ) AS lyDoDong
            FROM chitietdieuphoixuat d{$joinScope}
            JOIN longuyenlieu l ON l.maLoNL = d.maLoNL
            JOIN nguyenlieu n ON n.maNL = l.maNL
            JOIN vitrikho v ON v.maViTri = d.maViTri
            JOIN kho k ON k.maKho = v.maKho
            LEFT JOIN tonkho t ON t.maLoNL = d.maLoNL AND t.maViTri = d.maViTri
            WHERE d.maLenh = :id{$whereScope}
            ORDER BY l.hanSuDung ASC, l.ngaySanXuat ASC, d.maLoNL ASC, d.maViTri ASC";
        $st = $this->conn->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function selectAllPhieuXuat(string $search = '', string $status = 'Tất cả'): array {
        $scope = $this->resolveVt03WarehouseScope();
        if ($scope['scoped'] && $scope['maKho'] === null) {
            return [];
        }

        $where = ["p.loaiYeuCau = 'Xuất nguyên liệu'"];
        $params = [];
        if ($scope['scoped']) {
            $where[] = 'x.maKho = :vt03Kho';
            $params[':vt03Kho'] = $scope['maKho'];
        }
        if ($status === 'Hoàn tất') {
            $where[] = 'x.trangThai = :status';
            $where[] = "l.trangThai = 'Hoàn tất xuất kho'";
            $params[':status'] = $status;
        } elseif ($status === 'Hoàn tất xuất kho (Thiếu hàng)') {
            $where[] = 'x.trangThai = :status';
            $where[] = "l.trangThai = 'Hoàn tất xuất kho (Thiếu hàng)'";
            $params[':status'] = 'Hoàn tất';
        } elseif ($status === 'Đã hủy') {
            $where[] = 'x.trangThai = :status';
            $params[':status'] = $status;
        }
        if ($search !== '') {
            $where[] = '(x.maPXK LIKE :a OR x.maLenh LIKE :b OR x.donViNhan LIKE :c OR k.tenKho LIKE :d)';
            $q = '%' . $search . '%';
            $params += [':a' => $q, ':b' => $q, ':c' => $q, ':d' => $q];
        }
        $sql = 'SELECT x.maPXK, x.maLenh, x.maKho, x.donViNhan, x.ngayXuat, x.nguoiLap,
                x.tongSoLuong, x.lyDoChenhLech, x.trangThai AS trangThaiPhieu,
                l.trangThai AS trangThaiLenh, p.maPhieuYeuCau, p.xuongYeuCau AS donViYeuCau,
                k.tenKho,
                GROUP_CONCAT(DISTINCT src.tenKho ORDER BY src.tenKho SEPARATOR \' / \') AS cacKhoNguon,
                COUNT(c.maChiTiet) AS soDong,
                COALESCE(SUM(c.soLuongDuKien - c.soLuongThucXuat), 0) AS soLuongThieu
            FROM phieuxuatkho x
            JOIN lenhdieuphoixuat l ON l.maLenh = x.maLenh
            JOIN phieuyeucauxuat p ON p.maPhieuYeuCau = l.maPhieuYeuCau
            LEFT JOIN kho k ON k.maKho = x.maKho
            LEFT JOIN chitietphieuxuat c ON c.maPXK = x.maPXK
            LEFT JOIN vitrikho srcv ON srcv.maViTri = c.maViTri
            LEFT JOIN kho src ON src.maKho = srcv.maKho
            WHERE ' . implode(' AND ', $where) . '
            GROUP BY x.maPXK, x.maLenh, x.maKho, x.donViNhan, x.ngayXuat, x.nguoiLap,
                     x.tongSoLuong, x.lyDoChenhLech, x.trangThai, l.trangThai,
                     p.maPhieuYeuCau, p.xuongYeuCau, k.tenKho
            ORDER BY x.ngayXuat DESC, x.maPXK DESC';
        $st = $this->conn->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insertPhieuXuatNL(string $id, string $nv, array $actual, array $reasons): array {
        if ($id === '' || $nv === '') {
            throw new DomainException('Thiếu lệnh điều phối hoặc thông tin nhân viên lập phiếu.');
        }

        $this->conn->beginTransaction();
        try {
            $stNv = $this->conn->prepare('SELECT maNV FROM nhanvien WHERE maNV = :nv LIMIT 1');
            $stNv->execute([':nv' => $nv]);
            if (!$stNv->fetchColumn()) {
                throw new DomainException('Nhân viên lập phiếu không tồn tại trong hệ thống.');
            }

            $st = $this->conn->prepare('SELECT l.*, p.xuongYeuCau
                FROM lenhdieuphoixuat l
                JOIN phieuyeucauxuat p ON p.maPhieuYeuCau = l.maPhieuYeuCau
                WHERE l.maLenh = :id AND p.loaiYeuCau = :loai
                LIMIT 1 FOR UPDATE');
            $st->execute([':id' => $id, ':loai' => 'Xuất nguyên liệu']);
            $order = $st->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                throw new DomainException('Không tìm thấy lệnh điều phối xuất nguyên liệu.');
            }
            $scope = $this->resolveVt03WarehouseScope();
            if ($scope['scoped'] && ($scope['maKho'] === null || $order['maKho'] !== $scope['maKho'])) {
                throw new DomainException('Lệnh điều phối này không thuộc kho được phân công cho bạn.');
            }
            if ($order['trangThai'] !== 'Chờ xuất kho') {
                throw new DomainException('Lệnh này đã được xử lý hoặc không còn ở trạng thái Chờ xuất kho.');
            }

            $st = $this->conn->prepare("SELECT maPXK
                FROM phieuxuatkho
                WHERE maLenh = :id AND trangThai = 'Hoàn tất'
                LIMIT 1 FOR UPDATE");
            $st->execute([':id' => $id]);
            if ($st->fetchColumn()) {
                throw new DomainException('Lệnh đã có phiếu xuất hoàn tất, không thể lập trùng.');
            }

            $st = $this->conn->prepare('SELECT d.maChiTiet, d.maLoNL, d.maViTri, d.soLuongPhanBo,
                    l.maNL, l.hanSuDung, l.trangThaiKiemDinh, l.trangThai AS trangThaiLo,
                    n.tenNL, n.donViTinh,
                    v.maKho, v.trangThaiChuaHang, k.trangThai AS trangThaiKho,
                    t.maTonKho, t.slTon, t.soLuongTamGiu, t.trangThai AS trangThaiTonKho
                FROM chitietdieuphoixuat d
                JOIN longuyenlieu l ON l.maLoNL = d.maLoNL
                JOIN nguyenlieu n ON n.maNL = l.maNL
                JOIN vitrikho v ON v.maViTri = d.maViTri
                JOIN kho k ON k.maKho = v.maKho
                LEFT JOIN tonkho t ON t.maLoNL = d.maLoNL AND t.maViTri = d.maViTri
                WHERE d.maLenh = :id
                ORDER BY d.maChiTiet FOR UPDATE');
            $st->execute([':id' => $id]);
            $lines = $st->fetchAll(PDO::FETCH_ASSOC);
            if (!$lines) {
                throw new DomainException('Lệnh điều phối chưa có dòng phân bổ nguyên liệu.');
            }

            // Chặn gửi thêm mã dòng không thuộc lệnh
            $validKeys = array_column($lines, 'maChiTiet');
            foreach (array_keys($actual) as $submittedKey) {
                if (!in_array((string)$submittedKey, $validKeys, true)) {
                    throw new DomainException('Phát hiện dòng dữ liệu không thuộc lệnh điều phối này.');
                }
            }

            $today = date('Y-m-d');
            $totalPlan = 0.0;
            $totalActual = 0.0;
            $shortLines = [];
            $values = [];
            $lotDeduct = [];
            $nlDeduct = [];
            $whDeduct = [];
            $locations = [];

            foreach ($lines as $line) {
                $key = $line['maChiTiet'];
                if ($line['maTonKho'] === null) {
                    throw new DomainException('Không tìm thấy bản ghi tồn kho cho lô ' . $line['maLoNL'] . ' tại vị trí ' . $line['maViTri'] . '.');
                }

                $plan = round((float)$line['soLuongPhanBo'], 2);
                $totalPlan += $plan;

                if (!array_key_exists($key, $actual) || !is_scalar($actual[$key]) || !is_numeric((string)$actual[$key])) {
                    throw new DomainException('Vui lòng nhập số lượng thực xuất hợp lệ cho từng dòng.');
                }
                $qty = round((float)$actual[$key], 2);
                if (!is_finite($qty) || $qty < 0) {
                    throw new DomainException('Số lượng thực xuất không được âm.');
                }
                if ($qty > $plan + 0.00001) {
                    throw new DomainException('Số lượng thực xuất của ' . $line['tenNL'] . ' không được vượt quá lượng dự kiến phân bổ.');
                }

                $shelfStock = round((float)$line['slTon'], 2);
                if ($qty > $shelfStock + 0.00001) {
                    throw new DomainException('Tồn kho tại kệ ' . $line['maViTri'] . ' không đủ (còn ' . number_format($shelfStock, 2, ',', '.') . ' ' . $line['donViTinh'] . ').');
                }

                if ($qty > 0.00001) {
                    if ($line['trangThaiTonKho'] === 'Chờ hủy') {
                        throw new DomainException('Hàng tại vị trí ' . $line['maViTri'] . ' đang ở trạng thái Chờ hủy, không thể xuất kho (chỉ có thể ghi nhận thực xuất = 0).');
                    }
                    if ($line['trangThaiKiemDinh'] !== 'Đạt' || $line['trangThaiLo'] === 'Khóa') {
                        throw new DomainException('Lô ' . $line['maLoNL'] . ' không đạt kiểm định hoặc đã bị khóa, không thể xuất kho.');
                    }
                    if ($line['hanSuDung'] < $today) {
                        throw new DomainException('Lô ' . $line['maLoNL'] . ' đã hết hạn sử dụng (' . date('d/m/Y', strtotime($line['hanSuDung'])) . '), không thể xuất kho.');
                    }
                    if ($line['trangThaiKho'] !== 'Hoạt động') {
                        throw new DomainException('Kho chứa vị trí ' . $line['maViTri'] . ' hiện không hoạt động.');
                    }
                    if ($line['trangThaiChuaHang'] !== 'Khả dụng') {
                        throw new DomainException('Vị trí kệ ' . $line['maViTri'] . ' hiện đang bị khóa hoặc bảo trì.');
                    }
                }

                $rawReason = $reasons[$key] ?? '';
                if (!is_scalar($rawReason)) {
                    throw new DomainException('Định dạng lý do chênh lệch không hợp lệ.');
                }
                $reason = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', (string)$rawReason));

                if ($qty + 0.00001 < $plan) {
                    if ($reason === '') {
                        throw new DomainException('Bắt buộc nhập lý do chênh lệch cho dòng xuất thiếu.');
                    }
                    if (mb_strlen($reason, 'UTF-8') > 500) {
                        throw new DomainException('Lý do chênh lệch tối đa 500 ký tự.');
                    }
                    $shortLines[] = [
                        'line'     => $line,
                        'shortQty' => round($plan - $qty, 2),
                        'reason'   => $reason,
                    ];
                }

                $values[$key] = [
                    'qty'    => $qty,
                    'reason' => $qty + 0.00001 < $plan ? $reason : null,
                ];
                $totalActual = round($totalActual + $qty, 2);

                if ($qty > 0) {
                    $lotDeduct[$line['maLoNL']] = round(($lotDeduct[$line['maLoNL']] ?? 0.0) + $qty, 2);
                    $nlDeduct[$line['maNL']] = round(($nlDeduct[$line['maNL']] ?? 0.0) + $qty, 2);
                    $whDeduct[$line['maKho']] = round(($whDeduct[$line['maKho']] ?? 0.0) + $qty, 2);
                }
                $locations[$line['maViTri']] = $line['maViTri'];
            }

            $totalShort = round($totalPlan - $totalActual, 2);
            $maPXK = 'PXK_' . date('Ymd_His') . '_' . strtoupper(bin2hex(random_bytes(2)));
            $summary = $totalShort > 0.00001
                ? implode('; ', array_map(
                    fn($x) => $x['line']['maLoNL'] . ' (-' . number_format($x['shortQty'], 2, '.', '') . '): ' . $x['reason'],
                    $shortLines
                ))
                : null;

            $st = $this->conn->prepare("INSERT INTO phieuxuatkho (maPXK, maLenh, maKho, donViNhan, ngayXuat, nguoiLap, tongSoLuong, lyDoChenhLech, trangThai)
                VALUES (:px, :lenh, :kho, :donvi, CURRENT_TIMESTAMP, :nv, :total, :reason, 'Hoàn tất')");
            $st->execute([
                ':px'     => $maPXK,
                ':lenh'   => $id,
                ':kho'    => $order['maKho'],
                ':donvi'  => $order['xuongYeuCau'],
                ':nv'     => $nv,
                ':total'  => $totalActual,
                ':reason' => $summary,
            ]);

            foreach ($lines as $line) {
                $key = $line['maChiTiet'];
                $plan = round((float)$line['soLuongPhanBo'], 2);
                $qty = $values[$key]['qty'];
                $reason = $values[$key]['reason'];

                $st = $this->conn->prepare('INSERT INTO chitietphieuxuat (maChiTiet, maPXK, maLoNL, maLoTP, maViTri, soLuongDuKien, soLuongThucXuat, soLuongPhanBo, lyDoChenhLech)
                    VALUES (:ct, :px, :lot, NULL, :loc, :expected, :actual, :allocated, :reason)');
                $st->execute([
                    ':ct'        => 'CTPX_' . strtoupper(bin2hex(random_bytes(5))),
                    ':px'        => $maPXK,
                    ':lot'       => $line['maLoNL'],
                    ':loc'       => $line['maViTri'],
                    ':expected'  => $plan,
                    ':actual'    => $qty,
                    ':allocated' => $plan,
                    ':reason'    => $reason,
                ]);

                $st = $this->conn->prepare("UPDATE tonkho
                    SET slTon = slTon - :actual,
                        soLuongTamGiu = GREATEST(0, soLuongTamGiu - :allocated),
                        ngayCapNhat = CURRENT_TIMESTAMP
                    WHERE maTonKho = :tk AND slTon >= :checkStock");
                $st->execute([
                    ':actual'     => $qty,
                    ':allocated'  => $plan,
                    ':tk'         => $line['maTonKho'],
                    ':checkStock' => $qty,
                ]);

                $this->conn->prepare("UPDATE tonkho
                    SET trangThai = CASE
                        WHEN trangThai = 'Chờ hủy' THEN 'Chờ hủy'
                        WHEN soLuongTamGiu <= 0 THEN 'Khả dụng'
                        ELSE 'Đang giữ'
                    END
                    WHERE maTonKho = :tk")->execute([':tk' => $line['maTonKho']]);
            }

            // Trừ tồn tổng theo từng lô, nguyên liệu và sức chứa kho (đã khóa FOR UPDATE)
            foreach ($lotDeduct as $maLoNL => $qty) {
                $this->conn->prepare('UPDATE longuyenlieu SET soLuongTon = GREATEST(0, soLuongTon - :q) WHERE maLoNL = :lot')
                    ->execute([':q' => $qty, ':lot' => $maLoNL]);
            }
            foreach ($nlDeduct as $maNL => $qty) {
                $this->conn->prepare('UPDATE nguyenlieu SET soLuongTon = GREATEST(0, soLuongTon - :q) WHERE maNL = :nl')
                    ->execute([':q' => $qty, ':nl' => $maNL]);
            }
            foreach ($whDeduct as $maKho => $qty) {
                $this->conn->prepare('UPDATE kho SET sucChuaHienTai = GREATEST(0, sucChuaHienTai - :q) WHERE maKho = :k')
                    ->execute([':q' => $qty, ':k' => $maKho]);
            }

            foreach ($locations as $loc) {
                $st = $this->conn->prepare('SELECT COALESCE(SUM(slTon), 0) FROM tonkho WHERE maViTri = :v');
                $st->execute([':v' => $loc]);
                $qty = (float)$st->fetchColumn();
                $st = $this->conn->prepare("UPDATE vitrikho
                    SET trangThaiSuDung = CASE
                        WHEN :q1 <= 0 THEN 'Trống'
                        WHEN :q2 >= sucChuaKhaDung THEN 'Đầy'
                        ELSE 'Đang chứa'
                    END
                    WHERE maViTri = :v");
                $st->execute([':q1' => $qty, ':q2' => $qty, ':v' => $loc]);
            }

            $this->conn->prepare("UPDATE longuyenlieu l
                SET l.trangThai = CASE
                    WHEN l.soLuongTon <= 0 THEN 'Đã xuất hết'
                    WHEN EXISTS (SELECT 1 FROM tonkho t WHERE t.maLoNL = l.maLoNL AND t.soLuongTamGiu > 0) THEN 'Đang xuất kho'
                    ELSE 'Đã lưu kho'
                END
                WHERE l.maLoNL IN (SELECT DISTINCT d.maLoNL FROM chitietdieuphoixuat d WHERE d.maLenh = :id)")
                ->execute([':id' => $id]);

            $status = $totalShort > 0.00001 ? 'Hoàn tất xuất kho (Thiếu hàng)' : 'Hoàn tất xuất kho';
            $st = $this->conn->prepare("UPDATE lenhdieuphoixuat
                SET trangThai = :s
                WHERE maLenh = :id AND trangThai = 'Chờ xuất kho'");
            $st->execute([':s' => $status, ':id' => $id]);
            if ($st->rowCount() !== 1) {
                throw new DomainException('Trạng thái lệnh điều phối vừa thay đổi; hãy tải lại trang.');
            }

            $this->conn->prepare("UPDATE phieuyeucauxuat SET trangThai = 'Hoàn tất' WHERE maPhieuYeuCau = :pyc")
                ->execute([':pyc' => $order['maPhieuYeuCau']]);

            if ($totalShort > 0.00001) {
                $st = $this->conn->prepare('INSERT INTO bienbanthieuhang (maBienBan, maPXK, ngayLap, nguoiLap, noiDung, soLuongThieu, lyDoThieu)
                    VALUES (:bb, :px, CURRENT_TIMESTAMP, :nv, :body, :qty, :reason)');
                $st->execute([
                    ':bb'     => 'BBTH_' . date('Ymd') . '_' . strtoupper(bin2hex(random_bytes(4))),
                    ':px'     => $maPXK,
                    ':nv'     => $nv,
                    ':body'   => 'Ghi nhận thiếu hàng khi xuất nguyên liệu theo lệnh ' . $id . '.',
                    ':qty'    => $totalShort,
                    ':reason' => $summary ?: 'Xuất thiếu theo thực tế kiểm đếm tại kho',
                ]);
            }

            $this->conn->commit();
            return [
                'maPXK'        => $maPXK,
                'tongThucXuat' => $totalActual,
                'soLuongThieu' => $totalShort,
                'trangThai'    => $status,
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}