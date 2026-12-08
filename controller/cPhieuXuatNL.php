<?php
/**
 * =========================================================================
 * CONTROLLER: cPhieuXuatNL.php
 * Chức năng: Lập phiếu xuất nguyên liệu
 * Use Case: CN007 - Lập phiếu xuất nguyên liệu
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * =========================================================================
 */
class cPhieuXuatNL {
    private mPhieuXuatNL $model;

    public function __construct() {
        $this->model = new mPhieuXuatNL();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN007)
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
        $cnPerm = $perms['CN007'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $search = trim((string)($_GET['search'] ?? ''));
        $status = trim((string)($_GET['status'] ?? 'Tất cả'));
        if (!in_array($status, ['Tất cả', 'Chờ xuất kho'], true)) {
            $status = 'Tất cả';
        }
        $dsDieuPhoiXuat = $this->model->selectAllLenhDieuPhoiXuat('', 'Chờ xuất kho');

        $maLenhChon = trim((string)($_GET['maLenh'] ?? ''));

        $chiTiet = $maLenhChon !== '' ? $this->model->selectChiTietDieuPhoiXuat($maLenhChon) : null;
        $dsChiTietKiet = $maLenhChon !== '' ? $this->model->selectDanhSachChiTietXuat($maLenhChon) : [];

        $receiptStatus = trim((string)($_GET['receiptStatus'] ?? 'Tất cả'));
        if (!in_array($receiptStatus, ['Tất cả', 'Hoàn tất', 'Hoàn tất xuất kho (Thiếu hàng)'], true)) {
            $receiptStatus = 'Tất cả';
        }
        $dsPhieuDaLap = $this->model->selectAllPhieuXuat('', 'Tất cả');

        $thongBao = $_SESSION['phieuxuatnl_flash'] ?? null;
        unset($_SESSION['phieuxuatnl_flash']);

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuXuatNL.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    public function luuPhieuXuat() {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $_SESSION['phieuxuatnl_flash'] = ['type' => 'error', 'message' => 'Phương thức gửi yêu cầu không hợp lệ.'];
            header('Location: index.php?page=vPhieuXuatNL');
            exit;
        }

        if (!$this->checkPermission('them')) {
            $_SESSION['phieuxuatnl_flash'] = ['type' => 'error', 'message' => 'Bạn không có quyền lập phiếu xuất nguyên liệu (CN007).'];
            header('Location: index.php?page=vPhieuXuatNL');
            exit;
        }

        $maLenh = trim((string)($_POST['maLenh'] ?? ''));
        $nv = trim((string)($_SESSION['user']['maNV'] ?? ''));
        $actual = $_POST['soLuongThucXuat'] ?? null;
        $reasons = $_POST['lyDoDong'] ?? [];

        try {
            if (!is_array($actual) || !is_array($reasons)) {
                throw new DomainException('Dữ liệu dòng xuất kho không đúng định dạng.');
            }
            $result = $this->model->insertPhieuXuatNL($maLenh, $nv, $actual, $reasons);
            $remainNote = !empty($result['conKhoChuaXuat'])
                ? ' Lệnh điều phối vẫn đang chờ ' . (int)$result['conKhoChuaXuat'] . ' kho khác hoàn tất phần còn lại.'
                : '';
            $msg = $result['soLuongThieu'] > 0.00001
                ? 'Đã lập phiếu ' . $result['maPXK'] . ' (xuất thiếu ' . number_format($result['soLuongThieu'], 2, ',', '.') . ') và tự động lập biên bản thiếu hàng.' . $remainNote
                : 'Lập phiếu xuất thành công. Mã phiếu: ' . $result['maPXK'] . '.' . $remainNote;
            $_SESSION['phieuxuatnl_flash'] = ['type' => 'success', 'message' => $msg];
        } catch (DomainException $e) {
            $_SESSION['phieuxuatnl_flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            error_log('CN007_ISSUE_ERROR: ' . $e->getMessage());
            $_SESSION['phieuxuatnl_flash'] = ['type' => 'error', 'message' => 'Không thể lưu phiếu xuất: ' . $e->getMessage()];
        }

        $q = ['page' => 'vPhieuXuatNL'];
        if ($maLenh !== '') {
            $q['maLenh'] = $maLenh;
        }
        foreach (['search', 'status', 'receiptStatus'] as $key) {
            if (isset($_POST[$key]) && is_scalar($_POST[$key]) && trim((string)$_POST[$key]) !== '') {
                $q[$key] = trim((string)$_POST[$key]);
            }
        }
        header('Location: index.php?' . http_build_query($q));
        exit;
    }
}