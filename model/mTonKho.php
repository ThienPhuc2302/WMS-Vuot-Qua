<?php
/**
 * =========================================================================
 * MODEL: mTonKho
 * Chức năng: Xem báo cáo tồn kho
 * Use Case: UC 2.2 - Xem báo cáo tồn kho
 * Phụ trách: Quản lý kho, Ban giám đốc (Role: VT02 / QuanLyKho, VT07 / BanGiamDoc)
 * Tài liệu: Module 2 (thi gk/module2_sualai_second.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mTonKho {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
