<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Department;
use App\Services\AuditService;
use App\Services\AuthService;

class DepartmentController extends Controller
{
    public function index(): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $deptModel = new Department();

        $search = trim((string)($_GET['q'] ?? ''));
        $departments = $deptModel->all();

        if ($search !== '') {
            $departments = array_values(array_filter($departments, function ($d) use ($search) {
                return str_contains(strtolower($d['name']), strtolower($search));
            }));
        }

        $this->view('departments/index', [
            'departments' => $departments,
            'search' => $search,
        ]);
    }

    public function store(): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $this->requireCsrf();

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $_SESSION['flash_error'] = 'Department name is required.';
            $this->redirect('/admin/departments');
            return;
        }

        $deptModel = new Department();
        $deptId = $deptModel->create($name);
        (new AuditService())->log('department_created', 'department', (int)$deptId, $name);
        $_SESSION['flash_success'] = "Department \"{$name}\" created.";
        $this->redirect('/admin/departments');
    }

    public function update(string $id): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $this->requireCsrf();

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $_SESSION['flash_error'] = 'Department name is required.';
            $this->redirect('/admin/departments');
            return;
        }

        (new Department())->update((int)$id, $name);
        (new AuditService())->log('department_updated', 'department', (int)$id, $name);
        $_SESSION['flash_success'] = 'Department updated.';
        $this->redirect('/admin/departments');
    }

    public function delete(string $id): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $this->requireCsrf();

        (new Department())->delete((int)$id);
        (new AuditService())->log('department_deleted', 'department', (int)$id);
        $_SESSION['flash_success'] = 'Department deleted.';
        $this->redirect('/admin/departments');
    }
}
