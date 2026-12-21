<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';

if (is_logged_in()) {
    redirect('/index.php');
}

$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $errors['general'] = 'Введіть email і пароль.';
    } else {
        $stmt = db()->prepare("SELECT id, name, email, password_hash, role FROM `user` WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'    => (int)$user['id'],
                'name'  => $user['name'],
                'email' => $user['email'],
                'role'  => $user['role'],
            ];
            flash('ok', 'Вітаємо, ' . $user['name'] . '!');
            redirect('/index.php');
        } else {
            $errors['general'] = 'Невірний email або пароль.';
        }
    }
}

require_once '/var/www/src/header.php';
?>

<h2>Вхід у систему</h2>

<?php if (!empty($errors['general'])): ?>
    <div class="flash flash-error"><?= h($errors['general']) ?></div>
<?php endif; ?>

<form method="POST" style="max-width: 420px;">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" value="<?= h($email) ?>" required>
    </div>
    <div class="form-group">
        <label>Пароль *</label>
        <input type="password" name="password" required>
    </div>
    <button type="submit" class="btn">Увійти</button>
    <a href="/register.php" class="btn btn-secondary">Реєстрація</a>
</form>

<?php require_once '/var/www/src/footer.php'; ?>