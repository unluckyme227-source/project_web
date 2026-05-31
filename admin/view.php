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

// Получаем данные заявки и пользователя
$stmt = $pdo->prepare("
    SELECT a.*, a.email as username 
    FROM application a
    WHERE a.id = ?
");
$stmt->execute([$id]);
$app = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$app) {
    header('Location: index.php');
    exit;
}

// Получаем выбранные языки
$langStmt = $pdo->prepare("
    SELECT l.name FROM application_languages al
    JOIN languages l ON al.language_id = l.id
    WHERE al.application_id = ?
");
$langStmt->execute([$id]);
$languages = $langStmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Просмотр заявки #<?= $id ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            background: #040613;
            font-family: 'Montserrat', sans-serif;
            color: #e0effd;
            padding: 30px;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: #264d8f;
            border-radius: 10px;
            padding: 25px;
            border: 1px solid #ffffff;
        }
        h1 {
            color: #5c9669;
            margin-bottom: 20px;
        }
        .field {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #aed7fd;
        }
        .field-label {
            font-weight: bold;
            display: inline-block;
            width: 180px;
            color: #aed7fd;
        }
        .field-value {
            display: inline-block;
        }
        .actions {
            margin-top: 25px;
            display: flex;
            gap: 15px;
        }
        .btn {
            background: #5c9669;
            padding: 10px 20px;
            text-decoration: none;
            color: white;
            border-radius: 5px;
            display: inline-block;
        }
        .btn-edit {
            background: #f14d34;
        }
        .btn-back {
            background: #1a3a5e;
        }
        @media (max-width: 600px) {
            .field-label {
                display: block;
                width: auto;
                margin-bottom: 5px;
            }
            .field-value {
                display: block;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Заявка №<?= $app['id'] ?></h1>
    <div class="field"><span class="field-label">ФИО:</span> <span class="field-value"><?= htmlspecialchars($app['name']) ?></span></div>
    <div class="field"><span class="field-label">Телефон:</span> <span class="field-value"><?= htmlspecialchars($app['phone']) ?></span></div>
    <div class="field"><span class="field-label">Email:</span> <span class="field-value"><?= htmlspecialchars($app['email']) ?></span></div>
    <div class="field"><span class="field-label">Дата рождения:</span> <span class="field-value"><?= htmlspecialchars($app['dob']) ?></span></div>
    <div class="field"><span class="field-label">Пол:</span> <span class="field-value"><?= $app['gender'] === 'male' ? 'Мужской' : 'Женский' ?></span></div>
    <div class="field"><span class="field-label">Языки программирования:</span> <span class="field-value"><?= htmlspecialchars(implode(', ', $languages)) ?></span></div>
    <div class="field"><span class="field-label">Биография:</span> <span class="field-value"><?= nl2br(htmlspecialchars($app['bio'])) ?></span></div>
    <div class="field"><span class="field-label">Логин пользователя:</span> <span class="field-value"><?= htmlspecialchars($app['username'] ?? '—') ?></span></div>
    <div class="actions">
        <a href="edit.php?id=<?= $app['id'] ?>" class="btn btn-edit">Редактировать</a>
        <a href="index.php" class="btn btn-back">Назад к списку</a>
    </div>
</div>
</body>
</html>
