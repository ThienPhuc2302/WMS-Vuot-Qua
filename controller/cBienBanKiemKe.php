<?php
/**
 * =========================================================================
 * CONTROLLER: cBienBanKiemKe
 * Chức năng: Lập biên bản kiểm kê
 * Use Case: UC 5.2 - Lập biên bản kiểm kê
 * Phụ trách: Nhóm kiểm kê (Role: VT05 / KiemKe)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cBienBanKiemKe {
    private $model;

    public function __construct() {
        $this->model = new mBienBanKiemKe();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN016)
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
        $cnPerm = $perms['CN016'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'write') {
            return !empty($cnPerm['them']) || !empty($cnPerm['sua']);
        }
        return !empty($cnPerm[$requiredCap]);
    }

    private function getCurrentMaNV() {
        return trim((string)($_SESSION['user']['maNV'] ?? $_SESSION['user']['maNhanVien'] ?? ''));
    }

    private function assertTruongNhom($maDotKiemKe, $maNV) {
        if ($maNV === '') {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Lỗi phiên đăng nhập: Không xác định được mã nhân viên!'], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $vaiTroTrongNhom = $this->model->getVaiTroTrongDot($maDotKiemKe, $maNV);
        if ($vaiTroTrongNhom !== 'Trưởng nhóm') {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi phân quyền: Thành viên kiểm kê chỉ có quyền Xem và In biên bản. Chỉ Trưởng nhóm mới được nhập số liệu và chốt biên bản!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }
    }

    public function index() {
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            die("Lỗi phân quyền: Vai trò không có quyền truy cập chức năng Lập biên bản kiểm kê thực địa (CN016)!");
        }

        $loaiHang = $_GET['loai'] ?? 'NL';
        $loaiHang = strtoupper($loaiHang) === 'TP' ? 'TP' : 'NL';
        $maNV = $this->getCurrentMaNV();

        $danhSachDot = $this->model->getDanhSachDotTheoLoai($loaiHang, $maNV);
        $maDotChon = trim((string)($_GET['madot'] ?? ''));
        $maKhoChon = trim((string)($_GET['makho'] ?? ''));
        $currentDot = null;
        $kiemKeItems = [];
        $thanhPhanBanKK = ['truongNhom' => null, 'thanhVien' => [], 'thuKho' => null];

        if ($maDotChon !== '') {
            $currentDot = $this->model->getDotKiemKeTheoMa($maDotChon, $maNV, $maKhoChon, $loaiHang);
            if ($currentDot) {
                $maKho = trim((string)($currentDot['maKho'] ?? ''));
                if ($maKho === '') {
                    $khoList = $this->model->getDanhSachKhoTheoLoai($loaiHang);
                    $maKho = !empty($khoList) ? (string)$khoList[0]['maKho'] : '';
                }
                $maBienBan = $currentDot['maBienBan'] ?? '';
                $kiemKeItems = ($maKho !== '') ? $this->model->getDanhSachKiemKeTheoKho($maKho, $loaiHang, $maBienBan) : [];
                $thanhPhanBanKK = $this->model->getThanhPhanBanKiemKe($currentDot['maDotKiemKe'], $maKho);
            }
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vBienBanKiemKe.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    private function verifyCSRF() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Phương thức yêu cầu không hợp lệ!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $clientToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (empty($clientToken) || empty($sessionToken) || !hash_equals($sessionToken, $clientToken)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Lỗi bảo mật (CSRF Token không hợp lệ)! Vui lòng tải lại trang.'], JSON_UNESCAPED_UNICODE);
            exit();
        }
    }

    // Action xác nhận kiểm đếm từng lô riêng biệt (Nút màu xanh dương chữ trắng)
    public function xacNhanLo() {
        $this->verifyCSRF();
        if (!$this->checkPermission('write')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền nhập số liệu kiểm kê (CN016)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $this->getCurrentMaNV();
        $maDotKiemKe = $_POST['maDotKiemKe'] ?? '';
        $maKho = trim((string)($_POST['maKho'] ?? ''));
        $maLo = $_POST['maLo'] ?? '';
        $maViTri = $_POST['maViTri'] ?? '';
        $slTot = (float)($_POST['slTot'] ?? 0);
        $slHong = (float)($_POST['slHong'] ?? 0);
        $ghiChu = trim($_POST['ghiChu'] ?? '');

        if (empty($maDotKiemKe) || empty($maLo)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Thiếu thông tin mã đợt hoặc mã lô hàng!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $this->assertTruongNhom($maDotKiemKe, $maNV);

        try {
            $result = $this->model->xacNhanLoKiemKe($maDotKiemKe, $maLo, $maViTri, $slTot, $slHong, $ghiChu, $maNV, $maKho);
        } catch (Throwable $e) {
            http_response_code(400);
            $result = ['success' => false, 'message' => $e->getMessage()];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit();
    }

    // Action chốt hoàn tất toàn bộ biên bản kiểm kê cả kho
    public function hoanTat() {
        $this->verifyCSRF();
        if (!$this->checkPermission('write')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền hoàn tất biên bản kiểm kê (CN016)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $this->getCurrentMaNV();
        $maDotKiemKe = $_POST['maDotKiemKe'] ?? '';
        $maKho = trim((string)($_POST['maKho'] ?? ''));
        $itemsJson = $_POST['items'] ?? '';

        if (empty($maDotKiemKe)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Thiếu mã đợt kiểm kê!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $this->assertTruongNhom($maDotKiemKe, $maNV);

        try {
            if (!empty($itemsJson)) {
                $items = json_decode($itemsJson, true);
                if (is_array($items)) {
                    foreach ($items as $item) {
                        $slTot = ($item['slTot'] !== null && $item['slTot'] !== '') ? (float)$item['slTot'] : (float)($item['tonSoSach'] ?? 0);
                        $slHong = ($item['slHong'] !== null && $item['slHong'] !== '') ? (float)$item['slHong'] : 0;
                        $this->model->xacNhanLoKiemKe(
                            $maDotKiemKe,
                            $item['maLo'] ?? '',
                            $item['maViTri'] ?? '',
                            $slTot,
                            $slHong,
                            $item['tinhTrang'] ?? '',
                            $maNV,
                            $maKho
                        );
                    }
                }
            }
            $result = $this->model->hoanTatBienBanKiemKe($maDotKiemKe, $maNV, $maKho);
        } catch (Throwable $e) {
            http_response_code(400);
            $result = ['success' => false, 'message' => $e->getMessage()];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function handleSave() {
        $this->verifyCSRF();
        if (!$this->checkPermission('write')) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền lưu biên bản kiểm kê (CN016)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $this->getCurrentMaNV();
        $maDotKiemKe = $_POST['maDotKiemKe'] ?? '';
        $maKho = trim((string)($_POST['maKho'] ?? ''));
        $itemsJson = $_POST['items'] ?? '[]';
        $items = json_decode($itemsJson, true);

        if (empty($maDotKiemKe) || empty($items)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Không có mặt hàng nào để lập biên bản!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $this->assertTruongNhom($maDotKiemKe, $maNV);

        try {
            $result = $this->model->luuBienBanKiemKe($maDotKiemKe, $items, $maNV, $maKho);
        } catch (Throwable $e) {
            http_response_code(400);
            $result = ['success' => false, 'message' => $e->getMessage()];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit();
    }

    public function save() {
        $this->handleSave();
    }
}
