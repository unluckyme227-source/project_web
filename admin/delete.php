<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    header('Location: index.php');
    exit;
}

// Получаем application_id пользователя (чтобы удалить связанного пользователя)
$stmt = $pdo->prepare("SELECT id FROM application WHERE id = ?");
$stmt->execute([$id]);
if (!$stmt->fetch()) {
    header('Location: index.php');
    exit;
}

// Удаляем в транзакции
try {
    $pdo->beginTransaction();
    // Сначала удаляем связку языков
    $pdo->prepare("DELETE FROM application_languages WHERE application_id = ?")->execute([$id]);
    // Удаляем пользователя (если есть)
    $pdo->prepare("DELETE FROM users WHERE application_id = ?")->execute([$id]);
    // Удаляем заявку
    $pdo->prepare("DELETE FROM application WHERE id = ?")->execute([$id]);
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    // Можно записать ошибку в лог, но для простоты просто редирект с сообщением
    $_SESSION['delete_error'] = $e->getMessage();
}
header('Location: index.php');
exit;
?>
