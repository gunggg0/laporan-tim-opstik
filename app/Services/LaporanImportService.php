<?php

namespace App\Services;

use App\Models\Laporan;
use App\Models\User;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class LaporanImportService
{
    private const TEMPLATE_MAX_VALIDATION_ROW = 200;

    private const FUZZY_THRESHOLD_PERCENT = 65.0;

    /**
     * Indonesian & English month name aliases mapped to month numbers 1..12.
     *
     * @var array<string, int>
     */
    private const MONTH_ALIASES = [
        'januari' => 1, 'jan' => 1, 'january' => 1,
        'februari' => 2, 'feb' => 2, 'pebruari' => 2, 'february' => 2,
        'maret' => 3, 'mar' => 3, 'march' => 3,
        'april' => 4, 'apr' => 4,
        'mei' => 5, 'may' => 5,
        'juni' => 6, 'jun' => 6, 'june' => 6,
        'juli' => 7, 'jul' => 7, 'july' => 7,
        'agustus' => 8, 'agu' => 8, 'ags' => 8, 'agst' => 8, 'aug' => 8, 'august' => 8,
        'september' => 9, 'sep' => 9, 'sept' => 9,
        'oktober' => 10, 'okt' => 10, 'oct' => 10, 'october' => 10,
        'november' => 11, 'nov' => 11, 'nop' => 11, 'nopember' => 11,
        'desember' => 12, 'des' => 12, 'dec' => 12, 'december' => 12,
    ];

    /**
     * Truthy values recognized in `Tim: {Member}` checkbox columns.
     *
     * @var list<string>
     */
    private const TIM_TRUTHY_VALUES = [
        '✓', '✔', 'v', 'x', 'ya', 'yes', 'y', 'true', '1', 'ada', 'ikut', 'hadir', 'centang',
    ];

    public function __construct(
        private readonly GoogleDriveMediaService $driveMedia,
    ) {}

    /**
     * Build the standardized OpsTIK Excel import template with Master Data dropdowns,
     * interactive calendar date validation, and dynamic `Tim: {Member}` columns.
     */
    public function buildTemplateSpreadsheet(): Spreadsheet
    {
        $lokasiOptions = MasterDataService::options('lokasi');
        $jenisRhkOptions = MasterDataService::options('jenis_rhk');
        $jenisPekerjaanOptions = MasterDataService::options('jenis_pekerjaan');
        $timOptions = MasterDataService::options('tim');

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Template_Laporan');

        // Hidden _MasterData sheet for Excel/Google Sheets DataValidation dropdowns
        $masterSheet = $spreadsheet->createSheet(1);
        $masterSheet->setTitle('_MasterData');
        $this->populateMasterDataColumn($masterSheet, 'A', $lokasiOptions, 'Mersela');
        $this->populateMasterDataColumn($masterSheet, 'B', $jenisRhkOptions, 'Supporting');
        $this->populateMasterDataColumn($masterSheet, 'C', $jenisPekerjaanOptions, 'Supporting Jaringan dan Perangkat TIK');
        $this->populateMasterDataColumn($masterSheet, 'D', ['✓', 'Ya'], '✓');
        $masterSheet->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $baseHeaders = [
            ['label' => 'No', 'width' => 6],
            ['label' => 'Tanggal', 'width' => 15],
            ['label' => 'Nama Pekerjaan', 'width' => 34],
            ['label' => 'Evidence (Link GDrive)', 'width' => 38],
            ['label' => 'Lokasi', 'width' => 18],
            ['label' => 'Lokasi Detail', 'width' => 22],
            ['label' => 'Nama PIC', 'width' => 20],
            ['label' => 'Jenis RHK', 'width' => 22],
            ['label' => 'Jenis Pekerjaan', 'width' => 34],
            ['label' => 'Uraian Pekerjaan', 'width' => 44],
            ['label' => 'Bukti Permintaan (Opsional)', 'width' => 25],
        ];

        $columns = $baseHeaders;
        foreach ($timOptions as $memberName) {
            $columns[] = [
                'label' => 'Tim: '.$memberName,
                'width' => 16,
            ];
        }

        foreach ($columns as $idx => $colMeta) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue($colLetter.'1', $colMeta['label']);
            $sheet->getColumnDimension($colLetter)->setWidth($colMeta['width']);
        }

        $lastColLetter = Coordinate::stringFromColumnIndex(count($columns));
        $headerRange = "A1:{$lastColLetter}1";

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '6B0F1A'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D6C7CA'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(32);
        $sheet->freezePane('A2');

        // Row 2: Helpful example row
        $sheet->setCellValue('A2', 1);
        $sheet->setCellValue('B2', ExcelDate::PHPToExcel(Carbon::today()));
        $sheet->setCellValue('C2', 'Contoh: Maintenance & Pengecekan AP Gedung B');
        $sheet->setCellValue('D2', 'https://drive.google.com/drive/folders/CONTOH_ID_FOLDER');
        $sheet->setCellValue('E2', $lokasiOptions[0] ?? 'Mersela');
        $sheet->setCellValue('F2', 'Ruang Server Lt. 2');
        $sheet->setCellValue('G2', 'Admin Tim');
        $sheet->setCellValue('H2', $jenisRhkOptions[0] ?? 'Supporting');
        $sheet->setCellValue('I2', $jenisPekerjaanOptions[0] ?? 'Supporting Jaringan dan Perangkat TIK');
        $sheet->setCellValue('J2', "Cek status perangkat jaringan\nUji konektivitas & dokumentasi");
        $sheet->setCellValue('K2', '');

        $baseCount = count($baseHeaders);
        foreach ($timOptions as $timIdx => $memberName) {
            if ($timIdx < 2) {
                $colLetter = Coordinate::stringFromColumnIndex($baseCount + $timIdx + 1);
                $sheet->setCellValue($colLetter.'2', '✓');
            }
        }

        $exampleRange = "A2:{$lastColLetter}2";
        $sheet->getStyle($exampleRange)->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 10,
                'italic' => true,
                'color' => ['rgb' => '4B5563'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FDF8F8'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_TOP,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E5E7EB'],
                ],
            ],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(36);

        // Number format yyyy-mm-dd for Date column B2:B200 (triggers calendar picker in Google Sheets)
        $maxRow = self::TEMPLATE_MAX_VALIDATION_ROW;
        $sheet->getStyle("B2:B{$maxRow}")
            ->getNumberFormat()
            ->setFormatCode('yyyy-mm-dd');

        // Date validation on Col B
        $minDateSerial = (string) (int) ExcelDate::PHPToExcel(Carbon::create(2020, 1, 1));
        $maxDateSerial = (string) (int) ExcelDate::PHPToExcel(Carbon::create(2035, 12, 31));
        $dateValidation = (new DataValidation())
            ->setType(DataValidation::TYPE_DATE)
            ->setOperator(DataValidation::OPERATOR_BETWEEN)
            ->setFormula1($minDateSerial)
            ->setFormula2($maxDateSerial)
            ->setAllowBlank(true)
            ->setErrorStyle(DataValidation::STYLE_WARNING)
            ->setShowInputMessage(true)
            ->setPromptTitle('Tanggal Kegiatan')
            ->setPrompt('Pilih atau ketik tanggal dengan format YYYY-MM-DD (contoh: 2026-06-15).')
            ->setShowErrorMessage(true)
            ->setErrorTitle('Format Tanggal')
            ->setError('Gunakan format tanggal yang valid (YYYY-MM-DD).')
            ->setSqref("B2:B{$maxRow}");
        $sheet->getCell('B2')->setDataValidation($dateValidation);

        // Master Data list validations
        $lokasiCount = max(1, count($lokasiOptions));
        $this->attachListValidation($sheet, "E2:E{$maxRow}", "_MasterData!\$A\$1:\$A\${$lokasiCount}", true);

        $rhkCount = max(1, count($jenisRhkOptions));
        $this->attachListValidation($sheet, "H2:H{$maxRow}", "_MasterData!\$B\$1:\$B\${$rhkCount}", true);

        $pekerjaanCount = max(1, count($jenisPekerjaanOptions));
        $this->attachListValidation($sheet, "I2:I{$maxRow}", "_MasterData!\$C\$1:\$C\${$pekerjaanCount}", false);

        foreach ($timOptions as $timIdx => $memberName) {
            $colLetter = Coordinate::stringFromColumnIndex($baseCount + $timIdx + 1);
            $this->attachListValidation($sheet, "{$colLetter}2:{$colLetter}{$maxRow}", '_MasterData!$D$1:$D$2', true);
        }

        $spreadsheet->setActiveSheetIndex(0);
        $sheet->setSelectedCell('A2');

        return $spreadsheet;
    }

    /**
     * Parse an uploaded `.xlsx`, `.xls`, or `.csv` file for Dry-Run preview.
     *
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     summary: array{total: int, ready: int, warning: int, error: int, duplicate: int},
     *     detected_headers: list<string>,
     *     visibility: string
     * }
     */
    public function parseUploadedFile(UploadedFile $file, User $user, string $visibility = 'team'): array
    {
        if (! $file->isValid()) {
            throw new InvalidArgumentException('File upload tidak valid atau gagal ditransfer.');
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            throw new InvalidArgumentException('File sementara hasil upload tidak ditemukan.');
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === 'csv' || $ext === 'txt') {
            $spreadsheet = $this->loadCsvFile($realPath);
        } else {
            try {
                $spreadsheet = IOFactory::load($realPath);
            } catch (Throwable $e) {
                throw new InvalidArgumentException('Gagal membaca file Excel: '.$e->getMessage(), 0, $e);
            }
        }

        return $this->parseSpreadsheet($spreadsheet, $user, $visibility);
    }

    /**
     * Fetch and parse a public Google Spreadsheet URL as CSV for Dry-Run preview.
     *
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     summary: array{total: int, ready: int, warning: int, error: int, duplicate: int},
     *     detected_headers: list<string>,
     *     visibility: string
     * }
     */
    public function parseSpreadsheetUrl(string $url, User $user, string $visibility = 'team'): array
    {
        $csvContent = $this->driveMedia->fetchGoogleSheetCsv($url);

        $tempBase = tempnam(sys_get_temp_dir(), 'opstik_gsheet_');
        if ($tempBase === false) {
            throw new \RuntimeException('Gagal membuat file sementara untuk memproses Google Spreadsheet.');
        }

        $csvPath = $tempBase.'.csv';
        @rename($tempBase, $csvPath);

        try {
            if (file_put_contents($csvPath, $csvContent) === false) {
                throw new \RuntimeException('Gagal menulis data CSV sementara.');
            }

            $reader = new CsvReader();
            $reader->setInputEncoding('UTF-8');
            $reader->setDelimiter(',');
            $reader->setEnclosure('"');

            $spreadsheet = $reader->load($csvPath);

            return $this->parseSpreadsheet($spreadsheet, $user, $visibility);
        } finally {
            @unlink($csvPath);
        }
    }

    /**
     * @return array{
     *     rows: list<array<string, mixed>>,
     *     summary: array{total: int, ready: int, warning: int, error: int, duplicate: int},
     *     detected_headers: list<string>,
     *     visibility: string
     * }
     */
    private function parseSpreadsheet(Spreadsheet $spreadsheet, User $user, string $visibility): array
    {
        $normalizedVisibility = $visibility === 'private' ? 'private' : 'team';

        $sheet = $spreadsheet->getSheetByName('Template_Laporan') ?? $spreadsheet->getSheet(0);
        $highestRow = min($sheet->getHighestDataRow(), 2000);
        $highestColIndex = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), 100);

        if ($highestRow < 2 || $highestColIndex < 2) {
            throw new InvalidArgumentException('Spreadsheet kosong atau tidak memiliki baris data.');
        }

        $timOptions = MasterDataService::options('tim');
        $lokasiOptions = MasterDataService::options('lokasi');
        $jenisRhkOptions = MasterDataService::options('jenis_rhk');
        $jenisPekerjaanOptions = MasterDataService::options('jenis_pekerjaan');

        $headerInfo = $this->detectHeaderRow($sheet, $highestRow, $highestColIndex, $timOptions);
        $headerRow = $headerInfo['row'];
        $columnMap = $headerInfo['columns'];
        $timColumns = $headerInfo['tim_columns'];
        $detectedHeaders = $headerInfo['detected_headers'];

        $existingKeys = $this->buildVisibleDuplicateLookup($user);

        $rows = [];
        $summary = [
            'total' => 0,
            'ready' => 0,
            'warning' => 0,
            'error' => 0,
            'duplicate' => 0,
        ];

        for ($r = $headerRow + 1; $r <= $highestRow; $r++) {
            $parsedRow = $this->parseDataRow(
                $sheet,
                $r,
                $columnMap,
                $timColumns,
                $normalizedVisibility,
                $lokasiOptions,
                $jenisRhkOptions,
                $jenisPekerjaanOptions,
                $timOptions,
                $existingKeys
            );

            if ($parsedRow === null) {
                continue;
            }

            $rows[] = $parsedRow;
            $summary['total']++;
            $summary[$parsedRow['status']]++;
            if ($parsedRow['is_duplicate']) {
                $summary['duplicate']++;
            }
        }

        if ($rows === []) {
            throw new InvalidArgumentException('Tidak ada baris laporan yang ditemukan di bawah header.');
        }

        return [
            'rows' => $rows,
            'summary' => $summary,
            'detected_headers' => $detectedHeaders,
            'visibility' => $normalizedVisibility,
        ];
    }

    /**
     * @param  list<string>  $timOptions
     * @return array{
     *     row: int,
     *     columns: array<string, int>,
     *     tim_columns: array<int, string>,
     *     detected_headers: list<string>
     * }
     */
    private function detectHeaderRow(Worksheet $sheet, int $highestRow, int $highestColIndex, array $timOptions): array
    {
        $maxScanRow = min(15, $highestRow);
        $bestScore = 0;
        $bestResult = null;

        for ($r = 1; $r <= $maxScanRow; $r++) {
            $columns = [];
            $timColumns = [];
            $detectedHeaders = [];

            for ($c = 1; $c <= $highestColIndex; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $rawHeader = trim((string) $sheet->getCell($colLetter.$r)->getFormattedValue());
                if ($rawHeader === '') {
                    continue;
                }

                $timMember = $this->extractTimColumnMember($rawHeader, $timOptions);
                if ($timMember !== null) {
                    $timColumns[$c] = $timMember;
                    $detectedHeaders[] = $rawHeader;
                    continue;
                }

                $fieldKey = $this->mapHeaderToField($rawHeader);
                if ($fieldKey !== null && ! isset($columns[$fieldKey])) {
                    $columns[$fieldKey] = $c;
                    $detectedHeaders[] = $rawHeader;
                }
            }

            $coreFields = array_intersect(
                array_keys($columns),
                ['tanggal', 'nama_pekerjaan', 'evidence_url', 'lokasi', 'jenis_rhk', 'jenis_pekerjaan', 'uraian']
            );
            $score = count($coreFields);

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestResult = [
                    'row' => $r,
                    'columns' => $columns,
                    'tim_columns' => $timColumns,
                    'detected_headers' => $detectedHeaders,
                ];
            }
        }

        if ($bestResult === null || $bestScore < 3) {
            throw new InvalidArgumentException('Header tabel tidak dikenali. Pastikan kolom seperti Tanggal, Nama Pekerjaan, Lokasi, Jenis Pekerjaan, dan Uraian Pekerjaan tersedia atau gunakan Template Excel.');
        }

        return $bestResult;
    }

    /**
     * @param  list<string>  $timOptions
     */
    private function extractTimColumnMember(string $rawHeader, array $timOptions): ?string
    {
        if (preg_match('/^tim\s*[:\-]\s*(.+)$/iu', trim($rawHeader), $matches) !== 1) {
            return null;
        }

        $candidate = trim($matches[1]);
        if ($candidate === '') {
            return null;
        }

        $matched = $this->fuzzyMatchOption($candidate, $timOptions);

        return $matched['match'] ?? $candidate;
    }

    private function mapHeaderToField(string $rawHeader): ?string
    {
        $normalized = mb_strtolower(trim($rawHeader));
        $normalized = preg_replace('/\s*\([^)]*\)\s*/u', ' ', $normalized) ?? $normalized;
        $normalized = rtrim(preg_replace('/\s+/u', ' ', trim($normalized)) ?? $normalized, ':');

        $aliases = [
            'no' => ['no', 'no.', 'nomor', '#'],
            'tanggal' => ['tanggal', 'tgl', 'tanggal mulai', 'tanggal_mulai', 'tanggal kegiatan', 'date'],
            'nama_pekerjaan' => ['nama pekerjaan', 'nama_pekerjaan', 'pekerjaan', 'judul pekerjaan', 'nama kegiatan', 'kegiatan'],
            'evidence_url' => ['evidence', 'link evidence', 'link gdrive', 'evidence gdrive', 'link foto', 'dokumentasi', 'foto'],
            'lokasi' => ['lokasi', 'gedung', 'tempat'],
            'lokasi_detail' => ['lokasi detail', 'lokasi_detail', 'detail lokasi', 'ruangan', 'lantai'],
            'pic' => ['nama pic', 'pic', 'penanggung jawab', 'pemohon'],
            'jenis_rhk' => ['jenis rhk', 'jenis_rhk', 'rhk', 'kategori rhk'],
            'jenis_pekerjaan' => ['jenis pekerjaan', 'jenis_pekerjaan', 'kategori pekerjaan'],
            'uraian' => ['uraian pekerjaan', 'uraian', 'deskripsi', 'deskripsi pekerjaan', 'keterangan'],
            'bukti_permintaan' => ['bukti permintaan', 'bukti_permintaan', 'nota dinas'],
            'tim' => ['tim', 'anggota tim', 'petugas', 'pelaksana'],
        ];

        foreach ($aliases as $field => $names) {
            if (in_array($normalized, $names, true)) {
                return $field;
            }
        }

        return null;
    }

    /**
     * @param  array<string, int>  $columnMap
     * @param  array<int, string>  $timColumns
     * @param  list<string>  $lokasiOptions
     * @param  list<string>  $jenisRhkOptions
     * @param  list<string>  $jenisPekerjaanOptions
     * @param  list<string>  $timOptions
     * @param  array<string, bool>  $existingKeys
     * @return array<string, mixed>|null
     */
    private function parseDataRow(
        Worksheet $sheet,
        int $rowNumber,
        array $columnMap,
        array $timColumns,
        string $visibility,
        array $lokasiOptions,
        array $jenisRhkOptions,
        array $jenisPekerjaanOptions,
        array $timOptions,
        array $existingKeys
    ): ?array {
        $readString = static function (string $field) use ($sheet, $rowNumber, $columnMap): string {
            if (! isset($columnMap[$field])) {
                return '';
            }
            $coord = Coordinate::stringFromColumnIndex($columnMap[$field]).$rowNumber;
            $cell = $sheet->getCell($coord);

            return trim((string) ($cell->getDataType() === DataType::TYPE_FORMULA
                ? $cell->getCalculatedValue()
                : $cell->getFormattedValue()));
        };

        $namaPekerjaan = $readString('nama_pekerjaan');
        $evidenceUrl = $readString('evidence_url');
        $lokasiRaw = $readString('lokasi');
        $lokasiDetail = $readString('lokasi_detail');
        $pic = $readString('pic');
        $jenisRhkRaw = $readString('jenis_rhk');
        $jenisPekerjaanRaw = $readString('jenis_pekerjaan');
        $uraian = $readString('uraian');
        $timRaw = $readString('tim');

        $rawDateValue = null;
        $formattedDateValue = '';
        $isExcelDateCell = false;
        if (isset($columnMap['tanggal'])) {
            $dateCoord = Coordinate::stringFromColumnIndex($columnMap['tanggal']).$rowNumber;
            $dateCell = $sheet->getCell($dateCoord);
            $rawDateValue = $dateCell->getDataType() === DataType::TYPE_FORMULA
                ? $dateCell->getCalculatedValue()
                : $dateCell->getValue();
            $formattedDateValue = trim((string) $dateCell->getFormattedValue());
            $isExcelDateCell = ExcelDate::isDateTime($dateCell);
        }

        // Check if Tim checkboxes have any marks
        $timFromCols = [];
        foreach ($timColumns as $colIdx => $memberName) {
            $coord = Coordinate::stringFromColumnIndex($colIdx).$rowNumber;
            $val = $sheet->getCell($coord)->getValue();
            if ($this->isTimCheckedValue($val)) {
                $timFromCols[] = $memberName;
            }
        }

        // Skip completely blank row
        $hasAnyContent = $namaPekerjaan !== ''
            || $evidenceUrl !== ''
            || $lokasiRaw !== ''
            || $uraian !== ''
            || $jenisPekerjaanRaw !== ''
            || $jenisRhkRaw !== ''
            || ($rawDateValue !== null && trim((string) $rawDateValue) !== '')
            || $timFromCols !== [];

        if (! $hasAnyContent) {
            return null;
        }

        // Skip untouched example row from the generated template
        if (str_starts_with(mb_strtolower($namaPekerjaan), 'contoh:') && str_contains($evidenceUrl, 'CONTOH_ID_FOLDER')) {
            return null;
        }

        $issues = [];
        $fuzzyNotes = [];

        // 1. Parse Date
        $dateResult = $this->parseMixedDate($rawDateValue, $formattedDateValue, $isExcelDateCell);
        $tanggalMulai = $dateResult['date'];
        if ($dateResult['error'] !== null) {
            $issues[] = $dateResult['error'];
        }

        // 2. Nama Pekerjaan
        if ($namaPekerjaan === '') {
            $issues[] = 'Nama pekerjaan wajib diisi.';
        }

        // 3. Uraian
        if ($uraian === '') {
            $issues[] = 'Uraian pekerjaan wajib diisi.';
        }

        // 4. Lokasi (fuzzy match against Master Data)
        $lokasi = '';
        if ($lokasiRaw === '') {
            $issues[] = 'Lokasi wajib diisi.';
        } else {
            $lokasiMatch = $this->fuzzyMatchOption($lokasiRaw, $lokasiOptions);
            if ($lokasiMatch['match'] !== null) {
                $lokasi = $lokasiMatch['match'];
                if ($lokasiMatch['adjusted']) {
                    $fuzzyNotes[] = "Lokasi: \"{$lokasiRaw}\" → \"{$lokasi}\"";
                }
            } else {
                $issues[] = "Lokasi \"{$lokasiRaw}\" tidak cocok dengan Master Data.";
            }
        }

        // 5. Jenis RHK (required for team, optional for private)
        $jenisRhk = '';
        if ($jenisRhkRaw === '') {
            if ($visibility === 'team') {
                $issues[] = 'Jenis RHK wajib diisi untuk laporan Tim OpsTIK.';
            }
        } else {
            $rhkMatch = $this->fuzzyMatchOption($jenisRhkRaw, $jenisRhkOptions);
            if ($rhkMatch['match'] !== null) {
                $jenisRhk = $rhkMatch['match'];
                if ($rhkMatch['adjusted']) {
                    $fuzzyNotes[] = "Jenis RHK: \"{$jenisRhkRaw}\" → \"{$jenisRhk}\"";
                }
            } else {
                $issues[] = "Jenis RHK \"{$jenisRhkRaw}\" tidak cocok dengan Master Data.";
            }
        }

        // 6. Jenis Pekerjaan (multi-value + fuzzy match)
        $jenisPekerjaan = [];
        $unmatchedPekerjaan = [];
        if ($jenisPekerjaanRaw !== '') {
            $matchedMulti = $this->matchMultiMasterValues(
                $jenisPekerjaanRaw,
                $jenisPekerjaanOptions,
                'Jenis Pekerjaan',
                $fuzzyNotes,
                $unmatchedPekerjaan
            );
            $jenisPekerjaan = $matchedMulti;
            if ($unmatchedPekerjaan !== []) {
                $issues[] = 'Jenis Pekerjaan tidak dikenali: '.implode(', ', $unmatchedPekerjaan);
            }
        }

        // 7. Tim (combine Tim: {Member} columns + legacy Tim column)
        $tim = [];
        $unmatchedTim = [];
        foreach ($timFromCols as $memberName) {
            $timMatch = $this->fuzzyMatchOption($memberName, $timOptions);
            if ($timMatch['match'] !== null) {
                $tim[] = $timMatch['match'];
            } else {
                $unmatchedTim[] = $memberName;
            }
        }
        if ($timRaw !== '') {
            $legacyTimMatched = $this->matchMultiMasterValues(
                $timRaw,
                $timOptions,
                'Tim',
                $fuzzyNotes,
                $unmatchedTim
            );
            $tim = array_merge($tim, $legacyTimMatched);
        }
        $tim = array_values(array_unique($tim));
        $unmatchedTim = array_values(array_unique($unmatchedTim));
        if ($unmatchedTim !== []) {
            $issues[] = 'Nama Tim tidak ada di Master Data: '.implode(', ', $unmatchedTim);
        }

        // 8. Evidence Link Syntax Validation (NO downloads during Dry-Run!)
        $evidenceLinkStatus = 'Kosong';
        $evidenceLinkType = 'empty';
        if ($evidenceUrl !== '') {
            try {
                $parsedDrive = $this->driveMedia->parseDriveUrl($evidenceUrl);
                if ($parsedDrive['type'] === 'folder') {
                    $evidenceLinkStatus = 'Valid Folder';
                    $evidenceLinkType = 'folder';
                } else {
                    $evidenceLinkStatus = 'Valid File';
                    $evidenceLinkType = 'file';
                }
            } catch (InvalidArgumentException $e) {
                $evidenceLinkStatus = 'URL Invalid';
                $evidenceLinkType = 'invalid';
                $issues[] = 'Link Evidence GDrive tidak valid: '.$e->getMessage();
            }
        }

        // 9. Duplicate check strictly scoped to Laporan::visibleTo($user)
        $isDuplicate = false;
        if ($tanggalMulai !== null && $namaPekerjaan !== '') {
            $dupKey = mb_strtolower(trim($namaPekerjaan)).'|'.$tanggalMulai;
            $isDuplicate = isset($existingKeys[$dupKey]);
        }

        // 10. Determine row status: error | warning | ready
        $hasHardError = $tanggalMulai === null
            || $namaPekerjaan === ''
            || $uraian === ''
            || $lokasi === ''
            || ($visibility === 'team' && $jenisRhk === '')
            || ($visibility === 'team' && $jenisRhkRaw !== '' && $jenisRhk === '')
            || $evidenceLinkType === 'invalid';

        if ($hasHardError) {
            $status = 'error';
        } elseif ($fuzzyNotes !== [] || $isDuplicate || $unmatchedPekerjaan !== [] || $unmatchedTim !== [] || ($jenisRhkRaw !== '' && $jenisRhk === '')) {
            $status = 'warning';
        } else {
            $status = 'ready';
        }

        return [
            'row_number' => $rowNumber,
            'tanggal_mulai' => $tanggalMulai,
            'nama_pekerjaan' => $namaPekerjaan,
            'evidence_url' => $evidenceUrl,
            'evidence_link_status' => $evidenceLinkStatus,
            'evidence_link_type' => $evidenceLinkType,
            'lokasi' => $lokasi,
            'lokasi_raw' => $lokasiRaw,
            'lokasi_detail' => $lokasiDetail,
            'pic' => $pic,
            'jenis_rhk' => $jenisRhk,
            'jenis_rhk_raw' => $jenisRhkRaw,
            'jenis_pekerjaan' => $jenisPekerjaan,
            'uraian' => $uraian,
            'tim' => $tim,
            'status' => $status,
            'issues' => array_values(array_unique($issues)),
            'fuzzy_notes' => array_values(array_unique($fuzzyNotes)),
            'is_duplicate' => $isDuplicate,
        ];
    }

    /**
     * @return array{date: ?string, error: ?string}
     */
    private function parseMixedDate(mixed $rawValue, string $formattedValue, bool $isExcelDateCell): array
    {
        if ($rawValue instanceof DateTimeInterface) {
            return ['date' => Carbon::instance($rawValue)->format('Y-m-d'), 'error' => null];
        }

        if (is_numeric($rawValue) && ($isExcelDateCell || ((float) $rawValue > 20000 && (float) $rawValue < 100000))) {
            try {
                $dt = ExcelDate::excelToDateTimeObject((float) $rawValue);

                return ['date' => Carbon::instance($dt)->format('Y-m-d'), 'error' => null];
            } catch (Throwable) {
                // Fall through to string parsing
            }
        }

        $candidate = trim($formattedValue !== '' ? $formattedValue : (string) $rawValue);
        if ($candidate === '') {
            return ['date' => null, 'error' => 'Tanggal wajib diisi.'];
        }

        // Strip optional Indonesian weekday prefix (e.g. "Senin, 5 Juni 2026")
        $cleaned = preg_replace('/^(?:senin|selasa|rabu|kamis|jumat|jum\'at|sabtu|minggu)\s*,?\s*/iu', '', $candidate) ?? $candidate;
        $cleaned = trim($cleaned);

        // YYYY-MM-DD or YYYY/MM/DD (with optional time)
        if (preg_match('/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})(?:[T\s].*)?$/', $cleaned, $m) === 1) {
            $year = (int) $m[1];
            $month = (int) $m[2];
            $day = (int) $m[3];
            if ($year >= 2000 && $year <= 2100 && checkdate($month, $day, $year)) {
                return ['date' => sprintf('%04d-%02d-%02d', $year, $month, $day), 'error' => null];
            }
        }

        // DD/MM/YYYY or DD-MM-YYYY or DD.MM.YYYY
        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{2,4})$/', $cleaned, $m) === 1) {
            $first = (int) $m[1];
            $second = (int) $m[2];
            $year = (int) $m[3];
            if ($year < 100) {
                $year += 2000;
            }

            if ($year >= 2000 && $year <= 2100) {
                if (checkdate($second, $first, $year)) {
                    return ['date' => sprintf('%04d-%02d-%02d', $year, $second, $first), 'error' => null];
                }
                // Fallback if month came first (e.g., 06/25/2026)
                if (checkdate($first, $second, $year)) {
                    return ['date' => sprintf('%04d-%02d-%02d', $year, $first, $second), 'error' => null];
                }
            }
        }

        // Indonesian / English month text: "5 Juni 2026", "15 Agu 2026", "12-Des-2026"
        if (preg_match('/^(\d{1,2})[\s\-\/.,]+([a-zA-Z]+)[\s\-\/.,]+\'?(\d{2,4})$/u', $cleaned, $m) === 1) {
            $day = (int) $m[1];
            $monthWord = mb_strtolower($m[2]);
            $year = (int) $m[3];
            if ($year < 100) {
                $year += 2000;
            }

            $month = self::MONTH_ALIASES[$monthWord] ?? null;
            if ($month !== null && $year >= 2000 && $year <= 2100 && checkdate($month, $day, $year)) {
                return ['date' => sprintf('%04d-%02d-%02d', $year, $month, $day), 'error' => null];
            }
        }

        return ['date' => null, 'error' => "Format tanggal tidak valid (\"{$candidate}\")."];
    }

    /**
     * @param  list<string>  $options
     * @return array{match: ?string, score: float, adjusted: bool}
     */
    private function fuzzyMatchOption(string $input, array $options): array
    {
        $cleanInput = trim($input);
        if ($cleanInput === '' || $options === []) {
            return ['match' => null, 'score' => 0.0, 'adjusted' => false];
        }

        $lowerInput = mb_strtolower($cleanInput);
        $normInput = $this->normalizeComparable($cleanInput);

        // 1. Exact case-insensitive match
        foreach ($options as $option) {
            if (mb_strtolower(trim($option)) === $lowerInput) {
                return ['match' => $option, 'score' => 100.0, 'adjusted' => false];
            }
        }

        // 2. Punctuation/whitespace normalized exact match
        foreach ($options as $option) {
            if ($this->normalizeComparable($option) === $normInput) {
                return ['match' => $option, 'score' => 99.0, 'adjusted' => true];
            }
        }

        // 3. Similarity scoring: similar_text + Levenshtein + substring bonus
        $bestOption = null;
        $bestScore = 0.0;

        foreach ($options as $option) {
            $normOption = $this->normalizeComparable($option);
            if ($normOption === '') {
                continue;
            }

            similar_text($normInput, $normOption, $simPct);

            $levPct = 0.0;
            if (strlen($normInput) <= 255 && strlen($normOption) <= 255) {
                $maxLen = max(1, strlen($normInput), strlen($normOption));
                $levPct = (1.0 - (levenshtein($normInput, $normOption) / $maxLen)) * 100.0;
            }

            $subScore = 0.0;
            if (mb_strlen($normInput) >= 4 && (str_contains($normOption, $normInput) || str_contains($normInput, $normOption))) {
                $lenRatio = min(mb_strlen($normInput), mb_strlen($normOption)) / max(1, mb_strlen($normInput), mb_strlen($normOption));
                $subScore = 70.0 + (28.0 * $lenRatio);
            }

            $score = max($simPct, $levPct, $subScore);
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestOption = $option;
            }
        }

        if ($bestOption !== null && $bestScore >= self::FUZZY_THRESHOLD_PERCENT) {
            return ['match' => $bestOption, 'score' => $bestScore, 'adjusted' => true];
        }

        return ['match' => null, 'score' => $bestScore, 'adjusted' => false];
    }

    /**
     * @param  list<string>  $options
     * @param  list<string>  $fuzzyNotes
     * @param  list<string>  $unmatched
     * @return list<string>
     */
    private function matchMultiMasterValues(
        string $rawValue,
        array $options,
        string $fieldLabel,
        array &$fuzzyNotes,
        array &$unmatched
    ): array {
        $trimmed = trim($rawValue);
        if ($trimmed === '') {
            return [];
        }

        // First test full-string match in case the option itself contains punctuation/commas
        $fullMatch = $this->fuzzyMatchOption($trimmed, $options);
        if ($fullMatch['match'] !== null && ! str_contains($trimmed, "\n")) {
            if ($fullMatch['adjusted']) {
                $fuzzyNotes[] = "{$fieldLabel}: \"{$trimmed}\" → \"{$fullMatch['match']}\"";
            }

            return [$fullMatch['match']];
        }

        $parts = preg_split('/[\r\n,;]+/u', $trimmed) ?: [];
        $matched = [];

        foreach ($parts as $part) {
            $cleanPart = preg_replace('/^(?:\d+[.)]\s*|[-•*]\s+)/u', '', trim($part)) ?? trim($part);
            if ($cleanPart === '') {
                continue;
            }

            $res = $this->fuzzyMatchOption($cleanPart, $options);
            if ($res['match'] !== null) {
                $matched[] = $res['match'];
                if ($res['adjusted']) {
                    $fuzzyNotes[] = "{$fieldLabel}: \"{$cleanPart}\" → \"{$res['match']}\"";
                }
            } else {
                $unmatched[] = $cleanPart;
            }
        }

        return array_values(array_unique($matched));
    }

    private function normalizeComparable(string $value): string
    {
        $lower = mb_strtolower(trim($value));
        $ascii = preg_replace('/[^a-z0-9\s]/u', ' ', $lower) ?? $lower;

        return trim(preg_replace('/\s+/u', ' ', $ascii) ?? $ascii);
    }

    private function isTimCheckedValue(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }

        if (! is_string($value)) {
            return false;
        }

        $norm = mb_strtolower(trim($value));

        return in_array($norm, self::TIM_TRUTHY_VALUES, true);
    }

    /**
     * @return array<string, bool>
     */
    private function buildVisibleDuplicateLookup(User $user): array
    {
        $lookup = [];

        Laporan::query()
            ->visibleTo($user)
            ->select(['nama_pekerjaan', 'tanggal_mulai'])
            ->chunk(500, function ($chunk) use (&$lookup): void {
                foreach ($chunk as $laporan) {
                    $dateStr = $laporan->tanggal_mulai?->format('Y-m-d');
                    $title = mb_strtolower(trim((string) $laporan->nama_pekerjaan));
                    if ($dateStr !== null && $title !== '') {
                        $lookup[$title.'|'.$dateStr] = true;
                    }
                }
            });

        return $lookup;
    }

    private function loadCsvFile(string $path): Spreadsheet
    {
        $handle = @fopen($path, 'rb');
        $firstLine = $handle !== false ? (string) fgets($handle, 4096) : '';
        if ($handle !== false) {
            fclose($handle);
        }

        $semicolons = substr_count($firstLine, ';');
        $commas = substr_count($firstLine, ',');
        $delimiter = $semicolons > $commas ? ';' : ',';

        $reader = new CsvReader();
        $reader->setInputEncoding('UTF-8');
        $reader->setDelimiter($delimiter);
        $reader->setEnclosure('"');

        return $reader->load($path);
    }

    /**
     * @param  list<string>  $items
     */
    private function populateMasterDataColumn(Worksheet $sheet, string $colLetter, array $items, string $fallback): void
    {
        $list = $items !== [] ? $items : [$fallback];
        foreach ($list as $idx => $value) {
            $row = $idx + 1;
            $sheet->setCellValue($colLetter.$row, $value);
        }
    }

    private function attachListValidation(Worksheet $sheet, string $sqref, string $formula, bool $strict): void
    {
        $firstCell = explode(':', $sqref)[0];
        $validation = (new DataValidation())
            ->setType(DataValidation::TYPE_LIST)
            ->setFormula1($formula)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setErrorStyle($strict ? DataValidation::STYLE_STOP : DataValidation::STYLE_INFORMATION)
            ->setShowErrorMessage($strict)
            ->setSqref($sqref);

        $sheet->getCell($firstCell)->setDataValidation($validation);
    }
}
