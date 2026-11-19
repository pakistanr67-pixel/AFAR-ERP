<?php

namespace App\Models;

class Activity extends BaseModel
{
    private const STATUSES = ['draft', 'submitted', 'hod_approved', 'admin_approved', 'rejected'];

    public function allByUser(int $userId): array
    {
        $sql = 'SELECT a.*, at.name AS activity_type_name, ay.name AS academic_year_name
                FROM activities a
                JOIN activity_types at ON at.id = a.activity_type_id
                JOIN academic_years ay ON ay.id = a.academic_year_id
                WHERE a.user_id = :user_id
                ORDER BY a.created_at DESC';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    public function paginatedByUser(int $userId, string $search = '', string $status = '', int $page = 1, int $perPage = 15): array
    {
        // Faculty see their own submissions, plus Appendix F peer reviews they
        // have been assigned as the reviewer. Confidential peer reviews about a
        // faculty member are never listed for that faculty member.
        $where = ['((a.activity_type_id NOT IN (6, 11) AND a.user_id = :user_id) OR (a.activity_type_id = 11 AND a.peer_reviewer_id = :reviewer_id))'];
        $params = ['user_id' => $userId, 'reviewer_id' => $userId];

        if ($search !== '') {
            $where[] = '(a.title LIKE :search OR a.description LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 'a.status = :status';
            $params['status'] = $status;
        }

        $whereClause = implode(' AND ', $where);
        $offset = max(0, ($page - 1) * $perPage);

        $countStmt = $this->db()->prepare("SELECT COUNT(*) FROM activities a WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT a.*, at.name AS activity_type_name, ay.name AS academic_year_name
                FROM activities a
                JOIN activity_types at ON at.id = a.activity_type_id
                JOIN academic_years ay ON ay.id = a.academic_year_id
                WHERE {$whereClause}
                ORDER BY a.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => (int)ceil($total / $perPage)];
    }

    public function paginatedForRole(string $roleName, int $departmentId, string $search = '', string $status = '', int $page = 1, int $perPage = 15): array
    {
        $where = [];
        $params = [];

        if ($roleName === 'HOD') {
            $where[] = 'a.department_id = :department_id';
            $params['department_id'] = $departmentId;
            if ($status === '') {
                $where[] = 'a.status = :status';
                $params['status'] = 'submitted';
            }
        } elseif ($roleName === 'Secretary') {
            $where[] = 'a.department_id = :department_id';
            $where[] = 'a.activity_type_id = 6';
            $params['department_id'] = $departmentId;
        } elseif (in_array($roleName, ['Admin', 'Dean'], true)) {
            if ($status === '') {
                $where[] = 'a.status = :status';
                $params['status'] = 'hod_approved';
            }
        } elseif ($roleName === 'HR') {
            if ($status === '') {
                $where[] = 'a.status <> :draft_status';
                $params['draft_status'] = 'draft';
            }
        } elseif ($roleName !== 'SuperAdmin') {
            return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'pages' => 0];
        }

        if ($search !== '') {
            $where[] = '(a.title LIKE :search OR a.description LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($status !== '' && $status !== 'all' && in_array($status, self::STATUSES, true)) {
            $where[] = 'a.status = :status';
            $params['status'] = $status;
        }

        $whereClause = !empty($where) ? implode(' AND ', $where) : '1=1';
        $offset = max(0, ($page - 1) * $perPage);

        $countStmt = $this->db()->prepare("SELECT COUNT(*) FROM activities a WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT a.*, u.full_name, u.designation AS owner_designation,
                       eb.full_name AS entered_by_name, eb.designation AS entered_by_designation,
                       pr.full_name AS peer_reviewer_name, pr.designation AS peer_reviewer_designation,
                       at.name AS activity_type_name, ay.name AS academic_year_name
                FROM activities a
                JOIN users u ON u.id = a.user_id
                LEFT JOIN users eb ON eb.id = a.entered_by_user_id
                LEFT JOIN users pr ON pr.id = a.peer_reviewer_id
                JOIN activity_types at ON at.id = a.activity_type_id
                JOIN academic_years ay ON ay.id = a.academic_year_id
                WHERE {$whereClause}
                ORDER BY a.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => (int)ceil($total / $perPage)];
    }

