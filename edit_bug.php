<?php
session_start();
require 'db.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$q = $pdo->prepare("SELECT * FROM bugs WHERE bug_id = ?");
$q->execute([$id]);
$bug = $q->fetch();
if (!$bug) die('Дефект не найден.');
if (!can_edit_bug($bug)) {
    http_response_code(403);
    die('403: недостаточно прав.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields = [
        'title' => trim($_POST['title'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'severity' => $_POST['severity'] ?? 'Medium',
        'priority' => $_POST['priority'] ?? 'Medium',
        'steps_to_reproduce' => trim($_POST['steps'] ?? ''),
        'expected_result' => trim($_POST['expected'] ?? ''),
        'actual_result' => trim($_POST['actual'] ?? '')
    ];

    if ($fields['title'] === '' || $fields['description'] === '') {
        $error = 'Заголовок и описание обязательны.';
    } else {
        try {
            $pdo->beginTransaction();
            $s = $pdo->prepare("UPDATE bugs SET title=?,description=?,severity=?,priority=?,
                steps_to_reproduce=?,expected_result=?,actual_result=?,updated_at=CURRENT_TIMESTAMP
                WHERE bug_id=?");
            $s->execute([
                $fields['title'], $fields['description'], $fields['severity'], $fields['priority'],
                $fields['steps_to_reproduce'], $fields['expected_result'], $fields['actual_result'], $id
            ]);
            foreach ($fields as $field => $value) {
                if ((string)$bug[$field] !== (string)$value) {
                    add_bug_history($pdo, $id, (int)$_SESSION['user_id'], $field, $bug[$field], $value);
                }
            }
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
<title>Редактировать дефект</title>
<style>
body{font:16px Arial;max-width:650px;margin:35px auto}
input,textarea,select{width:100%;padding:8px;margin:5px 0 12px;box-sizing:border-box}
</style>
<h2>Редактирование дефекта</h2>
<a href="bug.php?id=<?=$id?>">← Назад</a>
<?php if($error): ?><p style="color:red"><?=h($error)?></p><?php endif; ?>
<form method="post" enctype="multipart/form-data">
<label>Заголовок</label><input name="title" value="<?=h($bug['title'])?>" maxlength="200" required>
<label>Описание</label><textarea name="description" required><?=h($bug['description'])?></textarea>
<?php foreach(['severity'=>'Severity','priority'=>'Priority'] as $field=>$label): ?>
<label><?=h($label)?></label>
<select name="<?=$field?>">
<?php foreach(['Low','Medium','High','Critical'] as $v): ?>
<option <?=$bug[$field]===$v?'selected':''?>><?=$v?></option>
<?php endforeach; ?>
</select>
<?php endforeach; ?>
<label>Шаги воспроизведения</label><textarea name="steps"><?=h($bug['steps_to_reproduce'])?></textarea>
<label>Ожидаемый результат</label><textarea name="expected"><?=h($bug['expected_result'])?></textarea>
<label>Фактический результат</label><textarea name="actual"><?=h($bug['actual_result'])?></textarea>
<label>Добавить вложения</label>
<input type="file" name="attachments[]" multiple accept=".png,.jpg,.jpeg,.gif,.webp,.pdf,.txt,.log,.csv,.zip">
<small>Форматы: PNG, JPG, GIF, WEBP, PDF, TXT, LOG, CSV, ZIP. Максимум 10 МБ на файл.</small><br>
<button>Сохранить изменения</button>
</form>
</html>
