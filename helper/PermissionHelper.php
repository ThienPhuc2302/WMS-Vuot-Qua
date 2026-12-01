<?php
/**
 * =========================================================================
 * HELPER: PermissionHelper
 * Chức năng: Phân quyền động 100% từ CSDL MySQL (bảng phanquyen & vaitro)
 * Dùng chung cho: login.php, index.php, view/layout/sidebar.php
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class PermissionHelper {

    /**
     * Danh mục toàn bộ màn hình trong hệ thống theo thứ tự hiển thị chuẩn,
     * ánh xạ tới mã chức năng (CN001..CN018) và điều kiện quyền trong bảng phanquyen.
     */
    public static function getPageCatalog() {
        return [
            // Quản trị hệ thống
            [
                'id' => 'vTaiKhoan', 'title' => 'Quản lý tài khoản', 'icon' => 'fa-solid fa-user-gear',
                'group' => null, 'cn' => 'CN005', 'rule' => 'view'
            ],
            [
                'id' => 'vVaiTro', 'title' => 'Quản lý vai trò & quyền', 'icon' => 'fa-solid fa-shield-halved',
                'group' => null, 'cn' => 'CN009', 'rule' => 'view'
            ],

            // Tiếp nhận yêu cầu
            [
                'id' => 'vPhieuYeuCauNhapXuat', 'title' => 'Tiếp nhận & QL phiếu yêu cầu', 'icon' => 'fa-solid fa-file-lines',
                'group' => null, 'cn' => 'CN001', 'rule' => 'view'
            ],

            // Nhóm Nguyên liệu
            [
                'id' => 'vNguyenLieu', 'title' => 'Danh mục nguyên liệu', 'icon' => 'fa-solid fa-list-ul',
                'group' => 'grp_nl', 'groupTitle' => 'Quản lý Nguyên liệu', 'groupIcon' => 'fa-solid fa-wheat-awn',
                'cn' => 'CN002', 'rule' => 'view'
            ],
            [
                'id' => 'vDieuPhoiNhapNL', 'title' => 'Điều phối nhập nguyên liệu', 'icon' => 'fa-solid fa-diagram-project',
                'group' => 'grp_nl', 'groupTitle' => 'Quản lý Nguyên liệu', 'groupIcon' => 'fa-solid fa-wheat-awn',
                'cn' => 'CN003', 'rule' => 'view'
            ],
            [
                'id' => 'vDieuPhoiXuatNL', 'title' => 'Điều phối xuất NVL FEFO', 'icon' => 'fa-solid fa-box-open',
                'group' => 'grp_nl', 'groupTitle' => 'Quản lý Nguyên liệu', 'groupIcon' => 'fa-solid fa-wheat-awn',
                'cn' => 'CN008', 'rule' => 'view'
            ],
            [
                'id' => 'vPhieuNhapNL', 'title' => 'Lập phiếu nhập nguyên liệu', 'icon' => 'fa-solid fa-dolly',
                'group' => 'grp_nl', 'groupTitle' => 'Quản lý Nguyên liệu', 'groupIcon' => 'fa-solid fa-wheat-awn',
                'cn' => 'CN004', 'rule' => 'view'
            ],
            [
                'id' => 'vPhieuXuatNL', 'title' => 'Lập phiếu xuất nguyên liệu', 'icon' => 'fa-solid fa-truck-ramp-box',
                'group' => 'grp_nl', 'groupTitle' => 'Quản lý Nguyên liệu', 'groupIcon' => 'fa-solid fa-wheat-awn',
                'cn' => 'CN007', 'rule' => 'view'
            ],

            // Nhóm Thành phẩm
            [
                'id' => 'vThanhPham', 'title' => 'Danh mục thành phẩm', 'icon' => 'fa-solid fa-tags',
                'group' => 'grp_tp', 'groupTitle' => 'Quản lý Thành phẩm', 'groupIcon' => 'fa-solid fa-cookie-bite',
                'cn' => 'CN011', 'rule' => 'view'
            ],
            [
                'id' => 'vDieuPhoiNhapTP', 'title' => 'Điều phối nhập thành phẩm', 'icon' => 'fa-solid fa-route',
                'group' => 'grp_tp', 'groupTitle' => 'Quản lý Thành phẩm', 'groupIcon' => 'fa-solid fa-cookie-bite',
                'cn' => 'CN010', 'rule' => 'view_and_approve'
            ],
            [
                'id' => 'vDieuPhoiXuatTP', 'title' => 'Điều phối xuất thành phẩm', 'icon' => 'fa-solid fa-truck-fast',
                'group' => 'grp_tp', 'groupTitle' => 'Quản lý Thành phẩm', 'groupIcon' => 'fa-solid fa-cookie-bite',
                'cn' => 'CN012', 'rule' => 'view_and_approve'
            ],
            [
                'id' => 'vPhieuNhapTP', 'title' => 'Lập phiếu nhập thành phẩm', 'icon' => 'fa-solid fa-box-archive',
                'group' => 'grp_tp', 'groupTitle' => 'Quản lý Thành phẩm', 'groupIcon' => 'fa-solid fa-cookie-bite',
                'cn' => 'CN010', 'rule' => 'view_no_approve'
            ],
            [
                'id' => 'vPhieuXuatTP', 'title' => 'Lập phiếu xuất thành phẩm', 'icon' => 'fa-solid fa-truck-moving',
                'group' => 'grp_tp', 'groupTitle' => 'Quản lý Thành phẩm', 'groupIcon' => 'fa-solid fa-cookie-bite',
                'cn' => 'CN012', 'rule' => 'view_no_approve'
            ],

            // Nhóm Kho bãi & Xử lý sự cố
            [
                'id' => 'vKho', 'title' => 'Quản lý danh sách kho', 'icon' => 'fa-solid fa-building',
                'group' => 'grp_kho', 'groupTitle' => 'Kho bãi & Xử lý sự cố', 'groupIcon' => 'fa-solid fa-warehouse',
                'cn' => 'CN015', 'rule' => 'view_and_create_edit'
            ],
            [
                'id' => 'vViTriKho', 'title' => 'Quản lý vị trí hàng hóa', 'icon' => 'fa-solid fa-table-cells',
                'group' => 'grp_kho', 'groupTitle' => 'Kho bãi & Xử lý sự cố', 'groupIcon' => 'fa-solid fa-warehouse',
                'cn' => 'CN015', 'rule' => 'view_and_create_edit'
            ],
            [
                'id' => 'vXuLyChenhLech', 'title' => 'Xử lý chênh lệch kiểm kê', 'icon' => 'fa-solid fa-scale-unbalanced',
                'group' => 'grp_kho', 'groupTitle' => 'Kho bãi & Xử lý sự cố', 'groupIcon' => 'fa-solid fa-warehouse',
                'cn' => 'CN018', 'rule' => 'view_edit_no_approve'
            ],
            [
                'id' => 'vDeNghiTieuHuy', 'title' => 'Xử lý hàng hư hỏng/tiêu hủy', 'icon' => 'fa-solid fa-trash-can',
                'group' => 'grp_kho', 'groupTitle' => 'Kho bãi & Xử lý sự cố', 'groupIcon' => 'fa-solid fa-warehouse',
                'cn' => 'CN013', 'rule' => 'view'
            ],
            [
                'id' => 'vPhieuXuatTieuHuy', 'title' => 'Lập phiếu xuất kho tiêu hủy', 'icon' => 'fa-solid fa-file-circle-xmark',
                'group' => 'grp_kho', 'groupTitle' => 'Kho bãi & Xử lý sự cố', 'groupIcon' => 'fa-solid fa-warehouse',
                'cn' => 'CN018', 'rule' => 'view_no_edit_no_approve'
            ],

            // Nhóm QC & Kiểm kê
            [
                'id' => 'vKiemDinhNL', 'title' => 'Kiểm định nguyên liệu', 'icon' => 'fa-solid fa-clipboard-check',
                'group' => 'grp_qc', 'groupTitle' => 'Kiểm định chất lượng', 'groupIcon' => 'fa-solid fa-vial-circle-check',
                'cn' => 'CN017', 'rule' => 'view'
            ],
            [
                'id' => 'vKiemDinhTP', 'title' => 'Kiểm định thành phẩm', 'icon' => 'fa-solid fa-vial-circle-check',
                'group' => 'grp_qc', 'groupTitle' => 'Kiểm định chất lượng', 'groupIcon' => 'fa-solid fa-vial-circle-check',
                'cn' => 'CN017', 'rule' => 'view'
            ],
            [
                'id' => 'vBienBanKiemKe', 'title' => 'Lập biên bản kiểm kê', 'icon' => 'fa-solid fa-list-check',
                'group' => null, 'cn' => 'CN016', 'rule' => 'view'
            ],

            // Nhóm Phê duyệt & Kiểm kê (Ban giám đốc)
            [
                'id' => 'vPhieuPheDuyet', 'title' => 'Phê duyệt kiểm kê & tiêu hủy', 'icon' => 'fa-solid fa-check-double',
                'group' => 'grp_duyet', 'groupTitle' => 'Phê duyệt & Kiểm kê', 'groupIcon' => 'fa-solid fa-stamp',
                'cn' => 'CN018', 'rule' => 'view_and_approve'
            ],
            [
                'id' => 'vDotKiemKe', 'title' => 'Ban hành kế hoạch kiểm kê', 'icon' => 'fa-solid fa-calendar-check',
                'group' => 'grp_duyet', 'groupTitle' => 'Phê duyệt & Kiểm kê', 'groupIcon' => 'fa-solid fa-stamp',
                'cn' => 'CN015', 'rule' => 'view_and_approve'
            ],
            [
                'id' => 'vPheDuyetXuatBoSung', 'title' => 'Phê duyệt xuất bổ sung', 'icon' => 'fa-solid fa-file-circle-check',
                'group' => 'grp_duyet', 'groupTitle' => 'Phê duyệt & Kiểm kê', 'groupIcon' => 'fa-solid fa-stamp',
                'cn' => 'CN014', 'rule' => 'view'
            ],

            // Nhóm Báo cáo & Thống kê
            [
                'id' => 'vBaoCaoNhapXuat', 'title' => 'Báo cáo thống kê nhập/xuất', 'icon' => 'fa-solid fa-chart-column',
                'group' => 'grp_bc', 'groupTitle' => 'Báo cáo & Thống kê', 'groupIcon' => 'fa-solid fa-chart-line',
                'cn' => 'CN006', 'rule' => 'view'
            ],
            [
                'id' => 'vTonKho', 'title' => 'Xem báo cáo tồn kho', 'icon' => 'fa-solid fa-boxes-stacked',
                'group' => 'grp_bc', 'groupTitle' => 'Báo cáo & Thống kê', 'groupIcon' => 'fa-solid fa-chart-line',
                'cn' => 'CN006', 'rule' => 'view'
            ],
            [
                'id' => 'vBaoCaoThongKeTP', 'title' => 'Báo cáo thống kê', 'icon' => 'fa-solid fa-chart-area',
                'group' => 'grp_bc', 'groupTitle' => 'Báo cáo & Thống kê', 'groupIcon' => 'fa-solid fa-chart-line',
                'cn' => 'CN006', 'rule' => 'view'
            ]
        ];
    }

    /**
     * Kiểm tra vai trò có tồn tại và đang hoạt động (isDeleted = 0) hay không
     */
    public static function isRoleActive($maVaiTro) {
        $conn = Database::getInstance()->getConnection();
        $stmt = $conn->prepare("SELECT maVaiTro FROM vaitro WHERE maVaiTro = :maVT AND isDeleted = 0 LIMIT 1");
        $stmt->execute([':maVT' => $maVaiTro]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * Đọc ma trận phân quyền thực tế của một vai trò từ bảng phanquyen
     */
    public static function getRolePermissions($maVaiTro) {
        $conn = Database::getInstance()->getConnection();
        $stmt = $conn->prepare("
            SELECT pq.maChucNang, pq.xem, pq.them, pq.sua, pq.xoa, pq.duyet
            FROM phanquyen pq
            INNER JOIN vaitro vt ON pq.maVaiTro = vt.maVaiTro
            WHERE pq.maVaiTro = :maVT AND vt.isDeleted = 0
        ");
        $stmt->execute([':maVT' => $maVaiTro]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $map = [];
        foreach ($rows as $r) {
            $map[$r['maChucNang']] = [
                'xem'   => (int)$r['xem'],
                'them'  => (int)$r['them'],
                'sua'   => (int)$r['sua'],
                'xoa'   => (int)$r['xoa'],
                'duyet' => (int)$r['duyet']
            ];
        }
        return $map;
    }

    /**
     * Đánh giá 1 màn hình có được phép truy cập theo quy tắc phân quyền hay không
     */
    private static function matchRule(array $perm, $rule) {
        if (empty($perm['xem'])) {
            return false;
        }
        switch ($rule) {
            case 'view':
                return true;
            case 'view_and_approve':
                return !empty($perm['duyet']);
            case 'view_no_approve':
                return empty($perm['duyet']);
            case 'view_and_create_edit':
                return !empty($perm['them']) && !empty($perm['sua']);
            case 'view_edit_no_approve':
                return !empty($perm['sua']) && empty($perm['duyet']);
            case 'view_no_edit_no_approve':
                return empty($perm['sua']) && empty($perm['duyet']);
            default:
                return false;
        }
    }

    /**
     * Trả về danh sách các trang (v...) mà vai trò được phép truy cập theo CSDL
     */
    public static function getAllowedPages($maVaiTro, ?array $perms = null) {
        if ($perms === null) {
            $perms = self::getRolePermissions($maVaiTro);
        }
        $allowed = [];
        foreach (self::getPageCatalog() as $item) {
            $p = $perms[$item['cn']] ?? null;
            if ($p && self::matchRule($p, $item['rule'])) {
                $allowed[] = $item['id'];
            }
        }
        return $allowed;
    }

    /**
     * Xác định trang hạ cánh mặc định khi đăng nhập hoặc bị chuyển hướng
     */
    public static function getLandingPage($maVaiTro, ?array $perms = null) {
        $allowed = self::getAllowedPages($maVaiTro, $perms);
        if (empty($allowed)) {
            return null;
        }

        $preferredByDefaultRole = [
            'VT01' => 'vTaiKhoan',
            'VT02' => 'vDieuPhoiXuatTP',
            'VT03' => 'vPhieuNhapTP',
            'VT04' => 'vBienBanKiemKe',
            'VT05' => 'vKiemDinhNL',
            'VT06' => 'vPhieuPheDuyet'
        ];

        $preferred = $preferredByDefaultRole[$maVaiTro] ?? null;
        if ($preferred && in_array($preferred, $allowed, true)) {
            return $preferred;
        }
        return $allowed[0];
    }

    /**
     * Tạo cấu trúc menu Sidebar động từ bảng phanquyen
     * - Nếu tổng số mục <= 5: hiển thị phẳng gọn gàng
     * - Nếu tổng số mục > 5: tự động gom nhóm theo phân hệ nghiệp vụ
     */
    public static function getSidebarMenu($maVaiTro, ?array $perms = null) {
        if ($perms === null) {
            $perms = self::getRolePermissions($maVaiTro);
        }

        $items = [];
        foreach (self::getPageCatalog() as $item) {
            $p = $perms[$item['cn']] ?? null;
            if ($p && self::matchRule($p, $item['rule'])) {
                $items[] = $item;
            }
        }

        if (count($items) <= 5) {
            return array_map(function ($it) {
                return ['id' => $it['id'], 'title' => $it['title'], 'icon' => $it['icon']];
            }, $items);
        }

        $menu   = [];
        $groups = [];
        foreach ($items as $it) {
            if (empty($it['group'])) {
                $menu[] = ['id' => $it['id'], 'title' => $it['title'], 'icon' => $it['icon']];
                continue;
            }
            $gid = $it['group'];
            if (!isset($groups[$gid])) {
                $groups[$gid] = [
                    'isGroup' => true,
                    'groupId' => $gid,
                    'title'   => $it['groupTitle'],
                    'icon'    => $it['groupIcon'],
                    'items'   => []
                ];
                $menu[] = &$groups[$gid];
            }
            $groups[$gid]['items'][] = ['id' => $it['id'], 'title' => $it['title'], 'icon' => $it['icon']];
        }
        unset($groups);

        // Nhóm chỉ có 1 mục thì trải phẳng ra ngoài cho gọn
        $finalMenu = [];
        foreach ($menu as $entry) {
            if (!empty($entry['isGroup']) && count($entry['items']) === 1) {
                $finalMenu[] = $entry['items'][0];
            } else {
                $finalMenu[] = $entry;
            }
        }

        return $finalMenu;
    }
}
