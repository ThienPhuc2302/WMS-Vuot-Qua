<?php
/**
 * =========================================================================
 * MODEL: mVaiTro
 * Chức năng: Quản lý vai trò và phân quyền
 * Use Case: UC 2.5 - Quản lý vai trò và phân quyền
 * Phụ trách: Quản trị viên (Role: VT01 / Admin)
 * Tài liệu: Module 2 (thi gk/module2_sualai_second.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mVaiTro {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
