<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\AuthService;
use App\Services\EscalationService;

class SystemController extends Controller
{
    public function runEscalation(): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $this->requireCsrf();

        $summary = (new EscalationService())->run();
        $_SESSION['flash_success'] = sprintf(
            'Escalation completed. Watch candidates: %d, overdue: %d, notifications sent: %d.',
            (int)$summary['watch_candidates'],
            (int)$summary['overdue_candidates'],
            (int)$summary['notifications_sent']
        );

        $this->redirect('/playbook?tab=controls');
    }
}
