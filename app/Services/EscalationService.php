<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\User;

class EscalationService
{
    private Activity $activityModel;
    private User $userModel;
    private NotificationService $notificationService;

    public function __construct(?Activity $activityModel = null, ?User $userModel = null, ?NotificationService $notificationService = null)
    {
        $this->activityModel = $activityModel ?? new Activity();
        $this->userModel = $userModel ?? new User();
        $this->notificationService = $notificationService ?? new NotificationService();
    }

    public function run(): array
    {
        $summary = [
            'watch_candidates' => 0,
            'overdue_candidates' => 0,
            'notifications_sent' => 0,
        ];

        $submittedWatch = $this->activityModel->pendingForEscalation('submitted', 36);
        $hodApprovedWatch = $this->activityModel->pendingForEscalation('hod_approved', 36);

        foreach ([$submittedWatch, $hodApprovedWatch] as $set) {
            $summary['watch_candidates'] += count($set);
        }

        foreach ($submittedWatch as $activity) {
            $hours = (int)$activity['hours_pending'];
            $isOverdue = $hours >= 72;
            $title = $isOverdue ? 'SLA Overdue: HODiv Review Pending' : 'SLA Watch: HODiv Review Pending';
            $message = sprintf(
                'Activity #%d "%s" is pending HODiv review for %d hours.',
                (int)$activity['id'],
                (string)$activity['title'],
                $hours
            );

            $hods = $this->userModel->findHodsByDepartment((int)$activity['department_id']);
            foreach ($hods as $hod) {
                if ($this->notificationService->notifyOnce((int)$hod['id'], $title, $message, $hod['email'] ?? null, 24, '/activities/' . (int)$activity['id'])) {
                    $summary['notifications_sent']++;
                }
            }

            if ($isOverdue) {
                $summary['overdue_candidates']++;
                $admins = $this->userModel->findByRole('Admin');
                $adminTitle = 'Escalation: Faculty Submission Overdue';
                $adminMessage = sprintf(
                    'Activity #%d "%s" has remained in submitted status for %d hours.',
                    (int)$activity['id'],
                    (string)$activity['title'],
                    $hours
                );
                foreach ($admins as $admin) {
                    if ($this->notificationService->notifyOnce((int)$admin['id'], $adminTitle, $adminMessage, $admin['email'] ?? null, 24, '/activities/' . (int)$activity['id'])) {
                        $summary['notifications_sent']++;
                    }
                }
            }
        }

        foreach ($hodApprovedWatch as $activity) {
            $hours = (int)$activity['hours_pending'];
            $isOverdue = $hours >= 72;
            $title = $isOverdue ? 'SLA Overdue: Admin Approval Pending' : 'SLA Watch: Admin Approval Pending';
            $message = sprintf(
                'Activity #%d "%s" is pending admin approval for %d hours.',
                (int)$activity['id'],
                (string)$activity['title'],
                $hours
            );

            $admins = $this->userModel->findByRole('Admin');
            foreach ($admins as $admin) {
                if ($this->notificationService->notifyOnce((int)$admin['id'], $title, $message, $admin['email'] ?? null, 24, '/activities/' . (int)$activity['id'])) {
                    $summary['notifications_sent']++;
                }
            }

            if ($isOverdue) {
                $summary['overdue_candidates']++;
                $superAdmins = $this->userModel->findByRole('SuperAdmin');
                $superTitle = 'Escalation: Admin Approval Overdue';
                $superMessage = sprintf(
                    'Activity #%d "%s" is overdue in hod_approved status for %d hours.',
                    (int)$activity['id'],
                    (string)$activity['title'],
                    $hours
                );
                foreach ($superAdmins as $superAdmin) {
                    if ($this->notificationService->notifyOnce((int)$superAdmin['id'], $superTitle, $superMessage, $superAdmin['email'] ?? null, 24, '/activities/' . (int)$activity['id'])) {
                        $summary['notifications_sent']++;
                    }
                }
            }
        }

        return $summary;
    }
}

