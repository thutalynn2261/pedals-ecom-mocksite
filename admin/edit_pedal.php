<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin('admin/index.php');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM pedals WHERE id = ?");
$stmt->execute([$id]);
$pedal = $stmt->fetch();

if (!$pedal) {
    header('Location: index.php');
    exit;
}

$categories = ['Drive', 'Fuzz', 'Modulation', 'Delay', 'Reverb', 'Utility'];
$bypasses = ['True Bypass', 'Buffered'];
$errors = [];

$name = $pedal['name'];
$brand = $pedal['brand'];
$category = $pedal['category'];
$vibeTag = $pedal['vibe_tag'];
$price = $pedal['price'];
$currentDraw = $pedal['current_draw_ma'];
$bypassType = $pedal['bypass_type'];
$controls = $pedal['controls'];
$description = $pedal['description'];
$stock = $pedal['stock'];
$imagePath = $pedal['image_url'];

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

    if (empty($errors) && isset($_FILES['image'])) {
        $upload = uploadPedalImage($_FILES['image'], $imagePath);
        if (!$upload['ok']) {
            $errors[] = $upload['error'];
        } else {
            $imagePath = $upload['path'];
        }
    }
    if (empty($errors) && !empty($_FILES['images'])) {
        $galleryResult = savePedalGalleryImages($pdo, $id, $_FILES['images'], $imagePath);
        if (!$galleryResult['ok']) {
            $errors[] = $galleryResult['error'];
        } elseif (!empty($galleryResult['saved_paths'])) {
            if ($imagePath === 'public/images/pedals/default.png' || $imagePath === '') {
                $imagePath = $galleryResult['saved_paths'][0];
            }
        }
    }
    if (empty($errors)) {
        $upd = $pdo->prepare("
            UPDATE pedals
            SET name = ?, brand = ?, category = ?, vibe_tag = ?, price = ?, current_draw_ma = ?, bypass_type = ?, controls = ?, description = ?, image_url = ?, stock = ?
            WHERE id = ?
        ");
        $upd->execute([
            $name,
            $brand,
            $category,
            $vibeTag,
            (float)$price,
            (int)$currentDraw,
            $bypassType,
            $controls,
            $description,
            $imagePath,
            (int)$stock,
            $id
        ]);
        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'edit pedal';
require_once __DIR__ . 'adminheader.php';
?>

<a href="index.php" class="back-link">← back to dashboard</a>

<div class="auth-card" style="max-width: 640px;">
    <span class="eyebrow">inventory / unit #<?= (int)$id ?></span>
    <h1>edit pedal</h1>

    <?php if (!empty($errors)): ?>
        <div class="alert-box">
            <?php foreach ($errors as $err): ?>
                <p>• <?= e($err) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="edit_pedal.php?id=<?= (int)$id ?>" enctype="multipart/form-data" class="stack-form">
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
                <input type="text" name="vibe_tag" value="<?= e($vibeTag) ?>" required>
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
            <span>add more pedal photos (current primary: <?= e($imagePath) ?>)</span>
            <input type="file" name="images[]" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        </label>

        <button type="submit" class="btn btn-primary btn-lg" style="text-transform: lowercase;">update pedal</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>