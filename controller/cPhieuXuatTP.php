<?php
/**
 * =========================================================================
 * CONTROLLER: cPhieuXuatTP
 * Chức năng: Lập phiếu xuất thành phẩm
 * Use Case: UC 4.2 - Lập phiếu xuất thành phẩm
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cPhieuXuatTP {
    private $model;

    public function __construct() {
        // Tự động nhận mPhieuXuatTP, không cần require!
        $this->model = new mPhieuXuatTP();
    }

    public function index() {
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuXuatTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    // === 👉 BẮT ĐẦU VIẾT CÁC HÀM XỬ LÝ NGHIỆP VỤ CỦA BẠN TỪ ĐÂY ===
}
