<?php
/**
 * =========================================================================
 * MODEL PHỤ TRỢ: mBienBanThieuHang (Không có màn hình riêng)
 * Chức năng: Đọc/ghi biên bản thiếu hàng khi xuất thiếu hoặc duyệt xuất bổ sung
 * Use Case liên quan: UC 4.2 (Lập phiếu xuất TP), UC 4.3 (Phê duyệt xuất bổ sung)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mBienBanThieuHang {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
