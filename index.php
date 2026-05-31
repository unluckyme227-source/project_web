<?php
session_start();
require 'db.php';

// Читаем ошибки и подсвечиваемые поля из cookies
$errors = isset($_COOKIE['errors']) ? json_decode($_COOKIE['errors'], true) : [];
$errorFields = isset($_COOKIE['error_fields']) ? json_decode($_COOKIE['error_fields'], true) : [];
$get = fn($key) => isset($_COOKIE[$key]) ? htmlspecialchars($_COOKIE[$key]) : '';
$getArray = fn($key) => isset($_COOKIE[$key]) ? json_decode($_COOKIE[$key], true) : [];

// Проверяем, авторизован ли пользователь (по сессии)
$userId = $_SESSION['user_id'] ?? null;
$userEmail = null;
$userAppId = null;
if ($userId) {
    $stmt = $pdo->prepare("SELECT email, application_id FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $userEmail = $user['email'];
        $userAppId = $user['application_id'];
    }
}

// Очищаем куки после чтения
foreach (['errors','error_fields','name','phone','email','dob','gender','languages','bio','contract'] as $c) {
    setcookie($c, '', time() - 3600, '/');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Drupal Coder - Поддержка сайтов</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.js" integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4=" crossorigin="anonymous"></script>
    <script src="main.js" defer></script>
    <script src="forma.js" defer></script>
    <style>
        /* Дополнительные стили для ошибок формы */
        .cookie-error-group {
            border: 2px solid #f14d34 !important;
        }
        .cookie-error-description {
            color: #f14d34;
            font-size: 0.8rem;
            margin-top: 5px;
        }
        .error-message {
            color: #f14d34;
            font-size: 0.9rem;
            margin-top: 5px;
        }
        .success-message {
            background: #5c9669;
            color: white;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
        }
        .admin-btn {
            background: #f14d34;
            color: white;
            text-decoration: none;
            display: inline-block;
            padding: 8px 15px;
            border-radius: 5px;
            margin-top: 15px;
            text-align: center;
        }
        .admin-btn:hover {
            background: #d13f2e;
        }
    </style>
</head>
<body>
    <!-- Ваш существующий header, секции (preview, competencies, advantages и т.д.) -->
    <!-- ... Весь ваш HTML-код до футера остаётся без изменений ... -->

    <footer class="footer">
        <div class="container">
            <section class="block clear" id="support">
                <div class="row">
                    <div class="col-md-6 col-xs-12 col-sm-6">
                        <div class="field ftp-56">
                            <div class="block-form-wrapper">
                                <div class="block-form-title">Оставить заявку на <br>поддержку сайта</div>
                                <div class="block-form-description">Срочно нужна поддержка сайта? Просто оставьте заявку и наш менеджер с вами свяжется!</div>
                                <div class="block-form-contacts">
                                    <ul>
                                        <li class="block-form-phone"><a href="tel:8800222-26-73">📞 8 800 222-26-73</a></li>
                                        <li class="block-form-email"><a href="mailto:sales@drupal-coding.com">✉️ info@drupal-coder.ru</a></li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6 col-xs-12 col-sm-6">
                        <div class="field form-container">
                            <?php if (!empty($errors)): ?>
                                <?php foreach ($errors as $err): ?>
                                    <div class="error-message"><?= htmlspecialchars($err) ?></div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <?php if (!$userId): ?>
                                <!-- Форма для незарегистрированного пользователя -->
                                <form class="contact-form" id="forma" method="post" action="form.php">
                                    <div class="form-group">
                                        <div class="form-item form-type-textfield">
                                            <input class="form-text <?= in_array("name", $errorFields) ? 'cookie-error-group' : '' ?>" id="field-name-value" name="name" value="<?= $get('name') ?>" placeholder="ФИО">
                                        </div>
                                        <?php if (in_array("name", $errorFields)): ?>
                                            <div class="cookie-error-description">Допустимы только буквы кириллицы и латиницы (например, Иванов Иван Иванович).</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-item">
                                            <input class="form-text <?= in_array("phone", $errorFields) ? 'cookie-error-group' : '' ?>" name="phone" value="<?= $get('phone') ?>" placeholder="Номер телефона">
                                        </div>
                                        <?php if (in_array("phone", $errorFields)): ?>
                                            <div class="cookie-error-description">Номер телефона в формате +XXXXXXXXXXX; только цифры.</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-item">
                                            <input class="form-text <?= in_array("email", $errorFields) ? 'cookie-error-group' : '' ?>" name="email" value="<?= $get('email') ?>" placeholder="Эл. почта">
                                        </div>
                                        <?php if (in_array("email", $errorFields)): ?>
                                            <div class="cookie-error-description">Формат: example@domain.com</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-item">
                                            <input class="form-text <?= in_array("dob", $errorFields) ? 'cookie-error-group' : '' ?>" type="date" name="dob" value="<?= $get('dob') ?>" placeholder="Дата рождения">
                                        </div>
                                        <?php if (in_array("dob", $errorFields)): ?>
                                            <div class="cookie-error-description">Дата в формате ГГГГ-ММ-ДД, возраст не менее 18 лет.</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-item <?= in_array("gender", $errorFields) ? 'cookie-error-group' : '' ?>">
                                            Ваш пол:<br>
                                            <input type="radio" name="gender" value="male" <?= $get('gender') === 'male' ? 'checked' : '' ?>> Мужчина<br>
                                            <input type="radio" name="gender" value="female" <?= $get('gender') === 'female' ? 'checked' : '' ?>> Женщина
                                        </div>
                                        <?php if (in_array("gender", $errorFields)): ?>
                                            <div class="cookie-error-description">Выберите пол.</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-item">
                                            Ваши любимые языки программирования:<br>
                                            <select name="languages[]" multiple class="form-select <?= in_array("languages", $errorFields) ? 'cookie-error-group' : '' ?>">
                                                <?php
                                                $allLangs = ['Pascal','C','C++','JavaScript','PHP','Python','Java','Haskell','Clojure','Prolog','Scala','Go'];
                                                $selectedLangs = $getArray('languages');
                                                foreach ($allLangs as $lang):
                                                ?>
                                                    <option value="<?= $lang ?>" <?= in_array($lang, $selectedLangs) ? 'selected' : '' ?>><?= $lang ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <?php if (in_array("languages", $errorFields)): ?>
                                            <div class="cookie-error-description">Выберите хотя бы один язык.</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group">
                                        <div class="form-item">
                                            <textarea class="form-text <?= in_array("bio", $errorFields) ? 'cookie-error-group' : '' ?>" name="bio" placeholder="Биография"><?= $get('bio') ?></textarea>
                                        </div>
                                    </div>

                                    <div class="form-item form-type-checkbox checkbox">
                                        <label class="control-label option <?= in_array("contract", $errorFields) ? 'cookie-error-group' : '' ?>">
                                            <input type="checkbox" name="contract" <?= $get('contract') ? 'checked' : '' ?>> 
                                            Отправляя заявку, я даю согласие на <a href="#" target="_blank">обработку персональных данных</a>.
                                        </label>
                                        <?php if (in_array("contract", $errorFields)): ?>
                                            <div class="cookie-error-description">Подтвердите согласие.</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="form-group" id="edit-actions">
                                        <button class="btn" type="submit" id="edit-submit" name="op">Сохранить данные</button>
                                    </div>
                                </form>

                                <!-- Ссылка на страницу входа для уже зарегистрированных -->
                                <form action="login.php" method="get" style="margin-top: 15px;">
                                    <div class="form-group" id="edit-actions">
                                        <button class="btn" type="submit">Войти (есть профиль)</button>
                                    </div>
                                </form>

                                <!-- Кнопка перехода в админку -->
                                <div style="margin-top: 15px; text-align: center;">
                                    <a href="admin/login.php" class="admin-btn">🔐 Админ панель</a>
                                </div>

                            <?php else: ?>
                                <!-- Пользователь авторизован -->
                                <div class="form-container">
                                    <div class="success-message">Здравствуйте, <?= htmlspecialchars($userEmail) ?>!</div>
                                    <div class="form-group">
                                        <button class="btn" type="button" onclick="window.location.href='edit.php'">Изменить данные</button>
                                    </div>
                                    <div class="form-group">
                                        <button class="btn" type="button" onclick="window.location.href='logout.php'">Выйти</button>
                                    </div>
                                    <!-- Кнопка админки видна всем, но после логина администратора -->
                                    <div style="margin-top: 15px; text-align: center;">
                                        <a href="admin/login.php" class="admin-btn">🔐 Админ панель</a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
            <section id="block-copyright" class="block clear">
                <div class="fpt-56"><p>Проект ООО «Инитлаб», Краснодар, Россия. <br> Drupal является зарегистрированной торговой маркой Dries Buytaert.</p></div>
            </section>
        </div>
    </footer>
</body>
</html>
