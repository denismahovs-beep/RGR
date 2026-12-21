<?php
require_once '/var/www/src/db.php';
require_once '/var/www/src/helpers.php';
require_once '/var/www/src/auth.php';
require_role(['admin']);

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM goods WHERE id = :id");
$stmt->execute([':id' => $id]);
$item = $stmt->fetch();

if (!$item) {
    http_response_code(404);
    exit('Товар не знайдено (404).');
}

$categories = $pdo->query("SELECT id, name FROM category ORDER BY name")->fetchAll();
$brands = $pdo->query("SELECT id, name FROM brand ORDER BY name")->fetchAll();
$errors = [];
$data = $item;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data['name']         = trim($_POST['name'] ?? '');
    $data['category_id']  = (int)($_POST['category_id'] ?? 0);
    $data['brand_id']     = (int)($_POST['brand_id'] ?? 0);
    $data['price']        = trim($_POST['price'] ?? '');
    $data['availability'] = trim($_POST['availability'] ?? '0');

    if ($data['name'] === '') $errors['name'] = 'Вкажіть назву.';
    if (!is_numeric($data['price']) || (float)$data['price'] <= 0) $errors['price'] = 'Некоректна ціна.';
    if (!ctype_digit((string)$data['availability'])) $errors['availability'] = 'Некоректна кількість.';

    if (empty($errors)) {
        $upd = $pdo->prepare("UPDATE goods SET name = :name, category_id = :cat, price = :price, brand_id = :brand, availability = :avail WHERE id = :id");
        $upd->execute([
            ':name'  => $data['name'],
            ':cat'   => $data['category_id'],
            ':price' => $data['price'],
            ':brand' => $data['brand_id'],
            ':avail' => (int)$data['availability'],
            ':id'    => $id,
        ]);
        flash('ok', 'Товар оновлено!');
        redirect('/goods/index.php');
    }
}

require_once '/var/www/src/header.php';
?>

<h2>Редагувати товар #<?= (int)$id ?></h2>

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
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int)$c['id'] ?>" <?= (int)$data['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= h($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Бренд *</label>
        <select name="brand_id">
            <?php foreach ($brands as $b): ?>
                <option value="<?= (int)$b['id'] ?>" <?= (int)$data['brand_id'] === (int)$b['id'] ? 'selected' : '' ?>><?= h($b['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label>Ціна (грн) *</label>
        <input type="number" step="0.01" name="price" value="<?= h((string)$data['price']) ?>">
        <?php if (!empty($errors['price'])): ?><div class="error-text"><?= h($errors['price']) ?></div><?php endif; ?>
    </div>

    <div class="form-group">
        <label>Наявність (шт.)</label>
        <input type="number" name="availability" value="<?= h((string)$data['availability']) ?>">
        <?php if (!empty($errors['availability'])): ?><div class="error-text"><?= h($errors['availability']) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn">Оновити</button>
    <a href="/goods/index.php" class="btn btn-secondary">Скасувати</a>
</form>

<?php require_once '/var/www/src/footer.php'; ?>
