<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

// Обработка отправки заявки (Критерий 4)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['leave_request'])) {
    $offer_id = $_POST['offer_id'];
    $message = trim($_POST['message']);
    
    if (!empty($message)) {
        // Проверяем, не своя ли это заявка
        $check = $pdo->prepare("SELECT user_id FROM offers WHERE id = ?");
        $check->execute([$offer_id]);
        $offer_owner = $check->fetchColumn();

        if ($offer_owner == $_SESSION['user_id']) {
            $msg_error = "Вы не можете оставить заявку на свое объявление.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO requests (offer_id, user_id, message) VALUES (?, ?, ?)");
            $stmt->execute([$offer_id, $_SESSION['user_id'], $message]);
            $msg_success = "Заявка успешно отправлена!";
        }
    }
}

// Поиск и фильтр (Критерий 3)
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';

$sql = "SELECT offers.*, users.name as author, categories.name as category_name 
        FROM offers 
        JOIN users ON offers.user_id = users.id 
        JOIN categories ON offers.category_id = categories.id 
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (offers.title LIKE ? OR offers.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($category_filter) {
    $sql .= " AND offers.category_id = ?";
    $params[] = $category_filter;
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$offers = $stmt->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Каталог</title></head>
<body style="font-family: sans-serif; max-width: 800px; margin: 50px auto;">
    <h2>Каталог предложений</h2>
    <a href="index.php">← На главную</a> | <a href="create_offer.php">+ Создать объявление</a>

    <?php if (isset($msg_success)): ?><p style="color:green;"><?= $msg_success ?></p><?php endif; ?>
    <?php if (isset($msg_error)): ?><p style="color:red;"><?= $msg_error ?></p><?php endif; ?>

    <!-- Форма поиска -->
    <form method="GET" style="margin: 20px 0; padding: 15px; background: #f0f0f0;">
        <input type="text" name="search" placeholder="Поиск по тексту..." value="<?= htmlspecialchars($search) ?>">
        <select name="category">
            <option value="">Все категории</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $category_filter == $cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Искать</button>
    </form>

    <!-- Список объявлений -->
    <?php if (empty($offers)): ?>
        <p>Ничего не найдено.</p>
    <?php else: ?>
        <?php foreach ($offers as $offer): ?>
            <div style="border: 1px solid #ccc; padding: 15px; margin-bottom: 15px; border-radius: 5px;">
                <h3><?= htmlspecialchars($offer['title']) ?> <span style="font-size:12px; background:#ddd; padding:2px 5px;"><?= htmlspecialchars($offer['category_name']) ?></span></h3>
                <p><?= nl2br(htmlspecialchars($offer['description'])) ?></p>
                <small>Автор: <?= htmlspecialchars($offer['author']) ?></small>
                
                <?php if ($offer['user_id'] != $_SESSION['user_id']): ?>
                    <form method="POST" style="margin-top: 10px;">
                        <input type="hidden" name="offer_id" value="<?= $offer['id'] ?>">
                        <input type="text" name="message" placeholder="Ваше сообщение автору" required style="width: 70%;">
                        <button type="submit" name="leave_request">Откликнуться</button>
                    </form>
                <?php else: ?>
                    <p style="color: gray; font-size: 12px;">Это ваше объявление.</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>