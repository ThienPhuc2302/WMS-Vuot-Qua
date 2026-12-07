<?php
/**
 * =========================================================================
 * FRONT CONTROLLER & ROUTER TRUNG TÂM (index.php)
 * =========================================================================
 * 1. Đăng ký Autoloader tự động nạp Class (Chuẩn PSR-4).
 * 2. Điều phối tự động (Dynamic Routing) giữa Router -> Controller -> Model -> View.
 * 3. Bảo vệ hệ thống (Auth Guard) & Phân quyền truy cập (RBAC) 100% CSDL.
 * =========================================================================
 */
// Bootstrap: env + múi giờ VN + chế độ log lỗi + Session Cookie an toàn (httponly/samesite/secure)
require_once __DIR__ . '/config/bootstrap.php';

// 1. TỰ ĐỘNG TÌM VÀ NẠP CLASS (AUTOLOADING) - KHÔNG AI CẦN GÕ REQUIRE
spl_autoload_register(function ($className) {
    $paths = [
        __DIR__ . '/config/' . strtolower($className) . '.php',
        __DIR__ . '/helper/' . $className . '.php',
        __DIR__ . '/middleware/' . $className . '.php',
        __DIR__ . '/model/' . $className . '.php',
        __DIR__ . '/controller/' . $className . '.php'
    ];
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Tự động cấp mã bảo vệ CSRF Token tập trung cho toàn bộ phiên làm việc
CsrfHelper::getToken();

$page = $_GET['page'] ?? 'trangchu';
$page = basename($page);

// 2. NẾU VÀO TRANG CHỦ
if ($page === 'trangchu' || $page === 'index' || empty($page)) {
    include __DIR__ . '/view/trangchu.php';
    exit();
}

// 3. MIDDLEWARE PIPELINE (CsrfMiddleware -> AuthMiddleware -> RoleMiddleware)
CsrfMiddleware::handle();
$maVaiTro = AuthMiddleware::handle();

// 3.1. JSON API CHUÔNG THÔNG BÁO: mọi tài khoản đã đăng nhập đều gọi được (sau Auth, trước Role)
if ($page === 'notifications' || ($page === 'vThongBao' && ($_GET['action'] ?? '') === 'list')) {
    (new cThongBao())->list();
    exit();
}

// 3.2. JSON API HỒ SƠ CÁ NHÂN & ĐỔI MẬT KHẨU: mọi tài khoản đã đăng nhập đều gọi được (sau Auth, trước Role)
if ($page === 'profile' || $page === 'vHoSo') {
    $profileCtrl = new cHoSo();
    $profileAction = $_GET['action'] ?? $_POST['action'] ?? 'get';
    if ($profileAction === 'get') {
        $profileCtrl->get();
    } elseif ($profileAction === 'updateInfo') {
        $profileCtrl->updateInfo();
    } elseif ($profileAction === 'changePassword') {
        $profileCtrl->changePassword();
    } else {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => "Lỗi điều phối (Pure MVC): cHoSo không hỗ trợ action '{$profileAction}'!"
        ], JSON_UNESCAPED_UNICODE);
    }
    exit();
}

RoleMiddleware::handle($maVaiTro, $page);

// 4. ĐIỀU HƯỚNG TỰ ĐỘNG QUA CONTROLLER (PURE MVC - KHÔNG DÙNG CỬA NGÁCH)
$controllerName = 'c' . substr($page, 1);
$controllerFile = __DIR__ . "/controller/{$controllerName}.php";

if (!file_exists($controllerFile)) {
    http_response_code(404);
    die("
        <div style='font-family: Arial, sans-serif; max-width: 650px; margin: 40px auto; padding: 25px; border: 2px solid #e11d48; border-radius: 12px; background: #fff1f2; color: #9f1239;'>
            <h2 style='margin-top: 0; color: #be123c;'>⚠️ Lỗi 404 - Không Tìm Thấy Controller</h2>
            <p>Kiến trúc Pure MVC bắt buộc mọi trang giao diện phải được khởi tạo và điều phối bởi Controller tương ứng.</p>
            <p><strong>Chi tiết:</strong> Không tìm thấy file Controller <code>controller/{$controllerName}.php</code> cho trang <code>view/{$page}.php</code>.</p>
            <p style='margin-top: 15px;'><a href='index.php' style='color: #be123c; font-weight: bold;'>Quay lại trang làm việc</a></p>
        </div>
    ");
}

$action = $_GET['action'] ?? $_POST['action'] ?? 'index';

// Khởi tạo Controller (Autoload tự nạp file)
$controller = new $controllerName();

// =========================================================================
// ĐIỀU PHỐI ACTION TỔNG QUÁT (UNIVERSAL MVC ACTION DISPATCHER)
// Hoạt động tự động, nhất quán cho toàn bộ 34 Controller trong hệ thống:
// - Nếu không có action hoặc action=index: Gọi $controller->index() để tải View.
// - Nếu có action (ví dụ: 'save', 'delete', 'search', 'export', ...):
//   Tự động phân giải theo các quy chuẩn đặt tên phương thức chuẩn MVC:
//   1. Tên chính xác: $action (ví dụ: save())
//   2. Quy chuẩn CamelCase: lcfirst(PascalCase) (ví dụ: saveTpInbound(), getPrintData())
//   3. Quy chuẩn Handler: handle + PascalCase (ví dụ: handleSave())
//   4. Quy chuẩn Action: action + PascalCase (ví dụ: actionSave())
// =========================================================================
if ($action === '' || $action === 'index') {
    if (method_exists($controller, 'index')) {
        $controller->index();
        exit();
    }
    http_response_code(500);
    die("Lỗi MVC: Controller {$controllerName} không chứa phương thức index() để hiển thị giao diện!");
}

// Chuẩn hóa tên hàm tìm kiếm (tổng quát 100% cho tất cả 34 Controller)
$pascalAction = str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $action)));
$camelAction = lcfirst($pascalAction);

$candidates = array_unique([
    $action,
    $camelAction,
    'handle' . $pascalAction,
    'action' . $pascalAction
]);

foreach ($candidates as $method) {
    if (method_exists($controller, $method)) {
        $controller->$method();
        exit();
    }
}

// Báo lỗi minh bạch nếu Controller không hỗ trợ Action được gọi (Tuân thủ Quy tắc Zero Defensive Fallbacks)
http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'success' => false,
    'message' => "Lỗi điều phối (Pure MVC): Controller {$controllerName} không có phương thức xử lý cho action '{$action}'! Các phương thức đã tìm kiếm: " . implode(', ', $candidates)
], JSON_UNESCAPED_UNICODE);
exit();