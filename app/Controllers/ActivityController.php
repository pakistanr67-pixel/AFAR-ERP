<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\AcademicYear;
use App\Models\Activity;
use App\Models\User;
use App\Services\AuthService;
use App\Services\NotificationService;
use PDO;

class ActivityController extends Controller
{
    private const MODULES = [
        'appendix-a' => ['id' => 6, 'label' => 'Appendix A: Evaluation of Teaching by Students', 'type' => 'appendix', 'filled_by' => 'secretary', 'max_points' => 2, 'weight' => 40, 'score_field' => 'Average Rating', 'score_scale' => 5, 'desc' => 'Student evaluation scores for teaching (Fall + Spring), compiled by the Secretariat from LOGSIS for each faculty member. Maximum 2 points with 40% weight.'],
        'appendix-b' => ['id' => 7, 'label' => 'Appendix B: Other Academic Activities of Faculty', 'type' => 'appendix', 'max_points' => null, 'weight' => null, 'score_field' => null, 'score_scale' => null, 'desc' => 'Fall and Spring figures for academic advising, final year projects, course projects, guest lectures, field visits and other academic activities, with supporting evidence. Reported data only — no AFAR score.'],
        'appendix-c' => ['id' => 8, 'label' => 'Appendix C: Research & Scholarly Activities', 'type' => 'appendix', 'max_points' => null, 'weight' => null, 'score_field' => 'Grand Total', 'score_scale' => null, 'desc' => 'Publications, grants, patents, books, and conference contributions with structured scoring. Grand total uncapped.'],
        'appendix-d' => ['id' => 9, 'label' => 'Appendix D: University & Community Services', 'type' => 'appendix', 'max_points' => 5, 'weight' => null, 'score_field' => 'Final Rating', 'score_scale' => 5, 'desc' => 'University committees, administrative responsibilities, and community service. Maximum 5 points.'],
        'appendix-e' => ['id' => 10, 'label' => 'Appendix E: Self-Evaluation', 'type' => 'appendix', 'max_points' => null, 'weight' => null, 'score_field' => 'Mean Rating', 'score_scale' => 5, 'desc' => 'Self-evaluation with 10 assessment elements rated on a 1-5 scale. Mean rating calculated automatically.'],
        'appendix-f' => ['id' => 11, 'label' => 'Appendix F: Peer Review Form', 'type' => 'appendix', 'max_points' => null, 'weight' => null, 'score_field' => 'Peer Mean Rating', 'score_scale' => 5, 'desc' => 'Confidential peer assessment of 10 elements rated on a 1-5 scale. The Chairperson initiates it and assigns a peer reviewer; the reviewer submits the form back to the Chairperson directly, without disclosing it to the concerned faculty member.'],
        'appendix-g' => ['id' => 12, 'label' => 'Appendix G: Professional Development for Teaching & Learning', 'type' => 'appendix', 'max_points' => 5, 'weight' => null, 'score_field' => 'Final Score', 'score_scale' => 5, 'desc' => 'Advanced HE, CELTA/DELTA, CTL workshops, international programs, MOHERI workshops, and other activities. Maximum 5 points.'],
    ];

    /**
     * Guest lecture evidence items, keyed by the slug used in file input names.
     * Kept in sync with the checklist rendered on the Appendix B form.
     */
    private const GUEST_LECTURE_EVIDENCE = [
        'invitation_email' => 'Invitation email',
        'invitation_letter' => 'Invitation letter',
        'programme_agenda' => 'Programme / agenda',
        'presentation_slides' => 'Presentation slides',
        'cover_page' => 'Cover page',
        'poster_flyer' => 'Poster / flyer',
        'certificate' => 'Certificate',
        'photographs' => 'Photographs',
        'attendance_sheet' => 'Attendance sheet',
        'video_recording' => 'Video recording',
        'session_abstract' => 'Session description / learning outcomes',
        'session_report' => 'Post-session report / reflection',
        'participant_feedback' => 'Participant feedback / evaluation',
        'host_confirmation' => 'Host confirmation / thank-you letter',
        'media_coverage' => 'Media coverage / proceedings reference',
    ];

    /**
     * University & community service evidence items, keyed by the slug used in
     * file input names. Kept in sync with the Appendix D checklist.
     */
    private const SERVICE_EVIDENCE = [
        'invitation_appointment_email' => 'Invitation / appointment email',
        'appointment_or_nomination_letter' => 'Appointment or nomination letter',
        'terms_of_reference_mandate' => 'Terms of reference / mandate',
        'meeting_agenda' => 'Meeting agenda',
        'minutes_of_meeting' => 'Minutes of meeting',
        'attendance_participation_record' => 'Attendance / participation record',
        'event_programme_schedule' => 'Event programme / schedule',
        'poster_flyer_announcement' => 'Poster / flyer / announcement',
        'report_outcome_summary' => 'Report / outcome summary',
        'certificate_appreciation_letter' => 'Certificate / appreciation letter',
        'photographs' => 'Photographs',
        'media_coverage_press_release' => 'Media coverage / press release',
    ];

    public function modules(): void
    {
        AuthService::requireAuth();

        $activity = new Activity();
        $user = AuthService::user();
        $roleName = (string)($user['role_name'] ?? 'Faculty');
        $isFaculty = $roleName === 'Faculty';
        $isSecretary = $roleName === 'Secretary';
        $stats = $activity->moduleStatsForRole($roleName, (int)$user['id'], (int)($user['department_id'] ?? 0));
        $appendixPoints = $roleName === 'Faculty' ? $activity->appendixPointsByType((int)$user['id']) : [];

        // Only the AFAR Appendix modules are offered on the submission page.
        // Appendix A is compiled by the Secretariat; faculty never see it.
        $modules = array_filter(self::MODULES, static function (array $module) use ($roleName): bool {
            if ($module['type'] !== 'appendix') {
                return false;
            }
            if ($roleName === 'Secretary') {
                return ($module['filled_by'] ?? '') === 'secretary';
            }
            if ($roleName === 'Faculty') {
                return ($module['filled_by'] ?? '') !== 'secretary';
            }
            return true;
        });
        foreach ($modules as $slug => $module) {
            $typeId = (int)$module['id'];
            $modules[$slug]['stats'] = $stats[$typeId] ?? ['draft' => 0, 'pending' => 0, 'approved' => 0, 'total' => 0];
            $raw = $appendixPoints[$typeId] ?? null;
            $modules[$slug]['points'] = null;
            if ($raw !== null && $module['type'] === 'appendix' && $module['max_points'] !== null && $module['score_scale'] !== null) {
                $scaled = ((float)$raw / (float)$module['score_scale']) * (float)$module['max_points'];
                $modules[$slug]['points'] = min((float)$module['max_points'], round($scaled, 2));
            }
        }

        $this->view('activities/modules', [
            'user' => $user,
            'modules' => $modules,
            'isFaculty' => $isFaculty,
            'isSecretary' => $isSecretary,
            'roleName' => $roleName,
            'heroTitle' => match ($roleName) {
                'Faculty' => 'Select an appendix to begin your submission',
                'Secretary' => 'Select an appendix to compile',
                'HOD' => 'Review the AFAR appendices for your department',
                'Dean' => 'Browse the AFAR appendices across the institution',
                'HR' => 'Browse the AFAR appendices across the institution',
                default => 'Browse the AFAR appendices across the institution',
            },
            'heroText' => in_array($roleName, ['Faculty', 'Secretary'], true)
                ? 'Each AFAR appendix (A–G) provides a dedicated submission and review workflow, unified under a single approval pipeline and annual reporting system.'
                : 'Each AFAR appendix (A–G) provides a dedicated submission and review workflow, unified under a single approval pipeline and annual reporting system. Open an appendix to work through its records.',
        ]);

    }

    public function module(string $slug): void
    {
        AuthService::requireAuth();
        $module = $this->moduleFromSlug($slug);
        if (!$module) {
            http_response_code(404);
            exit('Module not found');
        }

        $user = AuthService::user();
        $activityModel = new Activity();

        if ($user['role_name'] === 'Faculty' && (int)$module['id'] === 6) {
            http_response_code(403);
            exit('Appendix A is compiled by the Secretariat and is not available to faculty.');
        }
        if ($user['role_name'] === 'Secretary' && (int)$module['id'] !== 6) {
            http_response_code(403);
            exit('Secretariat accounts can only access Appendix A.');
        }

        $search = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $page = max(1, (int)($_GET['page'] ?? 1));

        if ($user['role_name'] === 'Faculty' && (int)$module['id'] === 11) {
            // Appendix F is confidential: faculty only see peer reviews assigned
            // to them as the reviewer, never reviews about themselves.
            $result = $activityModel->paginatedPeerReviewsForReviewer((int)$user['id'], $search, $status, $page);
        } elseif ($user['role_name'] === 'Faculty') {
            $result = $activityModel->paginatedByUserAndType((int)$user['id'], (int)$module['id'], $search, $status, $page);
        } else {
            $result = $activityModel->paginatedForRoleAndType($user['role_name'], (int)$user['department_id'], (int)$module['id'], $search, $status, $page);
        }

        $pageTitle = $module['label'];
        if (!preg_match('/Activities$/i', $pageTitle)) {
            $pageTitle .= ' Activities';
        }

        $this->view('activities/index', [
            'activities' => $result['items'],
            'user' => $user,
            'moduleSlug' => $slug,
            'pageTitle' => $pageTitle,
            'search' => $search,
            'filterStatus' => $status,
            'pagination' => $result,
            'appendices' => $this->appendixOptions((string)$user['role_name']),
        ]);
    }

    public function index(): void
    {
        AuthService::requireAuth();
        $user = AuthService::user();
        $activityModel = new Activity();

        $search = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $page = max(1, (int)($_GET['page'] ?? 1));

        $result = match ($user['role_name']) {
            'Faculty' => $activityModel->paginatedByUser((int)$user['id'], $search, $status, $page),
            'Secretary' => $activityModel->paginatedForRole('Secretary', (int)$user['department_id'], $search, $status, $page),
            default => $activityModel->paginatedForRole($user['role_name'], (int)$user['department_id'], $search, $status, $page),
        };

        $pageTitle = match($user['role_name']) {
            'HOD'   => $status === '' ? 'Activities Awaiting HODiv Review' : 'Department Activities',
            'Admin' => $status === '' ? 'Activities Awaiting Final Approval' : 'All Submitted Activities',
            'Dean'  => $status === '' ? 'Activities Awaiting Dean Approval' : 'All Submitted Activities',
            'Secretary' => 'Appendix A — Teaching Evaluation',
            default => 'Activities',
        };

        $this->view('activities/index', [
            'activities' => $result['items'],
            'user' => $user,
            'pageTitle' => $pageTitle,
            'search' => $search,
            'filterStatus' => $status,
            'pagination' => $result,
            'appendices' => $this->appendixOptions((string)$user['role_name']),
        ]);
    }

