<?php
session_start(); require 'db.php'; require_login();
$search=trim($_GET['q']??''); $status=$_GET['status']??''; $priority=$_GET['priority']??''; $project=(int)($_GET['project']??0);
$sql="SELECT b.*,p.code AS project_code,u.name AS author_name,a.name AS assignee_name FROM bugs b JOIN projects p ON p.project_id=b.project_id JOIN users u ON u.id=b.author_id LEFT JOIN users a ON a.id=b.assignee_id WHERE 1=1";
$args=[];
if($search!==''){$sql.=" AND (b.title LIKE ? OR b.description LIKE ?)";$args[]="%$search%";$args[]="%$search%";}
if($status!==''){$sql.=" AND b.status=?";$args[]=$status;}
if($priority!==''){$sql.=" AND b.priority=?";$args[]=$priority;}
if($project){$sql.=" AND b.project_id=?";$args[]=$project;}
$sql.=" ORDER BY b.created_at DESC";
$q=$pdo->prepare($sql);$q->execute($args);$bugs=$q->fetchAll();
$projects=$pdo->query("SELECT project_id,code,project_name FROM projects ORDER BY code")->fetchAll();
$statuses=['New','Assigned','In Progress','Fixed','Closed','Reopened'];$priorities=['Low','Medium','High','Critical'];
?>
<!doctype html><html lang="ru"><meta charset="utf-8"><title>Реестр дефектов</title><style>body{font:16px Arial;max-width:1000px;margin:35px auto}.card{border:1px solid #ddd;border-radius:8px;padding:14px;margin:12px 0}input,select{padding:8px;margin:4px}a{color:#0759a5}</style>
<h2>Реестр дефектов</h2><p><a href="index.php">← Главная</a> · <a href="create_bug.php">+ Новый дефект</a></p>
<form method="get"><input name="q" value="<?=h($search)?>" placeholder="Поиск по заголовку и описанию">
<select name="project"><option value="0">Все проекты</option><?php foreach($projects as $p):?><option value="<?=$p['project_id']?>" <?=$project===$p['project_id']?'selected':''?>><?=h($p['code'].' — '.$p['project_name'])?></option><?php endforeach;?></select>
<select name="status"><option value="">Все статусы</option><?php foreach($statuses as $v):?><option <?=$status===$v?'selected':''?>><?=h($v)?></option><?php endforeach;?></select>
<select name="priority"><option value="">Все приоритеты</option><?php foreach($priorities as $v):?><option <?=$priority===$v?'selected':''?>><?=h($v)?></option><?php endforeach;?></select><button>Фильтровать</button></form>
<?php foreach($bugs as $b):?><div class="card"><b><a href="bug.php?id=<?=$b['bug_id']?>">BH-<?=str_pad($b['bug_id'],3,'0',STR_PAD_LEFT)?> · <?=h($b['title'])?></a></b><p><?=h($b['project_code'])?> · <?=h($b['status'])?> · Severity: <?=h($b['severity'])?> · Priority: <?=h($b['priority'])?></p><small>Автор: <?=h($b['author_name'])?> · Исполнитель: <?=h($b['assignee_name']??'не назначен')?></small></div><?php endforeach;?>
<?php if(!$bugs):?><p>По заданным условиям дефекты не найдены.</p><?php endif;?></html>