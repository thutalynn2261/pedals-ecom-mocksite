<?php
require_once __DIR__ . '/functions.php';
$base = baseUrl();
$cartCount = getCartCount();
$cssPath = __DIR__ . $base . '/public/css/style.css';

if (isAdmin()) {
    require_once __DIR__ . '/../admin/adminheader.php';
    return;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e(strtolower($pageTitle)) . ' — ' : '' ?>stompbox lab</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>public/css/style.css?v=<?= file_exists($cssPath) ? filemtime($cssPath) : time() ?>">
</head>
<body>
<header class="navbar">
    <div class="container nav-inner">
        <a href="<?= $base ?>index.php" class="brand" style="text-transform: lowercase;">
            <span class="brand-led"></span>
            stompbox<span>lab</span>
        </a>

        <nav class="nav-links">
            <a href="<?= $base ?>index.php">catalog</a>
            <?php if (isLoggedIn()): ?>
                <a href="<?= $base ?>customer/account.php">account (<?= e(strtolower($_SESSION['user']['full_name'])) ?>)</a>
                <a href="<?= $base ?>customer/logout.php">sign out</a>
            <?php else: ?>
                <a href="<?= $base ?>customer/login.php">sign in</a>
            <?php endif; ?>
            <a href="<?= $base ?>cart.php" class="cart-pill">
                signal chain <span class="badge"><?= $cartCount ?></span>
            </a>
        </nav>
    </div>
</header>
<main class="container main-content">