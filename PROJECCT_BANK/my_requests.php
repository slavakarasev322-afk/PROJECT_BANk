<?php
session_start();
require 'db.php';
ini_set('display_errors', 1); // Для отладки

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

// Обработка изменения статуса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $request_id = $_POST['request_id'];
    $new_status = $_POST['status'];
    
    $stmt = $pdo->prepare("
        UPDATE requests 
        SET status = ? 
        WHERE id = ? AND offer_id IN (SELECT id FROM offers WHERE user_id = ?)
    ");
    $stmt->execute([$new_status, $request_id, $_SESSION['user_id']]);
}

// Получаем заявки
$stmt = $pdo->prepare("
    SELECT requests.*, offers.title, offers.user_id as author_id, users.name as requester_name, users.email as requester_email 
    FROM requests 
    JOIN offers ON requests.offer_id = offers.id 
    JOIN users ON requests.user_id = users.id 
    WHERE offers.user_id = ?
    ORDER BY requests.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$requests = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Мои заявки</title></head>
<body style="font-family: sans-serif; max-width: 800px; margin: 50px auto;">
    <h2>Заявки на мои объявления</h2>
    <a href="index.php">← На главную</a> | <a href="view_offers.php">В каталог</a>

    <!-- Отладочный вывод: сколько заявок найдено -->
    <p style="color: blue;"><small>Найдено заявок в БД: <?= count($requests) ?></small></p>

    <?php if (empty($requests)): ?>
        <p>Пока нет заявок на ваши объявления.</p>
        <p><i>(Проверьте, есть ли записи в таблице requests в вашей БД)</i></p>
    <?php else: ?>
        <?php foreach ($requests as $req): ?>
            <div style="border: 1px solid #ccc; padding: 15px; margin-bottom: 15px;">
                <h4>Объявление: <?= htmlspecialchars($req['title']) ?></h4>
                <p><b>От кого:</b> <?= htmlspecialchars($req['requester_name']) ?> (<?= htmlspecialchars($req['requester_email']) ?>)</p>
                <p><b>Сообщение:</b> <?= nl2br(htmlspecialchars($req['message'])) ?></p>
                <p><b>Статус:</b> <span style="font-weight:bold; color: <?= $req['status'] == 'pending' ? 'orange' : ($req['status'] == 'accepted' ? 'green' : 'red') ?>;"><?= $req['status'] ?></span></p>
                
                <?php if ($req['status'] == 'pending'): ?>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                        <input type="hidden" name="status" value="accepted">
                        <button type="submit" name="update_status" style="color:green; cursor:pointer;">Принять</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                        <input type="hidden" name="status" value="rejected">
                        <button type="submit" name="update_status" style="color:red; cursor:pointer;">Отклонить</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>