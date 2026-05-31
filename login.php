<?php 
session_start();
require 'db.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    function getJsonInput(): ?array {
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (stripos($ct, 'application/json') === 0) {
            $raw = file_get_contents('php://input');
            $data = json_decode($raw, true);    
            return is_array($data) ? $data : null;
        }
        return null;
    }

    $json = getJsonInput();
    $isAJAX = $json !== null;
    $input = $json ?? $_POST;

    // Поддержка как email, так и старого поля username
    $email = trim($input['email'] ?? $input['username'] ?? '');
    $password = $input['password'] ?? '';

    if ($email === '' || $password === '') {
        $msg = 'Заполните email и пароль';
        if ($isAJAX) {
            echo json_encode(['success' => false, 'error' => $msg]);
            exit;
        }
    } else {
        $stmt = $pdo->prepare("SELECT id, password_hash FROM users WHERE email = :email");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            // Получаем application_id для дальнейшего редактирования
            $stmtApp = $pdo->prepare("SELECT application_id FROM users WHERE id = ?");
            $stmtApp->execute([$user['id']]);
            $app = $stmtApp->fetch(PDO::FETCH_ASSOC);
            if ($app) {
                $_SESSION['application_id'] = $app['application_id'];
            }
            setcookie("username", $email, time() + 3600, '/');
            header('Location: /project/edit.php');
            exit;
        } else {
            $msg = 'Неверный email или пароль.';
            if ($isAJAX) {
                echo json_encode(['success' => false, 'error' => $msg]);
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Доступ к редактированию</title>
    <link rel='stylesheet' href='profileloginstyle.css'>
    <script defer src="/project/login.js"></script>
</head>
<body>
  <div class="page-container">
    <form class="login-form" action="login.php" method="post">
      <h1 class="form-title">Вход для редактирования</h1>
      <?php if ($msg): ?>
        <div class="error-message"><?= htmlspecialchars($msg) ?></div>
      <?php endif; ?>
      <div class="form-group">
        <label for="email" class="form-label">Email (логин):</label>
        <input type="email" id="email" name="email" required class="form-input">
      </div>
      <div class="form-group">
        <label for="password" class="form-label">Пароль:</label>
        <input type="password" id="password" name="password" required class="form-input">
      </div>
      <div class="form-actions">
        <input type="submit" value="Войти" class="buttons submit-button">
      </div>
    </form>

    <form class="register-form" action="/project/index.php" method="get">
      <p class="register-prompt">Еще не зарегистрированы?</p>
      <div class="form-actions">
        <input type="submit" value="Зарегистрироваться" class="buttons register-button">
      </div>
    </form>
  </div>
</body>
</html>
