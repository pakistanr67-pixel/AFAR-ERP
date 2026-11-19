<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AcademicYear;
use App\Models\AfarEntry;
use App\Models\User;
use App\Services\AfarService;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\Export\ExcelExportService;
use App\Services\Export\PdfExportService;

class AfarController extends Controller
{
    /** Roles that may open the AFAR form page and the AFAR Summary Sheet. */
    private const VIEWER_ROLES = ['HOD', 'Dean', 'Admin', 'HR', 'SuperAdmin'];

    /** Roles that may enter the Chairperson's two ratings and comments. */
    private const CHAIR_ROLES = ['HOD', 'Admin', 'SuperAdmin'];

    /** Roles that may pick the College Dean's recommendation. */
    private const DEAN_ROLES = ['Dean', 'Admin', 'SuperAdmin'];

    /** Roles that may edit employee no., age, rank, contract, last year's score. */
    private const PROFILE_ROLES = ['HOD', 'Dean', 'Admin', 'HR', 'SuperAdmin'];

    public function summary(): void
    {
        AuthService::requireRole(self::VIEWER_ROLES);
        $user = AuthService::user();

        $years = (new AcademicYear())->all();
        [$yearId, $yearName] = $this->resolveYear($years);
        $sheet = $this->resolveSheet($_GET);

        $service = new AfarService();
        // Anyone with access may filter the sheet (and its exports) down to a
        // single department — HOD included; editing stays dept-scoped below.
        $departmentId = $this->resolveDepartment($_GET);
        $departments = (new User())->allDepartments();
        $groups = $yearId > 0 ? $service->summaryRows($yearId, $departmentId) : [];

        $faculty = $this->facultyDirectory($departmentId);
        $rankAbbreviations = AfarService::RANK_LABELS;
        $contractDurations = ['1 year', '2 years', '3 years', '4 years', '5 years'];

        $this->view('afar/summary', [
            'groups' => $groups,
            'years' => $years,
            'yearId' => $yearId,
            'yearName' => $yearName,
            'sheet' => $sheet,
            'user' => $user,
            'isHod' => $user['role_name'] === 'HOD',
            'departmentId' => $departmentId ?? 0,
            'hodDepartmentId' => (int)($user['department_id'] ?? 0),
            'departments' => $departments,
            'scopeLabel' => $this->scopeLabel($user, $departmentId),
            'canEditProfile' => in_array($user['role_name'], self::PROFILE_ROLES, true),
            'canEditChair' => in_array($user['role_name'], self::CHAIR_ROLES, true),
            'canEditDean' => in_array($user['role_name'], self::DEAN_ROLES, true),
            'faculty' => $faculty,
            'rankAbbreviations' => $rankAbbreviations,
            'contractDurations' => $contractDurations,
            'totalRows' => array_sum(array_map(static fn (array $g): int => count($g['rows']), $groups)),
            'completedRows' => array_sum(array_map(
                static fn (array $g): int => count(array_filter($g['rows'], static fn (array $r): bool => $r['completed'])),
                $groups
            )),
        ]);
    }

    public function show(string $facultyId): void
    {
        AuthService::requireRole(self::VIEWER_ROLES);
        $user = AuthService::user();
        $facultyId = (int)$facultyId;

        $member = (new User())->findById($facultyId);
        if (!$member || ($member['role_name'] ?? '') !== 'Faculty') {
            $_SESSION['flash_error'] = 'Faculty member not found.';
            $this->redirect('/afar/summary');
            return;
        }
        if ($user['role_name'] === 'HOD' && (int)$member['department_id'] !== (int)$user['department_id']) {
            http_response_code(403);
            exit('403 Forbidden — HODiv accounts can only open AFAR forms for their own department.');
        }

        $years = (new AcademicYear())->all();
        [$yearId, $yearName] = $this->resolveYear($years);

        $service = new AfarService();
        $computed = $yearId > 0 ? $service->compute($facultyId, $yearId) : null;

        $department = null;
        foreach ((new User())->allDepartments() as $d) {
            if ((int)$d['id'] === (int)$member['department_id']) {
                $department = $d;
                break;
            }
        }

        $this->view('afar/form', [
            'faculty' => $member,
            'department' => $department,
            'computed' => $computed,
            'years' => $years,
            'yearId' => $yearId,
            'yearName' => $yearName,
            'facultyList' => $this->facultyDirectory($user['role_name'] === 'HOD' ? (int)$user['department_id'] : null),
            'rankAbbreviations' => AfarService::RANK_LABELS,
            'recommendations' => $service->deanRecommendationOptions(),
            'isHod' => $user['role_name'] === 'HOD',
            'canEditChair' => in_array($user['role_name'], self::CHAIR_ROLES, true),
            'canEditDean' => in_array($user['role_name'], self::DEAN_ROLES, true),
            'canEditProfile' => in_array($user['role_name'], self::PROFILE_ROLES, true),
        ]);
    }

