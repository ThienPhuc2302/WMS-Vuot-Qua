<?php
/**
 * =========================================================================
 * MIDDLEWARE: CsrfMiddleware
 * Chức năng: Chặn giả mạo request POST (Cross-Site Request Forgery) tập trung
 * =========================================================================
 */
class CsrfMiddleware {
    public static function handle(): void {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!CsrfHelper::verify($csrfToken)) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'message' => 'Lỗi bảo mật (CSRF Token không hợp lệ hoặc đã hết hạn)! Vui lòng tải lại trang.'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
        }
    }
}
