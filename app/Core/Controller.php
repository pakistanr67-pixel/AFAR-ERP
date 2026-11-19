<?php

namespace App\Core;

class Controller
{
    /**
     * Human-readable document title for every screen, keyed by view path.
     * Keeps the browser tab, the history entry and the bookmark of each page
     * identifiable instead of showing the same title everywhere.
     */
    private const PAGE_TITLES = [
        'dashboard/index' => 'Dashboard',
        'activities/index' => 'Activities',
        'activities/modules' => 'AFAR Appendices',
        'activities/create' => 'New Submission',
        'activities/edit' => 'Edit Submission',
        'activities/show' => 'Submission',
        'activities/peer-review-initiate' => 'Initiate Peer Review',
        'afar/summary' => 'AFAR Summary Sheet',
        'afar/form' => 'AFAR Appraisal Form',
        'academic_years/index' => 'Academic Years — Administration',
        'reports/annual' => 'Annual Report',
        'secretariat/index' => 'Secretariat',
        'users/index' => 'Users — Administration',
        'users/create' => 'New User — Administration',
        'users/edit' => 'Edit User — Administration',
        'departments/index' => 'Departments — Administration',
        'notifications/index' => 'Notifications',
        'profile/edit' => 'My Profile',
        'playbook/index' => 'Technical Playbook',
        'auth/login' => 'Sign In',
    ];

    protected function before(): void
    {
        session_idle_timeout();
    }

    protected function view(string $view, array $data = []): void
    {
        $this->before();
        $data['pageMeta'] = $data['pageMeta'] ?? $this->pageMeta($view, $data);
        extract($data);
        $viewFile = BASE_PATH . 'app/Views/' . $view . '.php';

        if (!file_exists($viewFile)) {
            http_response_code(500);
            exit('View not found: ' . $view);
        }

        require BASE_PATH . 'app/Views/layouts/header.php';
        require $viewFile;
        require BASE_PATH . 'app/Views/layouts/footer.php';
    }

    /**
     * Resolve the document title for a view, using view-specific data when
     * it produces a more precise label (e.g. the record being displayed).
     */
    private function pageMeta(string $view, array $data): string
    {
        if ($view === 'activities/index' && !empty($data['pageTitle'])) {
            return (string)$data['pageTitle'];
        }

        if ($view === 'activities/show' && !empty($data['activity']['title'])) {
            return 'Submission — ' . (string)$data['activity']['title'];
        }

        if ($view === 'afar/form' && !empty($data['faculty']['full_name'])) {
            return 'AFAR Appraisal — ' . (string)$data['faculty']['full_name'];
        }

        return self::PAGE_TITLES[$view] ?? 'AFAR';
    }

    protected function redirect(string $path): void
    {
        header('Location: ' . url($path));
        exit;
    }

    protected function requireCsrf(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
            if (!csrf_validate($token)) {
                http_response_code(403);
                exit('403 Forbidden — Invalid CSRF token.');
            }
        }
    }
}
