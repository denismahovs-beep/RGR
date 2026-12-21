<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin', 'manager']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не дозволено.');
}
csrf_check();

$id = (int)($_POST['id'] ?? 0);
db()->prepare("DELETE FROM `orders` WHERE id = :id")->execute([':id' => $id]);
flash('ok', 'Замовлення видалено.');
redirect('/orders/index.php');
