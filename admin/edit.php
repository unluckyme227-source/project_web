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

// Получаем текущие данные
$stmt = $pdo->prepare("SELECT * FROM application WHERE id = ?");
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
$selectedLangs = $langStmt->fetchAll(PDO::FETCH_COLUMN);

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = $_POST;
    $input['languages'] = isset($input['languages']) ? (array)$input['languages'] : [];

    // Валидация (аналогично пользовательской, но без проверки возраста)
    if (empty($input['name']) || !preg_match("/^[a-zA-Zа-яА-ЯёЁ]+\s[a-zA-Zа-яА-ЯёЁ]+\s[a-zA-Zа-яА-ЯёЁ]+$/u", $input['name'])) {
        $errors[] = "ФИО должно содержать ровно три слова (Иванов Иван Иванович)";
    }
    if (empty($input['phone']) || !preg_match("/^\+[0-9]{1,15}$/", $input['phone'])) {
        $errors[] = "Телефон должен начинаться с '+' и содержать только цифры";
    }
    if (empty($input['email']) || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Некорректный email";
    }
    if (empty($input['dob'])) {
        $errors[] = "Дата рождения обязательна";
    } else {
        $dobObj = DateTime::createFromFormat('Y-m-d', $input['dob']);
        if (!$dobObj || $dobObj->format('Y-m-d') !== $input['dob']) {
            $errors[] = "Неверный формат даты";
        }
        // Возраст не проверяем (админ может редактировать)
    }
    if (empty($input['gender'])) {
        $errors[] = "Выберите пол";
    }
    if (empty($input['languages'])) {
        $errors[] = "Выберите хотя бы один язык";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $upd = $pdo->prepare("
                UPDATE application 
                SET name=?, phone=?, email=?, dob=?, gender=?, bio=?
                WHERE id=?
            ");
            $upd->execute([
                $input['name'], $input['phone'], $input['email'],
                $input['dob'], $input['gender'], $input['bio'] ?? '', $id
            ]);

            // Обновляем языки
            $pdo->prepare("DELETE FROM application_languages WHERE application_id = ?")->execute([$id]);
            $link = $pdo->prepare("
                INSERT INTO application_languages (application_id, language_id)
                VALUES (?, (SELECT id FROM languages WHERE name = ?))
            ");
            foreach ($input['languages'] as $lang) {
                $link->execute([$id, $lang]);
            }
            $pdo->commit();
            $success = true;
            // Обновляем $app для отображения новых значений в форме
            $app = array_merge($app, $input);
            $selectedLangs = $input['languages'];
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = "Ошибка сохранения: " . $e->getMessage();
        }
    }
}

// Получаем список всех языков
$allLangs = $pdo->query("SELECT name FROM languages ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Редактирование заявки #<?= $id ?></title>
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
        .success-message {
            background: #5c9669;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .error-message {
            background: #f14d34;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        .form-label {
            display: block;
            margin-bottom: 5px;
            color: #aed7fd;
        }
        .form-input, select, textarea {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #aed7fd;
            background: #040613;
            color: white;
            font-family: inherit;
        }
        .radio-group {
            display: flex;
            gap: 20px;
        }
        .radio-label {
            display: flex;
            align-items: center;
            gap: 5px;
        }
        select[multiple] {
            height: 120px;
        }
        .buttons {
            background: #f14d34;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1em;
            margin-right: 10px;
        }
        .btn-back {
            background: #1a3a5e;
            text-decoration: none;
            display: inline-block;
            padding: 10px 20px;
            border-radius: 5px;
            color: white;
        }
    </style>
</head>
<body>
<div class="container">
    <h1>Редактирование заявки #<?= $id ?></h1>
    <?php if ($success): ?>
        <div class="success-message">Изменения сохранены!</div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $err): ?>
            <div class="error-message"><?= htmlspecialchars($err) ?></div>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label class="form-label">ФИО</label>
            <input type="text" name="name" value="<?= htmlspecialchars($app['name']) ?>" class="form-input" required>
        </div>
        <div class="form-group">
            <label class="form-label">Телефон</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($app['phone']) ?>" class="form-input" required>
        </div>
        <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($app['email']) ?>" class="form-input" required>
        </div>
        <div class="form-group">
            <label class="form-label">Дата рождения</label>
            <input type="date" name="dob" value="<?= htmlspecialchars($app['dob']) ?>" class="form-input" required>
        </div>
        <div class="form-group">
            <label class="form-label">Пол</label>
            <div class="radio-group">
                <label class="radio-label"><input type="radio" name="gender" value="male" <?= $app['gender'] === 'male' ? 'checked' : '' ?>> Мужской</label>
                <label class="radio-label"><input type="radio" name="gender" value="female" <?= $app['gender'] === 'female' ? 'checked' : '' ?>> Женский</label>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Языки программирования</label>
            <select name="languages[]" multiple class="form-input">
                <?php foreach ($allLangs as $lang): ?>
                    <option value="<?= htmlspecialchars($lang) ?>" <?= in_array($lang, $selectedLangs) ? 'selected' : '' ?>><?= htmlspecialchars($lang) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label class="form-label">Биография</label>
            <textarea name="bio" rows="5" class="form-input"><?= htmlspecialchars($app['bio']) ?></textarea>
        </div>
        <div class="form-group">
            <button type="submit" class="buttons">Сохранить</button>
            <a href="index.php" class="btn-back">Отмена</a>
        </div>
    </form>
</div>
</body>
</html>
