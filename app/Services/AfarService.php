<?php

namespace App\Services;

use App\Models\AfarEntry;
use App\Models\User;

/**
 * Derives the AFAR form page and the AFAR Summary Sheet straight from the
 * appendix submissions. Nothing here ever re-writes a submitted score: every
 * number is read from the appendix records and combined with the weights
 * printed on the university's AFAR Word form.
 *
 * SECTION I  = A x 20% + Chair(T&L) x 25% + Chair(Allied) x 20%
 *             + Appendix G x 25% + Appendix E x 5% + Appendix F x 5%,
 *             normalised over the components that actually exist (so a missing
 *             Appendix A divides by 0.80 — the "# Adjusted score" footnote).
 * SECTION II = per-group caps (G1 5, G2 3, G3 2, G4 1), then a combined cap of
 *             3 over G2 + G3 + G4, then an overall cap of 5.
 * SECTION III= min(University services, 4) + min(Community services, 4), capped 5.
 * AFAR SCORE = 40/50/10 over I/II/III for FP, AS and AP,
 *             60/20/20 for LT and IS (instructor / lecturer weight).
 */
class AfarService
{
    public const TYPE_A = 6;
    public const TYPE_C = 8;
    public const TYPE_D = 9;
    public const TYPE_E = 10;
    public const TYPE_F = 11;
    public const TYPE_G = 12;

    /**
     * A score only counts once the Chairperson has verified it (hod_approved)
     * or the Admin/Dean has given final approval. Draft, submitted and
     * revision-requested records are still reported with their status so the
     * form can say why a component is empty.
     */
    public const SCORING_STATUSES = ['hod_approved', 'admin_approved'];

    public const RANK_LABELS = [
        'FP' => 'Full Professor',
        'AS' => 'Associate Professor',
        'AP' => 'Assistant Professor',
        'LT' => 'Lecturer',
        'IS' => 'Instructor',
    ];

    /** Designations that carry the instructor/lecturer weighting. */
    private const IS_WEIGHT_RANKS = ['LT', 'IS'];

    private const SECTION_I = [
        ['key' => 'A', 'label' => 'Evaluation of Teaching by Students (Appendix A)', 'weight' => 0.20, 'done_by' => 'Faculty'],
        ['key' => 'chair_teaching_rating', 'label' => 'Evaluation by College Administration (Teaching &amp; Learning)', 'weight' => 0.25, 'done_by' => 'Chairperson'],
        ['key' => 'chair_allied_rating', 'label' => 'Evaluation by College Administration (Allied Activities)', 'weight' => 0.20, 'done_by' => 'Chairperson'],
        ['key' => 'G', 'label' => 'Professional Development for Teaching &amp; Learning (Appendix G)', 'weight' => 0.25, 'done_by' => 'Faculty'],
        ['key' => 'E', 'label' => 'Self-Evaluation (Appendix E)', 'weight' => 0.05, 'done_by' => 'Faculty'],
        ['key' => 'F', 'label' => 'Peer Review (Appendix F)', 'weight' => 0.05, 'done_by' => 'Chairperson'],
    ];

    /** Scores that must exist before a faculty member's AFAR row is "complete". */
    public const REQUIRED_TYPES = [self::TYPE_A, self::TYPE_C, self::TYPE_D, self::TYPE_E, self::TYPE_F, self::TYPE_G];

