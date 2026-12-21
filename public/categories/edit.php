<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin']);

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM category WHERE id = :id");
$stmt->execute([':id' => $id]);
$cat = $stmt->fetch();

if (!$cat) { http_response_code(404); exit('Категорію не знайдено (404).'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $char = trim($_POST['characteristic'] ?? '');
    if ($name === '') {
        $error = 'Назва не може бути порожньою.';
    } else {
        $pdo->prepare("UPDATE category SET name = :name, characteristic = :char WHERE id = :id")
            ->execute([':name' => $name, ':char' => $char, ':id' => $id]);
        flash('ok', 'Категорію оновлено!');
        redirect('/categories/index.php');
    }
}

require_once '/var/www/src/header.php';
?>
<h2>Редагувати категорію #<?= (int)$id ?></h2>
<form method="POST">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Назва *</label>
        <input type="text" name="name" value="<?= h($cat['name']) ?>">
        <?php if ($error): ?><div class="error-text"><?= h($error) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
        <label>Характеристика</label>
        <input type="text" name="characteristic" value="<?= h((string)$cat['characteristic']) ?>">
    </div>
    <button type="submit" class="btn">Оновити</button>
    <a href="/categories/index.php" class="btn btn-secondary">Скасувати</a>
</form>
<?php require_once '/var/www/src/footer.php'; ?>
