<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$error = ''; $success = '';

// Получаем категории для выпадающего списка
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = $_POST['category_id'] ?? '';

    if (empty($title) || empty($description) || empty($category_id)) {
        $error = "Заполните все поля";
    } else {
        $stmt = $pdo->prepare("INSERT INTO offers (user_id, category_id, title, description, status) VALUES (?, ?, ?, ?, 'active')");
        if ($stmt->execute([$_SESSION['user_id'], $category_id, $title, $description])) {
            $success = "Объявление успешно создано! <a href='view_offers.php'>Перейти в каталог</a>";
        } else {
            $error = "Ошибка при создании";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Создать объявление</title></head>
<body style="font-family: sans-serif; max-width: 500px; margin: 50px auto;">
    <h2>Создать предложение</h2>
    <a href="index.php">← На главную</a>
    
    <?php if ($error): ?><p style="color:red;"><?= $error ?></p><?php endif; ?>
    <?php if ($success): ?><p style="color:green;"><?= $success ?></p><?php endif; ?>

    <form method="POST">
        <p>Заголовок:<br><input type="text" name="title" required style="width:100%;"></p>
        <p>Категория:<br>
            <select name="category_id" required style="width:100%;">
                <option value="">Выберите категорию</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>Описание:<br><textarea name="description" required style="width:100%; height:100px;"></textarea></p>
        <button type="submit" style="padding:10px 20px;">Создать</button>
    </form>
</body>
</html>