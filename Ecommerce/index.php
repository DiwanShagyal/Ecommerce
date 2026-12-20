<?php
/**
 * Storefront Homepage - BlueCart
 * Clean hero banner, category chips, search/sort filtering, responsive product grid.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$categories = get_categories();
$catSlug = trim((string)($_GET['cat'] ?? ''));
$query   = trim((string)($_GET['q'] ?? ''));
$sort    = trim((string)($_GET['sort'] ?? 'newest'));

$where = ['p.[is_active] = 1'];
$params = [];

if ($catSlug !== '') {
    $where[] = 'cat.[cat_slug] = ?';
    $params[] = $catSlug;
}

if ($query !== '') {
    // MS Access LIKE is case-insensitive with standard ACE driver
    $like = '%' . $query . '%';
    $where[] = '(p.[title] LIKE ? OR p.[short_desc] LIKE ? OR cat.[cat_name] LIKE ? OR u.[store_name] LIKE ?)';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$orderBy = match ($sort) {
    'price_asc'  => 'p.[price] ASC',
    'price_desc' => 'p.[price] DESC',
    'title_asc'  => 'p.[title] ASC',
    default      => 'p.[product_id] DESC',
};

$sql = 'SELECT p.[product_id], p.[title], p.[price], p.[stock_qty], p.[short_desc], p.[image_path], p.[sku],
               cat.[cat_name], cat.[cat_slug],
               u.[full_name] AS seller_name, u.[store_name]
        FROM ([products] p
        INNER JOIN [categories] cat ON p.[category_id] = cat.[category_id])
        INNER JOIN [users] u ON p.[seller_id] = u.[user_id]
        WHERE ' . implode(' AND ', $where) . '
        ORDER BY ' . $orderBy;

$products = db_fetch_all($sql, $params);

$totalProductsCount = (int)db_scalar('SELECT COUNT(*) FROM [products] WHERE [is_active] = 1', [], 0);
$totalSellersCount  = (int)db_scalar("SELECT COUNT(*) FROM [users] WHERE [role] = 'seller'", [], 0);

$pageTitle = $query !== '' ? 'Search: ' . $query : ($catSlug !== '' ? ucwords(str_replace('-', ' ', $catSlug)) : 'Shop');
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($query === '' && $catSlug === ''): ?>
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-content">
            <span class="hero-eyebrow">
                <?= icon('sparkles', 14) ?>
                <span>Trusted Multi-Vendor Marketplace</span>
            </span>
            <h1>Curated essentials.<br><span>Built for effortless shopping.</span></h1>
            <p class="hero-sub">
                Discover modern tech, workspace gear, and everyday favorites from verified independent sellers — powered by PHP &amp; Microsoft Access.
            </p>
            <div class="hero-actions">
                <a href="#catalog" class="btn btn-primary btn-lg">
                    Browse Catalog <?= icon('arrow-right', 17) ?>
                </a>
                <?php if (is_seller()): ?>
                    <a href="<?= e(base_url('seller_add_product.php')) ?>" class="btn btn-outline-white btn-lg">
                        <?= icon('plus', 17) ?> List a Product
                    </a>
                <?php else: ?>
                    <a href="<?= e(base_url('register.php?role=seller')) ?>" class="btn btn-outline-white btn-lg">
                        <?= icon('store', 17) ?> Become a Seller
                    </a>
                <?php endif; ?>
            </div>
            <div class="hero-stats">
                <div class="hero-stat">
                    <strong><?= $totalProductsCount ?>+</strong>
                    <span>Active Products</span>
                </div>
                <div class="hero-stat">
                    <strong><?= $totalSellersCount ?>+</strong>
                    <span>Verified Stores</span>
                </div>
                <div class="hero-stat">
                    <strong>$100+</strong>
                    <span>Free Shipping</span>
                </div>
            </div>
        </div>

        <div class="hero-visual">
            <div class="hero-card-stack">
                <div class="hero-feature-card">
                    <div class="hfc-badge">Featured</div>
                    <img src="<?= e(base_url('assets/images/products/laptop.svg')) ?>" alt="AeroBook 14 Ultrabook">
                    <div class="hfc-info">
                        <span>Electronics</span>
                        <strong>AeroBook 14 Ultrabook</strong>
                        <p>$949.00</p>
                    </div>
                </div>
                <div class="hero-mini-card">
                    <span class="hmc-icon"><?= icon('shield', 18) ?></span>
                    <div>
                        <strong>Buyer Protection</strong>
                        <span>Secure checkout &amp; order tracking</span>
                    </div>
                </div>
                <div class="hero-mini-card hmc-top">
                    <span class="hmc-icon"><?= icon('truck', 18) ?></span>
                    <div>
                        <strong>Fast Dispatch</strong>
                        <span>Direct from seller inventory</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="trust-strip">
    <div class="container trust-grid">
        <div class="trust-item">
            <span class="trust-icon"><?= icon('truck', 20) ?></span>
            <div>
                <strong>Free Shipping</strong>
                <span>On orders over $100</span>
            </div>
        </div>
        <div class="trust-item">
            <span class="trust-icon"><?= icon('shield', 20) ?></span>
            <div>
                <strong>Protected Orders</strong>
                <span>Real-time status tracking</span>
            </div>
        </div>
        <div class="trust-item">
            <span class="trust-icon"><?= icon('store', 20) ?></span>
            <div>
                <strong>Seller Dashboards</strong>
                <span>Add &amp; manage items easily</span>
            </div>
        </div>
        <div class="trust-item">
            <span class="trust-icon"><?= icon('database', 20) ?></span>
            <div>
                <strong>MS Access Backend</strong>
                <span>Live ODBC .accdb integration</span>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section" id="catalog">
    <div class="container">
        <div class="catalog-toolbar">
            <div>
                <h2 class="section-title">
                    <?php if ($query !== ''): ?>
                        Results for “<?= e($query) ?>”
                    <?php elseif ($catSlug !== ''): ?>
                        <?= e(ucwords(str_replace('-', ' ', $catSlug))) ?>
                    <?php else: ?>
                        Explore Products
                    <?php endif; ?>
                </h2>
                <p class="section-sub"><?= count($products) ?> item<?= count($products) === 1 ? '' : 's' ?> available</p>
            </div>

            <form method="get" action="index.php" class="sort-form">
                <?php if ($catSlug !== ''): ?>
                    <input type="hidden" name="cat" value="<?= e($catSlug) ?>">
                <?php endif; ?>
                <?php if ($query !== ''): ?>
                    <input type="hidden" name="q" value="<?= e($query) ?>">
                <?php endif; ?>
                <label for="sortSelect">Sort by</label>
                <select id="sortSelect" name="sort" class="select-control" onchange="this.form.submit()">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                    <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
                    <option value="title_asc" <?= $sort === 'title_asc' ? 'selected' : '' ?>>Name: A to Z</option>
                </select>
            </form>
        </div>

        <div class="category-chips">
            <a href="<?= e(base_url('index.php' . ($query !== '' ? '?q=' . urlencode($query) : ''))) ?>"
               class="chip <?= $catSlug === '' ? 'active' : '' ?>">
                All Categories
            </a>
            <?php foreach ($categories as $cat): ?>
                <?php
                    $href = 'index.php?cat=' . urlencode((string)$cat['cat_slug'])
                          . ($query !== '' ? '&q=' . urlencode($query) : '')
                          . ($sort !== 'newest' ? '&sort=' . urlencode($sort) : '');
                ?>
                <a href="<?= e(base_url($href)) ?>"
                   class="chip <?= $catSlug === (string)$cat['cat_slug'] ? 'active' : '' ?>">
                    <?= icon((string)($cat['cat_icon'] ?? 'tag'), 15) ?>
                    <span><?= e($cat['cat_name']) ?></span>
                </a>
            <?php endforeach; ?>
            <?php if ($catSlug !== '' || $query !== ''): ?>
                <a href="<?= e(base_url('index.php')) ?>" class="chip chip-clear">Clear Filters &times;</a>
            <?php endif; ?>
        </div>

        <?php if (empty($products)): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= icon('search', 32) ?></div>
                <h3>No matching products found</h3>
                <p>Try adjusting your search keywords or explore another category.</p>
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-primary">View All Products</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($products as $product): ?>
                    <?php include __DIR__ . '/includes/product_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
