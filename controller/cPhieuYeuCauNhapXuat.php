<?php
/**
 * =========================================================================
 * CONTROLLER: cPhieuYeuCauNhapXuat
 * Chức năng: Tiếp nhận và quản lý phiếu yêu cầu nhập/xuất kho (UC 1.1)
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Nguyên tắc: 100% Real MySQL Data - Pure MVC Action Dispatcher
 * =========================================================================
 */

class cPhieuYeuCauNhapXuat {
    private $model;

    public function __construct() {
        $this->model = new mPhieuYeuCauNhapXuat();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN001)
     */
    private function checkPermission(string $requiredCap = 'xem'): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            return false;
        }

        $perms = $_SESSION['permissions'] ?? PermissionHelper::getRolePermissions($user['maVaiTro']);
        $cnPerm = $perms['CN001'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        if ($requiredCap === 'approve') {
            return !empty($cnPerm['sua']) || !empty($cnPerm['duyet']);
        }
        if ($requiredCap === 'cancel') {
            return !empty($cnPerm['xoa']) || !empty($cnPerm['sua']);
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Hiển thị giao diện chính UC 1.1
     */
    public function index() {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $dsPhieuNhap  = $this->model->getDSPhieuYeuCauNhap();
        $dsPhieuXuat  = $this->model->getDSPhieuYeuCauXuat();
        $dsXuatBoSung = $this->model->getDSYeuCauXuatBoSung();
        $currentUser  = $_SESSION['user'] ?? null;
        $zipEnabled   = class_exists('ZipArchive');

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vPhieuYeuCauNhapXuat.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * GET JSON: Trả về dữ liệu của 1 tab ('nhap' hoặc 'xuat') theo chuẩn View gọi action=getList
     */
    public function getList() {
        header('Content-Type: application/json; charset=utf-8');
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền xem danh sách phiếu yêu cầu (CN001)!'], JSON_UNESCAPED_UNICODE);
            return;
        }
        try {
            $rawTab = $_GET['tab'] ?? 'nhap';
            if ($rawTab === 'xuat') {
                $data = $this->model->getDSPhieuYeuCauXuat();
            } elseif ($rawTab === 'bosung') {
                $data = $this->model->getDSYeuCauXuatBoSung();
            } else {
                $data = $this->model->getDSPhieuYeuCauNhap();
            }
            echo json_encode([
                'success' => true,
                'data'    => $data
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * GET JSON: Trả về dữ liệu mới nhất để cập nhật bảng mượt không cần reload trang
     */
    public function getData() {
        header('Content-Type: application/json; charset=utf-8');
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền truy cập dữ liệu phiếu yêu cầu (CN001)!'], JSON_UNESCAPED_UNICODE);
            return;
        }
        try {
            echo json_encode([
                'success'      => true,
                'dsPhieuNhap'  => $this->model->getDSPhieuYeuCauNhap(),
                'dsPhieuXuat'  => $this->model->getDSPhieuYeuCauXuat(),
                'dsXuatBoSung' => $this->model->getDSYeuCauXuatBoSung()
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * GET JSON: Lấy chi tiết 1 phiếu yêu cầu (header + items) cho modal rà soát/duyệt
     */
    public function getDetail() {
        header('Content-Type: application/json; charset=utf-8');
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền xem chi tiết phiếu yêu cầu (CN001)!'], JSON_UNESCAPED_UNICODE);
            return;
        }
        try {
            $tab = ($_GET['tab'] ?? 'nhap') === 'xuat' ? 'xuat' : 'nhap';
            $maPhieu = trim((string)($_GET['maPhieu'] ?? ''));

            if ($maPhieu === '') {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'message' => 'Thiếu mã phiếu yêu cầu'
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $list = ($tab === 'xuat')
                ? $this->model->getDSPhieuYeuCauXuat()
                : $this->model->getDSPhieuYeuCauNhap();

            $found = null;
            foreach ($list as $item) {
                if (($item['maPhieuYeuCau'] ?? '') === $maPhieu) {
                    $found = $item;
                    break;
                }
            }

            if ($found === null) {
                http_response_code(404);
                echo json_encode([
                    'success' => false,
                    'message' => 'Không tìm thấy phiếu yêu cầu ' . $maPhieu
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            echo json_encode([
                'success' => true,
                'header'  => $found,
                'items'   => $found['dsChiTiet'] ?? []
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * POST JSON: Duyệt phiếu từ 'Chờ xác nhận' sang 'Chờ kiểm định' (Nhập) hoặc 'Chờ điều phối' (Xuất)
     */
    public function approve() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Chỉ hỗ trợ phương thức POST.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            if (!$this->checkPermission('approve')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền xác nhận duyệt phiếu yêu cầu (CN001)!'], JSON_UNESCAPED_UNICODE);
                return;
            }

            $loaiPhieu = trim((string)($_POST['loaiPhieu'] ?? $_POST['tab'] ?? ''));
            $maPhieu   = trim((string)($_POST['maPhieuYeuCau'] ?? $_POST['maPhieu'] ?? ''));

            $res = $this->model->duyetPhieuYeuCau($loaiPhieu, $maPhieu);
            echo json_encode([
                'success'       => true,
                'message'       => $res['message'],
                'maPhieuYeuCau' => $res['maPhieuYeuCau'],
                'trangThaiMoi'  => $res['trangThaiMoi'],
                'dsPhieuNhap'   => $this->model->getDSPhieuYeuCauNhap(),
                'dsPhieuXuat'   => $this->model->getDSPhieuYeuCauXuat()
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    public function duyetPhieu() {
        $this->approve();
    }

    /**
     * POST JSON: Hủy phiếu khi còn ở trạng thái 'Chờ xác nhận'
     */
    public function cancel() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Chỉ hỗ trợ phương thức POST.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            if (!$this->checkPermission('cancel')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền hủy phiếu yêu cầu (CN001)!'], JSON_UNESCAPED_UNICODE);
                return;
            }

            $loaiPhieu = trim((string)($_POST['loaiPhieu'] ?? $_POST['tab'] ?? ''));
            $maPhieu   = trim((string)($_POST['maPhieuYeuCau'] ?? $_POST['maPhieu'] ?? ''));
            $lyDoHuy   = trim((string)($_POST['lyDoHuy'] ?? ''));

            $res = $this->model->huyPhieuYeuCau($loaiPhieu, $maPhieu, $lyDoHuy);
            echo json_encode([
                'success'       => true,
                'message'       => $res['message'],
                'maPhieuYeuCau' => $res['maPhieuYeuCau'],
                'trangThaiMoi'  => $res['trangThaiMoi'],
                'dsPhieuNhap'   => $this->model->getDSPhieuYeuCauNhap(),
                'dsPhieuXuat'   => $this->model->getDSPhieuYeuCauXuat()
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    public function huyPhieu() {
        $this->cancel();
    }

    /**
     * POST multipart/form-data (JSON): Import file .xlsx hoặc .csv tạo phiếu ở trạng thái 'Chờ xác nhận'
     */
    public function importExcel() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Chỉ hỗ trợ phương thức POST.'], JSON_UNESCAPED_UNICODE);
                return;
            }

            if (!$this->checkPermission('them')) {
                http_response_code(403);
                echo json_encode(['success' => false, 'message' => 'Lỗi phân quyền: Bạn không có quyền import phiếu yêu cầu (CN001)!'], JSON_UNESCAPED_UNICODE);
                return;
            }

            $loaiImport = strtolower(trim((string)($_POST['loaiImport'] ?? $_POST['loai_import'] ?? '')));
            if ($loaiImport === 'xuat_bo_sung') {
                $loaiImport = 'xuat_bs';
            }
            if (!in_array($loaiImport, ['nhap_nl', 'nhap_tp', 'xuat_nl', 'xuat_tp', 'xuat_bs'], true)) {
                throw new Exception("Vui lòng chọn loại biểu mẫu Import hợp lệ.");
            }

            $fileInfo = $_FILES['excelFile'] ?? $_FILES['excel_file'] ?? null;
            if (empty($fileInfo) || ($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new Exception("Vui lòng chọn file Excel (.xlsx) hoặc CSV (.csv) hợp lệ để tải lên.");
            }

            $tmpPath  = $fileInfo['tmp_name'];
            $origName = (string)($fileInfo['name'] ?? '');
            $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

            if (!in_array($ext, ['xlsx', 'csv'], true)) {
                throw new Exception("Chỉ hỗ trợ định dạng .xlsx hoặc .csv (file tải lên là .{$ext}).");
            }

            $rawMatrix = ($ext === 'xlsx') ? $this->parseXlsx($tmpPath) : $this->parseCsv($tmpPath);
            if (count($rawMatrix) < 2) {
                throw new Exception("File không có dữ liệu (cần ít nhất 1 dòng tiêu đề và 1 dòng dữ liệu).");
            }

            $parsedRows = $this->mapMatrixByType($loaiImport, $rawMatrix);
            $nguoiTiepNhanMaNV = trim((string)($_SESSION['user']['maNV'] ?? ''));
            if ($nguoiTiepNhanMaNV === '') {
                throw new Exception("Phiên đăng nhập không hợp lệ (thiếu mã nhân viên).");
            }
            $nguoiTiepNhan = trim((string)($_SESSION['user']['hoTen'] ?? $_SESSION['user']['tenDangNhap'] ?? $nguoiTiepNhanMaNV));

            if ($loaiImport === 'nhap_nl') {
                $res = $this->model->importPhieuNhap('nguyenlieu', $parsedRows, $nguoiTiepNhan, $origName);
            } elseif ($loaiImport === 'nhap_tp') {
                $res = $this->model->importPhieuNhap('thanhpham', $parsedRows, $nguoiTiepNhan, $origName);
            } elseif ($loaiImport === 'xuat_nl') {
                $res = $this->model->importPhieuXuat('nguyenlieu', $parsedRows, $nguoiTiepNhan);
            } elseif ($loaiImport === 'xuat_tp') {
                $res = $this->model->importPhieuXuat('thanhpham', $parsedRows, $nguoiTiepNhan);
            } else {
                $res = $this->model->importXuatBoSung($parsedRows, $nguoiTiepNhanMaNV, $origName);
            }

            echo json_encode([
                'success'     => true,
                'message'     => $res['message'],
                'dsMaPhieu'   => $res['dsMaPhieu'],
                'dsPhieuNhap' => $this->model->getDSPhieuYeuCauNhap(),
                'dsPhieuXuat' => $this->model->getDSPhieuYeuCauXuat()
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * GET: Tải xuống file mẫu CSV (UTF-8 BOM, mở trực tiếp bằng Excel)
     */
    public function downloadTemplate() {
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Lỗi phân quyền: Bạn không có quyền tải biểu mẫu (CN001)!';
            return;
        }

        $type = strtolower(trim((string)($_GET['type'] ?? 'nhap_nl')));
        if ($type === 'xuat_bo_sung') {
            $type = 'xuat_bs';
        }
        $templates = [
            'nhap_nl' => [
                'filename' => 'Mau_Import_Nhap_NguyenLieu.csv',
                'headers'  => ['maChungTuGoc', 'maNCC', 'ngayGiaoDuKien', 'maNL', 'soLuong', 'donViTinh', 'quyCachDongGoi', 'maLo', 'ngaySanXuat', 'hanSuDung'],
                'sample'   => [
                    ['PO-NCC01-20261203', 'NCC01', '2026-12-05', 'NL001', '1200', 'Kg', 'Bao PP 25kg (48 bao)', '', '2026-11-28', '2027-05-28'],
                    ['PO-NCC01-20261203', 'NCC01', '2026-12-05', 'NL002', '800', 'Kg', 'Bao PP 25kg (32 bao)', '', '2026-11-29', '2027-05-29']
                ]
            ],
            'nhap_tp' => [
                'filename' => 'Mau_Import_Nhap_ThanhPham.csv',
                'headers'  => ['maChungTuGoc', 'maKeHoach', 'ngayGiaoDuKien', 'maTP', 'soLuong', 'donViTinh', 'quyCachDongGoi', 'maLo', 'ngaySanXuat', 'hanSuDung'],
                'sample'   => [
                    ['SX-PX1-20261203', 'KHSX2026110105', '2026-12-04', 'TP001', '600', 'Hộp', '24 hộp/thùng', '', '2026-12-02', '2027-06-02'],
                    ['SX-PX1-20261203', 'KHSX2026110105', '2026-12-04', 'TP002', '350', 'Hộp', '12 hộp/thùng', '', '2026-12-02', '2027-06-02']
                ]
            ],
            'xuat_nl' => [
                'filename' => 'Mau_Import_Xuat_NguyenLieu.csv',
                'headers'  => ['maNhomPhieu', 'maKeHoach', 'donViNhan', 'nguoiYeuCau', 'lyDoXuat', 'maNL', 'soLuong', 'donViTinh'],
                'sample'   => [
                    ['DX-PX1-01', 'KHSX2026110105', 'Phân xưởng nướng bánh số 1', 'Quản đốc Nguyễn Văn Hùng', 'Cấp nguyên liệu ca sáng tháng 12', 'NL001', '500', 'Kg'],
                    ['DX-PX1-01', 'KHSX2026110105', 'Phân xưởng nướng bánh số 1', 'Quản đốc Nguyễn Văn Hùng', 'Cấp nguyên liệu ca sáng tháng 12', 'NL003', '200', 'Kg']
                ]
            ],
            'xuat_tp' => [
                'filename' => 'Mau_Import_Xuat_ThanhPham.csv',
                'headers'  => ['maNhomPhieu', 'donViNhan', 'nguoiYeuCau', 'lyDoXuat', 'maTP', 'soLuong', 'donViTinh'],
                'sample'   => [
                    ['DH-COOP-1203', 'Hệ thống Siêu thị Co.opmart TP.HCM', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn hàng tuần 49', 'TP001', '300', 'Hộp'],
                    ['DH-COOP-1203', 'Hệ thống Siêu thị Co.opmart TP.HCM', 'Trưởng phòng KD Phạm Thu Hà', 'Giao đơn hàng tuần 49', 'TP004', '250', 'Gói']
                ]
            ],
            'xuat_bs' => [
                'filename' => 'Mau_Import_DeNghi_XuatBoSung.csv',
                'headers'  => ['maChungTuGoc', 'maPXKGoc', 'ngayYeuCau', 'nguoiYeuCau', 'maTP', 'soLuongXuatBoSung', 'lyDoYeuCau', 'ghiChu'],
                'sample'   => [
                    ['YCBS-COOP-20261203', 'PXK_20261026_002', '2026-12-03', 'NV003', 'TP001', '5', 'Xuất bù 5 hộp Danisa 200g thiếu do móp nắp khi bốc xếp', 'Đính kèm biên bản thiếu hàng BBTH_20261026_001']
                ]
            ]
        ];

        $tpl = $templates[$type] ?? $templates['nhap_nl'];
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $tpl['filename'] . '"');
        echo "\xEF\xBB\xBF"; // UTF-8 BOM cho Excel Windows hiển thị chuẩn tiếng Việt
        $out = fopen('php://output', 'w');
        fputcsv($out, $tpl['headers']);
        foreach ($tpl['sample'] as $line) {
            fputcsv($out, $line);
        }
        fclose($out);
    }

    // ==================== PARSER FILE CSV & XLSX THUẦN PHP ====================

    private function parseCsv(string $filePath): array {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new Exception("Không thể đọc nội dung file CSV tải lên.");
        }
        // Xóa UTF-8 BOM nếu có
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split('/\r\n|\r|\n/', $content);

        // Tự nhận diện dấu phân cách (dấu phẩy hoặc chấm phẩy do Excel vùng VN xuất ra)
        $firstLine = $lines[0] ?? '';
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';

        $matrix = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $row = str_getcsv($line, $delimiter);
            if (count(array_filter($row, fn($v) => trim((string)$v) !== '')) > 0) {
                $matrix[] = $row;
            }
        }
        return $matrix;
    }

    private function readZipEntries(string $filePath, array $wantedNames): array {
        $results = [];
        if (class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($filePath) !== true) {
                throw new Exception("Không thể mở file .xlsx. File có thể bị hỏng hoặc không đúng chuẩn Excel.");
            }
            foreach ($wantedNames as $name) {
                $content = $zip->getFromName($name);
                if ($content !== false) {
                    $results[$name] = $content;
                }
            }
            $zip->close();
            return $results;
        }

        // Pure-PHP PKZIP reader (không phụ thuộc extension=zip)
        $data = @file_get_contents($filePath);
        if ($data === false || strlen($data) < 22) {
            throw new Exception("Không thể đọc dữ liệu file .xlsx tải lên.");
        }
        $eocdPos = strrpos($data, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            throw new Exception("File .xlsx không đúng định dạng ZIP chuẩn.");
        }

        $eocd = unpack('vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset/vcommentLen', substr($data, $eocdPos + 4, 18));
        $pos = $eocd['cdOffset'];
        $wantedMap = array_flip($wantedNames);

        for ($i = 0; $i < $eocd['totalEntries']; $i++) {
            if (substr($data, $pos, 4) !== "\x50\x4b\x01\x02") {
                break;
            }
            $hdr = unpack('vverMade/vverNeed/vflag/vmethod/vmtime/vmdate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vintAttr/VextAttr/VlocalOffset', substr($data, $pos + 4, 42));
            $name = substr($data, $pos + 46, $hdr['nameLen']);
            $pos += 46 + $hdr['nameLen'] + $hdr['extraLen'] + $hdr['commentLen'];

            if (!isset($wantedMap[$name])) {
                continue;
            }

            $lPos = $hdr['localOffset'];
            if (substr($data, $lPos, 4) !== "\x50\x4b\x03\x04") {
                continue;
            }
            $lHdr = unpack('vnameLen/vextraLen', substr($data, $lPos + 26, 4));
            $payloadOffset = $lPos + 30 + $lHdr['nameLen'] + $lHdr['extraLen'];
            $payload = substr($data, $payloadOffset, $hdr['compSize']);

            if ($hdr['method'] === 0) {
                $results[$name] = $payload;
            } elseif ($hdr['method'] === 8) {
                $inflated = @gzinflate($payload);
                if ($inflated !== false) {
                    $results[$name] = $inflated;
                }
            }
        }
        return $results;
    }

    private function parseXlsx(string $filePath): array {
        $entries = $this->readZipEntries($filePath, ['xl/sharedStrings.xml', 'xl/worksheets/sheet1.xml']);

        $sharedStrings = [];
        if (isset($entries['xl/sharedStrings.xml'])) {
            $xml = @simplexml_load_string($entries['xl/sharedStrings.xml']);
            if ($xml) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string)$si->t;
                    } else {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string)$r->t;
                        }
                        $sharedStrings[] = $text;
                    }
                }
            }
        }

        if (!isset($entries['xl/worksheets/sheet1.xml'])) {
            throw new Exception("Không tìm thấy trang tính đầu tiên (sheet1) trong file .xlsx.");
        }

        $xml = @simplexml_load_string($entries['xl/worksheets/sheet1.xml']);
        if (!$xml || !isset($xml->sheetData->row)) {
            throw new Exception("File Excel không chứa dữ liệu hợp lệ.");
        }

        $matrix = [];
        foreach ($xml->sheetData->row as $rowNode) {
            $rowArr = [];
            foreach ($rowNode->c as $cell) {
                $ref = (string)$cell['r'];
                $colLetters = preg_replace('/[^A-Z]/', '', strtoupper($ref));
                $colIdx = $this->colLettersToIndex($colLetters);
                $type = (string)$cell['t'];

                if ($type === 's') {
                    $idx = (int)$cell->v;
                    $val = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $val = (string)$cell->is->t;
                    } else {
                        $val = '';
                        if (isset($cell->is->r)) {
                            foreach ($cell->is->r as $r) {
                                $val .= (string)$r->t;
                            }
                        }
                    }
                } elseif ($type === 'str') {
                    $val = (string)($cell->v ?? '');
                } else {
                    $val = (string)($cell->v ?? '');
                }
                $rowArr[$colIdx] = trim($val);
            }

            if (!empty($rowArr)) {
                $maxCol = max(array_keys($rowArr));
                $normalized = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $normalized[] = $rowArr[$i] ?? '';
                }
                if (count(array_filter($normalized, fn($v) => $v !== '')) > 0) {
                    $matrix[] = $normalized;
                }
            }
        }
        return $matrix;
    }

    private function colLettersToIndex(string $letters): int {
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $index - 1);
    }

    /**
     * Ánh xạ các cột từ file Excel/CSV sang cấu trúc chuẩn của Model (hỗ trợ khớp theo tên cột tiêu đề)
     */
    private function mapMatrixByType(string $loaiImport, array $matrix): array {
        $headerRow = array_shift($matrix);
        $colMap = [];
        foreach ($headerRow as $idx => $name) {
            $key = strtolower(trim((string)$name));
            if ($key !== '') {
                $colMap[$key] = $idx;
            }
        }

        $get = function (array $cols, array $names, ?int $fallbackIdx = null) use ($colMap): string {
            foreach ($names as $n) {
                $k = strtolower($n);
                if (isset($colMap[$k])) {
                    return trim((string)($cols[$colMap[$k]] ?? ''));
                }
            }
            if ($fallbackIdx !== null) {
                return trim((string)($cols[$fallbackIdx] ?? ''));
            }
            return '';
        };

        $hasCol = function (array $names) use ($colMap): bool {
            foreach ($names as $n) {
                if (isset($colMap[strtolower($n)])) {
                    return true;
                }
            }
            return false;
        };

        // Kiểm tra file có khớp với loại chứng từ người dùng đã chọn hay không
        if ($loaiImport === 'nhap_nl' && ($hasCol(['maTP']) || $hasCol(['xuongYeuCau']) || $hasCol(['maPXKGoc']))) {
            throw new Exception("Cấu trúc file không khớp loại 'Nhập Nguyên liệu'. Vui lòng chọn đúng Loại chứng từ tương ứng với file.");
        }
        if ($loaiImport === 'nhap_tp' && ($hasCol(['maNL']) || $hasCol(['maNCC']) || $hasCol(['xuongYeuCau']) || $hasCol(['maPXKGoc']))) {
            throw new Exception("Cấu trúc file không khớp loại 'Nhập Thành phẩm'. Vui lòng chọn đúng Loại chứng từ tương ứng với file.");
        }
        if ($loaiImport === 'xuat_nl' && ($hasCol(['maTP']) || $hasCol(['maNCC']) || $hasCol(['maPXKGoc']))) {
            throw new Exception("Cấu trúc file không khớp loại 'Xuất Nguyên liệu'. Vui lòng chọn đúng Loại chứng từ tương ứng với file.");
        }
        if ($loaiImport === 'xuat_tp' && ($hasCol(['maNL']) || $hasCol(['maNCC']) || $hasCol(['maPXKGoc']))) {
            throw new Exception("Cấu trúc file không khớp loại 'Xuất Thành phẩm'. Vui lòng chọn đúng Loại chứng từ tương ứng với file.");
        }
        if ($loaiImport === 'xuat_bs' && !$hasCol(['soLuongXuatBoSung', 'maPXKGoc'])) {
            throw new Exception("Cấu trúc file không khớp loại 'Đề nghị Xuất bổ sung'. Vui lòng chọn đúng Loại chứng từ tương ứng với file.");
        }

        $mapped = [];
        $hasHeaderNames = $hasCol(['maNL', 'maTP', 'maChungTuGoc', 'xuongYeuCau', 'soLuongYeuCau', 'soLuong', 'soLuongXuatBoSung']);
        $hasMaLoCol = $hasCol(['maLoNL', 'maLoTP', 'maLo']);

        foreach ($matrix as $cols) {
            if ($loaiImport === 'nhap_nl') {
                $mapped[] = [
                    'maChungTuGoc'   => $get($cols, ['maChungTuGoc'], $hasHeaderNames ? null : 0),
                    'loaiYeuCau'     => $get($cols, ['loaiYeuCau']),
                    'maNguon'        => $get($cols, ['maNCC', 'maNguon'], $hasHeaderNames ? null : 1),
                    'ngayYeuCau'     => $get($cols, ['ngayYeuCau']),
                    'ngayGiaoDuKien' => $get($cols, ['ngayGiaoDuKien'], $hasHeaderNames ? null : 2),
                    'nguoiYeuCau'    => $get($cols, ['nguoiYeuCau']),
                    'maMatHang'      => $get($cols, ['maNL', 'maMatHang'], $hasHeaderNames ? null : 3),
                    'soLuong'        => $get($cols, ['soLuongYeuCau', 'soLuong'], $hasHeaderNames ? null : 4),
                    'donViTinh'      => $get($cols, ['donViTinh'], $hasHeaderNames ? null : 5),
                    'quyCach'        => $get($cols, ['quyCachDongGoi', 'ghiChu', 'quyCach'], $hasHeaderNames ? null : 6),
                    'maLo'           => $get($cols, ['maLoNL', 'maLo'], $hasHeaderNames ? null : 7),
                    'hasMaLoCol'     => $hasMaLoCol,
                    'ngaySanXuat'    => $get($cols, ['ngaySanXuat'], $hasHeaderNames ? null : 8),
                    'hanSuDung'      => $get($cols, ['hanSuDung'], $hasHeaderNames ? null : 9)
                ];
            } elseif ($loaiImport === 'nhap_tp') {
                $mapped[] = [
                    'maChungTuGoc'   => $get($cols, ['maChungTuGoc'], $hasHeaderNames ? null : 0),
                    'loaiYeuCau'     => $get($cols, ['loaiYeuCau']),
                    'maNguon'        => $get($cols, ['maKeHoach', 'maNguon'], $hasHeaderNames ? null : 1),
                    'ngayYeuCau'     => $get($cols, ['ngayYeuCau']),
                    'ngayGiaoDuKien' => $get($cols, ['ngayGiaoDuKien'], $hasHeaderNames ? null : 2),
                    'nguoiYeuCau'    => $get($cols, ['nguoiYeuCau']),
                    'maMatHang'      => $get($cols, ['maTP', 'maMatHang'], $hasHeaderNames ? null : 3),
                    'soLuong'        => $get($cols, ['soLuongYeuCau', 'soLuong'], $hasHeaderNames ? null : 4),
                    'donViTinh'      => $get($cols, ['donViTinh'], $hasHeaderNames ? null : 5),
                    'quyCach'        => $get($cols, ['quyCachDongGoi', 'ghiChu', 'quyCach'], $hasHeaderNames ? null : 6),
                    'maLo'           => $get($cols, ['maLoTP', 'maLo'], $hasHeaderNames ? null : 7),
                    'hasMaLoCol'     => $hasMaLoCol,
                    'ngaySanXuat'    => $get($cols, ['ngaySanXuat'], $hasHeaderNames ? null : 8),
                    'hanSuDung'      => $get($cols, ['hanSuDung'], $hasHeaderNames ? null : 9)
                ];
            } elseif ($loaiImport === 'xuat_nl') {
                $mapped[] = [
                    'maNhomPhieu' => $get($cols, ['maChungTuGoc', 'maNhomPhieu'], $hasHeaderNames ? null : 0),
                    'maKeHoach'   => $get($cols, ['maKeHoach'], $hasHeaderNames ? null : 1),
                    'donViNhan'   => $get($cols, ['xuongYeuCau', 'donViNhan'], $hasHeaderNames ? null : 2),
                    'ngayYeuCau'  => $get($cols, ['ngayYeuCau']),
                    'nguoiYeuCau' => $get($cols, ['nguoiYeuCau'], $hasHeaderNames ? null : 3),
                    'lyDoXuat'    => $get($cols, ['lyDoXuat'], $hasHeaderNames ? null : 4),
                    'maMatHang'   => $get($cols, ['maNL', 'maMatHang'], $hasHeaderNames ? null : 5),
                    'soLuong'     => $get($cols, ['soLuongYeuCau', 'soLuong'], $hasHeaderNames ? null : 6),
                    'donViTinh'   => $get($cols, ['donViTinh'], $hasHeaderNames ? null : 7)
                ];
            } elseif ($loaiImport === 'xuat_tp') {
                $mapped[] = [
                    'maNhomPhieu' => $get($cols, ['maChungTuGoc', 'maNhomPhieu'], $hasHeaderNames ? null : 0),
                    'maKeHoach'   => '',
                    'donViNhan'   => $get($cols, ['xuongYeuCau', 'donViNhan'], $hasHeaderNames ? null : 1),
                    'ngayYeuCau'  => $get($cols, ['ngayYeuCau']),
                    'nguoiYeuCau' => $get($cols, ['nguoiYeuCau'], $hasHeaderNames ? null : 2),
                    'lyDoXuat'    => $get($cols, ['lyDoXuat'], $hasHeaderNames ? null : 3),
                    'maMatHang'   => $get($cols, ['maTP', 'maMatHang'], $hasHeaderNames ? null : 4),
                    'soLuong'     => $get($cols, ['soLuongYeuCau', 'soLuong'], $hasHeaderNames ? null : 5),
                    'donViTinh'   => $get($cols, ['donViTinh'], $hasHeaderNames ? null : 6)
                ];
            } else {
                // xuat_bs
                $mapped[] = [
                    'maChungTuGoc'      => $get($cols, ['maChungTuGoc']),
                    'maPXKGoc'          => $get($cols, ['maPXKGoc']),
                    'ngayYeuCau'        => $get($cols, ['ngayYeuCau']),
                    'nguoiYeuCau'       => $get($cols, ['nguoiYeuCau']),
                    'maTP'              => $get($cols, ['maTP']),
                    'soLuongXuatBoSung' => $get($cols, ['soLuongXuatBoSung', 'soLuong']),
                    'lyDoYeuCau'        => $get($cols, ['lyDoYeuCau', 'lyDo']),
                    'ghiChu'            => $get($cols, ['ghiChu'])
                ];
            }
        }

        return $mapped;
    }
}