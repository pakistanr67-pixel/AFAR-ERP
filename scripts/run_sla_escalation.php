<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Config/bootstrap.php';

use App\Services\EscalationService;

$summary = (new EscalationService())->run();

echo 'SLA_ESCALATION_OK=True' . PHP_EOL;
echo 'WATCH_CANDIDATES=' . (int)$summary['watch_candidates'] . PHP_EOL;
echo 'OVERDUE_CANDIDATES=' . (int)$summary['overdue_candidates'] . PHP_EOL;
echo 'NOTIFICATIONS_SENT=' . (int)$summary['notifications_sent'] . PHP_EOL;