    public function compute(int $userId, int $academicYearId, bool $withPreviousYear = true): array
    {
        $appendices = $this->appendixState($userId, $academicYearId);
        $entry = (new AfarEntry())->find($userId, $academicYearId);
        $user = (new User())->findById($userId);

        $section1 = $this->sectionOne($appendices, $entry);
        $section2 = $this->sectionTwo($appendices);
        $section3 = $this->sectionThree($appendices);

        $rank = $this->effectiveRank($entry, $user);
        $weights = $this->weightsFor($rank);

        $afar = min(5.0, $weights[0] * $section1['value']
            + $weights[1] * $section2['value']
            + $weights[2] * $section3['value']);
        $afar = round($afar, 2);

        $readyCount = 0;
        foreach (self::REQUIRED_TYPES as $typeId) {
            if (!empty($appendices[$typeId]['scoring'])) {
                $readyCount++;
            }
        }

        $completed = $readyCount === count(self::REQUIRED_TYPES)
            && $entry !== null
            && $entry['chair_teaching_rating'] !== null
            && $entry['chair_allied_rating'] !== null;

        $lastYear = null;
        if ($entry !== null && $entry['last_year_afar'] !== null) {
            $lastYear = (float)$entry['last_year_afar'];
        } elseif ($withPreviousYear) {
            $previousYearId = $this->previousYearId($academicYearId);
            if ($previousYearId > 0) {
                $previous = $this->compute($userId, $previousYearId, false);
                if ($previous['ready_count'] > 0) {
                    $lastYear = $previous['afar_score'];
                }
            }
        }

        return [
            'user' => $user,
            'entry' => $entry,
            'appendices' => $appendices,
            'section1' => $section1,
            'section2' => $section2,
            'section3' => $section3,
            'afar_score' => $afar,
            'rank' => $rank,
            'rank_label' => $rank !== null ? (self::RANK_LABELS[$rank] ?? $rank) : (string)($user['designation'] ?? ''),
            'weights' => $weights,
            'last_year_afar' => $lastYear,
            'ready_count' => $readyCount,
            'required_count' => count(self::REQUIRED_TYPES),
            'completed' => $completed,
        ];
    }

    /**
     * The six appendix records the AFAR reads, keyed by appendix letter.
     * 'scoring' is the record that actually feeds the maths; 'latest' is the
     * most recent record of any status so the page can show why a component
     * is still empty.
     */
    public function appendixState(int $userId, int $academicYearId): array
    {
        $map = [
            self::TYPE_A => 'A',
            self::TYPE_C => 'C',
            self::TYPE_D => 'D',
            self::TYPE_E => 'E',
            self::TYPE_F => 'F',
            self::TYPE_G => 'G',
        ];

        $stmt = $this->db()->prepare(
            'SELECT a.id, a.activity_type_id, a.status, a.description, a.updated_at, a.created_at
             FROM activities a
             WHERE a.user_id = :user_id
               AND a.academic_year_id = :year_id
               AND a.activity_type_id IN (' . implode(',', array_map('intval', array_keys($map))) . ')
             ORDER BY a.created_at DESC, a.id DESC'
        );
        $stmt->execute(['user_id' => $userId, 'year_id' => $academicYearId]);

        $state = [];
        foreach ($map as $typeId => $letter) {
            $state[$typeId] = ['letter' => $letter, 'label' => $this->labelFor($typeId), 'latest' => null, 'scoring' => null, 'details' => []];
        }

        foreach ($stmt->fetchAll() as $row) {
            $typeId = (int)$row['activity_type_id'];
            if (empty($state[$typeId]['latest'])) {
                $state[$typeId]['latest'] = $row;
            }
            if ($state[$typeId]['scoring'] === null && in_array($row['status'], self::SCORING_STATUSES, true)) {
                $state[$typeId]['scoring'] = $row;
                $state[$typeId]['details'] = $this->parseDetails((string)$row['description']);
            }
        }

        return $state;
    }

