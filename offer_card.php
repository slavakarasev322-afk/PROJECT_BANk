<?php
session_start();
require 'db.php';

// Проверка сессии
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? 0;

// Получаем публикацию
$stmt = $pdo->prepare("
    SELECT offers.*, users.name as author, categories.name as category_name 
    FROM offers 
    JOIN users ON offers.user_id = users.id 
    JOIN categories ON offers.category_id = categories.id 
    WHERE offers.id = ?
");
$stmt->execute([$id]);
$offer = $stmt->fetch();

if (!$offer) {
    http_response_code(404);
    die("Публикация не найдена.");
}

// Обработка удаления (DELETE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_offer'])) {
    // Проверка автора (чужая -> 403)
    if ($offer['user_id'] != $_SESSION['user_id']) {
        http_response_code(403);
        die("403 Forbidden: Вы не можете удалять чужие записи.");
    }

    $delStmt = $pdo->prepare("DELETE FROM offers WHERE id = ? AND user_id = ?");
    $delStmt->execute([$id, $_SESSION['user_id']]);

    header("Location: view_offers.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Карточка публикации</title>
</head>
<body style="font-family: sans-serif; max-width: 700px; margin: 50px auto;">
    <a href="view_offers.php">← В каталог</a>
    <h2><?= htmlspecialchars($offer['title']) ?></h2>
    <p><span style="background:#ddd; padding:2px 5px;"><?= htmlspecialchars($offer['category_name']) ?></span></p>
    <p><b>Автор:</b> <?= htmlspecialchars($offer['author']) ?></p>
    <p><b>Дата:</b> <?= date('d.m.Y H:i', strtotime($offer['created_at'])) ?></p>
    <hr>
    <p><?= nl2br(htmlspecialchars($offer['description'])) ?></p>
    <hr>

    <?php if ($offer['user_id'] == $_SESSION['user_id']): ?>
        <a href="edit_offer.php?id=<?= $offer['id'] ?>" style="padding:5px 10px; background:#ffc107; text-decoration:none; color:#000;">Редактировать</a>
        
        <form method="POST" style="display:inline;" onsubmit="return confirm('Вы уверены, что хотите удалить эту запись?');">
            <button type="submit" name="delete_offer" style="padding:5px 10px; background:#dc3545; color:white; border:none; cursor:pointer;">Удалить</button>
        </form>
    <?php else: ?>
        <p style="color: gray; font-size: 14px;">Это чужая публикация — редактирование и удаление недоступны.</p>
    <?php endif; ?>
</body>
</html>