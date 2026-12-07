<?php
/**
 * =========================================================================
 * CONTROLLER: cHoSo
 * Chức năng: JSON API xem & chỉnh sửa hồ sơ cá nhân, đổi mật khẩu.
 * Truy cập: ?page=profile (hoặc ?page=vHoSo) — mọi tài khoản đã đăng nhập
 *           đều gọi được (sau AuthMiddleware, trước RoleMiddleware).
 * =========================================================================
 */
class cHoSo {
    private $model;

    public function __construct() {
        $this->model = new mHoSo();
    }

    /**
     * Đọc payload từ JSON body hoặc $_POST.
     */
    private function getRequestPayload(): array {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($contentType, 'application/json') !== false) {
            $raw = file_get_contents('php://input');
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }
        return $_POST;
    }

    /**
     * Kiểm tra phiên đăng nhập và trả về maNV hiện tại.
     */
    private function requireLoggedInMaNV(): ?string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV'])) {
            http_response_code(401);
            echo json_encode([
                'success' => false,
                'message' => 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại!'
            ], JSON_UNESCAPED_UNICODE);
            return null;
        }
        return (string)$user['maNV'];
    }

    /**
     * Kiểm tra phương thức POST và CSRF Token.
     */
    private function verifyPostCsrf(): bool {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            echo json_encode([
                'success' => false,
                'message' => 'Phương thức không hợp lệ! Chỉ chấp nhận POST.'
            ], JSON_UNESCAPED_UNICODE);
            return false;
        }
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!CsrfHelper::verify($token)) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi bảo mật (CSRF Token không hợp lệ hoặc đã hết hạn)! Vui lòng tải lại trang.'
            ], JSON_UNESCAPED_UNICODE);
            return false;
        }
        return true;
    }

    /**
     * Action: get (GET)
     * Trả về thông tin hồ sơ đầy đủ của người dùng đang đăng nhập.
     */
    public function get(): void {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        $maNV = $this->requireLoggedInMaNV();
        if ($maNV === null) {
            return;
        }

        $profile = $this->model->getProfileByMaNV($maNV);
        if (!$profile) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => "Không tìm thấy hồ sơ nhân viên '{$maNV}' trong cơ sở dữ liệu!"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode([
            'success' => true,
            'data'    => $profile
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Action: updateInfo (POST)
     * Cập nhật hoTen, soDienThoai, email cho nhân viên đang đăng nhập.
     */
    public function updateInfo(): void {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (!$this->verifyPostCsrf()) {
            return;
        }

        $maNV = $this->requireLoggedInMaNV();
        if ($maNV === null) {
            return;
        }

        $input = $this->getRequestPayload();
        $hoTen = trim((string)($input['hoTen'] ?? ''));
        $soDienThoai = trim((string)($input['soDienThoai'] ?? ''));
        $email = trim((string)($input['email'] ?? ''));

        if ($hoTen === '') {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'field'   => 'hoTen',
                'message' => 'Họ và tên không được để trống.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (mb_strlen($hoTen) > 100) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'field'   => 'hoTen',
                'message' => 'Họ và tên không được vượt quá 100 ký tự.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($soDienThoai === '' || !preg_match('/^(0|\+84)[0-9]{8,10}$/', $soDienThoai)) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'field'   => 'soDienThoai',
                'message' => 'Số điện thoại không hợp lệ (ví dụ: 0901234567).'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'field'   => 'email',
                'message' => 'Địa chỉ email không đúng định dạng.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($this->model->isPhoneTaken($soDienThoai, $maNV)) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'field'   => 'soDienThoai',
                'message' => 'Số điện thoại này đã được sử dụng bởi nhân viên khác.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($this->model->isEmailTaken($email, $maNV)) {
            http_response_code(409);
            echo json_encode([
                'success' => false,
                'field'   => 'email',
                'message' => 'Email này đã được sử dụng bởi nhân viên khác.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $this->model->updateInfo($maNV, $hoTen, $soDienThoai, $email);

        // Đồng bộ lại Session để Header & các trang khác phản ánh ngay
        $_SESSION['user']['hoTen'] = $hoTen;
        $_SESSION['user']['soDienThoai'] = $soDienThoai;
        $_SESSION['user']['email'] = $email;

        echo json_encode([
            'success' => true,
            'message' => 'Cập nhật thông tin cá nhân thành công.',
            'data'    => [
                'hoTen'       => $hoTen,
                'soDienThoai' => $soDienThoai,
                'email'       => $email,
            ]
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Action: changePassword (POST)
     * Kiểm tra mật khẩu hiện tại (hỗ trợ cả password_verify và mật khẩu demo chưa hash),
     * validate mật khẩu mới và lưu password_hash vào bảng taikhoan.
     */
    public function changePassword(): void {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (!$this->verifyPostCsrf()) {
            return;
        }

        $maNV = $this->requireLoggedInMaNV();
        if ($maNV === null) {
            return;
        }

        $input = $this->getRequestPayload();
        $currentPassword = (string)($input['currentPassword'] ?? '');
        $newPassword     = (string)($input['newPassword'] ?? '');
        $confirmPassword = (string)($input['confirmPassword'] ?? '');

        if ($currentPassword === '') {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'field'   => 'currentPassword',
                'message' => 'Vui lòng nhập mật khẩu hiện tại.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $storedPassword = $this->model->getPasswordByMaNV($maNV);
        if ($storedPassword === null) {
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'message' => "Không tìm thấy tài khoản của nhân viên '{$maNV}'!"
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $isMatch = password_verify($currentPassword, $storedPassword)
            || hash_equals($storedPassword, $currentPassword);

        if (!$isMatch) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'field'   => 'currentPassword',
                'message' => 'Mật khẩu hiện tại không chính xác.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (mb_strlen($newPassword) < 6) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'field'   => 'newPassword',
                'message' => 'Mật khẩu mới phải có ít nhất 6 ký tự.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($newPassword === $currentPassword) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'field'   => 'newPassword',
                'message' => 'Mật khẩu mới phải khác mật khẩu hiện tại.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($newPassword !== $confirmPassword) {
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'field'   => 'confirmPassword',
                'message' => 'Xác nhận mật khẩu mới không khớp.'
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->model->updatePassword($maNV, $hashed);

        echo json_encode([
            'success' => true,
            'message' => 'Đổi mật khẩu thành công.'
        ], JSON_UNESCAPED_UNICODE);
    }
}
