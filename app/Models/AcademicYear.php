<?php

namespace App\Models;

class AcademicYear extends BaseModel
{
    public function all(): array
    {
        $stmt = $this->db()->query('SELECT * FROM academic_years ORDER BY start_date DESC');
        return $stmt->fetchAll();
    }

    public function active(): ?array
    {
        $stmt = $this->db()->query('SELECT * FROM academic_years WHERE is_active = 1 LIMIT 1');
        $year = $stmt->fetch();
        return $year ?: null;
    }

    public function create(string $name, string $startDate, string $endDate): void
    {
        $sql = 'INSERT INTO academic_years (name, start_date, end_date, is_active, created_at, updated_at)
                VALUES (:name, :start_date, :end_date, 0, NOW(), NOW())';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'name' => $name,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
    }

    public function activate(int $id): void
    {
        $this->db()->beginTransaction();
        $this->db()->exec('UPDATE academic_years SET is_active = 0');
        $stmt = $this->db()->prepare('UPDATE academic_years SET is_active = 1, updated_at = NOW() WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $this->db()->commit();
    }
}
