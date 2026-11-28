<?php
/**
 * =========================================================================
 * MODEL: mPhieuXuatTieuHuy
 * Chức năng: Lập phiếu xuất kho tiêu hủy (UC 6.6)
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * CSDL: quanlykho_vuotqua (Bảng: denghitieuhuy, phieuxuatkho, tonkho, vitrikho)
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
