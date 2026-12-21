<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$orderId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$orderId) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

if (!$order) {
    header('Location: index.php');
    exit;
}

// Restrict viewing to the owning logged-in user or the just-completed session
$user = currentUser();
$ownsOrder = ($user && (int)$order['user_id'] === (int)$user['id'])
    || ((int)($_SESSION['last_order_id'] ?? 0) === (int)$order['id']);

if (!$ownsOrder) {
    header('Location: index.php');
    exit;
}

$itemStmt = $pdo->prepare("
    SELECT oi.quantity, oi.price_at_purchase, p.name, p.brand, p.current_draw_ma
    FROM order_items oi
    JOIN pedals p ON p.id = oi.pedal_id
    WHERE oi.order_id = ?
");
$itemStmt->execute([$orderId]);
$orderItems = $itemStmt->fetchAll();

$pageTitle = 'order confirmed';
require_once 'includes/header.php';
?>

<div class="auth-card" style="max-width: 680px; margin: 0 auto;">
    <span class="eyebrow">order #<?= str_pad((string)$order['id'], 4, '0', STR_PAD_LEFT) ?> / confirmed</span>
    <h1>thank you, <?= e(strtolower($order['customer_name'])) ?>.</h1>
    <p class="muted" style="margin-bottom: 18px;">status: <span class="mono highlight"><?= e(strtolower($order['status'])) ?></span> • shipping to <?= e(strtolower($order['shipping_address'])) ?></p>

    <table class="spec-table">
        <tr>
            <th>pedal</th>
            <th>qty</th>
            <th>price</th>
        </tr>
        <?php foreach ($orderItems as $item): ?>
            <tr>
                <td><?= e(strtolower($item['brand'] . ' ' . $item['name'])) ?></td>
                <td class="mono"><?= (int)$item['quantity'] ?></td>
                <td class="mono">$<?= number_format($item['price_at_purchase'] * $item['quantity'], 2) ?></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <th>total paid</th>
            <td></td>
            <td class="mono highlight">$<?= number_format($order['total_amount'], 2) ?></td>
        </tr>
    </table>

    <div style="display: flex; gap: 10px; margin-top: 18px;">
        <a href="index.php" class="btn btn-primary" style="text-transform: lowercase;">continue browsing</a>
        <?php if ($user): ?>
            <a href="customer/account.php" class="btn btn-secondary" style="text-transform: lowercase;">view order history</a>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>