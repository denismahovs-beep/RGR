<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/auth.php';
require_login();
require_once '/var/www/src/header.php';

$orders = db()->query("
    SELECT o.*, u.name AS user_name 
    FROM `orders` o 
    JOIN `user` u ON o.user_id = u.id 
    ORDER BY o.id DESC
")->fetchAll();
?>

<h2>Замовлення</h2>
<a href="/orders/create.php" class="btn" style="margin-bottom: 15px;">+ Створити замовлення</a>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Клієнт</th>
            <th>Статус</th>
            <th>Адреса доставки</th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><?= (int)$o['id'] ?></td>
                <td><?= h($o['user_name']) ?></td>
                <td><strong><?= h($o['status']) ?></strong></td>
                <td><?= h($o['delivery_address']) ?></td>
                <td style="white-space: nowrap;">
                    <a href="/orders/edit.php?id=<?= (int)$o['id'] ?>" class="btn btn-secondary">Редагувати</a>
                    <form method="POST" action="/orders/delete.php" style="display:inline;" onsubmit="return confirm('Видалити замовлення разом із усіма позиціями?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                        <button type="submit" class="btn btn-danger">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once '/var/www/src/footer.php'; ?>
