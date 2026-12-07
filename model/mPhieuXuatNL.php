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
        $detailJoinFilter = '';
        if ($scope['scoped']) {
            $where[] = 'EXISTS (
                SELECT 1
                FROM chitietdieuphoixuat d_sc
                JOIN vitrikho v_sc ON v_sc.maViTri = d_sc.maViTri
                WHERE d_sc.maLenh = l.maLenh
                  AND v_sc.maKho = :vt03KhoExist
            )';
            $params[':vt03KhoExist'] = $scope['maKho'];
            $detailJoinFilter = ' AND v.maKho = :vt03KhoJoin';
            $params[':vt03KhoJoin'] = $scope['maKho'];
        }
        $valid = ['Chờ xuất kho', 'Hoàn tất xuất kho', 'Hoàn tất xuất kho (Thiếu hàng)', 'Đã hủy'];
        if (in_array($status, $valid, true)) {
            $where[] = 'l.trangThai = :status';
            $params[':status'] = $status;
            if ($scope['scoped'] && $status === 'Chờ xuất kho') {
                // Kho của VT03 đã lập phiếu hoàn tất thì không hiện lại trong danh sách chờ xuất của kho đó
                $where[] = "NOT EXISTS (
                    SELECT 1
                    FROM phieuxuatkho px_done
                    WHERE px_done.maLenh = l.maLenh
                      AND px_done.maKho = :vt03KhoNotDone
                      AND px_done.trangThai = 'Hoàn tất'
                )";
                $params[':vt03KhoNotDone'] = $scope['maKho'];
            }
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
                COALESCE(SUM(CASE WHEN v.maViTri IS NOT NULL THEN d.soLuongPhanBo ELSE 0 END), 0) AS tongPhanBo
            FROM lenhdieuphoixuat l
            JOIN phieuyeucauxuat p ON p.maPhieuYeuCau = l.maPhieuYeuCau
            LEFT JOIN kho k ON k.maKho = l.maKho
            LEFT JOIN chitietdieuphoixuat d ON d.maLenh = l.maLenh
            LEFT JOIN vitrikho v ON v.maViTri = d.maViTri' . $detailJoinFilter . '
            LEFT JOIN kho ks ON ks.maKho = v.maKho
            LEFT JOIN longuyenlieu lo ON lo.maLoNL = d.maLoNL AND v.maViTri IS NOT NULL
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
        $pxkKhoSelect = 'NULL AS maPXKKhoNay, NULL AS trangThaiPXKKhoNay';
        if ($scope['scoped']) {
            $whereScope = ' AND EXISTS (
                SELECT 1
                FROM chitietdieuphoixuat d_sc
                JOIN vitrikho v_sc ON v_sc.maViTri = d_sc.maViTri
                WHERE d_sc.maLenh = l.maLenh
                  AND v_sc.maKho = :vt03Kho
            )';
            $params[':vt03Kho'] = $scope['maKho'];
            $pxkKhoSelect = "(SELECT pxk_k.maPXK
                 FROM phieuxuatkho pxk_k
                 WHERE pxk_k.maLenh = l.maLenh AND pxk_k.maKho = :vt03KhoPxk AND pxk_k.trangThai = 'Hoàn tất'
                 ORDER BY pxk_k.ngayXuat DESC LIMIT 1) AS maPXKKhoNay,
                (SELECT pxk_k2.trangThai
                 FROM phieuxuatkho pxk_k2
                 WHERE pxk_k2.maLenh = l.maLenh AND pxk_k2.maKho = :vt03KhoPxk2 AND pxk_k2.trangThai = 'Hoàn tất'
                 ORDER BY pxk_k2.ngayXuat DESC LIMIT 1) AS trangThaiPXKKhoNay";
            $params[':vt03KhoPxk'] = $scope['maKho'];
            $params[':vt03KhoPxk2'] = $scope['maKho'];
        }

        $sql = 'SELECT l.*, p.xuongYeuCau AS donViYeuCau, p.lyDoXuat, p.nguoiYeuCau, k.tenKho,
                (SELECT GROUP_CONCAT(DISTINCT ks.tenKho ORDER BY ks.tenKho SEPARATOR \' / \')
                 FROM chitietdieuphoixuat d2
                 JOIN vitrikho v2 ON v2.maViTri = d2.maViTri
                 JOIN kho ks ON ks.maKho = v2.maKho
                 WHERE d2.maLenh = l.maLenh' . ($scope['scoped'] ? ' AND v2.maKho = :vt03KhoTen' : '') . ') AS cacKhoNguon,
                (SELECT COUNT(DISTINCT v3.maKho)
                 FROM chitietdieuphoixuat d3
                 JOIN vitrikho v3 ON v3.maViTri = d3.maViTri
                 WHERE d3.maLenh = l.maLenh) AS tongSoKhoTrongLenh,
                ' . $pxkKhoSelect . ',
                nv.hoTen AS tenNguoiDieuPhoi
            FROM lenhdieuphoixuat l
            JOIN phieuyeucauxuat p ON p.maPhieuYeuCau = l.maPhieuYeuCau
            LEFT JOIN kho k ON k.maKho = l.maKho
            LEFT JOIN nhanvien nv ON nv.maNV = l.nguoiDieuPhoi
            WHERE l.maLenh = :id AND p.loaiYeuCau = \'Xuất nguyên liệu\'' . $whereScope;
        if ($scope['scoped']) {
            $params[':vt03KhoTen'] = $scope['maKho'];
        }
        $st = $this->conn->prepare($sql);
        $st->execute($params);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            return null;
        }
        $r['daXuatKhoNay'] = $scope['scoped'] && !empty($r['maPXKKhoNay']);
        $r['khoDangThaoTac'] = $scope['scoped'] ? $scope['maKho'] : null;
        return $r;
    }

    public function selectDanhSachChiTietXuat(string $id): array {
        $scope = $this->resolveVt03WarehouseScope();
        if ($scope['scoped'] && $scope['maKho'] === null) {
            return [];
        }

        $params = [':id' => $id];
        $whereScope = '';
        $pxkKhoCond = '';
        if ($scope['scoped']) {
            $whereScope = ' AND v.maKho = :vt03Kho';
            $pxkKhoCond = ' AND p2.maKho = :vt03KhoPx2';
            $params[':vt03Kho'] = $scope['maKho'];
            $params[':vt03KhoPx2'] = $scope['maKho'];
            $params[':vt03KhoPx3'] = $scope['maKho'];
        }
        $pxkKhoCond3 = $scope['scoped'] ? ' AND p3.maKho = :vt03KhoPx3' : '';

        $sql = "SELECT d.maChiTiet, d.maLoNL AS maLo, d.maViTri, d.soLuongPhanBo AS soLuongDuKien,
                n.maNL, n.tenNL, n.donViTinh, l.hanSuDung, l.trangThai AS trangThaiLo,
                v.day, v.ke, v.tang, v.maKho, k.tenKho,
                t.maTonKho, COALESCE(t.slTon, 0) AS slTon, COALESCE(t.soLuongTamGiu, 0) AS soLuongTamGiu,
                (
                    SELECT SUM(c2.soLuongThucXuat)
                    FROM chitietphieuxuat c2
                    JOIN phieuxuatkho p2 ON p2.maPXK = c2.maPXK
                    WHERE p2.maLenh = d.maLenh
                      AND p2.trangThai = 'Hoàn tất'{$pxkKhoCond}
                      AND c2.maLoNL = d.maLoNL
                      AND c2.maViTri = d.maViTri
                ) AS soLuongThucXuat,
                (
                    SELECT GROUP_CONCAT(DISTINCT NULLIF(TRIM(c3.lyDoChenhLech), '') SEPARATOR '; ')
                    FROM chitietphieuxuat c3
                    JOIN phieuxuatkho p3 ON p3.maPXK = c3.maPXK
                    WHERE p3.maLenh = d.maLenh
                      AND p3.trangThai = 'Hoàn tất'{$pxkKhoCond3}
                      AND c3.maLoNL = d.maLoNL
                      AND c3.maViTri = d.maViTri
                ) AS lyDoDong
            FROM chitietdieuphoixuat d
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
            $where[] = 'NOT EXISTS (SELECT 1 FROM chitietphieuxuat cx WHERE cx.maPXK = x.maPXK AND cx.soLuongThucXuat + 0.00001 < cx.soLuongDuKien)';
            $params[':status'] = $status;
        } elseif ($status === 'Hoàn tất xuất kho (Thiếu hàng)') {
            $where[] = 'x.trangThai = :status';
            $where[] = 'EXISTS (SELECT 1 FROM chitietphieuxuat cx WHERE cx.maPXK = x.maPXK AND cx.soLuongThucXuat + 0.00001 < cx.soLuongDuKien)';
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
            if ($scope['scoped'] && $scope['maKho'] === null) {
                throw new DomainException('Tài khoản nhân viên kho chưa được phân công kho phụ trách.');
            }
            if ($order['trangThai'] !== 'Chờ xuất kho') {
                throw new DomainException('Lệnh này đã được xử lý hoặc không còn ở trạng thái Chờ xuất kho.');
            }

            if ($scope['scoped']) {
                $targetKho = $scope['maKho'];
                $st = $this->conn->prepare("SELECT maPXK
                    FROM phieuxuatkho
                    WHERE maLenh = :id AND maKho = :kho AND trangThai = 'Hoàn tất'
                    LIMIT 1 FOR UPDATE");
                $st->execute([':id' => $id, ':kho' => $targetKho]);
                if ($st->fetchColumn()) {
                    throw new DomainException('Kho của bạn đã lập phiếu xuất hoàn tất cho lệnh này, không thể lập trùng.');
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
                    WHERE d.maLenh = :id AND v.maKho = :kho
                    ORDER BY d.maChiTiet FOR UPDATE');
                $st->execute([':id' => $id, ':kho' => $targetKho]);
                $lines = $st->fetchAll(PDO::FETCH_ASSOC);
                if (!$lines) {
                    throw new DomainException('Lệnh điều phối này không có dòng nguyên liệu nào thuộc kho được phân công cho bạn.');
                }
            } else {
                // Vai trò không bị giới hạn 1 kho: chỉ lấy các dòng thuộc kho chưa lập phiếu hoàn tất
                $st = $this->conn->prepare("SELECT d.maChiTiet, d.maLoNL, d.maViTri, d.soLuongPhanBo,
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
                      AND NOT EXISTS (
                          SELECT 1 FROM phieuxuatkho px_done
                          WHERE px_done.maLenh = d.maLenh
                            AND px_done.maKho = v.maKho
                            AND px_done.trangThai = 'Hoàn tất'
                      )
                    ORDER BY d.maChiTiet FOR UPDATE");
                $st->execute([':id' => $id]);
                $lines = $st->fetchAll(PDO::FETCH_ASSOC);
                if (!$lines) {
                    throw new DomainException('Lệnh đã có phiếu xuất hoàn tất cho tất cả các kho, không thể lập trùng.');
                }
                $targetKho = $lines[0]['maKho'] ?? $order['maKho'];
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
                ':kho'    => $targetKho,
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

            $stRemain = $this->conn->prepare("SELECT COUNT(DISTINCT v.maKho)
                FROM chitietdieuphoixuat d
                JOIN vitrikho v ON v.maViTri = d.maViTri
                WHERE d.maLenh = :id
                  AND NOT EXISTS (
                      SELECT 1
                      FROM phieuxuatkho px
                      WHERE px.maLenh = d.maLenh
                        AND px.maKho = v.maKho
                        AND px.trangThai = 'Hoàn tất'
                  )");
            $stRemain->execute([':id' => $id]);
            $remainingWarehouses = (int)$stRemain->fetchColumn();

            if ($remainingWarehouses === 0 || !$scope['scoped']) {
                $stAnyShort = $this->conn->prepare("SELECT 1
                    FROM chitietphieuxuat c
                    JOIN phieuxuatkho p ON p.maPXK = c.maPXK
                    WHERE p.maLenh = :id
                      AND p.trangThai = 'Hoàn tất'
                      AND c.soLuongThucXuat + 0.00001 < c.soLuongDuKien
                    LIMIT 1");
                $stAnyShort->execute([':id' => $id]);
                $hasAnyShortage = (bool)$stAnyShort->fetchColumn() || ($totalShort > 0.00001);

                $status = $hasAnyShortage ? 'Hoàn tất xuất kho (Thiếu hàng)' : 'Hoàn tất xuất kho';
                $st = $this->conn->prepare("UPDATE lenhdieuphoixuat
                    SET trangThai = :s
                    WHERE maLenh = :id AND trangThai = 'Chờ xuất kho'");
                $st->execute([':s' => $status, ':id' => $id]);
                if ($st->rowCount() !== 1) {
                    throw new DomainException('Trạng thái lệnh điều phối vừa thay đổi; hãy tải lại trang.');
                }

                $this->conn->prepare("UPDATE phieuyeucauxuat SET trangThai = 'Hoàn tất' WHERE maPhieuYeuCau = :pyc")
                    ->execute([':pyc' => $order['maPhieuYeuCau']]);
            } else {
                // Còn kho khác trong cùng lệnh điều phối chưa lập phiếu xuất
                $status = 'Chờ xuất kho';
            }

            if ($totalShort > 0.00001) {
                $st = $this->conn->prepare('INSERT INTO bienbanthieuhang (maBienBan, maPXK, ngayLap, nguoiLap, noiDung, soLuongThieu, lyDoThieu)
                    VALUES (:bb, :px, CURRENT_TIMESTAMP, :nv, :body, :qty, :reason)');
                $st->execute([
                    ':bb'     => 'BBTH_' . date('Ymd') . '_' . strtoupper(bin2hex(random_bytes(4))),
                    ':px'     => $maPXK,
                    ':nv'     => $nv,
                    ':body'   => 'Ghi nhận thiếu hàng khi xuất nguyên liệu theo lệnh ' . $id . ' tại kho ' . $targetKho . '.',
                    ':qty'    => $totalShort,
                    ':reason' => $summary ?: 'Xuất thiếu theo thực tế kiểm đếm tại kho',
                ]);
            }

            $this->conn->commit();
            return [
                'maPXK'               => $maPXK,
                'tongThucXuat'        => $totalActual,
                'soLuongThieu'        => $totalShort,
                'trangThai'           => $status,
                'conKhoChuaXuat'      => ($scope['scoped'] ? $remainingWarehouses : 0),
            ];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}