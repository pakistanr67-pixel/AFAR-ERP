CREATE DATABASE IF NOT EXISTS com_erp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE com_erp;

CREATE TABLE roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL UNIQUE
);

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    department_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    designation VARCHAR(120) NOT NULL DEFAULT 'Lecturer',
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id),
    CONSTRAINT fk_users_department FOREIGN KEY (department_id) REFERENCES departments(id)
);

CREATE TABLE academic_years (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    updated_at DATETIME NULL
);

CREATE TABLE activity_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE activities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    peer_reviewer_id INT NULL,
    entered_by_user_id INT NULL,
    department_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    activity_type_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    location VARCHAR(255) NULL,
    total_hours VARCHAR(100) NULL,
    beneficiaries VARCHAR(255) NULL,
    outcomes TEXT NULL,
    evidence_checklist TEXT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    CONSTRAINT fk_activities_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_activities_peer_reviewer FOREIGN KEY (peer_reviewer_id) REFERENCES users(id),
    CONSTRAINT fk_activities_entered_by FOREIGN KEY (entered_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_activities_department FOREIGN KEY (department_id) REFERENCES departments(id),
    CONSTRAINT fk_activities_year FOREIGN KEY (academic_year_id) REFERENCES academic_years(id),
    CONSTRAINT fk_activities_type FOREIGN KEY (activity_type_id) REFERENCES activity_types(id)
);

CREATE TABLE approvals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    activity_id INT NOT NULL,
    actor_user_id INT NOT NULL,
    action VARCHAR(30) NOT NULL,
    remarks TEXT NULL,
    created_at DATETIME NULL,
    CONSTRAINT fk_approvals_activity FOREIGN KEY (activity_id) REFERENCES activities(id),
    CONSTRAINT fk_approvals_actor FOREIGN KEY (actor_user_id) REFERENCES users(id)
);

CREATE TABLE attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    activity_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NULL,
    size_bytes INT NOT NULL,
    created_at DATETIME NULL,
    CONSTRAINT fk_attachments_activity FOREIGN KEY (activity_id) REFERENCES activities(id)
);

CREATE TABLE notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    link VARCHAR(255) NULL,
    channel VARCHAR(20) NOT NULL DEFAULT 'in_app',
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NULL,
    CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id)
);

-- AFAR per-faculty entry: the non-applicant columns of the AFAR Summary Sheet
-- plus the Chairperson / Dean fields that have no appendix of their own.
CREATE TABLE IF NOT EXISTS afar_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    academic_year_id INT NOT NULL,
    department_id INT NOT NULL,
    employee_no VARCHAR(50) NULL,
    age INT NULL,
    academic_rank VARCHAR(10) NULL,
    date_of_joining VARCHAR(60) NULL,
    contract_duration VARCHAR(50) NULL,
    last_year_afar DECIMAL(5,2) NULL,
    chair_teaching_rating DECIMAL(4,2) NULL,
    chair_allied_rating DECIMAL(4,2) NULL,
    faculty_comment TEXT NULL,
    chair_comment TEXT NULL,
    dean_recommendation VARCHAR(80) NULL,
    created_at DATETIME NULL,
    updated_at DATETIME NULL,
    UNIQUE KEY uq_afar_user_year (user_id, academic_year_id),
    KEY idx_afar_year (academic_year_id),
    KEY idx_afar_department (department_id),
    CONSTRAINT fk_afar_entry_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_afar_entry_year FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE CASCADE,
    CONSTRAINT fk_afar_entry_department FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS login_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    first_attempt_at DATETIME NOT NULL,
    last_attempt_at DATETIME NOT NULL,
    UNIQUE KEY unique_email_ip (email, ip_address),
    KEY idx_login_attempts_email (email),
    KEY idx_login_attempts_ip (ip_address)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    actor_user_id INT NULL,
    actor_name VARCHAR(150) NULL,
    action VARCHAR(50) NOT NULL,
    entity_type VARCHAR(50) NULL,
    entity_id INT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at DATETIME NULL,
    CONSTRAINT fk_audit_logs_actor FOREIGN KEY (actor_user_id) REFERENCES users(id)
);
