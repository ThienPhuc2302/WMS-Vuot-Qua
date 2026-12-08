<?php
/**
 * =========================================================================
 * CONTROLLER: cPhieuNhapNL
 * Chức năng: Lập phiếu nhập nguyên liệu
 * Use Case: UC 1.4 - Lập phiếu nhập nguyên liệu
 * Phụ trách: Nhân viên kho (Role: VT03)
 * =========================================================================
 */
class cPhieuNhapNL {
    private $model;

    public function __construct() {
        $this->model = new mPhieuNhapNL();
    }

    private function jsonResponse(array $payload, $statusCode = 200) {
        if ($statusCode !== 200) {
            http_response_code($statusCode);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN004)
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
        $cnPerm = $perms['CN004'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }
        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    private function requirePermissionJson(string $requiredCap = 'xem'): array {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại!'
            ], 401);
        }

        if (!$this->checkPermission($requiredCap)) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Lỗi phân quyền (403): Bạn không có quyền thực hiện thao tác này (CN004)!'
            ], 403);
        }

        return $user;
    }

    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $orders  = $this->model->getDanhSachLenhDieuPhoi();
        $shelves = $this->model->getViTriKhoKhaDung();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuNhapNL.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    public function handleSave() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Phương thức yêu cầu không hợp lệ!'
            ], 405);
        }

        $user = $this->requirePermissionJson('them');
        $maNV = $user['maNV'];

        $maLenh        = trim($_POST['maLenhDieuPhoi'] ?? '');
        $maChiTietLenh = trim($_POST['maChiTietLenh'] ?? '');

        // Hỗ trợ lưu đồng loạt nhiều lô (Batch 1 nút xác nhận)
        $rawBatch = $_POST['batchItems'] ?? '';
        if (!empty($rawBatch)) {
            $batchItems = is_string($rawBatch) ? json_decode($rawBatch, true) : $rawBatch;
            if (!is_array($batchItems) || empty($batchItems)) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Danh sách lô nhập nguyên liệu không hợp lệ!'
                ], 400);
            }
            try {
                $result = $this->model->luuPhieuNhapKhoBatch($maLenh, $batchItems, $maNV);
                $this->jsonResponse($result);
            } catch (Throwable $e) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 400);
            }
        }

        $rawSlThucNhap = $_POST['slThucNhap'] ?? null;
        $rawSlHong     = $_POST['slHongCachLy'] ?? '';
        $lyDoChenhLech = trim($_POST['lyDoChenhLech'] ?? '');
        $ghiChu        = trim($_POST['ghiChu'] ?? '');
        $phanBoKeRaw   = $_POST['phanBoKe'] ?? '[]';

        if ($rawSlThucNhap === null || trim((string)$rawSlThucNhap) === '') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Vui lòng nhập số lượng thực nhận!'
            ], 400);
        }
        if (!is_numeric($rawSlThucNhap)) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Số lượng thực nhận phải là giá trị số hợp lệ!'
            ], 400);
        }
        $slThucNhap = (float)$rawSlThucNhap;

        if (trim((string)$rawSlHong) !== '') {
            if (!is_numeric($rawSlHong)) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Số lượng hàng hỏng cách ly phải là giá trị số hợp lệ!'
                ], 400);
            }
            $slHongCachLy = (float)$rawSlHong;
        } else {
            $slHongCachLy = 0.0;
        }

        if (is_string($phanBoKeRaw)) {
            $phanBoKe = json_decode($phanBoKeRaw, true);
        } elseif (is_array($phanBoKeRaw)) {
            $phanBoKe = $phanBoKeRaw;
        } else {
            $phanBoKe = [];
        }

        if (!is_array($phanBoKe)) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Dữ liệu phân bổ vị trí kệ không hợp lệ!'
            ], 400);
        }

        if ($maLenh === '' && $maChiTietLenh === '') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Vui lòng chọn lệnh điều phối cần nhập kho!'
            ], 400);
        }

        try {
            $result = $this->model->luuPhieuNhapKho(
                $maLenh,
                $phanBoKe,
                $slThucNhap,
                $slHongCachLy,
                $lyDoChenhLech,
                $ghiChu,
                $maNV,
                $maChiTietLenh
            );
            $this->jsonResponse($result);
        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function getPrintData() {
        $this->requirePermissionJson('xem');

        $maPNK = trim($_GET['maPNK'] ?? '');
        try {
            $data = $this->model->getChiTietPhieuNhap($maPNK);
            if (!$data) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => "Không tìm thấy dữ liệu phiếu nhập kho nguyên liệu với mã: {$maPNK}"
                ], 404);
            }
            $this->jsonResponse([
                'success' => true,
                'data'    => $data
            ]);
        } catch (Exception $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function save() {
        $this->handleSave();
    }
}