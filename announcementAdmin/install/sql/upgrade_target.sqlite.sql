ALTER TABLE announcement_details ADD COLUMN target TEXT NOT NULL DEFAULT 'repository';
ALTER TABLE announcement_user_close ADD COLUMN target TEXT NOT NULL DEFAULT 'repository';
