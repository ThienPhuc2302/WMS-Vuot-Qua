<?php
/**
 * =========================================================================
 * MODEL PHỤ TRỢ: mNhomThanhPham (Không có màn hình riêng)
 * Chức năng: Truy vấn danh mục nhóm thành phẩm (bánh quy) phục vụ dropdown & phân loại
 * Use Case liên quan: UC 3.3 (Quản lý thành phẩm), UC 3.4 (Xem báo cáo thống kê)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mNhomThanhPham {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
