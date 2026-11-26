<?php
session_start();
require 'db.php'; // Подключаем базу данных

// --- АВТОМАТИЧЕСКОЕ СОЗДАНИЕ ТАБЛИЦЫ (на случай, если schema.sql не сработал) ---
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
    ");
} catch (PDOException $e) {
    die("Ошибка при создании таблицы: " . $e->getMessage());
}
// -------------------------------------------------------------------------------

$error = '';
$success = '';

// Обработка формы
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // 1. Валидация
    if (empty($name) || empty($email) || empty($password)) {
        $error = "Все поля обязательны для заполнения";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Некорректный формат email";
    } elseif (strlen($password) < 6) {
        $error = "Пароль должен содержать минимум 6 символов";
    } else {
        // 2. Проверка на дубликат
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $error = "Пользователь с таким email уже существует";
            } else {
                // 3. Хеширование и сохранение
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
                
                if ($stmt->execute([$name, $email, $password_hash])) {
                    $success = "Регистрация успешна! Теперь вы можете <a href='login.php'>войти</a>.";
                } else {
                    $error = "Ошибка при сохранении данных.";
                }
            }
        } catch (PDOException $e) {
            // Если произошла ошибка базы данных, показываем её
            $error = "Ошибка БД: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Регистрация</title>
    <style>
        body { font-family: sans-serif; max-width: 400px; margin: 50px auto; }
        .error { color: red; padding: 10px; border: 1px solid red; margin-bottom: 15px; }
        .success { color: green; padding: 10px; border: 1px solid green; margin-bottom: 15px; }
        input { width: 100%; padding: 8px; margin-top: 5px; }
        button { padding: 10px 20px; cursor: pointer; margin-top: 10px; }
    </style>
</head>
<body>
    <h2>Регистрация в MVP</h2>
    
    <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="success"><?= $success ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <p>
            <label>Имя:</label><br>
            <input type="text" name="name" required>
        </p>
        <p>
            <label>Email:</label><br>
            <input type="email" name="email" required>
        </p>
        <p>
            <label>Пароль (мин. 6 символов):</label><br>
            <input type="password" name="password" required>
        </p>
        <button type="submit">Зарегистрироваться</button>
    </form>
    
    <p style="margin-top: 20px;">Уже есть аккаунт? <a href="login.php">Войти</a></p>
</body>
</html>