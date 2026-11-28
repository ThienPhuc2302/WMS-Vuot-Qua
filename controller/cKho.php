<?php
/**
 * =========================================================================
 * CONTROLLER: cKho
 * Chức năng: Quản lý danh sách kho (UC 5.1)
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * =========================================================================
 */
/**
 * =========================================================================
 * CONTROLLER: cKho
 * Chức năng: Quản lý danh sách kho (UC 5.1)
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * =========================================================================
 */
class cKho {
    private $model;

    public function __construct() {
        // Tự động nhận mKho, không cần require!
        $this->model = new mKho();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vKho.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
