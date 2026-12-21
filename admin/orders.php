<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin('admin/orders.php');

$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_order_status') {
    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';
    if ($orderId && in_array($status, ['Pending', 'Shipped'], true)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$status, $orderId]);
        $notice = 'order #' . str_pad((string)$orderId, 4, '0', STR_PAD_LEFT) . ' marked as ' . strtolower($status) . '.';
    }
}

$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();

$pageTitle = 'orders';
require_once __DIR__ . '/adminheader.php';
?>

<div class="page-header">
    <span class="eyebrow">fulfillment</span>
    <h1>orders</h1>
    <p class="muted">review incoming orders and toggle fulfillment status.</p>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert-box" style="margin-bottom: 16px;">• <?= e($notice) ?></div>
<?php endif; ?>

<?php if (empty($orders)): ?>
    <div class="empty-state"><h3>no orders yet.</h3></div>
<?php else: ?>
    <div class="auth-card" style="max-width: 100%; overflow-x: auto;">
        <table class="spec-table" style="margin-bottom: 0;">
            <tr>
                <th>order</th>
                <th>customer</th>
                <th>shipping address</th>
                <th>total</th>
                <th>status</th>
                <th>fulfill</th>
            </tr>
            <?php foreach ($orders as $o): ?>
                <tr>
                    <td class="mono">#<?= str_pad((string)$o['id'], 4, '0', STR_PAD_LEFT) ?></td>
                    <td>
                        <?= e(strtolower($o['customer_name'])) ?><br>
                        <span class="mono muted"><?= e($o['customer_email']) ?></span>
                    </td>
                    <td class="muted"><?= e(strtolower($o['shipping_address'])) ?></td>
                    <td class="mono">$<?= number_format((float)$o['total_amount'], 2) ?></td>
                    <td class="mono"><?= e(strtolower($o['status'])) ?></td>
                    <td>
                        <form method="POST" action="orders.php" style="display: flex; gap: 6px; align-items: center;">
                            <input type="hidden" name="action" value="update_order_status">
                            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
                            <select name="status">
                                <option value="Pending" <?= $o['status'] === 'Pending' ? 'selected' : '' ?>>pending</option>
                                <option value="Shipped" <?= $o['status'] === 'Shipped' ? 'selected' : '' ?>>shipped</option>
                            </select>
                            <button type="submit" class="btn btn-secondary" style="text-transform: lowercase; padding: 5px 10px;">save</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>