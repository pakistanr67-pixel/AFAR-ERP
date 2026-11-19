<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;

class SecretariatController extends Controller
{
    private const APPROVER_ROLES = ['HOD', 'Admin', 'Dean', 'SuperAdmin'];

    public function index(): void
    {
        AuthService::requireRole(self::APPROVER_ROLES);
        $user = AuthService::user();
        $userModel = new User();

        $isHod = $user['role_name'] === 'HOD';
        $departmentId = $isHod ? (int)$user['department_id'] : 0;

        $this->view('secretariat/index', [
            'secretaries' => $userModel->secretaries($departmentId ?: null),
            'departments' => $isHod
                ? array_values(array_filter(
                    $userModel->allDepartments(),
                    static fn(array $d): bool => (int)$d['id'] === (int)$user['department_id']
                ))
                : $userModel->allDepartments(),
            'isHod' => $isHod,
            'departmentId' => $departmentId,
            'designations' => array_values(array_filter(
                User::DESIGNATIONS,
                static fn(string $d): bool => str_contains(strtolower($d), 'secretary')
            )),
        ]);
    }

    public function store(): void
    {
        AuthService::requireRole(self::APPROVER_ROLES);
        $this->requireCsrf();
        $user = AuthService::user();

        $fullName = trim($_POST['full_name'] ?? '');
        $designation = trim($_POST['designation'] ?? 'Medical Secretary');
        $email = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $departmentId = (int)($_POST['department_id'] ?? 0);

        if ($user['role_name'] === 'HOD') {
            $departmentId = (int)$user['department_id'];
        }

        $userModel = new User();
        $errors = [];
        if ($fullName === '' || $email === '' || $password === '') {
            $errors[] = 'Full name, email, and password are required.';
        }
        if ($departmentId <= 0) {
            $errors[] = 'Select the department this Secretariat account belongs to.';
        }
        if ($email !== '' && $userModel->findByEmail($email)) {
            $errors[] = 'A user with this email already exists.';
        }

        if (!empty($errors)) {
            $_SESSION['flash_error'] = implode(' ', $errors);
            $this->redirect('/secretariat');
            return;
        }

        $roleId = $userModel->roleIdByName('Secretary');
        if ($roleId <= 0) {
            $_SESSION['flash_error'] = 'The Secretary role is not configured. Run the database seed first.';
            $this->redirect('/secretariat');
            return;
        }

        $newUserId = $userModel->create($fullName, $email, $password, $roleId, $departmentId, $designation);
        (new AuditService())->log(
            'secretary_assigned',
            'user',
            (int)$newUserId,
            $fullName . ' <' . $email . '> department=' . $departmentId
        );

        $_SESSION['flash_success'] = 'Secretariat account for "' . $fullName . '" assigned successfully.';
        $this->redirect('/secretariat');
    }

    public function toggle(string $id): void
    {
        AuthService::requireRole(self::APPROVER_ROLES);
        $this->requireCsrf();
        $currentUser = AuthService::user();
        $userModel = new User();
        $secretary = $userModel->findById((int)$id);

        if (!$secretary || ($secretary['role_name'] ?? '') !== 'Secretary') {
            $_SESSION['flash_error'] = 'Secretariat account not found.';
            $this->redirect('/secretariat');
            return;
        }
        if ($currentUser['role_name'] === 'HOD'
            && (int)$secretary['department_id'] !== (int)$currentUser['department_id']) {
            $_SESSION['flash_error'] = 'You can only manage Secretariat accounts in your department.';
            $this->redirect('/secretariat');
            return;
        }

        $isActive = (int)($secretary['is_active'] ?? 0) === 1 ? 0 : 1;
        $userModel->updateByAdmin(
            (int)$id,
            (string)$secretary['full_name'],
            (string)($secretary['designation'] ?? ''),
            (string)$secretary['email'],
            (int)$secretary['role_id'],
            (int)$secretary['department_id'],
            $isActive
        );

        (new AuditService())->log(
            'secretary_' . ($isActive ? 'activated' : 'deactivated'),
            'user',
            (int)$id,
            (string)$secretary['email']
        );

        $_SESSION['flash_success'] = 'Secretariat account ' . ($isActive ? 'activated' : 'deactivated') . '.';
        $this->redirect('/secretariat');
    }
}
