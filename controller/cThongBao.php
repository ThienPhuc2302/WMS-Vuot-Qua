<?php
/**
 * =========================================================================
 * CONTROLLER: cThongBao
 * Chức năng: JSON API cho chuông thông báo (Notification Center).
 * Truy cập: ?page=notifications  (mọi tài khoản đã đăng nhập, không cần dòng
 *           chức năng riêng trong bảng phanquyen; dữ liệu trả về được lọc theo
 *           quyền xem thực tế của vai trò).
 * =========================================================================
 */
class cThongBao {
    private $model;

    public function __construct() {
        $this->model = new mThongBao();
    }

    /**
     * GET: trả về danh sách thông báo của người dùng hiện tại (JSON).
     */
    public function list() {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Phiên đăng nhập đã hết hạn!'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $perms = $_SESSION['permissions'] ?? null;
        if (!is_array($perms)) {
            $perms = PermissionHelper::getRolePermissions($user['maVaiTro'] ?? '');
        }

        // Giải phóng khóa session sớm để các request song song không bị chặn
        session_write_close();

        try {
            $notifications = $this->model->tongHop($user, $perms);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi tổng hợp thông báo: ' . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $totalCount = 0;
        foreach ($notifications as $n) {
            $totalCount += (int)$n['count'];
        }

        echo json_encode([
            'success'       => true,
            'maNV'          => $user['maNV'],
            'generatedAt'   => date('Y-m-d H:i:s'),
            'total'         => $totalCount,
            'notifications' => $notifications,
            'errors'        => $this->model->getErrors()
        ], JSON_UNESCAPED_UNICODE);
    }
}
