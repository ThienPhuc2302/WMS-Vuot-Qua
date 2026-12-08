<?php
/**
 * =========================================================================
 * CONTROLLER: cKiemDinhTP
 * Chức năng: Lập biên bản kiểm định thành phẩm & Xem lại lịch sử kiểm định
 * Use Case: UC 6.2 - Lập biên bản kiểm định thành phẩm
 * Phụ trách: Bộ phận QC (Role: VT05 / QC)
 * Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cKiemDinhTP
{
    private $model;

    public function __construct()
    {
        $this->model = new mKiemDinhTP();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN023)
     */
    private function checkPermission(string $requiredCap = 'xem'): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            return false;
        }

        $perms = $_SESSION['permissions'] ?? PermissionHelper::getRolePermissions($user['maVaiTro']);
        $cnPerm = $perms['CN023'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'save') {
            return !empty($cnPerm['them']) || !empty($cnPerm['duyet']);
        }
        return !empty($cnPerm[$requiredCap]);
    }

    public function index()
    {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $tuKhoa = isset($_GET['q']) && is_string($_GET['q'])
            ? trim($_GET['q'])
            : '';

        $danhSachPhieu = $this->model->getPhieuChoKiemDinh($tuKhoa);

        $maPhieuChon = isset($_GET['maPhieu']) && is_string($_GET['maPhieu'])
            ? trim($_GET['maPhieu'])
            : '';

        $phieuDangChon = null;
        if ($maPhieuChon !== '') {
            $phieuDangChon = $this->model->getThongTinPhieu($maPhieuChon);
        } elseif (!empty($danhSachPhieu)) {
            $phieuDangChon = $danhSachPhieu[0];
        }

        $danhSachLoCuaPhieu = [];
        $loDangChon = null;
        $danhSachTieuChi = [];
        $lichSuBienBan = null;

        if ($phieuDangChon) {
            $danhSachLoCuaPhieu = $this->model->getDanhSachLoTheoPhieu($phieuDangChon['maPhieuYeuCau']);
            $maLoChon = isset($_GET['maLo']) && is_string($_GET['maLo'])
                ? trim($_GET['maLo'])
                : '';

            // Nếu người dùng click chọn 1 lô cụ thể (kể cả lô đã kiểm định để xem lịch sử)
            if ($maLoChon !== '') {
                foreach ($danhSachLoCuaPhieu as $lo) {
                    if ($lo['maLoTP'] === $maLoChon) {
                        $loDangChon = $lo;
                        break;
                    }
                }
            }

            // Mặc định ưu tiên chọn lô đầu tiên đang Chờ kiểm định
            if (!$loDangChon) {
                foreach ($danhSachLoCuaPhieu as $lo) {
                    if (in_array($lo['trangThaiKiemDinh'], ['Chờ kiểm định', 'Chờ kiểm định QC'], true)) {
                        $loDangChon = $lo;
                        break;
                    }
                }
            }

            // Nếu phiếu đã kiểm định xong hết tất cả các lô, chọn lô đầu tiên để xem lịch sử
            if (!$loDangChon && !empty($danhSachLoCuaPhieu)) {
                $loDangChon = $danhSachLoCuaPhieu[0];
            }

            if ($loDangChon) {
                $danhSachTieuChi = $this->model->getTieuChiThanhPham($loDangChon['maTP']);
                $choKiemDinh = in_array($loDangChon['trangThaiKiemDinh'], ['Chờ kiểm định', 'Chờ kiểm định QC'], true);
                if (!$choKiemDinh) {
                    $lichSuBienBan = $this->model->getLichSuBienBanTheoLo($loDangChon['maLoTP']);
                }
            }
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vKiemDinhTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    public function save()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->traJson([
                'success' => false,
                'message' => 'Phương thức không được hỗ trợ.'
            ], 405);
        }

        if (!$this->checkPermission('save')) {
            $this->traJson([
                'success' => false,
                'message' => 'Lỗi phân quyền (403): Bạn không có quyền xác nhận biên bản kiểm định thành phẩm (CN023).'
            ], 403);
        }
        $user = $_SESSION['user'] ?? [];

        $clientToken = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        if (
            !is_string($clientToken)
            || !is_string($sessionToken)
            || $clientToken === ''
            || $sessionToken === ''
            || !hash_equals($sessionToken, $clientToken)
        ) {
            $this->traJson([
                'success' => false,
                'message' => 'Mã bảo mật không hợp lệ. Vui lòng tải lại trang.'
            ], 403);
        }

        try {
            $ketQua = $this->model->luuBienBan($_POST, (string)$user['maNV']);

            $this->traJson([
                'success' => true,
                'message' => 'Lập biên bản kiểm định thành phẩm thành công.',
                'maBienBan' => $ketQua['maBienBan'],
                'maLoTP' => trim($_POST['maLoTP'] ?? ''),
                'maPhieuYeuCau' => trim($_POST['maPhieuYeuCau'] ?? ''),
                'ketQuaTongThe' => $ketQua['ketQuaTongThe'],
                'tienDoPhieu' => $ketQua['tienDoPhieu'],
                'soLoConLai' => $ketQua['soLoConLai']
            ]);
        } catch (InvalidArgumentException | DomainException $e) {
            $this->traJson([
                'success' => false,
                'message' => $e->getMessage()
            ], 422);
        } catch (Throwable $e) {
            error_log('KIEM_DINH_TP_SAVE: ' . $e->getMessage());
            $this->traJson([
                'success' => false,
                'message' => 'Không thể lưu biên bản thành phẩm: ' . $e->getMessage()
            ], 500);
        }
    }

    private function traJson(array $data, $status = 200)
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit();
    }
}