<?php
/** Controller: cViTriKho - UC 6.3 Quản lý vị trí hàng hóa */
class cViTriKho {
    private $model;

    public function __construct() {
        $this->model = new mViTriKho();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN021)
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
        $cnPerm = $perms['CN021'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    public function index() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $action = $_GET['action'] ?? '';
        if ($action === 'add_location') { $this->add_location(); return; }
        if ($action === 'update_status') { $this->update_status(); return; }

        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $maNV = $_SESSION['user']['maNV'] ?? '';
        $tab = $_GET['tab'] ?? 'tra_cuu';
        $dsKhoPhanBo = $this->model->getKhoDuocPhanBo($maNV);
        $dsMaKhoPhanBo = array_column($dsKhoPhanBo, 'maKho');
        $tomTatViTriTheoKho = $tab === 'them_vi_tri' ? $this->model->getTomTatViTriTheoKho() : [];
        foreach ($dsKhoPhanBo as &$kho) {
            $kho['tomTatViTri'] = $tomTatViTriTheoKho[$kho['maKho']] ?? ['cacDay' => [], 'viTriGanNhat' => []];
        }
        unset($kho);

        $filterKho = trim($_GET['maKho'] ?? '');
        $filterDay = trim($_GET['day'] ?? '');
        $filterKe = trim($_GET['ke'] ?? '');
        $filterTang = trim($_GET['tang'] ?? '');
        $limit = 6;
        $viTriPage = max(1, (int)($_GET['p'] ?? 1));
        $tongSoViTri = $this->model->demTongViTriTheoKho($dsMaKhoPhanBo, $filterKho, $filterDay, $filterKe, $filterTang);
        $tongSoTrang = max(1, (int)ceil($tongSoViTri / $limit));
        if ($viTriPage > $tongSoTrang) $viTriPage = $tongSoTrang;
        $offset = ($viTriPage - 1) * $limit;
        $dsViTri = $this->model->getDanhSachViTriPhanTrang($dsMaKhoPhanBo, $filterKho, $limit, $offset, $filterDay, $filterKe, $filterTang);

        $tuKhoaTraCuu = trim($_GET['q'] ?? '');
        $filterKhoTC = trim($_GET['filter_kho'] ?? '');
        $filterTrangThaiTC = trim($_GET['filter_trangthai'] ?? '');
        $filterDayTC = trim($_GET['filter_day'] ?? '');
        $filterKeTC = trim($_GET['filter_ke'] ?? '');
        $filterTangTC = trim($_GET['filter_tang'] ?? '');
        $daTimKiem = isset($_GET['q']) || isset($_GET['filter_kho']) || isset($_GET['filter_trangthai'])
            || isset($_GET['filter_day']) || isset($_GET['filter_ke']) || isset($_GET['filter_tang']);
        $loiTraCuu = '';
        $ketQuaTraCuu = [];
        if ($daTimKiem) {
            $ketQuaTraCuu = $this->model->traCuuViTriHangHoa(
                $tuKhoaTraCuu, $filterKhoTC, $filterTrangThaiTC, $dsMaKhoPhanBo,
                $filterDayTC, $filterKeTC, $filterTangTC
            );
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
        if (!$this->checkPermission('them')) {
            $this->traJson(['success' => false, 'message' => 'Lỗi phân quyền (403): Bạn không có quyền thêm vị trí kho (CN021).'], 403);
        }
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
            $this->traJson(['success' => false, 'message' => 'Không thể lưu vị trí: ' . $e->getMessage()], 500);
        }
    }

    public function update_status() {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $this->kiemTraAjaxVaCsrf();
        if (!$this->checkPermission('sua')) {
            $this->traJson(['success' => false, 'message' => 'Lỗi phân quyền (403): Bạn không có quyền cập nhật trạng thái vị trí kho (CN021).'], 403);
        }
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
            $this->traJson(['success' => false, 'message' => 'Không thể cập nhật trạng thái vị trí: ' . $e->getMessage()], 500);
        }
    }
}
