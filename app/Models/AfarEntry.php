<?php

namespace App\Models;

/**
 * One row per faculty member per academic year holding the AFAR Summary Sheet
 * columns that do not come from an appendix (employee no., age, rank, contract
 * duration, last year's score) plus the Chairperson ratings and the three
 * comment boxes of the AFAR form page.
 */
class AfarEntry extends BaseModel
{
    public function find(int $userId, int $academicYearId): ?array
    {
        $stmt = $this->db()->prepare(
            'SELECT * FROM afar_entries WHERE user_id = :user_id AND academic_year_id = :year_id LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId, 'year_id' => $academicYearId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Every entry for an academic year, optionally scoped to one department.
     * Keyed by user_id for O(1) lookup while building the summary sheet.
     */
    public function allForYear(int $academicYearId, ?int $departmentId = null): array
    {
        $sql = 'SELECT * FROM afar_entries WHERE academic_year_id = :year_id';
        $params = ['year_id' => $academicYearId];
        if ($departmentId !== null && $departmentId > 0) {
            $sql .= ' AND department_id = :department_id';
            $params['department_id'] = $departmentId;
        }

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $rows[(int)$row['user_id']] = $row;
        }

        return $rows;
    }

    /**
     * Insert-or-update the fields a given role is allowed to touch. Unknown
     * keys are ignored so a tampered POST cannot write arbitrary columns.
     */
    public function upsert(int $userId, int $academicYearId, int $departmentId, array $data, array $allowed): void
    {
        $data = array_intersect_key($data, array_flip($allowed));

        $existing = $this->find($userId, $academicYearId);
        if ($existing) {
            if ($data === []) {
                return;
            }
            $sets = [];
            $params = ['id' => (int)$existing['id']];
            foreach ($data as $column => $value) {
                $sets[] = "{$column} = :{$column}";
                $params[$column] = $value;
            }
            $sql = 'UPDATE afar_entries SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = :id';
            $this->db()->prepare($sql)->execute($params);
            return;
        }

        $data += [
            'employee_no' => null,
            'age' => null,
            'academic_rank' => null,
            'date_of_joining' => null,
            'contract_duration' => null,
            'last_year_afar' => null,
            'chair_teaching_rating' => null,
            'chair_allied_rating' => null,
            'faculty_comment' => null,
            'chair_comment' => null,
            'dean_recommendation' => null,
        ];

        $columns = ['user_id', 'academic_year_id', 'department_id'];
        $params = [
            'user_id' => $userId,
            'academic_year_id' => $academicYearId,
            'department_id' => $departmentId,
        ];
        foreach (array_keys($data) as $column) {
            $columns[] = $column;
            $params[$column] = $data[$column];
        }

        $sql = 'INSERT INTO afar_entries (' . implode(', ', $columns) . ', created_at, updated_at)
                VALUES (' . implode(', ', array_map(static fn (string $c): string => ':' . $c, $columns)) . ', NOW(), NOW())';
        $this->db()->prepare($sql)->execute($params);
    }
}
