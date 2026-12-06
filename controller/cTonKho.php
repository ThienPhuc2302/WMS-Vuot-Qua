<?php
/**
 * =========================================================================
 * CONTROLLER: cTonKho
 * Chức năng: Xem báo cáo tồn kho (CN026)
 * Use Case: UC 2.2 - Xem báo cáo tồn kho
 * Vai trò: Quản lý kho (VT02) & Ban giám đốc (VT06)
 * Nguyên tắc: 100% Real MySQL Data - Pure MVC BiscuitWMS
 * =========================================================================
 */

class cTonKho
{
    private mTonKho $model;

    public function __construct()
    {
        $this->model = new mTonKho();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN026)
     */
    private function checkPermission(string $requiredCap = 'xem'): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            return false;
        }

        $perms = $_SESSION['permissions'] ?? PermissionHelper::getRolePermissions($user['maVaiTro']);
        $cnPerm = $perms['CN026'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Điều phối mặc định: hiển thị màn hình Báo cáo Tồn kho.
     */
    public function index(): void
    {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $filters = $this->resolveFilterParams($_GET);
        $reportData = $this->model->getBaoCaoTonKho($filters);
        $currentUser = $_SESSION['user'] ?? null;

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vTonKho.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX JSON endpoint: Áp dụng bộ lọc báo cáo tồn kho.
     */
    public function filter(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi phân quyền: Bạn không có quyền xem báo cáo tồn kho (CN026)!',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $filters = $this->resolveFilterParams($_GET);
            $data = $this->model->getBaoCaoTonKho($filters);

            echo json_encode([
                'success' => true,
                'data'    => $data,
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi hệ thống khi truy vấn dữ liệu tồn kho: ' . $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Kết xuất báo cáo tồn kho đa sheet chuẩn .xlsx (OOXML).
     */
    public function exportExcel(): void
    {
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Lỗi phân quyền: Bạn không có quyền xuất báo cáo tồn kho (CN026)!';
            return;
        }

        $filters = $this->resolveFilterParams($_GET);
        $data = $this->model->getBaoCaoTonKho($filters);

        if (empty($data['detailLots']) && empty($data['itemSummaryRows'])) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Không tìm thấy dữ liệu tồn kho phù hợp với điều kiện lọc để xuất Excel.';
            return;
        }

        $f = $data['filters'];
        $kpis = $data['kpis'];
        $tk = $kpis['tonKho'];
        $hsd = $kpis['sucKhoeHSD'];
        $dm = $kpis['dinhMuc'];
        $cs = $kpis['congSuatKho'];

        $hsdLabel = match ($f['trangThaiHSD']) {
            'QUA_HAN'  => 'Quá hạn / đến hạn hôm nay (<= 0 ngày)',
            'KHAN_CAP' => 'Khẩn cấp (< 15 ngày)',
            'CAN_HAN'  => 'Cận hạn (15–30 ngày)',
            'AN_TOAN'  => 'Bình thường / An toàn (> 30 ngày)',
            default    => 'Tất cả trạng thái HSD',
        };

        // Sheet 1: Tổng quan tồn kho & ĐVT
        $sheet1Rows = [
            ['BÁO CÁO TỒN KHO CHI TIẾT & CẢNH BÁO FEFO - BISCUITWMS'],
            ['Phạm vi kho', $f['tenKhoDangChon'] . ' (' . $f['maKho'] . ')'],
            ['Trạng thái HSD lọc', $hsdLabel],
            ['Từ khóa / Dưới định mức', ($f['keyword'] !== '' ? $f['keyword'] : '(Không có)') . ' | Chỉ dưới định mức: ' . ($f['chiDuoiDinhMuc'] ? 'Có' : 'Không')],
            ['Thời điểm kết xuất', date('d/m/Y H:i:s')],
            [],
            ['NHÓM CHỈ TIÊU', 'CHỈ SỐ CHI TIẾT', 'GIÁ TRỊ', 'GHI CHÚ'],
            ['Tồn kho hiện tại', 'Số lô duy nhất trong phạm vi lọc', (int)$tk['soLoDuyNhat'], $tk['soDongKe'] . ' vị trí lô đang được thống kê'],
            ['Sức khỏe HSD (FEFO)', 'Tỷ lệ lô an toàn (> 30 ngày) (%)', (float)$hsd['tyLeAnToan'], 'An toàn: ' . $hsd['anToan'] . ' | Cận hạn 15-30N: ' . $hsd['canHan']],
            ['Sức khỏe HSD (FEFO)', 'Số vị trí lô Khẩn cấp (< 15N) / Quá hạn', (int)($hsd['khanCap'] + $hsd['quaHan']), 'Quá hạn/đến hạn: ' . $hsd['quaHan'] . ' | Khẩn cấp: ' . $hsd['khanCap']],
            ['Định mức tồn tối thiểu', 'Số mặt hàng dưới định mức tối thiểu', (int)$dm['soMatHangDuoiDM'], 'Trên tổng số ' . $dm['tongMatHang'] . ' mặt hàng đối chiếu'],
            ['Công suất kho bãi', 'Tỷ lệ lấp đầy kho (%)', (float)$cs['tyLeLapDay'], $cs['sucChuaHienTai'] . ' / ' . $cs['sucChuaToiDa'] . ' sức chứa tại kho đã chọn'],
            [],
            ['TỔNG HỢP TỒN KHO THEO ĐƠN VỊ TÍNH'],
            ['Đơn vị tính', 'Số dòng kệ', 'Tồn vật lý', 'Đang tạm giữ', 'Tồn khả dụng'],
        ];
        foreach ($data['unitSummary'] as $u) {
            $sheet1Rows[] = [
                $u['donViTinh'],
                (int)$u['soDongKe'],
                (float)$u['slTon'],
                (float)$u['tamGiu'],
                (float)$u['khaDung'],
            ];
        }

        // Sheet 2: Chi tiết Tồn kho theo Lô & Vị trí kệ (UC 2.2)
        $sheet2Rows = [
            ['STT', 'Mã Lô', 'Phân loại', 'Mã mặt hàng', 'Tên mặt hàng', 'ĐVT', 'Số lượng tồn thực tế', 'Tạm giữ', 'Khả dụng', 'Ngày sản xuất (NSX)', 'Hạn sử dụng (HSD)', 'Số ngày còn lại', 'Vị trí lưu trữ (Kho - Dãy - Kệ - Tầng)', 'Trạng thái HSD', 'Trạng thái tồn', 'Cảnh báo định mức'],
        ];
        foreach ($data['detailLots'] as $idx => $lot) {
            $sheet2Rows[] = [
                $idx + 1,
                $lot['maLo'],
                $lot['loaiMatHang'],
                $lot['maMatHang'],
                $lot['tenMatHang'],
                $lot['donViTinh'],
                (float)$lot['slTon'],
                (float)$lot['soLuongTamGiu'],
                (float)$lot['slKhaDung'],
                $lot['ngaySanXuat'],
                $lot['hanSuDung'],
                (int)$lot['soNgayConLai'],
                $lot['viTriDayDu'] . ' [' . $lot['maViTri'] . ']',
                $lot['soNgayConLai'] <= 0 ? 'Quá hạn' : $lot['mucDoCanhBao'],
                $lot['trangThaiTonKho'],
                $lot['duoiDinhMuc'] ? 'Dưới định mức' : 'Đạt định mức',
            ];
        }

        // Sheet 3: Tổng hợp theo Mặt hàng & Định mức tối thiểu
        $sheet3Rows = [
            ['STT', 'Phân loại', 'Mã hàng', 'Tên mặt hàng', 'Nhóm hàng', 'ĐVT', 'Tổng tồn vật lý', 'Đang tạm giữ', 'Tổng khả dụng', 'Định mức tối thiểu', 'Chênh lệch định mức', 'Số lô', 'HSD sớm nhất', 'Trạng thái định mức', 'Kho lưu trữ'],
        ];
        foreach ($data['itemSummaryRows'] as $idx => $it) {
            $sheet3Rows[] = [
                $idx + 1,
                $it['loaiMatHang'],
                $it['maMatHang'],
                $it['tenMatHang'],
                $it['nhomHang'],
                $it['donViTinh'],
                (float)$it['tongTon'],
                (float)$it['tongTamGiu'],
                (float)$it['tongKhaDung'],
                (float)$it['dinhMucToiThieu'],
                (float)$it['chenhLechDinhMuc'],
                (int)$it['soLo'],
                (string)($it['hsdSomNhat'] ?? '--'),
                $it['duoiDinhMuc'] ? 'Dưới định mức' : 'Đạt định mức',
                $it['danhSachKhoText'],
            ];
        }

        // Sheet 4: Sức chứa vị trí kệ kho (v_TinhTrangSucChuaKeKho)
        $sheet4Rows = [
            ['Mã kho', 'Tên kho', 'Mã vị trí', 'Dãy', 'Kệ', 'Tầng', 'Sức chứa khả dụng', 'Số lô đang chứa', 'Tổng SL tồn', 'Tỷ lệ sử dụng (%)', 'Trạng thái sử dụng', 'Trạng thái chứa hàng'],
        ];
        foreach ($data['shelfRows'] as $s) {
            $sheet4Rows[] = [
                $s['maKho'],
                $s['tenKho'],
                $s['maViTri'],
                $s['day'],
                $s['ke'],
                $s['tang'],
                (int)$s['sucChuaKhaDung'],
                (int)$s['soLoDangChua'],
                (float)$s['tongSoLuongTon'],
                (float)$s['tyLeSuDungPct'],
                $s['trangThaiSuDung'],
                $s['trangThaiChuaHang'],
            ];
        }

        $xlsxBinary = $this->buildXlsxBinary([
            ['name' => 'TongQuan_TonKho',  'rows' => $sheet1Rows],
            ['name' => 'ChiTiet_Lo_ViTri', 'rows' => $sheet2Rows],
            ['name' => 'MatHang_DinhMuc',  'rows' => $sheet3Rows],
            ['name' => 'SucChua_KeKho',    'rows' => $sheet4Rows],
        ]);

        $fileName = 'BaoCao_TonKho_BiscuitWMS_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . strlen($xlsxBinary));
        header('Cache-Control: max-age=0');
        echo $xlsxBinary;
    }

    private function resolveFilterParams(array $input): array
    {
        $maKho         = trim((string)($input['maKho'] ?? 'ALL'));
        $loaiMatHang   = strtoupper(trim((string)($input['loaiMatHang'] ?? 'ALL')));
        $trangThaiHSD  = strtoupper(trim((string)($input['trangThaiHSD'] ?? 'ALL')));
        $trangThaiTon  = strtoupper(trim((string)($input['trangThaiTon'] ?? 'ALL')));
        $chiDuoiDM     = in_array((string)($input['chiDuoiDinhMuc'] ?? '0'), ['1', 'true', 'on'], true);
        $keyword       = trim((string)($input['keyword'] ?? ''));

        if ($maKho === '') {
            $maKho = 'ALL';
        }
        if (!in_array($loaiMatHang, ['ALL', 'NL', 'TP'], true)) {
            $loaiMatHang = 'ALL';
        }
        if (!in_array($trangThaiHSD, ['ALL', 'QUA_HAN', 'KHAN_CAP', 'CAN_HAN', 'AN_TOAN'], true)) {
            $trangThaiHSD = 'ALL';
        }
        if (!in_array($trangThaiTon, ['ALL', 'KHA_DUNG', 'DANG_GIU', 'CHO_HUY'], true)) {
            $trangThaiTon = 'ALL';
        }

        return [
            'maKho'          => $maKho,
            'loaiMatHang'    => $loaiMatHang,
            'trangThaiHSD'   => $trangThaiHSD,
            'trangThaiTon'   => $trangThaiTon,
            'chiDuoiDinhMuc' => $chiDuoiDM,
            'keyword'        => $keyword,
        ];
    }

    /**
     * Tạo tệp .xlsx chuẩn OOXML hoàn chỉnh bằng Pure PHP (STORE ZIP, không phụ thuộc ZipArchive).
     */
    private function buildXlsxBinary(array $sheets): string
    {
        $files = [];
        $contentTypes = [
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">',
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>',
            '<Default Extension="xml" ContentType="application/xml"/>',
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>',
        ];

        $wbSheets = [];
        $wbRels = [];
        foreach ($sheets as $idx => $sheet) {
            $num = $idx + 1;
            $sheetName = htmlspecialchars($sheet['name'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $contentTypes[] = '<Override PartName="/xl/worksheets/sheet' . $num . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $wbSheets[] = '<sheet name="' . $sheetName . '" sheetId="' . $num . '" r:id="rId' . $num . '"/>';
            $wbRels[] = '<Relationship Id="rId' . $num . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $num . '.xml"/>';
            $files["xl/worksheets/sheet{$num}.xml"] = $this->buildWorksheetXml($sheet['rows']);
        }
        $stylesRelId = count($sheets) + 1;
        $wbRels[] = '<Relationship Id="rId' . $stylesRelId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $contentTypes[] = '</Types>';

        $files['[Content_Types].xml'] = implode('', $contentTypes);
        $files['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
        $files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . implode('', $wbSheets) . '</sheets>'
            . '</workbook>';
        $files['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . implode('', $wbRels)
            . '</Relationships>';
        $files['xl/styles.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="2">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '</fills>'
            . '<borders count="1">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';

        return $this->packZipStore($files);
    }

    private function buildWorksheetXml(array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>';

        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $styleAttr = ($rIdx === 0) ? ' s="1"' : '';
            $xml .= '<row r="' . $rowNum . '">';
            foreach ($row as $cIdx => $val) {
                $colRef = $this->colLetter($cIdx) . $rowNum;
                if (is_int($val) || is_float($val)) {
                    $xml .= '<c r="' . $colRef . '"' . $styleAttr . '><v>' . $val . '</v></c>';
                } else {
                    $escaped = htmlspecialchars((string)$val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="' . $colRef . '" t="inlineStr"' . $styleAttr . '><is><t>' . $escaped . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $n = intdiv($n - 1, 26);
        }
        return $letter;
    }

    private function packZipStore(array $files): string
    {
        $dataBlock = '';
        $centralDir = '';
        $offset = 0;

        foreach ($files as $name => $content) {
            $len = strlen($content);
            $crc = crc32($content);
            $nameLen = strlen($name);

            $localHeader = "\x50\x4b\x03\x04"
                . pack('v', 20)
                . pack('v', 0x0800)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0x5421)
                . pack('V', $crc)
                . pack('V', $len)
                . pack('V', $len)
                . pack('v', $nameLen)
                . pack('v', 0)
                . $name;

            $dataBlock .= $localHeader . $content;

            $centralHeader = "\x50\x4b\x01\x02"
                . pack('v', 20)
                . pack('v', 20)
                . pack('v', 0x0800)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0x5421)
                . pack('V', $crc)
                . pack('V', $len)
                . pack('V', $len)
                . pack('v', $nameLen)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0)
                . pack('V', 0)
                . pack('V', $offset)
                . $name;

            $centralDir .= $centralHeader;
            $offset += strlen($localHeader) + $len;
        }

        $count = count($files);
        $eocd = "\x50\x4b\x05\x06"
            . pack('v', 0)
            . pack('v', 0)
            . pack('v', $count)
            . pack('v', $count)
            . pack('V', strlen($centralDir))
            . pack('V', $offset)
            . pack('v', 0);

        return $dataBlock . $centralDir . $eocd;
    }
}