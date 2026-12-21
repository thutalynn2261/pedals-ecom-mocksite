<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

$cartData = getCartDetails($pdo);
$items = $cartData['items'];
$subtotal = $cartData['subtotal'];
$totalMa = $cartData['total_ma'];

if (empty($items)) {
    header('Location: cart.php');
    exit;
}

$user = currentUser();
$name = $user['full_name'] ?? '';
$email = $user['email'] ?? '';
$address = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['customer_name'] ?? '');
    $email = strtolower(trim($_POST['customer_email'] ?? ''));
    $address = trim($_POST['shipping_address'] ?? '');

    if ($name === '') {
        $errors[] = 'enter recipient name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'enter a valid email address.';
    }
    if ($address === '') {
        $errors[] = 'enter shipping address.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Re-verify live stock inside transaction
            $stockStmt = $pdo->prepare("SELECT stock, price, name FROM pedals WHERE id = ? FOR UPDATE");
            foreach ($items as $entry) {
                $pId = (int)$entry['pedal']['id'];
                $qty = (int)$entry['qty'];
                $stockStmt->execute([$pId]);
                $live = $stockStmt->fetch();

                if (!$live || (int)$live['stock'] < $qty) {
                    throw new RuntimeException('insufficient stock for ' . strtolower($entry['pedal']['name']));
                }
            }

            $userId = $user ? (int)$user['id'] : null;
            $orderStmt = $pdo->prepare("
                INSERT INTO orders (user_id, customer_name, customer_email, shipping_address, total_amount, status)
                VALUES (?, ?, ?, ?, ?, 'Pending')
            ");
            $orderStmt->execute([$userId, $name, $email, $address, $subtotal]);
            $orderId = (int)$pdo->lastInsertId();

            $itemStmt = $pdo->prepare("
                INSERT INTO order_items (order_id, pedal_id, quantity, price_at_purchase)
                VALUES (?, ?, ?, ?)
            ");
            $deductStmt = $pdo->prepare("UPDATE pedals SET stock = stock - ? WHERE id = ?");

            foreach ($items as $entry) {
                $pId = (int)$entry['pedal']['id'];
                $qty = (int)$entry['qty'];
                $price = (float)$entry['pedal']['price'];

                $itemStmt->execute([$orderId, $pId, $qty, $price]);
                $deductStmt->execute([$qty, $pId]);
            }

            $pdo->commit();
            unset($_SESSION['cart']);
            $_SESSION['last_order_id'] = $orderId;

            header("Location: order_success.php?id=$orderId");
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle = 'checkout';
require_once 'includes/header.php';
?>

<a href="cart.php" class="back-link">← back to signal chain</a>

<div class="page-header">
    <h1>checkout</h1>
    <?php if (!$user): ?>
        <p>checking out as guest — <a href="customer/login.php" style="color: var(--accent); text-decoration: underline;">sign in</a> to link this order to your account.</p>
    <?php else: ?>
        <p>signed in as <span class="mono"><?= e($user['email']) ?></span></p>
    <?php endif; ?>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert-box">
        <?php foreach ($errors as $err): ?>
            <p>• <?= e($err) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="cart-layout">
    <form method="POST" action="checkout.php" class="auth-card stack-form" style="max-width: 100%;">
        <span class="eyebrow">shipping details</span>

        <label>
            <span>recipient name</span>
            <input type="text" name="customer_name" value="<?= e($name) ?>" required>
        </label>

        <label>
            <span>confirmation email</span>
            <input type="email" name="customer_email" value="<?= e($email) ?>" required>
        </label>

        <label>
            <span>shipping address</span>
            <textarea name="shipping_address" rows="3" placeholder="street, city, postal code" required><?= e($address) ?></textarea>
        </label>

        <button type="submit" class="btn btn-primary btn-lg" style="text-transform: lowercase;">place order — $<?= number_format($subtotal, 2) ?></button>
    </form>

    <aside class="cart-summary">
        <h3>order manifest</h3>
        <div class="manifest-list">
            <?php foreach ($items as $idx => $entry): ?>
                <div class="summary-row">
                    <span>#<?= $idx + 1 ?> <?= e(strtolower($entry['pedal']['name'])) ?> ×<?= (int)$entry['qty'] ?></span>
                    <span class="mono">$<?= number_format($entry['line_total'], 2) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        <hr>
        <div class="summary-row" style="margin-top: 10px;">
            <span>board draw</span>
            <span class="mono highlight"><?= $totalMa ?>mA</span>
        </div>
        <div class="summary-row total">
            <span>total</span>
            <span class="mono">$<?= number_format($subtotal, 2) ?></span>
        </div>
    </aside>
</div>

<?php require_once 'includes/footer.php'; ?>