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
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN014)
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
        $cnPerm = $perms['CN014'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Hiển thị giao diện chính Phê duyệt yêu cầu xuất bổ sung
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $trangThaiFilter = trim($_GET['trangThai'] ?? 'CHO_PHE_DUYET');
        $keyword = trim($_GET['keyword'] ?? '');

        $allowedLimits = [10, 20, 50];
        $rawLimit = (int)($_GET['limit'] ?? 10);
        $limit = in_array($rawLimit, $allowedLimits, true) ? $rawLimit : 10;
        $currentPage = max(1, (int)($_GET['pg'] ?? 1));

        // Truy vấn trực tiếp danh sách yêu cầu xuất bổ sung từ CSDL & phân trang
        $allAllYeuCau = $this->model->getDanhSachYeuCauXuatBoSung('ALL', $keyword);
        $countChoPheDuyet = 0;
        $countLichSu = 0;
        foreach ($allAllYeuCau as $ycItem) {
            if (!empty($ycItem['isChoPheDuyet'])) {
                $countChoPheDuyet++;
            } else {
                $countLichSu++;
            }
        }
        if ($trangThaiFilter === 'LICH_SU') {
            $allYeuCau = array_values(array_filter($allAllYeuCau, fn($r) => empty($r['isChoPheDuyet'])));
        } else {
            $allYeuCau = $this->model->getDanhSachYeuCauXuatBoSung($trangThaiFilter, $keyword);
        }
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

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Bạn không có quyền xem chi tiết yêu cầu xuất bổ sung (CN014)!'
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

        if (!$this->checkPermission('duyet')) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Bạn không có quyền phê duyệt yêu cầu xuất bổ sung (CN014)!'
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

        if (!$this->checkPermission('duyet')) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Bạn không có quyền từ chối yêu cầu xuất bổ sung (CN014)!'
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
