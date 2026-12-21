<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); exit('Метод не дозволено.'); }
csrf_check();

$id = (int)($_POST['id'] ?? 0);
try {
    db()->prepare("DELETE FROM brand WHERE id = :id")->execute([':id' => $id]);
    flash('ok', 'Бренд видалено.');
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) === 1451) {
        flash('error', 'Неможливо видалити бренд: до нього прив’язані товари!');
    } else {
        flash('error', 'Помилка видалення.');
    }
}
redirect('/brands/index.php');
