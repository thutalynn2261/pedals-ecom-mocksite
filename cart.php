<?php
require_once 'config/db.php';
$pageTitle = 'Signal Chain Cart';
require_once 'includes/header.php';

$cartData = getCartDetails($pdo);
$items = $cartData['items'];
$subtotal = $cartData['subtotal'];
$totalMa = $cartData['total_ma'];
?>

<div class="page-header">
    <h1>Your Signal Chain</h1>
    <p>Order your pedals from Guitar Input to Amp Output and check total current draw.</p>
</div>

<?php if (empty($items)): ?>
    <div class="empty-state">
        <h3>Your pedalboard is currently empty.</h3>
        <a href="index.php" class="btn btn-primary">Browse Pedals</a>
    </div>
<?php else: ?>
    <div class="signal-banner mono">
        <span>🎸 GUITAR IN</span>
        <?php foreach ($items as $entry): ?>
            <span class="arrow">→</span>
            <span class="chain-node"><?= e($entry['pedal']['name']) ?></span>
        <?php endforeach; ?>
        <span class="arrow">→</span>
        <span>🔊 AMP</span>
    </div>

    <div class="cart-layout">
        <div class="cart-items">
            <?php foreach ($items as $index => $entry):
                $p = $entry['pedal'];
            ?>
                <div class="cart-row">
                    <div class="order-controls">
                        <form method="POST" action="cart_action.php">
                            <input type="hidden" name="action" value="move_up">
                            <input type="hidden" name="pedal_id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="icon-btn" <?= $index === 0 ? 'disabled' : '' ?> title="Move earlier in chain">▲</button>
                        </form>
                        <span class="mono step-num">#<?= $index + 1 ?></span>
                        <form method="POST" action="cart_action.php">
                            <input type="hidden" name="action" value="move_down">
                            <input type="hidden" name="pedal_id" value="<?= (int)$p['id'] ?>">
                            <button type="submit" class="icon-btn" <?= $index === count($items) - 1 ? 'disabled' : '' ?> title="Move later in chain">▼</button>
                        </form>
                    </div>

                    <div class="cart-item-info">
                        <span class="brand-name"><?= e($p['brand']) ?> • <?= e($p['category']) ?></span>
                        <h3><a href="product.php?id=<?= (int)$p['id'] ?>"><?= e($p['name']) ?></a></h3>
                        <span class="mono muted"><?= (int)$p['current_draw_ma'] ?>mA each • <?= e($p['bypass_type']) ?></span>
                    </div>

                    <form method="POST" action="cart_action.php" class="qty-form">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="pedal_id" value="<?= (int)$p['id'] ?>">
                        <input type="number" name="qty" value="<?= (int)$entry['qty'] ?>" min="1" max="<?= (int)$p['stock'] ?>" class="qty-input" onchange="this.form.submit()">
                    </form>

                    <div class="cart-line-total mono">
                        $<?= number_format($entry['line_total'], 2) ?>
                    </div>

                    <form method="POST" action="cart_action.php">
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="pedal_id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" class="remove-btn" title="Remove">✕</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>

        <aside class="cart-summary">
            <h3>Board Power & Summary</h3>
            <div class="summary-row">
                <span>Total Current Draw</span>
                <span class="mono highlight"><?= $totalMa ?> mA</span>
            </div>
            <p class="power-note">
                <?= $totalMa <= 500
                    ? 'Fits easily on a standard 500mA isolated power supply.'
                    : 'Requires a high-current isolated PSU (e.g., 1000mA+ total output).' ?>
            </p>
            <hr>
            <div class="summary-row total">
                <span>Subtotal</span>
                <span class="mono">$<?= number_format($subtotal, 2) ?></span>
            </div>
            <a href="checkout.php" class="btn btn-primary btn-block">Proceed to Checkout</a>
        </aside>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>