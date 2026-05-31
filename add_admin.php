<?php
require_once 'db.php';

// Задайте желаемый логин и пароль
$username = 'admin';
$plainPassword = 'admin123';

// Генерируем хеш
$hash = password_hash($plainPassword, PASSWORD_DEFAULT);

try {
    // Удаляем старого админа с таким же логином (если есть)
    $pdo->prepare("DELETE FROM admins WHERE username = ?")->execute([$username]);
    
    // Вставляем нового
    $stmt = $pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)");
    $stmt->execute([$username, $hash]);
    
    echo "Администратор '$username' успешно добавлен. Пароль: $plainPassword<br>";
    echo "Хеш: $hash<br>";
    echo "<a href='/admin/login.php'>Перейти к входу в админку</a>";
} catch (PDOException $e) {
    echo "Ошибка: " . $e->getMessage();
}
