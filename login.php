<?php
session_start();
require 'db.php';

// Если пользователь уже авторизован, перенаправляем на главную
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Введите email и пароль";
    } else {
        // Ищем пользователя по email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Проверка пароля (Слайд 10)
        if ($user && password_verify($password, $user['password_hash'])) {
            // Успешный вход - создаем сессию
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role'] = $user['role'] ?? 'tester';
            
            // Перенаправляем на защищенную страницу
            header("Location: index.php");
            exit;
        } else {
            $error = "Неверный email или пароль";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход</title>
    <style>body { font-family: sans-serif; max-width: 400px; margin: 50px auto; }</style>
</head>
<body>
    <h2>Вход в систему</h2>
    
    <?php if ($error): ?>
        <p style="color: red; padding: 10px; border: 1px solid red;"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST" action="">
        <p>
            <label>Email:</label><br>
            <input type="email" name="email" required style="width: 100%; padding: 8px;">
        </p>
        <p>
            <label>Пароль:</label><br>
            <input type="password" name="password" required style="width: 100%; padding: 8px;">
        </p>
        <button type="submit" style="padding: 10px 20px; cursor: pointer;">Войти</button>
    </form>
    <p>Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
</body>
</html>