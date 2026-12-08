<?php
/**
 * =========================================================================
 * CONTROLLER: cDotKiemKe
 * Use Case: UC 4.5 - Ban hành kế hoạch đợt kiểm kê
 * Actor chính: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * =========================================================================
 */
class cDotKiemKe {
    private $model;

    public function __construct() {
        // Tự động nạp Model qua PSR-4 Autoload
        $this->model = new mDotKiemKe();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN025)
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
        $cnPerm = $perms['CN025'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'publish') {
            return !empty($cnPerm['them']) || !empty($cnPerm['duyet']);
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Hiển thị giao diện chính UC 4.5 - Ban hành kế hoạch đợt kiểm kê
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        // Lấy danh sách kho đang hoạt động (Kho NL & Kho TP)
        $danhSachKhoHoatDong = $this->model->getDanhSachKhoHoatDong();

        // Lấy danh sách tài khoản Nhóm kiểm kê khả dụng (VT05)
        $danhSachThanhVienKK = $this->model->getDanhSachThanhVienKiemKe();

        // Tạo mã đợt kiểm kê gợi ý ban đầu
        $firstKho = !empty($danhSachKhoHoatDong) ? $danhSachKhoHoatDong[0]['maKho'] : '';
        $maDotGoiY = $this->model->taoMaDotKiemKeDeXuat('THANG', $firstKho, date('Y-m-d'));

        // Đếm số đợt kiểm kê đã ban hành cho badge Tab
        $totalDotBanHanh = count($this->model->getDanhSachDotKiemKe());

        // Nhúng layout chuẩn của nhóm và View
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDotKiemKe.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Hiển thị trang riêng: Danh sách kế hoạch đợt kiểm kê đã ban hành
     */
    public function danhSach() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $allowedLimits = [10, 20, 50];
        $rawLimit = (int)($_GET['limit'] ?? 10);
        $limit = in_array($rawLimit, $allowedLimits, true) ? $rawLimit : 10;
        $currentPage = max(1, (int)($_GET['pg'] ?? 1));

        $allDotKiemKe = $this->model->getDanhSachDotKiemKe();
        $totalRecords = count($allDotKiemKe);
        $totalPages = max(1, (int)ceil($totalRecords / $limit));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }
        $offset = ($currentPage - 1) * $limit;
        $danhSachDotKiemKe = array_slice($allDotKiemKe, $offset, $limit);
        $fromRecord = $totalRecords > 0 ? ($offset + 1) : 0;
        $toRecord = $totalRecords > 0 ? min($offset + count($danhSachDotKiemKe), $totalRecords) : 0;

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDanhSachDotKiemKe.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Gợi ý mã đợt kiểm kê tự động theo quy tắc KK_YYYY_Qx hoặc KK_YYYYMM
     */
    public function handleGenerateCode() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền (403): Bạn không có quyền thực hiện chức năng này (CN025)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $quyTac = strtoupper(trim($_GET['quyTac'] ?? 'THANG'));
        $maKho = trim($_GET['maKho'] ?? '');
        $ngayBD = trim($_GET['ngayBatDau'] ?? date('Y-m-d'));

        $code = $this->model->taoMaDotKiemKeDeXuat($quyTac, $maKho, $ngayBD);
        echo json_encode(['success' => true, 'maDotKiemKe' => $code], JSON_UNESCAPED_UNICODE);
        exit();
    }

    /**
     * AJAX Action: Ban hành kế hoạch đợt kiểm kê (Mục 7 & 8)
     */
    public function handlePublish() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Phương thức yêu cầu không hợp lệ!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if (!$this->checkPermission('publish')) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Bạn không có quyền ban hành kế hoạch đợt kiểm kê (CN025)!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $_SESSION['user']['maNV'] ?? '';
        $maDot = $_POST['maDotKiemKe'] ?? '';
        $tenDot = $_POST['tenDotKiemKe'] ?? '';
        $maKho = $_POST['maKho'] ?? '';
        $ngayBatDau = $_POST['ngayBatDau'] ?? '';
        $ngayKetThuc = $_POST['ngayKetThuc'] ?? '';
        $soLuongThanhVien = $_POST['soLuongThanhVien'] ?? null;
        $phanCongRaw = $_POST['phanCong'] ?? '[]';
        $phanCongList = is_string($phanCongRaw) ? json_decode($phanCongRaw, true) : $phanCongRaw;
        if (!is_array($phanCongList)) {
            $phanCongList = [];
        }

        $result = $this->model->banHanhKeHoachKiemKe(
            $maDot,
            $tenDot,
            $maKho,
            $ngayBatDau,
            $ngayKetThuc,
            $phanCongList,
            $maNV,
            $soLuongThanhVien
        );

        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit();
    }

    /**
     * Alias chuẩn MVC cho handlePublish
     */
    public function save() {
        $this->handlePublish();
    }
}
