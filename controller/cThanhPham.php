<?php
/**
 * =========================================================================
 * CONTROLLER: cThanhPham
 * Chức năng: Điều phối nghiệp vụ Quản lý thành phẩm & Định mức Min - Max
 * Use Case: UC 3.3 - Quản lý thành phẩm
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Nguyên tắc: Pure MVC - Zero Defensive Fallbacks
 * =========================================================================
 */
class cThanhPham {
    private $model;

    public function __construct() {
        $this->model = new mThanhPham();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN011)
     */
    private function checkPermission($requiredCap = 'xem') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            return false;
        }

        $perms = $_SESSION['permissions'] ?? PermissionHelper::getRolePermissions($user['maVaiTro']);
        $cnPerm = $perms['CN011'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'disable') {
            return !empty($cnPerm['sua']) || !empty($cnPerm['xoa']);
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Hiển thị giao diện chính Quản lý thành phẩm (GET index)
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        // Lấy dữ liệu thật 100% từ MySQL
        $danhSachThanhPham = $this->model->getAllThanhPham();
        $danhSachNhom = $this->model->getAllNhomThanhPham();
        $kpiStats = $this->model->getKpiStats();
        $tonKhoTheoLoMap = $this->model->getInventoryBreakdownMap();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vThanhPham.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Lấy danh sách thành phẩm & nhóm sản phẩm mới nhất từ CSDL
     */
    public function handleGetProducts() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền truy cập chức năng này!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $keyword = trim($_GET['keyword'] ?? '');
            $maNhom = trim($_GET['maNhom'] ?? '');
            $trangThai = trim($_GET['trangThai'] ?? '');

            $danhSachThanhPham = $this->model->getAllThanhPham($keyword, $maNhom, $trangThai);
            $danhSachNhom = $this->model->getAllNhomThanhPham();
            $kpiStats = $this->model->getKpiStats();
            $tonKhoTheoLoMap = $this->model->getInventoryBreakdownMap();

            echo json_encode([
                'success' => true,
                'products' => $danhSachThanhPham,
                'groups' => $danhSachNhom,
                'kpis' => $kpiStats,
                'inventoryMap' => $tonKhoTheoLoMap
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Thêm mới thành phẩm (Luồng 3.1)
     */
    public function handleCreate() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('them')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền thêm mới thành phẩm!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $maTP = $this->model->generateNextMaTP();
            $tenTP = trim($_POST['tenTP'] ?? '');
            $maNhom = trim($_POST['maNhom'] ?? '');
            $donViTinh = trim($_POST['donViTinh'] ?? '');
            $quyCachDongGoi = trim($_POST['quyCachDongGoi'] ?? '');
            $loaiKhoBaoQuan = trim($_POST['loaiKhoBaoQuan'] ?? 'Thường');
            $moTa = trim($_POST['moTa'] ?? '');
            $minVal = isset($_POST['soLuongToiThieu']) ? (int)$_POST['soLuongToiThieu'] : -1;
            $maxVal = isset($_POST['soLuongToiDa']) ? (int)$_POST['soLuongToiDa'] : -1;

            if (!in_array($loaiKhoBaoQuan, ['Thường', 'Kho mát'], true)) {
                throw new Exception("Điều kiện bảo quản không hợp lệ (chỉ chấp nhận 'Thường' hoặc 'Kho mát')!");
            }

            if (empty($tenTP)) {
                throw new Exception("Tên thành phẩm không được để trống!");
            }
            if ($this->model->checkTenTPExists($tenTP)) {
                throw new Exception("Tên thành phẩm '{$tenTP}' đã tồn tại trong danh mục!");
            }

            if (empty($maNhom)) {
                throw new Exception("Vui lòng chọn nhóm sản phẩm!");
            }
            if (empty($donViTinh)) {
                throw new Exception("Vui lòng chọn đơn vị tính cơ sở!");
            }

            if ($minVal < 0) {
                throw new Exception("Định mức tồn tối thiểu (Min) phải là số nguyên >= 0!");
            }
            if ($maxVal <= 0) {
                throw new Exception("Định mức tồn tối đa (Max) phải lớn hơn 0!");
            }
            if ($maxVal < $minVal) {
                throw new Exception("Định mức tồn tối đa (Max: {$maxVal}) phải lớn hơn hoặc bằng định mức tối thiểu (Min: {$minVal})!");
            }

            $result = $this->model->insertThanhPham([
                'maTP'            => $maTP,
                'tenTP'           => $tenTP,
                'maNhom'          => $maNhom,
                'donViTinh'       => $donViTinh,
                'quyCachDongGoi'  => $quyCachDongGoi,
                'loaiKhoBaoQuan'  => $loaiKhoBaoQuan,
                'moTa'            => $moTa,
                'soLuongToiThieu' => $minVal,
                'soLuongToiDa'    => $maxVal
            ]);

            if ($result) {
                echo json_encode([
                    'success' => true,
                    'maTP'    => $maTP,
                    'message' => "Thêm mới thành phẩm '{$tenTP}' ({$maTP}) thành công!"
                ], JSON_UNESCAPED_UNICODE);
            } else {
                throw new Exception("Không thể thêm thành phẩm vào cơ sở dữ liệu!");
            }
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Cập nhật thành phẩm & định mức Min - Max (Luồng 3.1)
     */
    public function handleUpdate() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('sua')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền cập nhật thông tin thành phẩm!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $maTP = strtoupper(trim($_POST['maTP'] ?? ''));
            $tenTP = trim($_POST['tenTP'] ?? '');
            $maNhom = trim($_POST['maNhom'] ?? '');
            $donViTinh = trim($_POST['donViTinh'] ?? '');
            $quyCachDongGoi = trim($_POST['quyCachDongGoi'] ?? '');
            $loaiKhoBaoQuan = trim($_POST['loaiKhoBaoQuan'] ?? 'Thường');
            $moTa = trim($_POST['moTa'] ?? '');
            $minVal = isset($_POST['soLuongToiThieu']) ? (int)$_POST['soLuongToiThieu'] : -1;
            $maxVal = isset($_POST['soLuongToiDa']) ? (int)$_POST['soLuongToiDa'] : -1;

            if (!in_array($loaiKhoBaoQuan, ['Thường', 'Kho mát'], true)) {
                throw new Exception("Điều kiện bảo quản không hợp lệ (chỉ chấp nhận 'Thường' hoặc 'Kho mát')!");
            }

            if (empty($maTP)) {
                throw new Exception("Mã thành phẩm không hợp lệ!");
            }
            if (!$this->model->checkMaTPExists($maTP)) {
                throw new Exception("Thành phẩm '{$maTP}' không tồn tại trong hệ thống!");
            }

            if (empty($tenTP)) {
                throw new Exception("Tên thành phẩm không được để trống!");
            }
            if ($this->model->checkTenTPExists($tenTP, $maTP)) {
                throw new Exception("Tên thành phẩm '{$tenTP}' đã được sử dụng bởi sản phẩm khác!");
            }

            if (empty($maNhom)) {
                throw new Exception("Vui lòng chọn nhóm sản phẩm!");
            }

            if ($minVal < 0) {
                throw new Exception("Định mức tồn tối thiểu (Min) phải là số nguyên >= 0!");
            }
            if ($maxVal <= 0) {
                throw new Exception("Định mức tồn tối đa (Max) phải lớn hơn 0!");
            }
            if ($maxVal < $minVal) {
                throw new Exception("Định mức tồn tối đa (Max: {$maxVal}) phải lớn hơn hoặc bằng định mức tối thiểu (Min: {$minVal})!");
            }

            $result = $this->model->updateThanhPham([
                'maTP'            => $maTP,
                'tenTP'           => $tenTP,
                'maNhom'          => $maNhom,
                'donViTinh'       => $donViTinh,
                'quyCachDongGoi'  => $quyCachDongGoi,
                'loaiKhoBaoQuan'  => $loaiKhoBaoQuan,
                'moTa'            => $moTa,
                'soLuongToiThieu' => $minVal,
                'soLuongToiDa'    => $maxVal
            ]);

            if ($result) {
                echo json_encode([
                    'success' => true,
                    'message' => "Cập nhật thông tin thành phẩm '{$tenTP}' ({$maTP}) thành công!"
                ], JSON_UNESCAPED_UNICODE);
            } else {
                throw new Exception("Không thể cập nhật thành phẩm trong cơ sở dữ liệu!");
            }
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Ngừng hoạt động thành phẩm (Luồng 3.2 & Ngoại lệ 3.3)
     */
    public function handleDeactivate() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('disable')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền ngừng hoạt động thành phẩm!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $maTP = strtoupper(trim($_POST['maTP'] ?? ''));
            if (empty($maTP)) {
                throw new Exception("Mã thành phẩm không hợp lệ!");
            }

            $this->model->deactivateThanhPham($maTP);

            echo json_encode([
                'success' => true,
                'message' => "Đã chuyển thành phẩm '{$maTP}' sang trạng thái Ngừng hoạt động thành công!"
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Kích hoạt lại thành phẩm
     */
    public function handleReactivate() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('sua')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền kích hoạt lại thành phẩm!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $maTP = strtoupper(trim($_POST['maTP'] ?? ''));
            if (empty($maTP)) {
                throw new Exception("Mã thành phẩm không hợp lệ!");
            }

            $this->model->reactivateThanhPham($maTP);

            echo json_encode([
                'success' => true,
                'message' => "Đã kích hoạt lại thành phẩm '{$maTP}' sang trạng thái Hoạt động thành công!"
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }
}
