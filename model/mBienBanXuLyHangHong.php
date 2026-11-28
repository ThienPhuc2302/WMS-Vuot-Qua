<?php
/**
 * =========================================================================
 * MODEL PHỤ TRỢ: mBienBanXuLyHangHong (Không có màn hình riêng)
 * Chức năng: Đọc/ghi biên bản xử lý hàng hư hỏng kèm đề nghị tiêu hủy
 * Use Case liên quan: UC 4.4 (Xử lý hàng hư hỏng/tiêu hủy)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mBienBanXuLyHangHong {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
