<?php
/**
 * =========================================================================
 * MODEL PHỤ TRỢ: mLoThanhPham (Không có màn hình riêng)
 * Chức năng: Truy vấn & cập nhật trạng thái lô thành phẩm dùng chung
 * Use Case liên quan: UC 3.1 (Điều phối nhập TP), UC 3.2 (Lập phiếu nhập TP), UC 6.2 (Kiểm định TP)
 * Tài liệu: Module 3 & Module 6 (05_Usecase/module 3 test case usecase fix.md, thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mLoThanhPham {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
