<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin', 'manager']);

$pdo = db();

// Параметри фільтрів
$city = trim($_GET['city'] ?? 'Чернігів');
$status = trim($_GET['status'] ?? '');
$minGoods = max(1, (int)($_GET['min_goods'] ?? 2));
$refCategoryId = (int)($_GET['ref_category_id'] ?? 0);

// Список категорій для фільтра > ALL
$categories = $pdo->query("SELECT id, name FROM category ORDER BY name")->fetchAll();
if ($refCategoryId === 0) {
    foreach ($categories as $c) {
        if ($c['name'] === 'Фільтри') {
            $refCategoryId = (int)$c['id'];
            break;
        }
    }
    if ($refCategoryId === 0 && !empty($categories)) {
        $refCategoryId = (int)$categories[0]['id'];
    }
}

// 1. Замовлення за містом і статусом 
$ordersSql = "SELECT o.id, u.name AS user_name, o.status, o.delivery_address
              FROM `orders` o
              JOIN `user` u ON o.user_id = u.id
              WHERE o.delivery_address LIKE :city";
$ordersParams = [':city' => "%{$city}%"];

if ($status !== '') {
    $ordersSql .= " AND o.status = :status";
    $ordersParams[':status'] = $status;
} else {
    $ordersSql .= " AND o.status IN ('Доставлено', 'В обробці')";
}
$ordersSql .= " ORDER BY o.id DESC";

$ordersStmt = $pdo->prepare($ordersSql);
$ordersStmt->execute($ordersParams);
$filteredOrders = $ordersStmt->fetchAll();

