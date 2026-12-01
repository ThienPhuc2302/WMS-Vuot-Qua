<?php
/**
 * =========================================================================
 * CONTROLLER: cVaiTro
 * Chức năng: Quản lý vai trò và phân quyền
 * Use Case: UC 2.5 - Quản lý vai trò và phân quyền
 * Phụ trách: Quản trị viên (Role: VT01 / Admin)
 * Tài liệu: Module 2 (thi gk/module2_sualai_second.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cVaiTro {
    private $model;

    public function __construct() {
        // Tự động nhận mVaiTro, không cần require!
        $this->model = new mVaiTro();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vVaiTro.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
