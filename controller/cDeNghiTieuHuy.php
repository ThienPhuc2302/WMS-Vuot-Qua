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
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN013)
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
        $cnPerm = $perms['CN013'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Hiển thị giao diện chính UC 4.4 - Xử lý hàng hư hỏng / tiêu hủy
     * Mặc định hiển thị tab 'TP' (Thành phẩm) theo Mục 3.1
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $rawTab = strtoupper(trim($_GET['tab'] ?? 'TP'));
        $activeTab = ($rawTab === 'NL') ? 'NL' : 'TP';
        $keyword = trim($_GET['keyword'] ?? '');
        $maKhoFilter = trim($_GET['maKho'] ?? '');

        $allowedLimits = [10, 20, 50];

        // Phân trang Bảng 1: Danh sách lô tồn kho
        $limitStock = (int)($_GET['limitStock'] ?? 10);
        if (!in_array($limitStock, $allowedLimits, true)) {
            $limitStock = 10;
        }
        $pgStock = max(1, (int)($_GET['pgStock'] ?? 1));

        // Bộ lọc & Phân trang Bảng 2: Lịch sử đề nghị tiêu hủy (lấy danh sách trạng thái trực tiếp từ CSDL)
        $danhSachTrangThai = $this->model->getDanhSachTrangThaiDeNghi($activeTab);
        $trangThaiHist = trim($_GET['trangThaiHist'] ?? '');
        if ($trangThaiHist !== '' && !in_array($trangThaiHist, $danhSachTrangThai, true)) {
            $trangThaiHist = '';
        }
        $kwHist = trim($_GET['kwHist'] ?? '');
        $limitHist = (int)($_GET['limitHist'] ?? 10);
        if (!in_array($limitHist, $allowedLimits, true)) {
            $limitHist = 10;
        }
        $pgHist = max(1, (int)($_GET['pgHist'] ?? 1));

        // Lấy danh sách kho tương ứng với tab để lọc
        $danhSachKho = $this->model->getDanhSachKhoTheoLoai($activeTab);

        // Đếm và lấy danh sách lô – vị trí đang tồn kho theo tab (LIMIT/OFFSET)
        $totalStock = $this->model->countDanhSachTonKhoTheoTab($activeTab, $keyword, $maKhoFilter);
        $totalPagesStock = max(1, (int)ceil($totalStock / $limitStock));
        if ($pgStock > $totalPagesStock) {
            $pgStock = $totalPagesStock;
        }
        $offsetStock = ($pgStock - 1) * $limitStock;
        $danhSachTonKho = $this->model->getDanhSachTonKhoTheoTab($activeTab, $keyword, $maKhoFilter, $limitStock, $offsetStock);
        $fromStock = $totalStock > 0 ? ($offsetStock + 1) : 0;
        $toStock = $totalStock > 0 ? min($offsetStock + count($danhSachTonKho), $totalStock) : 0;

        // Đếm và lấy lịch sử đề nghị tiêu hủy / biên bản xử lý hàng hỏng (LIMIT/OFFSET)
        $totalHist = $this->model->countDanhSachDeNghiDaLap($activeTab, $trangThaiHist, $kwHist);
        $totalPagesHist = max(1, (int)ceil($totalHist / $limitHist));
        if ($pgHist > $totalPagesHist) {
            $pgHist = $totalPagesHist;
        }
        $offsetHist = ($pgHist - 1) * $limitHist;
        $danhSachDeNghi = $this->model->getDanhSachDeNghiDaLap($activeTab, $trangThaiHist, $kwHist, $limitHist, $offsetHist);
        $fromHist = $totalHist > 0 ? ($offsetHist + 1) : 0;
        $toHist = $totalHist > 0 ? min($offsetHist + count($danhSachDeNghi), $totalHist) : 0;

        // Nhúng layout chuẩn của nhóm và View
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDeNghiTieuHuy.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Hiển thị trang riêng: Lập đề xuất xử lý hàng hư hỏng / tiêu hủy (UC 4.4)
     */
    public function create() {
        if (!$this->checkPermission('them')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $maTonKho = trim($_GET['tk'] ?? '');
        $rawTab = strtoupper(trim($_GET['tab'] ?? 'TP'));
        $activeTab = ($rawTab === 'NL') ? 'NL' : 'TP';
        $keyword = trim($_GET['keyword'] ?? '');
        $maKhoFilter = trim($_GET['maKho'] ?? '');
        $allowedLimits = [10, 20, 50];
        $pgStock = max(1, (int)($_GET['pgStock'] ?? 1));
        $rawLimitStock = (int)($_GET['limitStock'] ?? 10);
        $limitStock = in_array($rawLimitStock, $allowedLimits, true) ? $rawLimitStock : 10;
        $trangThaiHist = trim($_GET['trangThaiHist'] ?? '');
        $kwHist = trim($_GET['kwHist'] ?? '');
        $pgHist = max(1, (int)($_GET['pgHist'] ?? 1));
        $rawLimitHist = (int)($_GET['limitHist'] ?? 10);
        $limitHist = in_array($rawLimitHist, $allowedLimits, true) ? $rawLimitHist : 10;

        $backParams = ['page' => 'vDeNghiTieuHuy', 'tab' => $activeTab];
        if ($keyword !== '') $backParams['keyword'] = $keyword;
        if ($maKhoFilter !== '') $backParams['maKho'] = $maKhoFilter;
        if ($pgStock > 1) $backParams['pgStock'] = $pgStock;
        if ($limitStock !== 10) $backParams['limitStock'] = $limitStock;
        if ($trangThaiHist !== '') $backParams['trangThaiHist'] = $trangThaiHist;
        if ($kwHist !== '') $backParams['kwHist'] = $kwHist;
        if ($pgHist > 1) $backParams['pgHist'] = $pgHist;
        if ($limitHist !== 10) $backParams['limitHist'] = $limitHist;
        $backUrl = 'index.php?' . http_build_query($backParams);

        $selectedItem = null;
        $errorCreate = null;

        if ($maTonKho === '') {
            $errorCreate = 'Không xác định được lô hàng và vị trí cần lập đề xuất.';
        } else {
            try {
                $selectedItem = $this->model->getChiTietTonKhoById($maTonKho);
                if (!$selectedItem) {
                    $errorCreate = 'Không tìm thấy dữ liệu tồn kho tại lô – vị trí đã chọn.';
                } elseif ((float)$selectedItem['slKhaDung'] <= 0) {
                    $errorCreate = 'Lô hàng tại vị trí này hiện không còn số lượng khả dụng để lập đề xuất.';
                }
            } catch (Exception $e) {
                $errorCreate = $e->getMessage();
            }
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDeNghiTieuHuyLapDeXuat.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * Hiển thị trang riêng: Xem chi tiết & chỉnh sửa gửi lại Đề nghị tiêu hủy bị từ chối
     */
    public function edit() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $maDeNghi = trim($_GET['dn'] ?? '');
        $rawTab = strtoupper(trim($_GET['tab'] ?? 'TP'));
        $activeTab = ($rawTab === 'NL') ? 'NL' : 'TP';
        $keyword = trim($_GET['keyword'] ?? '');
        $maKhoFilter = trim($_GET['maKho'] ?? '');
        $allowedLimits = [10, 20, 50];
        $pgStock = max(1, (int)($_GET['pgStock'] ?? 1));
        $rawLimitStock = (int)($_GET['limitStock'] ?? 10);
        $limitStock = in_array($rawLimitStock, $allowedLimits, true) ? $rawLimitStock : 10;
        $trangThaiHist = trim($_GET['trangThaiHist'] ?? '');
        $kwHist = trim($_GET['kwHist'] ?? '');
        $pgHist = max(1, (int)($_GET['pgHist'] ?? 1));
        $rawLimitHist = (int)($_GET['limitHist'] ?? 10);
        $limitHist = in_array($rawLimitHist, $allowedLimits, true) ? $rawLimitHist : 10;

        $backParams = ['page' => 'vDeNghiTieuHuy', 'tab' => $activeTab];
        if ($keyword !== '') $backParams['keyword'] = $keyword;
        if ($maKhoFilter !== '') $backParams['maKho'] = $maKhoFilter;
        if ($pgStock > 1) $backParams['pgStock'] = $pgStock;
        if ($limitStock !== 10) $backParams['limitStock'] = $limitStock;
        if ($trangThaiHist !== '') $backParams['trangThaiHist'] = $trangThaiHist;
        if ($kwHist !== '') $backParams['kwHist'] = $kwHist;
        if ($pgHist > 1) $backParams['pgHist'] = $pgHist;
        if ($limitHist !== 10) $backParams['limitHist'] = $limitHist;
        $backUrl = 'index.php?' . http_build_query($backParams);

        $isEditMode = true;
        $proposalDetail = null;
        $selectedItem = null;
        $errorCreate = null;

        if ($maDeNghi === '') {
            $errorCreate = 'Không xác định được mã đề nghị tiêu hủy cần xem và chỉnh sửa.';
        } else {
            try {
                $proposalDetail = $this->model->getChiTietDeNghiById($maDeNghi);
                if (!$proposalDetail) {
                    $errorCreate = "Không tìm thấy đề nghị tiêu hủy '{$maDeNghi}' trong hệ thống.";
                } elseif (empty($proposalDetail['tonKho'])) {
                    $errorCreate = "Không tìm thấy thông tin tồn kho gắn với đề nghị '{$maDeNghi}'.";
                } else {
                    $selectedItem = $proposalDetail['tonKho'];
                    if (!empty($proposalDetail['loaiHang'])) {
                        $activeTab = ($proposalDetail['loaiHang'] === 'NL') ? 'NL' : 'TP';
                    }
                }
            } catch (Exception $e) {
                $errorCreate = $e->getMessage();
            }
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDeNghiTieuHuyLapDeXuat.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Lấy thông tin mới nhất của một dòng tồn kho (Lô – Vị trí) để điền vào form lập đề xuất
     */
    public function handleGetStockDetail() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Bạn không có quyền xem thông tin tồn kho xử lý hàng hư hỏng (CN013)!'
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
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Lỗi truy vấn dữ liệu tồn kho: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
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

        if (!$this->checkPermission('them')) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Bạn không có quyền trình phê duyệt và khóa hàng hư hỏng (CN013)!'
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
     * AJAX Action: Cập nhật, khóa lại tồn kho và trình duyệt lại Đề nghị tiêu hủy bị từ chối
     */
    public function handleResubmitProposal() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode([
                'success' => false,
                'message' => 'Phương thức yêu cầu không hợp lệ!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        if (!$this->checkPermission('sua')) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Bạn không có quyền chỉnh sửa và gửi lại đề nghị xử lý hàng hư hỏng (CN013)!'
            ], JSON_UNESCAPED_UNICODE);
            exit();
        }

        $maNV = $_SESSION['user']['maNV'] ?? '';
        $maDeNghi = $_POST['maDeNghi'] ?? '';
        $soLuongHong = $_POST['soLuongHong'] ?? '';
        $lyDo = $_POST['lyDo'] ?? '';
        $phuongAnXuLy = $_POST['phuongAnXuLy'] ?? '';
        $initialAvailable = $_POST['slKhaDungBanDau'] ?? null;
        $fileMinhChung = $_FILES['minhChung'] ?? null;

        $result = $this->model->capNhatVaTrinhLaiDeNghi(
            $maDeNghi,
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

    /**
     * Truy xuất file minh chứng an toàn (ngăn truy cập file tùy ý ngoài thư mục minh chứng)
     */
    public function viewMinhChung() {
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            exit('Không có quyền truy cập file minh chứng.');
        }

        $fileName = trim((string)($_GET['file'] ?? ''));
        $filePath = $this->model->resolveMinhChungPath($fileName);
        if ($filePath === null) {
            http_response_code(404);
            exit('Không tìm thấy file minh chứng.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($filePath) ?: 'application/octet-stream';
        $safeBase = basename($filePath);

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($filePath));
        header('Content-Disposition: inline; filename="' . $safeBase . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($filePath);
        exit();
    }
}
