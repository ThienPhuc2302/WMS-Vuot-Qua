<?php
/**
 * =========================================================================
 * MIDDLEWARE: AuthMiddleware
 * Chức năng: Kiểm tra trạng thái đăng nhập & hiệu lực vai trò trong CSDL
 * =========================================================================
 */
class AuthMiddleware {
    public static function handle(): string {
        if (!isset($_SESSION['user']) || empty($_SESSION['user']['maNV'])) {
            header("Location: index.php?page=trangchu&error=unauthorized");
            exit();
        }

        $maVaiTro = $_SESSION['user']['maVaiTro'] ?? '';
        if ($maVaiTro === '' || !PermissionHelper::isRoleActive($maVaiTro)) {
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
