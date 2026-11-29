<?php
/**
 * =========================================================================
 * CONTROLLER: cXuLyChenhLech
 * Chức năng: Xử lý chênh lệch sau kiểm kê
 * Use Case: UC 5.3 - Xử lý chênh lệch sau kiểm kê
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cXuLyChenhLech {
    private $model;

    public function __construct() {
        // Tự động nhận mXuLyChenhLech, không cần require!
        $this->model = new mXuLyChenhLech();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vXuLyChenhLech.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