    /**
     * Options for the appendix quick-switcher on the records page.
     *
     * @return array<string, string> slug => label
     */
    private function appendixOptions(string $roleName): array
    {
        $options = [];
        foreach (self::MODULES as $slug => $module) {
            if ($module['type'] !== 'appendix') {
                continue;
            }
            $filledBy = $module['filled_by'] ?? 'faculty';
            // Appendix A is compiled by the Secretariat and is never offered to faculty.
            if ($roleName === 'Faculty' && $filledBy === 'secretary') {
                continue;
            }
            if ($roleName === 'Secretary' && $filledBy !== 'secretary') {
                continue;
            }
            $options[$slug] = $module['label'];
        }
        return $options;
    }

    public function create(?string $slug = null): void
    {
        AuthService::requireRole(['Faculty', 'Secretary']);
        $activeYear = (new AcademicYear())->active();
        $user = AuthService::user();
        $roleName = (string)($user['role_name'] ?? '');

        if ($slug === null) {
            // Every submission is an AFAR appendix; pick one from the modules page.
            $this->redirect('/activities/modules');
            return;
        }

        $selectedModule = $this->moduleFromSlug($slug);
        if (!$selectedModule) {
            http_response_code(404);
            exit('Module not found');
        }

        $isAppendixA = (int)$selectedModule['id'] === 6;
        if ($isAppendixA && $roleName !== 'Secretary') {
            $_SESSION['flash_error'] = 'Appendix A is compiled by the Secretariat from LOGSIS, not by faculty.';
            $this->redirect('/activities/modules');
            return;
        }
        if (!$isAppendixA && $roleName === 'Secretary') {
            $_SESSION['flash_error'] = 'Secretariat accounts only compile Appendix A.';
            $this->redirect('/activities/modules');
            return;
        }
        if ((int)$selectedModule['id'] === 11) {
            $_SESSION['flash_error'] = 'Appendix F peer reviews are initiated by the Chairperson of the Department.';
            $this->redirect('/activities/modules');
            return;
        }

        $departmentId = (int)($user['department_id'] ?? 0);
        $departmentName = '';
        if ($departmentId > 0) {
            $db = Database::connection();
            $stmt = $db->prepare('SELECT name FROM departments WHERE id = ?');
            $stmt->execute([$departmentId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $departmentName = $row['name'] ?? '';
        }

        $this->view('activities/create', [
            'activeYear' => $activeYear,
            'selectedModule' => $selectedModule,
            'moduleSlug' => $slug,
            'old' => $_SESSION['form_old'] ?? [],
            'facultyName' => $isAppendixA ? '' : ($user['full_name'] ?? ''),
            'departmentName' => $departmentName,
            'facultyOptions' => $isAppendixA ? (new User())->findFacultyByDepartment($departmentId) : [],
            'subjectUserId' => $isAppendixA ? (int)($_GET['faculty_id'] ?? 0) : 0,
            'isSecretary' => $roleName === 'Secretary',
            'enteredByName' => $user['full_name'] ?? '',
        ]);
        unset($_SESSION['form_old']);
    }

    public function store(): void
    {
        AuthService::requireRole(['Faculty', 'Secretary']);
        $this->requireCsrf();
        $user = AuthService::user();
        $roleName = (string)($user['role_name'] ?? '');

        $title = trim($_POST['title'] ?? '');
        $baseDescription = trim($_POST['description'] ?? '');
        $activityTypeId = (int)($_POST['activity_type_id'] ?? 0);
        $academicYearId = (int)($_POST['academic_year_id'] ?? 0);

        $isAppendixA = $activityTypeId === 6;
        if ($isAppendixA && $roleName !== 'Secretary') {
            http_response_code(403);
            exit('Appendix A is compiled by the Secretariat.');
        }
        if (!$isAppendixA && $roleName === 'Secretary') {
            http_response_code(403);
            exit('Secretariat accounts can only submit Appendix A.');
        }

        if ($activityTypeId === 11) {
            http_response_code(403);
            exit('Appendix F peer reviews are initiated by the Chairperson, not submitted by faculty.');
        }

        $errors = [];

        // Appendix A belongs to a faculty member; the Secretariat enters it on
        // their behalf. The owner (user_id) is the faculty member, and the
        // secretary is stored as entered_by_user_id for the audit trail.
        $subjectId = (int)$user['id'];
        if ($isAppendixA) {
            $subjectId = (int)($_POST['subject_user_id'] ?? 0);
            $subject = null;
            foreach ((new User())->findFacultyByDepartment((int)$user['department_id']) as $member) {
                if ((int)$member['id'] === $subjectId) {
                    $subject = $member;
                    break;
                }
            }
            if (!$subject) {
                $errors[] = 'Select the faculty member this Appendix A belongs to.';
            }
            if ($title === '') {
                $title = 'Teaching Evaluation — ' . ($subject['full_name'] ?? 'Faculty');
            }
            if ($baseDescription === '') {
                $baseDescription = 'Student evaluation data for ' . ($subject['full_name'] ?? 'the faculty member')
                    . ', compiled from LOGSIS by the Secretariat.';
            }
        }

        if ($title === '') $errors[] = 'Title is required.';
        if ($baseDescription === '') $errors[] = 'Description is required.';

        $validModuleIds = array_column(self::MODULES, 'id');
        if (!in_array($activityTypeId, $validModuleIds, true)) {
            $errors[] = 'Please select a valid activity module.';
        }

        $activeYear = (new AcademicYear())->active();
        if ($academicYearId <= 0 || !$activeYear || (int)$activeYear['id'] !== $academicYearId) {
            $errors[] = 'No active academic year is set. Contact Admin.';
        }

        if ($activityTypeId === 6) {
            $fallRating = trim($_POST['fall_rating'] ?? '');
            $springRating = trim($_POST['spring_rating'] ?? '');
            if ($fallRating === '') {
                $errors[] = 'Fall semester Faculty rating is required.';
            } elseif (!is_numeric($fallRating) || (float)$fallRating < 0 || (float)$fallRating > 5) {
                $errors[] = 'Fall semester rating must be between 0 and 5.';
            }
            if ($springRating === '') {
                $errors[] = 'Spring semester Faculty rating is required.';
            } elseif (!is_numeric($springRating) || (float)$springRating < 0 || (float)$springRating > 5) {
                $errors[] = 'Spring semester rating must be between 0 and 5.';
            }
            foreach (['fall_university', 'fall_college', 'fall_department', 'spring_university', 'spring_college', 'spring_department'] as $field) {
                $val = trim($_POST[$field] ?? '');
                if ($val !== '' && (!is_numeric($val) || (float)$val < 0 || (float)$val > 5)) {
                    $label = ucwords(str_replace(['fall_', 'spring_'], ['', 'Spring '], $field));
                    $errors[] = $label . ' rating must be between 0 and 5.';
                }
            }
        }

        if ($activityTypeId === 7) {
            $countFields = [
                'adv_fall' => 'Academic advising (Fall)',
                'adv_spring' => 'Academic advising (Spring)',
                'fyp_fall' => 'Final year projects (Fall)',
                'fyp_spring' => 'Final year projects (Spring)',
                'cp_fall' => 'Course projects (Fall)',
                'cp_spring' => 'Course projects (Spring)',
                'gl_fall' => 'Guest lectures (Fall)',
                'gl_spring' => 'Guest lectures (Spring)',
                'fv_fall' => 'Field visits (Fall)',
                'fv_spring' => 'Field visits (Spring)',
            ];
            foreach ($countFields as $field => $label) {
                $val = trim((string)($_POST[$field] ?? ''));
                if ($val !== '' && (!ctype_digit($val) || (int)$val < 0)) {
                    $errors[] = $label . ' must be a non-negative whole number.';
                }
            }
        }

        if ($activityTypeId === 9) {
            $a1Names = $_POST['svc_a1_name'] ?? [];
            $a1Roles = $_POST['svc_a1_role'] ?? [];
            $a2Names = $_POST['svc_a2_name'] ?? [];
            $a2Roles = $_POST['svc_a2_role'] ?? [];
            $a3Names = $_POST['svc_a3_name'] ?? [];
            $b1Names = $_POST['svc_b1_name'] ?? [];
            $b2Names = $_POST['svc_b2_name'] ?? [];
            $cscecNames = $_POST['svc_cscec_name'] ?? [];

            $hasEntry = false;
            if (is_array($a1Names)) {
                foreach ($a1Names as $i => $name) {
                    $n = trim($name);
                    if ($n !== '') {
                        $hasEntry = true;
                        $role = trim($a1Roles[$i] ?? '');
                        if ($role === '') $errors[] = 'A1 Row ' . ($i + 1) . ': role is required when name is provided.';
                    }
                }
            }
            if (is_array($a2Names)) {
                foreach ($a2Names as $i => $name) {
                    $n = trim($name);
                    if ($n !== '') {
                        $hasEntry = true;
                        $role = trim($a2Roles[$i] ?? '');
                        if ($role === '') $errors[] = 'A2 Row ' . ($i + 1) . ': role is required when name is provided.';
                    }
                }
            }
            foreach ([$a3Names, $b1Names, $b2Names, $cscecNames] as $names) {
                if (is_array($names)) {
                    foreach ($names as $name) { if (trim((string)$name) !== '') $hasEntry = true; }
                }
            }
            if (!$hasEntry) $errors[] = 'At least one service entry is required.';
        }

        if ($activityTypeId === 10) {
            $hasRating = false;
            for ($i = 0; $i < 10; $i++) {
                $r = (int)($_POST["rd_eval_$i"] ?? 0);
                if ($r >= 1 && $r <= 5) $hasRating = true;
            }
            if (!$hasRating) $errors[] = 'At least one assessment rating is required.';
        }

        if ($activityTypeId === 11) {
            $hasPeerRating = false;
            for ($i = 0; $i < 10; $i++) {
                $r = (int)($_POST["rd_peer_eval_$i"] ?? 0);
                if ($r >= 1 && $r <= 5) $hasPeerRating = true;
            }
            if (!$hasPeerRating) $errors[] = 'At least one peer assessment rating is required.';
        }

        if (!empty($errors)) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            $_SESSION['form_old'] = $_POST;
            $slug = null;
            foreach (self::MODULES as $s => $m) {
                if ((int)$m['id'] === $activityTypeId) { $slug = $s; break; }
            }
            $this->redirect('/activities/create' . ($slug ? '/' . $slug : ''));
        }

        $technicalDetails = $this->collectTechnicalDetails($activityTypeId, $_POST);

        $description = $baseDescription;
        $lines = [];
        foreach ($technicalDetails as $key => $value) {
            if ($value !== '') {
                $lines[] = $key . ': ' . $value;
            }
        }
        if (!empty($lines)) {
            $description .= "\n\n[TECHNICAL_FORM]\n" . implode("\n", $lines) . "\n[/TECHNICAL_FORM]";
        }

        $activityId = (new Activity())->create([
            'user_id' => $subjectId,
            'entered_by_user_id' => $isAppendixA ? (int)$user['id'] : null,
            'department_id' => (int)$user['department_id'],
            'academic_year_id' => $academicYearId,
            'activity_type_id' => $activityTypeId,
            'title' => $title,
            'description' => $description,
            'start_date' => trim((string)($_POST['start_date'] ?? '')),
            'end_date' => trim((string)($_POST['end_date'] ?? '')),
            'location' => trim((string)($_POST['location'] ?? '')),
            'total_hours' => trim((string)($_POST['hours'] ?? '')),
            'beneficiaries' => trim((string)($_POST['beneficiaries'] ?? '')),
            'outcomes' => trim((string)($_POST['outcomes'] ?? '')),
            'evidence_checklist' => implode(', ', array_filter(array_map('trim', (array)($_POST['evidence'] ?? [])))),
        ]);

        if (isset($_FILES['attachment']) && (int)$_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $this->saveAttachment((int)$activityId, (array)$_FILES['attachment']);
        } elseif (isset($_FILES['attachment']) && (int)$_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
            $_SESSION['flash_error'] = 'Activity saved, but the attachment could not be uploaded.';
        }
        $this->saveEvidenceAttachments((int)$activityId, 'gl_evidence_file_fall', 'Fall - Guest Lecture', self::GUEST_LECTURE_EVIDENCE);
        $this->saveEvidenceAttachments((int)$activityId, 'gl_evidence_file_spring', 'Spring - Guest Lecture', self::GUEST_LECTURE_EVIDENCE);
        $this->saveEvidenceAttachments((int)$activityId, 'svc_evidence_file', 'Appendix D', self::SERVICE_EVIDENCE);

        // "Save & Submit for Review" saves first, then runs the normal submit
        // validation and HODiv notification — the same path as the record page.
        if (!empty($_POST['submit_for_review'])) {
            $this->submit((string)$activityId);
        }

        $this->redirect('/activities/' . (int)$activityId);
    }

    /**
     * Chairperson (HOD) initiates a confidential Appendix F peer review and
     * assigns a faculty reviewer. The subject faculty member is never notified
     * and can never list or open the record.
     */
    public function peerReviewInitiate(): void
    {
        AuthService::requireRole(['HOD']);
        $user = AuthService::user();

        $this->view('activities/peer-review-initiate', [
            'user' => $user,
            'faculty' => (new User())->findFacultyByDepartment((int)$user['department_id']),
            'activeYear' => (new AcademicYear())->active(),
            'old' => $_SESSION['peer_review_old'] ?? [],
        ]);
        unset($_SESSION['peer_review_old']);
    }

    public function peerReviewStore(): void
    {
        AuthService::requireRole(['HOD']);
        $this->requireCsrf();
        $user = AuthService::user();
        $activeYear = (new AcademicYear())->active();

        $subjectId = (int)($_POST['subject_user_id'] ?? 0);
        $reviewerId = (int)($_POST['reviewer_user_id'] ?? 0);

        $faculty = (new User())->findFacultyByDepartment((int)$user['department_id']);
        $byId = [];
        foreach ($faculty as $member) {
            $byId[(int)$member['id']] = $member;
        }

        $errors = [];
        if (!$activeYear) {
            $errors[] = 'No active academic year is set. Contact the Administrator.';
        }
        if (!isset($byId[$subjectId])) {
            $errors[] = 'Select the faculty member being reviewed from your department.';
        }
        if (!isset($byId[$reviewerId])) {
            $errors[] = 'Select a peer reviewer from your department.';
        }
        if ($subjectId > 0 && $subjectId === $reviewerId) {
            $errors[] = 'The peer reviewer must be a different faculty member from the subject faculty.';
        }
        if (empty($errors) && (new Activity())->findActivePeerReview($subjectId, (int)$activeYear['id'])) {
            $errors[] = 'An active Appendix F peer review already exists for this faculty member for the current academic year.';
        }

        if (!empty($errors)) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            $_SESSION['peer_review_old'] = $_POST;
            $this->redirect('/peer-reviews/initiate');
        }

        $subject = $byId[$subjectId];
        $reviewer = $byId[$reviewerId];

        $description = 'Confidential Appendix F peer review initiated by the Chairperson of the Department. '
            . 'This form is submitted directly to the Chairperson and is not disclosed to the subject faculty member.';
        $description .= "\n\n[TECHNICAL_FORM]\n"
            . 'Peer Reviewer: ' . $reviewer['full_name'] . "\n"
            . 'Peer Subject: ' . $subject['full_name'] . "\n"
            . '[/TECHNICAL_FORM]';

        $activityModel = new Activity();
        $activityId = $activityModel->create([
            'user_id' => $subjectId,
            'peer_reviewer_id' => $reviewerId,
            'department_id' => (int)$user['department_id'],
            'academic_year_id' => (int)$activeYear['id'],
            'activity_type_id' => 11,
            'title' => 'Peer Review — ' . $subject['full_name'],
            'description' => $description,
            'start_date' => '',
            'end_date' => '',
            'location' => '',
            'total_hours' => '',
            'beneficiaries' => '',
            'outcomes' => '',
            'evidence_checklist' => '',
        ]);

        $activityModel->addApprovalLog(
            $activityId,
            (int)$user['id'],
            'peer_review_initiated',
            'Confidential peer review initiated for ' . $subject['full_name'] . ' with ' . $reviewer['full_name'] . ' as peer reviewer'
        );

        (new NotificationService())->notify(
            $reviewerId,
            'Confidential Peer Review Assigned',
            'The Chairperson assigned you a confidential Appendix F peer review for ' . $subject['full_name'] . '. Submit it directly to the Chairperson; it is not disclosed to the subject faculty member.',
            $reviewer['email'] ?? null,
            '/activities/' . $activityId
        );

        $_SESSION['flash_success'] = 'Confidential peer review initiated and assigned to ' . $reviewer['full_name'] . '.';
        $this->redirect('/activities/' . $activityId);
    }

