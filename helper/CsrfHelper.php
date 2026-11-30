<?php
/**
 * =========================================================================
 * HELPER: CsrfHelper
 * Chức năng: Sinh và xác thực CSRF Token tập trung cho toàn bộ hệ thống
 * =========================================================================
 */
class CsrfHelper {

    public static function getToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verify($token) {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (empty($sessionToken) || empty($token)) {
            return false;
        }
        return hash_equals($sessionToken, (string)$token);
    }
}