    public function update(string $facultyId): void
    {
        AuthService::requireRole(self::VIEWER_ROLES);
        $this->requireCsrf();
        $user = AuthService::user();
        $facultyId = (int)$facultyId;

        $member = (new User())->findById($facultyId);
        if (!$member || ($member['role_name'] ?? '') !== 'Faculty') {
            $_SESSION['flash_error'] = 'Faculty member not found.';
            $this->redirect('/afar/summary');
            return;
        }
        if ($user['role_name'] === 'HOD' && (int)$member['department_id'] !== (int)$user['department_id']) {
            http_response_code(403);
            exit('403 Forbidden — HODiv accounts can only edit AFAR forms for their own department.');
        }

        $years = (new AcademicYear())->all();
        [$yearId] = $this->resolveYear($years);
        if ($yearId <= 0) {
            $_SESSION['flash_error'] = 'No academic year is active, so the AFAR cannot be saved.';
            $this->redirect('/afar/summary');
            return;
        }

        $allowed = [];
        $take = function (string $field, callable $parser) use (&$allowed): void {
            // A field the role may not edit is rendered disabled and never
            // reaches $_POST; skipping it keeps the stored value intact.
            if (array_key_exists($field, $_POST)) {
                $allowed[$field] = $parser($_POST[$field]);
            }
        };

        if (in_array($user['role_name'], self::PROFILE_ROLES, true)) {
            $take('employee_no', fn ($v) => $this->nullableTrim($v));
            $take('age', fn ($v) => $this->nullableInt($v));
            $take('academic_rank', fn ($v) => $this->nullableRank($v));
            $take('date_of_joining', fn ($v) => $this->nullableTrim($v));
            $take('contract_duration', fn ($v) => $this->nullableTrim($v));
        }
        if (in_array($user['role_name'], self::CHAIR_ROLES, true)) {
            $take('chair_teaching_rating', fn ($v) => $this->nullableRating($v, 5));
            $take('chair_allied_rating', fn ($v) => $this->nullableRating($v, 5));
            $take('faculty_comment', fn ($v) => $this->nullableText($v));
            $take('chair_comment', fn ($v) => $this->nullableText($v));
        }
        if (in_array($user['role_name'], self::DEAN_ROLES, true)) {
            $take('dean_recommendation', fn ($v) => $this->nullableChoice($v));
        }

        if ($allowed === []) {
            $_SESSION['flash_error'] = 'Your role cannot edit this AFAR form.';
            $this->redirect('/afar/' . $facultyId);
            return;
        }

        (new AfarEntry())->upsert($facultyId, $yearId, (int)$member['department_id'], $allowed, array_keys($allowed));

        (new AuditService())->log('afar_updated', 'user', $facultyId, 'academic_year_id=' . $yearId);

        $_SESSION['flash_success'] = 'AFAR form saved for ' . $member['full_name'] . '.';
        $this->redirect('/afar/' . $facultyId);
    }

    public function updateSummaryRow(): void
    {
        AuthService::requireRole(self::PROFILE_ROLES);
        $this->requireCsrf();
        $user = AuthService::user();

        $facultyId = (int)($_POST['user_id'] ?? 0);
        $yearId = (int)($_POST['academic_year_id'] ?? 0);

        $member = (new User())->findById($facultyId);
        if (!$member || ($member['role_name'] ?? '') !== 'Faculty') {
            $_SESSION['flash_error'] = 'Faculty member not found.';
            $this->redirect('/afar/summary');
            return;
        }
        if ($user['role_name'] === 'HOD' && (int)$member['department_id'] !== (int)$user['department_id']) {
            http_response_code(403);
            exit('403 Forbidden — HODiv accounts can only edit their own department.');
        }
        if ($yearId <= 0) {
            $_SESSION['flash_error'] = 'Select an academic year first.';
            $this->redirect('/afar/summary');
            return;
        }

        $allowed = [];
        $take = function (string $field, callable $parser) use (&$allowed): void {
            if (array_key_exists($field, $_POST)) {
                $allowed[$field] = $parser($_POST[$field]);
            }
        };
        $take('employee_no', fn ($v) => $this->nullableTrim($v));
        $take('age', fn ($v) => $this->nullableInt($v));
        $take('academic_rank', fn ($v) => $this->nullableRank($v));
        $take('contract_duration', fn ($v) => $this->nullableTrim($v));
        $take('last_year_afar', fn ($v) => $this->nullableRating($v, 5));

        (new AfarEntry())->upsert($facultyId, $yearId, (int)$member['department_id'], $allowed, array_keys($allowed));

        (new AuditService())->log('afar_summary_row_updated', 'user', $facultyId, 'academic_year_id=' . $yearId);

        $_SESSION['flash_success'] = 'Summary sheet row saved for ' . $member['full_name'] . '.';
        $sheet = $this->resolveSheet($_POST);
        $departmentId = $this->resolveDepartment($_POST);
        $query = [];
        if ($yearId > 0) {
            $query['academic_year_id'] = $yearId;
        }
        $query['sheet'] = $sheet;
        if ($departmentId !== null) {
            $query['department_id'] = $departmentId;
        }
        $this->redirect('/afar/summary' . '?' . http_build_query($query));
    }

