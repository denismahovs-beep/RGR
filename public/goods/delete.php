<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не дозволено.');
}
csrf_check();

$id = (int)($_POST['id'] ?? 0);
try {
    db()->prepare("DELETE FROM goods WHERE id = :id")->execute([':id' => $id]);
    flash('ok', 'Товар видалено.');
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) === 1451) {
        flash('error', 'Неможливо видалити товар: він присутній у замовленнях!');
    } else {
        flash('error', 'Помилка видалення.');
    }
}
redirect('/goods/index.php');
