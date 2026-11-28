<?php
/**
 * =========================================================================
 * MODEL: mDotKiemKe
 * Chức năng: Ban hành kế hoạch đợt kiểm kê (UC 4.5)
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * CSDL: quanlykho_vuotqua (Bảng: dotkiemke, kho, tonkho, taikhoan)
 * =========================================================================
 */
require_once __DIR__ . '/Database.php';

class mDotKiemKe {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
