<?php
/**
 * =========================================================================
 * CONTROLLER: cPheDuyetXuatBoSung
 * Chức năng: Phê duyệt yêu cầu xuất bổ sung
 * Use Case: UC 4.3 - Phê duyệt yêu cầu xuất bổ sung
 * Phụ trách: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cPheDuyetXuatBoSung {
    private $model;

    public function __construct() {
        // Tự động nạp Model qua PSR-4 Autoload
        $this->model = new mPheDuyetXuatBoSung();
    }

    /**
     * Kiểm tra quyền truy cập Ban giám đốc (RBAC: VT07 / BanGiamDoc)
     */
    private function checkPermission() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV'])) {
            return false;
        }

        $maVaiTro = $user['maVaiTro'] ?? '';
        $tenVaiTro = $user['vaiTro'] ?? '';
        $allowed = ['VT06', 'BanGiamDoc', 'Ban giám đốc'];
        return in_array($maVaiTro, $allowed, true) || in_array($tenVaiTro, $allowed, true);
    }

    /**
     * Hiển thị giao diện chính Phê duyệt yêu cầu xuất bổ sung
     */
    public function index() {
        if (!$this->checkPermission()) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $trangThaiFilter = trim($_GET['trangThai'] ?? 'CHO_PHE_DUYET');
        $keyword = trim($_GET['keyword'] ?? '');

        $allowedLimits = [5, 10, 20, 50];
        $rawLimit = (int)($_GET['limit'] ?? 5);
        $limit = in_array($rawLimit, $allowedLimits, true) ? $rawLimit : 5;
        $currentPage = max(1, (int)($_GET['pg'] ?? 1));

        // Truy vấn trực tiếp danh sách yêu cầu xuất bổ sung từ CSDL & phân trang
        $allYeuCau = $this->model->getDanhSachYeuCauXuatBoSung($trangThaiFilter, $keyword);
        $totalRecords = count($allYeuCau);
        $totalPages = max(1, (int)ceil($totalRecords / $limit));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $limit;
        $danhSachYeuCau = array_slice($allYeuCau, $offset, $limit);
        $fromRecord = $totalRecords > 0 ? ($offset + 1) : 0;
        $toRecord = $totalRecords > 0 ? min($offset + count($danhSachYeuCau), $totalRecords) : 0;

        // Xác định yêu cầu đang được chọn để xem chi tiết
        $selectedMaBienBan = trim($_GET['yc'] ?? '');
        $chiTietYeuCau = null;
        $errorMessage = null;

        if (!empty($selectedMaBienBan)) {
            $chiTietYeuCau = $this->model->getChiTietYeuCau($selectedMaBienBan);
            if (!$chiTietYeuCau) {
                $errorMessage = "Không tìm thấy yêu cầu xuất bổ sung '{$selectedMaBienBan}' trong cơ sở dữ liệu!";
            }
        } elseif (!empty($danhSachYeuCau)) {
            $selectedMaBienBan = $danhSachYeuCau[0]['maBienBan'];
            $chiTietYeuCau = $this->model->getChiTietYeuCau($selectedMaBienBan);
        }

        // Nhúng layout chuẩn của nhóm và View
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPheDuyetXuatBoSung.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Lấy chi tiết một yêu cầu xuất bổ sung
     */
    public function handleGetDetail() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission()) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Chỉ Ban giám đốc mới được phép xem và phê duyệt yêu cầu xuất bổ sung!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maBienBan = trim($_GET['maBienBan'] ?? $_POST['maBienBan'] ?? '');
        if (empty($maBienBan)) {
            echo json_encode([
                'success' => false,
                'message' => 'Vui lòng chọn một yêu cầu xuất bổ sung cần xem!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $detail = $this->model->getChiTietYeuCau($maBienBan);
            if (!$detail) {
                echo json_encode([
                    'success' => false,
                    'message' => "Không tìm thấy yêu cầu xuất bổ sung '{$maBienBan}'!"
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }

            echo json_encode(['success' => true, 'data' => $detail], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Phê duyệt yêu cầu xuất bổ sung (Mục 8)
     */
    public function handleApprove() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Phương thức yêu cầu không hợp lệ!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if (!$this->checkPermission()) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Chỉ Ban giám đốc mới có quyền phê duyệt yêu cầu xuất bổ sung!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $_SESSION['user']['maNV'] ?? '';
        $tenNguoiPheDuyet = $_SESSION['user']['hoTen'] ?? $maNV;
        $maBienBan = trim($_POST['maBienBan'] ?? '');

        $result = $this->model->pheDuyetYeuCau($maBienBan, $maNV, $tenNguoiPheDuyet);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit();
    }

    /**
     * AJAX Action: Từ chối yêu cầu xuất bổ sung (Mục 9)
     */
    public function handleReject() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Phương thức yêu cầu không hợp lệ!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if (!$this->checkPermission()) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Chỉ Ban giám đốc mới có quyền từ chối yêu cầu xuất bổ sung!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $_SESSION['user']['maNV'] ?? '';
        $maBienBan = trim($_POST['maBienBan'] ?? '');
        $lyDoTuChoi = $_POST['lyDoTuChoi'] ?? '';

        $result = $this->model->tuChoiYeuCau($maBienBan, $lyDoTuChoi, $maNV);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit();
    }
}
