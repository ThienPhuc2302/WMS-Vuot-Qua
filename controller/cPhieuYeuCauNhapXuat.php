<?php
/**
 * =========================================================================
 * CONTROLLER: cPhieuYeuCauNhapXuat
 * Chức năng: Tiếp nhận và quản lý phiếu yêu cầu nhập/xuất kho
 * Use Case: UC 1.1 - Tiếp nhận và quản lý phiếu yêu cầu nhập/xuất kho
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 1 (thi gk/Module_1_SuaUC1.1.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cPhieuYeuCauNhapXuat {
    private $model;

    public function __construct() {
        // Tự động nhận mPhieuYeuCauNhapXuat, không cần require!
        $this->model = new mPhieuYeuCauNhapXuat();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuYeuCauNhapXuat.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
