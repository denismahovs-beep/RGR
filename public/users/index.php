<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/header.php';
require_once '/var/www/src/auth.php';
require_role(['admin', 'manager']);

$users = db()->query("SELECT * FROM `user` ORDER BY id DESC")->fetchAll();
?>

<h2>Клієнти</h2>
<a href="/users/create.php" class="btn" style="margin-bottom: 15px;">+ Додати клієнта</a>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>ПІБ</th>
            <th>Email</th>
            <th>Телефон</th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($users as$u): ?>
            <tr>
                <td><?= (int)$u['id'] ?></td>
                <td><?= h($u['name']) ?></td>
                <td><?= h($u['email']) ?></td>
                <td><?= h($u['phone_number']) ?></td>
                <td style="white-space: nowrap;">
                    <a href="/users/edit.php?id=<?= (int)$u['id'] ?>" class="btn btn-secondary">Редагувати</a>
                    <form method="POST" action="/users/delete.php" style="display:inline;" onsubmit="return confirm('Видалити клієнта?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <button type="submit" class="btn btn-danger">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once '/var/www/src/footer.php'; ?>
