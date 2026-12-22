<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin('admin/inventory.php');

$notice = '';
$error = '';
$search = trim($_GET['q'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete_pedal') {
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

if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $pdo->prepare("
        SELECT * FROM pedals
        WHERE name LIKE ?
           OR brand LIKE ?
           OR category LIKE ?
           OR vibe_tag LIKE ?
        ORDER BY id DESC
    ");
    $stmt->execute([$like, $like, $like, $like]);
    $pedals = $stmt->fetchAll();
} else {
    $pedals = $pdo->query("SELECT * FROM pedals ORDER BY id DESC")->fetchAll();
}

$pageTitle = 'inventory';
require_once __DIR__ . '/adminheader.php';
?>

<div class="page-header" style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 12px;">
    <div>
        <span class="eyebrow">catalog stock</span>
        <h1>inventory</h1>
    </div>
    <a href="add_pedal.php" class="btn btn-primary" style="text-transform: lowercase;">+ add pedal</a>
</div>

<?php if ($notice !== ''): ?>
    <div class="alert-box" style="margin-bottom: 16px;">• <?= e($notice) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert-box" style="margin-bottom: 16px;">• <?= e($error) ?></div>
<?php endif; ?>

<form method="GET" action="inventory.php" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-bottom: 16px;">
    <input type="search"
           name="q"
           value="<?= e($search) ?>"
           placeholder="search model, brand, category, or vibe..."
           aria-label="search inventory"
           style="flex: 1; min-width: 220px; max-width: 380px;">
    <button type="submit" class="btn btn-secondary" style="text-transform: lowercase;">search</button>
    <?php if ($search !== ''): ?>
        <a href="inventory.php" class="btn btn-secondary" style="text-transform: lowercase;">clear</a>
    <?php endif; ?>
</form>

<?php if (empty($pedals)): ?>
    <div class="empty-state">
        <h3>no matching pedals found.</h3>
        <?php if ($search !== ''): ?>
            <p class="muted">try another keyword or <a href="inventory.php">reset the search</a>.</p>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="auth-card" style="max-width: 100%; overflow-x: auto;">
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
                            <form method="POST" action="inventory.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>" onsubmit="return confirm('delete this pedal?');">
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
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>