<?php

namespace App\Services\Export;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class ExcelExportService
{
    public function exportAnnual(array $rows): void
    {
        if (!class_exists(Spreadsheet::class)) {
            http_response_code(500);
            echo 'Excel export dependency missing. Run composer install.';
            return;
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Annual Report');

        $sheet->setCellValue('A1', 'Department');
        $sheet->setCellValue('B1', 'Activity Type');
        $sheet->setCellValue('C1', 'Total Activities');

        $rowIndex = 2;
        foreach ($rows as $row) {
            $sheet->setCellValue('A' . $rowIndex, (string)($row['department_name'] ?? ''));
            $sheet->setCellValue('B' . $rowIndex, (string)($row['activity_type'] ?? ''));
            $sheet->setCellValue('C' . $rowIndex, (int)($row['total_activities'] ?? 0));
            $rowIndex++;
        }

        foreach (['A', 'B', 'C'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="annual-report.xlsx"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
    }

    public function exportAfarSummary(array $groups, string $year, string $scope, string $sheet): void
    {
        if (!class_exists(Spreadsheet::class)) {
            http_response_code(500);
            echo 'Excel export dependency missing. Run composer install.';
            return;
        }

        $spreadsheet = new Spreadsheet();
        // remove default empty sheet
        $spreadsheet->removeSheetByIndex(0);

        $fmt = static function ($value) {
            if ($value === null || $value === '') {
                return '';
            }
            return rtrim(rtrim(number_format((float)$value, 2, '.', ''), '0'), '.');
        };

        $allRows = [];
        foreach ($groups as $g) {
            foreach ($g['rows'] as $r) {
                $allRows[] = $r;
            }
        }

        if ($sheet === 'combined') {
            $ws = $spreadsheet->createSheet();
            $ws->setTitle('All Depts. Combined');
            $this->buildCombinedSheet($ws, $groups, $year, $scope, $fmt, $allRows);
        } else {
            foreach ($groups as $group) {
                $safeName = substr(preg_replace('/[\\\\\\/*?\\[\\]:]/', '', (string)$group['department_name']), 0, 31);
                if ($safeName === '') $safeName = 'Department';
                $ws = $spreadsheet->createSheet();
                $ws->setTitle($safeName);
                $this->buildDepartmentSheet($ws, $group, $year, $fmt);
            }
        }

        // Sheet1 dropdown (academic ranks + contract durations) - matches template
        $dropdown = $spreadsheet->createSheet();
        $dropdown->setTitle('Sheet1');
        $dropdown->setCellValue('A1', '# Academic ranks  - Use abbreviations');
        foreach (['FP', 'AS', 'AP', 'LT', 'IS'] as $i => $r) {
            $dropdown->setCellValue('A' . ($i + 2), $r);
        }
        $dropdown->setCellValue('A8', 'contract duration');
        $dropdown->setCellValue('A9', '1 year');
        $dropdown->setCellValue('A10', '2 years');

        // set active sheet to the first main sheet
        $spreadsheet->setActiveSheetIndex(0);

        // move Sheet1 to end? Template order: Department, Sheet1, Combined. For department mode, put Sheet1 last.
        // Reorder: keep created order but ensure Sheet1 not first. It's already after removal of default; fine.

        $filename = $sheet === 'combined'
            ? 'afar-combined-sheet-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $year) . '.xlsx'
            : 'afar-department-sheets-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $year) . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
    }

    /* ---------- Department sheet (matches template Sheet 0) ---------- */
    private function buildDepartmentSheet($ws, array $group, string $year, $fmt): void
    {
        // column widths (from template)
        $widths = ['A' => 4.57, 'B' => 9.43, 'C' => 35, 'D' => 10, 'E' => 5.43,
            'F' => 6.86, 'G' => 6.86, 'H' => 6.86, 'I' => 11.86, 'J' => 7.29,
            'K' => 7.71, 'L' => 6.43, 'M' => 6.57, 'N' => 6.71, 'O' => 11.86,
            'P' => 6.86, 'T' => 14.86];
        foreach ($widths as $col => $w) {
            $ws->getColumnDimension($col)->setWidth($w);
        }

        // title rows
        $ws->mergeCells('C1:C3');
        $ws->setCellValue('C1', 'Vision for the future');
        $ws->getStyle('C1')->getFont()->setBold(true)->setSize(9);
        $ws->getStyle('C1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);

        $ws->mergeCells('D1:T1');
        $ws->setCellValue('D1', 'Department of ' . $group['department_name']);
        $ws->getStyle('D1')->getFont()->setBold(true)->setSize(12);
        $ws->getStyle('D1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $ws->mergeCells('D2:T2');
        $ws->setCellValue('D2', 'College of Medicine');
        $ws->getStyle('D2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $ws->mergeCells('D3:T3');
        $ws->setCellValue('D3', 'Annual Faculty Appraisal Summary Sheet');
        $ws->getStyle('D3')->getFont()->setBold(true)->setSize(12);
        $ws->getStyle('D3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $ws->getRowDimension(1)->setRowHeight(21);
        $ws->getRowDimension(2)->setRowHeight(15.75);
        $ws->getRowDimension(3)->setRowHeight(54.75);

        // group header row 5
        $ws->setCellValue('A5', 'No.');
        $ws->mergeCells('B5:E5');
        $ws->setCellValue('B5', 'Details of Faculty Member');
        $ws->mergeCells('F5:I5');
        $ws->setCellValue('F5', 'AFAR Summary');
        $ws->mergeCells('J5:O5');
        $ws->setCellValue('J5', 'Research Score Breakdown');
        $ws->mergeCells('P5:T5');
        $ws->setCellValue('P5', '');
        foreach (['A5','B5','F5','J5'] as $ref) {
            $ws->getStyle($ref)->getFont()->setBold(true)->setSize(12);
            $ws->getStyle($ref)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9D9D9');
            $ws->getStyle($ref)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        }
        $ws->getRowDimension(5)->setRowHeight(16.5);

        // column header row 6
        $headers = [
            'A6' => 'No.', 'B6' => 'Employee No.', 'C6' => 'Name of Faculty  ', 'D6' => 'Age*',
            'E6' => 'Academic Rank', 'F6' => 'Section I - Teaching & Learning*',
            'G6' => 'Section II - Research & Scholarly Activi', 'H6' => 'Section III - University & Community Ser',
            'I6' => 'AFAR Score out of 5**', 'J6' => 'G1- Mandatory Requirement',
            'K6' => 'G1 - Additional Paper', 'L6' => 'G2', 'M6' => 'G3', 'N6' => 'G4',
            'O6' => 'Total Points for Section II - Research & Scholarly Activities',
            'P6' => 'AFAR Score of last Aacdemic Year', 'Q6' => 'Contract Duration',
        ];
        foreach ($headers as $ref => $val) {
            $ws->setCellValue($ref, $val);
        }
        $ws->mergeCells('R6:T6');
        $ws->setCellValue('R6', 'Recommendation of the Committee');
        $ws->mergeCells('R7:T7');
        // style header row 6
        $ws->getStyle('A6:Q6')->getFont()->setBold(true)->setSize(12);
        $ws->getStyle('A6:Q6')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $ws->getStyle('F6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('BDD7EE');
        $ws->getStyle('I6')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FBE5D6');
        $ws->getStyle('A6:T6')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $ws->getRowDimension(6)->setRowHeight(142.5);

        // data rows
        $r = 7;
        foreach ($group['rows'] as $row) {
            $ws->setCellValue('A' . $r, $r - 6);
            $ws->setCellValue('B' . $r, (string)$row['employee_no']);
            $ws->setCellValue('C' . $r, (string)$row['full_name']);
            $ws->setCellValue('D' . $r, $row['age'] !== null ? (int)$row['age'] : '');
            $ws->setCellValue('E' . $r, (string)$row['academic_rank']);
            $ws->setCellValue('F' . $r, (float)$row['section1']);
            $ws->setCellValue('G' . $r, (float)$row['section2']);
            $ws->setCellValue('H' . $r, (float)$row['section3']);
            $ws->setCellValue('I' . $r, (float)$row['afar_score']);   // value, not formula (weighted)
            $ws->setCellValue('J' . $r, (float)$row['g1_mr']);
            $ws->setCellValue('K' . $r, (float)$row['g1_ap']);
            $ws->setCellValue('L' . $r, (float)$row['g2']);
            $ws->setCellValue('M' . $r, (float)$row['g3']);
            $ws->setCellValue('N' . $r, (float)$row['g4']);
            // O = SUM(J:N) formula
            $ws->setCellValue('O' . $r, '=SUM(J' . $r . ':N' . $r . ')');
            $ws->setCellValue('P' . $r, $row['last_year_afar'] !== null ? (float)$row['last_year_afar'] : '');
            $ws->setCellValue('Q' . $r, (string)$row['contract_duration']);
            $ws->mergeCells('R' . $r . ':T' . $r);
            $ws->setCellValue('R' . $r, (string)$row['recommendation']);
            // number format
            foreach (['F','G','H','I','J','K','L','M','N','O','P'] as $col) {
                $ws->getStyle($col . $r)->getNumberFormat()->setFormatCode('0.00');
            }
            $ws->getStyle('A' . $r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $ws->getStyle('R' . $r)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
            $ws->getRowDimension($r)->setRowHeight(16.5);
            $r++;
        }

        // fill remaining rows up to 16 with empty (template has 10 rows)
        while ($r <= 16) {
            $ws->mergeCells('R' . $r . ':T' . $r);
            $ws->getRowDimension($r)->setRowHeight(16.5);
            $r++;
        }

        // signature
        $sigRow = 21;
        $ws->mergeCells('B' . $sigRow . ':C' . $sigRow);
        $ws->setCellValue('B' . $sigRow, 'Signature of Chairperson');
        $ws->getStyle('B' . $sigRow)->getFont()->setBold(true)->setSize(12);

        // footnotes
        $ws->setCellValue('C25', '# Academic ranks  - Use abbreviations');
        $ws->getStyle('C25')->getFont()->setBold(true)->setSize(9)->getColor()->setRGB('FFFF00');
        $ws->getStyle('C25')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFF00');
        $footnotes = [
            26 => ['C' => 'FP= Full Professor', 'I' => '**AFAR Score less than 3.5 please highlight in RED'],
            27 => ['C' => 'AS = Associate Professor', 'I' => '* Put the scores in digits upto two decimal points'],
            28 => ['C' => 'AP = Assistant Professor', 'I' => 'G1 - MR: Mandatory requirement'],
            29 => ['C' => 'LT = Lecturer', 'I' => 'G1 - AP: Additional papers'],
            30 => ['C' => 'IS= instructor', 'I' => 'Age* - To be filled in by the HR'],
        ];
        foreach ($footnotes as $rr => $cols) {
            foreach ($cols as $col => $val) {
                $ws->setCellValue($col . $rr, $val);
                $ws->getStyle($col . $rr)->getFont()->setSize(9);
            }
            $ws->getRowDimension($rr)->setRowHeight(15.75);
        }
        $ws->getStyle('C25')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
    }

    /* ---------- Combined sheet (matches template Sheet 2) ---------- */
    private function buildCombinedSheet($ws, array $groups, string $year, string $scope, $fmt, array $allRows): void
    {
        // column widths (combined template)
        $widths = ['A' => 5.43, 'B' => 10.43, 'C' => 42.57, 'D' => 7.71, 'E' => 11.71,
            'F' => 9.57, 'G' => 8.29, 'H' => 6, 'I' => 11, 'J' => 6.29, 'K' => 6.29,
            'L' => 6.43, 'M' => 6.43, 'N' => 7.86, 'O' => 9, 'P' => 11, 'Q' => 15,
            'R' => 7.71, 'S' => 7.71, 'T' => 21.14, 'U' => 9.14];
        foreach ($widths as $col => $w) {
            $ws->getColumnDimension($col)->setWidth($w);
        }

        // title rows
        $ws->mergeCells('C1:T1');
        $ws->setCellValue('C1', 'College of Medicine');
        $ws->getStyle('C1')->getFont()->setBold(true)->setSize(12);
        $ws->getStyle('C1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $ws->mergeCells('C2:T2');
        $ws->setCellValue('C2', 'Annual Faculty Appraisal Summary Sheet');
        $ws->getStyle('C2')->getFont()->setBold(true)->setSize(12);
        $ws->getStyle('C2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);

        $ws->getRowDimension(1)->setRowHeight(63);
        $ws->getRowDimension(2)->setRowHeight(21.75);

        // group header row 3
        $ws->mergeCells('B3:E3');
        $ws->setCellValue('B3', 'Details of Faculty Member');
        $ws->mergeCells('F3:I3');
        $ws->setCellValue('F3', 'AFAR Summary');
        $ws->mergeCells('J3:O3');
        $ws->setCellValue('J3', 'Research Score Breakdown');
        $ws->mergeCells('P3:T3');
        $ws->setCellValue('P3', '');
        foreach (['B3','F3','J3'] as $ref) {
            $ws->getStyle($ref)->getFont()->setBold(true)->setSize(12);
            $ws->getStyle($ref)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('D9D9D9');
            $ws->getStyle($ref)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        }
        $ws->getRowDimension(3)->setRowHeight(16.5);

        // column header row 4
        $ws->setCellValue('A4', 'No.');
        $ws->setCellValue('B4', 'Employee No.');
        $ws->setCellValue('C4', 'Name of Faculty  ');
        $ws->setCellValue('D4', 'Age');
        $ws->setCellValue('E4', 'Academic Rank');
        $ws->setCellValue('F4', 'Section I - Teaching & Learning*');
        $ws->setCellValue('G4', 'Section II - Research & Scholarly Activi');
        $ws->setCellValue('H4', 'Section III - University & Community Ser');
        $ws->setCellValue('I4', 'AFAR Score out of 5**');
        $ws->setCellValue('J4', 'G1- Mandatory Requirement');
        $ws->setCellValue('K4', 'G1 - Additional Paper');
        $ws->setCellValue('L4', 'G2');
        $ws->setCellValue('M4', 'G3');
        $ws->setCellValue('N4', 'G4');
        $ws->setCellValue('O4', 'Total Points for Section II - Research & Scholarly Activities');
        $ws->setCellValue('P4', 'AFAR Score during last Aacdemic Year');
        $ws->setCellValue('Q4', 'Contract Duration');
        $ws->mergeCells('R4:T4');
        $ws->setCellValue('R4', 'Recommendations of the Committee');
        $ws->getStyle('A4:T4')->getFont()->setBold(true)->setSize(12);
        $ws->getStyle('A4:T4')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $ws->getStyle('F4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('9DC3E6');
        $ws->getStyle('I4')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FBE5D6');
        $ws->getStyle('A4:T4')->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $ws->getRowDimension(4)->setRowHeight(142.5);

        $r = 5;
        $counter = 0;
        foreach ($groups as $group) {
            // department separator row
            $ws->mergeCells('A' . $r . ':T' . $r);
            $ws->setCellValue('A' . $r, 'Department of ' . $group['department_name']);
            $ws->getStyle('A' . $r)->getFont()->setBold(true)->setSize(12);
            $ws->getStyle('A' . $r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $ws->getStyle('A' . $r)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('A6A6A6');
            $ws->getRowDimension($r)->setRowHeight(16.5);
            $r++;

            foreach ($group['rows'] as $row) {
                $counter++;
                $ws->setCellValue('A' . $r, $counter);
                $ws->setCellValue('B' . $r, (string)$row['employee_no']);
                $ws->setCellValue('C' . $r, (string)$row['full_name']);
                $ws->setCellValue('D' . $r, $row['age'] !== null ? (int)$row['age'] : '');
                $ws->setCellValue('E' . $r, (string)$row['academic_rank']);
                $ws->setCellValue('F' . $r, (float)$row['section1']);
                $ws->setCellValue('G' . $r, (float)$row['section2']);
                $ws->setCellValue('H' . $r, (float)$row['section3']);
                $ws->setCellValue('I' . $r, (float)$row['afar_score']);
                $ws->setCellValue('J' . $r, (float)$row['g1_mr']);
                $ws->setCellValue('K' . $r, (float)$row['g1_ap']);
                $ws->setCellValue('L' . $r, (float)$row['g2']);
                $ws->setCellValue('M' . $r, (float)$row['g3']);
                $ws->setCellValue('N' . $r, (float)$row['g4']);
                $ws->setCellValue('O' . $r, '=SUM(J' . $r . ':N' . $r . ')');
                $ws->setCellValue('P' . $r, $row['last_year_afar'] !== null ? (float)$row['last_year_afar'] : '');
                $ws->setCellValue('Q' . $r, (string)$row['contract_duration']);
                $ws->mergeCells('R' . $r . ':T' . $r);
                $ws->setCellValue('R' . $r, (string)$row['recommendation']);
                foreach (['F','G','H','I','J','K','L','M','N','O','P'] as $col) {
                    $ws->getStyle($col . $r)->getNumberFormat()->setFormatCode('0.00');
                }
                $ws->getStyle('A' . $r)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $ws->getStyle('R' . $r)->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_TOP);
                $ws->getRowDimension($r)->setRowHeight(16.5);
                $r++;
            }
        }

        // signature labels row
        $ws->setCellValue('C' . $r, 'College Dean');
        $ws->setCellValue('P' . $r, 'Assistant Dean');
        $ws->getStyle('C' . $r)->getFont()->setBold(true)->setSize(12);
        $ws->getStyle('P' . $r)->getFont()->setBold(true)->setSize(12);
        $ws->mergeCells('P' . $r . ':T' . $r);
        $ws->getRowDimension($r)->setRowHeight(16.5);
        $sigRow = $r;
        $r += 2;

        // footnotes
        $ws->setCellValue('B' . $r, '# Academic ranks  - Use abbreviations');
        $ws->getStyle('B' . $r)->getFont()->setBold(true)->setSize(9);
        $r++;
        $footnotes = [
            ['B' => 'FP= Full Professor', 'D' => '**AFAR Score less than 3.5 please highlight in RED'],
            ['B' => 'AS = Associate Professor', 'D' => '* Put the scores in digits upto two decimal points'],
            ['B' => 'AP = Assistant Professor', 'D' => 'G1 - MR: Mandatory requirement'],
            ['B' => 'LT = Lecturer', 'D' => 'G1 - AP: Additional papers'],
            ['B' => 'IS= instructor', 'D' => 'Age* - To be filled in by the HR'],
        ];
        foreach ($footnotes as $fn) {
            foreach ($fn as $col => $val) {
                $ws->setCellValue($col . $r, $val);
                $ws->getStyle($col . $r)->getFont()->setSize(9);
            }
            $ws->getRowDimension($r)->setRowHeight(15.75);
            $r++;
        }
        $r += 3; // spacer

        // awards table
        $ws->setCellValue('C' . $r, 'Recommendation for Faculty Awards');
        $ws->getStyle('C' . $r)->getFont()->setBold(true)->setSize(12);
        $ws->mergeCells('D' . $r . ':H' . $r);
        $ws->setCellValue('D' . $r, 'Name of Faculty Members');
        $ws->getStyle('D' . $r)->getFont()->setBold(true)->setSize(12);
        $ws->mergeCells('I' . $r . ':M' . $r);
        $ws->setCellValue('I' . $r, 'Employee No.');
        $ws->getStyle('I' . $r)->getFont()->setBold(true)->setSize(12);
        $ws->getRowDimension($r)->setRowHeight(16.5);
        $r++;

        $bestTeacher = null; $bestResearch = null; $bestCommunity = null;
        foreach ($allRows as $row) {
            if ($bestTeacher === null || (float)$row['section1'] > (float)$bestTeacher['section1']) $bestTeacher = $row;
            if ($bestResearch === null || (float)$row['section2_raw'] > (float)$bestResearch['section2_raw']) $bestResearch = $row;
            if ($bestCommunity === null || (float)$row['section3'] > (float)$bestCommunity['section3']) $bestCommunity = $row;
        }
        $awards = [
            'Best Teacher of the Year' => $bestTeacher,
            'Best Research Scholar of the Year' => $bestResearch,
            'Best Community Server of the Year' => $bestCommunity,
        ];
        foreach ($awards as $label => $row) {
            $ws->setCellValue('C' . $r, $label);
            $ws->mergeCells('D' . $r . ':H' . $r);
            $ws->setCellValue('D' . $r, $row ? (string)$row['full_name'] : '');
            $ws->mergeCells('I' . $r . ':M' . $r);
            $ws->setCellValue('I' . $r, $row ? (string)$row['employee_no'] : '');
            $ws->getRowDimension($r)->setRowHeight(16.5);
            $r++;
        }
    }
}
