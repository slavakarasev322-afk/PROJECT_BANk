<?php
session_start();
require 'db.php';

// 1. Защита сессии (Критерий 6)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$success = '';
$error = '';

// 2. Обработка формы (POST) — сохранение изменений (Слайд 8, п. 2-4)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $bio = trim($_POST['bio'] ?? '');
    $skills = trim($_POST['skills'] ?? '');

    // Валидация (Слайд 8, п. 3)
    if (empty($name)) {
        $error = "Имя не может быть пустым";
    } else {
        // 3. Обновление в SQLite (Слайд 9)
        // ИСПОЛЬЗУЕМ $_SESSION['user_id'], а НЕ скрытое поле из формы!
        $stmt = $pdo->prepare("
            UPDATE users 
            SET name = ?, bio = ?, skills = ? 
            WHERE id = ?
        ");
        
        if ($stmt->execute([$name, $bio, $skills, $_SESSION['user_id']])) {
            $success = "Профиль успешно обновлен!";
            // Обновляем имя в сессии, чтобы оно сразу отобразилось в меню
            $_SESSION['user_name'] = $name;
        } else {
            $error = "Ошибка при обновлении профиля";
        }
    }
}

// 4. Получаем актуальные данные пользователя для формы (Слайд 8, п. 1)
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    die("Пользователь не найден.");
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Личный кабинет</title>
    <style>
        body { font-family: sans-serif; max-width: 600px; margin: 50px auto; }
        .card { border: 1px solid #ccc; padding: 20px; border-radius: 8px; background: #f9f9f9; margin-bottom: 20px; }
        .card p { margin: 5px 0; }
        input, textarea { width: 100%; padding: 8px; margin-top: 5px; margin-bottom: 15px; box-sizing: border-box; }
        button { padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #0056b3; }
        .error { color: red; }
        .success { color: green; }
    </style>
</head>
<body>
    <a href="index.php">← На главную</a>
    <h2>Личный кабинет</h2>

    <!-- Карточка с текущей информацией (Слайд 7) -->
    <div class="card" style="background: #eef5ff;">
        <h3>Ваш профиль</h3>
        <p><b>Имя:</b> <?= htmlspecialchars($user['name']) ?></p>
        <p><b>Email:</b> <?= htmlspecialchars($user['email']) ?></p>
        <p><b>Дата регистрации:</b> <?= date('d.m.Y', strtotime($user['created_at'])) ?></p>
        <p><b>О себе:</b> <?= nl2br(htmlspecialchars($user['bio'] ?: 'Не заполнено')) ?></p>
        <p><b>Навыки:</b> <?= nl2br(htmlspecialchars($user['skills'] ?: 'Не заполнено')) ?></p>
    </div>

    <hr>

    <!-- Форма редактирования (Слайд 7: "Действия" -> "Редактировать") -->
    <h3>Редактировать профиль</h3>
    
    <?php if ($error): ?><p class="error"><?= $error ?></p><?php endif; ?>
    <?php if ($success): ?><p class="success"><?= $success ?></p><?php endif; ?>

    <form method="POST">
        <label>Имя:</label>
        <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>

        <label>О себе (bio):</label>
        <textarea name="bio" rows="3"><?= htmlspecialchars($user['bio']) ?></textarea>

        <label>Навыки (skills):</label>
        <textarea name="skills" rows="3"><?= htmlspecialchars($user['skills']) ?></textarea>

        <!-- ВАЖНО: здесь НЕТ скрытого поля user_id, как требует слайд 9 -->
        <button type="submit">Сохранить изменения</button>
    </form>
</body>
</html>