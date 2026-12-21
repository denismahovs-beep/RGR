<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/auth.php';
$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Магазин автозапчастин</title>
    <style>
        body { font-family: system-ui, -apple-system, sans-serif; max-width: 1080px; margin: 20px auto; padding: 0 15px; color: #1e293b; }
        nav { background: #0f172a; padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; }
        .nav-links { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; }
        nav a { color: #f8fafc; text-decoration: none; font-weight: 500; font-size: 15px; }
        nav a:hover { color: #38bdf8; }
        .nav-auth { display: flex; align-items: center; gap: 12px; color: #cbd5e1; font-size: 14px; }
        .btn-logout { background: #ef4444; color: #fff; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #f1f5f9; }
        .btn { display: inline-block; padding: 6px 12px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 4px; border: none; cursor: pointer; font-size: 13px; }
        .btn-danger { background: #dc2626; }
        .btn-secondary { background: #64748b; }
        .flash { padding: 12px; border-radius: 4px; margin-bottom: 15px; }
        .flash-ok { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .flash-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .form-group { margin-bottom: 12px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 4px; font-size: 14px; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; max-width: 450px; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; font-family: inherit; }
        .error-text { color: #dc2626; font-size: 13px; margin-top: 4px; }
        .pagination { margin-top: 15px; display: flex; gap: 6px; }
        .pagination a { padding: 5px 10px; border: 1px solid #cbd5e1; text-decoration: none; color: #2563eb; border-radius: 4px; }
        .pagination a.active { background: #2563eb; color: #fff; }
    </style>
</head>
<body>

<nav>
    <div class="nav-links">
        <a href="/index.php">Головна</a>
        <a href="/goods/index.php">Товари</a>
        <?php if (is_logged_in()): ?>
            <a href="/orders/index.php">Замовлення</a>
            <a href="/order_item/index.php">Позиції замовлень</a>
        <?php endif; ?>
        <?php if (has_role(['admin', 'manager'])): ?>
            <a href="/users/index.php">Клієнти</a>
            <a href="/categories/index.php">Категорії</a>
            <a href="/brands/index.php">Бренди</a>
            <a href="/reports.php">Звіти</a>
        <?php endif; ?>
    </div>

    <div class="nav-auth">
        <?php if ($currentUser): ?>
            <span><?= h($currentUser['name']) ?> (<?= h(role_label($currentUser['role'])) ?>)</span>
            <form method="POST" action="/logout.php" style="margin:0;">
                <?= csrf_field() ?>
                <button type="submit" class="btn-logout">Вийти</button>
            </form>
        <?php else: ?>
            <a href="/login.php">Вхід</a>
            <a href="/register.php">Реєстрація</a>
        <?php endif; ?>
    </div>
</nav>

<?php if ($f = get_flash()): ?>
    <div class="flash flash-<?= h($f['type']) ?>">
        <?= h($f['message']) ?>
    </div>
<?php endif; ?>