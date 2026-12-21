<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';

$pdo = db();
$stats = [
    'Товарів у каталозі' => $pdo->query("SELECT COUNT(*) FROM goods")->fetchColumn(),
    'Категорій'          => $pdo->query("SELECT COUNT(*) FROM category")->fetchColumn(),
    'Брендів'            => $pdo->query("SELECT COUNT(*) FROM brand")->fetchColumn(),
    'Клієнтів'           => $pdo->query("SELECT COUNT(*) FROM `user`")->fetchColumn(),
    'Замовлень'          => $pdo->query("SELECT COUNT(*) FROM `orders`")->fetchColumn(),
    'Позицій замовлень'  => $pdo->query("SELECT COUNT(*) FROM order_item")->fetchColumn(),
];

$title = 'Головна';
require_once '/var/www/src/header.php';
?>

<h1>Інформаційна система магазину автозапчастин</h1>

<table>
    <thead>
        <tr>
            <th>Сутність БД</th>
            <th>Кількість записів</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($stats as $label => $count): ?>
            <tr>
                <td><?= h($label) ?></td>
                <td><strong><?= (int)$count ?></strong></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once '/var/www/src/footer.php'; ?>