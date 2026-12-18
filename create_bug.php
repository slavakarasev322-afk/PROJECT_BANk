<?php
session_start();
require 'db.php';
require_login();

$projects = $pdo->query("SELECT project_id,code,project_name FROM projects ORDER BY code")->fetchAll();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project = (int)($_POST['project_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $desc = trim($_POST['description'] ?? '');

    if (!$project || $title === '' || $desc === '') {
        $error = 'Заполните проект, заголовок и описание.';
    } else {
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare("INSERT INTO bugs
                (project_id,author_id,title,description,severity,priority,steps_to_reproduce,expected_result,actual_result)
                VALUES(?,?,?,?,?,?,?,?,?)");
            $q->execute([
                $project, $_SESSION['user_id'], $title, $desc,
                $_POST['severity'] ?? 'Medium', $_POST['priority'] ?? 'Medium',
                trim($_POST['steps'] ?? ''), trim($_POST['expected'] ?? ''), trim($_POST['actual'] ?? '')
            ]);
            $id = (int)$pdo->lastInsertId();
            add_bug_history($pdo, $id, (int)$_SESSION['user_id'], 'status', '', 'New');
            save_bug_attachments($pdo, $id, (int)$_SESSION['user_id'], $_FILES['attachments'] ?? []);
            $pdo->commit();
            header("Location: bug.php?id=$id");
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = $e->getMessage();
        }
    }
}
?>
<!doctype html>
<html lang="ru">
<meta charset="utf-8">
<title>Новый дефект</title>
<style>
body{font:16px Arial;max-width:650px;margin:35px auto}
input,select,textarea{width:100%;padding:9px;margin:5px 0 12px;box-sizing:border-box}
.help{color:#666;font-size:13px}
</style>
<h2>Регистрация дефекта</h2>
<a href="bugs.php">← К реестру</a>
<?php if($error): ?><p style="color:red"><?=h($error)?></p><?php endif; ?>
<?php if(!$projects): ?>
<p>Сначала администратор должен создать проект.</p>
<?php else: ?>
<form method="post" enctype="multipart/form-data">
<label>Проект</label>
<select name="project_id" required>
<?php foreach($projects as $p): ?>
<option value="<?=$p['project_id']?>"><?=h($p['code'].' — '.$p['project_name'])?></option>
<?php endforeach; ?>
</select>
<label>Заголовок</label><input name="title" maxlength="200" required>
<label>Описание</label><textarea name="description" required rows="4"></textarea>
<label>Severity</label>
<select name="severity"><?php foreach(['Low','Medium','High','Critical'] as $v): ?><option><?=$v?></option><?php endforeach; ?></select>
<label>Priority</label>
<select name="priority"><?php foreach(['Low','Medium','High','Critical'] as $v): ?><option><?=$v?></option><?php endforeach; ?></select>
<label>Шаги воспроизведения</label><textarea name="steps" rows="3"></textarea>
<label>Ожидаемый результат</label><textarea name="expected"></textarea>
<label>Фактический результат</label><textarea name="actual"></textarea>
<label>Прикрепить файлы</label>
<input type="file" name="attachments[]" multiple accept=".png,.jpg,.jpeg,.gif,.webp,.pdf,.txt,.log,.csv,.zip">
<p class="help">Можно выбрать несколько файлов. Форматы: PNG, JPG, GIF, WEBP, PDF, TXT, LOG, CSV, ZIP. Максимум 10 МБ на файл.</p>
<button type="submit">Зарегистрировать</button>
</form>
<?php endif; ?>
</html>
