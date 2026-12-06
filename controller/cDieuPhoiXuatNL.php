<?php
/**
 * =========================================================================
 * CONTROLLER: cDieuPhoiXuatNL.php
 * Chức năng: Điều phối xuất nguyên liệu theo FEFO
 * Use Case: CN008 - Điều phối xuất nguyên liệu theo FEFO
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * =========================================================================
 */
class cDieuPhoiXuatNL {
    private mDieuPhoiXuatNL $model;

    public function __construct() {
        $this->model = new mDieuPhoiXuatNL();
    }

    public function index() {
        $search = trim((string)($_GET['search'] ?? ''));
        $status = trim((string)($_GET['status'] ?? 'Tất cả'));
        $danhSachYeuCau = $this->model->getDanhSachYeuCau($search, $status);

        $maPhieuYeuCau = trim((string)($_GET['maPhieuYeuCau'] ?? ''));
        $yeuCauDangChon = $maPhieuYeuCau !== '' ? $this->model->getYeuCau($maPhieuYeuCau) : null;
        $deXuatFefo = [];
        $lenhDieuPhoi = [];

        if ($yeuCauDangChon) {
            $lenhDieuPhoi = $this->model->getLenhDieuPhoi($maPhieuYeuCau);
            if ($yeuCauDangChon['trangThai'] === 'Chờ điều phối') {
                $deXuatFefo = $this->model->getDeXuatFefo($maPhieuYeuCau);
            }
        }

        $thongBao = $_SESSION['dieuphoixuatnl_flash'] ?? null;
        unset($_SESSION['dieuphoixuatnl_flash']);

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDieuPhoiXuatNL.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    public function confirm() {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $_SESSION['dieuphoixuatnl_flash'] = ['type' => 'error', 'message' => 'Phương thức gửi yêu cầu không hợp lệ.'];
            header('Location: index.php?page=vDieuPhoiXuatNL');
            exit;
        }

        $perm = $_SESSION['permissions']['CN008'] ?? [];
        if (empty($perm['them']) && empty($perm['duyet'])) {
            $_SESSION['dieuphoixuatnl_flash'] = ['type' => 'error', 'message' => 'Bạn không có quyền tạo lệnh điều phối xuất nguyên liệu.'];
            header('Location: index.php?page=vDieuPhoiXuatNL');
            exit;
        }

        $id = trim((string)($_POST['maPhieuYeuCau'] ?? ''));
        $nv = trim((string)($_SESSION['user']['maNV'] ?? ''));

        try {
            $result = $this->model->taoLenhDieuPhoi($id, $nv);
            $_SESSION['dieuphoixuatnl_flash'] = [
                'type'    => 'success',
                'message' => 'Đã tạo lệnh ' . $result['maLenh'] . ' và giữ tồn cho ' . $result['soDong'] . ' dòng phân bổ.',
            ];
        } catch (DomainException $e) {
            $_SESSION['dieuphoixuatnl_flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            error_log('CN008_CONFIRM_ERROR: ' . $e->getMessage());
            $_SESSION['dieuphoixuatnl_flash'] = ['type' => 'error', 'message' => 'Không thể tạo lệnh điều phối. Hãy tải lại trang và thử lại.'];
        }

        $q = ['page' => 'vDieuPhoiXuatNL'];
        foreach (['search', 'status'] as $key) {
            if (isset($_POST[$key]) && is_scalar($_POST[$key]) && trim((string)$_POST[$key]) !== '') {
                $q[$key] = trim((string)$_POST[$key]);
            }
        }
        if ($id !== '') {
            $q['maPhieuYeuCau'] = $id;
        }
        header('Location: index.php?' . http_build_query($q));
        exit;
    }
}