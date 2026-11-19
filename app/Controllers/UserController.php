<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;

class UserController extends Controller
{
    public function index(): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $userModel = new User();

        $search = trim((string)($_GET['q'] ?? ''));
        $filterRole = trim((string)($_GET['role'] ?? ''));
        $filterDepartment = trim((string)($_GET['department'] ?? ''));
        $users = $userModel->all();

        if ($search !== '') {
            $users = array_values(array_filter($users, function ($u) use ($search) {
                $haystack = strtolower($u['full_name'] . ' ' . ($u['designation'] ?? '') . ' ' . $u['email'] . ' ' . $u['role_name'] . ' ' . $u['department_name']);
                return str_contains($haystack, strtolower($search));
            }));
        }

        if ($filterRole !== '') {
            $users = array_values(array_filter(
                $users,
                static fn(array $u): bool => (string)($u['role_name'] ?? '') === $filterRole
            ));
        }

        if ($filterDepartment !== '') {
            $users = array_values(array_filter(
                $users,
                static fn(array $u): bool => (string)($u['department_name'] ?? '') === $filterDepartment
            ));
        }

        $this->view('users/index', [
            'users' => $users,
            'search' => $search,
            'roles' => $userModel->allRoles(),
            'departments' => $userModel->allDepartments(),
            'filterRole' => $filterRole,
            'filterDepartment' => $filterDepartment,
        ]);
    }

    public function create(): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $userModel = new User();

        $this->view('users/create', [
            'roles' => $userModel->allRoles(),
            'departments' => $userModel->allDepartments(),
        ]);
    }

    public function store(): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $this->requireCsrf();

        $fullName = trim($_POST['full_name'] ?? '');
        $designation = trim($_POST['designation'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $roleId = (int)($_POST['role_id'] ?? 0);
        $departmentId = (int)($_POST['department_id'] ?? 0);

        if ($fullName === '' || $email === '' || $password === '' || $roleId === 0 || $departmentId === 0) {
            $this->view('users/create', [
                'error' => 'All fields are required.',
                'roles' => (new User())->allRoles(),
                'departments' => (new User())->allDepartments(),
            ]);
            return;
        }

        $userModel = new User();
        $existing = $userModel->findByEmail($email);
        if ($existing) {
            $this->view('users/create', [
                'error' => 'A user with this email already exists.',
                'roles' => $userModel->allRoles(),
                'departments' => $userModel->allDepartments(),
            ]);
            return;
        }

        $newUserId = $userModel->create($fullName, $email, $password, $roleId, $departmentId, $designation);
        (new AuditService())->log('user_created', 'user', (int)$newUserId, $fullName . ' <' . $email . '>');
        $_SESSION['flash_success'] = "User \"{$fullName}\" created successfully.";
        $this->redirect('/admin/users');
    }

    public function edit(string $id): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $userModel = new User();
        $user = $userModel->findById((int)$id);

        if (!$user) {
            http_response_code(404);
            /* Same styled error page the router serves for unknown URLs,
               instead of a bare text string. */
            include BASE_PATH . 'app/Views/errors/404.php';
            exit;
        }

        $this->view('users/edit', [
            'editUser' => $user,
            'roles' => $userModel->allRoles(),
            'departments' => $userModel->allDepartments(),
        ]);
    }

    public function update(string $id): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $this->requireCsrf();

        $fullName = trim($_POST['full_name'] ?? '');
        $designation = trim($_POST['designation'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $roleId = (int)($_POST['role_id'] ?? 0);
        $departmentId = (int)($_POST['department_id'] ?? 0);
        $isActive = isset($_POST['is_active']) ? 1 : 0;
        $newPassword = trim($_POST['new_password'] ?? '');

        if ($fullName === '' || $email === '' || $roleId === 0 || $departmentId === 0) {
            $userModel = new User();
            $this->view('users/edit', [
                'error' => 'All required fields must be filled.',
                'editUser' => $userModel->findById((int)$id),
                'roles' => $userModel->allRoles(),
                'departments' => $userModel->allDepartments(),
            ]);
            return;
        }

        (new User())->updateByAdmin((int)$id, $fullName, $designation, $email, $roleId, $departmentId, $isActive);

        if ($newPassword !== '') {
            (new User())->updatePassword((int)$id, $newPassword);
        }

        (new AuditService())->log('user_updated', 'user', (int)$id, $fullName . ' <' . $email . '> active=' . ($isActive ? 'yes' : 'no'));
        $_SESSION['flash_success'] = 'User updated successfully.';
        $this->redirect('/admin/users');
    }

    public function delete(string $id): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $this->requireCsrf();

        $currentUser = AuthService::user();
        if ((int)$currentUser['id'] === (int)$id) {
            $_SESSION['flash_error'] = 'You cannot delete your own account.';
            $this->redirect('/admin/users');
            return;
        }

        (new User())->delete((int)$id);
        (new AuditService())->log('user_deleted', 'user', (int)$id);
        $_SESSION['flash_success'] = 'User deleted.';
        $this->redirect('/admin/users');
    }
}
