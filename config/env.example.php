<?php
/**
 * =========================================================================
 * MẪU CẤU HÌNH MÔI TRƯỜNG (config/env.example.php)
 * =========================================================================
 * Cách dùng khi triển khai lên máy mới hoặc Hosting (cPanel):
 *   1. Sao chép file này thành `config/env.php`.
 *   2. Điền thông tin CSDL do Hosting (cPanel -> MySQL Databases) cấp vào khối PRODUCTION.
 *   3. KHÔNG commit `config/env.php` lên GitHub (đã khai báo trong .gitignore).
 *
 * Cơ chế phát hiện môi trường:
 *   - Truy cập qua localhost / 127.0.0.1 / ::1 (XAMPP) hoặc chạy CLI -> LOCAL
 *   - Truy cập qua tên miền Hosting                                   -> PRODUCTION
 *
 * Ở PRODUCTION, mỗi khóa DB_* sẽ ưu tiên đọc biến môi trường của máy chủ
 * (nếu Hosting có hỗ trợ SetEnv / Environment Variables), nếu không có thì
 * dùng giá trị ghi trong file này.
 * =========================================================================
 */

$__envHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? ''));
$__envHost = preg_replace('/:\d+$/', '', $__envHost);          // bỏ cổng, ví dụ localhost:8080
$__envHost = trim($__envHost, '[]');                             // [::1] -> ::1
$__isLocal = (PHP_SAPI === 'cli') || in_array($__envHost, ['localhost', '127.0.0.1', '::1'], true);

if ($__isLocal) {
    // ---------------------------------------------------------------------
    // LOCAL (XAMPP trên máy phát triển)
    // ---------------------------------------------------------------------
    $__env = [
        'APP_ENV' => 'local',
        'DB_HOST' => 'localhost',
        'DB_NAME' => 'quanlykho_vuotqua',
        'DB_USER' => 'root',
        'DB_PASS' => '',
    ];
} else {
    // ---------------------------------------------------------------------
    // PRODUCTION (Hosting Linux / cPanel)
    // Thay các giá trị bên dưới bằng thông tin trong mục "MySQL Databases" của cPanel.
    // ---------------------------------------------------------------------
    $__env = [
        'APP_ENV' => 'production',
        'DB_HOST' => getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost',
        'DB_NAME' => getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'cpaneluser_quanlykho',
        'DB_USER' => getenv('DB_USER') !== false ? getenv('DB_USER') : 'cpaneluser_dbuser',
        'DB_PASS' => getenv('DB_PASS') !== false ? getenv('DB_PASS') : 'MAT_KHAU_CSDL_HOSTING',
    ];
}

if (!defined('APP_ENV')) {
    define('APP_ENV', $__env['APP_ENV']);
}
if (!defined('DB_HOST')) {
    define('DB_HOST', $__env['DB_HOST']);
}
if (!defined('DB_NAME')) {
    define('DB_NAME', $__env['DB_NAME']);
}
if (!defined('DB_USER')) {
    define('DB_USER', $__env['DB_USER']);
}
if (!defined('DB_PASS')) {
    define('DB_PASS', $__env['DB_PASS']);
}
unset($__envHost, $__isLocal, $__env);
