<?php
/**
 * =========================================================================
 * CONTROLLER: cDieuPhoiNhapTP
 * Chức năng: Điều phối nhập thành phẩm (UC 3.1 - Module 3)
 * Use Case: UC 3.1 - Điều phối nhập thành phẩm
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cDieuPhoiNhapTP {
    private $model;

    public function __construct() {
        $this->model = new mDieuPhoiNhapTP();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN010)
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
        $cnPerm = $perms['CN010'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'save') {
            return !empty($cnPerm['them']) || !empty($cnPerm['sua']) || !empty($cnPerm['duyet']);
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Điều phối trang chính & xử lý action AJAX
     */
    public function index() {
        $action = $_GET['action'] ?? '';
        if ($action === 'save') {
            $this->save();
            return;
        }

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            die("Lỗi phân quyền: Vai trò không có quyền truy cập chức năng Điều phối nhập thành phẩm (CN010)!");
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $dsPhieuChoDieuPhoi = $this->model->getDSPhieuChoDieuPhoi();
        $dsKhoHoatDong      = $this->model->getDSKhoTiepNhanHoatDong();
        $dsLenhDaBanHanh    = $this->model->getDanhSachLenhDieuPhoiTP();
        $currentUser        = $_SESSION['user'] ?? null;

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDieuPhoiNhapTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Lưu lệnh điều phối nhập thành phẩm qua POST AJAX (JSON)
     */
    public function save() {
        header('Content-Type: application/json; charset=utf-8');

        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode([
                    'success' => false,
                    'message' => 'Phương thức không hợp lệ. Chỉ hỗ trợ POST.'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            if (!$this->checkPermission('save')) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'Lỗi phân quyền: Bạn không có quyền thực hiện điều phối nhập thành phẩm (CN010)!'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            // Kiểm tra CSRF Token
            $csrfPost = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            $csrfSession = $_SESSION['csrf_token'] ?? '';
            if (empty($csrfSession) || !hash_equals($csrfSession, $csrfPost)) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => 'Phiên làm việc không hợp lệ (CSRF Token mismatch). Vui lòng tải lại trang.'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $maPhieuYeuCau = trim((string)($_POST['maPhieuYeuCau'] ?? ''));
            $lyDoGiaiTrinh = trim((string)($_POST['lyDoGiaiTrinh'] ?? ''));
            $dsPhanBoRaw   = $_POST['dsPhanBo'] ?? '[]';
            $dsPhanBo      = is_string($dsPhanBoRaw) ? json_decode($dsPhanBoRaw, true) : $dsPhanBoRaw;

            if (!is_array($dsPhanBo)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Dữ liệu phân bổ kho không đúng định dạng JSON.'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $nguoiDieuPhoi = trim((string)($_SESSION['user']['maNV'] ?? ''));
            if ($nguoiDieuPhoi === '') {
                http_response_code(401);
                echo json_encode([
                    'success' => false,
                    'message' => 'Phiên đăng nhập không hợp lệ (thiếu mã nhân viên)!'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $result = $this->model->luuDieuPhoiNhap(
                $maPhieuYeuCau,
                $dsPhanBo,
                $nguoiDieuPhoi,
                $lyDoGiaiTrinh
            );

            $dsKhoCapNhat  = $this->model->getDSKhoTiepNhanHoatDong();
            $dsLenhCapNhat = $this->model->getDanhSachLenhDieuPhoiTP();

            echo json_encode([
                'success'        => true,
                'message'        => 'Điều phối nhập thành phẩm thành công!',
                'dsMaLenh'       => $result['dsMaLenh'],
                'trangThaiPhieu' => $result['trangThaiPhieu'],
                'warehouses'     => $dsKhoCapNhat,
                'recentOrders'   => $dsLenhCapNhat
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}
