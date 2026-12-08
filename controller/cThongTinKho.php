<?php
/**
 * =========================================================================
 * CONTROLLER: cThongTinKho
 * Chức năng: Trang Thông tin kho phụ trách cho Nhân viên kho (VT03)
 * =========================================================================
 */
class cThongTinKho {
    private $model;

    public function __construct() {
        $this->model = new mThongTinKho();
    }

    public function index() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;
        if (!$user) {
            header("Location: index.php?page=trangchu&error=unauthorized");
            exit();
        }

        $maKho = trim((string)($user['maKho'] ?? ''));
        $khoInfo = null;
        $dsNhanSu = [];
        $viecCanLam = ['lenhChoNhap' => 0, 'lenhChoXuat' => 0, 'deNghiTieuHuy' => 0];
        $thongKeViTri = ['tongKe' => 0, 'trong' => 0, 'dangChua' => 0, 'day' => 0, 'khoaBaoTri' => 0];
        $dsLoTonKho = [];

        if ($maKho !== '') {
            $khoInfo = $this->model->getKhoInfo($maKho);
            if ($khoInfo) {
                $dsNhanSu = $this->model->getNhanSuKho($maKho);
                $viecCanLam = $this->model->getViecCanLam($maKho);
                $thongKeViTri = $this->model->getThongKeViTri($maKho);
                $dsLoTonKho = $this->model->getDanhSachLoTonKho($maKho);
            }
        }

        // Xác định đường dẫn điều hướng từng thẻ việc cần làm theo loại kho
        $loaiKho = trim((string)($khoInfo['loaiKho'] ?? ($user['loaiKho'] ?? '')));
        if ($loaiKho === 'Kho Thành phẩm') {
            $urlNhap = 'index.php?page=vPhieuNhapTP';
            $urlXuat = 'index.php?page=vPhieuXuatTP';
        } elseif ($loaiKho === 'Kho Hàng lỗi') {
            $urlNhap = 'index.php?page=vPhieuNhapNL';
            $urlXuat = 'index.php?page=vPhieuXuatTieuHuy';
        } else {
            $urlNhap = 'index.php?page=vPhieuNhapNL';
            $urlXuat = 'index.php?page=vPhieuXuatNL';
        }
        $urlTieuHuy = 'index.php?page=vPhieuXuatTieuHuy';

        $page = 'vThongTinKho';
        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vThongTinKho.php';
        include __DIR__ . '/../view/layout/footer.php';
    }
}
