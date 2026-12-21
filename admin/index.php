<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin('admin/index.php');

$notice = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_order_status') {
        $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';
        if ($orderId && in_array($status, ['Pending', 'Shipped'], true)) {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$status, $orderId]);
            $notice = 'order #' . $orderId . ' marked as ' . strtolower($status) . '.';
        }
    } elseif ($action === 'delete_pedal') {
        $pedalId = filter_input(INPUT_POST, 'pedal_id', FILTER_VALIDATE_INT);
        if ($pedalId) {
            try {
                $stmt = $pdo->prepare("DELETE FROM pedals WHERE id = ?");
                $stmt->execute([$pedalId]);
                $notice = 'pedal removed from catalog.';
            } catch (PDOException $e) {
                $error = 'cannot delete pedal because it appears in existing orders.';
            }
        }
    }
}

$pedalCount = (int)$pdo->query("SELECT COUNT(*) FROM pedals")->fetchColumn();
$lowStockCount = (int)$pdo->query("SELECT COUNT(*) FROM pedals WHERE stock <= 3")->fetchColumn();
$orderStats = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount), 0) AS rev FROM orders")->fetch();

$pedals = $pdo->query("SELECT * FROM pedals ORDER BY id DESC")->fetchAll();
$orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 20")->fetchAll();

$pageTitle = 'admin dashboard';
require_once __DIR__ . '/adminheader.php';
?>

<div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 12px;">
    <div>
        <span class="eyebrow">control surface</span>
        <h1>admin dashboard</h1>
    </div>
    <a href="add_pedal.php" class="btn btn-primary" style="text-transform: lowercase;">+ add pedal</a>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert-box" style="margin-bottom: 16px;">• <?= e($notice) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert-box" style="margin-bottom: 16px;">• <?= e($error) ?></div>
<?php endif; ?>

<div class="pedal-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 24px;">
    <div class="auth-card" style="max-width: 100%; padding: 16px;">
        <span class="eyebrow">pedals</span>
        <p class="mono" style="font-size: 1.5rem; font-weight: 700; margin-top: 4px;"><?= $pedalCount ?></p>
    </div>
    <div class="auth-card" style="max-width: 100%; padding: 16px;">
        <span class="eyebrow">low stock (≤ 3)</span>
        <p class="mono" style="font-size: 1.5rem; font-weight: 700; margin-top: 4px;"><?= $lowStockCount ?></p>
    </div>
    <div class="auth-card" style="max-width: 100%; padding: 16px;">
        <span class="eyebrow">orders</span>
        <p class="mono" style="font-size: 1.5rem; font-weight: 700; margin-top: 4px;"><?= (int)$orderStats['cnt'] ?></p>
    </div>
    <div class="auth-card" style="max-width: 100%; padding: 16px;">
        <span class="eyebrow">revenue</span>
        <p class="mono" style="font-size: 1.5rem; font-weight: 700; margin-top: 4px;">$<?= number_format((float)$orderStats['rev'], 2) ?></p>
    </div>
</div>

<h2 style="font-size: 1.1rem; margin-bottom: 12px;">inventory</h2>
<div class="auth-card" style="max-width: 100%; margin-bottom: 28px; overflow-x: auto;">
    <table class="spec-table" style="margin-bottom: 0;">
        <tr>
            <th>pedal</th>
            <th>category</th>
            <th>draw</th>
            <th>price</th>
            <th>stock</th>
            <th>actions</th>
        </tr>
        <?php foreach ($pedals as $p): ?>
            <tr>
                <td>
                    <strong><?= e(strtolower($p['name'])) ?></strong><br>
                    <span class="mono muted"><?= e(strtolower($p['brand'])) ?></span>
                </td>
                <td class="mono"><?= e(strtolower($p['category'])) ?></td>
                <td class="mono"><?= (int)$p['current_draw_ma'] ?>mA</td>
                <td class="mono">$<?= number_format((float)$p['price'], 2) ?></td>
                <td class="mono"><?= (int)$p['stock'] ?></td>
                <td>
                    <div style="display: flex; gap: 6px; align-items: center;">
                        <a href="edit_pedal.php?id=<?= (int)$p['id'] ?>" class="btn btn-secondary" style="text-transform: lowercase; padding: 5px 10px;">edit</a>
                        <form method="POST" action="index.php" onsubmit="return confirm('delete this pedal?');">
                            <input type="hidden" name="action" value="delete_pedal">
                            <input type="hidden" name="pedal_id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="btn btn-secondary" style="text-transform: lowercase; padding: 5px 10px;">delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>