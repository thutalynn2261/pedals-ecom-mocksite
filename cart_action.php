<?php
require_once 'config/db.php';
require_once 'includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$action = $_POST['action'] ?? '';
$pedalId = filter_input(INPUT_POST, 'pedal_id', FILTER_VALIDATE_INT);

if ($pedalId) {
    $stmt = $pdo->prepare("SELECT stock FROM pedals WHERE id = ?");
    $stmt->execute([$pedalId]);
    $pedal = $stmt->fetch();

    if ($pedal) {
        $maxStock = (int)$pedal['stock'];

        switch ($action) {
            case 'add':
                $rawQty = $_POST['qty'] ?? 1;
                $qty = max(1, is_scalar($rawQty) ? (int)$rawQty : 1);
                $current = is_scalar($_SESSION['cart'][$pedalId] ?? null) ? (int)$_SESSION['cart'][$pedalId] : 0;
                $_SESSION['cart'][$pedalId] = min($maxStock, $current + $qty);
                break;

            case 'update':
                $rawQty = $_POST['qty'] ?? 1;
                $qty = is_scalar($rawQty) ? (int)$rawQty : 1;
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$pedalId]);
                } else {
                    $_SESSION['cart'][$pedalId] = min($maxStock, $qty);
                }
                break;
            case 'remove':
                unset($_SESSION['cart'][$pedalId]);
                break;

            case 'move_up':
            case 'move_down':
                $keys = array_keys($_SESSION['cart']);
                $idx = array_search($pedalId, $keys, true);
                if ($idx !== false) {
                    $swapIdx = ($action === 'move_up') ? $idx - 1 : $idx + 1;
                    if (isset($keys[$swapIdx])) {
                        [$keys[$idx], $keys[$swapIdx]] = [$keys[$swapIdx], $keys[$idx]];
                        $reordered = [];
                        foreach ($keys as $k) {
                            $reordered[$k] = $_SESSION['cart'][$k];
                        }
                        $_SESSION['cart'] = $reordered;
                    }
                }
                break;
        }
    }
}

$redirect = ($action === 'add') ? 'cart.php' : 'cart.php';
header("Location: $redirect");
exit;
