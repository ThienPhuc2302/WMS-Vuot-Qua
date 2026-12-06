<?php
/**
 * =========================================================================
 * CONTROLLER: cDieuPhoiNhapNL
 * Use Case: UC 1.3 - Điều phối nhập nguyên liệu
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * =========================================================================
 */
class cDieuPhoiNhapNL {
    private $model;

    public function __construct() {
        $this->model = new mDieuPhoiNhapNL();
    }

    private function ensureSession() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    private function checkPermission($requiredCap = 'xem') {
        $this->ensureSession();
        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            return false;
        }
        $perms = $_SESSION['permissions'] ?? PermissionHelper::getRolePermissions($user['maVaiTro']);
        $cnPerm = $perms['CN003'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }
        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'save') {
            return !empty($cnPerm['them']) || !empty($cnPerm['duyet']);
        }
        return !empty($cnPerm[$requiredCap]);
    }

    public function index() {
        $this->ensureSession();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $currentUser        = $_SESSION['user'] ?? [];
        $errorMsg           = '';
        $dsPhieuChoDieuPhoi = [];
        $dsKhoHoatDong      = [];
        $dsLenhDaBanHanh    = [];

        try {
            $dsPhieuChoDieuPhoi = $this->model->getDanhSachPhieuChoDieuPhoi();
            $dsKhoHoatDong      = $this->model->getDanhSachKhoHoatDong();
            $dsLenhDaBanHanh    = $this->model->getDanhSachLenhDieuPhoiNL();
        } catch (Exception $e) {
            $errorMsg = "Lỗi tải dữ liệu điều phối nhập nguyên liệu: " . $e->getMessage();
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDieuPhoiNhapNL.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Endpoint AJAX JSON: Lưu lệnh điều phối nhập nguyên liệu (action=save)
     */
    public function save() {
        $this->ensureSession();
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Phương thức không hợp lệ.'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if (!$this->checkPermission('save')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền thực hiện điều phối nhập nguyên liệu (CN003)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $postToken    = $_POST['csrf_token'] ?? '';
        if ($sessionToken === '' || !hash_equals($sessionToken, $postToken)) {
            echo json_encode(['success' => false, 'message' => 'Phiên làm việc không hợp lệ (CSRF token). Vui lòng tải lại trang.'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $lyDoGiaiTrinh = trim($_POST['lyDoGiaiTrinh'] ?? '');
        $nguoiDieuPhoi = trim($_SESSION['user']['maNV'] ?? '');
        $rawPhanBo     = $_POST['dsPhanBo'] ?? '[]';
        $dsPhanBo      = is_string($rawPhanBo) ? json_decode($rawPhanBo, true) : $rawPhanBo;

        if (!is_array($dsPhanBo)) {
            echo json_encode(['success' => false, 'message' => 'Dữ liệu phân bổ kho không đúng định dạng.'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $res = $this->model->luuDieuPhoiNhapNL($dsPhanBo, $nguoiDieuPhoi, $lyDoGiaiTrinh);
            $dsKhoCapNhat  = $this->model->getDanhSachKhoHoatDong();
            $dsLenhCapNhat = $this->model->getDanhSachLenhDieuPhoiNL();

            echo json_encode([
                'success'        => true,
                'message'        => 'Điều phối nhập kho nguyên liệu thành công!',
                'dsMaLenh'       => $res['dsMaLenh'],
                'trangThaiPhieu' => $res['trangThaiPhieu'],
                'warehouses'     => $dsKhoCapNhat,
                'recentOrders'   => $dsLenhCapNhat
            ], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }
}