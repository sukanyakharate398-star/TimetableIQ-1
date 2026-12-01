<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/approved_store.php';

function export_xml_escape(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function export_column_name(int $number): string
{
    $name = '';
    while ($number > 0) {
        $number--;
        $name = chr(65 + ($number % 26)) . $name;
        $number = intdiv($number, 26);
    }
    return $name;
}

function export_cell_text(?array $entry, bool $continuation = false): string
{
    if (!$entry || empty($entry['sessionId'])) {
        return '';
    }
    $subject = (string) ($entry['subjectName'] ?? '') . ' (' . (string) ($entry['subjectCode'] ?? '') . ')';
    if ($continuation) {
        return 'Continued: ' . $subject;
    }
    $parts = [$subject, (string) ($entry['faculty'] ?? '')];
    if (!empty($entry['laboratory'])) {
        $parts[] = (string) $entry['laboratory'];
    }
    if ((int) ($entry['durationHours'] ?? 0) === 2) {
        $parts[] = '2-hour practical';
    }
    return implode(' | ', $parts);
}

function export_csv_value(string $value): string
{
    if (preg_match('/^[=+\-@\t\r]/', $value)) {
        return "'" . $value;
    }
    return $value;
}

function export_batch_name(array $batch, int $index): string
{
    $name = trim((string) ($batch['batchName'] ?? $batch['name'] ?? ''));
    return $name !== '' && !preg_match('/^(Division|Batch)\s+\d+$/i', $name)
        ? $name
        : 'Batch ' . ($index + 1);
}

function export_division_batches(array $record, int $divisionIndex): array
{
    $batches = array_values(array_filter($record['batches'] ?? [], 'is_array'));
    $hasDivisionAssignments = false;
    foreach ($batches as $batch) {
        if (array_key_exists('divisionIndex', $batch)) {
            $hasDivisionAssignments = true;
            break;
        }
    }
    if (!$hasDivisionAssignments) {
        return $batches;
    }
    return array_values(array_filter($batches, static function ($batch) use ($divisionIndex) {
        return (int) ($batch['divisionIndex'] ?? -1) === $divisionIndex;
    }));
}

function export_pdf_text(
    string $text,
    int $x,
    int $y,
    int $size = 7,
    bool $bold = false,
    array $color = [0.12, 0.18, 0.27]
): string
{
    if (function_exists('iconv')) {
        $converted = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        $text = $converted === false ? '' : $converted;
    } else {
        $text = preg_replace('/[^\x20-\x7E]/', '', $text);
    }
    $text = str_replace(["\\", "(", ")", "\r", "\n"], ["\\\\", "\\(", "\\)", '', ''], $text);
    $font = $bold ? 'F2' : 'F1';
    return sprintf(
        "%.3F %.3F %.3F rg\nBT /%s %d Tf %d %d Td (%s) Tj ET\n",
        $color[0],
        $color[1],
        $color[2],
        $font,
        $size,
        $x,
        $y,
        $text
    );
}

function export_pdf_wrap(string $text, int $limit): array
{
    $words = preg_split('/\s+/', trim($text));
    $lines = [];
    $line = '';
    foreach ($words as $word) {
        if ($line !== '' && strlen($line . ' ' . $word) > $limit) {
            $lines[] = $line;
            $line = '';
        }
        $line = $line === '' ? $word : $line . ' ' . $word;
    }
    if ($line !== '') {
        $lines[] = $line;
    }
    return $lines ?: [''];
}

function export_pdf_document(array $record, array $classes, array $teachingColumns): string
{
    $pages = [];
    $content = '';
    $y = 0;
    $pageWidth = 842;
    $margin = 28;
    $contentWidth = $pageWidth - 2 * $margin;
    $navy = [0.06, 0.17, 0.32];
    $blue = [0.11, 0.31, 0.52];
    $teal = [0.10, 0.42, 0.48];
    $ink = [0.12, 0.18, 0.27];
    $muted = [0.35, 0.41, 0.48];
    $border = [0.78, 0.82, 0.86];
    $pale = [0.95, 0.97, 0.98];
    $white = [1, 1, 1];
    $text = static function (
        int $x,
        int $baseline,
        string $value,
        int $size = 7,
        bool $bold = false,
        array $color = [0.12, 0.18, 0.27]
    ) use (&$content): void {
        $content .= export_pdf_text($value, $x, $baseline, $size, $bold, $color);
    };
    $fillRect = static function (
        int $x,
        int $top,
        int $width,
        int $height,
        array $fill,
        ?array $stroke = null
    ) use (&$content): void {
        $content .= sprintf(
            "%.3F %.3F %.3F rg\n",
            $fill[0],
            $fill[1],
            $fill[2]
        );
        if ($stroke !== null) {
            $content .= sprintf(
                "%.3F %.3F %.3F RG 0.55 w\n",
                $stroke[0],
                $stroke[1],
                $stroke[2]
            );
        }
        $content .= $x . ' ' . ($top - $height) . ' ' . $width . ' ' . $height . " re ";
        $content .= $stroke === null ? "f\n" : "B\n";
    };
    $drawHeader = static function () use (
        &$y,
        $fillRect,
        $text,
        $pageWidth,
        $navy,
        $white,
        $record
    ): void {
        $fillRect(0, 595, $pageWidth, 94, $navy);
        $text(32, 558, 'WEEKLY CLASS TIMETABLE', 19, true, $white);
        $text(32, 540, 'AUTOMATED TIMETABLE GENERATION SYSTEM', 7, true, [0.68, 0.81, 0.91]);
        $metadata = [
            ['DEPARTMENT', (string) ($record['department'] ?? '')],
            ['SEMESTER', (string) ($record['semester'] ?? '')],
            ['ACADEMIC YEAR', (string) ($record['academicYear'] ?? '')],
        ];
        $positions = [32, 300, 540];
        foreach ($metadata as $index => $item) {
            $text($positions[$index], 521, $item[0], 6, true, [0.68, 0.81, 0.91]);
            $text($positions[$index], 506, $item[1], 9, true, $white);
        }
        $text(780, 506, 'LANDSCAPE', 6, true, [0.68, 0.81, 0.91]);
        $y = 488;
    };
    $newPage = static function () use (&$pages, &$content, &$y, $drawHeader): void {
        if ($content !== '') {
            $pages[] = $content;
        }
        $content = '';
        $drawHeader();
    };
    $newPage();
    $text(32, 493, 'Short Break: 11:30 AM - 11:45 AM  |  Lunch Break: 1:30 PM - 2:15 PM', 7, false, $muted);
    $y = 477;
    $days = array_values($record['days'] ?? []);
    $columnCount = max(1, count($teachingColumns));
    $dayWidth = 58;
    $periodWidth = (int) floor(($contentWidth - $dayWidth) / $columnCount);
    $periodWidths = array_fill(0, $columnCount, $periodWidth);
    $periodWidths[$columnCount - 1] += $contentWidth - $dayWidth - array_sum($periodWidths);
    $periodHeading = static function (int $periodIndex, array $column): string {
        $number = preg_replace('/\D+/', '', (string) ($column['label'] ?? ''));
        return $number !== '' ? 'Period ' . $number : (string) ($column['label'] ?? ('Period ' . ($periodIndex + 1)));
    };

    foreach ($classes as $class) {
        $requiredHeight = 30 + 39 + count($days) * 48;
        if ($y - $requiredHeight < 48) {
            $newPage();
        }
        $division = $class['division'] ?? [];
        $divisionName = (string) ($division['name'] ?? '');
        $classroom = (string) ($division['classroom'] ?? '');
        $fillRect($margin, $y, $contentWidth, 26, [0.91, 0.94, 0.97]);
        $text($margin + 9, $y - 17, 'DIVISION  ' . $divisionName, 9, true, $navy);
        $text($margin + 350, $y - 17, 'CLASSROOM  ' . $classroom, 8, true, $blue);
        $y -= 26;
        $x = $margin;
        $headerTop = $y;
        $fillRect($x, $headerTop, $dayWidth, 39, $navy, $border);
        $text($x + 8, $headerTop - 23, 'DAY', 7, true, $white);
        $x += $dayWidth;
        foreach ($teachingColumns as $periodIndex => $column) {
            $width = $periodWidths[$periodIndex];
            $fillRect($x, $headerTop, $width, 39, $navy, $border);
            $text($x + 6, $headerTop - 14, $periodHeading($periodIndex, $column), 7, true, $white);
            $timeLines = export_pdf_wrap((string) ($column['time'] ?? ''), max(10, (int) floor($width / 3.2)));
            foreach (array_slice($timeLines, 0, 2) as $lineIndex => $timeLine) {
                $text($x + 6, $headerTop - 27 - ($lineIndex * 7), $timeLine, 6, false, [0.85, 0.90, 0.95]);
            }
            $x += $width;
        }
        $y = $headerTop - 39;

        foreach ($days as $dayIndex => $day) {
            $entries = [];
            foreach ($teachingColumns as $periodIndex => $column) {
                $entry = $class['grid'][$day][$column['index'] ?? ''] ?? null;
                $previousColumn = $periodIndex > 0 ? $teachingColumns[$periodIndex - 1] : null;
                $continuation = $entry && $previousColumn &&
                    !empty($class['grid'][$day][$previousColumn['index'] ?? '']['sessionId']) &&
                    $class['grid'][$day][$previousColumn['index'] ?? '']['sessionId'] === ($entry['sessionId'] ?? null);
                $nextColumn = $teachingColumns[$periodIndex + 1] ?? null;
                $merge = $entry && (int) ($entry['durationHours'] ?? 0) === 2 && $nextColumn &&
                    !empty($class['grid'][$day][$nextColumn['index'] ?? '']['sessionId']) &&
                    $class['grid'][$day][$nextColumn['index'] ?? '']['sessionId'] === ($entry['sessionId'] ?? null);
                $subject = $entry && !empty($entry['sessionId'])
                    ? (string) ($entry['subjectName'] ?? '') . ' (' . (string) ($entry['subjectCode'] ?? '') . ')'
                    : '';
                if ($continuation) {
                    $subject = 'Continued: ' . $subject;
                }
                $entries[] = [
                    'entry' => $entry,
                    'continuation' => (bool) $continuation,
                    'merge' => (bool) $merge,
                    'subject' => $subject,
                    'faculty' => $continuation ? '' : (string) ($entry['faculty'] ?? ''),
                    'lab' => $continuation ? '' : (string) ($entry['laboratory'] ?? ''),
                    'practical' => !$continuation && (int) ($entry['durationHours'] ?? 0) === 2
                        ? '2-hour practical'
                        : '',
                ];
            }
            $rowHeight = 48;
            if ($y - $rowHeight < 38) {
                $newPage();
            }
            $rowFill = $dayIndex % 2 === 0 ? $white : $pale;
            $fillRect($margin, $y, $dayWidth, $rowHeight, [0.91, 0.94, 0.97], $border);
            $text($margin + 7, $y - 27, (string) $day, 7, true, $navy);
            $x = $margin + $dayWidth;
            foreach ($entries as $periodIndex => $item) {
                if ($item['continuation']) {
                    continue;
                }
                $span = $item['merge'] ? 2 : 1;
                $cellWidth = array_sum(array_slice($periodWidths, $periodIndex, $span));
                $entry = $item['entry'];
                $isPractical = $entry && !empty($entry['sessionId']) &&
                    ((int) ($entry['durationHours'] ?? 0) === 2 || $item['lab'] !== '');
                $cellColor = $isPractical ? [0.89, 0.95, 0.94] : $rowFill;
                $fillRect($x, $y, $cellWidth, $rowHeight, $cellColor, $border);
                if ($isPractical) {
                    $fillRect($x, $y, 3, $rowHeight, $teal);
                }
                $textColor = $item['subject'] !== '' ? $ink : $muted;
                $subjectLines = $item['subject'] !== ''
                    ? export_pdf_wrap($item['subject'], max(12, (int) floor(($cellWidth - 12) / 3.5)))
                    : [];
                $facultyLines = $item['faculty'] !== ''
                    ? export_pdf_wrap($item['faculty'], max(12, (int) floor(($cellWidth - 12) / 3.2)))
                    : [];
                $baseline = $y - 12;
                foreach (array_slice($subjectLines, 0, 2) as $subjectLine) {
                    $text($x + 7, $baseline, $subjectLine, 7, true, $textColor);
                    $baseline -= 8;
                }
                foreach (array_slice($facultyLines, 0, 2) as $facultyLine) {
                    $text($x + 7, $baseline, $facultyLine, 6, false, $muted);
                    $baseline -= 7;
                }
                $detail = $item['lab'] !== '' ? $item['lab'] : $item['practical'];
                if ($detail !== '') {
                    $text($x + 7, $baseline, $detail, 6, true, $teal);
                }
                $x += $cellWidth;
            }
            $y -= $rowHeight;
        }
        $y -= 14;
    }

    $drawSectionTitle = static function (string $title) use (&$y, $fillRect, $text, $margin, $contentWidth, $blue): void {
        $fillRect($margin, $y, $contentWidth, 23, [0.91, 0.94, 0.97]);
        $fillRect($margin, $y, 4, 23, $blue);
        $text($margin + 12, $y - 16, $title, 9, true, $blue);
        $y -= 23;
    };
    $drawTableHeader = static function (
        array $labels,
        array $widths
    ) use (&$y, $fillRect, $text, $margin, $navy, $white, $border): void {
        $x = $margin;
        foreach ($labels as $index => $label) {
            $width = $widths[$index];
            $fillRect($x, $y, $width, 26, $navy, $border);
            $text($x + 7, $y - 17, $label, 7, true, $white);
            $x += $width;
        }
        $y -= 26;
    };
    $drawDataRow = static function (
        array $values,
        array $widths,
        int $rowHeight,
        bool $alternate
    ) use (&$y, $fillRect, $text, $margin, $border, $white, $pale, $ink, $muted): void {
        $x = $margin;
        $rowFill = $alternate ? $pale : $white;
        foreach ($values as $index => $value) {
            $width = $widths[$index];
            $fillRect($x, $y, $width, $rowHeight, $rowFill, $border);
            $fontSize = 7;
            $limit = max(10, (int) floor(($width - 14) / ($fontSize * 0.52)));
            $lines = export_pdf_wrap((string) $value, $limit);
            foreach (array_slice($lines, 0, max(1, (int) floor(($rowHeight - 8) / 9))) as $lineIndex => $lineText) {
                $text($x + 7, $y - 14 - ($lineIndex * 9), $lineText, $fontSize, $index === 0, $index === 0 ? $ink : $muted);
            }
            $x += $width;
        }
        $y -= $rowHeight;
    };
    $subjectWidths = [96, 220, 230, 112, 128];
    $subjectHeaders = ['Subject Code', 'Subject Name', 'Faculty Name', 'Periods / Week', 'Duration (hrs)'];
    $subjects = array_values(array_filter($record['subjects'] ?? [], 'is_array'));
    if ($y < 150) {
        $newPage();
    }
    $drawSectionTitle('Subject and Faculty Details');
    $drawTableHeader($subjectHeaders, $subjectWidths);
    if (!$subjects) {
        $drawDataRow(['No subject details available.', '', '', '', ''], $subjectWidths, 30, false);
    }
    foreach ($subjects as $index => $subject) {
        $values = [
            (string) ($subject['code'] ?? ''),
            (string) ($subject['name'] ?? ''),
            (string) ($subject['faculty'] ?? ''),
            (string) ($subject['periodsPerWeek'] ?? ''),
            (string) ($subject['durationHours'] ?? ''),
        ];
        $maxLines = 1;
        foreach ($values as $columnIndex => $value) {
            $maxLines = max($maxLines, count(export_pdf_wrap(
                $value,
                max(10, (int) floor(($subjectWidths[$columnIndex] - 14) / 3.64))
            )));
        }
        $rowHeight = max(30, min(54, $maxLines * 9 + 12));
        if ($y - $rowHeight < 46) {
            $newPage();
            $drawSectionTitle('Subject and Faculty Details (continued)');
            $drawTableHeader($subjectHeaders, $subjectWidths);
        }
        $drawDataRow($values, $subjectWidths, $rowHeight, $index % 2 === 1);
    }
    $batchRows = [];
    foreach ($classes as $class) {
        foreach (($class['batches'] ?? []) as $index => $batch) {
            if (is_array($batch)) {
                $batchRows[] = [
                    (string) ($class['division']['name'] ?? ''),
                    export_batch_name($batch, $index),
                    (string) ($batch['startingUsn'] ?? ''),
                    (string) ($batch['endingUsn'] ?? ''),
                ];
            }
        }
    }
    $batchWidths = [150, 210, 210, 216];
    $batchHeaders = ['Division', 'Batch Name', 'Starting USN', 'Ending USN'];
    if ($y < 100) {
        $newPage();
    }
    $drawSectionTitle('Batch Details');
    if (!$batchRows) {
        $text($margin + 8, $y - 17, 'No batch details available.', 8, false, $muted);
        $y -= 30;
    } else {
        $drawTableHeader($batchHeaders, $batchWidths);
        foreach ($batchRows as $index => $values) {
            $maxLines = 1;
            foreach ($values as $columnIndex => $value) {
                $maxLines = max($maxLines, count(export_pdf_wrap(
                    $value,
                    max(10, (int) floor(($batchWidths[$columnIndex] - 14) / 3.64))
                )));
            }
            $rowHeight = max(30, min(54, $maxLines * 9 + 12));
            if ($y - $rowHeight < 46) {
                $newPage();
                $drawSectionTitle('Batch Details (continued)');
                $drawTableHeader($batchHeaders, $batchWidths);
            }
            $drawDataRow($values, $batchWidths, $rowHeight, $index % 2 === 1);
        }
    }
    if ($content !== '') {
        $pages[] = $content;
    }

    $objects = [];
    $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
    $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
    $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
    $kids = [];
    foreach ($pages as $pageIndex => $pageContent) {
        $pageContent .= sprintf(
            "0.78 0.82 0.86 RG 0.6 w\n28 34 m 814 34 l S\n"
        );
        $pageContent .= export_pdf_text('Automated Timetable Generation System', 28, 20, 7, false, $muted);
        $pageContent .= export_pdf_text('Page ' . ($pageIndex + 1) . ' of ' . count($pages), 748, 20, 7, false, $muted);
        $pageObject = 5 + $pageIndex * 2;
        $streamObject = $pageObject + 1;
        $kids[] = $pageObject . ' 0 R';
        $objects[$pageObject] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $streamObject . ' 0 R >>';
        $objects[$streamObject] = '<< /Length ' . strlen($pageContent) . " >>\nstream\n" . $pageContent . "endstream";
    }
    $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($pages) . ' >>';

    ksort($objects);
    $pdf = "%PDF-1.4\n";
    $offsets = [0];
    foreach ($objects as $number => $object) {
        $offsets[$number] = strlen($pdf);
        $pdf .= $number . " 0 obj\n" . $object . "\nendobj\n";
    }
    $xrefOffset = strlen($pdf);
    $lastObject = max(array_keys($objects));
    $pdf .= "xref\n0 " . ($lastObject + 1) . "\n0000000000 65535 f \n";
    for ($number = 1; $number <= $lastObject; $number++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$number] ?? 0);
    }
    $pdf .= "trailer\n<< /Size " . ($lastObject + 1) . " /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF\n";
    return $pdf;
}

