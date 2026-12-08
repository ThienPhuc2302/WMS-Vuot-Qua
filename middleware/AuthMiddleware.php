<?php
/**
 * =========================================================================
 * MIDDLEWARE: AuthMiddleware
 * Chức năng: Kiểm tra trạng thái đăng nhập & hiệu lực vai trò trong CSDL
 * =========================================================================
 */
class AuthMiddleware {
    private static function wantsJson(): bool {
        $xhr = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
        $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
        return $xhr || strpos($accept, 'application/json') !== false;
    }

    public static function handle(): string {
        if (!isset($_SESSION['user']) || empty($_SESSION['user']['maNV'])) {
            if (self::wantsJson()) {
                http_response_code(401);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success'  => false,
                    'code'     => 'UNAUTHORIZED',
                    'message'  => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại!',
                    'redirect' => 'index.php?page=trangchu&error=unauthorized',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            header("Location: index.php?page=trangchu&error=unauthorized");
            exit();
        }

        $maVaiTro = $_SESSION['user']['maVaiTro'] ?? '';
        if ($maVaiTro === '' || !PermissionHelper::isRoleActive($maVaiTro)) {
            if (self::wantsJson()) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'code'    => 'ROLE_INACTIVE',
                    'message' => 'Vai trò của tài khoản không tồn tại hoặc đã bị vô hiệu hóa trong hệ thống!',
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            die("
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 40px auto; padding: 25px; border: 2px solid #e11d48; border-radius: 12px; background: #fff1f2; color: #9f1239;'>
                    <h2 style='margin-top: 0; color: #be123c;'>⛔ Lỗi Phân Quyền Truy Cập</h2>
                    <p>Mã vai trò <code>" . htmlspecialchars($maVaiTro) . "</code> của tài khoản không tồn tại hoặc đã bị vô hiệu hóa trong hệ thống.</p>
                    <p><a href='logout.php' style='color: #be123c; font-weight: bold;'>Đăng xuất và đăng nhập lại</a></p>
                </div>
            ");
        }

        return $maVaiTro;
    }
}
