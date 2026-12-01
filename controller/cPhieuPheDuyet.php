<?php
/**
 * =========================================================================
 * CONTROLLER: cPhieuPheDuyet
 * Chức năng: Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Use Case: UC 5.4 - Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Phụ trách: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cPhieuPheDuyet {
    private $model;

    public function __construct() {
        // Tự động nhận mPhieuPheDuyet, không cần require!
        $this->model = new mPhieuPheDuyet();
    }

    public function index() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $action = trim((string)($_REQUEST['action'] ?? ''));
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($action, ['pheDuyetPhieu', 'tuChoiPhieu'], true)) {
            if ($action === 'pheDuyetPhieu') {
                $this->pheDuyetPhieu();
            } else {
                $this->tuChoiPhieu();
            }
            return;
        }

        $filters = [
            'loaiPhieu' => $_GET['loaiPhieu'] ?? 'ALL',
            'trangThai' => $_GET['trangThai'] ?? 'ALL',
            'keyword' => $_GET['keyword'] ?? ''
        ];

        $danhSachPhieu = [];
        $thongKe = [
            'tongHoSo' => 0,
            'dangChoDuyet' => 0,
            'bienBanChenhLech' => 0,
            'deNghiTieuHuy' => 0,
            'daDuyetTuChoi' => 0
        ];
        $errorMessage = '';

        try {
            $danhSachPhieu = $this->model->getDanhSachPhieu($filters);
            $thongKe = $this->model->getThongKePhieu();
        } catch (Throwable $e) {
            $errorMessage = $e->getMessage();
            $danhSachPhieu = [];
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuPheDuyet.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===

    public function pheDuyetPhieu() {
        if (ob_get_level() > 0) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');

        $csrf = (string)($_POST['csrf_token'] ?? '');
        if (!empty($_SESSION['csrf_token']) && !hash_equals($_SESSION['csrf_token'], $csrf)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Phiên làm việc không hợp lệ (CSRF token mismatch).'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $maHoSo = trim((string)($_POST['maHoSo'] ?? $_POST['maBienBan'] ?? $_POST['maDeNghi'] ?? ''));
        $loaiPhieu = trim((string)($_POST['loaiPhieu'] ?? ''));
        $nguoiDuyet = trim((string)($_SESSION['maNguoiDung'] ?? $_SESSION['username'] ?? $_SESSION['user_name'] ?? 'Ban giám đốc'));

        try {
            $result = $this->model->pheDuyetPhieu($maHoSo, $loaiPhieu, $nguoiDuyet);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function tuChoiPhieu() {
        if (ob_get_level() > 0) {
            ob_clean();
        }
        header('Content-Type: application/json; charset=utf-8');

        $csrf = (string)($_POST['csrf_token'] ?? '');
        if (!empty($_SESSION['csrf_token']) && !hash_equals($_SESSION['csrf_token'], $csrf)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Phiên làm việc không hợp lệ (CSRF token mismatch).'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $maHoSo = trim((string)($_POST['maHoSo'] ?? $_POST['maBienBan'] ?? $_POST['maDeNghi'] ?? ''));
        $loaiPhieu = trim((string)($_POST['loaiPhieu'] ?? ''));
        $lyDoTuChoi = trim((string)($_POST['lyDoTuChoi'] ?? ''));
        $nguoiDuyet = trim((string)($_SESSION['maNguoiDung'] ?? $_SESSION['username'] ?? $_SESSION['user_name'] ?? 'Ban giám đốc'));

        try {
            $result = $this->model->tuChoiPhieu($maHoSo, $lyDoTuChoi, $loaiPhieu, $nguoiDuyet);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}