<?php
/**
 * =========================================================================
 * CONTROLLER: cDotKiemKe
 * Chức năng: Ban hành kế hoạch đợt kiểm kê
 * Use Case: UC 4.5 - Ban hành kế hoạch đợt kiểm kê
 * Phụ trách: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cDotKiemKe {
    private $model;

    public function __construct() {
        // Tự động nhận mDotKiemKe, không cần require!
        $this->model = new mDotKiemKe();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vDotKiemKe.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
