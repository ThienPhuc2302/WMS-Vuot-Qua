<?php
/**
 * =========================================================================
 * MODEL: mPhieuYeuCauNhapXuat
 * Chức năng: Tiếp nhận và quản lý phiếu yêu cầu nhập/xuất kho
 * Use Case: UC 1.1 - Tiếp nhận và quản lý phiếu yêu cầu nhập/xuất kho
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 1 (thi gk/Module_1_SuaUC1.1.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
require_once __DIR__ . '/Database.php';

class mPhieuYeuCauNhapXuat {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
