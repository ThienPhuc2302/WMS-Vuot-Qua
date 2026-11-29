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
     * Kiểm tra quyền truy cập Ban giám đốc ở phía Server (RBAC: VT07 / BanGiamDoc)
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
        $allowed = ['VT06', 'VT07', 'BanGiamDoc', 'Ban giám đốc'];
        return in_array($maVaiTro, $allowed, true) || in_array($tenVaiTro, $allowed, true);
    }

    /**
     * Hiển thị giao diện chính UC 4.5 - Ban hành kế hoạch đợt kiểm kê
     */
    public function index() {
        if (!$this->checkPermission()) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        // Lấy danh sách kho đang hoạt động (Kho NL & Kho TP)
        $danhSachKhoHoatDong = $this->model->getDanhSachKhoHoatDong();

        // Lấy danh sách tài khoản Nhóm kiểm kê khả dụng (VT05)
        $danhSachThanhVienKK = $this->model->getDanhSachThanhVienKiemKe();

        // Lấy danh sách đợt kiểm kê đã ban hành từ CSDL
        $danhSachDotKiemKe = $this->model->getDanhSachDotKiemKe();

        // Tạo mã đợt kiểm kê gợi ý ban đầu
        $firstKho = !empty($danhSachKhoHoatDong) ? $danhSachKhoHoatDong[0]['maKho'] : '';
        $maDotGoiY = $this->model->taoMaDotKiemKeDeXuat('THANG', $firstKho, date('Y-m-d'));

        // Kiểm tra xem người dùng có đang xem snapshot của 1 đợt cụ thể không
        $selectedMaDot = trim($_GET['dot'] ?? '');
        $chiTietDot = null;
        if (!empty($selectedMaDot)) {
            $chiTietDot = $this->model->getChiTietSnapshotDotKiemKe($selectedMaDot);
        } elseif (!empty($danhSachDotKiemKe)) {
            $selectedMaDot = $danhSachDotKiemKe[0]['maDotKiemKe'];
            $chiTietDot = $this->model->getChiTietSnapshotDotKiemKe($selectedMaDot);
        }

        // Nhúng layout chuẩn của nhóm và View
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDotKiemKe.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Gợi ý mã đợt kiểm kê tự động theo quy tắc KK_YYYY_Qx hoặc KK_YYYYMM
     */
    public function handleGenerateCode() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền (403): Chỉ Ban giám đốc mới có quyền thực hiện!'], JSON_UNESCAPED_UNICODE);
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

        if (!$this->checkPermission()) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Chỉ Ban giám đốc mới có quyền ban hành kế hoạch đợt kiểm kê!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $_SESSION['user']['maNV'] ?? '';
        $maDot = $_POST['maDotKiemKe'] ?? '';
        $tenDot = $_POST['tenDotKiemKe'] ?? '';
        $maKho = $_POST['maKho'] ?? '';
        $ngayBatDau = $_POST['ngayBatDau'] ?? '';
        $ngayKetThuc = $_POST['ngayKetThuc'] ?? '';
        $maTaiKhoan = $_POST['maTaiKhoan'] ?? '';

        $result = $this->model->banHanhKeHoachKiemKe(
            $maDot,
            $tenDot,
            $maKho,
            $ngayBatDau,
            $ngayKetThuc,
            $maTaiKhoan,
            $maNV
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
