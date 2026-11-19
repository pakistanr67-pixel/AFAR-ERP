ALTER TABLE notifications
    ADD COLUMN link VARCHAR(255) NULL AFTER message;