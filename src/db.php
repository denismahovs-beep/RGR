<?php

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
      $host = getenv('DB_HOST');
      $name = getenv('DB_NAME');
      $user = getenv('DB_USER');
      $pass = getenv('DB_PASS');
      if (!$host || !$name || !$user || $pass === false) {
        throw new RuntimeException('Не задано змінні оточення для підключення до БД.');
}

        $dsn = "mysql:host={$host};dbname={$name};charset=utf8mb4";

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }

    return $pdo;
}
