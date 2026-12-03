<?php
/**
 * =========================================================================
 * CONTROLLER: cTonKho
 * Chức năng: Xem báo cáo tồn kho
 * Use Case: UC 2.2 - Xem báo cáo tồn kho
 * Phụ trách: Quản lý kho, Ban giám đốc (Role: VT02 / QuanLyKho, VT07 / BanGiamDoc)
 * Tài liệu: Module 2 (thi gk/module2_sualai_second.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cTonKho {
    private $model;

    public function __construct() {
        // Tự động nhận mTonKho, không cần require!
        $this->model = new mTonKho();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vTonKho.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
