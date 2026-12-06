<?php
/**
 * =========================================================================
 * CONTROLLER: cBaoCaoNhapXuat
 * Chức năng: Báo cáo thống kê Nhập - Xuất thực tế (CN006)
 * Use Case: UC 2.1 - Xem báo cáo thống kê nhập/xuất
 * Vai trò: Quản lý kho (VT02) & Ban giám đốc (VT06)
 * Nguyên tắc: 100% Real MySQL Data - Pure MVC BiscuitWMS
 * =========================================================================
 */

class cBaoCaoNhapXuat
{
    private mBaoCaoNhapXuat $model;

    public function __construct()
    {
        $this->model = new mBaoCaoNhapXuat();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN006)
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
        $cnPerm = $perms['CN006'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Điều phối mặc định: hiển thị trang Báo cáo thống kê Nhập / Xuất.
     */
    public function index(): void
    {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $filters = $this->resolveFilterParams($_GET);
        $currentUser = $_SESSION['user'] ?? null;
        $initialError = null;

        try {
            $reportData = $this->model->getBaoCaoNhapXuat($filters);
        } catch (InvalidArgumentException $e) {
            $initialError = $e->getMessage();
            $dsKho = $this->model->getDanhSachKho();
            $reportData = [
                'filters'       => array_merge($filters, ['tenKhoDangChon' => 'Toàn nhà máy', 'soNgayKy' => 0]),
                'dsKho'         => $dsKho,
                'kpis'          => [],
                'charts'        => ['trend' => ['granularity' => 'day', 'items' => []], 'byWarehouse' => [], 'topMovers' => []],
                'summaryRows'   => [],
                'unitSubtotals' => [],
                'detailDocs'    => [],
                'varianceRows'  => [],
            ];
        }

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vBaoCaoNhapXuat.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX JSON endpoint: Tra cứu / Lọc lại báo cáo thống kê nhập/xuất.
     */
    public function filter(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi phân quyền: Bạn không có quyền xem báo cáo thống kê nhập/xuất (CN006)!',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $filters = $this->resolveFilterParams($_GET);
            $data = $this->model->getBaoCaoNhapXuat($filters);

            echo json_encode([
                'success' => true,
                'data'    => $data,
            ], JSON_UNESCAPED_UNICODE);
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'code'    => 'INVALID_FILTER',
                'message' => $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi hệ thống khi truy vấn dữ liệu báo cáo: ' . $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Kết xuất báo cáo đa sheet chuẩn .xlsx (OOXML) tải xuống trực tiếp.
     */
    public function exportExcel(): void
    {
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Lỗi phân quyền: Bạn không có quyền xuất báo cáo thống kê nhập/xuất (CN006)!';
            return;
        }

        try {
            $filters = $this->resolveFilterParams($_GET);
            $data = $this->model->getBaoCaoNhapXuat($filters);
        } catch (InvalidArgumentException $e) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=utf-8');
            echo $e->getMessage();
            return;
        }

        if (empty($data['summaryRows']) && empty($data['detailDocs'])) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Không có dữ liệu giao dịch trong khoảng thời gian đã chọn để xuất Excel.';
            return;
        }

        $kpis = $data['kpis'];
        $f = $data['filters'];
        $importDocs = [];
        $exportDocs = [];
        foreach ($data['detailDocs'] as $doc) {
            if (($doc['huong'] ?? '') === 'NHAP') {
                $importDocs[$doc['maChungTu']] = true;
            } elseif (($doc['huong'] ?? '') === 'XUAT') {
                $exportDocs[$doc['maChungTu']] = true;
            }
        }
        $loaiGDLabel = match ($f['loaiGiaoDich']) {
            'NHAP'  => 'Chỉ Nhập kho',
            'XUAT'  => 'Chỉ Xuất kho',
            default => 'Tất cả (Nhập & Xuất)',
        };
        // Sheet 1: Tổng quan KPI & Lưu chuyển theo ĐVT
        $sheet1Rows = [
            ['BÁO CÁO THỐNG KÊ NHẬP / XUẤT KHO - CÔNG TY BÁNH QUY VƯỢT QUA (BISCUITWMS)'],
            ['Kho thống kê', $f['tenKhoDangChon'] . ' (' . $f['maKho'] . ')'],
            ['Kỳ báo cáo', $f['tuNgay'] . ' đến ' . $f['denNgay'] . ' (' . $f['soNgayKy'] . ' ngày)'],
            ['Loại giao dịch', $loaiGDLabel],
            ['Từ khóa lọc', $f['keyword'] !== '' ? $f['keyword'] : '(Không có)'],
            ['Thời điểm kết xuất', date('d/m/Y H:i:s')],
            [],
            ['NHÓM CHỈ TIÊU', 'CHỈ SỐ CHI TIẾT', 'GIÁ TRỊ', 'GHI CHÚ / ĐỐI CHIẾU'],
            ['Sản lượng Nhập kho', 'Số phiếu nhập hoàn tất', count($importDocs), 'Đếm phiếu riêng biệt; sản lượng chi tiết được tách theo đơn vị tính ở bên dưới.'],
            ['Sản lượng Xuất kho', 'Số phiếu xuất hoàn tất', count($exportDocs), 'Đếm phiếu riêng biệt; sản lượng chi tiết được tách theo đơn vị tính ở bên dưới.'],
            ['Giao dịch & Đối soát', 'Số dòng chứng từ', (int)($kpis['giaoDich']['soDongChungTu'] ?? 0), 'Mỗi dòng tương ứng một mặt hàng/lô trong phiếu.'],
            ['Giao dịch & Đối soát', 'Số dòng cần đối soát', (int)($kpis['giaoDich']['soSuCoChenhLech'] ?? 0), 'Dòng nhập lệch hoặc xuất thiếu cần kiểm tra.'],
            [
                'Mặt hàng chủ lực',
                'Mặt hàng luân chuyển nhiều nhất',
                $kpis['topMatHang'] ? ($kpis['topMatHang']['tenMatHang'] . ' (' . $kpis['topMatHang']['maMatHang'] . ')') : 'Chưa có',
                $kpis['topMatHang'] ? ('Lưu chuyển: ' . $kpis['topMatHang']['tongLuuChuyen'] . ' ' . $kpis['topMatHang']['donViTinh']) : '',
            ],
            [],
            ['TỔNG HỢP LƯU CHUYỂN THEO ĐƠN VỊ TÍNH'],
            ['Đơn vị tính', 'Số mặt hàng', 'Tổng Nhập trong kỳ', 'Tổng Xuất trong kỳ', 'Chênh lệch ròng (Nhập - Xuất)', 'Tổng lưu chuyển'],
        ];
        foreach ($data['unitSubtotals'] as $u) {
            $sheet1Rows[] = [
                $u['donViTinh'],
                (int)$u['soMatHang'],
                (float)$u['tongNhap'],
                (float)$u['tongXuat'],
                (float)$u['chenhLechRong'],
                (float)$u['tongLuuChuyen'],
            ];
        }

        // Sheet 2: Bảng Tổng hợp Nhập - Xuất theo Mặt hàng
        $sheet2Rows = [
            ['STT', 'Mã hàng', 'Tên mặt hàng', 'Phân loại', 'Nhóm hàng', 'ĐVT', 'Số lượt nhập', 'Tổng lượng nhập', 'Chênh lệch nhập', 'Số lượt xuất', 'Tổng lượng xuất', 'Xuất thiếu', 'Tổng lưu chuyển', 'Chênh lệch ròng (Nhập - Xuất)'],
        ];
        foreach ($data['summaryRows'] as $idx => $row) {
            $sheet2Rows[] = [
                $idx + 1,
                $row['maMatHang'],
                $row['tenMatHang'],
                $row['loaiMatHang'],
                $row['nhomHang'],
                $row['donViTinh'],
                (int)$row['soLuotNhap'],
                (float)$row['tongNhap'],
                (float)$row['chenhLechNhap'],
                (int)$row['soLuotXuat'],
                (float)$row['tongXuat'],
                (float)$row['thieuXuat'],
                (float)$row['tongLuuChuyen'],
                (float)$row['chenhLechRong'],
            ];
        }

        // Sheet 3: Nhật ký chứng từ Nhập / Xuất
        $sheet3Rows = [
            ['Mã chứng từ', 'Ngày giao dịch', 'Loại chứng từ', 'Kho', 'Đối tác / Đơn vị nhận', 'Chứng từ gốc', 'Mã hàng', 'Tên mặt hàng', 'ĐVT', 'Mã lô', 'Vị trí kệ', 'Kế hoạch / Dự kiến', 'Thực tế', 'Chênh lệch', 'Lý do / Ghi chú', 'Người lập'],
        ];
        foreach ($data['detailDocs'] as $doc) {
            $sheet3Rows[] = [
                $doc['maChungTu'],
                $doc['ngayGiaoDich'],
                $doc['loaiChungTu'],
                $doc['tenKho'],
                $doc['doiTac'],
                (string)($doc['maChungTuGoc'] ?? ''),
                $doc['maMatHang'],
                $doc['tenMatHang'],
                $doc['donViTinh'],
                $doc['maLo'],
                $doc['viTriKe'],
                (float)$doc['soLuongKeHoach'],
                (float)$doc['soLuongThucTe'],
                (float)$doc['chenhLech'],
                (string)($doc['lyDoChenhLech'] ?? $doc['ghiChu'] ?? ''),
                $doc['nguoiLap'],
            ];
        }

        // Sheet 4: Đối soát chênh lệch nhập / xuất thiếu
        $sheet4Rows = [
            ['Loại sự cố', 'Mã chứng từ', 'Ngày ghi nhận', 'Kho', 'Mã hàng', 'Tên mặt hàng', 'ĐVT', 'Mã lô', 'Kế hoạch / Dự kiến', 'Thực tế', 'Chênh lệch', 'Tỷ lệ (%)', 'Lý do', 'Biên bản liên quan', 'Người lập'],
        ];
        foreach ($data['varianceRows'] as $v) {
            $sheet4Rows[] = [
                $v['loaiSuCo'],
                $v['maChungTu'],
                $v['ngayGhiNhan'],
                $v['tenKho'],
                $v['maMatHang'],
                $v['tenMatHang'],
                $v['donViTinh'],
                $v['maLo'],
                (float)$v['soLuongKeHoach'],
                (float)$v['soLuongThucTe'],
                (float)$v['soLuongChenhLech'],
                (float)$v['tyLeChenhLechPct'],
                $v['lyDo'],
                (string)($v['maBienBanLienQuan'] ?? ''),
                $v['nguoiLap'],
            ];
        }

        $xlsxBinary = $this->buildXlsxBinary([
            ['name' => 'TongQuan_KPI',      'rows' => $sheet1Rows],
            ['name' => 'TongHop_NhapXuat',  'rows' => $sheet2Rows],
            ['name' => 'NhatKy_ChungTu',    'rows' => $sheet3Rows],
            ['name' => 'DoiSoat_ChenhLech', 'rows' => $sheet4Rows],
        ]);

        $fileName = 'BaoCao_ThongKe_NhapXuat_BiscuitWMS_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . strlen($xlsxBinary));
        header('Cache-Control: max-age=0');
        echo $xlsxBinary;
    }

    private function resolveFilterParams(array $input): array
    {
        $maKho        = trim((string)($input['maKho'] ?? 'ALL'));
        $tuNgay       = trim((string)($input['tuNgay'] ?? ''));
        $denNgay      = trim((string)($input['denNgay'] ?? ''));
        $loaiGiaoDich = strtoupper(trim((string)($input['loaiGiaoDich'] ?? 'ALL')));
        $keyword      = trim((string)($input['keyword'] ?? ''));

        if ($maKho === '') {
            $maKho = 'ALL';
        }
        if ($denNgay === '') {
            $denNgay = date('Y-m-d');
        }
        if ($tuNgay === '') {
            $tuNgay = date('Y-m-d', strtotime($denNgay . ' -59 days'));
        }
        if (!in_array($loaiGiaoDich, ['ALL', 'NHAP', 'XUAT'], true)) {
            $loaiGiaoDich = 'ALL';
        }
        return [
            'maKho'        => $maKho,
            'tuNgay'       => $tuNgay,
            'denNgay'      => $denNgay,
            'loaiGiaoDich' => $loaiGiaoDich,
            'loaiMatHang'  => 'ALL',
            'keyword'      => $keyword,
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