function export_zip_file(string $name, string $contents, int $offset): array
{
    if (!function_exists('gzdeflate')) {
        throw new RuntimeException('The zlib extension is required to create a valid Excel workbook.');
    }
    $compressed = gzdeflate($contents, 6);
    if ($compressed === false) {
        throw new RuntimeException('The Excel workbook could not be compressed.');
    }
    $crc = crc32($contents);
    $nameLength = strlen($name);
    $compressedLength = strlen($compressed);
    $contentsLength = strlen($contents);
    $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 8, 0, 33, $crc, $compressedLength, $contentsLength, $nameLength, 0) .
        $name . $compressed;
    $central = pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 8, 0, 33, $crc, $compressedLength, $contentsLength, $nameLength, 0, 0, 0, 0, 0, $offset) .
        $name;
    return [$local, $central];
}

function export_zip(array $files): string
{
    $body = '';
    $directory = '';
    foreach ($files as $name => $contents) {
        [$local, $central] = export_zip_file($name, $contents, strlen($body));
        $body .= $local;
        $directory .= $central;
    }
    $directoryOffset = strlen($body);
    $count = count($files);
    return $body . $directory .
        pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($directory), $directoryOffset, 0);
}

function export_xlsx_document(array $record, array $classes, array $teachingColumns): string
{
    $rows = [];
    $merges = [];
    $appendRow = static function (array $values, int $style = 0) use (&$rows): int {
        $rows[] = ['values' => $values, 'style' => $style];
        return count($rows);
    };
    $appendRow(['AGMR CET, Varur - Approved Timetable'], 1);
    $appendRow([
        (string) $record['department'] . ' | ' . (string) $record['semester'] .
        ' | Academic Year ' . (string) $record['academicYear']
    ]);
    $appendRow(['Short Break: 11:30 AM - 11:45 AM | Lunch Break: 1:30 PM - 2:15 PM']);
    $appendRow([]);
    foreach ($classes as $class) {
        $division = $class['division'];
        $appendRow([
            (string) $division['name'] . ' | Classroom ' . (string) $division['classroom']
        ], 1);
        $headers = ['Day'];
        foreach ($teachingColumns as $column) {
            $headers[] = $column['label'] . ' (' . $column['time'] . ')';
        }
        $appendRow($headers, 2);
        foreach (($record['days'] ?? []) as $day) {
            $values = [$day];
            $dayRow = count($rows) + 1;
            foreach ($teachingColumns as $periodIndex => $column) {
                $entry = $class['grid'][$day][$column['index']] ?? null;
                $prevColumn = $periodIndex > 0 ? $teachingColumns[$periodIndex - 1] : null;
                $continuation = $entry && $prevColumn &&
                    !empty($class['grid'][$day][$prevColumn['index']]['sessionId']) &&
                    $class['grid'][$day][$prevColumn['index']]['sessionId'] === ($entry['sessionId'] ?? null);
                $values[] = $continuation ? '' : export_cell_text($entry);
                $nextColumn = $teachingColumns[$periodIndex + 1] ?? null;
                if ($entry && (int) ($entry['durationHours'] ?? 0) === 2 && $nextColumn &&
                    !empty($class['grid'][$day][$nextColumn['index']]['sessionId']) &&
                    $class['grid'][$day][$nextColumn['index']]['sessionId'] === ($entry['sessionId'] ?? null)) {
                    $startColumn = export_column_name($periodIndex + 2);
                    $endColumn = export_column_name($periodIndex + 3);
                    $merges[] = $startColumn . $dayRow . ':' . $endColumn . $dayRow;
                }
            }
            $appendRow($values);
        }
        $appendRow([]);
    }
    $appendRow(['Subject and Faculty Details'], 1);
    $appendRow(['Subject Code', 'Subject Name', 'Faculty Name', 'Periods Per Week', 'Duration (hours)'], 2);
    foreach (($record['subjects'] ?? []) as $subject) {
        $appendRow([
            (string) $subject['code'],
            (string) $subject['name'],
            (string) $subject['faculty'],
            (string) $subject['periodsPerWeek'],
            (string) $subject['durationHours'],
        ]);
    }
    $appendRow([]);
    $appendRow(['Batch Details'], 1);
    $appendRow(['Division', 'Batch Name', 'Starting USN', 'Ending USN'], 2);
    foreach ($classes as $class) {
        foreach ($class['batches'] as $index => $batch) {
            $appendRow([
                (string) ($class['division']['name'] ?? ''),
                export_batch_name($batch, $index),
                (string) ($batch['startingUsn'] ?? ''),
                (string) ($batch['endingUsn'] ?? ''),
            ]);
        }
    }

    $sheetRows = '';
    foreach ($rows as $rowIndex => $row) {
        $number = $rowIndex + 1;
        $sheetRows .= '<row r="' . $number . '">';
        foreach ($row['values'] as $columnIndex => $value) {
            $reference = export_column_name($columnIndex + 1) . $number;
            $style = $row['style'] ? ' s="' . $row['style'] . '"' : '';
            $sheetRows .= '<c r="' . $reference . '" t="inlineStr"' . $style . '><is><t xml:space="preserve">' .
                export_xml_escape((string) $value) . '</t></is></c>';
        }
        $sheetRows .= '</row>';
    }
    $mergeXml = $merges
        ? '<mergeCells count="' . count($merges) . '"><mergeCell ref="' . implode('"/><mergeCell ref="', $merges) . '"/></mergeCells>'
        : '';
    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
        '<cols><col min="1" max="1" width="18" customWidth="1"/><col min="2" max="7" width="28" customWidth="1"/></cols>' .
        '<sheetData>' . $sheetRows . '</sheetData>' . $mergeXml . '</worksheet>';
    $types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
        '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
        '<Default Extension="xml" ContentType="application/xml"/>' .
        '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
        '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
        '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
        '</Types>';
    $rootRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
        '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
        '</Relationships>';
    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" ' .
        'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' .
        '<sheet name="Approved Timetable" sheetId="1" r:id="rId1"/></sheets></workbook>';
    $workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
        '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>' .
        '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>' .
        '</Relationships>';
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
        '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
        '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="16"/><name val="Calibri"/></font>' .
        '<font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts>' .
        '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>' .
        '<fill><patternFill patternType="solid"><fgColor rgb="FF082B60"/><bgColor indexed="64"/></patternFill></fill></fills>' .
        '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>' .
        '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
        '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>' .
        '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0"/>' .
        '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>' .
        '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

    return export_zip([
        '[Content_Types].xml' => $types,
        '_rels/.rels' => $rootRels,
        'xl/workbook.xml' => $workbook,
        'xl/_rels/workbook.xml.rels' => $workbookRels,
        'xl/styles.xml' => $styles,
        'xl/worksheets/sheet1.xml' => $sheet,
    ]);
}

