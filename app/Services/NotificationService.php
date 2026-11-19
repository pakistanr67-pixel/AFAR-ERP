<?php

namespace App\Services;

use App\Models\Notification;

class NotificationService
{
    private Notification $notification;
    private EmailService $emailService;

    public function __construct(?Notification $notification = null, ?EmailService $emailService = null)
    {
        $this->notification = $notification ?? new Notification();
        $this->emailService = $emailService ?? new EmailService();
    }

    public function notify(int $userId, string $title, string $message, ?string $email = null, ?string $link = null): void
    {
        $this->notification->create($userId, $title, $message, 'in_app', $link);

        if ($email) {
            $this->emailService->send($email, $title, $message);
            $this->notification->create($userId, $title, $message, 'email', $link);
        }
    }

    public function notifyOnce(int $userId, string $title, string $message, ?string $email = null, int $withinHours = 24, ?string $link = null): bool
    {
        if ($this->notification->existsRecent($userId, $title, $message, $withinHours)) {
            return false;
        }

        $this->notify($userId, $title, $message, $email, $link);
        return true;
    }
}
