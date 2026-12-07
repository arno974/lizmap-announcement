-- Since 0.3.0, "no project" is stored as NULL instead of an empty string
UPDATE announcement_details SET project = NULL WHERE project = '';
UPDATE announcement_user_close SET project = NULL WHERE project = '';
