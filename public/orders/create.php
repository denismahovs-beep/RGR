<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_login();

$pdo = db();
$users = $pdo->query("SELECT id, name, email FROM `user` ORDER BY name")->fetchAll();
$statuses = ['Новий', 'В обробці', 'Відправлено', 'Доставлено', 'Скасовано'];
$errors = [];
$data = ['user_id' => 0, 'status' => 'Новий', 'delivery_address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['user_id']          = (int)($_POST['user_id'] ?? 0);
    $data['status']           = trim($_POST['status'] ?? '');
    $data['delivery_address'] = trim($_POST['delivery_address'] ?? '');

    if ($data['user_id'] <= 0) $errors['user_id'] = 'Оберіть клієнта.';
    if (!in_array($data['status'], $statuses, true)) $errors['status'] = 'Оберіть коректний статус.';
    if ($data['delivery_address'] === '') $errors['delivery_address'] = 'Вкажіть адресу доставки.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO `orders` (user_id, status, delivery_address) VALUES (:uid, :status, :addr)");
        $stmt->execute([
            ':uid'    => $data['user_id'],
            ':status' => $data['status'],
            ':addr'   => $data['delivery_address'],
        ]);
        flash('ok', 'Замовлення створено!');
        redirect('/orders/index.php');
    }
}

require_once '/var/www/src/header.php';
?>

<h2>Створити замовлення</h2>

<form method="POST">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Клієнт *</label>
        <select name="user_id">
            <option value="0">-- Оберіть клієнта --</option>
            <?php foreach ($users as $u): ?>
                <option value="<?= (int)$u['id'] ?>" <?= $data['user_id'] === (int)$u['id'] ? 'selected' : '' ?>><?= h($u['name']) ?> (<?= h($u['email']) ?>)</option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['user_id'])): ?><div class="error-text"><?= h($errors['user_id']) ?></div><?php endif; ?>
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
        <textarea name="delivery_address" rows="3"><?= h($data['delivery_address']) ?></textarea>
        <?php if (!empty($errors['delivery_address'])): ?><div class="error-text"><?= h($errors['delivery_address']) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn">Зберегти</button>
    <a href="/orders/index.php" class="btn btn-secondary">Скасувати</a>
</form>

<?php require_once '/var/www/src/footer.php'; ?>
