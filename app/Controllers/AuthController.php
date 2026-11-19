<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Services\AuthService;

class AuthController extends Controller
{
    public function loginForm(): void
    {
        if (AuthService::check()) {
            $this->redirect('/dashboard');
        }

        $timeout = isset($_GET['timeout']);
        $redirect = $this->safeRedirect($_GET['redirect'] ?? '');
        $this->view('auth/login', ['timeout' => $timeout, 'redirect' => $redirect]);
    }

    public function login(): void
    {
        $this->requireCsrf();

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $redirect = $this->safeRedirect($_POST['redirect'] ?? '');

        $authService = new AuthService();

        if ($authService->isLockedOut($email, $ip)) {
            $seconds = $authService->lockoutSecondsRemaining($email, $ip);
            $minutes = (int)ceil($seconds / 60);
            $this->view('auth/login', [
                'error' => "Too many failed attempts from this location. Please try again in {$minutes} minute(s).",
                'redirect' => $redirect,
            ]);
            return;
        }

        if ($authService->attempt($email, $password, $ip)) {
            $this->redirect($redirect !== '' ? $redirect : '/dashboard');
        }

        $remaining = $authService->loginAttemptsRemaining($email, $ip);
        $msg = 'Invalid email or password.';
        if ($remaining > 0 && $remaining < 4) {
            $msg .= " You have {$remaining} attempt(s) remaining before temporary lockout.";
        }

        $this->view('auth/login', ['error' => $msg, 'redirect' => $redirect]);
    }

    public function logout(): void
    {
        (new AuthService())->logout();
        $this->redirect('/login');
    }

    /**
     * Allow only internal, same-origin paths (e.g. /activities?status=draft).
     * Rejects anything containing a scheme, "//", or backslash to prevent open redirects.
     */
    private function safeRedirect(string $value): string
    {
        $value = trim($value);
        if ($value === '' || $value === '/') {
            return '';
        }

        $decoded = urldecode($value);
        if (
            str_starts_with($decoded, '//')
            || str_starts_with($decoded, '\\')
            || preg_match('#^[a-z][a-z0-9+.-]*:#i', $decoded) === 1
        ) {
            return '';
        }

        return str_starts_with($decoded, '/') ? $decoded : '';
    }
}
