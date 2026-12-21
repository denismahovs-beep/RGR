<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin', 'manager']);

$pdo = db();
$error = '';
$name = '';
$country = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name    = trim($_POST['name'] ?? '');
    $country = trim($_POST['country'] ?? '');

    if ($name === '') {
        $error = 'Введіть назву бренду.';
    } else {
        $pdo->prepare("INSERT INTO brand (name, country) VALUES (:name, :country)")
            ->execute([':name' => $name, ':country' => $country]);
        flash('ok', 'Бренд додано!');
        redirect('/brands/index.php');
    }
}

$brands = $pdo->query("SELECT * FROM brand ORDER BY id DESC")->fetchAll();
require_once '/var/www/src/header.php';
?>

<h2>Бренди</h2>

<form method="POST" style="margin-bottom: 20px;">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Назва бренду *</label>
        <input type="text" name="name" value="<?= h($name) ?>">
        <?php if ($error): ?><div class="error-text"><?= h($error) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
        <label>Країна виробника</label>
        <input type="text" name="country" value="<?= h($country) ?>">
    </div>
    <button type="submit" class="btn">Додати бренд</button>
</form>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Назва</th>
            <th>Країна</th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($brands as $b): ?>
            <tr>
                <td><?= (int)$b['id'] ?></td>
                <td><?= h($b['name']) ?></td>
                <td><?= h($b['country']) ?></td>
                <td style="white-space: nowrap;">
                    <a href="/brands/edit.php?id=<?= (int)$b['id'] ?>" class="btn btn-secondary">Редагувати</a>
                    <form method="POST" action="/brands/delete.php" style="display:inline;" onsubmit="return confirm('Видалити бренд?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
                        <button type="submit" class="btn btn-danger">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once '/var/www/src/footer.php'; ?>
