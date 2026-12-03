<?php
/**
 * =========================================================================
 * MODEL PHỤ TRỢ: mNhanVien (Không có màn hình riêng)
 * Chức năng: Truy vấn thông tin nhân viên (gán tài khoản, lấy họ tên người lập phiếu)
 * Use Case liên quan: UC 1.5 (Quản lý tài khoản người dùng) & dùng chung toàn hệ thống
 * Tài liệu: Module 1 (thi gk/Module_1_SuaUC1.1.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mNhanVien {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