    public function allByUserAndType(int $userId, int $activityTypeId): array
    {
        $sql = 'SELECT a.*, at.name AS activity_type_name, ay.name AS academic_year_name
                FROM activities a
                JOIN activity_types at ON at.id = a.activity_type_id
                JOIN academic_years ay ON ay.id = a.academic_year_id
                WHERE a.user_id = :user_id AND a.activity_type_id = :activity_type_id
                ORDER BY a.created_at DESC';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'activity_type_id' => $activityTypeId,
        ]);

        return $stmt->fetchAll();
    }

    public function allForRole(string $roleName, int $departmentId): array
    {
        if ($roleName === 'HOD') {
            $sql = 'SELECT a.*, u.full_name, at.name AS activity_type_name, ay.name AS academic_year_name
                    FROM activities a
                    JOIN users u ON u.id = a.user_id
                    JOIN activity_types at ON at.id = a.activity_type_id
                    JOIN academic_years ay ON ay.id = a.academic_year_id
                    WHERE a.department_id = :department_id AND a.status = :status
                    ORDER BY a.created_at DESC';
            $stmt = $this->db()->prepare($sql);
            $stmt->execute([
                'department_id' => $departmentId,
                'status' => 'submitted',
            ]);
            return $stmt->fetchAll();
        }

        if ($roleName === 'Admin' || $roleName === 'Dean') {
            $sql = 'SELECT a.*, u.full_name, at.name AS activity_type_name, ay.name AS academic_year_name
                    FROM activities a
                    JOIN users u ON u.id = a.user_id
                    JOIN activity_types at ON at.id = a.activity_type_id
                    JOIN academic_years ay ON ay.id = a.academic_year_id
                    WHERE a.status = :status
                    ORDER BY a.created_at DESC';
            $stmt = $this->db()->prepare($sql);
            $stmt->execute(['status' => 'hod_approved']);
            return $stmt->fetchAll();
        }

        if ($roleName === 'SuperAdmin') {
            $sql = 'SELECT a.*, u.full_name, at.name AS activity_type_name, ay.name AS academic_year_name
                    FROM activities a
                    JOIN users u ON u.id = a.user_id
                    JOIN activity_types at ON at.id = a.activity_type_id
                    JOIN academic_years ay ON ay.id = a.academic_year_id
                    ORDER BY a.created_at DESC';
            $stmt = $this->db()->prepare($sql);
            $stmt->execute([]);
            return $stmt->fetchAll();
        }

        if ($roleName === 'HR') {
            $sql = 'SELECT a.*, u.full_name, at.name AS activity_type_name, ay.name AS academic_year_name
                    FROM activities a
                    JOIN users u ON u.id = a.user_id
                    JOIN activity_types at ON at.id = a.activity_type_id
                    JOIN academic_years ay ON ay.id = a.academic_year_id
                    WHERE a.status <> :draft_status
                    ORDER BY a.created_at DESC';
            $stmt = $this->db()->prepare($sql);
            $stmt->execute(['draft_status' => 'draft']);
            return $stmt->fetchAll();
        }

        return [];
    }

    public function allForRoleAndType(string $roleName, int $departmentId, int $activityTypeId): array
    {
        if ($roleName === 'HOD') {
            $sql = 'SELECT a.*, u.full_name, at.name AS activity_type_name, ay.name AS academic_year_name
                    FROM activities a
                    JOIN users u ON u.id = a.user_id
                    JOIN activity_types at ON at.id = a.activity_type_id
                    JOIN academic_years ay ON ay.id = a.academic_year_id
                    WHERE a.department_id = :department_id
                      AND a.activity_type_id = :activity_type_id
                      AND a.status = :status
                    ORDER BY a.created_at DESC';
            $stmt = $this->db()->prepare($sql);
            $stmt->execute([
                'department_id' => $departmentId,
                'activity_type_id' => $activityTypeId,
                'status' => 'submitted',
            ]);

            return $stmt->fetchAll();
        }

        if ($roleName === 'Admin' || $roleName === 'Dean') {
            $sql = 'SELECT a.*, u.full_name, at.name AS activity_type_name, ay.name AS academic_year_name
                    FROM activities a
                    JOIN users u ON u.id = a.user_id
                    JOIN activity_types at ON at.id = a.activity_type_id
                    JOIN academic_years ay ON ay.id = a.academic_year_id
                    WHERE a.activity_type_id = :activity_type_id
                      AND a.status = :status
                    ORDER BY a.created_at DESC';
            $stmt = $this->db()->prepare($sql);
            $stmt->execute([
                'activity_type_id' => $activityTypeId,
                'status' => 'hod_approved',
            ]);

            return $stmt->fetchAll();
        }

        if ($roleName === 'SuperAdmin') {
            $sql = 'SELECT a.*, u.full_name, at.name AS activity_type_name, ay.name AS academic_year_name
                    FROM activities a
                    JOIN users u ON u.id = a.user_id
                    JOIN activity_types at ON at.id = a.activity_type_id
                    JOIN academic_years ay ON ay.id = a.academic_year_id
                    WHERE a.activity_type_id = :activity_type_id
                    ORDER BY a.created_at DESC';
            $stmt = $this->db()->prepare($sql);
            $stmt->execute(['activity_type_id' => $activityTypeId]);
            return $stmt->fetchAll();
        }

        if ($roleName === 'HR') {
            $sql = 'SELECT a.*, u.full_name, at.name AS activity_type_name, ay.name AS academic_year_name
                    FROM activities a
                    JOIN users u ON u.id = a.user_id
                    JOIN activity_types at ON at.id = a.activity_type_id
                    JOIN academic_years ay ON ay.id = a.academic_year_id
                    WHERE a.activity_type_id = :activity_type_id
                      AND a.status <> :draft_status
                    ORDER BY a.created_at DESC';
            $stmt = $this->db()->prepare($sql);
            $stmt->execute(['activity_type_id' => $activityTypeId, 'draft_status' => 'draft']);
            return $stmt->fetchAll();
        }

        return [];
    }

    public function paginatedByUserAndType(int $userId, int $activityTypeId, string $search = '', string $status = '', int $page = 1, int $perPage = 15): array
    {
        // Appendix A is compiled by the Secretariat and is never shown to faculty.
        if ($activityTypeId === 6) {
            return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'pages' => 0];
        }

        $where = ['a.user_id = :user_id', 'a.activity_type_id = :activity_type_id'];
        $params = ['user_id' => $userId, 'activity_type_id' => $activityTypeId];

        if ($search !== '') {
            $where[] = '(a.title LIKE :search OR a.description LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 'a.status = :status';
            $params['status'] = $status;
        }

        $whereClause = implode(' AND ', $where);
        $offset = max(0, ($page - 1) * $perPage);

        $countStmt = $this->db()->prepare("SELECT COUNT(*) FROM activities a WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT a.*, at.name AS activity_type_name, ay.name AS academic_year_name
                FROM activities a
                JOIN activity_types at ON at.id = a.activity_type_id
                JOIN academic_years ay ON ay.id = a.academic_year_id
                WHERE {$whereClause}
                ORDER BY a.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => (int)ceil($total / $perPage)];
    }

    /**
     * Appendix F records assigned to a peer reviewer. The Chairperson initiates
     * these records, so the subject faculty member's id is stored in user_id and
     * the reviewer's id in peer_reviewer_id.
     */
    public function paginatedPeerReviewsForReviewer(int $reviewerId, string $search = '', string $status = '', int $page = 1, int $perPage = 15): array
    {
        $where = ['a.activity_type_id = 11', 'a.peer_reviewer_id = :reviewer_id'];
        $params = ['reviewer_id' => $reviewerId];

        if ($search !== '') {
            $where[] = '(a.title LIKE :search OR a.description LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 'a.status = :status';
            $params['status'] = $status;
        }

        $whereClause = implode(' AND ', $where);
        $offset = max(0, ($page - 1) * $perPage);

        $countStmt = $this->db()->prepare("SELECT COUNT(*) FROM activities a WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT a.*, u.full_name, u.designation AS owner_designation,
                       eb.full_name AS entered_by_name, eb.designation AS entered_by_designation,
                       pr.full_name AS peer_reviewer_name, pr.designation AS peer_reviewer_designation,
                       at.name AS activity_type_name, ay.name AS academic_year_name
                FROM activities a
                JOIN users u ON u.id = a.user_id
                LEFT JOIN users eb ON eb.id = a.entered_by_user_id
                LEFT JOIN users pr ON pr.id = a.peer_reviewer_id
                JOIN activity_types at ON at.id = a.activity_type_id
                JOIN academic_years ay ON ay.id = a.academic_year_id
                WHERE {$whereClause}
                ORDER BY a.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => (int)ceil($total / $perPage)];
    }

    /**
     * Prevent a second active Appendix F peer review for the same subject in the
     * same academic year.
     */
    public function findActivePeerReview(int $subjectUserId, int $academicYearId): ?array
    {
        $stmt = $this->db()->prepare(
            'SELECT * FROM activities
             WHERE activity_type_id = 11
               AND user_id = :user_id
               AND academic_year_id = :academic_year_id
               AND status IN (\'draft\', \'submitted\', \'hod_approved\', \'admin_approved\')
             ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute(['user_id' => $subjectUserId, 'academic_year_id' => $academicYearId]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Confidential Appendix F counters for the Chairperson dashboard.
     */
    public function peerReviewStatsForDepartment(int $departmentId): array
    {
        $stmt = $this->db()->prepare(
            'SELECT status, COUNT(*) AS total
             FROM activities
             WHERE activity_type_id = 11 AND department_id = :department_id
             GROUP BY status'
        );
        $stmt->execute(['department_id' => $departmentId]);

        $counts = [
            'draft' => 0,
            'submitted' => 0,
            'hod_approved' => 0,
            'admin_approved' => 0,
            'rejected' => 0,
            'total' => 0,
        ];
        foreach ($stmt->fetchAll() as $row) {
            $status = (string)($row['status'] ?? '');
            $total = (int)($row['total'] ?? 0);
            if (array_key_exists($status, $counts)) {
                $counts[$status] = $total;
            }
            $counts['total'] += $total;
        }

        return $counts;
    }

    /**
     * Latest confidential Appendix F records for the Chairperson dashboard.
     */
    public function recentPeerReviewsForDepartment(int $departmentId, int $limit = 5): array
    {
        $limit = max(1, min(20, $limit));
        $sql = "SELECT a.id, a.status, a.title, a.created_at, a.updated_at,
                       owner.full_name AS subject_name,
                       owner.designation AS subject_designation,
                       reviewer.full_name AS reviewer_name,
                       reviewer.designation AS reviewer_designation
                FROM activities a
                JOIN users owner ON owner.id = a.user_id
                LEFT JOIN users reviewer ON reviewer.id = a.peer_reviewer_id
                WHERE a.activity_type_id = 11 AND a.department_id = :department_id
                ORDER BY a.updated_at DESC, a.id DESC
                LIMIT {$limit}";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['department_id' => $departmentId]);

        return $stmt->fetchAll();
    }

    public function paginatedForRoleAndType(string $roleName, int $departmentId, int $activityTypeId, string $search = '', string $status = '', int $page = 1, int $perPage = 15): array
    {
        $where = ['a.activity_type_id = :activity_type_id'];
        $params = ['activity_type_id' => $activityTypeId];

        $showAll = $status === 'all';
        if ($showAll) {
            $status = '';
        }

        if ($roleName === 'HOD') {
            $where[] = 'a.department_id = :department_id';
            $params['department_id'] = $departmentId;
            if (!$showAll) {
                $where[] = 'a.status = :status';
                $params['status'] = 'submitted';
            }
        } elseif ($roleName === 'Secretary') {
            $where[] = 'a.department_id = :department_id';
            $params['department_id'] = $departmentId;
        } elseif (in_array($roleName, ['Admin', 'Dean'], true)) {
            if (!$showAll) {
                $where[] = 'a.status = :status';
                $params['status'] = 'hod_approved';
            }
        } elseif ($roleName === 'HR') {
            if (!$showAll) {
                $where[] = 'a.status <> :draft_status';
                $params['draft_status'] = 'draft';
            }
        } elseif ($roleName !== 'SuperAdmin') {
            return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'pages' => 0];
        }

        if ($search !== '') {
            $where[] = '(a.title LIKE :search OR a.description LIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($status !== '' && in_array($status, self::STATUSES, true)) {
            $where[] = 'a.status = :status';
            $params['status'] = $status;
        }

        $whereClause = implode(' AND ', $where);
        $offset = max(0, ($page - 1) * $perPage);

        $countStmt = $this->db()->prepare("SELECT COUNT(*) FROM activities a WHERE {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $sql = "SELECT a.*, u.full_name, u.designation AS owner_designation,
                       eb.full_name AS entered_by_name, eb.designation AS entered_by_designation,
                       pr.full_name AS peer_reviewer_name, pr.designation AS peer_reviewer_designation,
                       at.name AS activity_type_name, ay.name AS academic_year_name
                FROM activities a
                JOIN users u ON u.id = a.user_id
                LEFT JOIN users eb ON eb.id = a.entered_by_user_id
                LEFT JOIN users pr ON pr.id = a.peer_reviewer_id
                JOIN activity_types at ON at.id = a.activity_type_id
                JOIN academic_years ay ON ay.id = a.academic_year_id
                WHERE {$whereClause}
                ORDER BY a.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'per_page' => $perPage, 'pages' => (int)ceil($total / $perPage)];
    }

    /**
     * Batch-approve activities from a single status to the next.
     * Returns the list of successfully approved activity ids.
     */
    public function batchApprove(array $activityIds, string $fromStatus, string $toStatus): array
    {
        $approved = [];
        if (empty($activityIds)) {
            return $approved;
        }

        $ids = array_values(array_map('intval', $activityIds));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $sql = "UPDATE activities
                SET status = ?, updated_at = NOW()
                WHERE id IN ({$placeholders}) AND status = ?";
        $stmt = $this->db()->prepare($sql);
        $params = array_merge([$toStatus], $ids, [$fromStatus]);
        if ($stmt->execute($params)) {
            $approved = $ids;
        }

        return $approved;
    }

    public function find(int $id): ?array
    {
        $sql = 'SELECT a.*, at.name AS activity_type_name, ay.name AS academic_year_name,
                       owner.full_name AS owner_name, owner.designation AS owner_designation,
                       entered_by.full_name AS entered_by_name, entered_by.designation AS entered_by_designation,
                       reviewer.full_name AS peer_reviewer_name, d.name AS department_name
                FROM activities a
                JOIN activity_types at ON at.id = a.activity_type_id
                JOIN academic_years ay ON ay.id = a.academic_year_id
                LEFT JOIN users owner ON owner.id = a.user_id
                LEFT JOIN users entered_by ON entered_by.id = a.entered_by_user_id
                LEFT JOIN users reviewer ON reviewer.id = a.peer_reviewer_id
                LEFT JOIN departments d ON d.id = a.department_id
                WHERE a.id = :id LIMIT 1';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['id' => $id]);
        $activity = $stmt->fetch();

        if (!$activity) {
            return null;
        }

        $attachmentsStmt = $this->db()->prepare('SELECT * FROM attachments WHERE activity_id = :activity_id ORDER BY created_at DESC');
        $attachmentsStmt->execute(['activity_id' => $id]);
        $activity['attachments'] = $attachmentsStmt->fetchAll();

        $trailStmt = $this->db()->prepare('SELECT ap.*, u.full_name AS actor_name
                                           FROM approvals ap
                                           JOIN users u ON u.id = ap.actor_user_id
                                           WHERE ap.activity_id = :activity_id
                                           ORDER BY ap.created_at ASC');
        $trailStmt->execute(['activity_id' => $id]);
        $activity['approval_logs'] = $trailStmt->fetchAll();

        return $activity;
    }

    public function create(array $data): int
    {
        $sql = 'INSERT INTO activities (
                    user_id,
                    peer_reviewer_id,
                    entered_by_user_id,
                    department_id,
                    academic_year_id,
                    activity_type_id,
                    title,
                    description,
                    start_date,
                    end_date,
                    location,
                    total_hours,
                    beneficiaries,
                    outcomes,
                    evidence_checklist,
                    status,
                    created_at,
                    updated_at
                )
                VALUES (
                    :user_id,
                    :peer_reviewer_id,
                    :entered_by_user_id,
                    :department_id,
                    :academic_year_id,
                    :activity_type_id,
                    :title,
                    :description,
                    :start_date,
                    :end_date,
                    :location,
                    :total_hours,
                    :beneficiaries,
                    :outcomes,
                    :evidence_checklist,
                    :status,
                    NOW(),
                    NOW()
                )';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'user_id' => $data['user_id'],
            'peer_reviewer_id' => !empty($data['peer_reviewer_id']) ? (int)$data['peer_reviewer_id'] : null,
            'entered_by_user_id' => !empty($data['entered_by_user_id']) ? (int)$data['entered_by_user_id'] : null,
            'department_id' => $data['department_id'],
            'academic_year_id' => $data['academic_year_id'],
            'activity_type_id' => $data['activity_type_id'],
            'title' => $data['title'],
            'description' => $data['description'],
            'start_date' => $data['start_date'] !== '' ? $data['start_date'] : null,
            'end_date' => $data['end_date'] !== '' ? $data['end_date'] : null,
            'location' => $data['location'] !== '' ? $data['location'] : null,
            'total_hours' => $data['total_hours'] !== '' ? $data['total_hours'] : null,
            'beneficiaries' => $data['beneficiaries'] !== '' ? $data['beneficiaries'] : null,
            'outcomes' => $data['outcomes'] !== '' ? $data['outcomes'] : null,
            'evidence_checklist' => $data['evidence_checklist'] !== '' ? $data['evidence_checklist'] : null,
            'status' => 'draft',
        ]);

        return (int)$this->db()->lastInsertId();
    }

    public function addAttachment(int $activityId, string $name, string $path, string $mimeType, int $size): void
    {
        $sql = 'INSERT INTO attachments (activity_id, file_name, file_path, mime_type, size_bytes, created_at)
                VALUES (:activity_id, :file_name, :file_path, :mime_type, :size_bytes, NOW())';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'activity_id' => $activityId,
            'file_name' => $name,
            'file_path' => $path,
            'mime_type' => $mimeType,
            'size_bytes' => $size,
        ]);
    }

    public function updateStatus(int $activityId, string $status): void
    {
        $stmt = $this->db()->prepare('UPDATE activities SET status = :status, updated_at = NOW() WHERE id = :id');
        $stmt->execute([
            'status' => $status,
            'id' => $activityId,
        ]);
    }

    public function transition(int $activityId, string $fromStatus, string $toStatus): bool
    {
        $stmt = $this->db()->prepare('UPDATE activities SET status = :to_status, updated_at = NOW() WHERE id = :id AND status = :from_status');
        $stmt->execute([
            'to_status' => $toStatus,
            'from_status' => $fromStatus,
            'id' => $activityId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function addApprovalLog(int $activityId, int $actorId, string $action, ?string $remarks = null): void
    {
        $sql = 'INSERT INTO approvals (activity_id, actor_user_id, action, remarks, created_at)
                VALUES (:activity_id, :actor_user_id, :action, :remarks, NOW())';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'activity_id' => $activityId,
            'actor_user_id' => $actorId,
            'action' => $action,
            'remarks' => $remarks,
        ]);
    }

    public function hasRequiredTechnicalFields(int $activityId): bool
    {
        $stmt = $this->db()->prepare('SELECT activity_type_id, description, start_date, end_date, location, total_hours, beneficiaries, outcomes
                                      FROM activities
                                      WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $activityId]);
        $row = $stmt->fetch();

        if (!$row) {
            return false;
        }

        // Appendix F is a confidential rating form, not an activity record with
        // dates, venue and beneficiary fields. Its completeness is validated by
        // the peer assessment ratings instead.
        if ((int)$row['activity_type_id'] === 11) {
            return true;
        }

        // Appendix A (student teaching evaluation) is compiled from LOGSIS by the
        // Secretariat. It is complete once both semester ratings are captured.
        if ((int)$row['activity_type_id'] === 6) {
            $description = (string)($row['description'] ?? '');
            $hasFall = preg_match('/^\s*Fall Rating\s*:\s*\S+/m', $description) === 1;
            $hasSpring = preg_match('/^\s*Spring Rating\s*:\s*\S+/m', $description) === 1;
            return $hasFall && $hasSpring;
        }

        $required = ['start_date', 'end_date', 'location', 'total_hours', 'beneficiaries', 'outcomes'];
        foreach ($required as $field) {
            $value = trim((string)($row[$field] ?? ''));
            if ($value === '') {
                return false;
            }
        }

        return true;
    }

    public function statusCountsForUser(int $userId): array
    {
        // Faculty see their own normal submissions plus Appendix F reviews
        // assigned to them as reviewer. Reviews about the faculty member
        // themselves are never counted.
        return $this->statusCounts(
            '((user_id = :user_id AND activity_type_id NOT IN (6, 11)) OR (activity_type_id = 11 AND peer_reviewer_id = :reviewer_id))',
            ['user_id' => $userId, 'reviewer_id' => $userId]
        );
    }

    public function statusCountsForDepartment(int $departmentId): array
    {
        return $this->statusCounts('department_id = :department_id', ['department_id' => $departmentId]);
    }

    public function statusCountsGlobal(): array
    {
        return $this->statusCounts('1 = 1', []);
    }

    /**
     * One row per active faculty member in the department with their latest
     * Appendix A record (compiled by the Secretariat). Used by the Secretary
     * dashboard so each faculty is handled separately.
     */
    public function appendixAByFaculty(int $departmentId, int $academicYearId = 0): array
    {
        $sql = 'SELECT u.id AS faculty_id, u.full_name, u.designation,
                       a.id AS activity_id, a.status, a.updated_at,
                       eb.full_name AS entered_by_name
                FROM users u
                JOIN roles r ON r.id = u.role_id
                LEFT JOIN activities a ON a.id = (
                    SELECT a2.id FROM activities a2
                    WHERE a2.user_id = u.id AND a2.activity_type_id = 6
                      AND (:year_filter_a = 0 OR a2.academic_year_id = :year_filter_b)
                    ORDER BY a2.created_at DESC LIMIT 1
                )
                LEFT JOIN users eb ON eb.id = a.entered_by_user_id
                WHERE r.name = :role_name AND u.department_id = :department_id AND u.is_active = 1
                ORDER BY u.full_name';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'year_filter_a' => $academicYearId,
            'year_filter_b' => $academicYearId,
            'role_name' => 'Faculty',
            'department_id' => $departmentId,
        ]);

        return $stmt->fetchAll();
    }

    public function statusCountsForDean(): array
    {
        // Dean sees counts of hod_approved (their pending queue) + admin_approved (completed)
        return $this->statusCounts('1 = 1', []);
    }

    public function statusCountsForRole(string $roleName, int $userId, int $departmentId): array
    {
        if ($roleName === 'Faculty') {
            return $this->statusCountsForUser($userId);
        }

        if ($roleName === 'HOD') {
            return $this->statusCountsForDepartment($departmentId);
        }

        if ($roleName === 'Secretary') {
            return $this->statusCounts(
                'department_id = :department_id AND activity_type_id = 6',
                ['department_id' => $departmentId]
            );
        }

        return $this->statusCountsGlobal();
    }

    public function moduleStatsForRole(string $roleName, int $userId, int $departmentId): array
    {
        if ($roleName === 'Faculty') {
            // Confidential Appendix F records are attributed to the subject faculty
            // member but belong to the assigned reviewer for listing purposes.
            // Appendix A is compiled by the Secretariat and is hidden from faculty.
            $where = '((a.user_id = :user_id AND a.activity_type_id NOT IN (6, 11)) OR (a.activity_type_id = 11 AND a.peer_reviewer_id = :reviewer_id))';
            $params = ['user_id' => $userId, 'reviewer_id' => $userId];
        } elseif ($roleName === 'Secretary') {
            $where = 'a.department_id = :department_id AND a.activity_type_id = 6';
            $params = ['department_id' => $departmentId];
        } elseif ($roleName === 'HOD') {
            $where = 'a.department_id = :department_id';
            $params = ['department_id' => $departmentId];
        } else {
            $where = '1 = 1';
            $params = [];
        }

        $sql = 'SELECT a.activity_type_id,
                       a.status,
                       COUNT(*) AS total
                FROM activities a
                WHERE ' . $where . '
                GROUP BY a.activity_type_id, a.status';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        $stats = [];
        foreach ($stmt->fetchAll() as $row) {
            $typeId = (int)$row['activity_type_id'];
            if (!isset($stats[$typeId])) {
                $stats[$typeId] = ['draft' => 0, 'pending' => 0, 'approved' => 0, 'total' => 0];
            }
            $count = (int)$row['total'];
            $stats[$typeId]['total'] += $count;
            if ($row['status'] === 'draft') {
                $stats[$typeId]['draft'] += $count;
            } elseif ($row['status'] === 'admin_approved') {
                $stats[$typeId]['approved'] += $count;
            } else {
                $stats[$typeId]['pending'] += $count;
            }
        }

        return $stats;
    }

    /**
     * Earned points per appendix module for a user, based on approved/active submissions.
     * Points are read from the score field embedded in the technical form block.
     */
    public function appendixPointsByType(int $userId): array
    {
        // Appendix B carries no score (it is reported data), so only the two
        // scored appendices that use a stored total are summed here.
        $sql = 'SELECT a.activity_type_id, a.description
                FROM activities a
                WHERE a.user_id = :user_id
                  AND a.activity_type_id IN (8, 9)
                  AND a.status IN (\'submitted\', \'hod_approved\', \'admin_approved\')';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['user_id' => $userId]);

        $points = [8 => 0.0, 9 => 0.0];
        $fields = [8 => 'Grand Total', 9 => 'Final Rating'];

        foreach ($stmt->fetchAll() as $row) {
            $typeId = (int)$row['activity_type_id'];
            $description = (string)($row['description'] ?? '');
            if (preg_match('/\[TECHNICAL_FORM\](.*?)\[\/TECHNICAL_FORM\]/s', $description, $matches)) {
                foreach (explode("\n", $matches[1]) as $line) {
                    if (preg_match('/^\s*' . preg_quote($fields[$typeId], '/') . '\s*:\s*(.+?)\s*$/', $line, $m)) {
                        $val = (float)trim($m[1]);
                        $points[$typeId] += $val;
                        break;
                    }
                }
            }
        }

        return $points;
    }

    public function approvedByTypeForUser(int $userId): array
    {
        $sql = 'SELECT at.id AS type_id, at.name AS label, COUNT(a.id) AS total
                FROM activities a
                JOIN activity_types at ON at.id = a.activity_type_id
                WHERE a.user_id = :user_id AND a.status = :status AND a.activity_type_id NOT IN (6, 11)
                GROUP BY at.id, at.name
                ORDER BY total DESC, at.name';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'user_id' => $userId,
            'status' => 'admin_approved',
        ]);

        return $stmt->fetchAll();
    }

    public function approvedByTypeForDepartment(int $departmentId, ?int $activityTypeId = null): array
    {
        $sql = 'SELECT at.id AS type_id, at.name AS label, COUNT(a.id) AS total
                FROM activities a
                JOIN activity_types at ON at.id = a.activity_type_id
                WHERE a.department_id = :department_id AND a.status = :status';
        $params = [
            'department_id' => $departmentId,
            'status' => 'admin_approved',
        ];
        if ($activityTypeId !== null && $activityTypeId > 0) {
            $sql .= ' AND a.activity_type_id = :activity_type_id';
            $params['activity_type_id'] = $activityTypeId;
        }
        $sql .= ' GROUP BY at.id, at.name
                ORDER BY total DESC, at.name';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public function approvedByTypeGlobal(): array
    {
        $sql = 'SELECT at.id AS type_id, at.name AS label, COUNT(a.id) AS total
                FROM activities a
                JOIN activity_types at ON at.id = a.activity_type_id
                WHERE a.status = :status
                GROUP BY at.id, at.name
                ORDER BY total DESC, at.name';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['status' => 'admin_approved']);

        return $stmt->fetchAll();
    }

    public function approvedByDepartmentGlobal(): array
    {
        $sql = 'SELECT d.name AS label, COUNT(a.id) AS total
                FROM activities a
                JOIN departments d ON d.id = a.department_id
                WHERE a.status = :status
                GROUP BY d.id, d.name
                ORDER BY total DESC, d.name';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute(['status' => 'admin_approved']);

        return $stmt->fetchAll();
    }

    public function pendingForHod(int $departmentId, int $limit = 5): array
    {
        $sql = 'SELECT a.id, a.title, a.created_at, a.activity_type_id,
                       u.full_name AS faculty_name,
                       at.name AS activity_type_name,
                       TIMESTAMPDIFF(HOUR, a.created_at, NOW()) AS hours_pending
                FROM activities a
                JOIN users u ON u.id = a.user_id
                JOIN activity_types at ON at.id = a.activity_type_id
                WHERE a.department_id = :department_id AND a.status = :status
                ORDER BY a.created_at ASC
                LIMIT :lim';
        $stmt = $this->db()->prepare($sql);
        $stmt->bindValue('department_id', $departmentId, \PDO::PARAM_INT);
        $stmt->bindValue('status', 'submitted', \PDO::PARAM_STR);
        $stmt->bindValue('lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function facultyBreakdownForDepartment(int $departmentId): array
    {
        $sql = 'SELECT u.id AS user_id,
                       u.full_name AS faculty_name,
                       SUM(CASE WHEN a.status = :draft THEN 1 ELSE 0 END) AS drafts,
                       SUM(CASE WHEN a.status = :submitted THEN 1 ELSE 0 END) AS submitted,
                       SUM(CASE WHEN a.status = :hod_approved THEN 1 ELSE 0 END) AS hod_approved,
                       SUM(CASE WHEN a.status = :admin_approved THEN 1 ELSE 0 END) AS approved,
                       SUM(CASE WHEN a.status = :rejected THEN 1 ELSE 0 END) AS rejected,
                       COUNT(a.id) AS total
                FROM activities a
                JOIN users u ON u.id = a.user_id
                WHERE a.department_id = :department_id
                GROUP BY u.id, u.full_name
                ORDER BY total DESC, u.full_name';
        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'department_id' => $departmentId,
            'draft' => 'draft',
            'submitted' => 'submitted',
            'hod_approved' => 'hod_approved',
            'admin_approved' => 'admin_approved',
            'rejected' => 'rejected',
        ]);

        return $stmt->fetchAll();
    }

    public function pendingForEscalation(string $status, int $minHours): array
    {
        $sql = 'SELECT a.id,
                       a.title,
                       a.department_id,
                       a.status,
                       u.full_name AS faculty_name,
                       TIMESTAMPDIFF(HOUR, COALESCE(a.updated_at, a.created_at), NOW()) AS hours_pending
                FROM activities a
                JOIN users u ON u.id = a.user_id
                WHERE a.status = :status
                  AND TIMESTAMPDIFF(HOUR, COALESCE(a.updated_at, a.created_at), NOW()) >= :min_hours
                ORDER BY hours_pending DESC';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute([
            'status' => $status,
            'min_hours' => $minHours,
        ]);

        return $stmt->fetchAll();
    }

    public function stalenessForRole(string $roleName, int $userId, int $departmentId, string $status, int $warningHours = 36, int $overdueHours = 72): array
    {
        $conditions = ['a.status = :status'];
        $params = ['status' => $status];

        if ($roleName === 'HOD') {
            $conditions[] = 'a.department_id = :department_id';
            $params['department_id'] = $departmentId;
        } elseif ($roleName === 'Secretary') {
            $conditions[] = 'a.department_id = :department_id';
            $conditions[] = 'a.activity_type_id = 6';
            $params['department_id'] = $departmentId;
        } elseif ($roleName === 'Faculty') {
            $conditions[] = 'a.user_id = :user_id';
            $conditions[] = 'a.activity_type_id NOT IN (6, 11)';
            $params['user_id'] = $userId;
        }

        $where = implode(' AND ', $conditions);

        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN TIMESTAMPDIFF(HOUR, COALESCE(a.updated_at, a.created_at), NOW()) >= :overdue_hours THEN 1 ELSE 0 END) AS overdue,
                    SUM(CASE WHEN TIMESTAMPDIFF(HOUR, COALESCE(a.updated_at, a.created_at), NOW()) >= :warning_hours THEN 1 ELSE 0 END) AS warning
                FROM activities a
                WHERE {$where}";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params + [
            'overdue_hours' => $overdueHours,
            'warning_hours' => $warningHours,
        ]);

        $row = $stmt->fetch();
        return [
            'total' => (int)($row['total'] ?? 0),
            'overdue' => (int)($row['overdue'] ?? 0),
            'warning' => (int)($row['warning'] ?? 0),
            'on_track' => max(0, (int)($row['total'] ?? 0) - (int)($row['warning'] ?? 0)),
        ];
    }

    public function trendByMonth(string $roleName, int $userId, int $departmentId, int $months = 6): array
    {
        $conditions = [];
        $params = [];

        if ($roleName === 'Faculty') {
            $conditions[] = '((a.user_id = :user_id AND a.activity_type_id NOT IN (6, 11)) OR (a.activity_type_id = 11 AND a.peer_reviewer_id = :reviewer_id))';
            $params['user_id'] = $userId;
            $params['reviewer_id'] = $userId;
        } elseif ($roleName === 'HOD') {
            $conditions[] = 'a.department_id = :department_id';
            $params['department_id'] = $departmentId;
        } elseif ($roleName === 'Secretary') {
            $conditions[] = 'a.department_id = :department_id';
            $conditions[] = 'a.activity_type_id = 6';
            $params['department_id'] = $departmentId;
        }

        $conditions[] = 'a.created_at >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)';
        $params['months'] = $months;

        $where = implode(' AND ', $conditions);

        $sql = "SELECT DATE_FORMAT(a.created_at, '%b') AS month_label,
                       DATE_FORMAT(a.created_at, '%Y-%m') AS month_key,
                       COUNT(*) AS total,
                       SUM(CASE WHEN a.status = 'admin_approved' THEN 1 ELSE 0 END) AS approved
                FROM activities a
                WHERE {$where}
                GROUP BY month_key, month_label
                ORDER BY month_key ASC";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $labels = [];
        $totals = [];
        $approved = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $key = date('Y-m', strtotime("-{$i} months"));
            $found = null;
            foreach ($rows as $row) {
                if ($row['month_key'] === $key) {
                    $found = $row;
                    break;
                }
            }
            $labels[] = $found ? date('M', strtotime($found['month_key'] . '-01')) : date('M', strtotime($key . '-01'));
            $totals[] = $found ? (int)$found['total'] : 0;
            $approved[] = $found ? (int)$found['approved'] : 0;
        }

        return ['labels' => $labels, 'totals' => $totals, 'approved' => $approved];
    }

    public function drillForRole(string $roleName, int $userId, int $departmentId, ?string $status, ?int $typeId, ?string $fromDate = null, ?string $toDate = null, bool $allStatuses = false): array
    {
        $conditions = [];
        $params = [];

        if ($roleName === 'Faculty') {
            $conditions[] = 'a.user_id = :user_id';
            $conditions[] = 'a.activity_type_id NOT IN (6, 11)';
            $params['user_id'] = $userId;
        } elseif ($roleName === 'Secretary') {
            $conditions[] = 'a.department_id = :department_id';
            $conditions[] = 'a.activity_type_id = 6';
            $params['department_id'] = $departmentId;
        } elseif ($roleName === 'HOD') {
            $conditions[] = 'a.department_id = :department_id';
            $params['department_id'] = $departmentId;
            // HOD default: only submitted (their queue) unless a specific status is requested
            if ($status === null && !$allStatuses) {
                $status = 'submitted';
            }
        } elseif ($roleName === 'Dean') {
            // Dean default: only hod_approved (their queue) unless a specific status is requested
            if ($status === null && !$allStatuses) {
                $status = 'hod_approved';
            }
        }
        // Admin/SuperAdmin see all with whatever status filter is passed

        if ($fromDate !== null && $fromDate !== '') {
            $conditions[] = 'a.created_at >= :from_date';
            $params['from_date'] = $fromDate . ' 00:00:00';
        }

        if ($toDate !== null && $toDate !== '') {
            $conditions[] = 'a.created_at <= :to_date';
            $params['to_date'] = $toDate . ' 23:59:59';
        }

        if ($status !== null && $status !== '') {
            $conditions[] = 'a.status = :status';
            $params['status'] = $status;
        }

        if ($typeId !== null && $typeId > 0) {
            $conditions[] = 'a.activity_type_id = :type_id';
            $params['type_id'] = $typeId;
        }

        $where = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

        $sql = "SELECT a.id, a.title, a.status, a.start_date, a.end_date,
                       u.full_name AS submitted_by,
                       at.name AS activity_type_name,
                       ay.name AS academic_year_name,
                       a.created_at
                FROM activities a
                JOIN users u ON u.id = a.user_id
                JOIN activity_types at ON at.id = a.activity_type_id
                JOIN academic_years ay ON ay.id = a.academic_year_id
                {$where}
                ORDER BY a.created_at DESC
                LIMIT 200";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function activityTypesForRole(string $roleName, int $userId, int $departmentId): array
    {
        $conditions = [];
        $params = [];

        if ($roleName === 'Faculty') {
            $conditions[] = 'a.user_id = :user_id';
            $conditions[] = 'a.activity_type_id NOT IN (6, 11)';
            $params['user_id'] = $userId;
        } elseif ($roleName === 'Secretary') {
            $conditions[] = 'a.department_id = :department_id';
            $conditions[] = 'a.activity_type_id = 6';
            $params['department_id'] = $departmentId;
        } elseif ($roleName === 'HOD') {
            $conditions[] = 'a.department_id = :department_id';
            $params['department_id'] = $departmentId;
        }

        $where = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

        $sql = "SELECT DISTINCT at.id, at.name
                FROM activities a
                JOIN activity_types at ON at.id = a.activity_type_id
                {$where}
                ORDER BY at.name";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function statusCounts(string $whereClause, array $params): array
    {
        $sql = "SELECT status, COUNT(*) AS total
                FROM activities
                WHERE {$whereClause}
                GROUP BY status";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $counts = array_fill_keys(self::STATUSES, 0);
        foreach ($rows as $row) {
            $status = (string)($row['status'] ?? '');
            if (array_key_exists($status, $counts)) {
                $counts[$status] = (int)$row['total'];
            }
        }

        return $counts;
    }

    public function update(int $id, array $data): bool
    {
        $sql = 'UPDATE activities SET
                    title = :title,
                    description = :description,
                    start_date = :start_date,
                    end_date = :end_date,
                    location = :location,
                    total_hours = :total_hours,
                    beneficiaries = :beneficiaries,
                    outcomes = :outcomes,
                    evidence_checklist = :evidence_checklist,
                    updated_at = NOW()
                WHERE id = :id';
        $stmt = $this->db()->prepare($sql);
        return $stmt->execute([
            'id' => $id,
            'title' => $data['title'],
            'description' => $data['description'],
            'start_date' => $data['start_date'] !== '' ? $data['start_date'] : null,
            'end_date' => $data['end_date'] !== '' ? $data['end_date'] : null,
            'location' => $data['location'] !== '' ? $data['location'] : null,
            'total_hours' => $data['total_hours'] !== '' ? $data['total_hours'] : null,
            'beneficiaries' => $data['beneficiaries'] !== '' ? $data['beneficiaries'] : null,
            'outcomes' => $data['outcomes'] !== '' ? $data['outcomes'] : null,
            'evidence_checklist' => $data['evidence_checklist'] !== '' ? $data['evidence_checklist'] : null,
        ]);
    }

    public function delete(int $id): bool
    {
        $this->db()->prepare('DELETE FROM attachments WHERE activity_id = :id')->execute(['id' => $id]);
        $this->db()->prepare('DELETE FROM approvals WHERE activity_id = :id')->execute(['id' => $id]);
        $this->db()->prepare('DELETE FROM activities WHERE id = :id')->execute(['id' => $id]);
        return true;
    }
}
