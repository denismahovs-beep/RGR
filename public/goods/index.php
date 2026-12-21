<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/header.php';

$pdo = db();
$search = trim($_GET['q'] ?? '');
$where = '';
$params = [];

if ($search !== '') {
    $where = 'WHERE g.name LIKE :q1 OR c.name LIKE :q2 OR b.name LIKE :q3';
    $params[':q1'] = "%{$search}%";
    $params[':q2'] = "%{$search}%";
    $params[':q3'] = "%{$search}%";
}

$perPage = 5;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$countSql = "SELECT COUNT(*) FROM goods g 
             JOIN category c ON g.category_id = c.id 
             JOIN brand b ON g.brand_id = b.id {$where}";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$sql = "SELECT g.*, c.name AS category_name, b.name AS brand_name
        FROM goods g
        JOIN category c ON g.category_id = c.id
        JOIN brand b ON g.brand_id = b.id
        {$where}
        ORDER BY g.id DESC
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) {
    $stmt->bindValue($k, $v, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$items = $stmt->fetchAll();
?>

<h2>Каталог товарів</h2>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
    <a href="/goods/create.php" class="btn">+ Додати товар</a>

    <form method="GET" style="display: flex; gap: 6px;">
        <input type="text" name="q" value="<?= h($search) ?>" placeholder="Назва, категорія або бренд...">
        <button type="submit" class="btn btn-secondary">Пошук</button>
        <?php if ($search !== ''): ?><a href="/goods/index.php" class="btn btn-secondary">Скинути</a><?php endif; ?>
    </form>
</div>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Назва товару</th>
            <th>Категорія</th>
            <th>Бренд</th>
            <th>Ціна (грн)</th>
            <th>Наявність</th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($items)): ?>
            <tr><td colspan="7">Товарів не знайдено.</td></tr>
        <?php else: ?>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td><?= (int)$item['id'] ?></td>
                    <td><?= h($item['name']) ?></td>
                    <td><?= h($item['category_name']) ?></td>
                    <td><?= h($item['brand_name']) ?></td>
                    <td><?= number_format((float)$item['price'], 2, '.', ' ') ?></td>
                    <td><?= (int)$item['availability'] ?> шт.</td>
                    <td style="white-space: nowrap;">
                        <a href="/goods/edit.php?id=<?= (int)$item['id'] ?>" class="btn btn-secondary">Редагувати</a>
                        <form method="POST" action="/goods/delete.php" style="display:inline;" onsubmit="return confirm('Видалити товар?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                            <button type="submit" class="btn btn-danger">Видалити</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>

<?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>&q=<?= urlencode($search) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<?php require_once '/var/www/src/footer.php'; ?>
