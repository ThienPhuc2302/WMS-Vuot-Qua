<?php
/**
 * =========================================================================
 * MODEL: mViTriKho
 * Chức năng: Quản lý vị trí hàng hóa
 * Use Case: UC 6.3 - Quản lý vị trí hàng hóa
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
require_once __DIR__ . '/Database.php';

class mViTriKho {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
