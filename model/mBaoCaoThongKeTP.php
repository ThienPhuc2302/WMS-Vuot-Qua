<?php
/**
 * =========================================================================
 * MODEL: mBaoCaoThongKeTP
 * Chức năng: Truy vấn số liệu thống kê sản lượng nhập, tồn kho, cận hạn FEFO & chênh lệch thành phẩm
 * Use Case: UC 3.4 - Xem báo cáo thống kê
 * Phụ trách: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mBaoCaoThongKeTP {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
