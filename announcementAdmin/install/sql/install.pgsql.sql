-- Tables of the announcement profile, created in the first schema of its search_path.
-- Same columns as install.sqlite.sql, dates to the second as in SQLite. "user" is a reserved word in PostgreSQL: always quoted.
CREATE TABLE IF NOT EXISTS announcement_details (
    id SERIAL PRIMARY KEY,
    announcement_timestamp TIMESTAMP(0) DEFAULT CURRENT_TIMESTAMP,
    repository TEXT,
    project TEXT,
    content TEXT,
    permanent BOOLEAN NOT NULL DEFAULT FALSE,
    display_type TEXT,
    target TEXT NOT NULL DEFAULT 'repository'
);
CREATE INDEX IF NOT EXISTS idx_announcement_details_repository_project ON announcement_details(repository, project);

CREATE TABLE IF NOT EXISTS announcement_user_close (
    id SERIAL PRIMARY KEY,
    "user" TEXT,
    repository TEXT,
    project TEXT,
    date_close_msg TIMESTAMP(0) DEFAULT CURRENT_TIMESTAMP,
    target TEXT NOT NULL DEFAULT 'repository'
);
CREATE INDEX IF NOT EXISTS idx_announcement_user_close_user_repository ON announcement_user_close("user", repository, project);
