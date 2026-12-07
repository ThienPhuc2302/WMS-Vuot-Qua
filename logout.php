<?php
// Bootstrap: env + múi giờ VN + chế độ log lỗi + Session Cookie an toàn (httponly/samesite/secure)
require_once __DIR__ . '/config/bootstrap.php';

$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires'  => time() - 42000,
        'path'     => $params['path'],
        'domain'   => $params['domain'],
        'secure'   => $params['secure'],
        'httponly' => $params['httponly'],
        'samesite' => $params['samesite'] ?: 'Lax',
    ]);
}
session_unset();
session_destroy();
header("Location: index.php?page=trangchu&logged_out=1");
exit();
