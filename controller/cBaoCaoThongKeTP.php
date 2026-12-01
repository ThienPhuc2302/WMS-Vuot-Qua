<?php
/**
 * =========================================================================
 * CONTROLLER: cBaoCaoThongKeTP
 * Chức năng: Báo cáo thống kê tổng hợp toàn nhà máy (Dashboard Ban Giám Đốc)
 * Use Case: UC 3.4 - Xem báo cáo thống kê
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cBaoCaoThongKeTP
{
    private mBaoCaoThongKeTP $model;

    public function __construct()
    {
        $this->model = new mBaoCaoThongKeTP();
    }

    /**
     * Điều phối mặc định: hiển thị trang Dashboard Báo cáo thống kê.
     */
    public function index(): void
    {
        $filters = $this->resolveFilterParams($_GET);
        $reportData = $this->model->layDuLieuBaoCao(
            $filters['maKho'],
            $filters['tuNgay'],
            $filters['denNgay'],
            $filters['mucHSD']
        );
        $currentUser = $_SESSION['user'] ?? null;

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vBaoCaoThongKeTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX JSON endpoint: Lọc lại toàn bộ dữ liệu báo cáo theo điều kiện.
     */
    public function filter(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        try {
            $filters = $this->resolveFilterParams($_GET);
            if ($filters['tuNgay'] > $filters['denNgay']) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'code'    => 'INVALID_DATE_RANGE',
                    'message' => 'Ngày bắt đầu không được lớn hơn ngày kết thúc.',
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $data = $this->model->layDuLieuBaoCao(
                $filters['maKho'],
                $filters['tuNgay'],
                $filters['denNgay'],
                $filters['mucHSD']
            );

            echo json_encode([
                'success' => true,
                'data'    => $data,
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi truy vấn dữ liệu báo cáo: ' . $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Kết xuất báo cáo đa sheet chuẩn .xlsx (OOXML) tải xuống trực tiếp.
     */
    public function exportExcel(): void
    {
        $filters = $this->resolveFilterParams($_GET);
        if ($filters['tuNgay'] > $filters['denNgay']) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Ngày bắt đầu không được lớn hơn ngày kết thúc.';
            return;
        }

        $data = $this->model->layDuLieuBaoCao(
            $filters['maKho'],
            $filters['tuNgay'],
            $filters['denNgay'],
            $filters['mucHSD']
        );

        $ton = $data['tonKhoKPI'];
        $nx  = $data['nhapXuatKPI'];
        $ch  = $data['canHanKPI'];
        $cd  = $data['choDuyetKPI'];

        $sheet1Rows = [
            ['BÁO CÁO THỐNG KÊ TỔNG HỢP TOÀN NHÀ MÁY - BISCUITWMS'],
            ['Phạm vi kho', $filters['maKho'] === 'ALL' ? 'Tất cả các kho' : $filters['maKho']],
            ['Kỳ báo cáo', $filters['tuNgay'] . ' đến ' . $filters['denNgay']],
            ['Thời điểm xuất', date('d/m/Y H:i:s')],
            [],
            ['Nhóm chỉ tiêu', 'Chỉ số chi tiết', 'Giá trị'],
            ['Tồn kho hiện tại', 'Tổng tồn kho toàn hệ thống', (float)$ton['tongTonKho']],
            ['Tồn kho hiện tại', 'Tồn kho Nguyên liệu (' . $ton['soLoNL'] . ' lô)', (float)$ton['tonNguyenLieu']],
            ['Tồn kho hiện tại', 'Tồn kho Thành phẩm (' . $ton['soLoTP'] . ' lô)', (float)$ton['tonThanhPham']],
            ['Tồn kho hiện tại', 'Đang tạm giữ / Chờ xuất / Chờ hủy', (float)$ton['tongTamGiu']],
            ['Tồn kho hiện tại', 'Tỷ lệ lấp đầy sức chứa (%)', (float)$ton['tyLeLapDay']],
            ['Nhập - Xuất trong kỳ', 'Tổng thực nhập kho (' . $nx['soPhieuNhap'] . ' phiếu)', (float)$nx['tongNhap']],
            ['Nhập - Xuất trong kỳ', 'Tổng chênh lệch khi nhập', (float)$nx['tongChenhLechNhap']],
            ['Nhập - Xuất trong kỳ', 'Tổng thực xuất kho (' . $nx['soPhieuXuat'] . ' phiếu)', (float)$nx['tongXuat']],
            ['Cảnh báo FEFO', 'Tổng lô cận hạn / quá hạn (<= 30 ngày)', (int)$ch['tongLoCanHan']],
            ['Cảnh báo FEFO', 'Lô Nguyên liệu cận hạn', (int)$ch['soLoNL']],
            ['Cảnh báo FEFO', 'Lô Thành phẩm cận hạn', (int)$ch['soLoTP']],
            ['Cảnh báo FEFO', 'Lô Khẩn cấp (< 15 ngày)', (int)$ch['soLoKhanCap']],
            ['Hồ sơ chờ Giám đốc duyệt', 'Tổng hồ sơ chờ duyệt (vw_HoSoChoPheDuyet)', (int)$cd['tongChoDuyet']],
            ['Hồ sơ chờ Giám đốc duyệt', 'Xử lý chênh lệch', (int)($cd['chiTiet']['Xử lý chênh lệch'] ?? 0)],
            ['Hồ sơ chờ Giám đốc duyệt', 'Đề nghị tiêu hủy', (int)($cd['chiTiet']['Đề nghị tiêu hủy'] ?? 0)],
            ['Hồ sơ chờ Giám đốc duyệt', 'Xử lý hàng hỏng', (int)($cd['chiTiet']['Xử lý hàng hỏng'] ?? 0)],
            ['Hồ sơ chờ Giám đốc duyệt', 'Xuất bổ sung', (int)($cd['chiTiet']['Xuất bổ sung'] ?? 0)],
        ];

        $sheet2Rows = [
            ['Mã kho', 'Tên kho', 'Loại kho', 'Bảo quản', 'Trạng thái', 'Sức chứa hiện tại', 'Sức chứa tối đa', 'Tỷ lệ lấp đầy (%)', 'Tồn thực tế (tonkho)'],
        ];
        foreach ($data['dsKho'] as $k) {
            $max = (float)$k['sucChuaToiDa'];
            $cur = (float)$k['sucChuaHienTai'];
            $pct = $max > 0 ? round(($cur / $max) * 100, 1) : 0.0;
            $sheet2Rows[] = [
                $k['maKho'],
                $k['tenKho'],
                $k['loaiKho'],
                $k['dieuKienBaoQuan'],
                $k['trangThai'],
                $cur,
                $max,
                $pct,
                (float)$k['tongSlTonThucTe'],
            ];
        }

        $sheet3Rows = [
            ['Loại hàng', 'Mã lô', 'Mã mặt hàng', 'Tên mặt hàng', 'ĐVT', 'Kho', 'Vị trí kệ', 'SL tồn', 'Ngày SX', 'Hạn sử dụng', 'Số ngày còn lại', 'Mức cảnh báo'],
        ];
        foreach ($data['dsLoCanHan'] as $lo) {
            $sheet3Rows[] = [
                $lo['loaiHang'],
                $lo['maLo'],
                $lo['maMatHang'],
                $lo['tenMatHang'],
                $lo['donViTinh'],
                $lo['tenKho'],
                $lo['maViTri'],
                (float)$lo['slTon'],
                $lo['ngaySanXuat'],
                $lo['hanSuDung'],
                (int)$lo['soNgayConLai'],
                $lo['mucDoCanhBao'],
            ];
        }

        $sheet4Rows = [
            ['Nhóm sự cố', 'Mã chứng từ', 'Ngày ghi nhận', 'Kho', 'Vị trí / Tham chiếu', 'SL ảnh hưởng', 'Nội dung / Lý do', 'Người lập', 'Trạng thái'],
        ];
        foreach ($data['dsRuiRoChenhLech'] as $rr) {
            $sheet4Rows[] = [
                $rr['nhomSuCo'],
                $rr['maChungTu'],
                $rr['ngayGhiNhan'],
                $rr['tenKho'],
                $rr['viTri'],
                (float)$rr['soLuongAnhHuong'],
                $rr['noiDung'],
                $rr['nguoiLap'],
                $rr['trangThai'],
            ];
        }

        $xlsxBinary = $this->buildXlsxBinary([
            ['name' => 'TongQuan_KPI',    'rows' => $sheet1Rows],
            ['name' => 'SucChua_Kho',     'rows' => $sheet2Rows],
            ['name' => 'CanHan_FEFO',     'rows' => $sheet3Rows],
            ['name' => 'RuiRo_ChenhLech', 'rows' => $sheet4Rows],
        ]);

        $fileName = 'BaoCaoThongKe_BiscuitWMS_' . date('Ymd_His') . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . strlen($xlsxBinary));
        header('Cache-Control: max-age=0');
        echo $xlsxBinary;
    }

    /**
     * Chuẩn hóa tham số lọc từ GET (mặc định 30 ngày gần nhất, toàn bộ kho).
     */
    private function resolveFilterParams(array $input): array
    {
        $maKho   = trim((string)($input['maKho'] ?? 'ALL'));
        $tuNgay  = trim((string)($input['tuNgay'] ?? ''));
        $denNgay = trim((string)($input['denNgay'] ?? ''));
        $mucHSD  = trim((string)($input['mucHSD'] ?? 'ALL'));

        if ($maKho === '') {
            $maKho = 'ALL';
        }
        if (!$this->isValidDate($denNgay)) {
            $denNgay = date('Y-m-d');
        }
        if (!$this->isValidDate($tuNgay)) {
            $tuNgay = date('Y-m-d', strtotime($denNgay . ' -29 days'));
        }
        if (!in_array($mucHSD, ['CAN_HAN_30', 'KHAN_CAP', 'CAN_HAN_15_30', 'ALL'], true)) {
            $mucHSD = 'ALL';
        }

        return [
            'maKho'   => $maKho,
            'tuNgay'  => $tuNgay,
            'denNgay' => $denNgay,
            'mucHSD'  => $mucHSD,
        ];
    }

    private function isValidDate(string $dateStr): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return false;
        }
        $parts = explode('-', $dateStr);
        return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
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
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs>'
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
