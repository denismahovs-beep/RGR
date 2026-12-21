<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin', 'manager']);

$pdo = db();$errors = [];
$name = '';$char = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $char = trim($_POST['characteristic'] ?? '');

    if ($name === '') {$errors['name'] = 'Введіть назву категорії.';
    } else {
        $stmt =$pdo->prepare("INSERT INTO category (name, characteristic) VALUES (:name, :char)");
        $stmt->execute([':name' => $name, ':char' =>$char]);
        flash('ok', 'Категорію додано!');
        redirect('/categories/index.php');
    }
}

$categories =$pdo->query("SELECT * FROM category ORDER BY id DESC")->fetchAll();
require_once '/var/www/src/header.php';
?>

<h2>Категорії товарів</h2>

<form method="POST" style="margin-bottom: 20px;">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Назва категорії *</label>
        <input type="text" name="name" value="<?= h($name) ?>">
        <?php if (!empty($errors['name'])): ?><div class="error-text"><?= h($errors['name']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
        <label>Характеристика</label>
        <input type="text" name="characteristic" value="<?= h($char) ?>">
    </div>
    <button type="submit" class="btn">Додати категорію</button>
</form>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Назва</th>
            <th>Характеристика</th>
            <th>Дії</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($categories as$c): ?>
            <tr>
                <td><?= (int)$c['id'] ?></td>
                <td><?= h($c['name']) ?></td>
                <td><?= h($c['characteristic']) ?></td>
                <td style="white-space: nowrap;">
                    <a href="/categories/edit.php?id=<?= (int)$c['id'] ?>" class="btn btn-secondary">Редагувати</a>
                    <form method="POST" action="/categories/delete.php" style="display:inline;" onsubmit="return confirm('Видалити категорію?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <button type="submit" class="btn btn-danger">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php require_once '/var/www/src/footer.php'; ?>
