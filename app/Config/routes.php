<?php

use App\Controllers\AcademicYearController;
use App\Controllers\ActivityController;
use App\Controllers\AfarController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\DepartmentController;
use App\Controllers\NotificationController;
use App\Controllers\PlaybookController;
use App\Controllers\ProfileController;
use App\Controllers\ReportController;
use App\Controllers\SecretariatController;
use App\Controllers\SystemController;
use App\Controllers\UserController;
use App\Core\Router;
use App\Services\AuthService;

$router = new Router();

$router->add('GET', '/', function (): void {
    if (AuthService::check()) {
        header('Location: ' . url('/dashboard'));
    } else {
        header('Location: ' . url('/login'));
    }
    exit;
});

$router->add('GET', '/login', [AuthController::class, 'loginForm']);
$router->add('POST', '/login', [AuthController::class, 'login']);
$router->add('GET', '/logout', [AuthController::class, 'logout']);

$router->add('GET', '/dashboard', [DashboardController::class, 'index']);
$router->add('GET', '/dashboard/drill', [DashboardController::class, 'drill']);
$router->add('GET', '/playbook', [PlaybookController::class, 'index']);

$router->add('GET', '/activities', [ActivityController::class, 'index']);
$router->add('GET', '/activities/modules', [ActivityController::class, 'modules']);
$router->add('GET', '/activities/module/{slug}', [ActivityController::class, 'module']);
$router->add('GET', '/activities/create', [ActivityController::class, 'create']);
$router->add('GET', '/activities/create/{slug}', [ActivityController::class, 'create']);
$router->add('POST', '/activities/store', [ActivityController::class, 'store']);
$router->add('GET', '/activities/{id}', [ActivityController::class, 'show']);
$router->add('GET', '/activities/{id}/edit', [ActivityController::class, 'edit']);
$router->add('GET', '/activities/{id}/attachments/{attachmentId}', [ActivityController::class, 'downloadAttachment']);
$router->add('POST', '/activities/{id}/update', [ActivityController::class, 'update']);
$router->add('POST', '/activities/{id}/delete', [ActivityController::class, 'delete']);
$router->add('POST', '/activities/{id}/submit', [ActivityController::class, 'submit']);
$router->add('POST', '/activities/{id}/resubmit', [ActivityController::class, 'resubmit']);
$router->add('POST', '/activities/{id}/approve-hod', [ActivityController::class, 'approveHod']);
$router->add('POST', '/activities/{id}/approve-admin', [ActivityController::class, 'approveAdmin']);
$router->add('POST', '/activities/{id}/reject', [ActivityController::class, 'reject']);

$router->add('GET', '/peer-reviews/initiate', [ActivityController::class, 'peerReviewInitiate']);
$router->add('POST', '/peer-reviews/initiate', [ActivityController::class, 'peerReviewStore']);

$router->add('GET', '/academic-years', [AcademicYearController::class, 'index']);
$router->add('POST', '/academic-years/store', [AcademicYearController::class, 'store']);
$router->add('POST', '/academic-years/{id}/activate', [AcademicYearController::class, 'activate']);

/* AFAR — literal paths must precede /afar/{facultyId} (first match wins). */
$router->add('GET', '/afar/summary', [AfarController::class, 'summary']);
$router->add('POST', '/afar/summary/update', [AfarController::class, 'updateSummaryRow']);
$router->add('GET', '/afar/export/excel', [AfarController::class, 'exportExcel']);
$router->add('GET', '/afar/export/pdf', [AfarController::class, 'exportPdf']);
$router->add('GET', '/afar/{facultyId}', [AfarController::class, 'show']);
$router->add('POST', '/afar/{facultyId}/update', [AfarController::class, 'update']);

$router->add('GET', '/reports/annual', [ReportController::class, 'annual']);
$router->add('GET', '/reports/export/pdf', [ReportController::class, 'exportPdf']);
$router->add('GET', '/reports/export/excel', [ReportController::class, 'exportExcel']);

$router->add('POST', '/system/run-escalation', [SystemController::class, 'runEscalation']);

$router->add('GET', '/admin/users', [UserController::class, 'index']);
$router->add('GET', '/admin/users/create', [UserController::class, 'create']);
$router->add('POST', '/admin/users/store', [UserController::class, 'store']);
$router->add('GET', '/admin/users/{id}/edit', [UserController::class, 'edit']);
$router->add('POST', '/admin/users/{id}/update', [UserController::class, 'update']);
$router->add('POST', '/admin/users/{id}/delete', [UserController::class, 'delete']);

$router->add('GET', '/admin/departments', [DepartmentController::class, 'index']);
$router->add('POST', '/admin/departments/store', [DepartmentController::class, 'store']);
$router->add('POST', '/admin/departments/{id}/update', [DepartmentController::class, 'update']);
$router->add('POST', '/admin/departments/{id}/delete', [DepartmentController::class, 'delete']);

$router->add('GET', '/secretariat', [SecretariatController::class, 'index']);
$router->add('POST', '/secretariat/store', [SecretariatController::class, 'store']);
$router->add('POST', '/secretariat/{id}/toggle', [SecretariatController::class, 'toggle']);

$router->add('GET', '/profile', [ProfileController::class, 'edit']);
$router->add('POST', '/profile/update-password', [ProfileController::class, 'updatePassword']);

$router->add('GET', '/notifications', [NotificationController::class, 'index']);
$router->add('POST', '/notifications/mark-all-read', [NotificationController::class, 'markAllRead']);
$router->add('POST', '/notifications/{id}/read', [NotificationController::class, 'markRead']);
$router->add('GET', '/notifications/{id}/goto', [NotificationController::class, 'goto']);

return $router;
