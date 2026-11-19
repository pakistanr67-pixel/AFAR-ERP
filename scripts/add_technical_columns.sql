USE com_erp;

ALTER TABLE activities ADD COLUMN IF NOT EXISTS start_date DATE NULL AFTER description;
ALTER TABLE activities ADD COLUMN IF NOT EXISTS end_date DATE NULL AFTER start_date;
ALTER TABLE activities ADD COLUMN IF NOT EXISTS location VARCHAR(255) NULL AFTER end_date;
ALTER TABLE activities ADD COLUMN IF NOT EXISTS total_hours VARCHAR(100) NULL AFTER location;
ALTER TABLE activities ADD COLUMN IF NOT EXISTS beneficiaries VARCHAR(255) NULL AFTER total_hours;
ALTER TABLE activities ADD COLUMN IF NOT EXISTS outcomes TEXT NULL AFTER beneficiaries;
ALTER TABLE activities ADD COLUMN IF NOT EXISTS evidence_checklist TEXT NULL AFTER outcomes;
