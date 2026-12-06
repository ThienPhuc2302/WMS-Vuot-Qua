<?php
/** Controller: cViTriKho - UC 6.3 Quản lý vị trí hàng hóa */
class cViTriKho {
    private $model;

    public function __construct() {
        $this->model = new mViTriKho();
    }

    public function index() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $action = $_GET['action'] ?? '';
        if ($action === 'add_location') { $this->add_location(); return; }
        if ($action === 'update_status') { $this->update_status(); return; }

        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $maNV = $_SESSION['user']['maNV'] ?? '';
        $tab = $_GET['tab'] ?? 'tra_cuu';
        $dsKhoPhanBo = $this->model->getKhoDuocPhanBo($maNV);
        $dsMaKhoPhanBo = array_column($dsKhoPhanBo, 'maKho');

        $filterKho = trim($_GET['maKho'] ?? '');
        $limit = 6;
        $viTriPage = max(1, (int)($_GET['p'] ?? 1));
        $tongSoViTri = $this->model->demTongViTriTheoKho($dsMaKhoPhanBo, $filterKho);
        $tongSoTrang = max(1, (int)ceil($tongSoViTri / $limit));
        if ($viTriPage > $tongSoTrang) $viTriPage = $tongSoTrang;
        $offset = ($viTriPage - 1) * $limit;
        $dsViTri = $this->model->getDanhSachViTriPhanTrang($dsMaKhoPhanBo, $filterKho, $limit, $offset);

        $tuKhoaTraCuu = trim($_GET['q'] ?? '');
        $filterKhoTC = trim($_GET['filter_kho'] ?? '');
        $filterTrangThaiTC = trim($_GET['filter_trangthai'] ?? '');
        $daTimKiem = isset($_GET['q']) || isset($_GET['filter_kho']) || isset($_GET['filter_trangthai']);
        $loiTraCuu = '';
        $ketQuaTraCuu = [];
        if ($daTimKiem) {
            $ketQuaTraCuu = $this->model->traCuuViTriHangHoa($tuKhoaTraCuu, $filterKhoTC, $filterTrangThaiTC, $dsMaKhoPhanBo);
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vViTriKho.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    private function traJson($data, $status = 200) {
        if (ob_get_level() > 0) ob_clean();
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function kiemTraAjaxVaCsrf() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->traJson(['success' => false, 'message' => 'Phương thức gửi dữ liệu không hợp lệ.'], 405);
        }
        $tokenGuiLen = $_POST['csrf_token'] ?? '';
        $tokenSession = $_SESSION['csrf_token'] ?? '';
        if (!$tokenGuiLen || !$tokenSession || !hash_equals($tokenSession, $tokenGuiLen)) {
            $this->traJson(['success' => false, 'message' => 'Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang.'], 403);
        }
    }

    public function add_location() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $this->kiemTraAjaxVaCsrf();
        try {
            $maNV = $_SESSION['user']['maNV'] ?? '';
            $dsMaKho = array_column($this->model->getKhoDuocPhanBo($maNV), 'maKho');
            $maKho = trim($_POST['maKho'] ?? '');
            $day = trim($_POST['day'] ?? '');
            $ke = trim($_POST['ke'] ?? '');
            $tang = trim($_POST['tang'] ?? '');
            $sucChua = filter_var($_POST['sucChuaKhaDung'] ?? null, FILTER_VALIDATE_INT);
            if ($maKho === '' || $day === '' || $ke === '' || $tang === '') {
                $this->traJson(['success' => false, 'message' => 'Vui lòng nhập đầy đủ Kho, Dãy, Kệ và Tầng.'], 422);
            }
            if ($sucChua === false || $sucChua <= 0) {
                $this->traJson(['success' => false, 'message' => 'Sức chứa khả dụng phải là số nguyên lớn hơn 0.'], 422);
            }
            $result = $this->model->themViTri($maKho, $day, $ke, $tang, $sucChua, $dsMaKho);
            $this->traJson($result, !empty($result['success']) ? 200 : 422);
        } catch (Throwable $e) {
            error_log('Lỗi thêm vị trí: ' . $e->getMessage());
            $this->traJson(['success' => false, 'message' => 'Không thể lưu vị trí. Vui lòng kiểm tra dữ liệu và cấu trúc bảng vitrikho.'], 500);
        }
    }

    public function update_status() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $this->kiemTraAjaxVaCsrf();
        try {
            $maNV = $_SESSION['user']['maNV'] ?? '';
            $dsMaKho = array_column($this->model->getKhoDuocPhanBo($maNV), 'maKho');
            $maViTri = trim($_POST['maViTri'] ?? '');
            $trangThaiMoi = trim($_POST['trangThaiMoi'] ?? '');
            if ($maViTri === '' || $trangThaiMoi === '') {
                $this->traJson(['success' => false, 'message' => 'Vui lòng chọn vị trí và trạng thái mới.'], 422);
            }
            $result = $this->model->capNhatTrangThaiViTri($maViTri, $trangThaiMoi, $dsMaKho);
            $this->traJson($result, !empty($result['success']) ? 200 : 422);
        } catch (Throwable $e) {
            error_log('Lỗi cập nhật vị trí: ' . $e->getMessage());
            $this->traJson(['success' => false, 'message' => 'Không thể cập nhật trạng thái vị trí.'], 500);
        }
    }
}
