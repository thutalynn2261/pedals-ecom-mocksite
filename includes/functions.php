<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isAdmin(): bool {
    return isLoggedIn() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

function requireAdmin(string $redirectAfter = 'admin/index.php'): void {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $redirectAfter;
        header('Location: ../customer/login.php');
        exit;
    }
    if (!isAdmin()) {
        http_response_code(403);
        echo 'access denied: admin role required.';
        exit;
    }
}

function uploadPedalImage(array $file, string $currentPath = 'public/images/pedals/default.png'): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'path' => $currentPath, 'error' => null];
    }

    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => $currentPath, 'error' => 'file upload failed.'];
    }

    $maxBytes = 3 * 1024 * 1024; // 3 MB
    if (($file['size'] ?? 0) > $maxBytes) {
        return ['ok' => false, 'path' => $currentPath, 'error' => 'image must be 3mb or smaller.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!isset($allowed[$mime])) {
        return ['ok' => false, 'path' => $currentPath, 'error' => 'only jpg, png, or webp images are allowed.'];
    }

    $uploadDir = __DIR__ . '/../public/images/pedals';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }

    $filename = 'pedal_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
    $destAbs = $uploadDir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destAbs)) {
        return ['ok' => false, 'path' => $currentPath, 'error' => 'could not save uploaded image.'];
    }

    return ['ok' => true, 'path' => 'public/images/pedals/' . $filename, 'error' => null];
}

function baseUrl(): string {
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    if (preg_match('#/(customer|admin)/[^/]+$#', $script)) {
        return '../';
    }
    return '';
}

function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool {
    return !empty($_SESSION['user']);
}

function requireLogin(string $redirectAfter = 'customer/account.php'): void {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] =$redirectAfter;
        header('Location: ' . baseUrl() . 'customer/login.php');
        exit;
    }
}

function getCartCount(): int {
    if (empty($_SESSION['cart'])) {
        return 0;
    }
    return array_sum($_SESSION['cart']);
}

function getCartDetails(PDO $pdo): array {
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart) || empty($cart)) {
        return ['items' => [], 'subtotal' => 0.0, 'total_ma' => 0];
    }

    // Keep only valid integer pedal IDs with positive integer quantities
    $cleanCart = [];
    foreach ($cart as $pedalId => $qty) {
        $id = filter_var($pedalId, FILTER_VALIDATE_INT);
        $cleanQty = filter_var($qty, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0 && $cleanQty !== false && $cleanQty > 0) {
            $cleanCart[$id] = $cleanQty;
        }
    }

    $_SESSION['cart'] = $cleanCart;

    if (empty($cleanCart)) {
        return ['items' => [], 'subtotal' => 0.0, 'total_ma' => 0];
    }

    $ids = array_keys($cleanCart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM pedals WHERE id IN ($placeholders)");
    $stmt->execute($ids);

    $pedalsById = [];
    foreach ($stmt->fetchAll() as $row) {
        $pedalsById[(int)$row['id']] = $row;
    }

    $items = [];
    $subtotal = 0.0;
    $totalMa = 0;

    foreach ($cleanCart as $pedalId => $qty) {
        if (!isset($pedalsById[$pedalId])) {
            continue;
        }
        $pedal = $pedalsById[$pedalId];
        $unitPrice = is_scalar($pedal['price']) ? (float)$pedal['price'] : 0.0;
        $unitMa = is_scalar($pedal['current_draw_ma']) ? (int)$pedal['current_draw_ma'] : 0;

        $lineTotal = $unitPrice * $qty;
        $lineMa = $unitMa * $qty;

        $items[] = [
            'pedal' => $pedal,
            'qty' => $qty,
            'line_total' => $lineTotal,
            'line_ma' => $lineMa
        ];
        $subtotal += $lineTotal;
        $totalMa += $lineMa;
    }

    return [
        'items' => $items,
        'subtotal' => $subtotal,
        'total_ma' => $totalMa
    ];
}

function normalizeUploadedFiles(array $filesField): array {
    if (empty($filesField['name']) || !is_array($filesField['name'])) {
        return [];
    }

    $normalized = [];
    $count = count($filesField['name']);

    for ($i = 0; $i < $count; $i++) {
        $error = $filesField['error'][$i] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $normalized[] = [
            'name'     => $filesField['name'][$i] ?? '',
            'type'     => $filesField['type'][$i] ?? '',
            'tmp_name' => $filesField['tmp_name'][$i] ?? '',
            'error'    => $error,
            'size'     => $filesField['size'][$i] ?? 0,
        ];
    }

    return $normalized;
}

function savePedalGalleryImages(PDO $pdo, int $pedalId, array $filesField, string $fallbackPath = 'public/images/pedals/default.png'): array {
    $files = normalizeUploadedFiles($filesField);
    if (empty($files)) {
        return ['ok' => true, 'saved_paths' => [], 'error' => null];
    }

    // Start sort_order after any existing images for this pedal
    $orderStmt = $pdo->prepare("SELECT COALESCE(MAX(sort_order), -1) + 1 FROM pedal_images WHERE pedal_id = ?");
    $orderStmt->execute([$pedalId]);
    $nextOrder = (int)$orderStmt->fetchColumn();

    $insertStmt = $pdo->prepare("INSERT INTO pedal_images (pedal_id, image_url, sort_order) VALUES (?, ?, ?)");
    $savedPaths = [];

    foreach ($files as $singleFile) {
        $upload = uploadPedalImage($singleFile, $fallbackPath);
        if (!$upload['ok']) {
            return ['ok' => false, 'saved_paths' => $savedPaths, 'error' => $upload['error']];
        }

        $insertStmt->execute([$pedalId, $upload['path'], $nextOrder]);
        $savedPaths[] = $upload['path'];
        $nextOrder++;
    }

    return ['ok' => true, 'saved_paths' => $savedPaths, 'error' => null];
}