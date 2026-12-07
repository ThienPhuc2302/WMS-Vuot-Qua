<?php
class cPhieuXuatTieuHuy {
    private $model;

    public function __construct() {
        $this->model = new mPhieuXuatTieuHuy();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN022)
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
        $cnPerm = $perms['CN022'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    public function index() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $action = $_GET['action'] ?? '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'xac_nhan_tieu_huy') {
            $this->xac_nhan_tieu_huy();
            return;
        }

        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $danhSachDeNghi = $this->model->getDanhSachDeNghiTieuHuy();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuXuatTieuHuy.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    public function xac_nhan_tieu_huy() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: application/json; charset=utf-8');

        $csrf = $_POST['csrf_token'] ?? '';
        if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf)) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Phiên làm việc hết hạn. Vui lòng tải lại trang!'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $user = $_SESSION['user'] ?? null;
        $maNV = $user['maNV'] ?? '';
        if ($maNV === '' || empty($user['maVaiTro'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Không xác định được nhân viên đăng nhập!'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if (!$this->checkPermission('them')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền (403): Bạn không có quyền lập phiếu xuất kho tiêu hủy (CN022)!'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $maDeNghi = trim($_POST['maDeNghi'] ?? '');
        $soLuongThucXuat = filter_var($_POST['soLuongThucXuat'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($maDeNghi === '' || $soLuongThucXuat === false || $soLuongThucXuat <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Dữ liệu đề nghị hoặc số lượng không hợp lệ!'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $result = $this->model->lapPhieuXuatTieuHuy($maDeNghi, $soLuongThucXuat, $maNV);
        if (empty($result['success'])) {
            http_response_code(400);
        }
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit;
    }
}