<?php

namespace App\Services;

use App\Core\Database;

class ReportService
{
    public function annualByDepartment(int $academicYearId): array
    {
        $sql = 'SELECT d.name AS department_name,
                       at.name AS activity_type,
                       COUNT(a.id) AS total_activities
                FROM activities a
                JOIN departments d ON d.id = a.department_id
                JOIN activity_types at ON at.id = a.activity_type_id
                WHERE a.academic_year_id = :academic_year_id
                  AND a.status = :status
                GROUP BY d.name, at.name
                ORDER BY d.name, at.name';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'academic_year_id' => $academicYearId,
            'status' => 'admin_approved',
        ]);

        return $stmt->fetchAll();
    }

    public function approvedActivitiesDetail(int $academicYearId): array
    {
        $sql = 'SELECT a.id, a.title, a.description, a.start_date, a.end_date,
                       a.location, a.total_hours, a.beneficiaries, a.outcomes,
                       a.evidence_checklist, a.created_at,
                       u.full_name AS faculty_name,
                       d.name AS department_name,
                       at.name AS activity_type_name
                FROM activities a
                JOIN users u ON u.id = a.user_id
                JOIN departments d ON d.id = a.department_id
                JOIN activity_types at ON at.id = a.activity_type_id
                WHERE a.academic_year_id = :academic_year_id
                  AND a.status = :status
                ORDER BY d.name, at.name, u.full_name';

        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([
            'academic_year_id' => $academicYearId,
            'status' => 'admin_approved',
        ]);

        $activities = $stmt->fetchAll();

        foreach ($activities as &$activity) {
            $activity['technical_details'] = $this->parseTechnicalForm((string)$activity['description']);
            $activity['base_description'] = $this->extractBaseDescription((string)$activity['description']);
        }
        unset($activity);

        return $activities;
    }

    public function summary(int $academicYearId): array
    {
        $conn = Database::connection();

        $totalStmt = $conn->prepare(
            'SELECT COUNT(*) FROM activities
             WHERE academic_year_id = :year AND status = :status'
        );
        $totalStmt->execute(['year' => $academicYearId, 'status' => 'admin_approved']);
        $totalApproved = (int)$totalStmt->fetchColumn();

        $facultyStmt = $conn->prepare(
            'SELECT COUNT(DISTINCT a.user_id) FROM activities a
             WHERE a.academic_year_id = :year AND a.status = :status'
        );
        $facultyStmt->execute(['year' => $academicYearId, 'status' => 'admin_approved']);
        $facultyCount = (int)$facultyStmt->fetchColumn();

        $deptStmt = $conn->prepare(
            'SELECT COUNT(DISTINCT a.department_id) FROM activities a
             WHERE a.academic_year_id = :year AND a.status = :status'
        );
        $deptStmt->execute(['year' => $academicYearId, 'status' => 'admin_approved']);
        $deptCount = (int)$deptStmt->fetchColumn();

        $typeStmt = $conn->prepare(
            'SELECT at.name AS label, COUNT(a.id) AS total
             FROM activities a
             JOIN activity_types at ON at.id = a.activity_type_id
             WHERE a.academic_year_id = :year AND a.status = :status
             GROUP BY at.id, at.name
             ORDER BY total DESC'
        );
        $typeStmt->execute(['year' => $academicYearId, 'status' => 'admin_approved']);
        $byType = $typeStmt->fetchAll();

        $deptDetailStmt = $conn->prepare(
            'SELECT d.name AS department_name, COUNT(a.id) AS total
             FROM activities a
             JOIN departments d ON d.id = a.department_id
             WHERE a.academic_year_id = :year AND a.status = :status
             GROUP BY d.id, d.name
             ORDER BY total DESC'
        );
        $deptDetailStmt->execute(['year' => $academicYearId, 'status' => 'admin_approved']);
        $byDepartment = $deptDetailStmt->fetchAll();

        return [
            'total_approved' => $totalApproved,
            'faculty_count' => $facultyCount,
            'department_count' => $deptCount,
            'by_type' => $byType,
            'by_department' => $byDepartment,
        ];
    }

    private function parseTechnicalForm(string $description): array
    {
        $details = [];
        if (preg_match('/\[TECHNICAL_FORM\](.*?)\[\/TECHNICAL_FORM\]/s', $description, $matches)) {
            $block = trim((string)$matches[1]);
            foreach (preg_split('/\r\n|\r|\n/', $block) as $line) {
                $line = trim((string)$line);
                if ($line === '' || strpos($line, ':') === false) {
                    continue;
                }
                [$key, $value] = array_map('trim', explode(':', $line, 2));
                if ($key !== '' && $value !== '') {
                    $details[$key] = $value;
                }
            }
        }
        return $details;
    }

    private function extractBaseDescription(string $description): string
    {
        if (preg_match('/\[TECHNICAL_FORM\](.*?)\[\/TECHNICAL_FORM\]/s', $description, $matches)) {
            return trim(str_replace((string)$matches[0], '', $description));
        }
        return $description;
    }
}
