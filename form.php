


<?php

ini_set('display_errors', 1);
error_reporting(E_ALL);
session_start();
require 'db.php';

// Функции для чтения cookies (для повторного заполнения)
$get      = fn($key) => isset($_COOKIE[$key]) ? htmlspecialchars($_COOKIE[$key]) : '';
$getArray = fn($key) => isset($_COOKIE[$key]) ? json_decode($_COOKIE[$key], true) : [];

// Обработка POST-запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Функция для получения JSON (AJAX)
    function getJsonInput(): ?array {
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($ct, 'application/json') === 0) {
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true);
            return is_array($data) ? $data : null;
        }
        return null;
    }

    $json   = getJsonInput();
    $isAJAX = $json !== null;
    $input  = $json ?? $_POST;

    // Приводим languages к массиву
    $input['languages'] = isset($input['languages']) ? (array)$input['languages'] : [];

    $errors      = [];
    $errorFields = [];

    // --- Валидация ---
    // ФИО (три слова, кириллица/латиница)
    if (empty($input['name'])) {
        $errors[] = "Поле ФИО обязательно для заполнения.";
        $errorFields[] = 'name';
    } elseif (!preg_match("/^[\p{L}]+\s[\p{L}]+\s[\p{L}]+$/u", $input['name'])) {
        $errors[] = "ФИО должно содержать ровно три слова (Иванов Иван Иванович).";
        $errorFields[] = 'name';
    }

    // Телефон (+ и цифры)
    if (empty($input['phone'])) {
        $errors[] = "Поле Телефон обязательно для заполнения.";
        $errorFields[] = 'phone';
    } elseif (!preg_match("/^\+[0-9]{1,15}$/", $input['phone'])) {
        $errors[] = "Телефон должен начинаться с '+' и содержать только цифры.";
        $errorFields[] = 'phone';
    }

    // Email
    if (empty($input['email'])) {
        $errors[] = "Поле E-mail обязательно для заполнения.";
        $errorFields[] = 'email';
    } elseif (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Некорректный формат E-mail.";
        $errorFields[] = 'email';
    } else {
        // Проверяем, не занят ли email в users (если нужно)
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$input['email']]);
        if ($check->fetch()) {
            $errors[] = "Этот email уже зарегистрирован.";
            $errorFields[] = 'email';
        }
    }

    // Дата рождения и возраст
    if (empty($input['dob'])) {
        $errors[] = "Поле Дата рождения обязательно для заполнения.";
        $errorFields[] = 'dob';
    } else {
        $dobObj = DateTime::createFromFormat('Y-m-d', $input['dob']);
        if (!$dobObj || $dobObj->format('Y-m-d') !== $input['dob']) {
            $errors[] = "Некорректный формат даты.";
            $errorFields[] = 'dob';
        } elseif ((new DateTime())->diff($dobObj)->y < 18) {
            $errors[] = "Вы должны быть старше 18 лет.";
            $errorFields[] = 'dob';
        }
    }

    // Пол
    if (empty($input['gender'])) {
        $errors[] = "Поле Пол обязательно для заполнения.";
        $errorFields[] = 'gender';
    } elseif (!in_array($input['gender'], ['male', 'female'])) {
        $errors[] = "Некорректное значение пола.";
        $errorFields[] = 'gender';
    }

    // Языки
    if (empty($input['languages'])) {
        $errors[] = "Выберите хотя бы один язык программирования.";
        $errorFields[] = 'languages';
    }

    // Согласие с контрактом
    if (!isset($input['contract'])) {
        $errors[] = "Необходимо ознакомиться с контрактом.";
        $errorFields[] = 'contract';
    }

    // Если есть ошибки – сохраняем в cookies и редиректим
    if ($errors) {
        setcookie('errors', json_encode($errors), time()+3600, '/');
        setcookie('error_fields', json_encode($errorFields), time()+3600, '/');
        foreach (['name','phone','email','dob','gender','bio'] as $f) {
            setcookie($f, $input[$f] ?? '', time()+3600, '/');
        }
        setcookie('languages', json_encode($input['languages']), time()+3600, '/');
        setcookie('contract', $input['contract'] ?? '', time()+3600, '/');

        if ($isAJAX) {
            echo json_encode(['success' => false, 'redirect_url' => '/project/index.php']);
            exit;
        }
        header('Location: index.php');
        exit;
    }

    // --- Нет ошибок – сохраняем ---
    try {
        $pdo->beginTransaction();

        // 1. Вставляем в application
        // Если в таблице application нет колонок phone, dob, gender, bio – уберите их из запроса
        $stmtApp = $pdo->prepare("
            INSERT INTO application (name, email, phone, dob, gender, bio, created_at)
            VALUES (:name, :email, :phone, :dob, :gender, :bio, NOW())
        ");
        $stmtApp->execute([
            ':name'   => $input['name'],
            ':email'  => $input['email'],
            ':phone'  => $input['phone'],
            ':dob'    => $input['dob'],
            ':gender' => $input['gender'],
            ':bio'    => $input['bio'] ?? ''
        ]);
        $appId = $pdo->lastInsertId();

 

        // 3. Генерируем пароль для пользователя
        $rawPassword = bin2hex(random_bytes(4)); // например, "a1b2c3d4"
        $passwordHash = password_hash($rawPassword, PASSWORD_DEFAULT);

        // 4. Вставляем в users (поля из вашей таблицы)
        // Обратите внимание: full_name – это ФИО, contract_agreed = 1
        $stmtUser = $pdo->prepare("
            INSERT INTO users (full_name, phone, email, birth_date, gender, biography, contract_agreed, created_at)
            VALUES (:full_name, :phone, :email, :birth_date, :gender, :biography, 1, NOW())
        ");
        $stmtUser->execute([
            ':full_name'  => $input['name'],
            ':phone'      => $input['phone'],
            ':email'      => $input['email'],
            ':birth_date' => $input['dob'],
            ':gender'     => $input['gender'],
            ':biography'  => $input['bio'] ?? ''
        ]);
// 2. Сохраняем выбранные языки в application_languages
        $linkLang = $pdo->prepare("
            INSERT INTO user_languages (user_id, language_id)
            VALUES (:aid, (SELECT id FROM programming_languages WHERE name = :lang))
        ");
        foreach ($input['languages'] as $lang) {
            $linkLang->execute([':aid' => $appId, ':lang' => $lang]);
        }

        // (Опционально) если в users есть поле password_hash – добавьте его, иначе уберите
        // Если у вас в users нет поля password_hash – пропустите этот блок.
        // Ниже – пример добавления, если колонка есть:
        /*
        $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?")
            ->execute([$passwordHash, $input['email']]);
        */

        $pdo->commit();

        // Сохраняем логин (email) и пароль в cookies для показа пользователю
        setcookie('username', $input['email'], time()+3600, '/');
        setcookie('password', $rawPassword, time()+3600, '/');

        if ($isAJAX) {
            echo json_encode(['success' => true, 'redirect_url' => '/project/form.php']);
            exit;
        }
        header('Location: form.php');
        exit;

   } catch (Exception $e) {
    $pdo->rollBack();
    die("SQL Error: " . $e->getMessage());
}
}

// --- GET-запрос: показываем страницу с логином/паролем после успешной отправки ---
$password = $get('password');
setcookie('password', '', -1, '/'); // очищаем пароль после показа
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>Сохранение заявки</title>
    <style>
        body {
            margin: 0;
            background: #040613;
            color: #e0effd;
            font-family: Montserrat, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
            box-sizing: border-box;
        }
        .notification-container {
            background: #264d8f;
            border: 1px solid #ffffff;
            border-radius: 10px;
            padding: 25px;
            max-width: 400px;
            width: 100%;
            text-align: center;
        }
        .notification-title {
            margin: 0 0 15px;
            color: #5c9669;
            font-size: 1.8em;
        }
        .credentials {
            background: #2c2c2c;
            border: 1px solid #aed7fd;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .credential-value {
            color: #ffffff;
        }
        .buttons {
            background: #f14d34;
            color: #ffffff;
            border: none;
            border-radius: 5px;
            padding: 12px 20px;
            font-family: Montserrat, sans-serif;
            font-size: 1em;
            cursor: pointer;
            transition: background 0.25s ease;
        }
        .buttons:hover {
            background: #d13f2e;
        }
    </style>
</head>
<body>
<div class="notification-container">
    <h2 class="notification-title">Заявка успешно сохранена!</h2>
    <div class="credentials">
        <p>Ваш логин: <strong class="credential-value"><?= htmlspecialchars($get('username')) ?></strong></p>
        <p>Ваш пароль: <strong class="credential-value"><?= htmlspecialchars($password) ?></strong></p>
    </div>
    <div class="credentials-note">
        <p>Сохраните эти данные для редактирования вашего профиля.</p>
        <form action="login.php" method="GET">
            <input type="submit" value="Перейти к входу" class="buttons">
        </form>
    </div>
</div>
</body>
</html>
