<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AcademicYear;
use App\Services\AuthService;
use App\Services\Export\ExcelExportService;
use App\Services\Export\PdfExportService;
use App\Services\ReportService;

class ReportController extends Controller
{
    public function annual(): void
    {
        AuthService::requireRole(['Admin', 'Dean', 'SuperAdmin', 'HR']);

        $years = (new AcademicYear())->all();
        $yearId = (int)($_GET['academic_year_id'] ?? 0);
        if ($yearId === 0) {
            $active = (new AcademicYear())->active();
            $yearId = (int)($active['id'] ?? 0);
        }

        $yearName = '';
        foreach ($years as $y) {
            if ((int)$y['id'] === $yearId) {
                $yearName = $y['name'];
                break;
            }
        }

        $reportService = new ReportService();
        $rows = $yearId > 0 ? $reportService->annualByDepartment($yearId) : [];
        $summary = $yearId > 0 ? $reportService->summary($yearId) : [
            'total_approved' => 0,
            'faculty_count' => 0,
            'department_count' => 0,
            'by_type' => [],
            'by_department' => [],
        ];
        $detailedActivities = $yearId > 0 ? $reportService->approvedActivitiesDetail($yearId) : [];

        $this->view('reports/annual', [
            'rows' => $rows,
            'yearId' => $yearId,
            'yearName' => $yearName,
            'years' => $years,
            'summary' => $summary,
            'detailedActivities' => $detailedActivities,
        ]);
    }

    public function exportPdf(): void
    {
        AuthService::requireRole(['Admin', 'Dean', 'SuperAdmin', 'HR']);
        $yearId = (int)($_GET['academic_year_id'] ?? 0);
        $reportService = new ReportService();
        $rows = $reportService->annualByDepartment($yearId);
        $activities = $reportService->approvedActivitiesDetail($yearId);
        $yearName = '';
        foreach ((new AcademicYear())->all() as $y) {
            if ((int)$y['id'] === $yearId) {
                $yearName = $y['name'];
                break;
            }
        }
        (new PdfExportService())->exportAnnual($rows, $activities, $yearName);
    }

    public function exportExcel(): void
    {
        AuthService::requireRole(['Admin', 'Dean', 'SuperAdmin', 'HR']);
        $yearId = (int)($_GET['academic_year_id'] ?? 0);
        $reportService = new ReportService();
        $rows = $reportService->annualByDepartment($yearId);
        $activities = $reportService->approvedActivitiesDetail($yearId);
        $yearName = '';
        foreach ((new AcademicYear())->all() as $y) {
            if ((int)$y['id'] === $yearId) {
                $yearName = $y['name'];
                break;
            }
        }
        (new ExcelExportService())->exportAnnual($rows, $activities, $yearName);
    }
}
