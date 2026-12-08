<?php
/**
 * =========================================================================
 * LỚP KẾT NỐI CƠ SỞ DỮ LIỆU MYSQL (DATABASE SINGLETON)
 * =========================================================================
 * - Design Pattern Singleton: chỉ tạo duy nhất 1 kết nối PDO trong vòng đời request.
 * - Thông số kết nối đọc từ config/env.php (tách LOCAL / PRODUCTION).
 * - Múi giờ Việt Nam đồng bộ cả PHP (Asia/Ho_Chi_Minh) lẫn phiên MySQL (+07:00).
 * - PRODUCTION: tắt hiển thị lỗi, ghi log vào storage/logs/php_error.log,
 *   mọi lỗi SQL được ghi log đầy đủ nhưng chỉ trả ra trình duyệt thông báo
 *   chung kèm mã tra cứu (không lộ câu SQL, tên bảng, stack trace).
 * =========================================================================
 */

$__envFile = __DIR__ . '/env.php';
if (!is_file($__envFile)) {
    http_response_code(500);
    die('Lỗi cấu hình: Thiếu file config/env.php. Hãy sao chép config/env.example.php thành config/env.php và điền thông tin CSDL.');
}
require_once $__envFile;
unset($__envFile);

foreach (['APP_ENV', 'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $__requiredKey) {
    if (!defined($__requiredKey)) {
        http_response_code(500);
        die("Lỗi cấu hình: config/env.php chưa khai báo hằng số {$__requiredKey}.");
    }
}
unset($__requiredKey);

// ---------------------------------------------------------------------------
// 1. MÚI GIỜ VIỆT NAM CHO PHP
// ---------------------------------------------------------------------------
date_default_timezone_set('Asia/Ho_Chi_Minh');

// ---------------------------------------------------------------------------
// 2. CHẾ ĐỘ HIỂN THỊ / GHI LOG LỖI THEO MÔI TRƯỜNG
// ---------------------------------------------------------------------------
$__logDir = dirname(__DIR__) . '/storage/logs';
if (!is_dir($__logDir)) {
    @mkdir($__logDir, 0755, true);
}
ini_set('log_errors', '1');
if (is_dir($__logDir) && is_writable($__logDir)) {
    ini_set('error_log', $__logDir . '/php_error.log');
}
unset($__logDir);

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);

    // Lỗi chưa được bắt (uncaught) -> ghi log đầy đủ, chỉ hiển thị thông báo chung.
    set_exception_handler(function (Throwable $e) {
        $ref = strtoupper(bin2hex(random_bytes(4)));
        error_log("[UNCAUGHT {$ref}] " . get_class($e) . ': ' . $e->getMessage()
            . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());

        if (!headers_sent()) {
            http_response_code(500);
        }
        $msg = "Hệ thống đang gặp sự cố. Vui lòng thử lại sau hoặc liên hệ Quản trị viên (Mã tra cứu: {$ref}).";
        $wantsJson = (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest')
            || (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false);
        if ($wantsJson) {
            if (!headers_sent()) {
                header('Content-Type: application/json; charset=utf-8');
            }
            echo json_encode(['success' => false, 'message' => $msg], JSON_UNESCAPED_UNICODE);
        } else {
            echo "<div style='font-family:Arial,sans-serif;max-width:600px;margin:40px auto;padding:25px;"
               . "border:2px solid #e11d48;border-radius:12px;background:#fff1f2;color:#9f1239;'>"
               . "<h2 style='margin-top:0;'>⚠️ Lỗi hệ thống</h2><p>" . htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') . "</p>"
               . "<p><a href='index.php' style='color:#be123c;font-weight:bold;'>Quay lại trang chủ</a></p></div>";
        }
        exit(1);
    });
} else {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
}

/**
 * Ngoại lệ CSDL đã được làm sạch thông điệp cho môi trường PRODUCTION.
 * Vẫn kế thừa PDOException và giữ nguyên SQLSTATE (getCode) + errorInfo,
 * nên các khối catch (PDOException) / kiểm tra mã 23000 hiện có vẫn hoạt động.
 */
class SafeDatabaseException extends PDOException {
    public function __construct(string $message, $sqlState, ?array $errorInfo, ?Throwable $previous = null) {
        parent::__construct($message, 0, $previous);
        $this->code = $sqlState;
        $this->errorInfo = $errorInfo;
    }
}

