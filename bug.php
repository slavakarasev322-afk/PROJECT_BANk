<?php
session_start(); require 'db.php'; require_login();
$id=(int)($_GET['id']??0);$q=$pdo->prepare("SELECT b.*,p.code AS project_code,p.project_name,u.name AS author_name,a.name AS assignee_name FROM bugs b JOIN projects p ON p.project_id=b.project_id JOIN users u ON u.id=b.author_id LEFT JOIN users a ON a.id=b.assignee_id WHERE b.bug_id=?");$q->execute([$id]);$bug=$q->fetch();if(!$bug){http_response_code(404);die('Дефект не найден.');}
$error='';$role=current_role();
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_comment'])){
 $body=trim($_POST['body']??'');if($body==='')$error='Комментарий не может быть пустым.';else{$s=$pdo->prepare("INSERT INTO comments(bug_id,user_id,body) VALUES(?,?,?)");$s->execute([$id,$_SESSION['user_id'],$body]);header("Location: bug.php?id=$id");exit;}
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['update_status'])){
 $allowed=($role==='admin'||($role==='developer'&&(int)$bug['assignee_id']===(int)$_SESSION['user_id']));
 $new=$_POST['status']??'';$valid=['New','Assigned','In Progress','Fixed','Closed','Reopened'];
 if(!$allowed)$error='Недостаточно прав для изменения статуса.';
 elseif(!in_array($new,$valid,true))$error='Недопустимый статус.';
 else{$old=$bug['status'];$s=$pdo->prepare("UPDATE bugs SET status=?,updated_at=CURRENT_TIMESTAMP WHERE bug_id=?");$s->execute([$new,$id]);if($old!==$new)add_bug_history($pdo,$id,(int)$_SESSION['user_id'],'status',$old,$new);header("Location: bug.php?id=$id");exit;}
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['assign'])){
 if($role!=='admin')$error='Назначать исполнителя может только администратор.';
 else{$assignee=(int)($_POST['assignee_id']??0);$old=$bug['assignee_id']??'';$new=$assignee?:null;$s=$pdo->prepare("UPDATE bugs SET assignee_id=?,status=CASE WHEN status='New' AND ? IS NOT NULL THEN 'Assigned' ELSE status END,updated_at=CURRENT_TIMESTAMP WHERE bug_id=?");$s->execute([$new,$new,$id]);add_bug_history($pdo,$id,(int)$_SESSION['user_id'],'assignee_id',$old,$new??'');if($bug['status']==='New'&&$new)add_bug_history($pdo,$id,(int)$_SESSION['user_id'],'status','New','Assigned');header("Location: bug.php?id=$id");exit;}
}
$comments=$pdo->prepare("SELECT c.*,u.name FROM comments c JOIN users u ON u.id=c.user_id WHERE c.bug_id=? ORDER BY c.created_at");$comments->execute([$id]);
$history=$pdo->prepare("SELECT h.*,u.name FROM bug_history h JOIN users u ON u.id=h.changed_by WHERE h.bug_id=? ORDER BY h.changed_at DESC");$history->execute([$id]);
$users=$pdo->query("SELECT id,name FROM users ORDER BY name")->fetchAll();
$attachments=$pdo->prepare("SELECT attachment_id,original_name,mime_type,file_size,uploaded_at FROM bug_attachments WHERE bug_id=? ORDER BY uploaded_at");
$attachments->execute([$id]);
?>
<!doctype html><html lang="ru"><meta charset="utf-8"><title><?=h($bug['title'])?></title><style>body{font:16px Arial;max-width:850px;margin:35px auto}.box{border:1px solid #ddd;padding:14px;border-radius:8px;margin:14px 0}textarea,select{padding:8px;width:100%;box-sizing:border-box;margin:6px 0}</style>
<p><a href="bugs.php">← Реестр</a> · <a href="index.php">Главная</a></p><h2>BH-<?=str_pad($id,3,'0',STR_PAD_LEFT)?> · <?=h($bug['title'])?></h2>
<?php if($error):?><p style="color:red"><?=h($error)?></p><?php endif;?>
<div class="box"><p><b>Проект:</b> <?=h($bug['project_code'].' — '.$bug['project_name'])?></p><p><b>Описание:</b><br><?=nl2br(h($bug['description']))?></p><p><b>Severity:</b> <?=h($bug['severity'])?> · <b>Priority:</b> <?=h($bug['priority'])?> · <b>Статус:</b> <?=h($bug['status'])?></p><p><b>Автор:</b> <?=h($bug['author_name'])?> · <b>Исполнитель:</b> <?=h($bug['assignee_name']??'не назначен')?></p>
<p><b>Шаги:</b><br><?=nl2br(h($bug['steps_to_reproduce']))?></p><p><b>Ожидаемый результат:</b><br><?=nl2br(h($bug['expected_result']))?></p><p><b>Фактический результат:</b><br><?=nl2br(h($bug['actual_result']))?></p>
<?php if(can_edit_bug($bug)):?><a href="edit_bug.php?id=<?=$id?>">Редактировать карточку</a><?php endif;?></div>
<div class="box"><h3>Вложения</h3>
<?php if($attachments->rowCount()): ?>
<ul><?php foreach($attachments as $file): ?>
<li><a href="download_attachment.php?id=<?=$file['attachment_id']?>"><?=h($file['original_name'])?></a>
— <?=number_format($file['file_size']/1024,1,',',' ')?> КБ · <?=h($file['uploaded_at'])?></li>
<?php endforeach; ?></ul>
<?php else: ?><p>К этому дефекту файлы пока не прикреплены.</p><?php endif; ?>
</div>
<?php if($role==='admin'):?><div class="box"><h3>Назначить исполнителя</h3><form method="post"><select name="assignee_id"><option value="0">Не назначен</option><?php foreach($users as $u):?><option value="<?=$u['id']?>" <?=$bug['assignee_id']==$u['id']?'selected':''?>><?=h($u['name'])?></option><?php endforeach;?></select><button name="assign">Сохранить назначение</button></form></div><?php endif;?>
<?php if($role==='admin'||($role==='developer'&&(int)$bug['assignee_id']===(int)$_SESSION['user_id'])):?><div class="box"><h3>Изменить статус</h3><form method="post"><select name="status"><?php foreach(['New','Assigned','In Progress','Fixed','Closed','Reopened'] as $v):?><option <?=$bug['status']===$v?'selected':''?>><?=$v?></option><?php endforeach;?></select><button name="update_status">Обновить статус</button></form></div><?php endif;?>
<div class="box"><h3>Комментарии</h3><?php foreach($comments as $c):?><p><b><?=h($c['name'])?></b> <small><?=h($c['created_at'])?></small><br><?=nl2br(h($c['body']))?></p><?php endforeach;?><form method="post"><textarea name="body" rows="3" required placeholder="Ваш комментарий"></textarea><button name="add_comment">Добавить комментарий</button></form></div>
<div class="box"><h3>История изменений (аудит)</h3><?php foreach($history as $hrow):?><p><small><?=h($hrow['changed_at'])?> · <?=h($hrow['name'])?></small><br><?=h($hrow['field'])?>: «<?=h($hrow['old_val'])?>» → «<?=h($hrow['new_val'])?>»</p><?php endforeach;?></div></html>