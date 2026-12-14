<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'] ?? 0;
$error = '';

$stmt = $pdo->prepare("SELECT * FROM offers WHERE id = ?");
$stmt->execute([$id]);
$offer = $stmt->fetch();

if (!$offer) {
    die("Публикация не найдена.");
}

// Проверка автора (Update только своих записей; чужая -> 403)
if ($offer['user_id'] != $_SESSION['user_id']) {
    http_response_code(403);
    die("403 Forbidden: Вы не можете редактировать чужие записи.");
}

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = $_POST['category_id'] ?? '';

    // Валидация
    if (empty($title) || empty($description) || empty($category_id)) {
        $error = "Все поля обязательны для заполнения.";
    } else {
        // Обновление (с проверкой автора в SQL)
        $upd = $pdo->prepare("
            UPDATE offers 
            SET title = ?, description = ?, category_id = ? 
            WHERE id = ? AND user_id = ?
        ");
        $upd->execute([$title, $description, $category_id, $id, $_SESSION['user_id']]);

        header("Location: offer_card.php?id=" . $id);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Редактирование</title></head>
<body style="font-family: sans-serif; max-width: 500px; margin: 50px auto;">
    <a href="offer_card.php?id=<?= $offer['id'] ?>">← Назад к карточке</a>
    <h2>Редактировать публикацию</h2>

    <?php if ($error): ?><p style="color:red;"><?= htmlspecialchars($error) ?></p><?php endif; ?>

    <form method="POST">
        <p>Заголовок:<br>
            <input type="text" name="title" value="<?= htmlspecialchars($offer['title']) ?>" required style="width:100%;">
        </p>
        <p>Категория:<br>
            <select name="category_id" required style="width:100%;">
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $offer['category_id'] == $cat['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>Описание:<br>
            <textarea name="description" required style="width:100%; height:100px;"><?= htmlspecialchars($offer['description']) ?></textarea>
        </p>
        <button type="submit" style="padding:10px 20px;">Сохранить изменения</button>
    </form>
</body>
</html>