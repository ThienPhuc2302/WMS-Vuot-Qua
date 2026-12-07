<?php
/**
 * XỬ LÝ ĐĂNG NHẬP HỆ THỐNG WMS
 * Xác thực tài khoản 100% từ CSDL MySQL (Bảng TaiKhoan & NhanVien)
 */
// Bootstrap: env + múi giờ VN + chế độ log lỗi + Session Cookie an toàn (httponly/samesite/secure)
require_once __DIR__ . '/config/bootstrap.php';
require_once __DIR__ . '/model/mTaiKhoan.php';
require_once __DIR__ . '/helper/CsrfHelper.php';
require_once __DIR__ . '/helper/PermissionHelper.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') 
        || (isset($_POST['is_ajax']) && $_POST['is_ajax'] === '1')
        || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);

    // Xác thực CSRF Token chống giả mạo request đăng nhập (Login CSRF)
    $csrfToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!CsrfHelper::verify($csrfToken)) {
        $msg = 'Phiên làm việc đã hết hạn hoặc mã bảo mật không hợp lệ! Vui lòng tải lại trang và thử lại.';
        if ($isAjax) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
            exit();
        }
        $_SESSION['login_error'] = $msg;
        header("Location: index.php?login_error=1");
        exit();
    }

    // Kiểm tra không để trống
    if (empty($rawInput) || empty($password)) {
        $msg = 'Vui lòng nhập đầy đủ tên đăng nhập và mật khẩu!';
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $msg]);
            exit();
        }
        $_SESSION['login_error'] = $msg;
        header("Location: index.php?login_error=1");
        exit();
    }

    // Xác thực thực tế qua Model
    try {
        $modelTK = new mTaiKhoan();
        $user = $modelTK->kiemTraDangNhap($rawInput, $password);
    } catch (Exception $e) {
        // Ghi chi tiết kỹ thuật vào log hệ thống để phục vụ quản trị và bảo trì
        error_log("LOGIN_ERROR: " . $e->getMessage());
        // Hiển thị thông báo an toàn, ngăn lộ lọt thông tin nội bộ (OWASP A05)
        $msg = (APP_ENV === 'production')
            ? 'Hệ thống gặp sự cố kết nối cơ sở dữ liệu! Vui lòng thử lại sau hoặc liên hệ Quản trị viên.'
            : 'Hệ thống gặp sự cố kết nối cơ sở dữ liệu! Vui lòng kiểm tra dịch vụ MySQL trong XAMPP hoặc liên hệ Quản trị viên.';
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $msg]);
            exit();
        }
        $_SESSION['login_error'] = $msg;
        header("Location: index.php?login_error=1");
        exit();
    }

    if ($user) {
        // Đổi mới session ID & CSRF token sau khi xác thực thành công (chống Session Fixation)
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        // Đăng nhập thành công -> Lưu session thực tế từ CSDL
        $_SESSION['user'] = [
            'maNV'        => $user['maNV'],
            'hoTen'       => $user['hoTen'],
            'tenDangNhap' => $user['tenDangNhap'],
            'email'       => $user['email'] ?? '',
            'maVaiTro'    => $user['maVaiTro'],
            'vaiTro'      => $user['vaiTro'],
            'maKho'           => $user['maKho'] ?? null,
            'tenKho'          => $user['tenKho'] ?? null,
            'loaiKho'         => $user['loaiKho'] ?? null,
            'dieuKienBaoQuan' => $user['dieuKienBaoQuan'] ?? null
        ];

        // Đọc ma trận phân quyền trực tiếp từ bảng phanquyen và xác định trang khởi đầu
        $perms   = PermissionHelper::getRolePermissions($user['maVaiTro']);
        $_SESSION['permissions'] = $perms;
        $landing = PermissionHelper::getLandingPage($user['maVaiTro'], $perms);
        if ($user['maVaiTro'] === 'VT03') {
            $landing = 'vThongTinKho';
        } elseif ($user['maVaiTro'] === 'VT02') {
            $landing = 'vPhieuYeuCauNhapXuat';
        }
        if (!$landing) {
            $msg = "Tài khoản thuộc vai trò '{$user['vaiTro']}' hiện chưa được cấp quyền truy cập chức năng nào trong hệ thống!";
            unset($_SESSION['user'], $_SESSION['permissions']);
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'message' => $msg]);
                exit();
            }
            $_SESSION['login_error'] = $msg;
            header("Location: index.php?login_error=1");
            exit();
        }

        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success'  => true,
                'message'  => 'Đăng nhập thành công!',
                'redirect' => "index.php?page={$landing}",
                'user'     => [
                    'hoTen'    => $user['hoTen'],
                    'vaiTro'   => $user['vaiTro'],
                    'maVaiTro' => $user['maVaiTro'],
                    'maKho'    => $user['maKho'] ?? null
                ]
            ]);
            exit();
        }

        header("Location: index.php?page={$landing}");
        exit();
    } else {
        $msg = 'Tên đăng nhập hoặc mật khẩu không chính xác! Vui lòng kiểm tra lại.';
        if ($isAjax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => $msg]);
            exit();
        }
        $_SESSION['login_error'] = $msg;
        header("Location: index.php?login_error=1");
        exit();
    }
}

// Nếu không phải POST, chuyển về trang chủ
header("Location: index.php");
exit();