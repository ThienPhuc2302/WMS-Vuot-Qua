<?php
/**
 * =========================================================================
 * CONTROLLER: cKho
 * Chức năng: Quản lý danh sách kho
 * Use Case: UC 5.1 - Quản lý danh sách kho
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cKho {
    private $model;

    public function __construct() {
        $this->model = new mKho();
    }

    public function index() {
        $danhSachKho = [];
        try {
            $danhSachKho = $this->model->getDanhSachKho();
        } catch (Exception $e) {
            error_log($e->getMessage());
            $danhSachKho = [];
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vKho.php';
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

    public function themKho() {
        $this->verifyCSRF();

        try {
            $result = $this->model->themKho($_POST);
        } catch (Exception $e) {
            error_log($e->getMessage());
            $msg = $e->getMessage();
            if (strpos($msg, 'Lỗi truy vấn') === 0) {
                $msg = 'Không thể lưu thông tin kho do lỗi hệ thống';
            }
            $result = ['success' => false, 'message' => $msg];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result);
        exit();
    }

    public function capNhatKho() {
        $this->verifyCSRF();

        try {
            $result = $this->model->capNhatKho($_POST);
        } catch (Exception $e) {
            error_log($e->getMessage());
            $msg = $e->getMessage();
            if (strpos($msg, 'Lỗi truy vấn') === 0) {
                $msg = 'Không thể cập nhật thông tin kho do lỗi hệ thống';
            }
            $result = ['success' => false, 'message' => $msg];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result);
        exit();
    }

    public function voHieuHoaKho() {
        $this->verifyCSRF();

        try {
            $maKho = $_POST['maKho'] ?? '';
            $result = $this->model->voHieuHoaKho($maKho);
        } catch (Exception $e) {
            error_log($e->getMessage());
            $msg = $e->getMessage();
            if (strpos($msg, 'Lỗi truy vấn') === 0) {
                $msg = 'Không thể vô hiệu hóa kho do lỗi hệ thống';
            }
            $result = ['success' => false, 'message' => $msg];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($result);
        exit();
    }
}