<?php
/**
 * =========================================================================
 * MODEL: mPheDuyetXuatBoSung
 * Chức năng: Phê duyệt yêu cầu xuất bổ sung
 * Use Case: UC 4.3 - Phê duyệt yêu cầu xuất bổ sung
 * Phụ trách: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mPheDuyetXuatBoSung {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
