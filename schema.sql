-- Схема БД BugHunter (ПЗ №14). SQLite 3.
-- Включайте PRAGMA foreign_keys = ON в каждом соединении.

PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    bio TEXT DEFAULT '',
    skills TEXT DEFAULT '',
    role TEXT NOT NULL DEFAULT 'tester'
        CHECK (role IN ('customer','tester','developer','admin')),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS projects (
    project_id INTEGER PRIMARY KEY AUTOINCREMENT,
    code TEXT NOT NULL UNIQUE,
    project_name TEXT NOT NULL,
    description TEXT DEFAULT '',
    lead_id INTEGER,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lead_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS bugs (
    bug_id INTEGER PRIMARY KEY AUTOINCREMENT,
    project_id INTEGER NOT NULL,
    author_id INTEGER NOT NULL,
    assignee_id INTEGER,
    title VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    severity TEXT NOT NULL DEFAULT 'Medium'
        CHECK (severity IN ('Low','Medium','High','Critical')),
    priority TEXT NOT NULL DEFAULT 'Medium'
        CHECK (priority IN ('Low','Medium','High','Critical')),
    status TEXT NOT NULL DEFAULT 'New'
        CHECK (status IN ('New','Assigned','In Progress','Fixed','Closed','Reopened')),
    steps_to_reproduce TEXT DEFAULT '',
    expected_result TEXT DEFAULT '',
    actual_result TEXT DEFAULT '',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
    FOREIGN KEY (author_id) REFERENCES users(id),
    FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS comments (
    comment_id INTEGER PRIMARY KEY AUTOINCREMENT,
    bug_id INTEGER NOT NULL, user_id INTEGER NOT NULL,
    body TEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bug_id) REFERENCES bugs(bug_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS bug_history (
    history_id INTEGER PRIMARY KEY AUTOINCREMENT,
    bug_id INTEGER NOT NULL, changed_by INTEGER NOT NULL,
    field TEXT NOT NULL, old_val TEXT, new_val TEXT,
    changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bug_id) REFERENCES bugs(bug_id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS bug_attachments (
    attachment_id INTEGER PRIMARY KEY AUTOINCREMENT,
    bug_id INTEGER NOT NULL, uploaded_by INTEGER NOT NULL,
    original_name TEXT NOT NULL, stored_name TEXT NOT NULL UNIQUE,
    mime_type TEXT NOT NULL, file_size INTEGER NOT NULL,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (bug_id) REFERENCES bugs(bug_id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

CREATE INDEX IF NOT EXISTS idx_bugs_project_status ON bugs(project_id, status);
CREATE INDEX IF NOT EXISTS idx_bugs_priority ON bugs(priority);
