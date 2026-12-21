<?php
require_once 'config/db.php';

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

$pageTitle = $pedal['name'];

// Fetch 3 complementary pedals from different categories
$pairStmt = $pdo->prepare("SELECT * FROM pedals WHERE id != ? AND category != ? ORDER BY RAND() LIMIT 3");
$pairStmt->execute([$pedal['id'], $pedal['category']]);
$pairings = $pairStmt->fetchAll();

// Fetch gallery images
$imgStmt = $pdo->prepare("SELECT image_url FROM pedal_images WHERE pedal_id = ? ORDER BY sort_order ASC, id ASC");
$imgStmt->execute([$pedal['id']]);
$gallery = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

if (empty($gallery) && !empty($pedal['image_url'])) {
    $gallery = [$pedal['image_url']];
}
if (empty($gallery)) {
    $gallery = ['']; // triggers placeholder slide
}
require_once 'includes/header.php';
?>

<a href="index.php" class="back-link">← Back to Catalog</a>

<div class="product-detail">
    <div class="detail-media">
        <div class="carousel" data-carousel>
            <div class="carousel-track">
                <?php foreach ($gallery as $idx => $imgPath): ?>
                    <div class="carousel-slide <?= $idx === 0 ? 'is-active' : '' ?>" data-slide="<?= $idx ?>">
                        <?php if ($imgPath !== '' && file_exists(__DIR__ . '/' . $imgPath)): ?>
                            <img src="<?= e($imgPath) ?>" alt="<?= e(strtolower($pedal['name'])) ?> view <?= $idx + 1 ?>">
                        <?php else: ?>
                            <div class="pedal-placeholder large">
                                <div class="knobs"><span></span><span></span><span></span></div>
                                <div class="stomp-switch"></div>
                                <small class="mono"><?= e(strtolower($pedal['name'])) ?> #<?= $idx + 1 ?></small>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (count($gallery) > 1): ?>
                <button type="button" class="carousel-btn prev" aria-label="previous image">‹</button>
                <button type="button" class="carousel-btn next" aria-label="next image">›</button>

                <div class="carousel-dots" role="tablist" aria-label="product images">
                    <?php foreach ($gallery as $idx => $_): ?>
                        <button type="button"
                            class="carousel-dot <?= $idx === 0 ? 'is-active' : '' ?>"
                            data-dot="<?= $idx ?>"
                            aria-label="image <?= $idx + 1 ?>"></button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="detail-info">
        <div class="card-meta">
            <span class="cat-tag cat-<?= strtolower(e($pedal['category'])) ?>"><?= e($pedal['category']) ?></span>
            <span class="vibe-chip"><?= e($pedal['vibe_tag']) ?></span>
        </div>

        <p class="brand-name large"><?= e($pedal['brand']) ?></p>
        <h1><?= e($pedal['name']) ?></h1>
        <p class="detail-price mono">$<?= number_format($pedal['price'], 2) ?></p>
        <p class="detail-desc"><?= e($pedal['description']) ?></p>

        <table class="spec-table">
            <tr>
                <th>Controls</th>
                <td><?= e($pedal['controls']) ?></td>
            </tr>
            <tr>
                <th>Bypass</th>
                <td><?= e($pedal['bypass_type']) ?></td>
            </tr>
            <tr>
                <th>Power Requirement</th>
                <td class="mono">9V DC Center-Negative / <?= (int)$pedal['current_draw_ma'] ?>mA</td>
            </tr>
            <tr>
                <th>Availability</th>
                <td><?= (int)$pedal['stock'] > 0 ? (int)$pedal['stock'] . ' in stock' : 'Out of stock' ?></td>
            </tr>
        </table>

        <?php if ((int)$pedal['stock'] > 0): ?>
            <form method="POST" action="cart_action.php" class="detail-actions">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="pedal_id" value="<?= (int)$pedal['id'] ?>">
                <input type="number" name="qty" value="1" min="1" max="<?= (int)$pedal['stock'] ?>" class="qty-input">
                <button type="submit" class="btn btn-primary btn-lg">Add to Signal Chain</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($pairings)): ?>
    <section class="pairings-section">
        <h2>Pairs Well With</h2>
        <div class="pedal-grid compact">
            <?php foreach ($pairings as $item): ?>
                <article class="pedal-card">
                    <div class="card-body">
                        <span class="brand-name"><?= e($item['brand']) ?> • <?= e($item['category']) ?></span>
                        <h3><a href="product.php?id=<?= (int)$item['id'] ?>"><?= e($item['name']) ?></a></h3>
                        <div class="card-footer">
                            <span class="price mono">$<?= number_format($item['price'], 2) ?></span>
                            <a href="product.php?id=<?= (int)$item['id'] ?>" class="btn btn-secondary">View</a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>