    private function sectionOne(array $appendices, ?array $entry): array
    {
        $values = [
            'A' => $this->numeric($appendices[self::TYPE_A]['details']['Average Rating'] ?? null),
            'chair_teaching_rating' => $entry !== null && $entry['chair_teaching_rating'] !== null
                ? (float)$entry['chair_teaching_rating'] : null,
            'chair_allied_rating' => $entry !== null && $entry['chair_allied_rating'] !== null
                ? (float)$entry['chair_allied_rating'] : null,
            'G' => $this->numeric($appendices[self::TYPE_G]['details']['Final Score'] ?? null),
            'E' => $this->numeric($appendices[self::TYPE_E]['details']['Mean Rating'] ?? null),
            'F' => $this->numeric($appendices[self::TYPE_F]['details']['Peer Mean Rating']
                ?? $appendices[self::TYPE_F]['details']['Mean Rating'] ?? null),
        ];

        $weighted = 0.0;
        $weightSum = 0.0;
        $missing = [];
        $rows = [];

        foreach (self::SECTION_I as $component) {
            $value = $values[$component['key']];
            $present = $value !== null;
            if ($present) {
                $weighted += $component['weight'] * $value;
                $weightSum += $component['weight'];
            } else {
                $missing[] = $component['label'];
            }
            $rows[] = [
                'key' => $component['key'],
                'label' => $component['label'],
                'weight' => $component['weight'],
                'done_by' => $component['done_by'],
                'value' => $value,
                'weighted' => $present ? $component['weight'] * $value : null,
                'present' => $present,
            ];
        }

        // The Word form divides by 0.80 when Appendix A is absent ("Actual score
        // x 100% / 80%"). Generalising that to "divide by the weights present"
        // reproduces 3.98 -> 4.97 exactly and still behaves when more than one
        // component is outstanding.
        $value = $weightSum > 0 ? $this->trunc2($weighted / $weightSum) : 0.0;

        return [
            'rows' => $rows,
            'weighted_sum' => round($weighted, 4),
            'weight_sum' => round($weightSum, 4),
            'value' => $value,
            'adjusted' => $weightSum > 0 && $weightSum < 0.9999,
            'missing' => $missing,
            'complete' => $missing === [],
        ];
    }

    private function sectionTwo(array $appendices): array
    {
        $details = $appendices[self::TYPE_C]['details'];

        $g1Mr = $this->entrySum($details['Group 1A Entries'] ?? null);
        $g1Ap = $this->entrySum($details['Group 1B Entries'] ?? null);
        if ($g1Mr === 0.0 && $g1Ap === 0.0) {
            $g1Total = $this->numeric($details['G1 Total'] ?? null);
            if ($g1Total !== null) {
                $g1Mr = $g1Total;
            }
        }

        $g2 = $this->numeric($details['G2 Total'] ?? null) ?? 0.0;
        $g3 = $this->numeric($details['G3 Total'] ?? null) ?? 0.0;
        $g4 = $this->numeric($details['G4 Total'] ?? null) ?? 0.0;

        $g1 = round($g1Mr + $g1Ap, 2);
        $raw = round($g1 + $g2 + $g3 + $g4, 2);

        // Per-group caps first (Group 1 -> 5, Group 2 -> 3, Group 3 -> 2,
        // Group 4 -> 1), then the combined cap of 3 over Groups 2 + 3 + 4,
        // then the overall cap of 5 — exactly the Section II table in the
        // university's Word form.
        $modified1 = min($g1, 5);
        $modified2 = min($g2, 3);
        $modified3 = min($g3, 2);
        $modified4 = min($g4, 1);
        $groups234 = min($modified2 + $modified3 + $modified4, 3);
        $value = min($modified1 + $groups234, 5.0);

        return [
            'g1_mr' => $g1Mr,
            'g1_ap' => $g1Ap,
            'g2' => $g2,
            'g3' => $g3,
            'g4' => $g4,
            'g1' => $g1,
            'caps' => [
                'g1' => $modified1,
                'g2' => $modified2,
                'g3' => $modified3,
                'g4' => $modified4,
                'groups234' => $groups234,
            ],
            'raw_total' => $raw,
            'value' => round($value, 2),
            'has_data' => $appendices[self::TYPE_C]['scoring'] !== null,
        ];
    }