$format = strtolower((string) ($_GET['format'] ?? ''));
$id = (string) ($_GET['id'] ?? '');
if (!in_array($format, ['pdf', 'xlsx', 'csv'], true) || $id === '') {
    send_json(400, ['error' => 'Choose an approved timetable and a supported export format.']);
}

try {
    $record = null;
    foreach (read_approved_store() as $candidate) {
        if (is_array($candidate) && ($candidate['status'] ?? '') === 'approved' &&
            isset($candidate['id']) && hash_equals((string) $candidate['id'], $id)) {
            $record = $candidate;
            break;
        }
    }
    if (!$record) {
        send_json(404, ['error' => 'The approved timetable was not found.']);
    }
} catch (RuntimeException $exception) {
    send_json(500, ['error' => $exception->getMessage()]);
}

$teachingColumns = array_values(array_filter($record['columns'] ?? [], static function ($column) {
    return is_array($column) && ($column['kind'] ?? '') === 'teaching';
}));
$classes = [];
$divisionDetails = $record['divisionDetails'] ?? array_map(static function ($name) {
    return ['name' => (string) $name, 'classroom' => ''];
}, $record['divisions'] ?? []);
foreach ($divisionDetails as $divisionIndex => $division) {
    if (!is_array($division)) {
        continue;
    }
    $divisionName = (string) ($division['name'] ?? '');
    $grid = $record['timetableByDivision'][$divisionName] ?? null;
    if (!is_array($grid)) {
        $legacyGrids = $record['timetableByClass'] ?? [];
        $legacyKey = $divisionName . ' / Batch 1';
        if (!isset($legacyGrids[$legacyKey])) {
            $legacyKey = '';
            foreach (array_keys($legacyGrids) as $candidateKey) {
                if (is_string($candidateKey) && strpos($candidateKey, $divisionName . ' / ') === 0) {
                    $legacyKey = $candidateKey;
                    break;
                }
            }
        }
        $grid = $legacyKey !== '' ? ($legacyGrids[$legacyKey] ?? null) : null;
    }
    if (is_array($grid)) {
        $classes[] = [
            'division' => $division,
            'batches' => export_division_batches($record, (int) $divisionIndex),
            'grid' => $grid,
        ];
    }
}
if (!$teachingColumns || !$classes || empty($record['days'])) {
    send_json(422, ['error' => 'The approved timetable data is incomplete and cannot be exported.']);
}

