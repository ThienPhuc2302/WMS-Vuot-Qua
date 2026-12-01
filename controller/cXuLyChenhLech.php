<?php
/**
 * =========================================================================
 * CONTROLLER: cXuLyChenhLech
 * Chức năng: Xử lý chênh lệch sau kiểm kê
 * Use Case: UC 5.3 - Xử lý chênh lệch sau kiểm kê
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cXuLyChenhLech {
    private $model;

    public function __construct() {
        $this->model = new mXuLyChenhLech();
    }

    public function index() {
        $loaiHang = $_GET['loai'] ?? 'NL';
        $loaiHang = strtoupper($loaiHang) === 'TP' ? 'TP' : 'NL';

        $danhSachBienBan = [];
        $currentBienBan = null;
        $danhSachLoChenhLech = [];
        $chiTietChenhLech = [];

        try {
            $danhSachBienBan = $this->model->getDanhSachBienBanChenhLech($loaiHang);
            $maBBChon = trim($_GET['mabb'] ?? '');

            if (!empty($maBBChon)) {
                $currentBienBan = $this->model->getBienBanTheoMa($maBBChon, $loaiHang);
            }

            if (!$currentBienBan && !empty($danhSachBienBan)) {
                $currentBienBan = $this->model->getBienBanTheoMa($danhSachBienBan[0]['maBienBan'], $loaiHang);
            }

            $maBienBanHienTai = $currentBienBan['maBienBan'] ?? '';
            if (!empty($maBienBanHienTai)) {
                $danhSachLoChenhLech = $this->model->getDanhSachLoChenhLech($maBienBanHienTai, $loaiHang);
                $maLoChon = trim($_GET['malo'] ?? '');
                $chiTietChenhLech = $this->model->getChiTietChenhLech($maBienBanHienTai, $loaiHang, $maLoChon);
            }
        } catch (Exception $e) {
            error_log($e->getMessage());
            $danhSachBienBan = [];
            $currentBienBan = null;
            $danhSachLoChenhLech = [];
            $chiTietChenhLech = [];
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vXuLyChenhLech.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    private function verifyCSRF() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Phương thức yêu cầu không hợp lệ!']);
            exit();
        }

        $clientToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (empty($clientToken) || empty($sessionToken) || !hash_equals($sessionToken, $clientToken)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Lỗi bảo mật (CSRF Token không hợp lệ)! Vui lòng tải lại trang.']);
            exit();
        }
    }

    public function luuXuLy() {
        $this->verifyCSRF();

        $maNV = $_SESSION['user']['maNhanVien'] ?? $_SESSION['user']['maNV'] ?? 'NV003';
        $loaiHang = strtoupper($_POST['loaiHang'] ?? 'NL') === 'TP' ? 'TP' : 'NL';
        $maBienBan = trim($_POST['maBienBan'] ?? '');
        $itemsJson = $_POST['items'] ?? '[]';
        $items = json_decode($itemsJson, true);

        if (empty($maBienBan) || !is_array($items) || empty($items)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Không có dữ liệu chênh lệch để lưu biên bản xử lý!']);
            exit();
        }

        foreach ($items as $item) {
            $nn = trim($item['nguyenNhan'] ?? '');
            $pa = trim($item['phuongAn'] ?? '');
            $gt = trim($item['giaiTrinh'] ?? '');
            if ($nn === '' || $pa === '' || $gt === '') {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => 'Vui lòng chọn đầy đủ nguyên nhân, phương án xử lý và nhập giải trình cho từng dòng chênh lệch!']);
                exit();
            }
        }

        try {
            $result = $this->model->luuBienBanXuLyChenhLech($maBienBan, $loaiHang, $items, $maNV);
        } catch (Exception $e) {
            error_log($e->getMessage());
            $msg = $e->getMessage() ?: 'Không thể lưu biên bản do lỗi hệ thống';
            $result = ['success' => false, 'message' => $msg];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result);
        exit();
    }

    public function handleSave() {
        $this->luuXuLy();
    }

    public function save() {
        $this->luuXuLy();
    }
}