<?php

namespace App\Services;

class EmailService
{
    public function send(string $to, string $subject, string $body): void
    {
        // Local XAMPP starter: write to log instead of real SMTP.
        $line = sprintf("[%s] TO:%s | %s | %s\n", date('Y-m-d H:i:s'), $to, $subject, $body);
        file_put_contents(BASE_PATH . 'storage/email.log', $line, FILE_APPEND);
    }
}
