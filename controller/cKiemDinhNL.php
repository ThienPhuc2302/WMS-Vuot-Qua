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

    public function index()
    {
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

        $user = $_SESSION['user'] ?? [];
        $maVaiTro = (string)($user['maVaiTro'] ?? '');
        $tenVaiTro = (string)($user['vaiTro'] ?? '');
        $quyenHopLe = ['VT05', 'QC', 'Bộ phận QC', 'KCS/QC', 'KCS'];

        if (
            (!in_array($maVaiTro, $quyenHopLe, true) && !in_array($tenVaiTro, $quyenHopLe, true))
            || empty($user['maNV'])
        ) {
            $this->traJson([
                'success' => false,
                'message' => 'Chỉ tài khoản QC được xác nhận biên bản.'
            ], 403);
        }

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
                'message' => 'Không thể lưu biên bản do lỗi hệ thống. Chi tiết đã được ghi vào nhật ký PHP.'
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