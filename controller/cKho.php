<?php
/**
 * =========================================================================
 * CONTROLLER: cKho
 * Chức năng: Quản lý danh sách kho
 * Use Case: UC 5.1 - Quản lý danh sách kho
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: Pure MVC - 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cKho {
    private $model;

    public function __construct() {
        $this->model = new mKho();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN015)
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
        $cnPerm = $perms['CN015'] ?? null;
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
     * Xác thực phương thức POST và CSRF Token
     */
    private function verifyPostAndCsrf() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Phương thức yêu cầu không hợp lệ! Chỉ hỗ trợ POST.'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $clientToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (empty($clientToken) || empty($sessionToken) || !hash_equals($sessionToken, $clientToken)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi bảo mật (CSRF Token không hợp lệ)! Vui lòng tải lại trang.'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
    }

    /**
     * Hiển thị giao diện chính Quản lý danh sách kho (GET index)
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            die("Lỗi phân quyền: Vai trò không có quyền truy cập chức năng Quản lý danh sách kho (CN015)!");
        }

        // Lấy dữ liệu thật 100% từ MySQL - không nuốt lỗi nếu truy vấn thất bại
        $danhSachKho = $this->model->getDanhSachKho();
        $danhSachQuanLy = $this->model->getDanhSachQuanLyKho();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vKho.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Lấy danh sách kho mới nhất từ CSDL
     */
    public function handleGetWarehouses() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền xem danh sách kho!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $filters = [
                'keyword'   => trim($_GET['keyword'] ?? ''),
                'loaiKho'   => trim($_GET['loaiKho'] ?? ''),
                'trangThai' => trim($_GET['trangThai'] ?? '')
            ];
            $danhSachKho = $this->model->getDanhSachKho($filters);

            echo json_encode([
                'success'    => true,
                'warehouses' => $danhSachKho
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Thêm kho mới (UC 5.1)
     */
    public function themKho() {
        header('Content-Type: application/json; charset=utf-8');
        $this->verifyPostAndCsrf();

        if (!$this->checkPermission('them')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền thêm kho mới!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $result = $this->model->themKho($_POST);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Cập nhật thông tin kho (UC 5.1)
     */
    public function capNhatKho() {
        header('Content-Type: application/json; charset=utf-8');
        $this->verifyPostAndCsrf();

        if (!$this->checkPermission('sua')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền cập nhật thông tin kho!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $result = $this->model->capNhatKho($_POST);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Vô hiệu hóa kho (UC 5.1)
     */
    public function voHieuHoaKho() {
        header('Content-Type: application/json; charset=utf-8');
        $this->verifyPostAndCsrf();

        if (!$this->checkPermission('disable')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền vô hiệu hóa kho!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $maKho = $_POST['maKho'] ?? '';
            $result = $this->model->voHieuHoaKho($maKho);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Kích hoạt lại kho sang trạng thái Hoạt động
     */
    public function kichHoatLaiKho() {
        header('Content-Type: application/json; charset=utf-8');
        $this->verifyPostAndCsrf();

        if (!$this->checkPermission('sua')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền kích hoạt lại kho!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $maKho = $_POST['maKho'] ?? '';
            $result = $this->model->kichHoatLaiKho($maKho);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Lấy danh sách lô hàng đang lưu trữ trong kho (Chi tiết kho)
     */
    public function getLoHangTrongKho() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền xem chi tiết kho!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $maKho = $_GET['maKho'] ?? '';
            $lots = $this->model->getLoHangTrongKho($maKho);
            echo json_encode(['success' => true, 'lots' => $lots], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }
}
