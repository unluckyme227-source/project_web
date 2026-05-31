<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Поиск и пагинация
$search = trim($_GET['search'] ?? '');
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Базовый запрос для подсчёта
$countSql = "SELECT COUNT(*) FROM application a";
$selectSql = "SELECT a.*, a.email as username FROM application a";
$params = [];

if ($search !== '') {
    $countSql .= " WHERE a.name LIKE ? OR a.email LIKE ? OR a.phone LIKE ?";
    $selectSql .= " WHERE a.name LIKE ? OR a.email LIKE ? OR a.phone LIKE ?";
    $like = "%$search%";
    $params = [$like, $like, $like];
}

$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $limit);

// Запрос данных
$selectSql .= " ORDER BY a.created_at DESC LIMIT $limit OFFSET $offset";
$stmt = $pdo->prepare($selectSql);
$stmt->execute($params);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC)
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Админка - Заявки</title>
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
            padding: 20px;
        }
        .admin-container {
            max-width: 1400px;
            margin: 0 auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #264d8f;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .header h1 {
            color: #5c9669;
            font-size: 1.8em;
        }
        .admin-info {
            display: flex;
            gap: 20px;
            align-items: center;
        }
        .logout-btn {
            background: #f14d34;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
        }
        .search-form {
            margin-bottom: 20px;
            display: flex;
            gap: 10px;
        }
        .search-input {
            flex: 1;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #aed7fd;
            background: #040613;
            color: white;
        }
        .search-btn, .reset-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            background: #264d8f;
            color: white;
        }
        .reset-btn {
            background: #5c9669;
            text-decoration: none;
            display: inline-block;
        }
        table {
            width: 100%;
            background: #264d8f;
            border-collapse: collapse;
            border-radius: 10px;
            overflow: hidden;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #aed7fd;
        }
        th {
            background: #1a3a5e;
            color: #e0effd;
        }
        tr:hover {
            background: #1f3f6e;
        }
        .actions a {
            margin-right: 10px;
            text-decoration: none;
            color: #aed7fd;
        }
        .actions a:hover {
            text-decoration: underline;
        }
        .delete-link {
            color: #f14d34 !important;
        }
        .pagination {
            margin-top: 20px;
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .pagination a, .pagination span {
            padding: 8px 12px;
            background: #264d8f;
            border-radius: 5px;
            text-decoration: none;
            color: white;
        }
        .pagination .current {
            background: #5c9669;
        }
        .empty {
            text-align: center;
            padding: 40px;
            background: #264d8f;
            border-radius: 10px;
        }
        @media (max-width: 768px) {
            table, thead, tbody, th, td, tr {
                display: block;
            }
            th {
                display: none;
            }
            tr {
                margin-bottom: 15px;
                border: 1px solid #aed7fd;
                border-radius: 10px;
                padding: 10px;
            }
            td {
                display: flex;
                justify-content: space-between;
                border-bottom: none;
                padding: 8px;
            }
            td:before {
                content: attr(data-label);
                font-weight: bold;
                width: 120px;
            }
        }
    </style>
</head>
<body>
<div class="admin-container">
    <div class="header">
        <h1>Управление заявками</h1>
        <div class="admin-info">
            <span>Админ: <?= htmlspecialchars($_SESSION['admin_username']) ?></span>
            <a href="logout.php" class="logout-btn">Выйти</a>
        </div>
    </div>

    <form method="get" class="search-form">
        <input type="text" name="search" placeholder="Поиск по имени, email, телефону" value="<?= htmlspecialchars($search) ?>" class="search-input">
        <button type="submit" class="search-btn">Поиск</button>
        <?php if ($search !== ''): ?>
            <a href="index.php" class="reset-btn">Сбросить</a>
        <?php endif; ?>
    </form>

    <?php if (empty($applications)): ?>
        <div class="empty">Заявок не найдено</div>
    <?php else: ?>
        <table>
            <thead>
                <tr><th>ID</th><th>ФИО</th><th>Телефон</th><th>Email</th><th>Дата рождения</th><th>Логин пользователя</th><th>Действия</th></tr>
            </thead>
            <tbody>
                <?php foreach ($applications as $app): ?>
                    <tr>
                        <td data-label="ID"><?= $app['id'] ?></td>
                        <td data-label="ФИО"><?= htmlspecialchars($app['name']) ?></td>
                        <td data-label="Телефон"><?= htmlspecialchars($app['phone']) ?></td>
                        <td data-label="Email"><?= htmlspecialchars($app['email']) ?></td>
                        <td data-label="Дата рождения"><?= htmlspecialchars($app['dob']) ?></td>
                        <td data-label="Логин"><?= htmlspecialchars($app['username'] ?? '—') ?></td>
                        <td data-label="Действия" class="actions">
                            <a href="view.php?id=<?= $app['id'] ?>">Просмотр</a>
                            <a href="edit.php?id=<?= $app['id'] ?>">Редактировать</a>
                            <a href="delete.php?id=<?= $app['id'] ?>" class="delete-link" onclick="return confirm('Удалить заявку №<?= $app['id'] ?>? Пользователь тоже будет удалён.')">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
</body>
</html>
