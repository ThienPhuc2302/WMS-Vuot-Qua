<?php
/**
 * =========================================================================
 * CONTROLLER: cDeNghiTieuHuy
 * Use Case: UC 4.4 - Xử lý hàng hư hỏng / tiêu hủy
 * Actor chính: Quản lý kho (Role: VT02 / QuanLyKho)
 * =========================================================================
 */
class cDeNghiTieuHuy {
    private $model;

    public function __construct() {
        // Tự động nạp Model qua PSR-4 Autoload
        $this->model = new mDeNghiTieuHuy();
    }

    /**
     * Kiểm tra quyền truy cập Quản lý kho ở phía Server (Mục 6.1: Chỉ Quản lý kho)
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
        $allowed = ['VT02', 'QuanLyKho', 'Quản lý kho'];
        return in_array($maVaiTro, $allowed, true) || in_array($tenVaiTro, $allowed, true);
    }

    /**
     * Hiển thị giao diện chính UC 4.4 - Xử lý hàng hư hỏng / tiêu hủy
     * Mặc định hiển thị tab 'TP' (Thành phẩm) theo Mục 3.1
     */
    public function index() {
        if (!$this->checkPermission()) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $rawTab = strtoupper(trim($_GET['tab'] ?? 'TP'));
        $activeTab = ($rawTab === 'NL') ? 'NL' : 'TP';
        $keyword = trim($_GET['keyword'] ?? '');
        $maKhoFilter = trim($_GET['maKho'] ?? '');
        $selectedMaTonKho = trim($_GET['tk'] ?? '');

        // Lấy danh sách kho tương ứng với tab để lọc
        $danhSachKho = $this->model->getDanhSachKhoTheoLoai($activeTab);

        // Lấy danh sách lô – vị trí đang tồn kho theo tab
        $danhSachTonKho = $this->model->getDanhSachTonKhoTheoTab($activeTab, $keyword, $maKhoFilter);

        // Lấy thông tin lô – vị trí đang chọn nếu người dùng bấm chọn
        $selectedItem = null;
        if (!empty($selectedMaTonKho)) {
            foreach ($danhSachTonKho as $item) {
                if ($item['maTonKho'] === $selectedMaTonKho) {
                    $selectedItem = $item;
                    break;
                }
            }
            if (!$selectedItem) {
                $selectedItem = $this->model->getChiTietTonKhoById($selectedMaTonKho);
            }
        }

        // Lấy danh sách các đề nghị tiêu hủy / biên bản xử lý hàng hỏng đã lập
        $danhSachDeNghi = $this->model->getDanhSachDeNghiDaLap($activeTab);

        // Nhúng layout chuẩn của nhóm và View
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDeNghiTieuHuy.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Lấy thông tin mới nhất của một dòng tồn kho (Lô – Vị trí) để điền vào form lập đề xuất
     */
    public function handleGetStockDetail() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission()) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Chỉ Quản lý kho mới có quyền lập đề xuất xử lý hàng hư hỏng!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maTonKho = trim($_GET['maTonKho'] ?? $_POST['maTonKho'] ?? '');
        if (empty($maTonKho)) {
            echo json_encode([
                'success' => false,
                'message' => 'Vui lòng chọn một lô hàng và vị trí cần xử lý!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $item = $this->model->getChiTietTonKhoById($maTonKho);
            if (!$item) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Không tìm thấy dữ liệu tồn kho tại lô – vị trí đã chọn!'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }

            echo json_encode(['success' => true, 'data' => $item], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn dữ liệu tồn kho!'], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Trình phê duyệt & Khóa hàng hư hỏng (Mục 3.5 -> 3.8)
     */
    public function handleSubmitProposal() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode([
                'success' => false,
                'message' => 'Phương thức yêu cầu không hợp lệ!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if (!$this->checkPermission()) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Chỉ Quản lý kho mới có quyền trình phê duyệt và khóa hàng hư hỏng!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $_SESSION['user']['maNV'] ?? '';
        $maTonKho = $_POST['maTonKho'] ?? '';
        $soLuongHong = $_POST['soLuongHong'] ?? '';
        $lyDo = $_POST['lyDo'] ?? '';
        $phuongAnXuLy = $_POST['phuongAnXuLy'] ?? '';
        $initialAvailable = $_POST['slKhaDungBanDau'] ?? null;
        $fileMinhChung = $_FILES['minhChung'] ?? null;

        $result = $this->model->trinhPheDuyetVaKhoaHang(
            $maTonKho,
            $soLuongHong,
            $lyDo,
            $phuongAnXuLy,
            $maNV,
            $fileMinhChung,
            $initialAvailable
        );

        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit();
    }

    /**
     * Alias chuẩn MVC cho handleSubmitProposal
     */
    public function save() {
        $this->handleSubmitProposal();
    }
}
