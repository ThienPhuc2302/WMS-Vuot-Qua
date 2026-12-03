<?php
/**
 * =========================================================================
 * MODEL: mKiemDinhTP
 * Chức năng: Lập biên bản kiểm định thành phẩm
 * Use Case: UC 6.2 - Lập biên bản kiểm định thành phẩm
 * Phụ trách: Bộ phận QC (Role: VT06 / QC)
 * Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mKiemDinhTP {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
