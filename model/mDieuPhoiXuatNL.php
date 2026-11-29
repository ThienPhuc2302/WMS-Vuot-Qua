<?php
/**
 * =========================================================================
 * MODEL: mDieuPhoiXuatNL
 * Chức năng: Điều phối xuất nguyên liệu theo FEFO
 * Use Case: UC 2.4 - Điều phối xuất nguyên liệu theo FEFO
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 2 (thi gk/module2_sualai_second.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mDieuPhoiXuatNL {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    public function getDanhSachYeuCau() {
        $sql = "
            SELECT
                p.maPhieuYeuCau,
                p.xuongYeuCau AS donViYeuCau,
                p.ngayYeuCau,
                p.nguoiYeuCau,
                p.lyDoXuat,
                p.trangThai,
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM lenhdieuphoixuat l
                        JOIN phieuxuatkho px ON px.maLenh = l.maLenh
                        WHERE l.maPhieuYeuCau = p.maPhieuYeuCau
                    ) THEN 'Đã xuất kho'
                    WHEN EXISTS (
                        SELECT 1
                        FROM lenhdieuphoixuat l
                        WHERE l.maPhieuYeuCau = p.maPhieuYeuCau
                    ) THEN 'Đã điều phối'
                    ELSE p.trangThai
                END AS trangThaiHienThi,
                c.maChiTiet,
                c.maNL AS maMatHang,
                nl.tenNL AS tenMatHang,
                c.soLuongYeuCau,
                c.donViTinh
            FROM phieuyeucauxuat p
            LEFT JOIN chitietyeucauxuat c ON c.maPhieuYeuCau = p.maPhieuYeuCau
            LEFT JOIN nguyenlieu nl ON c.maNL = nl.maNL
            WHERE p.loaiYeuCau = 'Xuất nguyên liệu'
            ORDER BY p.ngayYeuCau DESC, p.maPhieuYeuCau DESC, c.maChiTiet ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        $requests = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = $row['maPhieuYeuCau'];
            if (!isset($requests[$id])) {
                $requests[$id] = [
                    'maPhieuYeuCau' => $id,
                    'donViYeuCau' => $row['donViYeuCau'],
                    'ngayYeuCau' => $row['ngayYeuCau'],
                    'nguoiYeuCau' => $row['nguoiYeuCau'],
                    'lyDoXuat' => $row['lyDoXuat'],
                    'trangThai' => $row['trangThaiHienThi'],
                    'chiTiet' => []
                ];
            }

            if ($row['maChiTiet'] !== null) {
                $requests[$id]['chiTiet'][] = [
                    'maMatHang' => $row['maMatHang'],
                    'tenMatHang' => $row['tenMatHang'] ?? $row['maMatHang'],
                    'soLuongYeuCau' => (float)$row['soLuongYeuCau'],
                    'donViTinh' => $row['donViTinh']
                ];
            }
        }

        return array_values($requests);
    }

    public function getYeuCau($maPhieuYeuCau) {
        $stmt = $this->conn->prepare("
            SELECT
                p.maPhieuYeuCau,
                p.xuongYeuCau AS donViYeuCau,
                p.ngayYeuCau,
                p.nguoiYeuCau,
                p.lyDoXuat,
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM lenhdieuphoixuat l
                        JOIN phieuxuatkho px ON px.maLenh = l.maLenh
                        WHERE l.maPhieuYeuCau = p.maPhieuYeuCau
                    ) THEN 'Đã xuất kho'
                    WHEN EXISTS (
                        SELECT 1 FROM lenhdieuphoixuat l
                        WHERE l.maPhieuYeuCau = p.maPhieuYeuCau
                    ) THEN 'Đã điều phối'
                    ELSE p.trangThai
                END AS trangThai
            FROM phieuyeucauxuat p
            WHERE p.maPhieuYeuCau = :maPhieuYeuCau AND p.loaiYeuCau = 'Xuất nguyên liệu'
            LIMIT 1
        ");
        $stmt->execute([':maPhieuYeuCau' => $maPhieuYeuCau]);
        $request = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$request) {
            return null;
        }

        $details = $this->conn->prepare("
            SELECT c.maChiTiet, c.maNL AS maMatHang, nl.tenNL AS tenMatHang, c.soLuongYeuCau, c.donViTinh
            FROM chitietyeucauxuat c
            LEFT JOIN nguyenlieu nl ON c.maNL = nl.maNL
            WHERE c.maPhieuYeuCau = :maPhieuYeuCau
            ORDER BY c.maChiTiet ASC
        ");
        $details->execute([':maPhieuYeuCau' => $maPhieuYeuCau]);
        $request['chiTiet'] = $details->fetchAll(PDO::FETCH_ASSOC);

        return $request;
    }

    public function getDeXuatFefo($maPhieuYeuCau) {
        $request = $this->getYeuCau($maPhieuYeuCau);
        if (!$request || $request['trangThai'] !== 'Chờ điều phối') {
            return [];
        }

        return $this->phanBoFefo($request['chiTiet'], $this->getTonKhoNguyenLieu(false));
    }

    public function taoLenhDieuPhoi($maPhieuYeuCau, $maNV) {
        if (empty($maPhieuYeuCau) || empty($maNV)) {
            throw new DomainException('Thiếu thông tin phiếu yêu cầu hoặc nhân viên điều phối.');
        }

        $this->conn->beginTransaction();
        try {
            $requestStmt = $this->conn->prepare("
                SELECT maPhieuYeuCau, trangThai
                FROM phieuyeucauxuat
                WHERE maPhieuYeuCau = :maPhieuYeuCau AND loaiYeuCau = 'Xuất nguyên liệu'
                LIMIT 1
                FOR UPDATE
            ");
            $requestStmt->execute([':maPhieuYeuCau' => $maPhieuYeuCau]);
            $request = $requestStmt->fetch(PDO::FETCH_ASSOC);

            if (!$request) {
                throw new DomainException('Không tìm thấy phiếu yêu cầu xuất nguyên liệu.');
            }
            if ($request['trangThai'] !== 'Chờ điều phối') {
                throw new DomainException('Phiếu này không còn ở trạng thái chờ điều phối hoặc đã được xử lý.');
            }

            $existingCommandStmt = $this->conn->prepare("
                SELECT maLenh
                FROM lenhdieuphoixuat
                WHERE maPhieuYeuCau = :maPhieuYeuCau
                LIMIT 1
                FOR UPDATE
            ");
            $existingCommandStmt->execute([':maPhieuYeuCau' => $maPhieuYeuCau]);
            if ($existingCommandStmt->fetch(PDO::FETCH_ASSOC)) {
                throw new DomainException('Phiếu này đã có lệnh điều phối, không thể tạo lệnh trùng.');
            }

            $detailStmt = $this->conn->prepare("
                SELECT c.maChiTiet, c.maNL AS maMatHang, nl.tenNL AS tenMatHang, c.soLuongYeuCau, c.donViTinh
                FROM chitietyeucauxuat c
                LEFT JOIN nguyenlieu nl ON c.maNL = nl.maNL
                WHERE c.maPhieuYeuCau = :maPhieuYeuCau
                ORDER BY c.maChiTiet ASC
            ");
            $detailStmt->execute([':maPhieuYeuCau' => $maPhieuYeuCau]);
            $details = $detailStmt->fetchAll(PDO::FETCH_ASSOC);
            if (!$details) {
                throw new DomainException('Phiếu yêu cầu chưa có mặt hàng nguyên liệu để điều phối.');
            }

            $stock = $this->getTonKhoNguyenLieu(true);
            $allocations = $this->phanBoFefo($details, $stock);
            $shortages = [];
            foreach ($allocations as $line) {
                if ($line['conThieu'] > 0) {
                    $shortages[] = $line['tenMatHang'] . ': thiếu ' .
                        number_format($line['conThieu'], 2, ',', '.') . ' ' . $line['donViTinh'];
                }
            }
            if ($shortages) {
                throw new DomainException('Không đủ tồn khả dụng để điều phối. ' . implode('; ', $shortages) . '.');
            }

            $allocationsByWarehouse = [];
            foreach ($allocations as $line) {
                foreach ($line['phanBo'] as $allocation) {
                    $warehouseId = $allocation['maKho'];
                    if (!isset($allocationsByWarehouse[$warehouseId])) {
                        $allocationsByWarehouse[$warehouseId] = [];
                    }
                    $allocationsByWarehouse[$warehouseId][] = $allocation;
                }
            }

            foreach ($allocationsByWarehouse as $warehouseId => $warehouseAllocations) {
                $commandId = 'LDPXNL_' . date('Ymd') . '_' . strtoupper(bin2hex(random_bytes(5)));
                $commandStmt = $this->conn->prepare("
                    INSERT INTO lenhdieuphoixuat
                        (maLenh, maPhieuYeuCau, maKho, ngayDieuPhoi, nguoiDieuPhoi, trangThai)
                    VALUES
                        (:maLenh, :maPhieuYeuCau, :maKho, NOW(), :nguoiDieuPhoi, 'Chờ xuất kho')
                ");
                $commandStmt->execute([
                    ':maLenh' => $commandId,
                    ':maPhieuYeuCau' => $maPhieuYeuCau,
                    ':maKho' => $warehouseId,
                    ':nguoiDieuPhoi' => $maNV
                ]);

                foreach ($warehouseAllocations as $index => $allocation) {
                    $reserveStmt = $this->conn->prepare("
                        UPDATE tonkho
                        SET soLuongTamGiu = COALESCE(soLuongTamGiu, 0) + :soLuongGiu,
                            ngayCapNhat = CURRENT_TIMESTAMP
                        WHERE maTonKho = :maTonKho
                          AND trangThai = 'Khả dụng'
                          AND slTon - COALESCE(soLuongTamGiu, 0) >= :soLuongKiemTra
                    ");
                    $reserveStmt->execute([
                        ':soLuongGiu' => $allocation['soLuongPhanBo'],
                        ':maTonKho' => $allocation['maTonKho'],
                        ':soLuongKiemTra' => $allocation['soLuongPhanBo']
                    ]);
                    if ($reserveStmt->rowCount() !== 1) {
                        throw new DomainException('Tồn kho vừa thay đổi trong lúc điều phối. Vui lòng tải lại và thử lại.');
                    }

                    $detailId = 'CTDPXNL_' . strtoupper(bin2hex(random_bytes(5)));
                    $allocationStmt = $this->conn->prepare("
                        INSERT INTO chitietdieuphoixuat
                            (maChiTiet, maLenh, maLoNL, maLoTP, maViTri, soLuongPhanBo)
                        VALUES
                            (:maChiTiet, :maLenh, :maLoNL, NULL, :maViTri, :soLuongPhanBo)
                    ");
                    $allocationStmt->execute([
                        ':maChiTiet' => $detailId,
                        ':maLenh' => $commandId,
                        ':maLoNL' => $allocation['maLoNL'],
                        ':maViTri' => $allocation['maViTri'],
                        ':soLuongPhanBo' => $allocation['soLuongPhanBo']
                    ]);
                }
            }

            $statusStmt = $this->conn->prepare("
                UPDATE phieuyeucauxuat
                SET trangThai = 'Đã điều phối'
                WHERE maPhieuYeuCau = :maPhieuYeuCau AND trangThai = 'Chờ điều phối'
            ");
            $statusStmt->execute([':maPhieuYeuCau' => $maPhieuYeuCau]);
            if ($statusStmt->rowCount() !== 1) {
                throw new DomainException('Trạng thái phiếu đã thay đổi. Vui lòng tải lại danh sách.');
            }

            $this->conn->commit();
            return count($allocationsByWarehouse);
        } catch (Throwable $exception) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $exception;
        }
    }

    private function getTonKhoNguyenLieu($forUpdate) {
        $sql = "
            SELECT
                tk.maTonKho,
                tk.maLoNL,
                tk.maViTri,
                tk.slTon,
                COALESCE(tk.soLuongTamGiu, 0) AS soLuongTamGiu,
                l.maNL,
                l.hanSuDung,
                nl.tenNL,
                nl.donViTinh,
                v.maKho,
                k.tenKho,
                v.day,
                v.ke,
                v.tang
            FROM tonkho tk
            JOIN longuyenlieu l ON l.maLoNL = tk.maLoNL
            JOIN nguyenlieu nl ON nl.maNL = l.maNL
            JOIN vitrikho v ON v.maViTri = tk.maViTri
            JOIN kho k ON k.maKho = v.maKho
            WHERE tk.maLoNL IS NOT NULL
              AND tk.trangThai = 'Khả dụng'
              AND tk.slTon > COALESCE(tk.soLuongTamGiu, 0)
              AND l.trangThaiKiemDinh = 'Đạt'
              AND l.trangThai = 'Đã lưu kho'
              AND l.hanSuDung >= CURDATE()
              AND nl.trangThai = 'Hoạt động'
              AND k.loaiKho = 'Kho NVL'
              AND k.trangThai = 'Hoạt động'
              AND v.trangThaiChuaHang = 'Khả dụng'
            ORDER BY l.hanSuDung ASC, v.maKho ASC, l.maLoNL ASC, v.maViTri ASC
        ";
        if ($forUpdate) {
            $sql .= ' FOR UPDATE';
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function phanBoFefo($details, $stockRows) {
        $availableByInventory = [];
        foreach ($stockRows as $row) {
            $row['soLuongKhaDung'] = round(
                (float)$row['slTon'] - (float)$row['soLuongTamGiu'],
                2
            );
            $availableByInventory[] = $row;
        }

        $result = [];
        foreach ($details as $detail) {
            $needed = round((float)$detail['soLuongYeuCau'], 2);
            $remaining = $needed;
            $totalAvailable = 0.0;
            $allocations = [];

            foreach ($availableByInventory as &$inventory) {
                if ($inventory['maNL'] !== $detail['maMatHang'] || $inventory['soLuongKhaDung'] <= 0) {
                    continue;
                }

                $totalAvailable += $inventory['soLuongKhaDung'];
                if ($remaining <= 0) {
                    continue;
                }

                $quantity = round(min($remaining, $inventory['soLuongKhaDung']), 2);
                if ($quantity <= 0) {
                    continue;
                }

                $allocations[] = [
                    'maTonKho' => $inventory['maTonKho'],
                    'maLoNL' => $inventory['maLoNL'],
                    'maViTri' => $inventory['maViTri'],
                    'maKho' => $inventory['maKho'],
                    'tenKho' => $inventory['tenKho'],
                    'tenNL' => $inventory['tenNL'],
                    'hanSuDung' => $inventory['hanSuDung'],
                    'viTri' => $inventory['day'] . ' / ' . $inventory['ke'] . ' / ' . $inventory['tang'],
                    'soLuongTon' => (float)$inventory['slTon'],
                    'soLuongTamGiu' => (float)$inventory['soLuongTamGiu'],
                    'soLuongKhaDung' => $inventory['soLuongKhaDung'],
                    'soLuongPhanBo' => $quantity
                ];
                $inventory['soLuongKhaDung'] = round($inventory['soLuongKhaDung'] - $quantity, 2);
                $remaining = round($remaining - $quantity, 2);
            }
            unset($inventory);

            $result[] = [
                'maMatHang' => $detail['maMatHang'],
                'tenMatHang' => $detail['tenMatHang'],
                'donViTinh' => $detail['donViTinh'],
                'soLuongYeuCau' => $needed,
                'tongTonKhaDung' => round($totalAvailable, 2),
                'soLuongPhanBo' => round($needed - $remaining, 2),
                'conThieu' => max(0, $remaining),
                'phanBo' => $allocations
            ];
        }

        return $result;
    }
}
