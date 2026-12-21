<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin']);

$pdo = db();
$categories = $pdo->query("SELECT id, name FROM category ORDER BY name")->fetchAll();
$brands = $pdo->query("SELECT id, name FROM brand ORDER BY name")->fetchAll();

$errors = [];
$data = ['name' => '', 'category_id' => 0, 'brand_id' => 0, 'price' => '', 'availability' => '0'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['name']         = trim($_POST['name'] ?? '');
    $data['category_id']  = (int)($_POST['category_id'] ?? 0);
    $data['brand_id']     = (int)($_POST['brand_id'] ?? 0);
    $data['price']        = trim($_POST['price'] ?? '');
    $data['availability'] = trim($_POST['availability'] ?? '0');

    if ($data['name'] === '' || mb_strlen($data['name']) > 255) $errors['name'] = 'Вкажіть назву товару (до 255 символів).';
    if (!is_numeric($data['price']) || (float)$data['price'] <= 0) $errors['price'] = 'Ціна має бути більше 0.';
    if (!ctype_digit($data['availability'])) $errors['availability'] = 'Наявність має бути невід’ємним цілим числом.';

    $cCheck = $pdo->prepare("SELECT COUNT(*) FROM category WHERE id = ?");
    $cCheck->execute([$data['category_id']]);
    if ((int)$cCheck->fetchColumn() === 0) $errors['category_id'] = 'Оберіть існуючу категорію.';

    $bCheck = $pdo->prepare("SELECT COUNT(*) FROM brand WHERE id = ?");
    $bCheck->execute([$data['brand_id']]);
    if ((int)$bCheck->fetchColumn() === 0) $errors['brand_id'] = 'Оберіть існуючий бренд.';

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO goods (name, category_id, price, brand_id, availability) VALUES (:name, :cat, :price, :brand, :avail)");
        $stmt->execute([
            ':name'  => $data['name'],
            ':cat'   => $data['category_id'],
            ':price' => $data['price'],
            ':brand' => $data['brand_id'],
            ':avail' => (int)$data['availability'],
        ]);
        flash('ok', 'Товар успішно додано!');
        redirect('/goods/index.php');
    }
}

require_once '/var/www/src/header.php';
?>

<h2>Додати товар</h2>

<form method="POST">
    <?= csrf_field() ?>
    <div class="form-group">
        <label>Назва товару *</label>
        <input type="text" name="name" value="<?= h($data['name']) ?>">
        <?php if (!empty($errors['name'])): ?><div class="error-text"><?= h($errors['name']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
        <label>Категорія *</label>
        <select name="category_id">
            <option value="0">-- Оберіть категорію --</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= $data['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['category_id'])): ?><div class="error-text"><?= h($errors['category_id']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
        <label>Бренд *</label>
        <select name="brand_id">
            <option value="0">-- Оберіть бренд --</option>
            <?php foreach ($brands as $b): ?>
                <option value="<?= (int)$b['id'] ?>" <?= $data['brand_id'] === (int)$b['id'] ? 'selected' : '' ?>><?= h($b['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['brand_id'])): ?><div class="error-text"><?= h($errors['brand_id']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
        <label>Ціна (грн) *</label>
        <input type="number" step="0.01" name="price" value="<?= h($data['price']) ?>">
        <?php if (!empty($errors['price'])): ?><div class="error-text"><?= h($errors['price']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
        <label>Наявність (шт.)</label>
        <input type="number" name="availability" value="<?= h($data['availability']) ?>">
        <?php if (!empty($errors['availability'])): ?><div class="error-text"><?= h($errors['availability']) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn">Зберегти</button>
    <a href="/goods/index.php" class="btn btn-secondary">Скасувати</a>
</form>

<?php require_once '/var/www/src/footer.php'; ?>