/**
 * PDOStatement bọc lỗi: ở PRODUCTION, lỗi khi execute() được ghi log đầy đủ
 * rồi ném lại ngoại lệ với thông điệp an toàn (không swallow lỗi).
 */
class SafePDOStatement extends PDOStatement {
    protected function __construct() {}

    public function execute(?array $params = null): bool {
        try {
            return parent::execute($params);
        } catch (PDOException $e) {
            throw Database::sanitizeException($e, $this->queryString);
        }
    }
}

/**
 * PDO bọc lỗi cho prepare() / query() / exec().
 */
class SafePDO extends PDO {
    public function prepare(string $query, array $options = []): PDOStatement|false {
        try {
            return parent::prepare($query, $options);
        } catch (PDOException $e) {
            throw Database::sanitizeException($e, $query);
        }
    }

    /**
     * PDO::query có 4 overload trong stub PHP nên extension IDE báo nhầm PHP2439;
     * chữ ký dưới đây khớp chính xác ReflectionMethod('PDO', 'query') của PHP 8.x.
     *
     * @suppress PHP2439
     */
    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
        try {
            return $fetchMode === null
                ? parent::query($query)
                : parent::query($query, $fetchMode, ...$fetchModeArgs);
        } catch (PDOException $e) {
            throw Database::sanitizeException($e, $query);
        }
    }

    public function exec(string $statement): int|false {
        try {
            return parent::exec($statement);
        } catch (PDOException $e) {
            throw Database::sanitizeException($e, $statement);
        }
    }
}

class Database {
    private static $instance = null;
    private $conn = null;

    private $host = DB_HOST;
    private $db_name = DB_NAME;
    private $username = DB_USER;
    private $password = DB_PASS;

    // Ngăn chặn việc khởi tạo đối tượng trực tiếp từ bên ngoài bằng "new Database()"
    private function __construct() {
        try {
            $this->conn = new SafePDO(
                'mysql:host=' . $this->host . ';dbname=' . $this->db_name . ';charset=utf8mb4',
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    PDO::ATTR_STATEMENT_CLASS    => [SafePDOStatement::class, []],
                ]
            );
            // Đồng bộ bảng mã & múi giờ Việt Nam cho phiên MySQL ngay sau khi kết nối
            $this->conn->exec("SET NAMES utf8mb4");
            $this->conn->exec("SET time_zone = '+07:00'");
        } catch (PDOException $e) {
            $detail = 'LỖI KẾT NỐI CƠ SỞ DỮ LIỆU MYSQL (' . $this->db_name . '): ' . $e->getMessage();
            error_log($detail);
            if (APP_ENV === 'production') {
                $ref = strtoupper(bin2hex(random_bytes(4)));
                error_log("[DB_CONNECT {$ref}] " . $detail);
                throw new Exception("Không thể kết nối cơ sở dữ liệu. Vui lòng liên hệ Quản trị viên (Mã tra cứu: {$ref}).", 0, $e);
            }
            throw new Exception($detail, (int)$e->getCode(), $e);
        }
    }

    /**
     * LOCAL: trả lại nguyên ngoại lệ gốc (hiển thị đúng thông điệp MySQL để sửa ngay).
     * PRODUCTION: ghi log chi tiết (SQLSTATE, thông điệp, câu SQL) và trả về ngoại lệ an toàn.
     */
    public static function sanitizeException(PDOException $e, ?string $sql = null): PDOException {
        if (APP_ENV !== 'production' || $e instanceof SafeDatabaseException) {
            return $e;
        }
        $ref = strtoupper(bin2hex(random_bytes(4)));
        error_log("[SQL_ERROR {$ref}] SQLSTATE " . $e->getCode() . ': ' . $e->getMessage()
            . ($sql !== null ? "\nSQL: " . preg_replace('/\s+/', ' ', $sql) : '')
            . "\n" . $e->getTraceAsString());
        return new SafeDatabaseException(
            "Lỗi truy vấn cơ sở dữ liệu. Vui lòng liên hệ Quản trị viên (Mã tra cứu: {$ref}).",
            $e->getCode(),
            $e->errorInfo,
            $e
        );
    }

    // Mẫu Singleton: Trả về thể hiện duy nhất của Database
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    // Trả về đối tượng kết nối PDO
    public function getConnection() {
        return $this->conn;
    }

    // Chặn sao chép đối tượng (clone)
    private function __clone() {}

    // Chặn deserialize đối tượng
    public function __wakeup() {
        throw new Exception("Không thể deserialize một đối tượng Singleton.");
    }
}
