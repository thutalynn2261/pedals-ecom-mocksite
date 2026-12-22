<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

$base = baseUrl();
$user = currentUser();
$cssPath = __DIR__ . '/public/css/style.css';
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
        <a href="index.php" class="brand" style="text-transform: lowercase;">
            <span class="brand-led"></span>
            stompbox<span>lab</span>
        </a>

        <nav class="nav-links">
            <a href="<?= $base ?>admin/index.php">dashboard</a>
            <a href="<?= $base ?>admin/orders.php">orders</a>
            <a href="<?= $base ?>admin/inventory.php">inventory</a>
            <a href="<?= $base ?>index.php">catalog</a>
            <?php if ($user): ?>
                <span><?= e(strtolower($user['full_name'])) ?>(admin)</span>
                <a href="<?= $base ?>customer/logout.php">sign out</a>
            <?php else: ?>
                <a href="<?= $base ?>customer/login.php">sign in</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="container main-content">