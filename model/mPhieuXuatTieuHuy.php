<?php
/**
 * =========================================================================
 * MODEL: mPhieuXuatTieuHuy
 * Chức năng: Lập phiếu xuất kho tiêu hủy
 * Use Case: UC 6.6 - Lập phiếu xuất kho tiêu hủy
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
require_once __DIR__ . '/Database.php';

class mPhieuXuatTieuHuy {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL từ Database.php, không cần require!
        $this->conn = Database::getInstance()->getConnection();
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM TRUY VẤN SQL CỦA BẠN TỪ ĐÂY ===
}
