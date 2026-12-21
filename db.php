<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$data_dir = __DIR__ . '/data';
if (!is_dir($data_dir) && !mkdir($data_dir, 0755, true) && !is_dir($data_dir)) {
    throw new RuntimeException('Не удалось создать каталог data.');
}
$db_file = $data_dir . '/bughunter.db';
try {
    $pdo = new PDO("sqlite:" . $db_file);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec("PRAGMA foreign_keys = ON");

    // Существующая часть MVP сохраняется.
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL,
        bio TEXT DEFAULT '', skills TEXT DEFAULT '',
        role TEXT NOT NULL DEFAULT 'tester'
            CHECK(role IN ('customer','tester','developer','admin')),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    // Миграция уже существующей таблицы users.
    $userColumns = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('role', $userColumns, true)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN role TEXT NOT NULL DEFAULT 'tester'");
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL)");
    $pdo->exec("CREATE TABLE IF NOT EXISTS offers (
        id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL,
        category_id INTEGER NOT NULL, title TEXT NOT NULL, description TEXT NOT NULL,
        status TEXT DEFAULT 'active', created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (category_id) REFERENCES categories(id)
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT, offer_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL, message TEXT NOT NULL, status TEXT DEFAULT 'pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (offer_id) REFERENCES offers(id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    if ((int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO categories (name) VALUES ('Программирование'), ('Математика'), ('Иностранные языки')");
    }

    // BugHunter: пять сущностей из ПЗ №13.
    $pdo->exec("CREATE TABLE IF NOT EXISTS projects (
        project_id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT NOT NULL UNIQUE, project_name TEXT NOT NULL,
        description TEXT DEFAULT '',
        lead_id INTEGER,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (lead_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS bugs (
        bug_id INTEGER PRIMARY KEY AUTOINCREMENT,
        project_id INTEGER NOT NULL,
        author_id INTEGER NOT NULL,
        assignee_id INTEGER,
        title VARCHAR(200) NOT NULL,
        description TEXT NOT NULL,
        severity TEXT NOT NULL DEFAULT 'Medium' CHECK(severity IN ('Low','Medium','High','Critical')),
        priority TEXT NOT NULL DEFAULT 'Medium' CHECK(priority IN ('Low','Medium','High','Critical')),
        status TEXT NOT NULL DEFAULT 'New' CHECK(status IN ('New','Assigned','In Progress','Fixed','Closed','Reopened')),
        steps_to_reproduce TEXT DEFAULT '',
        expected_result TEXT DEFAULT '',
        actual_result TEXT DEFAULT '',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (project_id) REFERENCES projects(project_id) ON DELETE CASCADE,
        FOREIGN KEY (author_id) REFERENCES users(id),
        FOREIGN KEY (assignee_id) REFERENCES users(id) ON DELETE SET NULL
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS comments (
        comment_id INTEGER PRIMARY KEY AUTOINCREMENT,
        bug_id INTEGER NOT NULL, user_id INTEGER NOT NULL,
        body TEXT NOT NULL, created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (bug_id) REFERENCES bugs(bug_id) ON DELETE CASCADE,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    $pdo->exec("CREATE TABLE IF NOT EXISTS bug_history (
        history_id INTEGER PRIMARY KEY AUTOINCREMENT,
        bug_id INTEGER NOT NULL, changed_by INTEGER NOT NULL,
        field TEXT NOT NULL, old_val TEXT, new_val TEXT,
        changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (bug_id) REFERENCES bugs(bug_id) ON DELETE CASCADE,
        FOREIGN KEY (changed_by) REFERENCES users(id)
    )");
    // Вложения к дефектам (FR-02).
    $pdo->exec("CREATE TABLE IF NOT EXISTS bug_attachments (
        attachment_id INTEGER PRIMARY KEY AUTOINCREMENT,
        bug_id INTEGER NOT NULL,
        uploaded_by INTEGER NOT NULL,
        original_name TEXT NOT NULL,
        stored_name TEXT NOT NULL UNIQUE,
        mime_type TEXT NOT NULL,
        file_size INTEGER NOT NULL,
        uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (bug_id) REFERENCES bugs(bug_id) ON DELETE CASCADE,
        FOREIGN KEY (uploaded_by) REFERENCES users(id)
    )");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_bugs_project_status ON bugs(project_id, status)");
    $pdo->exec("CREATE INDEX IF NOT EXISTS idx_bugs_priority ON bugs(priority)");
    if ((int)$pdo->query("SELECT COUNT(*) FROM projects")->fetchColumn() === 0) {
        $pdo->exec("INSERT INTO projects(code, project_name, description) VALUES ('BH', 'BugHunter', 'Основной проект для учёта дефектов ПО')");
    }
} catch (Throwable $e) {
    error_log('[BugHunter DB] ' . $e->getMessage());
    http_response_code(500);
    die('<h1>Ошибка базы данных</h1><p>Не удалось выполнить операцию с базой данных. Повторите попытку позже.</p>');
}

function require_login(): void {
    if (empty($_SESSION['user_id'])) { header('Location: login.php'); exit; }
}
function current_role(): string { return $_SESSION['role'] ?? 'tester'; }
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function can_edit_bug(array $bug): bool {
    $role = current_role();
    return $role === 'admin'
        || ($role === 'developer' && (int)$bug['assignee_id'] === (int)$_SESSION['user_id'])
        || ($role === 'tester' && (int)$bug['author_id'] === (int)$_SESSION['user_id']);
}
/** Безопасная загрузка нескольких файлов к дефекту. */
function save_bug_attachments(PDO $pdo, int $bugId, int $userId, array $files): void {
    if (empty($files) || !isset($files['name']) || !is_array($files['name'])) return;

    $allowed = [
        'png' => ['image/png'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'],
        'gif' => ['image/gif'], 'webp' => ['image/webp'], 'pdf' => ['application/pdf'],
        'txt' => ['text/plain'], 'log' => ['text/plain', 'application/octet-stream'],
        'csv' => ['text/plain', 'text/csv', 'application/vnd.ms-excel'],
        'zip' => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream']
    ];
    $maxSize = 10 * 1024 * 1024;
    $uploadDir = __DIR__ . '/uploads/bug_attachments';

    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Не удалось создать папку для вложений.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    foreach ($files['name'] as $i => $rawName) {
        $errorCode = $files['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($errorCode === UPLOAD_ERR_NO_FILE) continue;
        $originalName = basename((string)$rawName);
        if ($errorCode !== UPLOAD_ERR_OK) throw new RuntimeException('Ошибка загрузки файла: ' . $originalName);

        $tmpName = (string)($files['tmp_name'][$i] ?? '');
        $size = (int)($files['size'][$i] ?? 0);
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!isset($allowed[$extension])) throw new RuntimeException('Недопустимый формат файла: ' . $originalName);
        if ($size <= 0 || $size > $maxSize || !is_uploaded_file($tmpName)) {
            throw new RuntimeException('Файл пустой, слишком большой или загружен некорректно: ' . $originalName);
        }

        $mime = $finfo->file($tmpName) ?: 'application/octet-stream';
        if (!in_array($mime, $allowed[$extension], true)) {
            throw new RuntimeException('Тип содержимого файла не соответствует расширению: ' . $originalName);
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $uploadDir . '/' . $storedName;
        if (!move_uploaded_file($tmpName, $destination)) throw new RuntimeException('Не удалось сохранить файл: ' . $originalName);

        try {
            $stmt = $pdo->prepare("INSERT INTO bug_attachments
                (bug_id, uploaded_by, original_name, stored_name, mime_type, file_size)
                VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$bugId, $userId, $originalName, $storedName, $mime, $size]);
        } catch (Throwable $e) {
            @unlink($destination);
            throw $e;
        }
    }
}

function add_bug_history(PDO $pdo, int $bugId, int $userId, string $field, $old, $new): void {
    $stmt = $pdo->prepare("INSERT INTO bug_history (bug_id, changed_by, field, old_val, new_val) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$bugId, $userId, $field, (string)$old, (string)$new]);
}
?>