// 2. Топ-3 найдорожчі товари 
$topGoods = $pdo->query("
    SELECT g.name, b.name AS brand_name, c.name AS category_name, g.price
    FROM goods g
    JOIN brand b ON g.brand_id = b.id
    JOIN category c ON g.category_id = c.id
    ORDER BY g.price DESC
    LIMIT 3
")->fetchAll();

// 3. Зведення продажів по категоріях 
$salesByCat = $pdo->query("
    SELECT c.name AS category_name,
           COUNT(DISTINCT g.id) AS goods_count,
           COALESCE(SUM(oi.quantity), 0) AS sold_qty,
           COALESCE(SUM(oi.final_price), 0) AS total_revenue
    FROM category c
    LEFT JOIN goods g ON g.category_id = c.id
    LEFT JOIN order_item oi ON oi.goods_id = g.id
    GROUP BY c.id, c.name
    ORDER BY total_revenue DESC, goods_count DESC
")->fetchAll();

// 4. Бренди, товари яких є в замовленнях 
$orderedBrands = $pdo->query("
    SELECT DISTINCT b.name, b.country
    FROM brand b
    WHERE b.id IN (
        SELECT g.brand_id
        FROM goods g
        WHERE g.id IN (SELECT oi.goods_id FROM order_item oi)
    )
    ORDER BY b.name
")->fetchAll();

// 5. Клієнти з доставленими замовленнями 
$deliveredClients = $pdo->query("
    SELECT u.id, u.name, u.phone_number
    FROM `user` u
    WHERE EXISTS (
        SELECT 1
        FROM `orders` o
        WHERE o.user_id = u.id
          AND o.status = 'Доставлено'
    )
    ORDER BY u.id
")->fetchAll();

// 6. Категорії з кількістю товарів >= N 
$catMinStmt = $pdo->prepare("
    SELECT c.id, c.name,
           (SELECT COUNT(*) FROM goods g WHERE g.category_id = c.id) AS goods_count
    FROM category c
    WHERE (
        SELECT COUNT(*)
        FROM goods g
        WHERE g.category_id = c.id
    ) >= :min_goods
    ORDER BY goods_count DESC, c.id
");
$catMinStmt->bindValue(':min_goods', $minGoods, PDO::PARAM_INT);
$catMinStmt->execute();
$denseCategories = $catMinStmt->fetchAll();

// 7. Товари дорожчі за ВСІ товари обраної категорії 
$allStmt = $pdo->prepare("
    SELECT g.name, c.name AS category_name, g.price
    FROM goods g
    JOIN category c ON g.category_id = c.id
    WHERE g.price > ALL (
        SELECT g2.price
        FROM goods g2
        WHERE g2.category_id = :cat_id
    )
    ORDER BY g.price DESC
");
$allStmt->bindValue(':cat_id', $refCategoryId, PDO::PARAM_INT);
$allStmt->execute();
$moreExpensive = $allStmt->fetchAll();

require_once '/var/www/src/header.php';
?>

<h2>Звіти й аналітика </h2>

<form method="GET" style="background: #f8fafc; padding: 14px; border: 1px solid #cbd5e1; border-radius: 6px; margin-bottom: 20px; display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
    <div>
        <label style="display:block; font-size:13px; font-weight:600;">Місто доставки</label>
        <input type="text" name="city" value="<?= h($city) ?>" placeholder="Наприклад, Чернігів" style="padding:6px;">
    </div>
    <div>
        <label style="display:block; font-size:13px; font-weight:600;">Статус</label>
        <select name="status" style="padding:6px;">
            <option value="">Доставлено або В обробці</option>
            <?php foreach (['Новий', 'В обробці', 'Відправлено', 'Доставлено', 'Скасовано'] as $st): ?>
                <option value="<?= h($st) ?>" <?= $status === $st ? 'selected' : '' ?>><?= h($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label style="display:block; font-size:13px; font-weight:600;">Мін. товарів у категорії</label>
        <input type="number" name="min_goods" value="<?= (int)$minGoods ?>" min="1" style="width:90px; padding:6px;">
    </div>
    <div>
        <label style="display:block; font-size:13px; font-weight:600;">Дорожчі за категорію (&gt; ALL)</label>
        <select name="ref_category_id" style="padding:6px;">
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $refCategoryId === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn">Оновити звіти</button>
    <a href="/reports.php" class="btn btn-secondary">Скинути</a>
</form>

<h3>1. Замовлення за містом «<?= h($city) ?>»</h3>
<table>
    <thead><tr><th>ID</th><th>Клієнт</th><th>Статус</th><th>Адреса доставки</th></tr></thead>
    <tbody>
        <?php if (empty($filteredOrders)): ?>
            <tr><td colspan="4">Замовлень за цим фільтром не знайдено.</td></tr>
        <?php else: ?>
            <?php foreach ($filteredOrders as $o): ?>
                <tr>
                    <td>#<?= (int)$o['id'] ?></td>
                    <td><?= h($o['user_name']) ?></td>
                    <td><?= h($o['status']) ?></td>
                    <td><?= h($o['delivery_address']) ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<h3>2. Продажі по категоріях </h3>
<table>
    <thead><tr><th>Категорія</th><th>Товарів у каталозі</th><th>Продано (шт.)</th><th>Виручка (грн)</th></tr></thead>
    <tbody>
        <?php foreach ($salesByCat as $row): ?>
            <tr>
                <td><?= h($row['category_name']) ?></td>
                <td><?= (int)$row['goods_count'] ?></td>
                <td><?= (int)$row['sold_qty'] ?></td>
                <td><?= number_format((float)$row['total_revenue'], 2, '.', ' ') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h3>3. Топ-3 найдорожчі товари</h3>
<table>
    <thead><tr><th>Товар</th><th>Бренд</th><th>Категорія</th><th>Ціна (грн)</th></tr></thead>
    <tbody>
        <?php foreach ($topGoods as $g): ?>
            <tr>
                <td><?= h($g['name']) ?></td>
                <td><?= h($g['brand_name']) ?></td>
                <td><?= h($g['category_name']) ?></td>
                <td><?= number_format((float)$g['price'], 2, '.', ' ') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h3>4. Клієнти з доставленими замовленнями </h3>
<table>
    <thead><tr><th>ID</th><th>Клієнт</th><th>Телефон</th></tr></thead>
    <tbody>
        <?php foreach ($deliveredClients as $cl): ?>
            <tr>
                <td><?= (int)$cl['id'] ?></td>
                <td><?= h($cl['name']) ?></td>
                <td><?= h($cl['phone_number']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h3>5. Категорії з не менш ніж <?= (int)$minGoods ?> товарами </h3>
<table>
    <thead><tr><th>ID</th><th>Категорія</th><th>Кількість товарів</th></tr></thead>
    <tbody>
        <?php if (empty($denseCategories)): ?>
            <tr><td colspan="3">Немає категорій із такою кількістю товарів.</td></tr>
        <?php else: ?>
            <?php foreach ($denseCategories as $dc): ?>
                <tr>
                    <td><?= (int)$dc['id'] ?></td>
                    <td><?= h($dc['name']) ?></td>
                    <td><?= (int)$dc['goods_count'] ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<h3>6. Бренди, чиї товари замовлялися </h3>
<table>
    <thead><tr><th>Бренд</th><th>Країна</th></tr></thead>
    <tbody>
        <?php foreach ($orderedBrands as $b): ?>
            <tr>
                <td><?= h($b['name']) ?></td>
                <td><?= h($b['country']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h3>7. Товари, дорожчі за всі товари обраної категорії</h3>
<table>
    <thead><tr><th>Товар</th><th>Категорія</th><th>Ціна (грн)</th></tr></thead>
    <tbody>
        <?php if (empty($moreExpensive)): ?>
            <tr><td colspan="3">Немає товарів дорожчих за цю категорію.</td></tr>
        <?php else: ?>
            <?php foreach ($moreExpensive as $me): ?>
                <tr>
                    <td><?= h($me['name']) ?></td>
                    <td><?= h($me['category_name']) ?></td>
                    <td><?= number_format((float)$me['price'], 2, '.', ' ') ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once '/var/www/src/footer.php'; ?>