    private function sectionThree(array $appendices): array
    {
        $details = $appendices[self::TYPE_D]['details'];

        $university = $this->numeric($details['University Services Total'] ?? null);
        $community = $this->numeric($details['Community Services Total'] ?? null);

        if ($university === null && $community === null) {
            $final = $this->numeric($details['Final Rating'] ?? null);
            return [
                'university' => null,
                'community' => null,
                'raw_total' => $final !== null ? round($final, 2) : 0.0,
                'value' => $final !== null ? round($final, 2) : 0.0,
                'has_data' => $appendices[self::TYPE_D]['scoring'] !== null,
            ];
        }

        $university ??= 0.0;
        $community ??= 0.0;

        return [
            'university' => $university,
            'community' => $community,
            'raw_total' => round($university + $community, 2),
            'value' => round(min(min($university, 4) + min($community, 4), 5.0), 2),
            'has_data' => $appendices[self::TYPE_D]['scoring'] !== null,
        ];
    }

    /**
     * Summary-sheet rows for an academic year, grouped by department. HODivs
     * only ever receive their own department; Dean/Admin/HR receive every
     * department so they can print one combined sheet.
     */
    public function summaryRows(int $academicYearId, ?int $departmentId = null): array
    {
        $entries = (new AfarEntry())->allForYear($academicYearId, $departmentId);

        $sql = 'SELECT u.id, u.full_name, u.designation, u.department_id, d.name AS department_name
                FROM users u
                JOIN roles r ON r.id = u.role_id
                JOIN departments d ON d.id = u.department_id
                WHERE r.name = :role_name AND u.is_active = 1';
        $params = ['role_name' => 'Faculty'];
        if ($departmentId !== null && $departmentId > 0) {
            $sql .= ' AND u.department_id = :department_id';
            $params['department_id'] = $departmentId;
        }
        $sql .= ' ORDER BY d.name, u.full_name';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $faculty = $stmt->fetchAll();

        $groups = [];
        foreach ($faculty as $member) {
            $userId = (int)$member['id'];
            $entry = $entries[$userId] ?? null;
            $computed = $this->compute($userId, $academicYearId);

            $rank = $entry['academic_rank'] ?? null;
            if ($rank === null || $rank === '') {
                $rank = $this->rankAbbreviation($member['designation']);
            }

            $groups[(int)$member['department_id']] ??= [
                'department_id' => (int)$member['department_id'],
                'department_name' => $member['department_name'],
                'rows' => [],
            ];
            $groups[(int)$member['department_id']]['rows'][] = [
                'user_id' => $userId,
                'full_name' => $member['full_name'],
                'designation' => $member['designation'],
                'department_id' => (int)$member['department_id'],
                'department_name' => $member['department_name'],
                'entry' => $entry,
                'computed' => $computed,
                'employee_no' => (string)($entry['employee_no'] ?? ''),
                'age' => $entry['age'] ?? null,
                'academic_rank' => $rank,
                'contract_duration' => (string)($entry['contract_duration'] ?? ''),
                'last_year_afar' => $computed['last_year_afar'],
                'section1' => $computed['section1']['value'],
                'section2' => $computed['section2']['value'],
                'section3' => $computed['section3']['value'],
                'afar_score' => $computed['afar_score'],
                'g1_mr' => $computed['section2']['g1_mr'],
                'g1_ap' => $computed['section2']['g1_ap'],
                'g2' => $computed['section2']['g2'],
                'g3' => $computed['section2']['g3'],
                'g4' => $computed['section2']['g4'],
                'section2_raw' => $computed['section2']['raw_total'],
                'recommendation' => (string)($entry['dean_recommendation'] ?? ''),
                'ready_count' => $computed['ready_count'],
                'required_count' => $computed['required_count'],
                'completed' => $computed['completed'],
            ];
        }

        ksort($groups);

        return array_values($groups);
    }

