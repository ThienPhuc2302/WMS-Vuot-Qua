<?php
/**
 * =========================================================================
 * CONTROLLER: cXuLyChenhLech
 * Chức năng: Xử lý chênh lệch sau kiểm kê
 * Use Case: UC 5.3 - Xử lý chênh lệch sau kiểm kê
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: Pure MVC - 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cXuLyChenhLech {
    private $model;

    public function __construct() {
        $this->model = new mXuLyChenhLech();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN018)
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
        $cnPerm = $perms['CN018'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'save') {
            return !empty($cnPerm['them']) || !empty($cnPerm['sua']);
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
     * Điều phối trang chính Xử lý chênh lệch sau kiểm kê (GET index)
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            die("Lỗi phân quyền: Vai trò không có quyền truy cập chức năng Xử lý chênh lệch sau kiểm kê (CN018)!");
        }

        $loaiHang = $_GET['loai'] ?? 'NL';
        $loaiHang = strtoupper((string)$loaiHang) === 'TP' ? 'TP' : 'NL';

        $danhSachBienBan = $this->model->getDanhSachBienBanChenhLech($loaiHang);
        $maBBChon = trim((string)($_GET['mabb'] ?? ''));

        $currentBienBan = null;
        $danhSachLoChenhLech = [];
        $chiTietChenhLech = [];
        $thanhPhanBanKK = ['truongNhom' => null, 'thanhVien' => [], 'thuKho' => null];

        if ($maBBChon !== '') {
            $currentBienBan = $this->model->getBienBanTheoMa($maBBChon, $loaiHang);
            if ($currentBienBan) {
                $danhSachLoChenhLech = $this->model->getDanhSachLoChenhLech($maBBChon, $loaiHang);
                $maLoChon = trim((string)($_GET['malo'] ?? ''));
                $chiTietChenhLech = $this->model->getChiTietChenhLech($maBBChon, $loaiHang, $maLoChon);
                $thanhPhanBanKK = $this->model->getThanhPhanBanKiemKe(
                    $currentBienBan['maDotKiemKe'] ?? '',
                    $currentBienBan['maKho'] ?? ''
                );
            }
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vXuLyChenhLech.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Lưu biên bản xử lý chênh lệch và gửi Ban Giám đốc duyệt (UC 5.3)
     */
    public function luuXuLy() {
        header('Content-Type: application/json; charset=utf-8');
        $this->verifyPostAndCsrf();

        if (!$this->checkPermission('save')) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi phân quyền: Bạn không có quyền lập biên bản xử lý chênh lệch!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = trim((string)($_SESSION['user']['maNV'] ?? ''));
        if ($maNV === '') {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Phiên đăng nhập không hợp lệ (thiếu mã nhân viên)!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $loaiHang = strtoupper((string)($_POST['loaiHang'] ?? 'NL')) === 'TP' ? 'TP' : 'NL';
        $maBienBan = trim((string)($_POST['maBienBan'] ?? ''));
        $itemsJson = $_POST['items'] ?? '[]';
        $items = json_decode($itemsJson, true);

        if ($maBienBan === '' || !is_array($items) || empty($items)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Không có dữ liệu chênh lệch để lưu biên bản xử lý!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        foreach ($items as $item) {
            $nn = trim((string)($item['nguyenNhan'] ?? ''));
            $pa = trim((string)($item['phuongAn'] ?? ''));
            $gt = trim((string)($item['giaiTrinh'] ?? ''));
            if ($nn === '' || $pa === '' || $gt === '') {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Vui lòng chọn đầy đủ nguyên nhân, phương án xử lý và nhập giải trình cho từng dòng chênh lệch!'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
        }

        try {
            $result = $this->model->luuBienBanXuLyChenhLech($maBienBan, $loaiHang, $items, $maNV);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    public function handleSave() {
        $this->luuXuLy();
    }

    public function save() {
        $this->luuXuLy();
    }
}
