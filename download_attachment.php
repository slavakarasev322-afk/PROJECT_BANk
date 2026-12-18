<?php
session_start();
require 'db.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT original_name, stored_name, mime_type
    FROM bug_attachments WHERE attachment_id = ?");
$stmt->execute([$id]);
$file = $stmt->fetch();

if (!$file) { http_response_code(404); exit('Файл не найден.'); }
$path = __DIR__ . '/uploads/bug_attachments/' . basename($file['stored_name']);
if (!is_file($path)) { http_response_code(404); exit('Файл отсутствует на сервере.'); }

$name = str_replace(["\r", "\n", '"'], '', $file['original_name']);
header('X-Content-Type-Options: nosniff');
header('Content-Type: ' . $file['mime_type']);
header('Content-Length: ' . filesize($path));
header("Content-Disposition: attachment; filename=\"attachment\"; filename*=UTF-8''" . rawurlencode($name));
readfile($path);
exit;
