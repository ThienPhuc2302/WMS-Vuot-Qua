<?php
/**
 * =========================================================================
 * CONTROLLER: cDieuPhoiNhapTP
 * Chức năng: Điều phối nhập thành phẩm
 * Use Case: UC 3.1 - Điều phối nhập thành phẩm
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cDieuPhoiNhapTP {
    private $model;

    public function __construct() {
        // Tự động nhận mDieuPhoiNhapTP, không cần require!
        $this->model = new mDieuPhoiNhapTP();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDieuPhoiNhapTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
