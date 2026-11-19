<?php

namespace App\Models;

class Department extends BaseModel
{
    public function all(): array
    {
        $sql = 'SELECT d.*,
                (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id) AS user_count,
                (SELECT COUNT(*) FROM activities a WHERE a.department_id = d.id) AS activity_count
                FROM departments d ORDER BY d.name';
        return $this->db()->query($sql)->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db()->prepare('SELECT * FROM departments WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name): int
    {
        $stmt = $this->db()->prepare('INSERT INTO departments (name) VALUES (:name)');
        $stmt->execute(['name' => $name]);
        return (int)$this->db()->lastInsertId();
    }

    public function update(int $id, string $name): bool
    {
        $stmt = $this->db()->prepare('UPDATE departments SET name = :name WHERE id = :id');
        return $stmt->execute(['name' => $name, 'id' => $id]);
    }

    public function delete(int $id): bool
    {
        $this->db()->prepare('DELETE FROM departments WHERE id = :id')->execute(['id' => $id]);
        return true;
    }
}
