<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

$pdo = get_pdo();
$new_hash = hash_password("admin123");
$stmt = $pdo->prepare("UPDATE users SET password_hash=? WHERE email=?");
$stmt->execute([$new_hash, "admin@example.com"]);
echo "Đã reset mật khẩu admin thành admin123";
