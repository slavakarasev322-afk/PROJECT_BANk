<?php
session_start();
require 'db.php';

// Проверка авторизации (Критерий 6)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Главная страница MVP</title>
    <style>
        body { font-family: sans-serif; max-width: 600px; margin: 50px auto; }
        .menu { list-style: none; padding: 0; }
        .menu li { margin-bottom: 10px; }
        .menu a { display: block; padding: 10px; background: #e0e0e0; text-decoration: none; color: #333; border-radius: 5px; }
        .menu a:hover { background: #d0d0d0; }
        .logout { color: red; background: #ffe0e0 !important; }
    </style>
</head>
<body>
    <h2>Добро пожаловать, <?= htmlspecialchars($_SESSION['user_name']) ?>!</h2>
    <p>Вы успешно авторизовались в системе.</p>
    
    <hr style="margin: 30px 0;">

    <h3>Меню проекта:</h3>
    <ul class="menu">
        <li><a href="projects.php">🧩 Проекты BugHunter</a></li>
        <li><a href="bugs.php">🐞 Реестр дефектов</a></li>
        <li><a href="create_bug.php">➕ Зарегистрировать дефект</a></li>
        <li><a href="role_matrix.php">📋 Роли и требования ПЗ №13</a></li>
        <li><a href="database_check.php">🗄️ Проверка БД и PDO (ПЗ №14)</a></li>
        <hr>
        <!-- Существующий модуль объявлений сохранён -->
        <li><a href="view_offers.php">🔍 Каталог предложений и поиск</a></li>
        
        <!-- Критерий 2: Создание объявления -->
        <li><a href="create_offer.php">➕ Создать новое объявление</a></li>
        
        <!-- Критерии 4, 5: Просмотр своих заявок и управление ими -->
        <li><a href="my_requests.php">📩 Заявки на мои объявления</a></li>
        
        <!-- Личный кабинет (Слайд 7) -->
        <li><a href="profile.php">👤 Мой профиль (Личный кабинет)</a></li>
        
        <hr>
        
        <li><a href="logout.php" class="logout">🚪 Выйти из аккаунта</a></li>
    </ul>