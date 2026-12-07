<?php
class mPhieuXuatTieuHuy {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua!");
        }
    }

    /**
     * Xác định phạm vi kho cho Nhân viên kho (VT03):
     * - Nếu vai trò là VT03: lọc theo $_SESSION['user']['maKho'] (hoặc tra nhanvien.maKho theo maNV); chưa gán kho -> không thấy/không thao tác kho nào.
     * - Các vai trò khác (VT01/VT02/...): không giới hạn kho.
     */
    private function getAssignedWarehouseScope($maNV = '') {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;
        $maVaiTro = is_array($user) ? trim((string)($user['maVaiTro'] ?? '')) : '';
        $maNVClean = trim((string)$maNV);

        if ($maVaiTro === '' && $maNVClean !== '') {
            $stmtRole = $this->conn->prepare("
                SELECT COALESCE(tk.maVaiTro, nv.vaiTro) AS maVaiTro, nv.maKho
                FROM nhanvien nv
                LEFT JOIN taikhoan tk ON nv.maNV = tk.maNV
                WHERE nv.maNV = :maNV
                LIMIT 1
            ");
            $stmtRole->execute([':maNV' => $maNVClean]);
            $info = $stmtRole->fetch(PDO::FETCH_ASSOC);
            if ($info && trim((string)($info['maVaiTro'] ?? '')) === 'VT03') {
                $dbKho = trim((string)($info['maKho'] ?? ''));
                return ['restricted' => true, 'maKho' => ($dbKho !== '' ? $dbKho : null)];
            }
            return ['restricted' => false, 'maKho' => null];
        }

        if ($maVaiTro !== 'VT03') {
            return ['restricted' => false, 'maKho' => null];
        }

        if (is_array($user) && array_key_exists('maKho', $user)) {
            $sessionKho = trim((string)($user['maKho'] ?? ''));
            return ['restricted' => true, 'maKho' => ($sessionKho !== '' ? $sessionKho : null)];
        }

        $effectiveMaNV = $maNVClean !== '' ? $maNVClean : (is_array($user) ? trim((string)($user['maNV'] ?? '')) : '');
        if ($effectiveMaNV !== '') {
            $stmtKho = $this->conn->prepare("SELECT maKho FROM nhanvien WHERE maNV = :maNV LIMIT 1");
            $stmtKho->execute([':maNV' => $effectiveMaNV]);
            $dbKho = $stmtKho->fetchColumn();
            $dbKhoStr = ($dbKho !== false && $dbKho !== null) ? trim((string)$dbKho) : '';
            return ['restricted' => true, 'maKho' => ($dbKhoStr !== '' ? $dbKhoStr : null)];
        }

        return ['restricted' => true, 'maKho' => null];
    }

    /**
     * Lấy danh sách đề nghị tiêu hủy (cả chờ xuất và đã tiêu hủy) để hiển thị trên bảng chính
     */
    public function getDanhSachDeNghiTieuHuy($maNV = '', $maKhoFilter = '') {
        $scope = $this->getAssignedWarehouseScope($maNV);
        $params = [];
        $where = [
            "dn.trangThai IN ('Đã duyệt', 'Đã duyệt tiêu hủy', 'Chờ xuất kho', 'Đã tiêu hủy', 'Đã thực hiện tiêu hủy')"
        ];

        if ($scope['restricted']) {
            if ($scope['maKho'] === null) {
                return [];
            }
            $where[] = "vk.maKho = :assignedKho";
            $params[':assignedKho'] = $scope['maKho'];
        } elseif (trim((string)$maKhoFilter) !== '') {
            $where[] = "vk.maKho = :maKhoFilter";
            $params[':maKhoFilter'] = trim((string)$maKhoFilter);
        }

        $whereSql = implode(' AND ', $where);
        $sql = "SELECT 
                    dn.maDeNghi,
                    dn.ngayDeNghi,
                    dn.nguoiDeNghi,
                    nv.hoTen AS tenNguoiDeNghi,
                    dn.maTonKho,
                    dn.soLuong,
                    dn.lyDo,
                    dn.minhChung,
                    dn.trangThai,
                    tk.maLoNL,
                    tk.maLoTP,
                    tk.maViTri,
                    COALESCE(tk.slTon, 0) AS slTon,
                    vk.maKho,
                    k.tenKho,
                    vk.day,
                    vk.ke,
                    vk.tang,
                    COALESCE(nl.maNL, tp.maTP) AS maHang,
                    COALESCE(nl.tenNL, tp.tenTP, 'Hàng hóa tiêu hủy') AS tenHang,
                    COALESCE(nl.donViTinh, tp.donViTinh, 'Đơn vị') AS donViTinh,
                    COALESCE(lnl.hanSuDung, ltp.hanSuDung) AS hanSuDung,
                    px.maPhieuXuatTH,
                    px.ngayXuat,
                    px.tongSoLuong AS slDaXuat,
                    nvlap.hoTen AS tenNguoiLapPhieu
                FROM denghitieuhuy dn
                LEFT JOIN nhanvien nv ON dn.nguoiDeNghi = nv.maNV
                LEFT JOIN tonkho tk ON dn.maTonKho = tk.maTonKho
                LEFT JOIN vitrikho vk ON tk.maViTri = vk.maViTri
                LEFT JOIN kho k ON vk.maKho = k.maKho
                LEFT JOIN longuyenlieu lnl ON tk.maLoNL = lnl.maLoNL
                LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                LEFT JOIN lothanhpham ltp ON tk.maLoTP = ltp.maLoTP
                LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
                LEFT JOIN phieuxuattieuhuy px ON dn.maDeNghi = px.maDeNghi
                LEFT JOIN nhanvien nvlap ON px.nguoiLap = nvlap.maNV
                WHERE {$whereSql}
                ORDER BY 
                    CASE WHEN dn.trangThai IN ('Đã duyệt', 'Đã duyệt tiêu hủy', 'Chờ xuất kho') THEN 0 ELSE 1 END,
                    COALESCE(
                        (SELECT MAX(ppd.ngayPheDuyet)
                         FROM phieupheduyet ppd
                         WHERE ppd.maDeNghi = dn.maDeNghi AND ppd.ketQua = 'Đồng ý'),
                        dn.ngayDeNghi
                    ) DESC,
                    dn.ngayDeNghi DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Phát sinh mã phiếu xuất tiêu hủy tự động (PXTH000001)
     */
    private function taoMaPhieuXuatTuDong() {
        $sql = "SELECT maPhieuXuatTH
                FROM phieuxuattieuhuy
                ORDER BY LENGTH(maPhieuXuatTH) DESC, maPhieuXuatTH DESC
                LIMIT 1";
        $stmt = $this->conn->query($sql);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $nextNum = 1;
        if ($row) {
            $numPart = (int)preg_replace('/\D/', '', $row['maPhieuXuatTH']);
            $nextNum = $numPart + 1;
        }
        return 'PXTH' . str_pad((string)$nextNum, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Thực hiện lập phiếu xuất tiêu hủy & cập nhật tồn kho + vị trí kệ
     */
    public function lapPhieuXuatTieuHuy($maDeNghi, $soLuongThucXuat, $maNV) {
        try {
            $this->conn->beginTransaction();

            // Khóa dòng đề nghị + tồn kho + vị trí + lô để kiểm tra và trừ đồng bộ chính xác
            $sqlCheck = "SELECT dn.*, tk.maTonKho, tk.maLoNL, tk.maLoTP, tk.maViTri,
                                COALESCE(tk.slTon, 0) AS slTon,
                                COALESCE(tk.soLuongTamGiu, 0) AS soLuongTamGiu,
                                tk.trangThai AS trangThaiTonKho,
                                vk.maKho, vk.sucChuaKhaDung, k.tenKho,
                                lnl.maNL, ltp.maTP
                         FROM denghitieuhuy dn
                         LEFT JOIN tonkho tk ON dn.maTonKho = tk.maTonKho
                         LEFT JOIN vitrikho vk ON tk.maViTri = vk.maViTri
                         LEFT JOIN kho k ON vk.maKho = k.maKho
                         LEFT JOIN longuyenlieu lnl ON tk.maLoNL = lnl.maLoNL
                         LEFT JOIN lothanhpham ltp ON tk.maLoTP = ltp.maLoTP
                         WHERE dn.maDeNghi = ?
                         FOR UPDATE";
            $stmtCheck = $this->conn->prepare($sqlCheck);
            $stmtCheck->execute([$maDeNghi]);
            $dn = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$dn) {
                throw new Exception('Không tìm thấy hồ sơ đề nghị tiêu hủy.');
            }

            // Kiểm tra phạm vi kho nếu người thao tác là Nhân viên kho (VT03)
            $scope = $this->getAssignedWarehouseScope($maNV);
            if ($scope['restricted']) {
                if ($scope['maKho'] === null || $dn['maKho'] !== $scope['maKho']) {
                    throw new Exception("Từ chối truy cập: Đề nghị tiêu hủy '{$maDeNghi}' thuộc kho '{$dn['tenKho']}' ({$dn['maKho']}), không thuộc kho được phân công cho bạn!");
                }
            }

            $trangThaiHienTai = trim($dn['trangThai'] ?? '');
            if (!in_array($trangThaiHienTai, ['Đã duyệt', 'Đã duyệt tiêu hủy', 'Chờ xuất kho'], true)) {
                throw new Exception('Đề nghị này chưa được duyệt hoặc đã hoàn tất xuất tiêu hủy trước đó.');
            }

            $soLuongThucXuat = (float)$soLuongThucXuat;
            $soLuongDeNghi   = (float)$dn['soLuong'];
            $slTon           = (float)$dn['slTon'];
            $slTamGiu        = (float)$dn['soLuongTamGiu'];

            if ($soLuongThucXuat <= 0 || abs($soLuongThucXuat - $soLuongDeNghi) > 0.001) {
                throw new Exception("Số lượng thực xuất ({$soLuongThucXuat}) phải khớp với số lượng đề nghị đã duyệt ({$soLuongDeNghi}).");
            }

            if (empty($dn['maTonKho']) || empty($dn['maViTri'])) {
                throw new Exception('Hồ sơ đề nghị chưa liên kết bản ghi tồn kho hoặc vị trí kệ.');
            }

            if ($slTon + 0.001 < $soLuongThucXuat) {
                throw new Exception("Tồn kho tại vị trí {$dn['maViTri']} chỉ còn {$slTon}, không đủ xuất {$soLuongThucXuat}.");
            }

            $ngayXuat = date('Y-m-d H:i:s');
            $maLoNL = !empty($dn['maLoNL']) ? $dn['maLoNL'] : null;
            $maLoTP = !empty($dn['maLoTP']) ? $dn['maLoTP'] : null;

            // Kiểm tra xem đề nghị này đã có phiếu xuất tiêu hủy sẵn trong CSDL chưa (tránh lỗi uq_pxth_dn)
            $stmtExistPX = $this->conn->prepare(
                "SELECT maPhieuXuatTH, trangThai FROM phieuxuattieuhuy WHERE maDeNghi = ? LIMIT 1 FOR UPDATE"
            );
            $stmtExistPX->execute([$maDeNghi]);
            $phieuDaCo = $stmtExistPX->fetch(PDO::FETCH_ASSOC);

            if ($phieuDaCo) {
                if (trim($phieuDaCo['trangThai'] ?? '') === 'Hoàn tất') {
                    throw new Exception("Đề nghị tiêu hủy {$maDeNghi} đã hoàn tất phiếu xuất {$phieuDaCo['maPhieuXuatTH']} trước đó.");
                }

                // 1A. Phiếu đã tồn tại ở trạng thái 'Mới tạo' -> UPDATE sang 'Hoàn tất'
                $maPhieuXuat = $phieuDaCo['maPhieuXuatTH'];
                $stmtPX = $this->conn->prepare(
                    "UPDATE phieuxuattieuhuy
                     SET ngayXuat = ?, nguoiLap = ?, tongSoLuong = ?, trangThai = 'Hoàn tất'
                     WHERE maPhieuXuatTH = ?"
                );
                $stmtPX->execute([$ngayXuat, $maNV, $soLuongThucXuat, $maPhieuXuat]);

                // 2A. Cập nhật hoặc thêm mới ChiTietPhieuXuatTieuHuy tương ứng
                $stmtExistCT = $this->conn->prepare(
                    "SELECT maChiTiet FROM chitietphieuxuattieuhuy WHERE maPhieuXuatTH = ? LIMIT 1"
                );
                $stmtExistCT->execute([$maPhieuXuat]);
                $ctDaCo = $stmtExistCT->fetch(PDO::FETCH_ASSOC);

                if ($ctDaCo) {
                    $stmtCT = $this->conn->prepare(
                        "UPDATE chitietphieuxuattieuhuy
                         SET maLoNL = ?, maLoTP = ?, maViTri = ?, soLuongXuat = ?
                         WHERE maChiTiet = ?"
                    );
                    $stmtCT->execute([$maLoNL, $maLoTP, $dn['maViTri'], $soLuongThucXuat, $ctDaCo['maChiTiet']]);
                } else {
                    $maChiTiet = 'CTTH' . date('YmdHis') . random_int(10, 99);
                    $stmtCT = $this->conn->prepare(
                        "INSERT INTO chitietphieuxuattieuhuy (maChiTiet, maPhieuXuatTH, maLoNL, maLoTP, maViTri, soLuongXuat)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );
                    $stmtCT->execute([$maChiTiet, $maPhieuXuat, $maLoNL, $maLoTP, $dn['maViTri'], $soLuongThucXuat]);
                }
            } else {
                // 1B. Chưa có phiếu -> Tạo mới PhieuXuatTieuHuy
                $maPhieuXuat = $this->taoMaPhieuXuatTuDong();
                $stmtPX = $this->conn->prepare(
                    "INSERT INTO phieuxuattieuhuy (maPhieuXuatTH, maDeNghi, ngayXuat, nguoiLap, tongSoLuong, trangThai)
                     VALUES (?, ?, ?, ?, ?, 'Hoàn tất')"
                );
                $stmtPX->execute([$maPhieuXuat, $maDeNghi, $ngayXuat, $maNV, $soLuongThucXuat]);

                // 2B. Lưu ChiTietPhieuXuatTieuHuy
                $maChiTiet = 'CTTH' . date('YmdHis') . random_int(10, 99);
                $stmtCT = $this->conn->prepare(
                    "INSERT INTO chitietphieuxuattieuhuy (maChiTiet, maPhieuXuatTH, maLoNL, maLoTP, maViTri, soLuongXuat)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmtCT->execute([$maChiTiet, $maPhieuXuat, $maLoNL, $maLoTP, $dn['maViTri'], $soLuongThucXuat]);
            }

            // 3. Trừ tồn kho & giải phóng tạm giữ theo đúng CHECK chk_tk_tt ('Khả dụng' | 'Đang giữ' | 'Chờ hủy')
            $slTonMoi    = max(0, round($slTon - $soLuongThucXuat, 2));
            $slTamGiuMoi = max(0, round($slTamGiu - $soLuongThucXuat, 2));

            $stmtOtherTH = $this->conn->prepare(
                "SELECT COUNT(*) FROM denghitieuhuy
                 WHERE maTonKho = ? AND maDeNghi <> ? AND trangThai IN ('Nháp', 'Chờ duyệt', 'Đã duyệt', 'Đã duyệt tiêu hủy', 'Chờ xuất kho')"
            );
            $stmtOtherTH->execute([$dn['maTonKho'], $maDeNghi]);
            $hasOtherPendingTH = ((int)$stmtOtherTH->fetchColumn() > 0);

            if ($slTamGiuMoi <= 0) {
                $trangThaiTonMoi = 'Khả dụng';
            } elseif ($hasOtherPendingTH && $slTonMoi > 0 && $slTamGiuMoi + 0.0001 >= $slTonMoi) {
                $trangThaiTonMoi = 'Chờ hủy';
            } else {
                $trangThaiTonMoi = 'Đang giữ';
            }

            $stmtTon = $this->conn->prepare(
                "UPDATE tonkho
                 SET slTon = ?, soLuongTamGiu = ?, trangThai = ?, ngayCapNhat = ?
                 WHERE maTonKho = ?"
            );
            $stmtTon->execute([$slTonMoi, $slTamGiuMoi, $trangThaiTonMoi, $ngayXuat, $dn['maTonKho']]);

            // 4. Trừ đồng bộ tồn trên bảng lô (longuyenlieu/lothanhpham) và danh mục hàng hóa (nguyenlieu/thanhpham)
            if ($maLoNL !== null) {
                if (empty($dn['maNL'])) {
                    throw new Exception("Không tìm thấy mã nguyên liệu của lô '{$maLoNL}'.");
                }
                $stmtLo = $this->conn->prepare(
                    "UPDATE longuyenlieu SET soLuongTon = GREATEST(0, ROUND(soLuongTon - ?, 2)) WHERE maLoNL = ?"
                );
                $stmtLo->execute([$soLuongThucXuat, $maLoNL]);

                $stmtNL = $this->conn->prepare(
                    "UPDATE nguyenlieu SET soLuongTon = GREATEST(0, ROUND(soLuongTon - ?, 2)) WHERE maNL = ?"
                );
                $stmtNL->execute([$soLuongThucXuat, $dn['maNL']]);
            } elseif ($maLoTP !== null) {
                if (empty($dn['maTP'])) {
                    throw new Exception("Không tìm thấy mã thành phẩm của lô '{$maLoTP}'.");
                }
                $stmtLo = $this->conn->prepare(
                    "UPDATE lothanhpham SET soLuongTon = GREATEST(0, ROUND(soLuongTon - ?, 2)) WHERE maLoTP = ?"
                );
                $stmtLo->execute([$soLuongThucXuat, $maLoTP]);

                $stmtTP = $this->conn->prepare(
                    "UPDATE thanhpham SET soLuongTon = GREATEST(0, ROUND(soLuongTon - ?, 2)) WHERE maTP = ?"
                );
                $stmtTP->execute([$soLuongThucXuat, $dn['maTP']]);
            } else {
                throw new Exception("Bản ghi tồn kho '{$dn['maTonKho']}' không liên kết lô nguyên liệu hoặc thành phẩm hợp lệ.");
            }

            // 5. Giảm sức chứa hiện tại của kho tương ứng
            if (empty($dn['maKho'])) {
                throw new Exception("Không xác định được kho chứa vị trí '{$dn['maViTri']}'.");
            }
            $stmtKho = $this->conn->prepare(
                "UPDATE kho SET sucChuaHienTai = GREATEST(0, ROUND(sucChuaHienTai - ?)) WHERE maKho = ?"
            );
            $stmtKho->execute([$soLuongThucXuat, $dn['maKho']]);

            // 6. Tính lại trạng thái sử dụng vị trí kệ ('Trống' / 'Đang chứa' / 'Đầy')
            $stmtCheckKe = $this->conn->prepare(
                "SELECT COALESCE(SUM(slTon), 0) FROM tonkho WHERE maViTri = ?"
            );
            $stmtCheckKe->execute([$dn['maViTri']]);
            $tongTonTrenKe = round((float)$stmtCheckKe->fetchColumn(), 2);
            $sucChuaKe     = round((float)($dn['sucChuaKhaDung'] ?? 0), 2);

            if ($tongTonTrenKe <= 0) {
                $stmtKe = $this->conn->prepare(
                    "UPDATE vitrikho SET trangThaiSuDung = 'Trống', trangThaiChuaHang = 'Khả dụng' WHERE maViTri = ?"
                );
                $stmtKe->execute([$dn['maViTri']]);
            } else {
                $trangThaiSuDungMoi = ($tongTonTrenKe >= $sucChuaKe) ? 'Đầy' : 'Đang chứa';
                $stmtKe = $this->conn->prepare(
                    "UPDATE vitrikho SET trangThaiSuDung = ? WHERE maViTri = ?"
                );
                $stmtKe->execute([$trangThaiSuDungMoi, $dn['maViTri']]);
            }

            // 7. Cập nhật trạng thái DeNghiTieuHuy theo đúng CHECK constraint
            $stmtDN = $this->conn->prepare(
                "UPDATE denghitieuhuy SET trangThai = 'Đã tiêu hủy' WHERE maDeNghi = ?"
            );
            $stmtDN->execute([$maDeNghi]);

            $this->conn->commit();

            return [
                'success'       => true,
                'maPhieuXuatTH' => $maPhieuXuat,
                'ngayXuat'      => date('d/m/Y H:i', strtotime($ngayXuat)),
                'slTonMoi'      => $slTonMoi,
                'message'       => "Lập phiếu xuất kho tiêu hủy {$maPhieuXuat} thành công!"
            ];
        } catch (Throwable $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }
}
