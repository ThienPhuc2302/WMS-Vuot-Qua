<?php
/**
 * =========================================================================
 * CONTROLLER: cDieuPhoiNhapNL
 * Chức năng: Điều phối nhập nguyên liệu
 * Use Case: UC 1.3 - Điều phối nhập nguyên liệu
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 1 (thi gk/Module_1_SuaUC1.1.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cDieuPhoiNhapNL {
    private $model;

    public function __construct() {
        // Tự động nhận mDieuPhoiNhapNL, không cần require!
        $this->model = new mDieuPhoiNhapNL();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDieuPhoiNhapNL.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
