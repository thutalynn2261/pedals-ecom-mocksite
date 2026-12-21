<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin('admin/add_pedal.php');

$categories = ['Drive', 'Fuzz', 'Modulation', 'Delay', 'Reverb', 'Utility'];
$bypasses = ['True Bypass', 'Buffered'];
$errors = [];

$name = '';
$brand = '';
$category = 'Drive';
$vibeTag = 'Shoegaze';
$price = '';
$currentDraw = '30';
$bypassType = 'True Bypass';
$controls = 'Volume, Gain, Tone';
$description = '';
$stock = '10';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $brand = trim($_POST['brand'] ?? '');
    $category = $_POST['category'] ?? 'Drive';
    $vibeTag = trim($_POST['vibe_tag'] ?? '');
    $price = $_POST['price'] ?? '';
    $currentDraw = $_POST['current_draw_ma'] ?? '';
    $bypassType = $_POST['bypass_type'] ?? 'True Bypass';
    $controls = trim($_POST['controls'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $stock = $_POST['stock'] ?? '0';

    $uploadedFiles = normalizeUploadedFiles($_FILES['images'] ?? []);
    $validatedImages = [];
    if ($name === '' || $brand === '' || $vibeTag === '' || $controls === '' || $description === '') {
        $errors[] = 'fill in all required pedal fields.';
    }
    if (!in_array($category, $categories, true)) {
        $errors[] = 'invalid category.';
    }
    if (!in_array($bypassType, $bypasses, true)) {
        $errors[] = 'invalid bypass type.';
    }
    if (!is_numeric($price) || (float)$price < 0) {
        $errors[] = 'enter a valid non-negative price.';
    }
    if (filter_var($currentDraw, FILTER_VALIDATE_INT) === false || (int)$currentDraw < 0) {
        $errors[] = 'current draw (ma) must be a whole number.';
    }
    if (filter_var($stock, FILTER_VALIDATE_INT) === false || (int)$stock < 0) {
        $errors[] = 'stock must be a whole number.';
    }

    $imagePath = 'public/images/pedals/default.png';
    if (empty($errors) && isset($_FILES['image'])) {
        $upload = uploadPedalImage($_FILES['image'], $imagePath);
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        } else {
            $imagePath = $upload['path'];
        }
    }
    if (empty($errors) && !empty($uploadedFiles)) {
        foreach ($uploadedFiles as $singleFile) {
            $check = uploadPedalImage($singleFile, 'public/images/pedals/default.png');
            if (!$check['ok']) {
                $errors[] = $check['error'];
                break;
            }
            $validatedImages[] = $check['path'];
        }
    }

    if (empty($errors)) {
        $primaryImage = !empty($validatedImages) ? $validatedImages[0] : 'public/images/pedals/default.png';

        $stmt = $pdo->prepare("
        INSERT INTO pedals (name, brand, category, vibe_tag, price, current_draw_ma, bypass_type, controls, description, image_url, stock)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
        $stmt->execute([
            $name,
            $brand,
            $category,
            $vibeTag,
            (float)$price,
            (int)$currentDraw,
            $bypassType,
            $controls,
            $description,
            $primaryImage,
            (int)$stock
        ]);

        $newPedalId = (int)$pdo->lastInsertId();

        if (!empty($validatedImages)) {
            $imgInsert = $pdo->prepare("INSERT INTO pedal_images (pedal_id, image_url, sort_order) VALUES (?, ?, ?)");
            foreach ($validatedImages as $idx => $path) {
                $imgInsert->execute([$newPedalId, $path, $idx]);
            }
        }

        header('Location: index.php');
        exit;
    }
}


$pageTitle = 'add pedal';
require_once __DIR__ . 'adminheader.php';
?>

<a href="index.php" class="back-link">← back to dashboard</a>

<div class="auth-card" style="max-width: 640px;">
    <span class="eyebrow">inventory / new unit</span>
    <h1>add pedal</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert-box">
            <?php foreach ($errors as $err): ?>
                <p>• <?= e($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="add_pedal.php" enctype="multipart/form-data" class="stack-form">
        <label>
            <span>model name</span>
            <input type="text" name="name" value="<?= e($name) ?>" required>
        </label>

        <label>
            <span>brand</span>
            <input type="text" name="brand" value="<?= e($brand) ?>" required>
        </label>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
            <label>
                <span>category</span>
                <select name="category">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e(strtolower($cat)) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label>
                <span>vibe / genre tag</span>
                <input type="text" name="vibe_tag" value="<?= e($vibeTag) ?>" placeholder="e.g. shoegaze, 90s grunge" required>
            </label>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px;">
            <label>
                <span>price (usd)</span>
                <input type="number" step="0.01" min="0" name="price" value="<?= e((string)$price) ?>" required>
            </label>

            <label>
                <span>current draw (ma)</span>
                <input type="number" min="0" name="current_draw_ma" value="<?= e((string)$currentDraw) ?>" required>
            </label>

            <label>
                <span>stock qty</span>
                <input type="number" min="0" name="stock" value="<?= e((string)$stock) ?>" required>
            </label>
        </div>

        <label>
            <span>bypass type</span>
            <select name="bypass_type">
                <?php foreach ($bypasses as $bp): ?>
                    <option value="<?= e($bp) ?>" <?= $bypassType === $bp ? 'selected' : '' ?>><?= e(strtolower($bp)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>
            <span>controls</span>
            <input type="text" name="controls" value="<?= e($controls) ?>" required>
        </label>

        <label>
            <span>description</span>
            <textarea name="description" rows="3" required><?= e($description) ?></textarea>
        </label>

        <label>
            <span>pedal photos (select one or more — jpg, png, webp, max 3mb each)</span>
            <input type="file" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        </label>

        <button type="submit" class="btn btn-primary btn-lg" style="text-transform: lowercase;">save pedal</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>