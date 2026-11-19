<div class="breadcrumbs">
    <a href="<?= htmlspecialchars(url('/dashboard')) ?>">Dashboard</a>
    <span class="bc-sep">/</span>
    <span class="bc-current">Technical Playbook</span>
</div>

<div class="page-hero">
    <span class="page-kicker">Technical Playbook</span>
    <h1 class="hero-title">System Standards, Approval Workflow, and Governance Controls</h1>
    <p class="hero-text">A clear operating reference for complete submissions, review decisions, and institutional quality governance.</p>
</div>

<div class="card tab-shell surface-lift">
    <div class="tab-nav">
        <a class="tab-link <?= $tab === 'approvals' ? 'active' : '' ?>" href="<?= htmlspecialchars(url('/playbook?tab=approvals')) ?>">Approval Steps</a>
        <a class="tab-link <?= $tab === 'forms' ? 'active' : '' ?>" href="<?= htmlspecialchars(url('/playbook?tab=forms')) ?>">Required Forms</a>
        <a class="tab-link <?= $tab === 'controls' ? 'active' : '' ?>" href="<?= htmlspecialchars(url('/playbook?tab=controls')) ?>">Technical Controls</a>
    </div>

    <?php if ($tab === 'approvals'): ?>
        <div class="tab-panel">
            <div class="section-band">
                <h3>End-to-End Approval Sequence</h3>
                <p class="muted">Every submission follows this structured pipeline without skipping steps.</p>
            </div>
            <div class="stack" style="margin-top:14px;">
                <div class="process-step">
                    <div class="process-dot">1</div>
                    <div>
                        <strong>Faculty Draft &amp; Complete</strong><br>
                        <span class="muted">Create the entry, complete all form sections, and attach supporting evidence.</span>
                    </div>
                </div>
                <div class="process-step">
                    <div class="process-dot">2</div>
                    <div>
                        <strong>Faculty Submit</strong><br>
                        <span class="muted">Submission triggers department HODiv notification for first-level review.</span>
                    </div>
                </div>
                <div class="process-step">
                    <div class="process-dot">3</div>
                    <div>
                        <strong>HODiv Review &amp; Decision</strong><br>
                        <span class="muted">Approve to escalate to admin, or reject with specific corrective guidance.</span>
                    </div>
                </div>
                <div class="process-step">
                    <div class="process-dot">4</div>
                    <div>
                        <strong>Admin Final Approval</strong><br>
                        <span class="muted">Final administrative sign-off marks the record as report-ready.</span>
                    </div>
                </div>
                <div class="process-step">
                    <div class="process-dot muted">5</div>
                    <div>
                        <strong>Reporting &amp; Export</strong><br>
                        <span class="muted">Approved records flow to the annual report and PDF/XLSX export pipeline.</span>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'forms'): ?>
        <div class="tab-panel">
            <div class="section-band">
                <h3>Required Form Sections</h3>
                <p class="muted">All submissions must include these fields to pass review without delays.</p>
            </div>
            <div class="check-grid" style="margin-top:14px;">
                <div class="check-item"><strong>Activity Module &amp; Title</strong><br><span class="muted">Clear, searchable naming with appropriate module selection.</span></div>
                <div class="check-item"><strong>Academic Year &amp; Date Range</strong><br><span class="muted">Start and end dates for full traceability.</span></div>
                <div class="check-item"><strong>Location &amp; Total Hours</strong><br><span class="muted">Operational footprint and workload evidence.</span></div>
                <div class="check-item"><strong>Beneficiary Count</strong><br><span class="muted">Quantified impact for departmental reporting.</span></div>
                <div class="check-item"><strong>Outcome Summary</strong><br><span class="muted">Measurable deliverables and impact evidence.</span></div>
                <div class="check-item"><strong>Evidence Checklist</strong><br><span class="muted">Attendance sheets, reports, photos, publications, letters.</span></div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($tab === 'controls'): ?>
        <div class="tab-panel">
            <div class="section-band">
                <h3>Technical Governance Controls</h3>
                <p class="muted">Use this checklist to maintain quality, auditability, and institutional compliance.</p>
            </div>
            <?php if (in_array($user['role_name'], ['Admin', 'SuperAdmin'], true)): ?>
                <div style="margin: 14px 0 18px;">
                    <form action="<?= htmlspecialchars(url('/system/run-escalation')) ?>" method="POST" class="inline-form">
                        <?= csrf_field() ?>
                        <button class="btn" type="submit">Run Escalation Now</button>
                        <span class="muted">Triggers SLA watch/overdue notifications for pending approvals.</span>
                    </form>
                </div>
            <?php endif; ?>
            <div class="check-grid" style="margin-top:14px;">
                <div class="check-item"><strong>Role-Based Access Control</strong><br><span class="muted">Faculty, HODiv, and Admin actions remain fully isolated.</span></div>
                <div class="check-item"><strong>Approval Trail Logging</strong><br><span class="muted">Every status transition records actor, action, and timestamp.</span></div>
                <div class="check-item"><strong>Rejection Remarks Required</strong><br><span class="muted">No rejection can proceed without corrective guidance.</span></div>
                <div class="check-item"><strong>Attachment Size Policy</strong><br><span class="muted">File size limits and evidence validation enforced.</span></div>
                <div class="check-item"><strong>Academic Year Enforcement</strong><br><span class="muted">Submissions only permitted against the active reporting period.</span></div>
                <div class="check-item"><strong>Export Integrity</strong><br><span class="muted">Annual reports include only fully approved records.</span></div>
                <div class="check-item"><strong>SLA Auto-Escalation</strong><br><span class="muted">Watch at 36 hours, overdue escalation at 72 hours for pending approvals.</span></div>
            </div>
        </div>
    <?php endif; ?>
</div>
