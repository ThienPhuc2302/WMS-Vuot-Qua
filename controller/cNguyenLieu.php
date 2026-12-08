<?php
/**
 * =========================================================================
 * CONTROLLER: cNguyenLieu
 * Chức năng: Điều phối nghiệp vụ Quản lý danh mục nguyên liệu
 * Use Case: UC 1.2 (CN002) - Quản lý danh mục nguyên liệu
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * =========================================================================
 */
class cNguyenLieu {
    private $model;

    private const VALID_STORAGE_TYPES = ['Kho khô', 'Kho mát', 'Kho lạnh'];

    public function __construct() {
        $this->model = new mNguyenLieu();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN002)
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
        $cnPerm = $perms['CN002'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'disable') {
            return !empty($cnPerm['sua']) || !empty($cnPerm['xoa']);
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Hiển thị giao diện chính Quản lý nguyên liệu (GET index)
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $danhSachNguyenLieu = $this->model->getAllNguyenLieu();
        $kpiStats           = $this->model->getKpiStats();
        $tonKhoTheoLoMap    = $this->model->getInventoryBreakdownMap();

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vNguyenLieu.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX Action: Lấy danh sách nguyên liệu mới nhất từ CSDL
     */
    public function handleGetMaterials() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền truy cập chức năng này (CN002)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $keyword     = trim($_GET['keyword'] ?? '');
            $loaiKho     = trim($_GET['loaiKhoBaoQuan'] ?? '');
            $trangThai   = trim($_GET['trangThai'] ?? '');
            $stockFilter = trim($_GET['stockFilter'] ?? '');

            $danhSachNguyenLieu = $this->model->getAllNguyenLieu($keyword, $loaiKho, $trangThai, $stockFilter);
            $kpiStats           = $this->model->getKpiStats();
            $tonKhoTheoLoMap    = $this->model->getInventoryBreakdownMap();

            echo json_encode([
                'success'      => true,
                'materials'    => $danhSachNguyenLieu,
                'kpis'         => $kpiStats,
                'inventoryMap' => $tonKhoTheoLoMap
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * Chuẩn hóa & kiểm tra dữ liệu đầu vào chung cho Create / Update
     */
    private function validateInput($isUpdate = false, $maNL = null) {
        $tenNL          = trim($_POST['tenNL'] ?? '');
        $donViTinh      = trim($_POST['donViTinh'] ?? '');
        $loaiKhoBaoQuan = trim($_POST['loaiKhoBaoQuan'] ?? '');
        $nhietDoRaw     = trim($_POST['nhietDoTieuChuan'] ?? '');
        $doAmRaw        = trim($_POST['doAmTieuChuan'] ?? '');
        $minRaw         = trim($_POST['dinhMucToiThieu'] ?? '');

        if ($tenNL === '') {
            throw new Exception("Tên nguyên liệu không được để trống!");
        }
        if ($this->model->checkTenNLExists($tenNL, $isUpdate ? $maNL : null)) {
            throw new Exception("Tên nguyên liệu '{$tenNL}' đã tồn tại trong danh mục!");
        }

        if (!$isUpdate && $donViTinh === '') {
            throw new Exception("Vui lòng chọn đơn vị tính cơ sở!");
        }

        if (!in_array($loaiKhoBaoQuan, self::VALID_STORAGE_TYPES, true)) {
            throw new Exception("Loại kho bảo quản không hợp lệ! Chỉ chấp nhận: Kho khô, Kho mát hoặc Kho lạnh.");
        }

        $nhietDo = null;
        if ($nhietDoRaw !== '') {
            if (!is_numeric($nhietDoRaw)) {
                throw new Exception("Nhiệt độ tiêu chuẩn phải là giá trị số!");
            }
            $nhietDo = round((float)$nhietDoRaw, 1);
            if ($nhietDo < -30 || $nhietDo > 60) {
                throw new Exception("Nhiệt độ tiêu chuẩn phải nằm trong khoảng -30°C đến 60°C!");
            }
        }

        $doAm = null;
        if ($doAmRaw !== '') {
            if (!is_numeric($doAmRaw)) {
                throw new Exception("Độ ẩm tiêu chuẩn phải là giá trị số!");
            }
            $doAm = round((float)$doAmRaw, 1);
            if ($doAm < 0 || $doAm > 100) {
                throw new Exception("Độ ẩm tiêu chuẩn phải nằm trong khoảng 0% đến 100%!");
            }
        }

        if ($minRaw === '' || !is_numeric($minRaw) || (float)$minRaw < 0) {
            throw new Exception("Định mức tồn tối thiểu phải là số lớn hơn hoặc bằng 0!");
        }

        return [
            'tenNL'            => $tenNL,
            'donViTinh'        => $donViTinh,
            'loaiKhoBaoQuan'   => $loaiKhoBaoQuan,
            'nhietDoTieuChuan' => $nhietDo,
            'doAmTieuChuan'    => $doAm,
            'dinhMucToiThieu'  => round((float)$minRaw, 2)
        ];
    }

    /**
     * AJAX Action: Thêm mới nguyên liệu
     */
    public function handleCreate() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('them')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền thêm mới nguyên liệu (CN002)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $data         = $this->validateInput(false);
            $data['maNL'] = $this->model->generateNextMaNL();

            $result = $this->model->insertNguyenLieu($data);
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'maNL'    => $data['maNL'],
                    'message' => "Thêm mới nguyên liệu '{$data['tenNL']}' ({$data['maNL']}) thành công!"
                ], JSON_UNESCAPED_UNICODE);
            } else {
                throw new Exception("Không thể thêm nguyên liệu vào cơ sở dữ liệu!");
            }
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Cập nhật thông tin nguyên liệu
     */
    public function handleUpdate() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('sua')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền cập nhật thông tin nguyên liệu (CN002)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $maNL = strtoupper(trim($_POST['maNL'] ?? ''));
            if ($maNL === '' || !$this->model->checkMaNLExists($maNL)) {
                throw new Exception("Nguyên liệu '{$maNL}' không tồn tại trong hệ thống!");
            }

