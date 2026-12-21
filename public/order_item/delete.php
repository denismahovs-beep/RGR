<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не дозволено.');
}
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$pdo = db();

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT goods_id, quantity FROM order_item WHERE id = :id FOR UPDATE");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch();

    if ($row) {
        $pdo->prepare("DELETE FROM order_item WHERE id = :id")->execute([':id' => $id]);
        $pdo->prepare("UPDATE goods SET availability = availability + :qty WHERE id = :gid")
            ->execute([':qty' => (int)$row['quantity'], ':gid' => (int)$row['goods_id']]);
    }

    $pdo->commit();
    flash('ok', 'Позицію видалено, товар повернуто на склад.');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', 'Помилка при видаленні позиції.');
}

redirect('/order_item/index.php');