$filenameBase = strtolower(preg_replace(
    '/[^A-Za-z0-9-]+/',
    '-',
    (string) $record['department'] . '-' . (string) $record['semester'] . '-' . (string) $record['academicYear']
));

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filenameBase . '-approved-timetable.csv"');
    header('Cache-Control: no-store');
    $output = fopen('php://output', 'wb');
    if ($output === false) {
        send_json(500, ['error' => 'The CSV file could not be created.']);
    }
    $writeCsv = static function (array $values) use ($output): void {
        fputcsv($output, array_map(static function ($value) {
            return export_csv_value((string) $value);
        }, $values));
    };
    fwrite($output, "\xEF\xBB\xBF");
    $writeCsv(['College', 'AGMR CET, Varur']);
    $writeCsv(['Department', $record['department'], 'Semester', $record['semester'], 'Academic Year', $record['academicYear']]);
    $writeCsv(['Short Break', '11:30 AM - 11:45 AM', 'Lunch Break', '1:30 PM - 2:15 PM']);
    foreach ($classes as $class) {
        $writeCsv([]);
        $writeCsv([
            'Division', $class['division']['name'],
            'Classroom', $class['division']['classroom'],
        ]);
        $headers = ['Day'];
        foreach ($teachingColumns as $column) {
            $headers[] = $column['label'] . ' (' . $column['time'] . ')';
        }
        $writeCsv($headers);
        foreach ($record['days'] as $day) {
            $values = [$day];
            foreach ($teachingColumns as $periodIndex => $column) {
                $entry = $class['grid'][$day][$column['index']] ?? null;
                $previousColumn = $periodIndex > 0 ? $teachingColumns[$periodIndex - 1] : null;
                $continuation = $entry && $previousColumn &&
                    !empty($class['grid'][$day][$previousColumn['index']]['sessionId']) &&
                    $class['grid'][$day][$previousColumn['index']]['sessionId'] === ($entry['sessionId'] ?? null);
                $values[] = $continuation ? '' : export_cell_text($entry);
            }
            $writeCsv($values);
        }
    }
    $writeCsv([]);
    $writeCsv(['Batch Details']);
    $writeCsv(['Division', 'Batch Name', 'Starting USN', 'Ending USN']);
    foreach ($classes as $class) {
        foreach ($class['batches'] as $index => $batch) {
            $writeCsv([
                (string) ($class['division']['name'] ?? ''),
                export_batch_name($batch, $index),
                (string) ($batch['startingUsn'] ?? ''),
                (string) ($batch['endingUsn'] ?? ''),
            ]);
        }
    }
    fclose($output);
    exit;
}

if ($format === 'pdf') {
    try {
        $document = export_pdf_document($record, $classes, $teachingColumns);
    } catch (Throwable $exception) {
        send_json(500, ['error' => 'The PDF export could not be generated: ' . $exception->getMessage()]);
    }
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filenameBase . '-approved-timetable.pdf"');
    header('Content-Length: ' . strlen($document));
    header('Cache-Control: no-store');
    echo $document;
    exit;
}

try {
    $document = export_xlsx_document($record, $classes, $teachingColumns);
} catch (Throwable $exception) {
    send_json(500, ['error' => $exception->getMessage()]);
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filenameBase . '-approved-timetable.xlsx"');
header('Content-Length: ' . strlen($document));
header('Cache-Control: no-store');
echo $document;
