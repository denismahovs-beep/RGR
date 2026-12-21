<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin']);

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt =$pdo->prepare("SELECT * FROM `user` WHERE id = :id");
$stmt->execute([':id' =>$id]);
$user =$stmt->fetch();

if (!$user) {
    http_response_code(404);
    exit('Клієнта не знайдено (404).');
}

$errors = [];
$data =$user;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['name']         = trim($_POST['name'] ?? '');
    $data['email']        = trim($_POST['email'] ?? '');
    $data['phone_number'] = trim($_POST['phone_number'] ?? '');

    if ($data['name'] === '')$errors['name'] = 'Вкажіть ПІБ.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL))$errors['email'] = 'Некоректний Email.';

    if (empty($errors)) {
        try {
            $upd =$pdo->prepare("UPDATE `user` SET name = :name, email = :email, phone_number = :phone WHERE id = :id");
            $upd->execute([
                ':name'  => $data['name'],
                ':email' => $data['email'],
                ':phone' => $data['phone_number'],
                ':id'    => $id,
            ]);
            flash('ok', 'Дані клієнта оновлено!');
            redirect('/users/index.php');
        } catch (PDOException $e) {
            if (($e->errorInfo[1] ?? 0) === 1062) {$errors['email'] = 'Цей Email вже використовується.';
            } else {
                throw $e;
            }
        }
    }
}

require_once '/var/www/src/header.php';
?>

<h2>Редагувати клієнта #<?= (int)$id ?></h2>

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
        <input type="text" name="phone_number" value="<?= h((string)$data['phone_number']) ?>">
    </div>
    <button type="submit" class="btn">Оновити</button>
    <a href="/users/index.php" class="btn btn-secondary">Скасувати</a>
</form>

<?php require_once '/var/www/src/footer.php'; ?>
