<?php
/**
 * =========================================================================
 * CONTROLLER: cTaiKhoan
 * Chức năng: Quản lý tài khoản người dùng (UC 1.5 - Module 1)
 * Phụ trách: Quản trị viên (Role: VT01)
 * Nguyên tắc: Pure MVC - 100% Real MySQL Data - CSRF Protected JSON API
 * =========================================================================
 */
class cTaiKhoan {
    private $model;

    public function __construct() {
        $this->model = new mTaiKhoan();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN005)
     */
    private function checkPermission(string $requiredCap = 'xem'): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            return false;
        }

        $perms = $_SESSION['permissions'] ?? PermissionHelper::getRolePermissions($user['maVaiTro']);
        $cnPerm = $perms['CN005'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'lock') {
            return !empty($cnPerm['sua']) || !empty($cnPerm['xoa']);
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Điều phối trang chính vTaiKhoan
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $currentUser        = $_SESSION['user'] ?? [];
        $currentAdminMaTK   = $this->resolveCurrentAdminMaTK($currentUser);

        $dsTaiKhoan         = $this->model->getDSTaiKhoan();
        $dsVaiTro           = $this->model->getDSVaiTro();
        $dsKho              = $this->model->getDSKho();
        $dsNhanVienChuaCoTK = $this->model->getDSNhanVienChuaCoTaiKhoan();
        $nextMaTaiKhoan     = $this->model->generateNextMaTaiKhoan(false);

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vTaiKhoan.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xác định mã tài khoản của Quản trị viên đang đăng nhập từ Session
     */
    private function resolveCurrentAdminMaTK(array $currentUser) {
        if (!empty($currentUser['maTaiKhoan'])) {
            return (string)$currentUser['maTaiKhoan'];
        }
        if (!empty($currentUser['maNV'])) {
            return $this->model->getMaTaiKhoanByMaNV($currentUser['maNV']);
        }
        return '';
    }

    /**
     * Xác thực POST + CSRF Token dùng chung cho các endpoint ghi dữ liệu
     */
    private function validatePostAndCsrf() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            throw new Exception('Phương thức không hợp lệ. Chỉ hỗ trợ POST.');
        }

        $csrfPost    = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $csrfSession = $_SESSION['csrf_token'] ?? '';
        if (empty($csrfSession) || !hash_equals($csrfSession, $csrfPost)) {
            http_response_code(403);
            throw new Exception('Phiên làm việc không hợp lệ (CSRF Token mismatch). Vui lòng tải lại trang.');
        }
    }

    /**
     * Subflow 1: Tạo tài khoản mới (POST AJAX: ?page=vTaiKhoan&action=create)
     */
    public function create() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->validatePostAndCsrf();
            if (!$this->checkPermission('them')) {
                http_response_code(403);
                throw new Exception('Lỗi phân quyền: Bạn không có quyền tạo tài khoản mới (CN005).');
            }

            $createdAccount = $this->model->themTaiKhoan([
                'tenDangNhap'    => $_POST['tenDangNhap'] ?? '',
                'maNV'           => $_POST['maNV'] ?? '',
                'maVaiTro'       => $_POST['maVaiTro'] ?? '',
                'trangThai'      => $_POST['trangThai'] ?? 'Hoạt động',
                'matKhau'        => $_POST['matKhau'] ?? '',
                'xacNhanMatKhau' => $_POST['xacNhanMatKhau'] ?? ''
            ]);

            echo json_encode([
                'success'             => true,
                'message'             => "Đã tạo tài khoản \"{$createdAccount['tenDangNhap']}\" ({$createdAccount['maTaiKhoan']}) thành công!",
                'account'             => $createdAccount,
                'unassignedEmployees' => $this->model->getDSNhanVienChuaCoTaiKhoan(),
                'nextMaTK'            => $this->model->generateNextMaTaiKhoan(false)
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if (http_response_code() === 200) {
                http_response_code(400);
            }
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Subflow 2: Cập nhật tài khoản (POST AJAX: ?page=vTaiKhoan&action=update)
     */
    public function update() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->validatePostAndCsrf();
            if (!$this->checkPermission('sua')) {
                http_response_code(403);
                throw new Exception('Lỗi phân quyền: Bạn không có quyền cập nhật tài khoản (CN005).');
            }

            $currentAdminMaTK = $this->resolveCurrentAdminMaTK($_SESSION['user'] ?? []);
            $maTaiKhoan       = trim((string)($_POST['maTaiKhoan'] ?? ''));

            $updatedAccount = $this->model->capNhatTaiKhoan($maTaiKhoan, [
                'maVaiTro'       => $_POST['maVaiTro'] ?? '',
                'trangThai'      => $_POST['trangThai'] ?? '',
                'matKhau'        => $_POST['matKhau'] ?? '',
                'xacNhanMatKhau' => $_POST['xacNhanMatKhau'] ?? ''
            ], $currentAdminMaTK);

            echo json_encode([
                'success' => true,
                'message' => "Đã cập nhật thông tin tài khoản \"{$updatedAccount['maTaiKhoan']}\" thành công!",
                'account' => $updatedAccount
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if (http_response_code() === 200) {
                http_response_code(400);
            }
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Subflow 3: Khóa / Mở khóa tài khoản (POST AJAX: ?page=vTaiKhoan&action=toggle_lock)
     */
    public function toggleLock() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->validatePostAndCsrf();
            if (!$this->checkPermission('lock')) {
                http_response_code(403);
                throw new Exception('Lỗi phân quyền: Bạn không có quyền khóa / mở khóa tài khoản (CN005).');
            }

            $currentAdminMaTK = $this->resolveCurrentAdminMaTK($_SESSION['user'] ?? []);
            $maTaiKhoan       = trim((string)($_POST['maTaiKhoan'] ?? ''));
            $nextStatus       = trim((string)($_POST['trangThai'] ?? ''));

            $updatedAccount = $this->model->doiTrangThaiKhoa($maTaiKhoan, $nextStatus, $currentAdminMaTK);
            $actionLabel    = ($nextStatus === 'Khóa') ? 'khóa' : 'mở khóa / kích hoạt';

            echo json_encode([
                'success' => true,
                'message' => "Đã {$actionLabel} tài khoản \"{$updatedAccount['tenDangNhap']}\" ({$updatedAccount['maTaiKhoan']}) thành công!",
                'account' => $updatedAccount
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            if (http_response_code() === 200) {
                http_response_code(400);
            }
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}
