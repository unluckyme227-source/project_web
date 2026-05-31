<?php
//файл соединения с базой данных mysql
$host   = 'localhost';
$dbname = 'u82266';
$user   = 'u82266';
$pass   = '8540999';
//Подключаемся к базе
$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);
?>
