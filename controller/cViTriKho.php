<?php
/**
 * =========================================================================
 * CONTROLLER: cViTriKho
 * Chức năng: Quản lý vị trí hàng hóa
 * Use Case: UC 6.3 - Quản lý vị trí hàng hóa
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cViTriKho {
    private $model;

    public function __construct() {
        // Tự động nhận mViTriKho, không cần require!
        $this->model = new mViTriKho();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vViTriKho.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