    public function edit(string $id): void
    {
        AuthService::requireRole(['Faculty', 'Secretary']);
        $user = AuthService::user();
        $activity = (new Activity())->find((int)$id);
        $isPeerReview = $activity && (int)$activity['activity_type_id'] === 11;
        $isAppendixA = $activity && (int)$activity['activity_type_id'] === 6;

        $canEdit = $activity
            && in_array($activity['status'], ['draft', 'rejected'], true)
            && $this->canManageActivity($activity, $user);

        if (!$canEdit) {
            http_response_code(403);
            exit($isPeerReview
                ? 'Only the assigned peer reviewer can edit this confidential Appendix F record.'
                : ($isAppendixA
                    ? 'Only the Secretariat of the faculty member\'s department can edit Appendix A.'
                    : 'You can only edit your own draft or rejected activities.'));
        }

        $activeYear = (new AcademicYear())->active();
        $moduleId = (int)$activity['activity_type_id'];
        $parsed = $this->parseTechnicalDetails((string)$activity['description']);

        $facultyName = $user['full_name'] ?? '';
        $peerReviewerName = '';
        if ($isPeerReview) {
            // The reviewer fills the form; the subject faculty name is printed on it.
            $facultyName = (string)($activity['owner_name'] ?? '');
            $peerReviewerName = $user['full_name'] ?? '';
        } elseif ($isAppendixA) {
            // The Secretariat compiles the form for the subject faculty member.
            $facultyName = (string)($activity['owner_name'] ?? '');
        }

        $departmentName = '';
        $departmentId = ($isPeerReview || $isAppendixA) ? (int)$activity['department_id'] : (int)($user['department_id'] ?? 0);
        if ($departmentId > 0) {
            $db = Database::connection();
            $stmt = $db->prepare('SELECT name FROM departments WHERE id = ?');
            $stmt->execute([$departmentId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $departmentName = $row['name'] ?? '';
        }

        // Appendix B — guest-lecture evidence already uploaded on this record,
        // keyed by checklist slug so the edit form can link to each file.
        // saveAttachment() stores labels inside file_name:
        //   "Fall - Guest Lecture - Invitation email - my-file.pdf"
        $glExistingFall = [];
        $glExistingSpring = [];
        if ($moduleId === 7) {
            $glStmt = Database::connection()->prepare(
                'SELECT id, file_name, size_bytes FROM attachments
                  WHERE activity_id = ? AND (file_name LIKE ? OR file_name LIKE ?)
                  ORDER BY id DESC'
            );
            $glStmt->execute([
                (int)$activity['id'],
                'Fall - Guest Lecture - %',
                'Spring - Guest Lecture - %',
            ]);
            $glMapped = $this->mapGuestLectureEvidence($glStmt->fetchAll(PDO::FETCH_ASSOC));
            $glExistingFall = $glMapped['Fall'];
            $glExistingSpring = $glMapped['Spring'];
        }

        $this->view('activities/edit', [
            'activity' => $activity,
            'activeYear' => $activeYear,
            'technicalDetails' => $parsed['details'],
            'baseDescription' => $parsed['description'],
            'allowsResubmit' => true,
            'facultyName' => $facultyName,
            'departmentName' => $departmentName,
            'isPeerReview' => $isPeerReview,
            'isAppendixA' => $isAppendixA,
            'peerReviewerName' => $peerReviewerName,
            'glExistingFall' => $glExistingFall,
            'glExistingSpring' => $glExistingSpring,
        ]);
    }

    public function update(string $id): void
    {
        AuthService::requireRole(['Faculty', 'Secretary']);
        $this->requireCsrf();

        $user = AuthService::user();
        $activityModel = new Activity();
        $activity = $activityModel->find((int)$id);
        $isPeerReview = $activity && (int)$activity['activity_type_id'] === 11;
        $isAppendixA = $activity && (int)$activity['activity_type_id'] === 6;

        $canUpdate = $activity
            && in_array($activity['status'], ['draft', 'rejected'], true)
            && $this->canManageActivity($activity, $user);

        if (!$canUpdate) {
            http_response_code(403);
            exit($isPeerReview
                ? 'Only the assigned peer reviewer can update this confidential Appendix F record.'
                : ($isAppendixA
                    ? 'Only the Secretariat of the faculty member\'s department can update Appendix A.'
                    : 'You can only update your own draft or rejected activities.'));
        }

        $title = trim($_POST['title'] ?? '');
        $baseDescription = trim($_POST['description'] ?? '');
        if ($title === '' || $baseDescription === '') {
            $_SESSION['flash_error'] = 'Title and description are required.';
            $this->redirect('/activities/' . (int)$id . '/edit');
        }

        $activityTypeId = (int)$activity['activity_type_id'];
        if ($isPeerReview) {
            // The reviewer identity is fixed at initiation and cannot be edited.
            $_POST['rd_peer_reviewer'] = (string)($user['full_name'] ?? '');
        }
        $technicalDetails = $this->collectTechnicalDetails($activityTypeId, $_POST);

        $description = $baseDescription;
        $lines = [];
        foreach ($technicalDetails as $key => $value) {
            if ($value !== '' && $value !== ' to ') {
                $lines[] = $key . ': ' . $value;
            }
        }
        if (!empty($lines)) {
            $description .= "\n\n[TECHNICAL_FORM]\n" . implode("\n", $lines) . "\n[/TECHNICAL_FORM]";
        }

        $activityModel->update((int)$id, [
            'title' => $title,
            'description' => $description,
            'start_date' => trim((string)($_POST['start_date'] ?? '')),
            'end_date' => trim((string)($_POST['end_date'] ?? '')),
            'location' => trim((string)($_POST['location'] ?? '')),
            'total_hours' => trim((string)($_POST['hours'] ?? '')),
            'beneficiaries' => trim((string)($_POST['beneficiaries'] ?? '')),
            'outcomes' => trim((string)($_POST['outcomes'] ?? '')),
            'evidence_checklist' => implode(', ', array_filter(array_map('trim', (array)($_POST['evidence'] ?? [])))),
        ]);

        if (isset($_FILES['attachment']) && (int)$_FILES['attachment']['error'] === UPLOAD_ERR_OK) {
            $this->saveAttachment((int)$id, (array)$_FILES['attachment']);
        } elseif (isset($_FILES['attachment']) && (int)$_FILES['attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
            $_SESSION['flash_error'] = 'Activity saved, but the attachment could not be uploaded.';
        }
        $this->saveEvidenceAttachments((int)$id, 'gl_evidence_file_fall', 'Fall - Guest Lecture', self::GUEST_LECTURE_EVIDENCE);
        $this->saveEvidenceAttachments((int)$id, 'gl_evidence_file_spring', 'Spring - Guest Lecture', self::GUEST_LECTURE_EVIDENCE);
        $this->saveEvidenceAttachments((int)$id, 'svc_evidence_file', 'Appendix D', self::SERVICE_EVIDENCE);

        $_SESSION['flash_success'] = 'Activity updated successfully.';

        // "Save & Submit / Resubmit" saves first, then runs the normal
        // validation, transition and HODiv notification.
        if (!empty($_POST['submit_for_review'])) {
            if ((string)$activity['status'] === 'rejected') {
                $this->resubmit((string)$id);
            }
            $this->submit((string)$id);
        }

        $this->redirect('/activities/' . (int)$id);
    }

    public function resubmit(string $id): void
    {
        AuthService::requireRole(['Faculty', 'Secretary']);
        $this->requireCsrf();
        $user = AuthService::user();
        $activityModel = new Activity();
        $activity = $activityModel->find((int)$id);
        $isPeerReview = $activity && (int)$activity['activity_type_id'] === 11;
        $isAppendixA = $activity && (int)$activity['activity_type_id'] === 6;

        $isAllowedUser = $activity && $this->canManageActivity($activity, $user);

        if (!$isAllowedUser) {
            $_SESSION['flash_error'] = $isPeerReview
                ? 'Only the assigned peer reviewer can resubmit this record.'
                : ($isAppendixA
                    ? 'Only the Secretariat of this department can resubmit Appendix A.'
                    : 'Activity not found or not owned by you.');
            $this->redirect('/activities');
        }
        if ($activity['status'] !== 'rejected') {
            $_SESSION['flash_error'] = 'Only submissions returned for revision can be resubmitted.';
            $this->redirect('/activities/' . (int)$id);
        }
        if (!$activityModel->hasRequiredTechnicalFields((int)$id)) {
            $_SESSION['flash_error'] = 'Complete all technical form fields (dates, location, hours, beneficiaries, and outcomes) before submission.';
            $this->redirect('/activities/' . (int)$id);
        }

        if (!$activityModel->transition((int)$id, 'rejected', 'submitted')) {
            $_SESSION['flash_error'] = 'This activity was already resubmitted or modified.';
            $this->redirect('/activities/' . (int)$id);
        }

        $activityModel->addApprovalLog((int)$id, (int)$user['id'], 'resubmitted', $isPeerReview
            ? 'Confidential peer review resubmitted to the Chairperson'
            : ($isAppendixA ? 'Appendix A updated by the Secretariat and resubmitted for Chairperson review' : 'Revised and resubmitted for Chairperson review'));

        $hods = (new User())->findHodsByDepartment((int)$activity['department_id']);
        $notificationService = new NotificationService();
        foreach ($hods as $hod) {
            if ($isPeerReview) {
                $notificationService->notify((int)$hod['id'], 'Peer Review Resubmitted', 'A confidential Appendix F peer review has been resubmitted to the Chairperson.', $hod['email'], '/activities/' . (int)$id);
            } elseif ($isAppendixA) {
                $notificationService->notify((int)$hod['id'], 'Appendix A Resubmitted', 'Appendix A for ' . ($activity['owner_name'] ?? 'a faculty member') . ' has been updated by the Secretariat and resubmitted for your review.', $hod['email'] ?? null, '/activities/' . (int)$id);
            } else {
                $notificationService->notify((int)$hod['id'], 'Revision Resubmitted', 'A submission returned for revision has been updated and resubmitted for your review.', $hod['email'], '/activities/' . (int)$id);
            }
        }

        $_SESSION['flash_success'] = 'Activity resubmitted for review.';
        $this->redirect('/activities/' . (int)$id);
    }

    public function delete(string $id): void
    {
        AuthService::requireRole(['Faculty', 'Secretary']);
        $this->requireCsrf();

        $activityModel = new Activity();
        $user = AuthService::user();
        $activity = $activityModel->find((int)$id);

        $canDelete = $activity
            && $activity['status'] === 'draft'
            && $this->canManageActivity($activity, $user);

        if (!$canDelete) {
            http_response_code(403);
            exit('You can only delete draft records you are responsible for.');
        }

        $activityModel->delete((int)$id);
        $_SESSION['flash_success'] = 'Activity deleted.';
        $this->redirect('/activities');
    }

    public function show(string $id): void
    {
        AuthService::requireAuth();
        $user = AuthService::user();
        $activity = (new Activity())->find((int)$id);

        if (!$activity) {
            http_response_code(404);
            exit('Activity not found');
        }

        $role = $user['role_name'];
        $isPeerReview = (int)$activity['activity_type_id'] === 11;
        $isAppendixA = (int)$activity['activity_type_id'] === 6;
        $isPeerReviewer = $isPeerReview && (int)($activity['peer_reviewer_id'] ?? 0) === (int)$user['id'];
        $viewable = in_array($role, ['Admin', 'Dean', 'SuperAdmin', 'HR'], true);
        if ($role === 'Faculty') {
            // Appendix F is confidential between the Chairperson, the reviewer
            // and the Chairperson. The subject faculty member cannot view it.
            // Appendix A is compiled by the Secretariat and is hidden from faculty.
            $viewable = $isPeerReview
                ? $isPeerReviewer
                : ((int)$activity['user_id'] === (int)$user['id'] && !$isAppendixA);
        } elseif ($role === 'Secretary') {
            $viewable = $isAppendixA && (int)$activity['department_id'] === (int)$user['department_id'];
        } elseif ($role === 'HOD') {
            $viewable = (int)$activity['department_id'] === (int)$user['department_id'];
        }

        if (!$viewable) {
            http_response_code(403);
            exit('You do not have permission to view this activity.');
        }

        $parsed = $this->parseTechnicalDetails((string)$activity['description']);

        $technicalDetails = [];
        $fieldMap = [
            'Date Range' => trim((string)($activity['start_date'] ?? '')) . (trim((string)($activity['end_date'] ?? '')) !== '' ? ' to ' . trim((string)$activity['end_date']) : ''),
            'Location' => trim((string)($activity['location'] ?? '')),
            'Total Hours' => trim((string)($activity['total_hours'] ?? '')),
            'Beneficiaries' => trim((string)($activity['beneficiaries'] ?? '')),
            'Outcome Summary' => trim((string)($activity['outcomes'] ?? '')),
            'Evidence' => trim((string)($activity['evidence_checklist'] ?? '')),
        ];
        foreach ($fieldMap as $key => $value) {
            if ($value !== '') {
                $technicalDetails[$key] = $value;
            }
        }
        foreach ($parsed['details'] as $key => $value) {
            if ($value === '' || trim((string)$value) === 'to') {
                continue;
            }
            if (!isset($technicalDetails[$key])) {
                $technicalDetails[$key] = $value;
            }
        }

        $this->view('activities/show', [
            'activity' => $activity,
            'user' => AuthService::user(),
            'baseDescription' => $parsed['description'],
            'technicalDetails' => $technicalDetails,
            'isPeerReview' => $isPeerReview,
            'isPeerReviewer' => $isPeerReviewer,
            'isAppendixA' => $isAppendixA,
        ]);
    }

    public function downloadAttachment(string $id, string $attachmentId): void
    {
        AuthService::requireAuth();
        $user = AuthService::user();

        $stmt = \App\Core\Database::connection()->prepare(
            'SELECT a.*, at.id AS att_id, at.file_name, at.file_path, at.mime_type, at.size_bytes
             FROM attachments at
             JOIN activities a ON a.id = at.activity_id
             WHERE at.id = :att_id AND a.id = :activity_id
             LIMIT 1'
        );
        $stmt->execute(['att_id' => (int)$attachmentId, 'activity_id' => (int)$id]);
        $file = $stmt->fetch();

        if (!$file) {
            http_response_code(404);
            exit('Attachment not found.');
        }

        $role = $user['role_name'];
        $isPeerReview = (int)$file['activity_type_id'] === 11;
        $isAppendixA = (int)$file['activity_type_id'] === 6;
        $viewable = in_array($role, ['Admin', 'Dean', 'SuperAdmin', 'HR'], true);
        if ($role === 'Faculty') {
            $viewable = $isPeerReview
                ? (int)$file['peer_reviewer_id'] === (int)$user['id']
                : ((int)$file['user_id'] === (int)$user['id'] && !$isAppendixA);
        } elseif ($role === 'Secretary') {
            $viewable = $isAppendixA && (int)$file['department_id'] === (int)$user['department_id'];
        } elseif ($role === 'HOD') {
            $viewable = (int)$file['department_id'] === (int)$user['department_id'];
        }

        if (!$viewable) {
            http_response_code(403);
            exit('You do not have permission to download this attachment.');
        }

        $path = BASE_PATH . ltrim((string)$file['file_path'], '/');
        if (!is_file($path)) {
            http_response_code(404);
            exit('File no longer exists on the server.');
        }

        header('Content-Type: ' . ($file['mime_type'] ?: 'application/octet-stream'));
        header('Content-Length: ' . (int)$file['size_bytes']);
        header('Content-Disposition: attachment; filename="' . basename((string)$file['file_name']) . '"');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    public function submit(string $id): void
    {
        AuthService::requireRole(['Faculty', 'Secretary']);
        $this->requireCsrf();
        $user = AuthService::user();
        $activityModel = new Activity();
        $activity = $activityModel->find((int)$id);
        $isPeerReview = $activity && (int)$activity['activity_type_id'] === 11;
        $isAppendixA = $activity && (int)$activity['activity_type_id'] === 6;

        if (!$activity) {
            $_SESSION['flash_error'] = 'Activity not found.';
            $this->redirect('/activities');
        }

        $isAllowedUser = $this->canManageActivity($activity, $user);
        if (!$isAllowedUser) {
            $_SESSION['flash_error'] = $isPeerReview
                ? 'Only the assigned peer reviewer can submit this record.'
                : ($isAppendixA
                    ? 'Only the Secretariat of this department can submit Appendix A.'
                    : 'You can only submit your own activities.');
            $this->redirect('/activities');
        }
        if ($activity['status'] !== 'draft') {
            $_SESSION['flash_error'] = 'Only draft activities can be submitted.';
            $this->redirect('/activities/' . (int)$id);
        }

        if ($isPeerReview) {
            $parsed = $this->parseTechnicalDetails((string)$activity['description']);
            $ratings = json_decode((string)($parsed['details']['Peer Assessment Ratings'] ?? '[]'), true) ?: [];
            $scored = array_values(array_filter($ratings, static fn($r) => (int)$r >= 1 && (int)$r <= 5));
            if (empty($scored)) {
                $_SESSION['flash_error'] = 'At least one peer assessment rating is required before submission.';
                $this->redirect('/activities/' . (int)$id . '/edit');
            }
            $mean = round(array_sum(array_map('intval', $scored)) / count($scored), 2);
            if ($mean >= 5.0 && trim((string)($parsed['details']['Peer Comment'] ?? '')) === '') {
                $_SESSION['flash_error'] = 'A mean rating of 5 must be justified in the Reviewer\'s Comment before submission.';
                $this->redirect('/activities/' . (int)$id . '/edit');
            }
        } elseif (!$activityModel->hasRequiredTechnicalFields((int)$id)) {
            $_SESSION['flash_error'] = 'Complete all technical form fields (dates, location, hours, beneficiaries, and outcomes) before submission.';
            $this->redirect('/activities/' . (int)$id);
        }

        if (!$activityModel->transition((int)$id, 'draft', 'submitted')) {
            $_SESSION['flash_error'] = 'This activity has already been submitted or modified.';
            $this->redirect('/activities/' . (int)$id);
        }

        $activityModel->addApprovalLog((int)$id, (int)$user['id'], 'submitted', $isPeerReview
            ? 'Confidential peer review submitted to the Chairperson'
            : ($isAppendixA ? 'Appendix A compiled from LOGSIS and submitted to the Chairperson by the Secretariat' : null));

        $hods = (new User())->findHodsByDepartment((int)$activity['department_id']);
        $notificationService = new NotificationService();

        foreach ($hods as $hod) {
            if ($isPeerReview) {
                $notificationService->notify((int)$hod['id'], 'Confidential Peer Review Submitted', 'An Appendix F peer review has been submitted to you as Chairperson. It remains confidential from the subject faculty member.', $hod['email'], '/activities/' . (int)$id);
            } elseif ($isAppendixA) {
                $notificationService->notify(
                    (int)$hod['id'],
                    'Appendix A Ready for Review',
                    'Appendix A for ' . ($activity['owner_name'] ?? 'a faculty member')
                        . ' (' . ($activity['owner_designation'] ?? '') . ') was compiled from LOGSIS by '
                        . ($user['full_name'] ?? 'the Secretariat') . ' and submitted for your review.',
                    $hod['email'] ?? null,
                    '/activities/' . (int)$id
                );
            } else {
                $submitter = trim((string)($activity['owner_name'] ?? $user['full_name']));
                $submitterDetail = trim((string)($activity['owner_designation'] ?? '')) !== ''
                    ? $submitter . ' (' . $activity['owner_designation'] . ')'
                    : $submitter;
                $notificationService->notify(
                    (int)$hod['id'],
                    'Submission Awaiting Review',
                    $submitterDetail . ' submitted ' . $activity['activity_type_name'] . ' for your review.',
                    $hod['email'] ?? null,
                    '/activities/' . (int)$id
                );
            }
        }

        $this->redirect('/activities');
    }

    public function approveHod(string $id): void
    {
        AuthService::requireRole(['HOD']);
        $this->requireCsrf();
        $user = AuthService::user();
        $activityModel = new Activity();
        $activity = $activityModel->find((int)$id);

        if (!$activity || $activity['status'] !== 'submitted') {
            $_SESSION['flash_error'] = 'Only submitted activities can be approved at this stage.';
            $this->redirect('/activities');
        }
        if ((int)$activity['department_id'] !== (int)$user['department_id']) {
            $_SESSION['flash_error'] = 'This activity belongs to another department.';
            $this->redirect('/activities');
        }

        if (!$activityModel->transition((int)$id, 'submitted', 'hod_approved')) {
            $_SESSION['flash_error'] = 'This activity was already approved or modified.';
            $this->redirect('/activities');
        }

        $activityModel->addApprovalLog((int)$id, (int)$user['id'], 'hod_approved');

        $admins = (new User())->findByRole('Admin');
        $notificationService = new NotificationService();
        $isPeerReview = (int)$activity['activity_type_id'] === 11;
        foreach ($admins as $admin) {
            $notificationService->notify(
                (int)$admin['id'],
                $isPeerReview ? 'Confidential Peer Review Needs Final Approval' : 'Activity Needs Final Approval',
                $isPeerReview
                    ? 'A confidential Appendix F peer review has been approved by the Chairperson and awaits final approval.'
                    : 'A HODiv-approved activity is waiting for final approval.',
                $admin['email'],
                '/activities/' . (int)$id
            );
        }

        $this->redirect('/activities');
    }

    public function approveAdmin(string $id): void
    {
        AuthService::requireRole(['Admin', 'Dean']);
        $this->requireCsrf();
        $user = AuthService::user();
        $activityModel = new Activity();
        $activity = $activityModel->find((int)$id);

        if (!$activity || $activity['status'] !== 'hod_approved') {
            $_SESSION['flash_error'] = 'Only HODiv-approved activities can receive final approval.';
            $this->redirect('/activities');
        }

        if (!$activityModel->transition((int)$id, 'hod_approved', 'admin_approved')) {
            $_SESSION['flash_error'] = 'This activity was already approved or modified.';
            $this->redirect('/activities');
        }

        $activityModel->addApprovalLog((int)$id, (int)$user['id'], 'admin_approved', 'Approved by ' . $user['role_name']);

        $notificationService = new NotificationService();
        $isPeerReview = (int)$activity['activity_type_id'] === 11;
        $isAppendixA = (int)$activity['activity_type_id'] === 6;

        // Confidential Appendix F: never notify the subject faculty member.
        // Appendix A: the faculty member never sees it; notify the Secretariat.
        $activityOwner = (new User())->findById((int)$activity['user_id']);
        if ($activityOwner && !$isPeerReview && !$isAppendixA) {
            $notificationService->notify(
                (int)$activityOwner['id'],
                'Activity Fully Approved',
                'Your activity "' . $activity['title'] . '" has received final approval.',
                $activityOwner['email'] ?? null,
                '/activities/' . (int)$id
            );
        }

        if ($isAppendixA && !empty($activity['entered_by_user_id'])) {
            $secretary = (new User())->findById((int)$activity['entered_by_user_id']);
            if ($secretary) {
                $notificationService->notify(
                    (int)$secretary['id'],
                    'Appendix A Fully Approved',
                    'Appendix A for ' . ($activityOwner['full_name'] ?? 'a faculty member') . ' has received final approval.',
                    $secretary['email'] ?? null,
                    '/activities/' . (int)$id
                );
            }
        }

        $hrUsers = (new User())->findByRole('HR');
        foreach ($hrUsers as $hr) {
            $notificationService->notify(
                (int)$hr['id'],
                $isPeerReview ? 'Confidential Peer Review Finalized' : 'New Activity Fully Approved',
                $isPeerReview
                    ? 'A confidential Appendix F peer review for ' . ($activityOwner['full_name'] ?? 'faculty') . ' has received final approval.'
                    : '"' . $activity['title'] . '" by ' . ($activityOwner['full_name'] ?? 'Faculty') . ' has received final approval and is ready for your review.',
                $hr['email'] ?? null,
                '/activities/' . (int)$id
            );
        }

        $this->redirect('/activities');
    }

    public function batchApprove(): void
    {
        $user = AuthService::user();
        $role = $user['role_name'] ?? '';
        $valid = ['HOD' => ['from' => 'submitted', 'to' => 'hod_approved'], 'Admin' => ['from' => 'hod_approved', 'to' => 'admin_approved'], 'Dean' => ['from' => 'hod_approved', 'to' => 'admin_approved']];
        if (!isset($valid[$role])) {
            http_response_code(403);
            exit('403 Forbidden');
        }
        $this->requireCsrf();

        $ids = $_POST['ids'] ?? [];
        if (!is_array($ids)) {
            $ids = [];
        }
        $ids = array_values(array_filter(array_map('trim', $ids)));
        if (empty($ids)) {
            $_SESSION['flash_error'] = 'No records selected for approval.';
            $this->redirect('/activities');
        }

        $activityModel = new Activity();
        $from = $valid[$role]['from'];
        $to = $valid[$role]['to'];
        $approved = $activityModel->batchApprove($ids, $from, $to);

        foreach ($approved as $activityId) {
            $activityModel->addApprovalLog((int)$activityId, (int)$user['id'], $to);

            $activity = $activityModel->find((int)$activityId);
            if (!$activity) {
                continue;
            }

        $notificationService = new NotificationService();
        if ($to === 'hod_approved') {
                $admins = (new User())->findByRole('Admin');
                foreach ($admins as $admin) {
                    $notificationService->notify((int)$admin['id'], 'Activity Needs Final Approval', 'A HODiv-approved activity is waiting for final approval.', $admin['email'] ?? null, '/activities/' . (int)$activityId);
                }
            } else {
                $isPeerReview = (int)$activity['activity_type_id'] === 11;
                $isAppendixA = (int)$activity['activity_type_id'] === 6;
                $owner = (new User())->findById((int)$activity['user_id']);
                if ($owner && !$isPeerReview && !$isAppendixA) {
                    $notificationService->notify((int)$owner['id'], 'Activity Fully Approved', 'Your activity "' . $activity['title'] . '" has received final approval.', $owner['email'] ?? null, '/activities/' . (int)$activityId);
                }
                if ($isAppendixA && !empty($activity['entered_by_user_id'])) {
                    $secretary = (new User())->findById((int)$activity['entered_by_user_id']);
                    if ($secretary) {
                        $notificationService->notify((int)$secretary['id'], 'Appendix A Fully Approved', 'Appendix A for ' . ($owner['full_name'] ?? 'a faculty member') . ' has received final approval.', $secretary['email'] ?? null, '/activities/' . (int)$activityId);
                    }
                }
                $hrUsers = (new User())->findByRole('HR');
                foreach ($hrUsers as $hr) {
                    $notificationService->notify(
                        (int)$hr['id'],
                        $isPeerReview ? 'Confidential Peer Review Finalized' : 'New Activity Fully Approved',
                        $isPeerReview
                            ? 'A confidential Appendix F peer review for ' . ($owner['full_name'] ?? 'faculty') . ' has received final approval.'
                            : '"' . $activity['title'] . '" by ' . ($owner['full_name'] ?? 'Faculty') . ' has received final approval and is ready for your review.',
                        $hr['email'] ?? null,
                        '/activities/' . (int)$activityId
                    );
                }
            }
        }

        $count = count($approved);
        if ($count > 0) {
            $_SESSION['flash_success'] = "{$count} activit" . ($count === 1 ? 'y' : 'ies') . " approved.";
        } else {
            $_SESSION['flash_error'] = 'None of the selected records could be approved (they may have already been actioned).';
        }
        $this->redirect('/activities');
    }

    public function reject(string $id): void
    {
        AuthService::requireRole(['HOD', 'Admin', 'Dean']);
        $this->requireCsrf();
        $user = AuthService::user();
        $remarks = trim((string)($_POST['remarks'] ?? ''));
        $activityModel = new Activity();
        $activity = $activityModel->find((int)$id);

        if (!$activity) {
            $_SESSION['flash_error'] = 'Activity not found.';
            $this->redirect('/activities');
        }

        $allowedFrom = ['submitted', 'hod_approved'];
        if (!in_array($activity['status'], $allowedFrom, true)) {
            $_SESSION['flash_error'] = 'Only submitted or HODiv-approved activities can be returned.';
            $this->redirect('/activities');
        }
        if ($user['role_name'] === 'HOD' && (int)$activity['department_id'] !== (int)$user['department_id']) {
            $_SESSION['flash_error'] = 'This activity belongs to another department.';
            $this->redirect('/activities');
        }
        if ($remarks === '') {
            $_SESSION['flash_error'] = 'Please enter a comment explaining what needs to be revised or rechecked.';
            $this->redirect('/activities/' . (int)$id);
        }

        if (!$activityModel->transition((int)$id, (string)$activity['status'], 'rejected')) {
            $_SESSION['flash_error'] = 'This activity was already modified.';
            $this->redirect('/activities');
        }

        $activityModel->addApprovalLog((int)$id, (int)$user['id'], 'rejected', $remarks);

        $notificationService = new NotificationService();
        $isPeerReview = (int)$activity['activity_type_id'] === 11;
        $isAppendixA = (int)$activity['activity_type_id'] === 6;

        if ($isPeerReview && !empty($activity['peer_reviewer_id'])) {
            $reviewer = (new User())->findById((int)$activity['peer_reviewer_id']);
            if ($reviewer) {
                $notificationService->notify(
                    (int)$reviewer['id'],
                    'Peer Review Returned',
                    'The Chairperson returned a confidential Appendix F peer review for revision. Comment: ' . $remarks,
                    $reviewer['email'] ?? null,
                    '/activities/' . (int)$id
                );
            }
        } elseif ($isAppendixA) {
            $secretary = !empty($activity['entered_by_user_id'])
                ? (new User())->findById((int)$activity['entered_by_user_id'])
                : null;
            if ($secretary) {
                $notificationService->notify(
                    (int)$secretary['id'],
                    'Appendix A Returned for Revision',
                    'The Chairperson returned Appendix A for ' . ($activity['owner_name'] ?? 'a faculty member')
                        . ' for revision/recheck. Comment: ' . $remarks,
                    $secretary['email'] ?? null,
                    '/activities/' . (int)$id
                );
            }
        } else {
            $owner = (new User())->findById((int)$activity['user_id']);
            if ($owner) {
                $notificationService->notify(
                    (int)$owner['id'],
                    'Revision Requested',
                    'Your submission "' . $activity['title'] . '" was returned for revision/recheck by ' . ($user['full_name'] ?? 'the Chairperson')
                        . '. Comment: ' . $remarks,
                    $owner['email'] ?? null,
                    '/activities/' . (int)$id
                );
            }
        }

        $_SESSION['flash_success'] = 'Comment sent. The record now shows "Revision requested" until the '
            . ($isAppendixA ? 'Secretariat' : 'faculty member') . ' resubmits.';
        $this->redirect('/activities/' . (int)$id);
    }

    /**
     * Whether the current user may manage (edit, submit, resubmit, delete) a record.
     * - Appendix F: assigned peer reviewer only.
     * - Appendix A: the Secretariat of the faculty member's department.
     * - Other appendices: the owning faculty member only.
     */
    private function canManageActivity(array $activity, array $user): bool
    {
        $typeId = (int)($activity['activity_type_id'] ?? 0);
        $role = (string)($user['role_name'] ?? '');

        if ($typeId === 11) {
            return $role === 'Faculty' && (int)($activity['peer_reviewer_id'] ?? 0) === (int)($user['id'] ?? 0);
        }
        if ($typeId === 6) {
            return $role === 'Secretary' && (int)($activity['department_id'] ?? 0) === (int)($user['department_id'] ?? 0);
        }

        return $role === 'Faculty' && (int)($activity['user_id'] ?? 0) === (int)($user['id'] ?? 0);
    }

    private function moduleFromSlug(string $slug): ?array
    {
        return self::MODULES[$slug] ?? null;
    }

    private function collectTechnicalDetails(int $activityTypeId, array $post): array
    {
        $technicalDetails = [
            'Date Range' => trim($post['start_date'] ?? '') . ' to ' . trim($post['end_date'] ?? ''),
            'Location' => trim($post['location'] ?? ''),
            'Total Hours' => trim($post['hours'] ?? ''),
            'Beneficiaries' => trim($post['beneficiaries'] ?? ''),
            'Outcome Summary' => trim($post['outcomes'] ?? ''),
            'Evidence' => implode(', ', array_filter(array_map('trim', (array)($post['evidence'] ?? [])))),
        ];

        if ($activityTypeId === 6) {
            // Appendix A is compiled from LOGSIS; the generic technical fields
            // (dates, hours, beneficiaries) do not apply to this appendix.
            $technicalDetails = [];
            $fr = trim($post['fall_rating'] ?? '');
            $sr = trim($post['spring_rating'] ?? '');
            $ff = trim($post['fyp_fall'] ?? '');
            $fs = trim($post['fyp_spring'] ?? '');
            $fu = trim($post['fall_university'] ?? '');
            $fc = trim($post['fall_college'] ?? '');
            $fd = trim($post['fall_department'] ?? '');
            $su = trim($post['spring_university'] ?? '');
            $sc = trim($post['spring_college'] ?? '');
            $sd = trim($post['spring_department'] ?? '');
            if ($fu !== '') $technicalDetails['Fall University'] = $fu;
            if ($fc !== '') $technicalDetails['Fall College'] = $fc;
            if ($fd !== '') $technicalDetails['Fall Department'] = $fd;
            if ($fr !== '') $technicalDetails['Fall Rating'] = $fr;
            if ($su !== '') $technicalDetails['Spring University'] = $su;
            if ($sc !== '') $technicalDetails['Spring College'] = $sc;
            if ($sd !== '') $technicalDetails['Spring Department'] = $sd;
            if ($sr !== '') $technicalDetails['Spring Rating'] = $sr;
            if ($ff !== '') $technicalDetails['FYP Fall'] = $ff;
            if ($fs !== '') $technicalDetails['FYP Spring'] = $fs;
            if ($fr !== '' && $sr !== '') $technicalDetails['Average Rating'] = round(((float)$fr + (float)$sr) / 2, 2);
        } elseif ($activityTypeId === 7) {
            $fields = [
                'adv_fall' => 'Adv Fall',
                'adv_spring' => 'Adv Spring',
                'fyp_fall' => 'FYP Fall',
                'fyp_spring' => 'FYP Spring',
                'cp_fall' => 'CP Fall',
                'cp_spring' => 'CP Spring',
                'gl_fall' => 'GL Fall',
                'gl_spring' => 'GL Spring',
                'fv_fall' => 'FV Fall',
                'fv_spring' => 'FV Spring',
                'other_fall' => 'Other Fall',
                'other_spring' => 'Other Spring',
            ];
            foreach ($fields as $field => $key) {
                $val = trim((string)($post[$field] ?? ''));
                if ($val !== '') $technicalDetails[$key] = $val;
            }

            $glEvFall = $post['gl_evidence_fall'] ?? [];
            $glEvSpring = $post['gl_evidence_spring'] ?? [];
            if (is_array($glEvFall)) {
                $glEvFall = array_filter(array_map('trim', $glEvFall));
                if (!empty($glEvFall)) $technicalDetails['GL Evidence Fall'] = implode(', ', $glEvFall);
            }
            if (is_array($glEvSpring)) {
                $glEvSpring = array_filter(array_map('trim', $glEvSpring));
                if (!empty($glEvSpring)) $technicalDetails['GL Evidence Spring'] = implode(', ', $glEvSpring);
            }
        } elseif ($activityTypeId === 9) {
            $a1Names = $post['svc_a1_name'] ?? [];
            $a1Roles = $post['svc_a1_role'] ?? [];
            $a2Names = $post['svc_a2_name'] ?? [];
            $a2Roles = $post['svc_a2_role'] ?? [];
            $a3Names = $post['svc_a3_name'] ?? [];
            $b1Names = $post['svc_b1_name'] ?? [];
            $b2Names = $post['svc_b2_name'] ?? [];
            $cscecNames = $post['svc_cscec_name'] ?? [];

            $a1Entries = [];
            if (is_array($a1Names)) {
                foreach ($a1Names as $i => $name) {
                    $n = trim((string)$name);
                    $role = trim((string)($a1Roles[$i] ?? ''));
                    if ($n !== '') {
                        $sc = ($role === 'Chair') ? 1 : (($role === 'Member') ? 0.5 : 0);
                        $a1Entries[] = ['name' => $n, 'role' => $role, 'score' => $sc];
                    }
                }
            }
            $a2Entries = [];
            if (is_array($a2Names)) {
                foreach ($a2Names as $i => $name) {
                    $n = trim((string)$name);
                    $role = trim((string)($a2Roles[$i] ?? ''));
                    if ($n !== '') {
                        $sc = ($role === 'Chair') ? 0.5 : (($role === 'Member') ? 0.25 : 0);
                        $a2Entries[] = ['name' => $n, 'role' => $role, 'score' => $sc];
                    }
                }
            }
            $a3Entries = [];
            if (is_array($a3Names)) {
                foreach ($a3Names as $name) {
                    $n = trim((string)$name);
                    if ($n !== '') $a3Entries[] = ['name' => $n, 'score' => 0.25];
                }
            }
            $b1Entries = [];
            if (is_array($b1Names)) {
                foreach ($b1Names as $name) {
                    $n = trim((string)$name);
                    if ($n !== '') $b1Entries[] = ['name' => $n, 'score' => 0.5];
                }
            }
            $b2Entries = [];
            if (is_array($b2Names)) {
                foreach ($b2Names as $name) {
                    $n = trim((string)$name);
                    if ($n !== '') $b2Entries[] = ['name' => $n, 'score' => 0.75];
                }
            }
            $cscecEntries = [];
            if (is_array($cscecNames)) {
                foreach ($cscecNames as $name) {
                    $n = trim((string)$name);
                    if ($n !== '') $cscecEntries[] = ['name' => $n, 'score' => 0.5];
                }
            }

            $a1Total = array_sum(array_column($a1Entries, 'score'));
            $a2Total = array_sum(array_column($a2Entries, 'score'));
            $a3Total = array_sum(array_column($a3Entries, 'score'));
            $b1Total = array_sum(array_column($b1Entries, 'score'));
            $b2Total = array_sum(array_column($b2Entries, 'score'));
            $cscecTotal = array_sum(array_column($cscecEntries, 'score'));

            $universityTotal = min($a1Total + $a2Total + $a3Total, 4);
            $communityTotal = min($b1Total + $b2Total + $cscecTotal, 4);
            $grandTotal = min($universityTotal + $communityTotal, 5);

            if (!empty($a1Entries)) $technicalDetails['A1 Committees'] = json_encode($a1Entries);
            if (!empty($a2Entries)) $technicalDetails['A2 Admin Responsibilities'] = json_encode($a2Entries);
            if (!empty($a3Entries)) $technicalDetails['A3 Other Services'] = json_encode($a3Entries);
            if (!empty($b1Entries)) $technicalDetails['B1 Community Services'] = json_encode($b1Entries);
            if (!empty($b2Entries)) $technicalDetails['B2 External Services'] = json_encode($b2Entries);
            if (!empty($cscecEntries)) $technicalDetails['CSCEC Activities'] = json_encode($cscecEntries);
            $technicalDetails['A1 Total'] = $a1Total;
            $technicalDetails['A2 Total'] = $a2Total;
            $technicalDetails['A3 Total'] = $a3Total;
            $technicalDetails['B1 Total'] = $b1Total;
            $technicalDetails['B2 Total'] = $b2Total;
            $technicalDetails['CSCEC Total'] = $cscecTotal;
            $technicalDetails['University Services Total'] = $universityTotal;
            $technicalDetails['Community Services Total'] = $communityTotal;
            $technicalDetails['Final Rating'] = $grandTotal;

            $svcEvidence = $post['svc_evidence'] ?? [];
            if (is_array($svcEvidence)) {
                $svcEvidence = array_filter(array_map('trim', $svcEvidence));
                if (!empty($svcEvidence)) $technicalDetails['Service Evidence'] = implode(', ', $svcEvidence);
            }
        } elseif ($activityTypeId === 8) {
            $groups = ['g1a','g1b','g2a','g2b','g2c','g2d','g2e','g2f','g3a','g3b','g3c','g3d','g4'];
            $gTotals = ['g1'=>0,'g2'=>0,'g3'=>0,'g4'=>0];
            $gParents = ['g1a'=>'g1','g1b'=>'g1','g2a'=>'g2','g2b'=>'g2','g2c'=>'g2','g2d'=>'g2','g2e'=>'g2','g2f'=>'g2','g3a'=>'g3','g3b'=>'g3','g3c'=>'g3','g3d'=>'g3','g4'=>'g4'];

            foreach ($groups as $g) {
                $titles = $post["rd_{$g}_title"] ?? $post["rd_{$g}_journal"] ?? $post["rd_{$g}_detail"] ?? $post["rd_{$g}_activity"] ?? [];
                if (!is_array($titles)) continue;
                $entries = [];
                $ratings = $post["rd_{$g}_rating"] ?? [];
                for ($i = 0; $i < count($titles); $i++) {
                    $t = trim($titles[$i] ?? '');
                    $r = (float)($ratings[$i] ?? 0);
                    if ($t !== '') {
                        $entry = ['title' => $t, 'rating' => $r];
                        $roles = $post["rd_{$g}_role"] ?? $post["rd_{$g}_authorship"] ?? [];
                        if (isset($roles[$i]) && trim($roles[$i]) !== '') $entry['role'] = trim($roles[$i]);
                        $scopes = $post["rd_{$g}_scope"] ?? [];
                        if (isset($scopes[$i]) && trim($scopes[$i]) !== '') $entry['scope'] = trim($scopes[$i]);
                        $idxs = $post["rd_{$g}_indexing"] ?? [];
                        if (isset($idxs[$i]) && trim($idxs[$i]) !== '') $entry['indexing'] = trim($idxs[$i]);
                        $ranks = $post["rd_{$g}_rank"] ?? [];
                        if (isset($ranks[$i]) && trim($ranks[$i]) !== '') $entry['rank'] = trim($ranks[$i]);
                        $journals = $post["rd_{$g}_journal"] ?? [];
                        if (isset($journals[$i]) && trim($journals[$i]) !== '') $entry['journal'] = trim($journals[$i]);
                        $amounts = $post["rd_{$g}_amount"] ?? [];
                        if (isset($amounts[$i]) && trim($amounts[$i]) !== '') $entry['amount'] = trim($amounts[$i]);
                        $funders = $post["rd_{$g}_funder"] ?? [];
                        if (isset($funders[$i]) && trim($funders[$i]) !== '') $entry['funder'] = trim($funders[$i]);
                        $publishers = $post["rd_{$g}_publisher"] ?? [];
                        if (isset($publishers[$i]) && trim($publishers[$i]) !== '') $entry['publisher'] = trim($publishers[$i]);
                        $isbns = $post["rd_{$g}_isbn"] ?? [];
                        if (isset($isbns[$i]) && trim($isbns[$i]) !== '') $entry['isbn'] = trim($isbns[$i]);
                        $papers = $post["rd_{$g}_paper"] ?? [];
                        if (isset($papers[$i]) && trim($papers[$i]) !== '') $entry['paper'] = trim($papers[$i]);
                        $natures = $post["rd_{$g}_nature"] ?? [];
                        if (isset($natures[$i]) && trim($natures[$i]) !== '') $entry['nature'] = trim($natures[$i]);
                        $types = $post["rd_{$g}_type"] ?? [];
                        if (isset($types[$i]) && trim($types[$i]) !== '') $entry['type'] = trim($types[$i]);
                        $paids = $post["rd_{$g}_paid"] ?? [];
                        if (isset($paids[$i]) && trim($paids[$i]) !== '') $entry['paid'] = trim($paids[$i]);
                        $books = $post["rd_{$g}_book"] ?? [];
                        if (isset($books[$i]) && trim($books[$i]) !== '') $entry['book'] = trim($books[$i]);
                        $sectorVals = $post["rd_{$g}_sector"] ?? [];
                        if (isset($sectorVals[$i]) && trim($sectorVals[$i]) !== '') $entry['sector'] = trim($sectorVals[$i]);
                        $authorVals = $post["rd_{$g}_authors"] ?? [];
                        if (isset($authorVals[$i]) && trim($authorVals[$i]) !== '') $entry['authors'] = trim($authorVals[$i]);
                        $detailVals = $post["rd_{$g}_detail"] ?? [];
                        if (isset($detailVals[$i]) && trim($detailVals[$i]) !== '') $entry['detail'] = trim($detailVals[$i]);
                        $evidenceVals = $post["rd_{$g}_evidence"] ?? [];
                        if (isset($evidenceVals[$i]) && trim($evidenceVals[$i]) !== '') $entry['evidence'] = trim($evidenceVals[$i]);
                        $entries[] = $entry;
                        $parent = $gParents[$g] ?? 'g4';
                        $gTotals[$parent] += $r;
                    }
                }
                if (!empty($entries)) {
                    $labelMap = ['g1a'=>'1A','g1b'=>'1B','g2a'=>'2A','g2b'=>'2B','g2c'=>'2C','g2d'=>'2D','g2e'=>'2E','g2f'=>'2F','g3a'=>'3A','g3b'=>'3B','g3c'=>'3C','g3d'=>'3D','g4'=>'4'];
                    $label = $labelMap[$g] ?? strtoupper($g);
                    $technicalDetails['Group ' . $label . ' Entries'] = json_encode($entries);
                }
            }
            $grandTotal = array_sum($gTotals);
            $technicalDetails['G1 Total'] = $gTotals['g1'];
            $technicalDetails['G2 Total'] = $gTotals['g2'];
            $technicalDetails['G3 Total'] = $gTotals['g3'];
            $technicalDetails['G4 Total'] = $gTotals['g4'];
            $technicalDetails['Grand Total'] = $grandTotal;
        } elseif ($activityTypeId === 10) {
            $chairperson = trim($post['rd_chairperson'] ?? '');
            $comment = trim($post['rd_comment'] ?? '');
            $signature = trim($post['rd_signature'] ?? '');
            $date = trim($post['rd_date'] ?? '');
            $ratings = [];
            $sum = 0;
            $count = 0;
            for ($i = 0; $i < 10; $i++) {
                $r = (int)($post["rd_eval_$i"] ?? 0);
                $ratings[] = $r;
                if ($r > 0) { $sum += $r; $count++; }
            }
            $mean = $count > 0 ? round($sum / $count, 2) : 0;
            $technicalDetails['Chairperson'] = $chairperson;
            $technicalDetails['Assessment Ratings'] = json_encode($ratings);
            $technicalDetails['Mean Rating'] = $mean;
            if ($comment !== '') $technicalDetails['Comment'] = $comment;
            if ($signature !== '') $technicalDetails['Signature'] = $signature;
            if ($date !== '') $technicalDetails['Date'] = $date;
        } elseif ($activityTypeId === 11) {
            $peerReviewer = trim($post['rd_peer_reviewer'] ?? '');
            $peerComment = trim($post['rd_peer_comment'] ?? '');
            $peerSignature = trim($post['rd_peer_signature'] ?? '');
            $peerDate = trim($post['rd_peer_date'] ?? '');
            $peerRatings = [];
            $sum = 0;
            $count = 0;
            for ($i = 0; $i < 10; $i++) {
                $r = (int)($post["rd_peer_eval_$i"] ?? 0);
                $peerRatings[] = $r;
                if ($r > 0) { $sum += $r; $count++; }
            }
            $mean = $count > 0 ? round($sum / $count, 2) : 0;
            $technicalDetails['Peer Reviewer'] = $peerReviewer;
            $technicalDetails['Peer Assessment Ratings'] = json_encode($peerRatings);
            $technicalDetails['Peer Mean Rating'] = $mean;
            if ($peerComment !== '') $technicalDetails['Peer Comment'] = $peerComment;
            if ($peerSignature !== '') $technicalDetails['Peer Signature'] = $peerSignature;
            if ($peerDate !== '') $technicalDetails['Peer Date'] = $peerDate;
        } elseif ($activityTypeId === 12) {
            $advhe = trim($post['rd_advhe'] ?? 'No');
            $celta = trim($post['rd_celta'] ?? 'No');
            $technicalDetails['Advanced HE Fellowship'] = $advhe;
            $technicalDetails['CELTA/DELTA'] = $celta;

            $ctlTitles = $post['rd_ctl_title'] ?? [];
            $ctlDates = $post['rd_ctl_date'] ?? [];
            $ctlEvs = $post['rd_ctl_ev'] ?? [];
            $ctlEntries = [];
            if (is_array($ctlTitles)) {
                foreach ($ctlTitles as $i => $t) {
                    $t = trim($t);
                    if ($t !== '') {
                        $ctlEntries['titles'][] = $t;
                        $ctlEntries['dates'][] = trim($ctlDates[$i] ?? '');
                        $ctlEntries['evs'][] = in_array($i, $ctlEvs) ? 'yes' : 'no';
                    }
                }
            }
            $ctlCount = count($ctlEntries['titles'] ?? []);
            $ctlScore = min($ctlCount * 0.5, 3);
            $technicalDetails['CTL Workshop Titles'] = json_encode($ctlEntries['titles'] ?? []);
            $technicalDetails['CTL Workshop Dates'] = json_encode($ctlEntries['dates'] ?? []);
            $technicalDetails['CTL Evidence'] = json_encode($ctlEntries['evs'] ?? []);
            $technicalDetails['CTL Count'] = $ctlCount;
            $technicalDetails['CTL Score'] = $ctlScore;

            $intlTitles = $post['rd_intl_title'] ?? [];
            $intlDates = $post['rd_intl_date'] ?? [];
            $intlEvs = $post['rd_intl_ev'] ?? [];
            $intlEntries = [];
            if (is_array($intlTitles)) {
                foreach ($intlTitles as $i => $t) {
                    $t = trim($t);
                    if ($t !== '') {
                        $intlEntries['titles'][] = $t;
                        $intlEntries['dates'][] = trim($intlDates[$i] ?? '');
                        $intlEntries['evs'][] = in_array($i, $intlEvs) ? 'yes' : 'no';
                    }
                }
            }
            $intlCount = count($intlEntries['titles'] ?? []);
            $intlScore = min($intlCount, 2); // official: 1 pt each, cap 2
            $technicalDetails['International Program Titles'] = json_encode($intlEntries['titles'] ?? []);
            $technicalDetails['International Program Dates'] = json_encode($intlEntries['dates'] ?? []);
            $technicalDetails['International Evidence'] = json_encode($intlEntries['evs'] ?? []);
            $technicalDetails['International Count'] = $intlCount;
            $technicalDetails['International Score'] = $intlScore;

            $moheriTitles = $post['rd_moheri_title'] ?? [];
            $moheriDates = $post['rd_moheri_date'] ?? [];
            $moheriEvs = $post['rd_moheri_ev'] ?? [];
            $moheriEntries = [];
            if (is_array($moheriTitles)) {
                foreach ($moheriTitles as $i => $t) {
                    $t = trim($t);
                    if ($t !== '') {
                        $moheriEntries['titles'][] = $t;
                        $moheriEntries['dates'][] = trim($moheriDates[$i] ?? '');
                        $moheriEntries['evs'][] = in_array($i, $moheriEvs) ? 'yes' : 'no';
                    }
                }
            }
            $moheriCount = count($moheriEntries['titles'] ?? []);
            $moheriScore = min($moheriCount * 0.5, 2); // official: 0.5 each, cap 2
            $technicalDetails['MOHERI Workshop Titles'] = json_encode($moheriEntries['titles'] ?? []);
            $technicalDetails['MOHERI Workshop Dates'] = json_encode($moheriEntries['dates'] ?? []);
            $technicalDetails['MOHERI Evidence'] = json_encode($moheriEntries['evs'] ?? []);
            $technicalDetails['MOHERI Count'] = $moheriCount;
            $technicalDetails['MOHERI Score'] = $moheriScore;

            $otherActs = $post['rd_other_act'] ?? [];
            $otherEvs = $post['rd_other_ev'] ?? [];
            $otherEntries = [];
            if (is_array($otherActs)) {
                foreach ($otherActs as $i => $a) {
                    $a = trim($a);
                    if ($a !== '') {
                        $otherEntries['titles'][] = $a;
                        $otherEntries['evs'][] = in_array($i, $otherEvs) ? 'yes' : 'no';
                    }
                }
            }
            $otherCount = count($otherEntries['titles'] ?? []);
            $otherScore = min($otherCount * 0.25, 2); // official: 0.25 each, cap 2
            $technicalDetails['Other Activity Titles'] = json_encode($otherEntries['titles'] ?? []);
            $technicalDetails['Other Activity Evidence'] = json_encode($otherEntries['evs'] ?? []);
            $technicalDetails['Other Count'] = $otherCount;
            $technicalDetails['Other Score'] = $otherScore;

            $advHePts = ($advhe === 'Yes') ? 2 : 0;
            $celtaPts = ($celta === 'Yes') ? 2 : 0;
            $finalScore = min($advHePts + $celtaPts + $ctlScore + $intlScore + $moheriScore + $otherScore, 5);
            $technicalDetails['Advanced HE Score'] = $advHePts;
            $technicalDetails['CELTA Score'] = $celtaPts;
            $technicalDetails['Final Score'] = $finalScore;
        }

        return $technicalDetails;
    }

    private function saveAttachment(int $activityId, array $file, string $namePrefix = ''): void
    {
        $tmpName = $file['tmp_name'] ?? '';
        if ($tmpName === '' || !is_string($tmpName)) {
            $_SESSION['flash_error'] = 'Activity saved, but the attachment could not be read.';
            return;
        }

        $originalName = basename((string)($file['name'] ?? ''));
        if ($namePrefix !== '') {
            $originalName = $namePrefix . ' - ' . $originalName;
        }
        $size = (int)($file['size'] ?? 0);
        $mimeType = function_exists('mime_content_type') && is_file($tmpName)
            ? (mime_content_type($tmpName) ?: 'application/octet-stream')
            : 'application/octet-stream';

        if ($size > 5 * 1024 * 1024) {
            $_SESSION['flash_error'] = 'Activity saved, but the file exceeds the 5MB limit and was not attached.';
            return;
        }

        $safeName = time() . '_' . uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
        $targetPath = BASE_PATH . 'storage/uploads/' . $safeName;
        if (!is_dir(BASE_PATH . 'storage/uploads')) {
            @mkdir(BASE_PATH . 'storage/uploads', 0777, true);
        }
        if (move_uploaded_file($tmpName, $targetPath)) {
            (new Activity())->addAttachment($activityId, $originalName, 'storage/uploads/' . $safeName, $mimeType, $size);
        } else {
            $_SESSION['flash_error'] = 'Activity saved, but the attachment could not be stored.';
        }
    }

    /**
     * Map stored appendix-B evidence attachments to the checklist slugs used by
     * the edit form. Labels are embedded in file_name by saveAttachment():
     *   "Fall - Guest Lecture - Invitation email - my-file.pdf"
     * Rows are expected newest-first; the newest file per checklist item wins.
     *
     * @param array<int,array{id?:int,file_name?:string,size_bytes?:int}> $rows
     * @return array{Fall:array<string,array{id:int,file_name:string,size_bytes:int}>,
     *               Spring:array<string,array{id:int,file_name:string,size_bytes:int}>}
     */
    private function mapGuestLectureEvidence(array $rows): array
    {
        $mapped = ['Fall' => [], 'Spring' => []];

        foreach ($rows as $row) {
            $fileName = (string)($row['file_name'] ?? '');
            if ($fileName === '') {
                continue;
            }
            foreach (['Fall', 'Spring'] as $term) {
                foreach (self::GUEST_LECTURE_EVIDENCE as $slug => $label) {
                    $needle = $term . ' - Guest Lecture - ' . $label . ' - ';
                    if (strncmp($fileName, $needle, strlen($needle)) !== 0) {
                        continue;
                    }
                    if (!isset($mapped[$term][$slug])) {
                        $mapped[$term][$slug] = [
                            'id' => (int)($row['id'] ?? 0),
                            'file_name' => $fileName,
                            'size_bytes' => (int)($row['size_bytes'] ?? 0),
                        ];
                    }
                    continue 3; // next row
                }
            }
        }

        return $mapped;
    }

    private function saveEvidenceAttachments(int $activityId, string $field, string $prefix, array $labelMap): void
    {
        if (!isset($_FILES[$field]) || !is_array($_FILES[$field]['name'] ?? null)) {
            return;
        }

        $names = (array)$_FILES[$field]['name'];
        $tmpNames = (array)($_FILES[$field]['tmp_name'] ?? []);
        $errors = (array)($_FILES[$field]['error'] ?? []);
        $sizes = (array)($_FILES[$field]['size'] ?? []);

        foreach ($names as $key => $name) {
            if ((int)($errors[$key] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $label = $labelMap[$key] ?? ucwords(str_replace('_', ' ', (string)$key));
            $this->saveAttachment($activityId, [
                'name' => $name,
                'tmp_name' => $tmpNames[$key] ?? '',
                'error' => $errors[$key] ?? UPLOAD_ERR_NO_FILE,
                'size' => $sizes[$key] ?? 0,
            ], $prefix . ' - ' . $label);
        }
    }

    private function parseTechnicalDetails(string $description): array
    {
        $details = [];
        $base = $description;

        if (preg_match('/\[TECHNICAL_FORM\](.*?)\[\/TECHNICAL_FORM\]/s', $description, $matches)) {
            $block = trim((string)$matches[1]);
            $base = trim(str_replace((string)$matches[0], '', $description));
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

        return [
            'description' => $base,
            'details' => $details,
        ];
    }
}

