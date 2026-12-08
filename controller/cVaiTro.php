<?php
/**
 * =========================================================================
 * CONTROLLER: cVaiTro
 * Chức năng: Quản lý vai trò và phân quyền (UC 2.5 - Module 2)
 * Phụ trách: Quản trị viên (Role: VT01)
 * Nguyên tắc: Pure MVC - 100% Real MySQL Data - CSRF Protected JSON API
 * =========================================================================
 */
class cVaiTro {
    private $model;

    public function __construct() {
        $this->model = new mVaiTro();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN009)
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
        $cnPerm = $perms['CN009'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Điều phối trang chính vVaiTro
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $dsVaiTro        = $this->model->getDSVaiTro();
        $dsChucNang      = $this->model->getDSChucNang();
        $phanQuyenMap    = $this->model->getAllPhanQuyenMap();
        $capabilityMap   = $this->model->getCapabilityMap();
        $nextMaVaiTro    = $this->model->generateNextMaVaiTro(false);
        $initialMaVaiTro = trim((string)($_GET['maVaiTro'] ?? ''));

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vVaiTro.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Xác thực POST + CSRF Token dùng chung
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
     * Xóa / làm mới cache phân quyền trong session hiện tại nếu vai trò vừa sửa trùng vai trò đang đăng nhập
     */
    private function invalidatePermissionCache($maVaiTro) {
        if (isset($_SESSION['permissions_cache'][$maVaiTro])) {
            unset($_SESSION['permissions_cache'][$maVaiTro]);
        }
        $currentRole = $_SESSION['user']['maVaiTro'] ?? '';
        if ($currentRole !== '' && $currentRole === $maVaiTro) {
            $_SESSION['permissions'] = $this->model->getQuyenTheoVaiTro($maVaiTro);
        }
    }

    /**
     * Subflow 1: Thêm vai trò mới (POST AJAX: ?page=vVaiTro&action=create)
     */
    public function create() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->validatePostAndCsrf();
            if (!$this->checkPermission('them')) {
                http_response_code(403);
                throw new Exception('Lỗi phân quyền: Bạn không có quyền thêm vai trò mới (CN009).');
            }

            $tenVaiTro = $_POST['tenVaiTro'] ?? '';
            $moTa      = $_POST['moTa'] ?? '';
            $role      = $this->model->themVaiTro($tenVaiTro, $moTa);

            echo json_encode([
                'success'      => true,
                'message'      => 'Thêm vai trò thành công.',
                'role'         => $role,
                'nextMaVaiTro' => $this->model->generateNextMaVaiTro(false)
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
     * Subflow 2: Cập nhật thông tin vai trò (POST AJAX: ?page=vVaiTro&action=update)
     */
    public function update() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->validatePostAndCsrf();
            if (!$this->checkPermission('sua')) {
                http_response_code(403);
                throw new Exception('Lỗi phân quyền: Bạn không có quyền cập nhật vai trò (CN009).');
            }

            $maVaiTro  = $_POST['maVaiTro'] ?? '';
            $tenVaiTro = $_POST['tenVaiTro'] ?? '';
            $moTa      = $_POST['moTa'] ?? '';
            $role      = $this->model->suaVaiTro($maVaiTro, $tenVaiTro, $moTa);

            echo json_encode([
                'success' => true,
                'message' => 'Cập nhật vai trò thành công.',
                'role'    => $role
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
     * Subflow 3: Xóa mềm vai trò (POST AJAX: ?page=vVaiTro&action=delete)
     */
    public function delete() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->validatePostAndCsrf();
            if (!$this->checkPermission('xoa')) {
                http_response_code(403);
                throw new Exception('Lỗi phân quyền: Bạn không có quyền xóa vai trò (CN009).');
            }

            $maVaiTro = trim((string)($_POST['maVaiTro'] ?? ''));
            $this->model->xoaMemVaiTro($maVaiTro);
            $this->invalidatePermissionCache($maVaiTro);

            echo json_encode([
                'success'      => true,
                'message'      => 'Xóa vai trò thành công.',
                'deletedMaVT'  => $maVaiTro,
                'nextMaVaiTro' => $this->model->generateNextMaVaiTro(false)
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
     * Subflow 4: Cập nhật ma trận phân quyền (POST AJAX: ?page=vVaiTro&action=save_matrix)
     */
    public function saveMatrix() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $this->validatePostAndCsrf();
            if (!$this->checkPermission('sua')) {
                http_response_code(403);
                throw new Exception('Lỗi phân quyền: Bạn không có quyền cập nhật ma trận phân quyền (CN009).');
            }

            $maVaiTro    = trim((string)($_POST['maVaiTro'] ?? ''));
            $matrixRaw   = $_POST['matrix'] ?? '{}';
            $matrixArray = json_decode($matrixRaw, true);

            if (!is_array($matrixArray)) {
                throw new Exception('Dữ liệu ma trận phân quyền gửi lên không hợp lệ.');
            }

            $result = $this->model->luuMaTranPhanQuyen($maVaiTro, $matrixArray);
            $this->invalidatePermissionCache($maVaiTro);

            echo json_encode([
                'success'     => true,
                'message'     => 'Cập nhật phân quyền thành công.',
                'role'        => $result['role'],
                'permissions' => $result['permissions']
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
