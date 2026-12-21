<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin', 'manager']);

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM `orders` WHERE id = :id");
$stmt->execute([':id' => $id]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    exit('Замовлення не знайдено (404).');
}

$users = $pdo->query("SELECT id, name FROM `user` ORDER BY name")->fetchAll();
$statuses = ['Новий', 'В обробці', 'Відправлено', 'Доставлено', 'Скасовано'];
$errors = [];
$data = $order;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['user_id']          = (int)($_POST['user_id'] ?? 0);
    $data['status']           = trim($_POST['status'] ?? '');
    $data['delivery_address'] = trim($_POST['delivery_address'] ?? '');

    if ($data['delivery_address'] === '') $errors['delivery_address'] = 'Вкажіть адресу доставки.';

    if (empty($errors)) {
        $upd = $pdo->prepare("UPDATE `orders` SET user_id = :uid, status = :status, delivery_address = :addr WHERE id = :id");
        $upd->execute([
            ':uid'    => $data['user_id'],
            ':status' => $data['status'],
            ':addr'   => $data['delivery_address'],
            ':id'     => $id,
        ]);
        flash('ok', 'Замовлення оновлено!');
        redirect('/orders/index.php');
    }
}

require_once '/var/www/src/header.php';
?>

<h2>Редагувати замовлення #<?= (int)$id ?></h2>

<form method="POST">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Клієнт *</label>
        <select name="user_id">
            <?php foreach ($users as $u): ?>
                <option value="<?= (int)$u['id'] ?>" <?= (int)$data['user_id'] === (int)$u['id'] ? 'selected' : '' ?>><?= h($u['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Статус *</label>
        <select name="status">
            <?php foreach ($statuses as $st): ?>
                <option value="<?= h($st) ?>" <?= $data['status'] === $st ? 'selected' : '' ?>><?= h($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Адреса доставки *</label>
        <textarea name="delivery_address" rows="3"><?= h((string)$data['delivery_address']) ?></textarea>
        <?php if (!empty($errors['delivery_address'])): ?><div class="error-text"><?= h($errors['delivery_address']) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn">Оновити</button>
    <a href="/orders/index.php" class="btn btn-secondary">Скасувати</a>
</form>

<?php require_once '/var/www/src/footer.php'; ?>
