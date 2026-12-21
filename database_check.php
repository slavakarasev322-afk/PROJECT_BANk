<?php
// Проверка подключения SQLite/PDO, ссылочной целостности и SELECT (ПЗ №14).
session_start();
require __DIR__ . '/db.php';
require_login();

try {
    $foreignKeys = (int)$pdo->query('PRAGMA foreign_keys')->fetchColumn();
    $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name IN ('users','projects','bugs') ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
    $sample = $pdo->query('SELECT bug_id, title, status, project_id FROM bugs ORDER BY bug_id DESC LIMIT 10')->fetchAll();
    $integrity = $pdo->query('PRAGMA foreign_key_check')->fetchAll();
} catch (PDOException $e) {
    error_log('[BugHunter check] ' . $e->getMessage());
    http_response_code(500);
    $error = 'Не удалось выполнить проверочный запрос. Подробности записаны в журнал.';
}
function esc($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><title>Проверка БД BugHunter</title>
<style>body{font:16px Arial;max-width:900px;margin:35px auto;color:#222}table{border-collapse:collapse;width:100%}td,th{border:1px solid #ccc;padding:8px;text-align:left}.ok{color:green}.bad{color:#b00}.card{padding:14px;border:1px solid #ddd;border-radius:8px;margin:14px 0}</style></head><body>
<h1>Проверка базы данных BugHunter</h1><p><a href="index.php">← Главная</a></p>
<?php if (!empty($error)): ?><p class="bad"><?=esc($error)?></p><?php else: ?>
<div class="card"><p>Файл БД: <code>data/bughunter.db</code></p>
<p>PDO / SQLite: <strong class="ok">подключение выполнено</strong></p>
<p>PRAGMA foreign_keys: <strong class="<?= $foreignKeys === 1 ? 'ok' : 'bad' ?>"><?= $foreignKeys === 1 ? 'ON' : 'OFF' ?></strong></p>
<p>Основные таблицы: <strong><?=esc(implode(', ', $tables))?></strong></p>
<p>Проверка внешних ключей: <strong class="<?= empty($integrity) ? 'ok' : 'bad' ?>"><?=empty($integrity) ? 'ошибок не обнаружено' : 'обнаружены нарушения'?></strong></p></div>
<h2>Проверочный SELECT: последние дефекты</h2>
<table><thead><tr><th>ID</th><th>Заголовок</th><th>Статус</th><th>ID проекта</th></tr></thead><tbody>
<?php foreach ($sample as $row): ?><tr><td><?=esc($row['bug_id'])?></td><td><?=esc($row['title'])?></td><td><?=esc($row['status'])?></td><td><?=esc($row['project_id'])?></td></tr><?php endforeach; ?>
<?php if (!$sample): ?><tr><td colspan="4">Записей пока нет — SELECT выполнен успешно.</td></tr><?php endif; ?>
</tbody></table><?php endif; ?></body></html>
