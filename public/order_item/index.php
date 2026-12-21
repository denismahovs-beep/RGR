<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_login();

$pdo = db();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $orderId  = (int)($_POST['order_id'] ?? 0);
    $goodsId  = (int)($_POST['goods_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 0);

    if ($orderId <= 0) $errors['order_id'] = 'Оберіть замовлення.';
    if ($goodsId <= 0) $errors['goods_id'] = 'Оберіть товар.';
    if ($quantity <= 0) $errors['quantity'] = 'Кількість має бути більше 0.';

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $gStmt = $pdo->prepare("SELECT price, availability FROM goods WHERE id = :id FOR UPDATE");
            $gStmt->execute([':id' => $goodsId]);
            $good = $gStmt->fetch();

            if (!$good) {
                throw new RuntimeException('Обраний товар не існує.');
            }
            if ((int)$good['availability'] < $quantity) {
                throw new RuntimeException('Недостатньо товару на складі (доступно: ' . (int)$good['availability'] . ' шт.).');
            }

            $finalPrice = (float)$good['price'] * $quantity;

            $ins = $pdo->prepare("INSERT INTO order_item (order_id, goods_id, quantity, final_price) VALUES (:oid, :gid, :qty, :fp)");
            $ins->execute([
                ':oid' => $orderId,
                ':gid' => $goodsId,
                ':qty' => $quantity,
                ':fp'  => $finalPrice,
            ]);

            $upd = $pdo->prepare("UPDATE goods SET availability = availability - :qty WHERE id = :gid");
            $upd->execute([':qty' => $quantity, ':gid' => $goodsId]);

            $pdo->commit();
            flash('ok', 'Позицію додано до замовлення, залишок на складі списано!');
            redirect('/order_item/index.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', 'Транзакцію відкочено: ' . $e->getMessage());
            redirect('/order_item/index.php');
        }
    }
}

$orders = $pdo->query("SELECT o.id, u.name AS user_name, o.status FROM `orders` o JOIN `user` u ON o.user_id = u.id ORDER BY o.id DESC")->fetchAll();
$goods  = $pdo->query("SELECT id, name, price, availability FROM goods ORDER BY name")->fetchAll();

$items = $pdo->query("
    SELECT oi.*, g.name AS goods_name, u.name AS user_name, o.status AS order_status
    FROM order_item oi
    JOIN goods g ON oi.goods_id = g.id
    JOIN `orders` o ON oi.order_id = o.id
    JOIN `user` u ON o.user_id = u.id
    ORDER BY oi.id DESC
")->fetchAll();

require_once '/var/www/src/header.php';
?>

<h2>Позиції замовлень</h2>

<form method="POST" style="background: #f8fafc; padding: 15px; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 20px;">
    <?= csrf_field() ?>
    <h3>Додати товар до замовлення</h3>

    <div class="form-group">
        <label>Замовлення *</label>
        <select name="order_id">
            <option value="0">-- Оберіть замовлення --</option>
            <?php foreach ($orders as $o): ?>
                <option value="<?= (int)$o['id'] ?>">Замовлення #<?= (int)$o['id'] ?> — <?= h($o['user_name']) ?> (<?= h($o['status']) ?>)</option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['order_id'])): ?><div class="error-text"><?= h($errors['order_id']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
        <label>Товар *</label>
        <select name="goods_id">
            <option value="0">-- Оберіть товар --</option>
            <?php foreach ($goods as $g): ?>
                <option value="<?= (int)$g['id'] ?>"><?= h($g['name']) ?> (<?= number_format((float)$g['price'], 2) ?> грн, склад: <?= (int)$g['availability'] ?> шт.)</option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['goods_id'])): ?><div class="error-text"><?= h($errors['goods_id']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
        <label>Кількість *</label>
        <input type="number" name="quantity" value="1" min="1">
        <?php if (!empty($errors['quantity'])): ?><div class="error-text"><?= h($errors['quantity']) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn">Додати в замовлення</button>
</form>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Замовлення</th>
            <th>Клієнт</th>
            <th>Товар</th>
            <th>Кількість</th>
            <th>Підсумкова ціна</th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $row): ?>
            <tr>
                <td><?= (int)$row['id'] ?></td>
                <td>#<?= (int)$row['order_id'] ?> (<?= h($row['order_status']) ?>)</td>
                <td><?= h($row['user_name']) ?></td>
                <td><?= h($row['goods_name']) ?></td>
                <td><?= (int)$row['quantity'] ?> шт.</td>
                <td><?= number_format((float)$row['final_price'], 2, '.', ' ') ?> грн</td>
                <td>
                    <form method="POST" action="/order_item/delete.php" style="display:inline;" onsubmit="return confirm('Видалити позицію та повернути товар на склад?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                        <button type="submit" class="btn btn-danger">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once '/var/www/src/footer.php'; ?>