    public function exportExcel(): void
    {
        AuthService::requireRole(self::VIEWER_ROLES);
        $user = AuthService::user();
        $sheet = $this->resolveSheet($_GET);

        $years = (new AcademicYear())->all();
        [$yearId, $yearName] = $this->resolveYear($years);

        $departmentId = $this->resolveDepartment($_GET);
        $groups = $yearId > 0 ? (new AfarService())->summaryRows($yearId, $departmentId) : [];

        (new ExcelExportService())->exportAfarSummary($groups, $yearName, $this->scopeLabel($user, $departmentId), $sheet);
    }

    public function exportPdf(): void
    {
        AuthService::requireRole(self::VIEWER_ROLES);
        $user = AuthService::user();
        $sheet = $this->resolveSheet($_GET);

        $years = (new AcademicYear())->all();
        [$yearId, $yearName] = $this->resolveYear($years);

        $departmentId = $this->resolveDepartment($_GET);
        $groups = $yearId > 0 ? (new AfarService())->summaryRows($yearId, $departmentId) : [];

        (new PdfExportService())->exportAfarSummary($groups, $yearName, $this->scopeLabel($user, $departmentId), $sheet);
    }

    /**
     * Which of the two summary sheets is active: "department" (one sheet per
     * department, as in the college workbook) or "combined" (all departments in
     * one sheet with the Dean's signature blocks). Anything unknown falls back
     * to the department sheets.
     */
    private function resolveSheet(array $source): string
    {
        return (string)($source['sheet'] ?? '') === 'combined' ? 'combined' : 'department';
    }

    /**
     * Optional department filter for the summary sheet and its exports.
     * 0 / absent / unknown id → null (all departments). Everyone with access,
     * HOD included, may pick any department; HOD edit rights are enforced
     * separately, row by row.
     */
    private function resolveDepartment(array $source): ?int
    {
        $id = (int)($source['department_id'] ?? 0);
        if ($id <= 0) {
            return null;
        }
        foreach ((new User())->allDepartments() as $d) {
            if ((int)$d['id'] === $id) {
                return $id;
            }
        }

        return null;
    }

    private function resolveYear(array $years): array
    {
        $yearId = (int)($_GET['academic_year_id'] ?? 0);
        if ($yearId === 0) {
            $active = null;
            foreach ($years as $y) {
                if ((int)($y['is_active'] ?? 0) === 1) {
                    $active = $y;
                    break;
                }
            }
            $yearId = (int)($active['id'] ?? 0);
        }

        $yearName = '';
        foreach ($years as $y) {
            if ((int)$y['id'] === $yearId) {
                $yearName = (string)$y['name'];
                break;
            }
        }

        return [$yearId, $yearName];
    }

    private function facultyDirectory(?int $departmentId): array
    {
        $sql = 'SELECT u.id, u.full_name, u.designation, u.department_id, d.name AS department_name
                FROM users u
                JOIN roles r ON r.id = u.role_id
                JOIN departments d ON d.id = u.department_id
                WHERE r.name = :role_name AND u.is_active = 1';
        $params = ['role_name' => 'Faculty'];
        if ($departmentId !== null && $departmentId > 0) {
            $sql .= ' AND u.department_id = :department_id';
            $params['department_id'] = $departmentId;
        }
        $sql .= ' ORDER BY u.full_name';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    private function scopeLabel(array $user, ?int $departmentId): string
    {
        if ($departmentId !== null && $departmentId > 0) {
            foreach ((new User())->allDepartments() as $d) {
                if ((int)$d['id'] === $departmentId) {
                    return 'Department of ' . $d['name'];
                }
            }
        }

        return 'All Departments';
    }

    private function db(): \PDO
    {
        return \App\Core\Database::connection();
    }

    private function nullableTrim($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string)$value);

        return $value === '' ? null : $value;
    }

    private function nullableText($value): ?string
    {
        if ($value === null) {
            return null;
        }

        return trim((string)$value);
    }

    private function nullableInt($value): ?int
    {
        if ($value === null || trim((string)$value) === '') {
            return null;
        }

        return (int)$value;
    }

    private function nullableRating($value, float $max): ?float
    {
        if ($value === null || trim((string)$value) === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }
        $value = (float)$value;
        if ($value < 0 || $value > $max) {
            return null;
        }

        return round($value, 2);
    }

    private function nullableRank($value): ?string
    {
        $value = $this->nullableTrim($value);
        if ($value === null) {
            return null;
        }

        return isset(AfarService::RANK_LABELS[$value]) ? $value : null;
    }

    private function nullableChoice($value): ?string
    {
        $value = $this->nullableTrim($value);
        if ($value === null) {
            return null;
        }

        return in_array($value, (new AfarService())->deanRecommendationOptions(), true) ? $value : null;
    }
}
