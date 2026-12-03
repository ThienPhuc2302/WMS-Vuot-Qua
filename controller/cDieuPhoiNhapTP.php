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
     * Điều phối trang chính & xử lý action AJAX
     */
    public function index() {
        $action = $_GET['action'] ?? '';
        if ($action === 'save') {
            $this->save();
            return;
        }

        $dsPhieuChoDieuPhoi = $this->model->getDSPhieuChoDieuPhoi();
        $dsKhoHoatDong      = $this->model->getDSKhoTiepNhanHoatDong();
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

            // Kiểm tra CSRF Token
            $csrfPost = $_POST['csrf_token'] ?? '';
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
            $dsPhanBo      = json_decode($dsPhanBoRaw, true);

            if (!is_array($dsPhanBo)) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Dữ liệu phân bổ kho không đúng định dạng JSON.'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $nguoiDieuPhoi = $_SESSION['user']['maNV'] ?? '';
            $result = $this->model->luuDieuPhoiNhap(
                $maPhieuYeuCau,
                $dsPhanBo,
                $nguoiDieuPhoi,
                $lyDoGiaiTrinh
            );

            echo json_encode([
                'success'        => true,
                'message'        => 'Điều phối nhập thành phẩm thành công!',
                'dsMaLenh'       => $result['dsMaLenh'],
                'trangThaiPhieu' => $result['trangThaiPhieu']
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
