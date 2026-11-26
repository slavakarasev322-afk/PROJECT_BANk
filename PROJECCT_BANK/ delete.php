<?php
require 'db.php';

// Удаляем пользователя с ID 1
$stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
$stmt->execute([1]);

echo "Пользователь с ID 1 удален!";
?>