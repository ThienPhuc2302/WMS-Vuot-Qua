<?php
/**
 * =========================================================================
 * MIDDLEWARE: RoleMiddleware
 * Chức năng: Chặn truy cập trái phép theo ma trận phân quyền RBAC từ MySQL
 * =========================================================================
 */
class RoleMiddleware {
    private static function wantsJson(): bool {
        $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        return $xhr || strpos($accept, 'application/json') !== false;
    }

    public static function handle(string $maVaiTro, string $page): void {
        $rolePermissions = PermissionHelper::getRolePermissions($maVaiTro);
        $_SESSION['permissions'] = $rolePermissions;

        $allowedPages = PermissionHelper::getAllowedPages($maVaiTro, $rolePermissions);
        $landingPage  = PermissionHelper::getLandingPage($maVaiTro, $rolePermissions);

        if ($maVaiTro === 'VT03') {
            if (!in_array('vThongTinKho', $allowedPages, true)) {
                $allowedPages[] = 'vThongTinKho';
            }
            $landingPage = 'vThongTinKho';
        } elseif ($maVaiTro === 'VT02' && in_array('vPhieuYeuCauNhapXuat', $allowedPages, true)) {
            $landingPage = 'vPhieuYeuCauNhapXuat';
        }

        if (empty($allowedPages) || !$landingPage) {
            if (self::wantsJson()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'code'    => 'NO_PERMISSION',
                    'message' => 'Vai trò của bạn hiện chưa được cấp quyền truy cập chức năng nào.',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            die("
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 40px auto; padding: 25px; border: 2px solid #e11d48; border-radius: 12px; background: #fff1f2; color: #9f1239;'>
                    <h2 style='margin-top: 0; color: #be123c;'>⛔ Chưa Có Quyền Truy Cập</h2>
                    <p>Vai trò <strong>" . htmlspecialchars($_SESSION['user']['vaiTro'] ?? $maVaiTro) . "</strong> hiện chưa được cấp quyền xem chức năng nào. Vui lòng liên hệ Quản trị viên.</p>
                    <p><a href='logout.php' style='color: #be123c; font-weight: bold;'>Đăng xuất</a></p>
                </div>
            ");
        }

        if (!in_array($page, $allowedPages, true)) {
            if (self::wantsJson()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success'  => false,
                    'code'     => 'FORBIDDEN',
                    'message'  => 'Bạn không có quyền truy cập chức năng này!',
                    'redirect' => "index.php?page={$landingPage}&error=forbidden",
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            header("Location: index.php?page={$landingPage}&error=forbidden");
            exit();
        }
    }
}
