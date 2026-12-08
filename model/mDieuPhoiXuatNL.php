<?php
/**
 * =========================================================================
 * MODEL: mDieuPhoiXuatNL.php
 * Chức năng: Điều phối xuất nguyên liệu theo FEFO
 * Use Case: CN008 - Điều phối xuất nguyên liệu theo FEFO
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * =========================================================================
 */
class mDieuPhoiXuatNL {
    private PDO $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function getDanhSachYeuCau(string $search = '', string $status = 'Tất cả'): array {
        $where = [
            'p.loaiYeuCau = :loai',
            "p.trangThai NOT IN ('Chờ xác nhận', 'Đã hủy')",
        ];
        $params = [':loai' => 'Xuất nguyên liệu'];
        $hasShortOrder = "EXISTS (
            SELECT 1 FROM lenhdieuphoixuat l
            WHERE l.maPhieuYeuCau = p.maPhieuYeuCau
              AND l.trangThai = 'Hoàn tất xuất kho (Thiếu hàng)'
        )";
        if ($status === 'Xuất thiếu') {
            $where[] = $hasShortOrder;
        } elseif (in_array($status, ['Chờ điều phối', 'Đã điều phối', 'Hoàn tất', 'Đã hủy'], true)) {
            $where[] = 'p.trangThai = :status';
            $params[':status'] = $status;
            if ($status === 'Hoàn tất') {
                $where[] = 'NOT ' . $hasShortOrder;
            }
        }
        if ($search !== '') {
            $where[] = '(p.maPhieuYeuCau LIKE :s1 OR p.xuongYeuCau LIKE :s2 OR p.nguoiYeuCau LIKE :s3 OR EXISTS (SELECT 1 FROM chitietyeucauxuat cx JOIN nguyenlieu x ON x.maNL = cx.maNL WHERE cx.maPhieuYeuCau = p.maPhieuYeuCau AND x.tenNL LIKE :s4))';
            $q = '%' . $search . '%';
            $params += [':s1' => $q, ':s2' => $q, ':s3' => $q, ':s4' => $q];
        }
        $sql = "SELECT p.maPhieuYeuCau, p.xuongYeuCau AS donViYeuCau, p.ngayYeuCau, p.nguoiYeuCau, p.lyDoXuat, p.trangThai,
                CASE WHEN $hasShortOrder THEN 'Xuất thiếu' ELSE p.trangThai END AS trangThaiHienThi,
                c.maChiTiet, c.maNL AS maMatHang, nl.tenNL AS tenMatHang, c.soLuongYeuCau, c.donViTinh
            FROM phieuyeucauxuat p
            LEFT JOIN chitietyeucauxuat c ON c.maPhieuYeuCau = p.maPhieuYeuCau AND c.maNL IS NOT NULL
            LEFT JOIN nguyenlieu nl ON nl.maNL = c.maNL
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.ngayYeuCau DESC, p.maPhieuYeuCau DESC, c.maChiTiet";
        $st = $this->conn->prepare($sql);
        $st->execute($params);
        $list = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $id = $r['maPhieuYeuCau'];
            if (!isset($list[$id])) {
                $list[$id] = [
                    'maPhieuYeuCau' => $id,
                    'donViYeuCau'   => $r['donViYeuCau'],
                    'ngayYeuCau'    => $r['ngayYeuCau'],
                    'nguoiYeuCau'   => $r['nguoiYeuCau'],
                    'lyDoXuat'      => $r['lyDoXuat'],
                    'trangThai'     => $r['trangThai'],
                    'trangThaiHienThi' => $r['trangThaiHienThi'],
                    'chiTiet'       => [],
                ];
            }
            if ($r['maChiTiet'] !== null) {
                $list[$id]['chiTiet'][] = [
                    'maChiTiet'     => $r['maChiTiet'],
                    'maMatHang'     => $r['maMatHang'],
                    'tenMatHang'    => $r['tenMatHang'],
                    'soLuongYeuCau' => (float)$r['soLuongYeuCau'],
                    'donViTinh'     => $r['donViTinh'],
                ];
            }
        }
        return array_values($list);
    }

    public function getYeuCau(string $id): ?array {
        $st = $this->conn->prepare('SELECT maPhieuYeuCau, xuongYeuCau AS donViYeuCau, ngayYeuCau, nguoiYeuCau, lyDoXuat, trangThai
            FROM phieuyeucauxuat
            WHERE maPhieuYeuCau = :id AND loaiYeuCau = :loai
            LIMIT 1');
        $st->execute([':id' => $id, ':loai' => 'Xuất nguyên liệu']);
        $r = $st->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            return null;
        }
        $st = $this->conn->prepare('SELECT c.maChiTiet, c.maNL AS maMatHang, n.tenNL AS tenMatHang, c.soLuongYeuCau, c.donViTinh
            FROM chitietyeucauxuat c
            JOIN nguyenlieu n ON n.maNL = c.maNL
            WHERE c.maPhieuYeuCau = :id AND c.maNL IS NOT NULL
            ORDER BY c.maChiTiet');
        $st->execute([':id' => $id]);
        $r['chiTiet'] = $st->fetchAll(PDO::FETCH_ASSOC);
        return $r;
    }

    public function getLenhDieuPhoi(string $id): array {
        $st = $this->conn->prepare("SELECT l.maLenh, l.maPhieuYeuCau, l.maKho, l.ngayDieuPhoi, l.nguoiDieuPhoi, l.trangThai,
                k.tenKho AS tenKhoChinh,
                COUNT(DISTINCT v.maKho) AS soKhoNguon,
                GROUP_CONCAT(DISTINCT ks.tenKho ORDER BY ks.tenKho SEPARATOR ', ') AS cacKhoNguon
            FROM lenhdieuphoixuat l
            LEFT JOIN kho k ON k.maKho = l.maKho
            LEFT JOIN chitietdieuphoixuat d ON d.maLenh = l.maLenh
            LEFT JOIN vitrikho v ON v.maViTri = d.maViTri
            LEFT JOIN kho ks ON ks.maKho = v.maKho
            WHERE l.maPhieuYeuCau = :id
            GROUP BY l.maLenh, l.maPhieuYeuCau, l.maKho, l.ngayDieuPhoi, l.nguoiDieuPhoi, l.trangThai, k.tenKho
            ORDER BY l.ngayDieuPhoi, l.maLenh");
        $st->execute([':id' => $id]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['chiTiet'] = $this->getChiTietLenh($r['maLenh']);
            $r['tenKhoHienThi'] = (int)$r['soKhoNguon'] > 1
                ? 'Nhiều kho (' . (int)$r['soKhoNguon'] . ')'
                : ($r['cacKhoNguon'] ?: $r['tenKhoChinh']);
        }
        unset($r);
        return $rows;
    }

    private function getChiTietLenh(string $id): array {
        $st = $this->conn->prepare('SELECT d.maChiTiet, d.maLoNL, d.maViTri, d.soLuongPhanBo,
                l.maNL, n.tenNL, n.donViTinh, l.hanSuDung, v.day, v.ke, v.tang, v.maKho, k.tenKho
            FROM chitietdieuphoixuat d
            JOIN longuyenlieu l ON l.maLoNL = d.maLoNL
            JOIN nguyenlieu n ON n.maNL = l.maNL
            JOIN vitrikho v ON v.maViTri = d.maViTri
            JOIN kho k ON k.maKho = v.maKho
            WHERE d.maLenh = :id
            ORDER BY l.hanSuDung, l.ngaySanXuat, l.maLoNL, d.maViTri');
        $st->execute([':id' => $id]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getDeXuatFefo(string $id): array {
        $r = $this->getYeuCau($id);
        if (!$r || $r['trangThai'] !== 'Chờ điều phối' || empty($r['chiTiet'])) {
            return [];
        }
        $maNLList = array_values(array_unique(array_column($r['chiTiet'], 'maMatHang')));
        return $this->phanBoFefo($r['chiTiet'], $this->getTonKho(false, $maNLList));
    }

    public function taoLenhDieuPhoi(string $id, string $maNV): array {
        if ($id === '' || $maNV === '') {
            throw new DomainException('Thiếu phiếu yêu cầu hoặc thông tin nhân viên điều phối.');
        }

        $this->conn->beginTransaction();
        try {
            $stNv = $this->conn->prepare('SELECT maNV FROM nhanvien WHERE maNV = :nv LIMIT 1');
            $stNv->execute([':nv' => $maNV]);
            if (!$stNv->fetchColumn()) {
                throw new DomainException('Nhân viên điều phối không tồn tại trong hệ thống.');
            }

            $st = $this->conn->prepare('SELECT maPhieuYeuCau, trangThai
                FROM phieuyeucauxuat
                WHERE maPhieuYeuCau = :id AND loaiYeuCau = :loai
                LIMIT 1 FOR UPDATE');
            $st->execute([':id' => $id, ':loai' => 'Xuất nguyên liệu']);
            $req = $st->fetch(PDO::FETCH_ASSOC);
            if (!$req) {
                throw new DomainException('Không tìm thấy phiếu yêu cầu xuất nguyên liệu.');
            }
            if ($req['trangThai'] !== 'Chờ điều phối') {
                throw new DomainException('Phiếu không còn ở trạng thái Chờ điều phối.');
            }

            $st = $this->conn->prepare("SELECT maLenh
                FROM lenhdieuphoixuat
                WHERE maPhieuYeuCau = :id AND trangThai <> 'Đã hủy'
                LIMIT 1 FOR UPDATE");
            $st->execute([':id' => $id]);
            if ($st->fetchColumn()) {
                throw new DomainException('Phiếu đã có lệnh điều phối hiệu lực; mỗi phiếu chỉ được tạo tối đa 1 lệnh.');
            }

            $st = $this->conn->prepare('SELECT c.maChiTiet, c.maNL AS maMatHang, c.maTP, n.tenNL AS tenMatHang,
                    n.trangThai AS trangThaiNL, c.soLuongYeuCau, c.donViTinh
                FROM chitietyeucauxuat c
                LEFT JOIN nguyenlieu n ON n.maNL = c.maNL
                WHERE c.maPhieuYeuCau = :id
                ORDER BY c.maChiTiet');
            $st->execute([':id' => $id]);
            $rawDetails = $st->fetchAll(PDO::FETCH_ASSOC);
            if (!$rawDetails) {
                throw new DomainException('Phiếu yêu cầu chưa có dòng chi tiết nguyên liệu.');
            }

            // Gộp theo maNL để bảo vệ khóa duy nhất (maLenh, maLoNL, maViTri) trên chitietdieuphoixuat
            $detailsMap = [];
            foreach ($rawDetails as $row) {
                if (empty($row['maMatHang']) || $row['maTP'] !== null) {
                    throw new DomainException('Phiếu xuất nguyên liệu chứa dòng mặt hàng không hợp lệ.');
                }
                if ($row['tenMatHang'] === null) {
                    throw new DomainException('Nguyên liệu ' . $row['maMatHang'] . ' không tồn tại.');
                }
                if ($row['trangThaiNL'] !== 'Hoạt động') {
                    throw new DomainException('Nguyên liệu ' . $row['tenMatHang'] . ' đã ngừng sử dụng.');
                }
                $qtyReq = round((float)$row['soLuongYeuCau'], 2);
                if ($qtyReq <= 0) {
                    throw new DomainException('Số lượng yêu cầu của ' . $row['tenMatHang'] . ' phải lớn hơn 0.');
                }
                $nlKey = $row['maMatHang'];
                if (!isset($detailsMap[$nlKey])) {
                    $detailsMap[$nlKey] = [
                        'maMatHang'     => $nlKey,
                        'tenMatHang'    => $row['tenMatHang'],
                        'soLuongYeuCau' => $qtyReq,
                        'donViTinh'     => $row['donViTinh'],
                    ];
                } else {
                    $detailsMap[$nlKey]['soLuongYeuCau'] = round($detailsMap[$nlKey]['soLuongYeuCau'] + $qtyReq, 2);
                }
            }

            $details = array_values($detailsMap);
            $maNLList = array_keys($detailsMap);

            $alloc = $this->phanBoFefo($details, $this->getTonKho(true, $maNLList));
            $short = [];
            foreach ($alloc as $r) {
                if ($r['conThieu'] > 0.00001) {
                    $short[] = $r['tenMatHang'] . ' thiếu ' . number_format($r['conThieu'], 2, ',', '.') . ' ' . $r['donViTinh'];
                }
            }
            if ($short) {
                throw new DomainException('Tồn khả dụng chưa đủ toàn bộ nhu cầu; chưa tạo lệnh. ' . implode('; ', $short) . '.');
            }

            $first = null;
            $count = 0;
            $lotUpdates = [];
            foreach ($alloc as $r) {
                foreach ($r['phanBo'] as $p) {
                    if ($p['soLuongPhanBo'] <= 0) {
                        continue;
                    }
                    $first = $first ?? $p;
                    $count++;
                    $lotUpdates[$p['maLoNL']] = true;
                }
            }
            if (!$first || $count === 0) {
                throw new DomainException('Không có tồn kho hợp lệ để điều phối.');
            }

            $order = 'LDPX_' . date('Ymd') . '_' . strtoupper(bin2hex(random_bytes(4)));
            $st = $this->conn->prepare("INSERT INTO lenhdieuphoixuat (maLenh, maPhieuYeuCau, maKho, ngayDieuPhoi, nguoiDieuPhoi, trangThai)
                VALUES (:l, :id, :k, CURRENT_TIMESTAMP, :nv, 'Chờ xuất kho')");
            $st->execute([
                ':l'  => $order,
                ':id' => $id,
                ':k'  => $first['maKho'],
                ':nv' => $maNV,
            ]);

            foreach ($alloc as $r) {
                foreach ($r['phanBo'] as $p) {
                    if ($p['soLuongPhanBo'] <= 0) {
                        continue;
                    }
                    $st = $this->conn->prepare("UPDATE tonkho
                        SET soLuongTamGiu = soLuongTamGiu + :q,
                            trangThai = 'Đang giữ',
                            ngayCapNhat = CURRENT_TIMESTAMP
                        WHERE maTonKho = :tk
                          AND trangThai <> 'Chờ hủy'
                          AND slTon - soLuongTamGiu >= :checkAvail");
                    $st->execute([
                        ':q'          => $p['soLuongPhanBo'],
                        ':tk'         => $p['maTonKho'],
                        ':checkAvail' => $p['soLuongPhanBo'],
                    ]);
                    if ($st->rowCount() !== 1) {
                        throw new DomainException('Tồn kho khả dụng vừa thay đổi. Hãy tải lại trang và điều phối lại.');
                    }

                    $st = $this->conn->prepare('INSERT INTO chitietdieuphoixuat (maChiTiet, maLenh, maLoNL, maLoTP, maViTri, soLuongPhanBo)
                        VALUES (:ct, :l, :lot, NULL, :v, :q)');
                    $st->execute([
                        ':ct'  => 'CTDPX_' . strtoupper(bin2hex(random_bytes(5))),
                        ':l'   => $order,
                        ':lot' => $p['maLoNL'],
                        ':v'   => $p['maViTri'],
                        ':q'   => $p['soLuongPhanBo'],
                    ]);
                }
            }

            foreach (array_keys($lotUpdates) as $maLoNL) {
                $this->conn->prepare("UPDATE longuyenlieu
                    SET trangThai = 'Đang xuất kho'
                    WHERE maLoNL = :lot AND trangThai IN ('Đã lưu kho', 'Đang xuất kho')")
                    ->execute([':lot' => $maLoNL]);
            }

            $st = $this->conn->prepare("UPDATE phieuyeucauxuat
                SET trangThai = 'Đã điều phối'
                WHERE maPhieuYeuCau = :id AND trangThai = 'Chờ điều phối'");
            $st->execute([':id' => $id]);
            if ($st->rowCount() !== 1) {
                throw new DomainException('Trạng thái phiếu yêu cầu vừa thay đổi; hãy tải lại trang.');
            }

            $this->conn->commit();
            return ['maLenh' => $order, 'soDong' => $count];
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    private function getTonKho(bool $lock, array $maNLList = []): array {
        $params = [];
        $nlFilter = '';
        if (!empty($maNLList)) {
            $placeholders = [];
            foreach (array_values($maNLList) as $idx => $nl) {
                $ph = ':nl_' . $idx;
                $placeholders[] = $ph;
                $params[$ph] = $nl;
            }
            $nlFilter = ' AND l.maNL IN (' . implode(', ', $placeholders) . ')';
        }

        $sql = "SELECT t.maTonKho, t.maLoNL, t.maViTri, t.slTon, t.soLuongTamGiu,
                l.maNL, l.ngaySanXuat, l.hanSuDung, n.tenNL, n.donViTinh,
                v.maKho, v.day, v.ke, v.tang, k.tenKho
            FROM tonkho t
            JOIN longuyenlieu l ON l.maLoNL = t.maLoNL
            JOIN nguyenlieu n ON n.maNL = l.maNL
            JOIN vitrikho v ON v.maViTri = t.maViTri
            JOIN kho k ON k.maKho = v.maKho
            WHERE t.maLoNL IS NOT NULL
              AND t.trangThai <> 'Chờ hủy'
              AND t.slTon > 0
              AND (t.slTon - t.soLuongTamGiu) > 0
              AND l.trangThaiKiemDinh = 'Đạt'
              AND l.trangThai IN ('Đã lưu kho', 'Đang xuất kho')
              AND l.soLuongTon > 0
              AND l.hanSuDung >= CURDATE()
              AND n.trangThai = 'Hoạt động'
              AND k.loaiKho = 'Kho NVL'
              AND k.trangThai = 'Hoạt động'
              AND k.dieuKienBaoQuan = n.loaiKhoBaoQuan
              AND v.trangThaiChuaHang = 'Khả dụng'" . $nlFilter . "
            ORDER BY l.hanSuDung ASC, l.ngaySanXuat ASC, l.maLoNL ASC, t.maViTri ASC";

        if ($lock) {
            $sql .= ' FOR UPDATE';
        }
        $st = $this->conn->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    private function phanBoFefo(array $details, array $stock): array {
        foreach ($stock as &$r) {
            $r['avail'] = round((float)$r['slTon'] - (float)$r['soLuongTamGiu'], 2);
        }
        unset($r);

        $result = [];
        foreach ($details as $d) {
            $available = 0.0;
            foreach ($stock as $r) {
                if ($r['maNL'] === $d['maMatHang'] && $r['avail'] > 0) {
                    $available += (float)$r['avail'];
                }
            }
            $left = round((float)$d['soLuongYeuCau'], 2);
            $parts = [];
            foreach ($stock as &$r) {
                if ($r['maNL'] !== $d['maMatHang'] || $r['avail'] <= 0 || $left <= 0) {
                    continue;
                }
                $q = round(min($left, (float)$r['avail']), 2);
                if ($q <= 0) {
                    continue;
                }
                $parts[] = [
                    'maTonKho'        => $r['maTonKho'],
                    'maLoNL'          => $r['maLoNL'],
                    'maViTri'         => $r['maViTri'],
                    'maKho'           => $r['maKho'],
                    'tenKho'          => $r['tenKho'],
                    'tenNL'           => $r['tenNL'],
                    'hanSuDung'       => $r['hanSuDung'],
                    'viTri'           => $r['day'] . ' / ' . $r['ke'] . ' / ' . $r['tang'],
                    'soLuongKhaDung'  => (float)$r['avail'],
                    'soLuongPhanBo'   => $q,
                ];
                $r['avail'] = round((float)$r['avail'] - $q, 2);
                $left = round($left - $q, 2);
            }
            unset($r);

            $result[] = [
                'maMatHang'      => $d['maMatHang'],
                'tenMatHang'     => $d['tenMatHang'],
                'donViTinh'      => $d['donViTinh'],
                'soLuongYeuCau'  => (float)$d['soLuongYeuCau'],
                'tongTonKhaDung' => round($available, 2),
                'soLuongPhanBo'  => round((float)$d['soLuongYeuCau'] - $left, 2),
                'conThieu'       => max(0.0, $left),
                'phanBo'         => $parts,
            ];
        }
        return $result;
    }

    public function getDanhSachLenhDieuPhoiDaBanHanh(): array {
        $sql = "SELECT l.maLenh, l.maPhieuYeuCau, p.xuongYeuCau AS donViYeuCau,
                       p.lyDoXuat, l.maKho, COALESCE(k.tenKho, l.maKho) AS tenKho,
                       (SELECT GROUP_CONCAT(DISTINCT nv_k.hoTen ORDER BY nv_k.hoTen SEPARATOR ', ') FROM nhanvien nv_k WHERE nv_k.maKho = l.maKho) AS nguoiPhuTrachKho,
                       l.ngayDieuPhoi, l.trangThai,
                       COALESCE(nv.hoTen, l.nguoiDieuPhoi) AS tenNguoiDieuPhoi,
                       COUNT(DISTINCT ct.maChiTiet) AS soDongPhanBo,
                       COALESCE(SUM(ct.soLuongPhanBo), 0) AS tongPhanBo,
                       GROUP_CONCAT(DISTINCT nl.tenNL ORDER BY nl.tenNL SEPARATOR ', ') AS danhSachMatHang
                FROM lenhdieuphoixuat l
                INNER JOIN phieuyeucauxuat p ON p.maPhieuYeuCau = l.maPhieuYeuCau
                LEFT JOIN kho k ON k.maKho = l.maKho
                LEFT JOIN nhanvien nv ON nv.maNV = l.nguoiDieuPhoi
                LEFT JOIN chitietdieuphoixuat ct ON ct.maLenh = l.maLenh
                LEFT JOIN longuyenlieu lonl ON lonl.maLoNL = ct.maLoNL
                LEFT JOIN nguyenlieu nl ON nl.maNL = lonl.maNL
                WHERE p.loaiYeuCau = 'Xuất nguyên liệu'
                GROUP BY l.maLenh, l.maPhieuYeuCau, p.xuongYeuCau, p.lyDoXuat, l.maKho, k.tenKho, l.ngayDieuPhoi, l.trangThai, nv.hoTen, l.nguoiDieuPhoi
                ORDER BY l.ngayDieuPhoi DESC, l.maLenh DESC";
        $st = $this->conn->query($sql);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}