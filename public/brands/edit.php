<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin']);

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM brand WHERE id = :id");
$stmt->execute([':id' => $id]);
$brand = $stmt->fetch();

if (!$brand) { http_response_code(404); exit('Бренд не знайдено (404).'); }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name    = trim($_POST['name'] ?? '');
    $country = trim($_POST['country'] ?? '');
    if ($name === '') {
        $error = 'Назва не може бути порожньою.';
    } else {
        $pdo->prepare("UPDATE brand SET name = :name, country = :country WHERE id = :id")
            ->execute([':name' => $name, ':country' => $country, ':id' => $id]);
        flash('ok', 'Бренд оновлено!');
        redirect('/brands/index.php');
    }
}

require_once '/var/www/src/header.php';
?>
<h2>Редагувати бренд #<?= (int)$id ?></h2>
<form method="POST">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Назва *</label>
        <input type="text" name="name" value="<?= h($brand['name']) ?>">
        <?php if ($error): ?><div class="error-text"><?= h($error) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
        <label>Країна</label>
        <input type="text" name="country" value="<?= h((string)$brand['country']) ?>">
    </div>
    <button type="submit" class="btn">Оновити</button>
    <a href="/brands/index.php" class="btn btn-secondary">Скасувати</a>
</form>
<?php require_once '/var/www/src/footer.php'; ?>
