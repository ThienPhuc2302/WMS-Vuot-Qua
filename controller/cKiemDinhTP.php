<?php
/**
 * =========================================================================
 * CONTROLLER: cKiemDinhTP
 * Chức năng: Lập biên bản kiểm định thành phẩm
 * Use Case: UC 6.2 - Lập biên bản kiểm định thành phẩm
 * Phụ trách: Bộ phận QC (Role: VT06 / QC)
 * Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cKiemDinhTP {
    private $model;

    public function __construct() {
        // Tự động nhận mKiemDinhTP, không cần require!
        $this->model = new mKiemDinhTP();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vKiemDinhTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
