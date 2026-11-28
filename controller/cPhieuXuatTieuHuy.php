<?php
/**
 * =========================================================================
 * CONTROLLER: cPhieuXuatTieuHuy
 * Chức năng: Lập phiếu xuất kho tiêu hủy
 * Use Case: UC 6.6 - Lập phiếu xuất kho tiêu hủy
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cPhieuXuatTieuHuy {
    private $model;

    public function __construct() {
        // Tự động nhận mPhieuXuatTieuHuy, không cần require!
        $this->model = new mPhieuXuatTieuHuy();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuXuatTieuHuy.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
