<?php
/**
 * =========================================================================
 * CONTROLLER: cPhieuNhapTP
 * Chức năng: Lập phiếu nhập thành phẩm (Hỗ trợ phân bổ đa kệ)
 * Use Case: UC 3.2 - Lập phiếu nhập thành phẩm
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * =========================================================================
 */
class cPhieuNhapTP {
    private $model;

    public function __construct() {
        $this->model = new mPhieuNhapTP();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN019)
     */
    private function checkPermission(string $requiredCap = 'xem'): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            return false;
        }
        $perms = $_SESSION['permissions'] ?? PermissionHelper::getRolePermissions($user['maVaiTro']);
        $cnPerm = $perms['CN019'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }
        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $orders = $this->model->getDanhSachLenhDieuPhoi();
        $shelves = $this->model->getViTriKhoKhaDung();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuNhapTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Tiếp nhận và xử lý lưu Phiếu Nhập Kho thành phẩm (Hỗ trợ danh sách đa kệ phanBoKe)
     */
    public function handleSave() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Phương thức yêu cầu không hợp lệ!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'], JSON_UNESCAPED_UNICODE);
            exit();
        }
        if (!$this->checkPermission('them')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền (403): Bạn không có quyền lập phiếu nhập thành phẩm (CN019)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $user['maNV'];
        $maLenh = trim($_POST['maLenhDieuPhoi'] ?? '');
        $maChiTietLenh = trim($_POST['maChiTietLenh'] ?? '');

        // Hỗ trợ lưu đồng loạt nhiều lô (Batch 1 nút xác nhận)
        $rawBatch = $_POST['batchItems'] ?? '';
        if (!empty($rawBatch)) {
            $batchItems = is_string($rawBatch) ? json_decode($rawBatch, true) : $rawBatch;
            if (!is_array($batchItems) || empty($batchItems)) {
                echo json_encode(['success' => false, 'message' => 'Danh sách lô nhập kho không hợp lệ!'], JSON_UNESCAPED_UNICODE);
                exit();
            }
            try {
                $result = $this->model->luuPhieuNhapKhoBatch($maLenh, $batchItems, $maNV);
                echo json_encode($result, JSON_UNESCAPED_UNICODE);
            } catch (Throwable $e) {
                echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
            }
            exit();
        }

        $ghiChu = trim($_POST['ghiChu'] ?? '');
        $slThucNhap = (isset($_POST['slThucNhap']) && $_POST['slThucNhap'] !== '') ? (float)$_POST['slThucNhap'] : null;
        $lyDoChenhLech = trim($_POST['lyDoChenhLech'] ?? '');

        // Tiếp nhận danh sách phân bổ đa kệ (JSON)
        $phanBoKe = [];
        $rawPhanBo = $_POST['phanBoKe'] ?? '';
        if (!empty($rawPhanBo)) {
            $decoded = json_decode($rawPhanBo, true);
            if (is_array($decoded)) {
                $phanBoKe = $decoded;
            }
        } elseif (!empty($_POST['maViTri']) && $slThucNhap !== null) {
            // Tương thích ngược nếu request chỉ gửi 1 vị trí đơn lẻ
            $phanBoKe = [[
                'maViTri'     => trim($_POST['maViTri']),
                'soLuongNhap' => $slThucNhap
            ]];
        }

        if (empty($maLenh) && empty($maChiTietLenh)) {
            echo json_encode(['success' => false, 'message' => 'Vui lòng chọn lệnh điều phối cần nhập kho!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if ($slThucNhap === null || $slThucNhap <= 0) {
            echo json_encode(['success' => false, 'message' => 'Số lượng thực nhận phải là số lớn hơn 0!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if (empty($phanBoKe)) {
            echo json_encode(['success' => false, 'message' => 'Vui lòng chọn ít nhất 1 vị trí kệ lưu kho và nhập số lượng phân bổ!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $result = $this->model->luuPhieuNhapKho($maLenh, $phanBoKe, $maNV, $ghiChu, $slThucNhap, $lyDoChenhLech, $maChiTietLenh);
            echo json_encode($result, JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * Lấy chi tiết phiếu nhập phục vụ xem/in phiếu
     */
    public function getPrintData() {
        header('Content-Type: application/json; charset=utf-8');

        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền (403): Bạn không có quyền truy cập dữ liệu phiếu nhập kho (CN019)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maPNK = trim($_GET['maPNK'] ?? '');
        try {
            $data = $this->model->getChiTietPhieuNhap($maPNK);
            if (!$data) {
                echo json_encode(['success' => false, 'message' => "Không tìm thấy dữ liệu phiếu nhập kho với mã: {$maPNK}"], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
            }
        } catch (Throwable $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    public function save() {
        $this->handleSave();
    }
}
