<?php
/**
 * =========================================================================
 * MODEL: mBaoCaoNhapXuat
 * Chức năng: Xem báo cáo thống kê nhập/xuất
 * Use Case: UC 2.1 - Xem báo cáo thống kê nhập/xuất
 * Phụ trách: Quản lý kho, Ban giám đốc (Role: VT02 / QuanLyKho, VT07 / BanGiamDoc)
 * Tài liệu: Module 2 (thi gk/module2_sualai_second.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mBaoCaoNhapXuat {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
