<?php
session_start(); require 'db.php'; require_login();
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST' && current_role()==='admin') {
    $code=trim($_POST['code']??''); $name=trim($_POST['project_name']??''); $desc=trim($_POST['description']??'');
    if ($code==='' || $name==='') $error='Укажите код и название проекта.';
    else { try {$q=$pdo->prepare("INSERT INTO projects(code,project_name,description,lead_id) VALUES(?,?,?,?)"); $q->execute([$code,$name,$desc,$_SESSION['user_id']]); header('Location: projects.php'); exit;} catch(PDOException $e){$error='Не удалось создать проект: проверьте уникальность кода.';} }
}
$projects=$pdo->query("SELECT p.*,u.name AS lead_name,(SELECT COUNT(*) FROM bugs b WHERE b.project_id=p.project_id) AS bug_count FROM projects p LEFT JOIN users u ON u.id=p.lead_id ORDER BY p.created_at DESC")->fetchAll();
?>
<!doctype html><html lang="ru"><meta charset="utf-8"><title>Проекты BugHunter</title>
<style>body{font:16px Arial;max-width:900px;margin:35px auto}input,textarea{padding:8px;margin:5px 0;width:100%;box-sizing:border-box}.card{border:1px solid #ddd;padding:14px;margin:12px 0;border-radius:8px}a{color:#0759a5}</style>
<h2>Проекты BugHunter</h2><p><a href="index.php">← Главная</a> · <a href="bugs.php">Реестр дефектов</a></p>
<?php if($error):?><p style="color:red"><?=h($error)?></p><?php endif;?>
<?php if(current_role()==='admin'):?><form method="post" class="card"><h3>Добавить проект</h3><input name="code" placeholder="Код, например BH" required><input name="project_name" placeholder="Название проекта" required><textarea name="description" placeholder="Описание"></textarea><button>Создать проект</button></form><?php endif;?>
<?php foreach($projects as $p):?><div class="card"><b><?=h($p['code'])?> — <?=h($p['project_name'])?></b><p><?=nl2br(h($p['description']))?></p><small>Руководитель: <?=h($p['lead_name']??'не назначен')?> · Дефектов: <?=$p['bug_count']?></small> · <a href="bugs.php?project=<?=$p['project_id']?>">Открыть дефекты</a></div><?php endforeach;?>
<?php if(!$projects):?><p>Проектов пока нет. Администратор может создать первый проект.</p><?php endif;?></html>