<?php
require_once 'config/db.php';
$pageTitle = 'Catalog';

$category = $_GET['category'] ?? '';
$vibe = $_GET['vibe'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT * FROM pedals WHERE 1=1";
$params = [];

if ($category !== '') {
    $sql .= " AND category = ?";
    $params[] = $category;
}
if ($vibe !== '') {
    $sql .= " AND vibe_tag = ?";
    $params[] = $vibe;
}
if ($search !== '') {
    $sql .= " AND (name LIKE ? OR brand LIKE ? OR description LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$pedals = $stmt->fetchAll();

$categories = ['drive', 'fuzz', 'modulation', 'delay', 'reverb', 'utility'];
$vibes = $pdo->query("SELECT DISTINCT vibe_tag FROM pedals ORDER BY vibe_tag")->fetchAll(PDO::FETCH_COLUMN);

require_once 'includes/header.php';
?>

<!--<section class="hero">
    <div>
        <span class="eyebrow">ANALOG & DSP EFFECTS</span>
        <h1>Build Your Signal Chain.</h1>
        <p>Spec-driven guitar effects with transparent power draw ratings and tone pairing—zero fluff.</p>
    </div>
</section>-->

<section class="filter-bar">
    <div class="category-pills">
        <a href="index.php" class="pill <?= $category === '' ? 'active' : '' ?>">all</a>
        <?php foreach ($categories as $cat): ?>
            <a href="index.php?category=<?= urlencode($cat) ?><?= $vibe ? '&vibe=' . urlencode($vibe) : '' ?>"
               class="pill <?= $category === $cat ? 'active' : '' ?>">
                <?= e($cat) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <form method="GET" action="index.php" class="search-form">
        <?php if ($category): ?>
            <input type="hidden" name="category" value="<?= e($category) ?>">
        <?php endif; ?>
        <select name="vibe" onchange="this.form.submit()">
            <option value="">all genres</option>
            <?php foreach ($vibes as $v): ?>
                <option class = "vibe-option"value="<?= e($v) ?>" <?= $vibe === $v ? 'selected' : '' ?>><?= e($v) ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="q" placeholder="search pedal or brand..." value="<?= e($search) ?>">
        <button type="submit" class="btn btn-secondary">Filter</button>
    </form>
</section>

<?php if (empty($pedals)): ?>
    <div class="empty-state">
        <h3>no pedals matched your filter.</h3>
        <a href="index.php" class="btn btn-primary">Reset Filters</a>
    </div>
<?php else: ?>
    <div class="pedal-grid">
        <?php foreach ($pedals as $pedal): ?>
            <article class="pedal-card">
                <a href="product.php?id=<?= (int)$pedal['id'] ?>" class="card-img-wrap">
                    <?php if (file_exists($pedal['image_url'])): ?>
                        <img src="<?= e($pedal['image_url']) ?>" alt="<?= e($pedal['name']) ?>">
                    <?php else: ?>
                        <div class="pedal-placeholder">
                            <div class="knobs"><span></span><span></span><span></span></div>
                            <div class="stomp-switch"></div>
                            <small class="mono"><?= e($pedal['category']) ?></small>
                        </div>
                    <?php endif; ?>
                    <span class="cat-tag cat-<?= strtolower(e($pedal['category'])) ?>"><?= e($pedal['category']) ?></span>
                </a>

                <div class="card-body">
                    <div class="card-meta">
                        <span class="brand-name"><?= e($pedal['brand']) ?></span>
                        <span class="vibe-chip"><?= e($pedal['vibe_tag']) ?></span>
                    </div>
                    <h3><a href="product.php?id=<?= (int)$pedal['id'] ?>"><?= e($pedal['name']) ?></a></h3>
                    <p class="card-desc"><?= e($pedal['description']) ?></p>

                    <div class="spec-strip mono">
                        <span><?= (int)$pedal['current_draw_ma'] ?>mA</span>
                        <span>•</span>
                        <span><?= e($pedal['bypass_type']) ?></span>
                    </div>

                    <div class="card-footer">
                        <span class="price mono">$<?= number_format($pedal['price'], 2) ?></span>
                        <?php if ((int)$pedal['stock'] > 0): ?>
                            <form method="POST" action="cart_action.php">
                                <input type="hidden" name="action" value="add">
                                <input type="hidden" name="pedal_id" value="<?= (int)$pedal['id'] ?>">
                                <button type="submit" class="btn btn-primary">+ Add</button>
                            </form>
                        <?php else: ?>
                            <span class="out-of-stock">Sold Out</span>
                        <?php endif; ?>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>