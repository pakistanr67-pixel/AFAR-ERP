<?php

namespace App\Services\Export;

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfExportService
{
    public function exportAnnual(array $rows, ?array $activities = null, string $yearName = ''): void
    {
        if (!class_exists(Dompdf::class)) {
            http_response_code(500);
            echo 'PDF export dependency missing. Run composer install.';
            return;
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $html = $this->buildHtml($rows, $yearName);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="annual-report.pdf"');
        header('Cache-Control: max-age=0');
        echo $dompdf->output();
    }

    /**
     * Annual report PDF: approved activities per department / activity type.
     */
    private function buildHtml(array $rows, string $yearName = ''): string
    {
        $e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

        $html = '<!doctype html><html lang="en"><head><meta charset="UTF-8"><style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 9px; margin: 10px; }
            h1 { font-size: 14px; margin: 0 0 2px 0; text-align: center; font-weight: bold; }
            .sub { font-size: 10px; text-align: center; margin: 0 0 8px 0; color: #4b5563; }
            table { border-collapse: collapse; width: 100%; table-layout: fixed; }
            th, td { border: 1px solid #000; padding: 3px 6px; vertical-align: middle; }
            th { background: #f3f4f6; text-align: center; font-weight: bold; font-size: 9px; }
            td { font-size: 9px; }
            .num { text-align: center; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
        </style></head><body>';

        $html .= '<h1>Annual Report</h1>';
        $html .= '<div class="sub">Approved Activities by Department'
            . ($yearName !== '' ? ' &mdash; AY ' . $e($yearName) : '') . '</div>';

        $html .= '<table><thead><tr>'
            . '<th style="width:40%;">Department</th>'
            . '<th style="width:40%;">Activity Type</th>'
            . '<th style="width:20%;">Total Activities</th>'
            . '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr><td>' . $e((string)($row['department_name'] ?? '')) . '</td>'
                . '<td>' . $e((string)($row['activity_type'] ?? '')) . '</td>'
                . '<td class="num">' . (int)($row['total_activities'] ?? 0) . '</td></tr>';
        }
        $html .= '</tbody></table>';

        $html .= '</body></html>';
        return $html;
    }

    public function exportAfarSummary(array $groups, string $year, string $scope, string $sheet): void
    {
        if (!class_exists(Dompdf::class)) {
            http_response_code(500);
            echo 'PDF export dependency missing. Run composer install.';
            return;
        }

        $html = $this->buildAfarHtml($groups, $year, $scope, $sheet);

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = $sheet === 'combined'
            ? 'afar-combined-sheet-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $year) . '.pdf'
            : 'afar-department-sheets-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $year) . '.pdf';

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        echo $dompdf->output();
    }

    /**
     * Reproduces the college template (AFAR Summary Sheet 2025-26.xlsx) as PDF.
     *
     * Both sheets share the template's two-row group header
     * (No. / Details of Faculty Member / AFAR Summary / Research Score Breakdown)
     * over the 18 column captions. The department sheet repeats that block per
     * department with "Vision for the future", a Signature of Chairperson and the
     * footnotes (one worksheet per department in the workbook); the combined sheet
     * is a single table with grey "Department of X" separator rows, the
     * "Recommendation for Faculty Awards" block and Dean signatures.
     */
    private function buildAfarHtml(array $groups, string $year, string $scope, string $sheet): string
    {
        $fmt = static function ($value): string {
            if ($value === null || $value === '') {
                return '—';
            }
            return rtrim(rtrim(number_format((float)$value, 2, '.', ''), '0'), '.');
        };
        $e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

        $combined = $sheet === 'combined';
        $sheetLabel = $combined ? 'All Departments Combined' : 'Department Sheets';

        $allRows = [];
        foreach ($groups as $g) {
            foreach ($g['rows'] as $r) {
                $allRows[] = $r;
            }
        }

        // awards derivation: highest in each section
        $bestTeacher = null;
        $bestResearch = null;
        $bestCommunity = null;
        foreach ($allRows as $r) {
            if ($bestTeacher === null || (float)$r['section1'] > (float)$bestTeacher['section1']) {
                $bestTeacher = $r;
            }
            if ($bestResearch === null || (float)$r['section2_raw'] > (float)$bestResearch['section2_raw']) {
                $bestResearch = $r;
            }
            if ($bestCommunity === null || (float)$r['section3'] > (float)$bestCommunity['section3']) {
                $bestCommunity = $r;
            }
        }

        $generated = date('Y-m-d H:i:s');

        // template column proportions, in caption order (18 columns)
        $widths = [24, 46, 104, 24, 52, 46, 52, 52, 48, 36, 36, 24, 24, 24, 44, 46, 58, 96];

        $html = '<!doctype html><html lang="en"><head><meta charset="UTF-8"><style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 7.5px; margin: 6px; }
            h1 { font-size: 12px; margin: 0 0 2px 0; text-align: center; font-weight: bold; }
            .sub { font-size: 8.5px; text-align: center; margin: 0 0 2px 0; }
            .gen { font-size: 7.5px; text-align: center; color: #4b5563; margin: 0 0 6px 0; }
            table { border-collapse: collapse; width: 100%; margin-bottom: 4px; table-layout: fixed; }
            th, td { border: 1px solid #000; padding: 1px 2px; vertical-align: middle; }
            th { background: #f3f4f6; text-align: center; font-weight: bold; font-size: 7px; }
            td { font-size: 7.5px; }
            .band { background: #d9d9d9; font-size: 8.5px; font-weight: bold; }
            .sep td { background: #a6a6a6; font-weight: bold; text-align: center; font-size: 8.5px; }
            .num { text-align: center; }
            .red { color: #dc2626; font-weight: bold; }
            .title-tbl { border-collapse: collapse; width: 100%; margin: 2px 0; table-layout: fixed; }
            .title-tbl td { border: none; padding: 1px 2px; }
            .vision { width: 130px; font-size: 8px; font-weight: bold; vertical-align: middle; }
            .dept-name { text-align: center; font-size: 10.5px; font-weight: bold; }
            .sig { margin: 6px 0 4px 0; font-size: 8.5px; }
            .sig-line { border-bottom: 1px solid #000; display: inline-block; width: 200px; height: 12px; }
            .awards-title { margin-top: 8px; font-size: 9.5px; font-weight: bold; }
            .foot { margin-top: 6px; font-size: 7px; color: #374151; line-height: 1.3; }
            thead { display: table-header-group; }
            tr { page-break-inside: avoid; }
            .sig, .awards-title, .foot { page-break-inside: avoid; }
        </style></head><body>';

        $html .= '<h1>Annual Faculty Appraisal Summary Sheet</h1>';
        $html .= '<div class="sub">College of Medicine &mdash; AY ' . $e($year) . ' &mdash; ' . $e($scope)
            . ' &mdash; Sheet: ' . $sheetLabel . '</div>';
        $html .= '<div class="gen">Generated ' . $generated . ' &nbsp;&mdash;&nbsp; all scores copied from the appendix forms.</div>';

        // the template's two header rows, identical for both sheets
        $captions = [
            'Employee No.', 'Name of Faculty', 'Age*', 'Academic Rank',
            'Section I &ndash; Teaching &amp; Learning*',
            'Section II &ndash; Research &amp; Scholarly Activities*',
            'Section III &ndash; University &amp; Community Services*',
            'AFAR Score out of 5**',
            'G1 &ndash; Mandatory Requirement', 'G1 &ndash; Additional Paper',
            'G2', 'G3', 'G4', 'Total Points for Section II',
            'AFAR Score of last Academic Year', 'Contract Duration',
            'Recommendation of the Committee',
        ];
        $thead = '<thead><tr>'
            . '<th rowspan="2" style="width:' . $widths[0] . 'px;">No.</th>'
            . '<th colspan="4" class="band">Details of Faculty Member</th>'
            . '<th colspan="4" class="band">AFAR Summary</th>'
            . '<th colspan="6" class="band">Research Score Breakdown</th>'
            . '<th rowspan="2" style="width:' . $widths[15] . 'px;">AFAR Score of last Academic Year</th>'
            . '<th rowspan="2" style="width:' . $widths[16] . 'px;">Contract Duration</th>'
            . '<th rowspan="2" style="width:' . $widths[17] . 'px;">Recommendation of the Committee</th>'
            . '</tr><tr>';
        foreach ($captions as $i => $caption) {
            $thead .= '<th style="width:' . $widths[$i + 1] . 'px;">' . $caption . '</th>';
        }
        $thead .= '</tr></thead>';

        $cells = static function (array $row, int $no) use ($fmt, $e): string {
            $afar = (float)$row['afar_score'];
            $low = $afar > 0 && $afar < 3.5;
            $tr = '<tr>';
            $tr .= '<td class="num">' . $no . '</td>';
            $tr .= '<td class="num">' . $e((string)$row['employee_no']) . '</td>';
            $tr .= '<td>' . $e((string)$row['full_name']) . '</td>';
            $tr .= '<td class="num">' . ($row['age'] !== null ? (int)$row['age'] : '—') . '</td>';
            $tr .= '<td class="num">' . $e((string)$row['academic_rank']) . '</td>';
            $tr .= '<td class="num">' . $fmt($row['section1']) . '</td>';
            $tr .= '<td class="num">' . $fmt($row['section2']) . '</td>';
            $tr .= '<td class="num">' . $fmt($row['section3']) . '</td>';
            $tr .= '<td class="num' . ($low ? ' red' : '') . '">' . $fmt($row['afar_score']) . '</td>';
            $tr .= '<td class="num">' . $fmt($row['g1_mr']) . '</td>';
            $tr .= '<td class="num">' . $fmt($row['g1_ap']) . '</td>';
            $tr .= '<td class="num">' . $fmt($row['g2']) . '</td>';
            $tr .= '<td class="num">' . $fmt($row['g3']) . '</td>';
            $tr .= '<td class="num">' . $fmt($row['g4']) . '</td>';
            $tr .= '<td class="num">' . $fmt($row['section2_raw']) . '</td>';
            $tr .= '<td class="num">' . $fmt($row['last_year_afar']) . '</td>';
            $tr .= '<td>' . $e((string)$row['contract_duration']) . '</td>';
            $tr .= '<td>' . $e((string)$row['recommendation']) . '</td>';
            $tr .= '</tr>';
            return $tr;
        };

        $footnotes = '<div class="foot">'
            . '# Academic ranks - Use abbreviations: FP = Full Professor, AS = Associate Professor, AP = Assistant Professor, LT = Lecturer, IS = instructor.<br>'
            . '** AFAR Score less than 3.5 is highlighted in RED.<br>'
            . '* Put the scores in digits upto two decimal points.<br>'
            . 'G1 - MR: Mandatory requirement.<br>'
            . 'G1 - AP: Additional papers.<br>'
            . 'Age*: To be filled in by the HR.'
            . '</div>';

        if ($combined) {
            // One table: group header once, grey department separator rows,
            // numbering running continuously across departments.
            $html .= '<table>' . $thead . '<tbody>';
            $counter = 0;
            foreach ($groups as $group) {
                $html .= '<tr class="sep"><td colspan="18">Department of ' . $e($group['department_name']) . '</td></tr>';
                foreach ($group['rows'] as $row) {
                    $counter++;
                    $html .= $cells($row, $counter);
                }
            }
            $html .= '</tbody></table>';

            // awards — combined sheet only (as in the workbook)
            $html .= '<div class="awards-title">Recommendation for Faculty Awards</div>';
            $html .= '<table><thead><tr>'
                . '<th style="width:230px;">Best Faculty Award</th>'
                . '<th style="width:300px;">Name of Faculty Members</th>'
                . '<th style="width:120px;">Employee No.</th>'
                . '</tr></thead><tbody>';
            $awards = [
                'Best Teacher of the Year' => $bestTeacher,
                'Best Research Scholar of the Year' => $bestResearch,
                'Best Community Server of the Year' => $bestCommunity,
            ];
            foreach ($awards as $label => $r) {
                $html .= '<tr><td>' . $e($label) . '</td>'
                    . '<td>' . ($r ? $e((string)$r['full_name']) : '—') . '</td>'
                    . '<td class="num">' . ($r ? $e((string)$r['employee_no']) : '—') . '</td></tr>';
            }
            $html .= '</tbody></table>';

            $html .= '<div class="sig" style="margin-top:12px;">College Dean: <span class="sig-line"></span> &nbsp;&nbsp;&nbsp; Assistant Dean / Chairperson: <span class="sig-line"></span></div>';
        } else {
            // One block per department (one worksheet per department in the workbook),
            // numbering restarting at 1 for each department.
            foreach ($groups as $group) {
                $html .= '<table class="title-tbl"><tr>'
                    . '<td class="vision">Vision for the future</td>'
                    . '<td class="dept-name">Department of ' . $e($group['department_name']) . '</td>'
                    . '</tr></table>';
                $html .= '<table>' . $thead . '<tbody>';
                $no = 0;
                foreach ($group['rows'] as $row) {
                    $no++;
                    $html .= $cells($row, $no);
                }
                $html .= '</tbody></table>';
                $html .= '<div class="sig">Signature of Chairperson: <span class="sig-line"></span></div>';
                $html .= $footnotes;
            }
        }

        if ($combined) {
            $html .= $footnotes;
        }

        $html .= '</body></html>';
        return $html;
    }
}
