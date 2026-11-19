<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\AcademicYear;
use App\Services\AuditService;
use App\Services\AuthService;

class AcademicYearController extends Controller
{
    public function index(): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);

        $model = new AcademicYear();
        $this->view('academic_years/index', [
            'years' => $model->all(),
            'activeYear' => $model->active(),
        ]);
    }

    public function store(): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $this->requireCsrf();

        $name = trim($_POST['name'] ?? '');
        (new AcademicYear())->create($name, $_POST['start_date'] ?? '', $_POST['end_date'] ?? '');
        $newYearId = (int)\App\Core\Database::connection()->lastInsertId();
        (new AuditService())->log('academic_year_created', 'academic_year', $newYearId, $name);
        $_SESSION['flash_success'] = 'Academic year created successfully.';
        $this->redirect('/academic-years');
    }

    public function activate(string $id): void
    {
        AuthService::requireRole(['Admin', 'SuperAdmin']);
        $this->requireCsrf();
        (new AcademicYear())->activate((int)$id);
        (new AuditService())->log('academic_year_activated', 'academic_year', (int)$id);
        $_SESSION['flash_success'] = 'Academic year activated.';
        $this->redirect('/academic-years');
    }
}
