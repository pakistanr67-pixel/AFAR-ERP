-- AFAR per-faculty, per-academic-year entry.
-- Holds the non-applicant columns of the AFAR Summary Sheet plus the
-- Chairperson / Dean fields that have no appendix of their own.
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
