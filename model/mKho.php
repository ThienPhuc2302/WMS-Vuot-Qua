<?php
/**
 * =========================================================================
 * MODEL: mKho
 * Chức năng: Quản lý danh sách kho
 * Use Case: UC 5.1 - Quản lý danh sách kho
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
require_once __DIR__ . '/Database.php';

class mKho {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
