<?php
/**
 * =========================================================================
 * BOOTSTRAP DÙNG CHUNG CHO CÁC ĐIỂM VÀO (index.php, login.php, logout.php)
 * =========================================================================
 * 1. Nạp config/database.php (kéo theo env.php, múi giờ VN, chế độ log lỗi).
 * 2. Cấu hình Session Cookie an toàn TRƯỚC khi session_start():
 *    - httponly = true  : JavaScript không đọc được cookie phiên (chống XSS đánh cắp phiên).
 *    - samesite = Lax   : hạn chế gửi cookie trong request chéo trang (giảm CSRF).
 *    - secure   = auto  : tự bật khi phát hiện HTTPS (kể cả sau reverse proxy / CDN).
 *    - use_strict_mode  : từ chối Session ID lạ do client tự đặt (chống Session Fixation).
 * =========================================================================
 */

require_once __DIR__ . '/database.php';

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https')
        || ((string)($_SERVER['SERVER_PORT'] ?? '') === '443');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    unset($isHttps);

    session_start();
}
