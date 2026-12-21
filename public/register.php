<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';

if (is_logged_in()) {
    redirect('/index.php');
}

$errors = [];
$data = ['name' => '', 'email' => '', 'phone_number' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['name']         = trim($_POST['name'] ?? '');
    $data['email']        = trim($_POST['email'] ?? '');
    $data['phone_number'] = trim($_POST['phone_number'] ?? '');
    $password             = $_POST['password'] ?? '';
    $passwordConfirm      = $_POST['password_confirm'] ?? '';

    if ($data['name'] === '' || mb_strlen($data['name']) > 255) {
        $errors['name'] = 'Вкажіть ім’я (до 255 символів).';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введіть коректний email.';
    }
    if (mb_strlen($password) < 6) {
        $errors['password'] = 'Пароль має містити щонайменше 6 символів.';
    }
    if ($password !== $passwordConfirm) {
        $errors['password_confirm'] = 'Паролі не збігаються.';
    }

    if (empty($errors)) {
        try {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = db()->prepare("
                INSERT INTO `user` (name, email, password_hash, role, phone_number)
                VALUES (:name, :email, :hash, 'user', :phone)
            ");
            $stmt->execute([
                ':name'  => $data['name'],
                ':email' => $data['email'],
                ':hash'  => $hash,
                ':phone' => $data['phone_number'] !== '' ? $data['phone_number'] : null,
            ]);

            flash('ok', 'Реєстрація успішна! Тепер можете увійти.');
            redirect('/login.php');
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors['email'] = 'Користувач із таким email уже існує.';
            } else {
                $errors['general'] = 'Помилка бази даних під час реєстрації.';
            }
        }
    }
}

require_once '/var/www/src/header.php';
?>

<h2>Реєстрація клієнта</h2>

<?php if (!empty($errors['general'])): ?>
    <div class="flash flash-error"><?= h($errors['general']) ?></div>
<?php endif; ?>

<form method="POST" style="max-width: 420px;">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Ім’я та прізвище *</label>
        <input type="text" name="name" value="<?= h($data['name']) ?>" required>
        <?php if (!empty($errors['name'])): ?><div class="error-text"><?= h($errors['name']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
        <label>Email *</label>
        <input type="email" name="email" value="<?= h($data['email']) ?>" required>
        <?php if (!empty($errors['email'])): ?><div class="error-text"><?= h($errors['email']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
        <label>Телефон</label>
        <input type="text" name="phone_number" value="<?= h($data['phone_number']) ?>" placeholder="+380...">
    </div>
    <div class="form-group">
        <label>Пароль *</label>
        <input type="password" name="password" required>
        <?php if (!empty($errors['password'])): ?><div class="error-text"><?= h($errors['password']) ?></div><?php endif; ?>
    </div>
    <div class="form-group">
        <label>Підтвердження пароля *</label>
        <input type="password" name="password_confirm" required>
        <?php if (!empty($errors['password_confirm'])): ?><div class="error-text"><?= h($errors['password_confirm']) ?></div><?php endif; ?>
    </div>
    <button type="submit" class="btn">Зареєструватися</button>
    <a href="/login.php" class="btn btn-secondary">Уже є акаунт</a>
</form>

<?php require_once '/var/www/src/footer.php'; ?>