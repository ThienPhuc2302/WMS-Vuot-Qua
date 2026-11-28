<?php
/**
 * =========================================================================
 * CONTROLLER: cBaoCaoThongKeTP
 * Chức năng: Xem báo cáo thống kê thành phẩm (Sản lượng nhập, Tồn kho, Cận hạn FEFO, Hao hụt)
 * Use Case: UC 3.4 - Xem báo cáo thống kê
 * Phụ trách: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cBaoCaoThongKeTP {
    private $model;

    public function __construct() {
        // Tự động nhận mBaoCaoThongKeTP, không cần require!
        $this->model = new mBaoCaoThongKeTP();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vBaoCaoThongKeTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
