<?php
/**
 * =========================================================================
 * CONTROLLER: cPheDuyetXuatBoSung
 * Chức năng: Phê duyệt yêu cầu xuất bổ sung
 * Use Case: UC 4.3 - Phê duyệt yêu cầu xuất bổ sung
 * Phụ trách: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cPheDuyetXuatBoSung {
    private $model;

    public function __construct() {
        // Tự động nhận mPheDuyetXuatBoSung, không cần require!
        $this->model = new mPheDuyetXuatBoSung();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPheDuyetXuatBoSung.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