            $data         = $this->validateInput(true, $maNL);
            $data['maNL'] = $maNL;

            $result = $this->model->updateNguyenLieu($data);
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'maNL'    => $maNL,
                    'message' => "Cập nhật thông tin nguyên liệu '{$data['tenNL']}' ({$maNL}) thành công!"
                ], JSON_UNESCAPED_UNICODE);
            } else {
                throw new Exception("Không thể cập nhật nguyên liệu trong cơ sở dữ liệu!");
            }
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Ngừng sử dụng nguyên liệu
     */
    public function handleDeactivate() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('disable')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền ngừng sử dụng nguyên liệu (CN002)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $maNL = strtoupper(trim($_POST['maNL'] ?? ''));
            if ($maNL === '') {
                throw new Exception("Mã nguyên liệu không hợp lệ!");
            }

            $this->model->deactivateNguyenLieu($maNL);

            echo json_encode([
                'success' => true,
                'message' => "Đã chuyển nguyên liệu '{$maNL}' sang trạng thái Ngừng sử dụng thành công!"
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * AJAX Action: Kích hoạt lại nguyên liệu
     */
    public function handleReactivate() {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('sua')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền kích hoạt lại nguyên liệu (CN002)!'], JSON_UNESCAPED_UNICODE);
            exit();
        }

        try {
            $maNL = strtoupper(trim($_POST['maNL'] ?? ''));
            if ($maNL === '') {
                throw new Exception("Mã nguyên liệu không hợp lệ!");
            }

            $this->model->reactivateNguyenLieu($maNL);

            echo json_encode([
                'success' => true,
                'message' => "Đã kích hoạt lại nguyên liệu '{$maNL}' sang trạng thái Hoạt động thành công!"
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit();
    }

    /**
     * Action: Xuất Excel danh mục nguyên liệu chuẩn doanh nghiệp theo bộ lọc hiện tại
     */
    public function handleExportExcel() {
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            exit('Bạn không có quyền xuất dữ liệu (CN002)!');
        }

        $keyword     = trim($_GET['keyword'] ?? '');
        $loaiKho     = trim($_GET['loaiKhoBaoQuan'] ?? 'ALL');
        $trangThai   = trim($_GET['trangThai'] ?? 'ALL');
        $stockFilter = trim($_GET['stockFilter'] ?? 'ALL');

        $rows     = $this->model->getAllNguyenLieu($keyword, $loaiKho, $trangThai, $stockFilter);
        $nguoiXuat = trim((string)($_SESSION['user']['hoTen'] ?? $_SESSION['user']['tenDangNhap'] ?? $_SESSION['user']['maNV'] ?? ''));
        $fileName  = 'DanhMucNguyenLieu_' . date('Ymd_His') . '.xls';

        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        echo "\xEF\xBB\xBF";
        echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        echo '<head><meta charset="UTF-8"><style>';
        echo 'body { font-family: Arial, sans-serif; font-size: 11pt; }';
        echo 'table { border-collapse: collapse; width: 100%; }';
        echo 'th, td { border: 1px solid #cbd5e1; padding: 6px 8px; vertical-align: middle; }';
        echo 'th { background-color: #e2e8f0; font-weight: bold; text-align: center; }';
        echo '.no-border td { border: none; padding: 2px 4px; }';
        echo '.num { text-align: right; mso-number-format:"\#\,\#\#0"; }';
        echo '.center { text-align: center; }';
        echo '</style></head><body>';

        echo '<table class="no-border">';
        echo '<tr><td colspan="9" style="font-weight:bold; font-size:12pt;">CÔNG TY CỔ PHẦN BÁNH QUY VƯỢT QUA</td></tr>';
        echo '<tr><td colspan="9">Nhà máy sản xuất bánh quy — Bộ phận Quản lý Kho vận</td></tr>';
        echo '<tr><td colspan="9" style="font-size:10pt; color:#475569;">Địa chỉ: KCN Tân Bình, TP. Hồ Chí Minh</td></tr>';
        echo '<tr><td colspan="9">&nbsp;</td></tr>';
        echo '<tr><td colspan="9" style="font-weight:bold; font-size:14pt; text-align:center;">DANH MỤC NGUYÊN LIỆU SẢN XUẤT</td></tr>';
        echo '<tr><td colspan="9" style="text-align:center; font-size:10pt; color:#334155;">'
           . 'Kho bảo quản: ' . htmlspecialchars($loaiKho === 'ALL' ? 'Tất cả' : $loaiKho)
           . ' | Trạng thái: ' . htmlspecialchars($trangThai === 'ALL' ? 'Tất cả' : $trangThai)
           . ' | Ngày xuất: ' . date('d/m/Y H:i')
           . '</td></tr>';
        echo '<tr><td colspan="9">&nbsp;</td></tr>';
        echo '</table>';

        echo '<table><thead><tr>';
        echo '<th style="width:45px;">STT</th>';
        echo '<th style="width:90px;">Mã NL</th>';
        echo '<th style="width:280px;">Tên nguyên liệu</th>';
        echo '<th style="width:115px;">Loại kho bảo quản</th>';
        echo '<th style="width:70px;">ĐVT</th>';
        echo '<th style="width:105px;">Nhiệt độ (°C)</th>';
        echo '<th style="width:100px;">Độ ẩm (%)</th>';
        echo '<th style="width:120px;">Định mức tối thiểu</th>';
        echo '<th style="width:120px;">Tồn kho hiện tại</th>';
        echo '<th style="width:125px;">Trạng thái</th>';
        echo '</tr></thead><tbody>';

        $stt = 1;
        foreach ($rows as $r) {
            $nhietDoStr = ($r['nhietDoTieuChuan'] !== null) ? number_format((float)$r['nhietDoTieuChuan'], 1, ',', '.') : '—';
            $doAmStr    = ($r['doAmTieuChuan'] !== null) ? number_format((float)$r['doAmTieuChuan'], 1, ',', '.') : '—';
            echo '<tr>';
            echo '<td class="center">' . $stt++ . '</td>';
            echo '<td class="center" style="font-weight:bold;">' . htmlspecialchars($r['maNL']) . '</td>';
            echo '<td>' . htmlspecialchars($r['tenNL']) . '</td>';
            echo '<td class="center">' . htmlspecialchars($r['loaiKhoBaoQuan']) . '</td>';
            echo '<td class="center">' . htmlspecialchars($r['donViTinh']) . '</td>';
            echo '<td class="center">' . $nhietDoStr . '</td>';
            echo '<td class="center">' . $doAmStr . '</td>';
            echo '<td class="num">' . (float)$r['dinhMucToiThieu'] . '</td>';
            echo '<td class="num" style="font-weight:bold;">' . (float)$r['soLuongTon'] . '</td>';
            echo '<td class="center">' . htmlspecialchars($r['trangThai']) . '</td>';
            echo '</tr>';
        }

        echo '<tr style="background:#f8fafc; font-weight:bold;">';
        echo '<td colspan="10">Tổng số nguyên liệu: ' . count($rows) . ' mặt hàng</td>';
        echo '</tr>';
        echo '</tbody></table>';

        echo '<table class="no-border" style="margin-top:16px;">';
        echo '<tr><td colspan="6"></td><td colspan="4" style="text-align:center; font-style:italic;">Ngày ' . date('d') . ' tháng ' . date('m') . ' năm ' . date('Y') . '</td></tr>';
        echo '<tr><td colspan="6"></td><td colspan="4" style="text-align:center; font-weight:bold;">Người lập biểu</td></tr>';
        echo '<tr><td colspan="6"></td><td colspan="4" style="text-align:center; font-size:10pt; font-style:italic;">(Ký, ghi rõ họ tên)</td></tr>';
        echo '<tr><td colspan="10" style="height:48px;"></td></tr>';
        echo '<tr><td colspan="6"></td><td colspan="4" style="text-align:center; font-weight:bold;">' . htmlspecialchars($nguoiXuat) . '</td></tr>';
        echo '</table>';

        echo '</body></html>';
        exit();
    }
}

