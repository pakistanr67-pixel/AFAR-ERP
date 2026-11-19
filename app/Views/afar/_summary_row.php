<?php
/**
 * One AFAR Summary Sheet data row.
 *
 * Shared by the two sheets (department / combined) so a faculty member's row is
 * identical wherever it appears. Expects:
 *   $row             — a summary row from AfarService::summaryRows()
 *   $numbering       — running No. within the current sheet section
 *   $canEditProfile  — whether the viewer may edit the profile columns at all
 *   $isHod           — viewer is a HOD (dept-scoped editing)
 *   $hodDepartmentId — the HOD's own department id
 *   $fmt             — number formatter closure
 *   $rankAbbreviations — rank abbreviation => label map
 *
 * HODs may *view* any department via the filter, but the profile columns are
 * editable only for rows of their own department (golden rule); other rows
 * render read-only.
 */
$formId = 'afar-row-' . (int)$row['user_id'];
$low = (float)$row['afar_score'] > 0 && (float)$row['afar_score'] < 3.5;
$rank = (string)$row['academic_rank'];
$canEditRow = $canEditProfile
    && (!$isHod || (int)$row['department_id'] === (int)$hodDepartmentId);
?>
<tr class="<?= $row['completed'] ? '' : 'afar-row-incomplete' ?>">
    <td class="num-cell"><?= $numbering ?></td>
    <td>
        <?php if ($canEditRow): ?>
            <input class="afar-cell-input num-cell" form="<?= $formId ?>" name="employee_no"
                   type="text" maxlength="50" placeholder="—"
                   value="<?= htmlspecialchars((string)$row['employee_no']) ?>">
        <?php else: ?>
            <?= htmlspecialchars((string)$row['employee_no']) ?: '—' ?>
        <?php endif; ?>
    </td>
    <td>
        <a class="afar-name-link" href="<?= htmlspecialchars(url('/afar/' . (int)$row['user_id']) . '?academic_year_id=' . $yearId) ?>">
            <?= htmlspecialchars($row['full_name']) ?>
        </a>
        <div class="afar-row-meta">
            <?php if ($row['completed']): ?>
                <span class="status-pill status-admin_approved">AFAR complete</span>
            <?php else: ?>
                <span class="status-pill status-submitted">
                    <?= (int)$row['ready_count'] ?>/<?= (int)$row['required_count'] ?> appendices
                </span>
            <?php endif; ?>
        </div>
    </td>
    <td class="num-cell">
        <?php if ($canEditRow): ?>
            <input class="afar-cell-input num-cell" form="<?= $formId ?>" name="age"
                   type="number" min="18" max="99" placeholder="—"
                   value="<?= $row['age'] !== null ? (int)$row['age'] : '' ?>">
        <?php else: ?>
            <?= $row['age'] !== null ? (int)$row['age'] : '—' ?>
        <?php endif; ?>
    </td>
    <td>
        <?php if ($canEditRow): ?>
            <select class="afar-cell-input" form="<?= $formId ?>" name="academic_rank">
                <option value="">—</option>
                <?php foreach ($rankAbbreviations as $abbr => $label): ?>
                    <option value="<?= htmlspecialchars($abbr) ?>" <?= $rank === $abbr ? 'selected' : '' ?>>
                        <?= htmlspecialchars($abbr) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php else: ?>
            <?= htmlspecialchars($rank !== '' ? $rank : '—') ?>
        <?php endif; ?>
    </td>
    <td class="num-cell"><?= $fmt($row['section1']) ?></td>
    <td class="num-cell"><?= $fmt($row['section2']) ?></td>
    <td class="num-cell"><?= $fmt($row['section3']) ?></td>
    <td class="num-cell <?= $low ? 'afar-below' : '' ?>"><?= $fmt($row['afar_score']) ?></td>
    <td class="num-cell"><?= $fmt($row['g1_mr']) ?></td>
    <td class="num-cell"><?= $fmt($row['g1_ap']) ?></td>
    <td class="num-cell"><?= $fmt($row['g2']) ?></td>
    <td class="num-cell"><?= $fmt($row['g3']) ?></td>
    <td class="num-cell"><?= $fmt($row['g4']) ?></td>
    <td class="num-cell"><?= $fmt($row['section2_raw']) ?></td>
    <td class="num-cell">
        <?php if ($canEditRow): ?>
            <input class="afar-cell-input num-cell" form="<?= $formId ?>" name="last_year_afar"
                   type="number" min="0" max="5" step="0.01" placeholder="—"
                   value="<?= $row['last_year_afar'] !== null ? htmlspecialchars(rtrim(rtrim(number_format((float)$row['last_year_afar'], 2, '.', ''), '0'), '.')) : '' ?>">
        <?php else: ?>
            <?= $row['last_year_afar'] !== null ? $fmt($row['last_year_afar']) : '—' ?>
        <?php endif; ?>
    </td>
    <td>
        <?php if ($canEditRow): ?>
            <input class="afar-cell-input" form="<?= $formId ?>" name="contract_duration"
                   type="text" maxlength="50" list="afar-contract-durations" placeholder="—"
                   value="<?= htmlspecialchars((string)$row['contract_duration']) ?>">
        <?php else: ?>
            <?= htmlspecialchars((string)$row['contract_duration']) ?: '—' ?>
        <?php endif; ?>
    </td>
    <td>
        <span class="afar-reco-text"><?= htmlspecialchars((string)$row['recommendation']) ?: '—' ?></span>
        <?php if ($canEditRow): ?>
            <button class="btn sm afar-row-save" type="submit" form="<?= $formId ?>">Save</button>
        <?php endif; ?>
    </td>
</tr>
