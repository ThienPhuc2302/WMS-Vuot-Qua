<?php
/**
 * =========================================================================
 * CONTROLLER: cTaiKhoan
 * Chức năng: Quản lý tài khoản người dùng
 * Use Case: UC 1.5 - Quản lý tài khoản người dùng
 * Phụ trách: Quản trị viên (Role: VT01 / Admin)
 * Tài liệu: Module 1 (thi gk/Module_1_SuaUC1.1.docx)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cTaiKhoan {
    private $model;

    public function __construct() {
        $this->model = new mTaiKhoan();
    }

    /**
     * Hiển thị danh sách tài khoản người dùng từ CSDL MySQL
     */
    public function index() {
        $dsTaiKhoan = $this->model->getAll();
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vTaiKhoan.php';
        include __DIR__ . '/../view/layout/footer.php';
    }
}