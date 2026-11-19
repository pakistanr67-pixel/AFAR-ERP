USE com_erp;

INSERT INTO roles (name) VALUES
('Faculty'),
('HOD'),
('Admin'),
('Dean'),
('HR'),
('SuperAdmin'),
('Secretary');

INSERT INTO departments (name) VALUES
('Anatomy'),
('Physiology'),
('Biochemistry');

INSERT INTO academic_years (name, start_date, end_date, is_active, created_at, updated_at) VALUES
('2025-2026', '2025-08-01', '2026-07-31', 1, NOW(), NOW()),
('2024-2025', '2024-08-01', '2025-07-31', 0, NOW(), NOW());

-- AFAR Appendix activity types (ids must match ActivityController::MODULES).
INSERT INTO activity_types (id, name) VALUES
(6, 'Appendix A: Evaluation of Teaching by Students'),
(7, 'Appendix B: Other Academic Activities of Faculty'),
(8, 'Appendix C: Research & Scholarly Activities'),
(9, 'Appendix D: University & Community Services'),
(10, 'Appendix E: Self-Evaluation'),
(11, 'Appendix F: Peer Review Form'),
(12, 'Appendix G: Professional Development for Teaching & Learning');

-- Password for all seeded users: password
INSERT INTO users (role_id, department_id, full_name, designation, email, password_hash, is_active, created_at, updated_at) VALUES
(1, 1, 'Dr. Faculty One', 'Lecturer', 'faculty@com-erp.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NOW(), NOW()),
(1, 1, 'Dr. Faculty Two', 'Lecturer', 'faculty2@com-erp.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NOW(), NOW()),
(2, 1, 'Dr. HOD One', 'Associate Professor', 'hod@com-erp.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NOW(), NOW()),
(3, 2, 'Admin User', 'Deputy Registrar', 'admin@com-erp.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NOW(), NOW()),
(4, 2, 'Dean User', 'Professor / Dean', 'dean@com-erp.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NOW(), NOW()),
(5, 3, 'HR User', 'HR Officer', 'hr@com-erp.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NOW(), NOW()),
(6, 3, 'Super Admin', 'System Administrator', 'superadmin@com-erp.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NOW(), NOW()),
(7, 1, 'Ms. Secretariat User', 'Medical Secretary', 'secretary@com-erp.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, NOW(), NOW());
