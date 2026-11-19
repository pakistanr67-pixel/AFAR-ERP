<?php

namespace App\Models;

class User extends BaseModel
{
    public const DESIGNATIONS = [
        'Lecturer',
        'Assistant Professor',
        'Associate Professor',
        'Professor',
        'Clinical Instructor',
        'Lab Instructor',
        'Research Associate',
        'Teaching Assistant',
        'Visiting Faculty',
        'Medical Secretary',
        'Executive Secretary',
        'Deputy Registrar',
        'HR Officer',
        'System Administrator',
    ];

    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = :email LIMIT 1';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = :id LIMIT 1';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $user = $stmt->fetch();

        return $user ?: null;
    }

    public function findByRole(string $roleName): array
    {
        $sql = 'SELECT u.* FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = :role_name';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['role_name' => $roleName]);

        return $stmt->fetchAll();
    }

    public function findHodsByDepartment(int $departmentId): array
    {
        $sql = 'SELECT u.* FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = :role_name AND u.department_id = :department_id';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'role_name' => 'HOD',
            'department_id' => $departmentId,
        ]);

        return $stmt->fetchAll();
    }

    public function findFacultyByDepartment(int $departmentId): array
    {
        $sql = 'SELECT u.* FROM users u
                JOIN roles r ON r.id = u.role_id
                WHERE r.name = :role_name AND u.department_id = :department_id AND u.is_active = 1
                ORDER BY u.full_name';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'role_name' => 'Faculty',
            'department_id' => $departmentId,
        ]);

        return $stmt->fetchAll();
    }

    public function secretaries(?int $departmentId = null): array
    {
        $sql = 'SELECT u.id, u.full_name, u.designation, u.email, u.is_active, u.department_id,
                       d.name AS department_name
                FROM users u
                JOIN roles r ON r.id = u.role_id
                JOIN departments d ON d.id = u.department_id
                WHERE r.name = :role_name';
        $params = ['role_name' => 'Secretary'];

        if ($departmentId !== null && $departmentId > 0) {
            $sql .= ' AND u.department_id = :department_id';
            $params['department_id'] = $departmentId;
        }

        $sql .= ' ORDER BY u.full_name';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function roleIdByName(string $roleName): int
    {
        $stmt = $this->db()->prepare('SELECT id FROM roles WHERE name = :name LIMIT 1');
        $stmt->execute(['name' => $roleName]);

        return (int)($stmt->fetchColumn() ?: 0);
    }

    public function updatePassword(int $userId, string $newPassword): bool
    {
        $sql = 'UPDATE users SET password_hash = :hash WHERE id = :id';
        $stmt = $this->db()->prepare($sql);
        return $stmt->execute([
            'hash' => password_hash($newPassword, PASSWORD_DEFAULT),
            'id' => $userId,
        ]);
    }

    public function all(): array
    {
        $sql = 'SELECT u.id, u.full_name, u.designation, u.email, u.is_active, u.created_at, r.name AS role_name, d.name AS department_name
                FROM users u
                JOIN roles r ON r.id = u.role_id
                JOIN departments d ON d.id = u.department_id
                ORDER BY u.full_name';
        return $this->db()->query($sql)->fetchAll();
    }

    public function updateProfile(int $userId, string $fullName, int $departmentId): bool
    {
        $sql = 'UPDATE users SET full_name = :name, department_id = :dept WHERE id = :id';
        $stmt = $this->db()->prepare($sql);
        return $stmt->execute([
            'name' => $fullName,
            'dept' => $departmentId,
            'id' => $userId,
        ]);
    }

    public function create(string $fullName, string $email, string $password, int $roleId, int $departmentId, string $designation = ''): int
    {
        $sql = 'INSERT INTO users (full_name, designation, email, password_hash, role_id, department_id, is_active) VALUES (:name, :designation, :email, :hash, :role, :dept, 1)';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'name' => $fullName,
            'designation' => $designation,
            'email' => $email,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $roleId,
            'dept' => $departmentId,
        ]);
        return (int)$this->db()->lastInsertId();
    }

    public function updateByAdmin(int $userId, string $fullName, string $designation, string $email, int $roleId, int $departmentId, int $isActive): bool
    {
        $sql = 'UPDATE users SET full_name = :name, designation = :designation, email = :email,
                       role_id = :role, department_id = :dept, is_active = :active, updated_at = NOW()
                WHERE id = :id';
        $stmt = $this->db()->prepare($sql);
        return $stmt->execute([
            'name' => $fullName,
            'designation' => $designation,
            'email' => $email,
            'role' => $roleId,
            'dept' => $departmentId,
            'active' => $isActive,
            'id' => $userId,
        ]);
    }

    public function delete(int $userId): bool
    {
        $sql = 'DELETE FROM users WHERE id = :id';
        $stmt = $this->db()->prepare($sql);
        return $stmt->execute(['id' => $userId]);
    }

    public function allRoles(): array
    {
        return $this->db()->query('SELECT id, name FROM roles ORDER BY name')->fetchAll();
    }

    public function allDepartments(): array
    {
        return $this->db()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
    }
}
