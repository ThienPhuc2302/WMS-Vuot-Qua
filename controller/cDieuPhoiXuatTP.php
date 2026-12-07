<?php
/**
 * =========================================================================
 * CONTROLLER: cDieuPhoiXuatTP
 * Use Case: UC 4.1 - Điều phối xuất thành phẩm (FEFO)
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * =========================================================================
 */
class cDieuPhoiXuatTP {
    private $model;

    public function __construct() {
        // Tự động nạp Model qua PSR-4 Autoload
        $this->model = new mDieuPhoiXuatTP();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN012)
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
        $cnPerm = $perms['CN012'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'dispatch') {
            return !empty($cnPerm['them']) || !empty($cnPerm['duyet']);
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Hiển thị giao diện danh sách Phiếu yêu cầu xuất thành phẩm (Có phân trang server-side)
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $keyword = trim($_GET['keyword'] ?? '');
        $trangThaiFilter = trim($_GET['trangThai'] ?? 'Chờ điều phối');
        if ($trangThaiFilter === '') {
            $trangThaiFilter = 'Chờ điều phối';
        }

        $countChoDieuPhoi = $this->model->countDanhSachPhieuYeuCau($keyword, 'Chờ điều phối');
        $danhSachLenhDaBanHanh = $this->model->getDanhSachLenhDieuPhoiDaBanHanh();
        $countDaDieuPhoi = count($danhSachLenhDaBanHanh);

        $allowedLimits = [10, 20, 50];
        $limit = (int)($_GET['limit'] ?? 10);
        if (!in_array($limit, $allowedLimits, true)) {
            $limit = 10;
        }

        $currentPage = max(1, (int)($_GET['pg'] ?? 1));

        // Đếm tổng số phiếu theo bộ lọc hiện tại
        $totalRecords = $this->model->countDanhSachPhieuYeuCau($keyword, $trangThaiFilter);
        $totalPages = max(1, (int)ceil($totalRecords / $limit));

        // Bảo đảm không rơi vào trang rỗng nếu dữ liệu thay đổi
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }

        $offset = ($currentPage - 1) * $limit;

        // Lấy danh sách phiếu yêu cầu xuất TP theo LIMIT / OFFSET
        $danhSachPhieu = $this->model->getDanhSachPhieuYeuCau($keyword, $trangThaiFilter, $limit, $offset);

        $fromRecord = $totalRecords > 0 ? ($offset + 1) : 0;
        $toRecord = $totalRecords > 0 ? min($offset + count($danhSachPhieu), $totalRecords) : 0;

        // Nhúng layout chuẩn ERP và View danh sách
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDieuPhoiXuatTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Hiển thị trang riêng: Chi tiết phân bổ lô thành phẩm xuất kho (FEFO)
     */
    public function detail() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $selectedPYCId = trim($_GET['pyc'] ?? '');
        $keyword = trim($_GET['keyword'] ?? '');
        $trangThaiFilter = trim($_GET['trangThai'] ?? 'Chờ điều phối');
        if ($trangThaiFilter === '') {
            $trangThaiFilter = 'Chờ điều phối';
        }

        $countChoDieuPhoi = $this->model->countDanhSachPhieuYeuCau($keyword, 'Chờ điều phối');
        $danhSachLenhDaBanHanh = $this->model->getDanhSachLenhDieuPhoiDaBanHanh();
        $countDaDieuPhoi = count($danhSachLenhDaBanHanh);

        $allowedLimits = [10, 20, 50];
        $limit = (int)($_GET['limit'] ?? 10);
        if (!in_array($limit, $allowedLimits, true)) {
            $limit = 10;
        }
        $currentPage = max(1, (int)($_GET['pg'] ?? 1));

        // Tạo URL quay lại danh sách giữ nguyên trang, tìm kiếm và bộ lọc
        $backParams = ['page' => 'vDieuPhoiXuatTP'];
        if ($keyword !== '') {
            $backParams['keyword'] = $keyword;
        }
        if ($trangThaiFilter !== '') {
            $backParams['trangThai'] = $trangThaiFilter;
        }
        if ($currentPage > 1) {
            $backParams['pg'] = $currentPage;
        }
        if ($limit !== 10) {
            $backParams['limit'] = $limit;
        }
        $backUrl = 'index.php?' . http_build_query($backParams);

        $fefoData = null;
        $errorFefo = null;
        if (!empty($selectedPYCId)) {
            try {
                $fefoData = $this->model->tinhToanPhanBoFEFO($selectedPYCId);
            } catch (Exception $e) {
                $errorFefo = $e->getMessage();
            }
        } else {
            $errorFefo = 'Không xác định được mã phiếu yêu cầu cần điều phối.';
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDieuPhoiXuatTPChiTiet.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Lấy chi tiết phân bổ FEFO của 1 phiếu yêu cầu khi người dùng click chọn
     */
    public function handleGetDetails() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền thực hiện chức năng này (CN012)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maPYC = trim($_GET['maPhieuYeuCau'] ?? $_POST['maPhieuYeuCau'] ?? '');
        if (empty($maPYC)) {
            echo json_encode(['success' => false, 'message' => 'Mã phiếu yêu cầu không được để trống!']);
            exit();
        }

        try {
            $fefoData = $this->model->tinhToanPhanBoFEFO($maPYC);
            echo json_encode(['success' => true, 'data' => $fefoData]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }

    /**
     * AJAX Action: Xác nhận lưu Lệnh điều phối xuất kho (FEFO)
     */
    public function handleConfirmDispatch() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Phương thức yêu cầu không hợp lệ!']);
            exit();
        }

        if (!$this->checkPermission('dispatch')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền xác nhận điều phối xuất kho thành phẩm (CN012)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $_SESSION['user']['maNV'] ?? '';
        $maPYC = trim($_POST['maPhieuYeuCau'] ?? '');
        $ghiChu = trim($_POST['ghiChu'] ?? '');

        if (empty($maPYC)) {
            echo json_encode(['success' => false, 'message' => 'Vui lòng chọn phiếu yêu cầu cần điều phối!']);
            exit();
        }

        // Gọi Model thực thi Transaction
        $result = $this->model->xacNhanDieuPhoi($maPYC, $maNV, $ghiChu);
        echo json_encode($result);
        exit();
    }

    /**
     * AJAX Action: Lấy dữ liệu để render bản in A4 cho Lệnh điều phối
     */
    public function handleGetPrintData() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền truy cập dữ liệu in lệnh điều phối (CN012)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maLenh = trim($_GET['maLenh'] ?? $_POST['maLenh'] ?? '');
        $maPYC = trim($_GET['maPhieuYeuCau'] ?? $_POST['maPhieuYeuCau'] ?? '');

        try {
            if (!empty($maLenh)) {
                $lenh = $this->model->getThongTinInLenhDieuPhoi($maLenh);
                if (!$lenh) {
                    echo json_encode(['success' => false, 'message' => 'Không tìm thấy dữ liệu lệnh điều phối: ' . htmlspecialchars($maLenh)]);
                    exit();
                }
                echo json_encode(['success' => true, 'type' => 'saved', 'data' => $lenh]);
                exit();
            }

            if (!empty($maPYC)) {
                $fefo = $this->model->tinhToanPhanBoFEFO($maPYC);
                echo json_encode(['success' => true, 'type' => 'preview', 'data' => $fefo]);
                exit();
            }

            echo json_encode(['success' => false, 'message' => 'Vui lòng cung cấp mã lệnh hoặc mã phiếu yêu cầu để in!']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
}
