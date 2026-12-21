<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin']);

$pdo = db();
$errors = [];$data = ['name' => '', 'email' => '', 'phone_number' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['name']         = trim($_POST['name'] ?? '');
    $data['email']        = trim($_POST['email'] ?? '');
    $data['phone_number'] = trim($_POST['phone_number'] ?? '');

    if ($data['name'] === '')$errors['name'] = 'Вкажіть ПІБ клієнта.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL))$errors['email'] = 'Вкажіть коректний Email.';

    if (empty($errors)) {
        try {
            $stmt =$pdo->prepare("INSERT INTO `user` (name, email, phone_number) VALUES (:name, :email, :phone)");
            $stmt->execute([
                ':name'  => $data['name'],
                ':email' => $data['email'],
                ':phone' => $data['phone_number'],
            ]);
            flash('ok', 'Клієнта додано!');
            redirect('/users/index.php');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {$errors['email'] = 'Клієнт із таким Email вже зареєстрований.';
            } else {
                throw $e;
            }
        }
    }
}

require_once '/var/www/src/header.php';
?>

<h2>Додати клієнта</h2>

<form method="POST">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>ПІБ *</label>
        <input type="text" name="name" value="<?= h($data['name']) ?>">
        <?php if (!empty($errors['name'])): ?><div class="error-text"><?= h($errors['name']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" value="<?= h($data['email']) ?>">
        <?php if (!empty($errors['email'])): ?><div class="error-text"><?= h($errors['email']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
        <label>Телефон</label>
        <input type="text" name="phone_number" value="<?= h($data['phone_number']) ?>">
    </div>
    <button type="submit" class="btn">Зберегти</button>
    <a href="/users/index.php" class="btn btn-secondary">Скасувати</a>
</form>

<?php require_once '/var/www/src/footer.php'; ?>
