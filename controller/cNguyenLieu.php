<?php
/**
 * =========================================================================
 * CONTROLLER: cNguyenLieu
 * Chức năng: Quản lý nguyên liệu
 * Use Case: UC 1.2 - Quản lý nguyên liệu
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 1 (thi gk/Module_1_SuaUC1.1.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cNguyenLieu {
    private $model;

    public function __construct() {
        // Tự động nhận mNguyenLieu, không cần require!
        $this->model = new mNguyenLieu();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vNguyenLieu.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
