<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\AuthService;

class PlaybookController extends Controller
{
    public function index(): void
    {
        AuthService::requireAuth();

        $tab = strtolower(trim((string)($_GET['tab'] ?? 'approvals')));
        if (!in_array($tab, ['approvals', 'forms', 'controls'], true)) {
            $tab = 'approvals';
        }

        $this->view('playbook/index', [
            'user' => AuthService::user(),
            'tab' => $tab,
        ]);
    }
}
