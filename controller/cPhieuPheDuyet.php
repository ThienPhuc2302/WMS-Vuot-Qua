<?php
/**
 * =========================================================================
 * CONTROLLER: cPhieuPheDuyet
 * Chức năng: Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Use Case: UC 5.4 - Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: Pure MVC - 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cPhieuPheDuyet {
    private $model;

    public function __construct() {
        $this->model = new mPhieuPheDuyet();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN024)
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
        $cnPerm = $perms['CN024'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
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
     * Điều phối trang chính Phê duyệt xử lý sau kiểm kê và tiêu hủy (GET index)
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            die("Lỗi phân quyền: Vai trò không có quyền truy cập chức năng Phê duyệt kiểm kê & tiêu hủy (CN024)!");
        }

        $filters = [
            'loaiPhieu' => $_GET['loaiPhieu'] ?? 'ALL',
            'trangThai' => $_GET['trangThai'] ?? 'ALL',
            'keyword'   => $_GET['keyword'] ?? ''
        ];

        $danhSachPhieu = $this->model->getDanhSachPhieu($filters);

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuPheDuyet.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Phê duyệt hồ sơ (UC 5.4)
     */
    public function pheDuyetPhieu() {
        header('Content-Type: application/json; charset=utf-8');
        $this->verifyPostAndCsrf();

        if (!$this->checkPermission('duyet')) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi phân quyền: Bạn không có quyền phê duyệt hồ sơ!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $nguoiDuyet = trim((string)($_SESSION['user']['maNV'] ?? ''));
        if ($nguoiDuyet === '') {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Phiên đăng nhập không hợp lệ (thiếu mã nhân viên)!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maHoSo = trim((string)($_POST['maHoSo'] ?? $_POST['maBienBan'] ?? $_POST['maDeNghi'] ?? ''));
        $loaiPhieu = trim((string)($_POST['loaiPhieu'] ?? ''));

        try {
            $result = $this->model->pheDuyetPhieu($maHoSo, $loaiPhieu, $nguoiDuyet);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Từ chối hồ sơ kèm lý do (UC 5.4)
     */
    public function tuChoiPhieu() {
        header('Content-Type: application/json; charset=utf-8');
        $this->verifyPostAndCsrf();

        if (!$this->checkPermission('duyet')) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi phân quyền: Bạn không có quyền từ chối hồ sơ!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $nguoiDuyet = trim((string)($_SESSION['user']['maNV'] ?? ''));
        if ($nguoiDuyet === '') {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Phiên đăng nhập không hợp lệ (thiếu mã nhân viên)!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maHoSo = trim((string)($_POST['maHoSo'] ?? $_POST['maBienBan'] ?? $_POST['maDeNghi'] ?? ''));
        $loaiPhieu = trim((string)($_POST['loaiPhieu'] ?? ''));
        $lyDoTuChoi = trim((string)($_POST['lyDoTuChoi'] ?? ''));

        try {
            $result = $this->model->tuChoiPhieu($maHoSo, $lyDoTuChoi, $loaiPhieu, $nguoiDuyet);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }
}
