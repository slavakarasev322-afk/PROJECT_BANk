<?php
session_start();
require __DIR__ . '/db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
$name = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($name === '' || $email === '' || $password === '' || $passwordConfirm === '') {
        $error = 'Заполните все поля.';
    } elseif (strlen($name) > 480) {
        $error = 'Имя слишком длинное.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email.';
    } elseif (strlen($password) < 8) {
        $error = 'Пароль должен содержать не менее 8 символов.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Пароли не совпадают.';
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $name,
                $email,
                password_hash($password, PASSWORD_DEFAULT),
                'tester'
            ]);

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['role'] = 'tester';

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000' || str_contains(strtolower($e->getMessage()), 'unique')) {
                $error = 'Пользователь с таким email уже зарегистрирован.';
            } else {
                error_log('[BugHunter registration] ' . $e->getMessage());
                $error = 'Не удалось создать аккаунт. Попробуйте позже.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Регистрация — BugHunter</title>
    <style>
        body { font-family: Arial, sans-serif; max-width: 420px; margin: 48px auto; padding: 0 16px; }
        label { display: block; margin: 14px 0 6px; }
        input { box-sizing: border-box; width: 100%; padding: 10px; }
        button { margin-top: 18px; padding: 10px 18px; cursor: pointer; }
        .error { color: #b00020; padding: 10px; border: 1px solid currentColor; }
    </style>
</head>
<body>
    <h1>Регистрация в BugHunter</h1>
    <?php if ($error !== ''): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post" action="register.php">
        <label for="name">Имя</label>
        <input id="name" type="text" name="name" maxlength="120" autocomplete="name" required
               value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
        <label for="email">Email</label>
        <input id="email" type="email" name="email" autocomplete="email" required
               value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
        <label for="password">Пароль (не менее 8 символов)</label>
        <input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>
        <label for="password_confirm">Повторите пароль</label>
        <input id="password_confirm" type="password" name="password_confirm" minlength="8" autocomplete="new-password" required>
        <button type="submit">Зарегистрироваться</button>
    </form>
    <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>
</body>
</html>
