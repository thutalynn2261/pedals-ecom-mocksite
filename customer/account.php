<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin('account.php');
$user = currentUser();

$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([(int)$user['id']]);
$orders = $stmt->fetchAll();

$itemsStmt = $pdo->prepare("
    SELECT oi.quantity, oi.price_at_purchase, p.name, p.brand
    FROM order_items oi
    JOIN pedals p ON p.id = oi.pedal_id
    WHERE oi.order_id = ?
");

$pageTitle = 'account';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="page-header">
    <span class="eyebrow">user profile</span>
    <h1><?= e(strtolower($user['full_name'])) ?></h1>
    <p class="mono muted"><?= e($user['email']) ?></p>
</div>

<h2 style="font-size: 1.1rem; margin-bottom: 14px;">order history (<?= count($orders) ?>)</h2>

<?php if (empty($orders)): ?>
    <div class="empty-state">
        <h3>no orders placed yet.</h3>
        <a href="../index.php" class="btn btn-primary" style="text-transform: lowercase;">browse catalog</a>
    </div>
<?php else: ?>
    <div class="cart-items">
        <?php foreach ($orders as $order):
            $itemsStmt->execute([(int)$order['id']]);
            $lines = $itemsStmt->fetchAll();
        ?>
            <div class="auth-card" style="max-width: 100%;">
                <div class="card-meta" style="margin-bottom: 10px;">
                    <span class="mono">order #<?= str_pad((string)$order['id'], 4, '0', STR_PAD_LEFT) ?> • <?= e(date('Y-m-d', strtotime($order['created_at']))) ?></span>
                    <span class="vibe-chip"><?= e(strtolower($order['status'])) ?></span>
                </div>

                <div style="margin-bottom: 10px;">
                    <?php foreach ($lines as $line): ?>
                        <div class="summary-row">
                            <span><?= e(strtolower($line['brand'] . ' ' . $line['name'])) ?> ×<?= (int)$line['quantity'] ?></span>
                            <span class="mono">$<?= number_format($line['price_at_purchase'] * $line['quantity'], 2) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card-footer" style="border-top: 1px solid var(--border-subtle); padding-top: 10px;">
                    <span class="muted">ship to: <?= e(strtolower($order['shipping_address'])) ?></span>
                    <span class="mono highlight">total: $<?= number_format($order['total_amount'], 2) ?></span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>