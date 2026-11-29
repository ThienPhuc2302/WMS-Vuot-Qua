<?php
/**
 * =========================================================================
 * CONTROLLER: cPhieuXuatTP
 * Chức năng: Lập phiếu xuất thành phẩm
 * Use Case: UC 4.2 - Lập phiếu xuất thành phẩm
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cPhieuXuatTP {
    private $model;

    public function __construct() {
        // Tự động nạp Model qua PSR-4 Autoload
        $this->model = new mPhieuXuatTP();
    }

    /**
     * Kiểm tra quyền truy cập Nhân viên kho (RBAC)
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
        $allowed = ['VT03', 'NhanVienKho', 'Thủ kho', 'Nhân viên kho'];
        return in_array($maVaiTro, $allowed) || in_array($tenVaiTro, $allowed);
    }

    /**
     * Hiển thị giao diện chính Lập phiếu xuất thành phẩm
     */
    public function index() {
        if (!$this->checkPermission()) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $user = $_SESSION['user'] ?? null;
        $maNV = $user['maNV'] ?? '';
        $keyword = trim($_GET['keyword'] ?? '');
        $trangThaiFilter = trim($_GET['trangThai'] ?? 'CHO_XUAT');
        $maKhoFilter = trim($_GET['maKho'] ?? '');
        $openFormMode = (isset($_GET['mode']) && $_GET['mode'] === 'form');

        // Lấy danh sách Kho thành phẩm được phân công cho Nhân viên kho
        $danhSachKhoPhanCong = $this->model->getDanhSachKhoDuocPhanCong($maNV);

        // Lấy danh sách Lệnh điều phối xuất kho thuộc kho được phân công
        $danhSachLenh = $this->model->getDanhSachLenhDieuPhoi($keyword, $trangThaiFilter, $maKhoFilter, $maNV);

        // Đếm số lượng lệnh đang ở trạng thái "Chờ xuất" để hiển thị thống kê nhanh
        $allChoXuat = $this->model->getDanhSachLenhDieuPhoi('', 'CHO_XUAT', '', $maNV);
        $soLenhChoXuat = count($allChoXuat);

        // Xác định lệnh được chọn
        $selectedMaLenh = trim($_GET['lenh'] ?? '');
        $chiTietLenh = null;
        $errorMessage = null;

        if (!empty($selectedMaLenh)) {
            $chiTietLenh = $this->model->getChiTietLenhDieuPhoi($selectedMaLenh, $maNV);
            if (!$chiTietLenh) {
                $errorMessage = "Không tìm thấy lệnh điều phối xuất kho '{$selectedMaLenh}' trong hệ thống!";
            } elseif (!$chiTietLenh['isKhoDuocPhanCong']) {
                // Không cho Nhân viên kho thực hiện lệnh thuộc kho không được phân công (Mục 3.1)
                $errorMessage = "Cảnh báo phân quyền kho: Lệnh '{$selectedMaLenh}' thuộc '{$chiTietLenh['tenKho']}', không thuộc Kho thành phẩm được phân công cho bạn!";
                $chiTietLenh = null;
            }
        } elseif (!empty($danhSachLenh)) {
            // Mặc định chọn lệnh "Chờ xuất" đầu tiên trong danh sách
            foreach ($danhSachLenh as $item) {
                if (in_array($item['trangThai'], ['Chờ xuất', 'Chờ xuất kho'])) {
                    $selectedMaLenh = $item['maLenh'];
                    break;
                }
            }
            if (empty($selectedMaLenh)) {
                $selectedMaLenh = $danhSachLenh[0]['maLenh'];
            }
            $chiTietLenh = $this->model->getChiTietLenhDieuPhoi($selectedMaLenh, $maNV);
        }

        // Nhúng layout chuẩn ERP và View
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuXuatTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Lấy chi tiết một Lệnh điều phối xuất kho kèm kiểm tra tồn kho mới nhất
     */
    public function handleGetDetail() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission()) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi phân quyền (403): Chỉ Nhân viên kho mới được phép thực hiện chức năng này!'
            ]);
            exit();
        }

        $maLenh = trim($_GET['maLenh'] ?? $_POST['maLenh'] ?? '');
        if (empty($maLenh)) {
            echo json_encode(['success' => false, 'message' => 'Vui lòng chọn mã lệnh điều phối cần xem!']);
            exit();
        }

        $maNV = $_SESSION['user']['maNV'] ?? '';
        try {
            $chiTiet = $this->model->getChiTietLenhDieuPhoi($maLenh, $maNV);
            if (!$chiTiet) {
                echo json_encode(['success' => false, 'message' => "Không tìm thấy lệnh điều phối '{$maLenh}'!"]);
                exit();
            }

            if (!$chiTiet['isKhoDuocPhanCong']) {
                http_response_code(403);
                echo json_encode([
                    'success' => false,
                    'message' => "Từ chối truy cập: Lệnh '{$maLenh}' thuộc '{$chiTiet['tenKho']}', không thuộc Kho thành phẩm được phân công cho bạn!"
                ]);
                exit();
            }

            echo json_encode(['success' => true, 'data' => $chiTiet]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }

    /**
     * AJAX Action: Xác nhận xuất kho thành phẩm (Transaction toàn vẹn CSDL - Mục 3.4)
     */
    public function handleConfirmExport() {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Phương thức yêu cầu không hợp lệ!']);
            exit();
        }

        if (!$this->checkPermission()) {
            http_response_code(403);
            echo json_encode([
                'success'   => false,
                'errorCode' => 'FORBIDDEN_ROLE',
                'message'   => 'Lỗi phân quyền (403): Chỉ Nhân viên kho được phân công mới có quyền xác nhận xuất kho thành phẩm!'
            ]);
            exit();
        }

        $maNV = $_SESSION['user']['maNV'] ?? '';
        $tenNguoiXuat = $_SESSION['user']['hoTen'] ?? $maNV;
        $maLenh = trim($_POST['maLenh'] ?? '');
        $ghiChu = trim($_POST['ghiChu'] ?? '');

        // Nhận mảng số lượng thực xuất theo từng maChiTiet (lô – vị trí)
        $danhSachThucXuat = [];
        if (isset($_POST['soLuongThucXuat']) && is_array($_POST['soLuongThucXuat'])) {
            $danhSachThucXuat = $_POST['soLuongThucXuat'];
        } elseif (!empty($_POST['soLuongThucXuatJson'])) {
            $decoded = json_decode($_POST['soLuongThucXuatJson'], true);
            if (is_array($decoded)) {
                $danhSachThucXuat = $decoded;
            }
        }

        $result = $this->model->xacNhanXuatKho($maLenh, $maNV, $tenNguoiXuat, $danhSachThucXuat, $ghiChu);
        echo json_encode($result, JSON_UNESCAPED_UNICODE);
        exit();
    }

    /**
     * Alias chuẩn MVC cho handleConfirmExport
     */
    public function save() {
        $this->handleConfirmExport();
    }

    /**
     * AJAX Action: Lấy dữ liệu in Phiếu xuất kho thành phẩm khổ A4
     */
    public function handleGetPrintData() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission()) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Bạn không có quyền truy cập dữ liệu in phiếu xuất kho!']);
            exit();
        }

        $maLenh = trim($_GET['maLenh'] ?? $_POST['maLenh'] ?? '');
        if (empty($maLenh)) {
            echo json_encode(['success' => false, 'message' => 'Vui lòng cung cấp mã lệnh điều phối để in phiếu xuất kho!']);
            exit();
        }

        $maNV = $_SESSION['user']['maNV'] ?? '';
        try {
            $data = $this->model->getChiTietLenhDieuPhoi($maLenh, $maNV);
            if (!$data || !$data['isKhoDuocPhanCong']) {
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy dữ liệu phiếu xuất kho hoặc lệnh không thuộc kho phân công!']);
                exit();
            }
            echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit();
    }
}
