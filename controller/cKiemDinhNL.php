<?php
/**
 * =========================================================================
 * CONTROLLER: cKiemDinhNL
 * Chức năng: Lập biên bản kiểm định nguyên liệu & xem lại lịch sử kiểm định
 * Use Case: UC 6.1 - Lập biên bản kiểm định nguyên liệu
 * Phụ trách: Bộ phận QC (Role: VT05 / QC)
 * Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cKiemDinhNL
{
    private $model;

    public function __construct()
    {
        $this->model = new mKiemDinhNL();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN017)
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
        $cnPerm = $perms['CN017'] ?? null;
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
        $bienBanDaLuu = null;

        if ($phieuDangChon) {
            $danhSachLoCuaPhieu = $this->model->getDanhSachLoTheoPhieu($phieuDangChon['maPhieuYeuCau']);
            $maLoChon = isset($_GET['maLo']) && is_string($_GET['maLo'])
                ? trim($_GET['maLo'])
                : '';

            // 1. Nếu người dùng chọn cụ thể một lô (cả chờ kiểm định lẫn đã kiểm định)
            if ($maLoChon !== '') {
                foreach ($danhSachLoCuaPhieu as $lo) {
                    if ($lo['maLoNL'] === $maLoChon) {
                        $loDangChon = $lo;
                        break;
                    }
                }
            }

            // 2. Mặc định ưu tiên lô chờ kiểm định đầu tiên; nếu hết thì chọn lô đầu tiên để xem lịch sử
            if (!$loDangChon) {
                foreach ($danhSachLoCuaPhieu as $lo) {
                    if (in_array($lo['trangThaiKiemDinh'], ['Chờ kiểm định', 'Chờ kiểm định QC'], true)) {
                        $loDangChon = $lo;
                        break;
                    }
                }
            }
            if (!$loDangChon && !empty($danhSachLoCuaPhieu)) {
                $loDangChon = $danhSachLoCuaPhieu[0];
            }

            if ($loDangChon) {
                $danhSachTieuChi = $this->model->getTieuChiNguyenLieu($loDangChon['maNL']);
                $choKiemDinh = in_array($loDangChon['trangThaiKiemDinh'], ['Chờ kiểm định', 'Chờ kiểm định QC'], true);
                if (!$choKiemDinh) {
                    $bienBanDaLuu = $this->model->getBienBanTheoLo($loDangChon['maLoNL']);
                }
            }
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vKiemDinhNL.php';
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
                'message' => 'Lỗi phân quyền (403): Bạn không có quyền xác nhận biên bản kiểm định nguyên liệu (CN017).'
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
            $ketQua = $this->model->luuBienBan(
                $_POST,
                (string) $user['maNV']
            );

            $this->traJson([
                'success' => true,
                'message' => 'Lập biên bản kiểm định nguyên liệu thành công.',
                'maBienBan' => $ketQua['maBienBan'],
                'maLoNL' => trim($_POST['maLoNL'] ?? ''),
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
            error_log('KIEM_DINH_NL_SAVE: ' . $e->getMessage());
            $this->traJson([
                'success' => false,
                'message' => 'Không thể lưu biên bản kiểm định nguyên liệu: ' . $e->getMessage()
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