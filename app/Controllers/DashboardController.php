<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Activity;
use App\Models\Notification;
use App\Services\AuthService;

class DashboardController extends Controller
{
    public function index(): void
    {
        AuthService::requireAuth();

        $user = AuthService::user();
        $notifications = (new Notification())->unreadByUser((int)$user['id']);

        $activityModel = new Activity();
        $statusCounts = $activityModel->statusCountsForRole(
            $user['role_name'],
            (int)$user['id'],
            (int)$user['department_id']
        );

        $typeBreakdown = match ($user['role_name']) {
            'Faculty' => $activityModel->approvedByTypeForUser((int)$user['id']),
            'HOD' => $activityModel->approvedByTypeForDepartment((int)$user['department_id']),
            'Secretary' => $activityModel->approvedByTypeForDepartment((int)$user['department_id'], 6),
            default => $activityModel->approvedByTypeGlobal(),
        };

        $departmentBreakdown = in_array($user['role_name'], ['Admin', 'Dean', 'SuperAdmin'], true)
            ? $activityModel->approvedByDepartmentGlobal()
            : [];

        $pendingForHod = $user['role_name'] === 'HOD'
            ? $activityModel->pendingForHod((int)$user['department_id'])
            : [];

        $facultyBreakdown = $user['role_name'] === 'HOD'
            ? $activityModel->facultyBreakdownForDepartment((int)$user['department_id'])
            : [];

        $peerReviewStats = $user['role_name'] === 'HOD'
            ? $activityModel->peerReviewStatsForDepartment((int)$user['department_id'])
            : [];
        $peerReviews = $user['role_name'] === 'HOD'
            ? $activityModel->recentPeerReviewsForDepartment((int)$user['department_id'], 5)
            : [];

        $activityTypes = $activityModel->activityTypesForRole(
            $user['role_name'],
            (int)$user['id'],
            (int)$user['department_id']
        );

        $appendixAByFaculty = [];
        if (in_array($user['role_name'], ['Secretary', 'HOD'], true)) {
            $activeYear = (new \App\Models\AcademicYear())->active();
            $appendixAByFaculty = $activityModel->appendixAByFaculty(
                (int)$user['department_id'],
                (int)($activeYear['id'] ?? 0)
            );
        }

        $slaQueueStatus = match ($user['role_name']) {
            'Faculty' => 'submitted',
            'HOD' => 'submitted',
            'Dean' => 'hod_approved',
            'Admin' => 'hod_approved',
            'Secretary' => 'draft',
            default => 'hod_approved',
        };
        $sla = $activityModel->stalenessForRole(
            $user['role_name'],
            (int)$user['id'],
            (int)$user['department_id'],
            $slaQueueStatus
        );

        $trend = $activityModel->trendByMonth(
            $user['role_name'],
            (int)$user['id'],
            (int)$user['department_id']
        );

        $this->view('dashboard/index', [
            'user' => $user,
            'notifications' => $notifications,
            'statusCounts' => $statusCounts,
            'typeBreakdown' => $typeBreakdown,
            'departmentBreakdown' => $departmentBreakdown,
            'pendingForHod' => $pendingForHod,
            'facultyBreakdown' => $facultyBreakdown,
            'peerReviewStats' => $peerReviewStats,
            'peerReviews' => $peerReviews,
            'activityTypes' => $activityTypes,
            'appendixAByFaculty' => $appendixAByFaculty,
            'sla' => $sla,
            'slaQueueStatus' => $slaQueueStatus,
            'trend' => $trend,
        ]);
    }

    public function drill(): void
    {
        AuthService::requireAuth();

        $user = AuthService::user();
        $activityModel = new Activity();

        $status = isset($_GET['status']) && $_GET['status'] !== '' ? trim($_GET['status']) : null;
        $typeId = isset($_GET['type_id']) && (int)$_GET['type_id'] > 0 ? (int)$_GET['type_id'] : null;
        $fromDate = isset($_GET['from']) && $_GET['from'] !== '' ? trim($_GET['from']) : null;
        $toDate = isset($_GET['to']) && $_GET['to'] !== '' ? trim($_GET['to']) : null;
        $allStatuses = isset($_GET['all']) && (int)$_GET['all'] === 1;

        // Validate status against allowed values to prevent injection
        $allowedStatuses = ['draft', 'submitted', 'hod_approved', 'admin_approved', 'rejected'];
        if ($status !== null && !in_array($status, $allowedStatuses, true)) {
            $status = null;
        }

        // Validate dates (YYYY-MM-DD)
        $datePattern = '/^\d{4}-\d{2}-\d{2}$/';
        if ($fromDate !== null && !preg_match($datePattern, $fromDate)) {
            $fromDate = null;
        }
        if ($toDate !== null && !preg_match($datePattern, $toDate)) {
            $toDate = null;
        }
        if ($fromDate !== null && $toDate !== null && $fromDate > $toDate) {
            $fromDate = null;
            $toDate = null;
        }

        $records = $activityModel->drillForRole(
            $user['role_name'],
            (int)$user['id'],
            (int)$user['department_id'],
            $status,
            $typeId,
            $fromDate,
            $toDate,
            $allStatuses
        );

        header('Content-Type: application/json');
        echo json_encode($records);
        exit;
    }
}