    public function effectiveRank(?array $entry, ?array $user): ?string
    {
        $rank = $entry['academic_rank'] ?? null;
        if ($rank !== null && $rank !== '' && isset(self::RANK_LABELS[$rank])) {
            return $rank;
        }

        return $this->rankAbbreviation((string)($user['designation'] ?? ''));
    }

    public function weightsFor(?string $rank): array
    {
        if ($rank !== null && in_array($rank, self::IS_WEIGHT_RANKS, true)) {
            return [0.6, 0.2, 0.2];
        }

        return [0.4, 0.5, 0.1];
    }

    public function rankAbbreviation(string $designation): ?string
    {
        $value = strtolower(trim($designation));
        if ($value === '') {
            return null;
        }
        if (str_contains($value, 'associate professor')) {
            return 'AS';
        }
        if (str_contains($value, 'assistant professor')) {
            return 'AP';
        }
        if (str_contains($value, 'professor')) {
            return 'FP';
        }
        if (str_contains($value, 'lecturer')) {
            return 'LT';
        }
        if (str_contains($value, 'instructor') || str_contains($value, 'teaching assistant')) {
            return 'IS';
        }

        return null;
    }

    public function deanRecommendationOptions(): array
    {
        return [
            'Renewal of Contract for 1 Year',
            'Last Contract for 1 Year',
            'Conditional Renewal of Contract for 1 Year',
            'Non-Renewal of Contract',
        ];
    }

    /** Split the [TECHNICAL_FORM] block the appendix forms store in description. */
    public function parseDetails(string $description): array
    {
        $details = [];
        if (preg_match('/\[TECHNICAL_FORM\](.*?)\[\/TECHNICAL_FORM\]/s', $description, $matches)) {
            foreach (preg_split('/\r\n|\r|\n/', trim((string)$matches[1])) as $line) {
                $line = trim((string)$line);
                if ($line === '' || strpos($line, ':') === false) {
                    continue;
                }
                [$key, $value] = array_map('trim', explode(':', $line, 2));
                if ($key !== '' && $value !== '') {
                    $details[$key] = $value;
                }
            }
        }

        return $details;
    }

    private function previousYearId(int $academicYearId): int
    {
        $stmt = $this->db()->prepare(
            'SELECT id FROM academic_years
             WHERE id <> :year_id AND start_date < (SELECT start_date FROM academic_years WHERE id = :year_id2)
             ORDER BY start_date DESC LIMIT 1'
        );
        $stmt->execute(['year_id' => $academicYearId, 'year_id2' => $academicYearId]);
        $id = (int)($stmt->fetchColumn() ?: 0);

        return $id;
    }

    private function labelFor(int $typeId): string
    {
        return match ($typeId) {
            self::TYPE_A => 'Appendix A — Evaluation of Teaching by Students',
            self::TYPE_C => 'Appendix C — Research &amp; Scholarly Activities',
            self::TYPE_D => 'Appendix D — University &amp; Community Services',
            self::TYPE_E => 'Appendix E — Self-Evaluation',
            self::TYPE_F => 'Appendix F — Peer Review',
            self::TYPE_G => 'Appendix G — Professional Development for Teaching &amp; Learning',
            default => 'Appendix',
        };
    }

    /** Sum the `rating` field of a stored Appendix C entry list. */
    private function entrySum(?string $json): float
    {
        if ($json === null || trim($json) === '') {
            return 0.0;
        }
        $entries = json_decode($json, true);
        if (!is_array($entries)) {
            return 0.0;
        }

        $sum = 0.0;
        foreach ($entries as $entry) {
            $sum += (float)($entry['rating'] ?? 0);
        }

        return round($sum, 2);
    }

    private function numeric($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_numeric($value)) {
            return null;
        }

        return (float)$value;
    }

    /** "Scores in digits upto two decimal points" — truncate, never round up. */
    private function trunc2(float $value): float
    {
        return floor($value * 100 + 1e-9) / 100;
    }

    private function db(): \PDO
    {
        return \App\Core\Database::connection();
    }
}
