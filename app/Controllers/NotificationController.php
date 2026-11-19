<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Notification;
use App\Services\AuthService;

class NotificationController extends Controller
{
    public function index(): void
    {
        AuthService::requireAuth();
        $user = AuthService::user();

        $notifications = (new Notification())->allByUser((int)$user['id']);
        $unread = (new Notification())->unreadByUser((int)$user['id']);

        $this->view('notifications/index', [
            'notifications' => $notifications,
            'unreadCount' => count($unread),
        ]);
    }

    public function markAllRead(): void
    {
        AuthService::requireAuth();
        $this->requireCsrf();

        $user = AuthService::user();
        (new Notification())->markAllRead((int)$user['id']);

        $_SESSION['flash_success'] = 'All notifications marked as read.';
        $this->redirect('/notifications');
    }

    public function markRead(string $id): void
    {
        AuthService::requireAuth();
        $this->requireCsrf();

        $user = AuthService::user();
        (new Notification())->markAsRead((int)$id, (int)$user['id']);

        $this->redirect('/notifications');
    }

    public function goto(string $id): void
    {
        AuthService::requireAuth();

        $user = AuthService::user();
        $model = new Notification();
        $notification = $model->findByIdForUser((int)$id, (int)$user['id']);

        if ($notification) {
            $model->markAsRead((int)$id, (int)$user['id']);

            $link = trim((string)($notification['link'] ?? ''));
            if ($link !== '' && str_starts_with($link, '/')) {
                $this->redirect($link);
            }
        }

        $this->redirect('/activities');
    }
}
