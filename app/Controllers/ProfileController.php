<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Services\AuthService;

class ProfileController extends Controller
{
    public function edit(): void
    {
        AuthService::requireAuth();
        $user = AuthService::user();
        $userModel = (new User())->findById((int)$user['id']);

        $this->view('profile/edit', [
            'profile' => $userModel,
        ]);
    }

    public function updatePassword(): void
    {
        AuthService::requireAuth();
        $this->requireCsrf();

        $user = AuthService::user();
        $current = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $userModel = new User();
        $fullUser = $userModel->findById((int)$user['id']);

        if (!password_verify($current, $fullUser['password_hash'])) {
            $this->view('profile/edit', [
                'profile' => $fullUser,
                'error' => 'Current password is incorrect.',
            ]);
            return;
        }

        if (strlen($newPass) < 8) {
            $this->view('profile/edit', [
                'profile' => $fullUser,
                'error' => 'New password must be at least 8 characters.',
            ]);
            return;
        }

        if ($newPass !== $confirm) {
            $this->view('profile/edit', [
                'profile' => $fullUser,
                'error' => 'New password and confirmation do not match.',
            ]);
            return;
        }

        $userModel->updatePassword((int)$user['id'], $newPass);
        $_SESSION['flash_success'] = 'Password updated successfully.';
        $this->redirect('/profile');
    }
}
