<?php
/**
 * =========================================================================
 * CONTROLLER: cBaoCaoNhapXuat
 * Chức năng: Xem báo cáo thống kê nhập/xuất
 * Use Case: UC 2.1 - Xem báo cáo thống kê nhập/xuất
 * Phụ trách: Quản lý kho, Ban giám đốc (Role: VT02 / QuanLyKho, VT07 / BanGiamDoc)
 * Tài liệu: Module 2 (thi gk/module2_sualai_second.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cBaoCaoNhapXuat {
    private $model;

    public function __construct() {
        // Tự động nhận mBaoCaoNhapXuat, không cần require!
        $this->model = new mBaoCaoNhapXuat();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vBaoCaoNhapXuat.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
