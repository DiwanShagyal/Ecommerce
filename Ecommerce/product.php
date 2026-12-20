<?php
/**
 * Product Detail Page
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$productId = (int)($_GET['id'] ?? 0);
$product = db_fetch_one(
    'SELECT p.*, cat.[cat_name], cat.[cat_slug],
            u.[full_name] AS seller_name, u.[store_name], u.[city] AS seller_city
     FROM ([products] p
     INNER JOIN [categories] cat ON p.[category_id] = cat.[category_id])
     INNER JOIN [users] u ON p.[seller_id] = u.[user_id]
     WHERE p.[product_id] = ?',
    [$productId]
);

if (!$product) {
    flash('error', 'Product not found.');
    redirect('index.php');
}

$stock = (int)$product['stock_qty'];
$storeName = trim((string)($product['store_name'] ?? '')) !== '' ? $product['store_name'] : $product['seller_name'];
$isOwner = current_user_id() === (int)$product['seller_id'];

$related = db_fetch_all(
    'SELECT TOP 4 p.[product_id], p.[title], p.[price], p.[stock_qty], p.[short_desc], p.[image_path],
                  cat.[cat_name], u.[full_name] AS seller_name, u.[store_name]
     FROM ([products] p
     INNER JOIN [categories] cat ON p.[category_id] = cat.[category_id])
     INNER JOIN [users] u ON p.[seller_id] = u.[user_id]
     WHERE p.[is_active] = 1 AND p.[category_id] = ? AND p.[product_id] <> ?
     ORDER BY p.[product_id] DESC',
    [(int)$product['category_id'], $productId]
);

$pageTitle = (string)$product['title'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-sm">
    <div class="container">
        <nav class="breadcrumb">
            <a href="<?= e(base_url('index.php')) ?>">Home</a>
            <span>/</span>
            <a href="<?= e(base_url('index.php?cat=' . urlencode((string)$product['cat_slug']))) ?>"><?= e($product['cat_name']) ?></a>
            <span>/</span>
            <span><?= e($product['title']) ?></span>
        </nav>

        <div class="detail-grid">
            <div class="detail-gallery">
                <div class="detail-img-wrap">
                    <img src="<?= e(product_image_src($product['image_path'] ?? '')) ?>" alt="<?= e($product['title']) ?>">
                </div>
            </div>

            <div class="detail-info">
                <div class="detail-top-meta">
                    <a href="<?= e(base_url('index.php?cat=' . urlencode((string)$product['cat_slug']))) ?>" class="badge badge-primary">
                        <?= e($product['cat_name']) ?>
                    </a>
                    <?php if (!empty($product['sku'])): ?>
                        <span class="sku-label">SKU: <?= e($product['sku']) ?></span>
                    <?php endif; ?>
                </div>

                <h1 class="detail-title"><?= e($product['title']) ?></h1>
                <p class="detail-short"><?= e($product['short_desc']) ?></p>

                <div class="detail-price-row">
                    <span class="detail-price"><?= money($product['price']) ?></span>
                    <?php if ((int)$product['is_active'] !== 1): ?>
                        <span class="badge badge-neutral">Hidden / Archived</span>
                    <?php elseif ($stock <= 0): ?>
                        <span class="badge badge-danger">Out of Stock</span>
                    <?php elseif ($stock <= 5): ?>
                        <span class="badge badge-warning">Low Stock · <?= $stock ?> left</span>
                    <?php else: ?>
                        <span class="badge badge-success">In Stock · <?= $stock ?> available</span>
                    <?php endif; ?>
                </div>

                <div class="seller-box">
                    <span class="seller-box-icon"><?= icon('store', 20) ?></span>
                    <div>
                        <small>Sold &amp; fulfilled by</small>
                        <strong><?= e($storeName) ?></strong>
                        <?php if (!empty($product['seller_city'])): ?>
                            <span> · <?= e($product['seller_city']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if ($isOwner): ?>
                    <div class="detail-owner-bar">
                        <span>This is your product listing.</span>
                        <a href="<?= e(base_url('seller_add_product.php?edit=' . $productId)) ?>" class="btn btn-primary btn-sm">
                            <?= icon('edit', 15) ?> Edit Listing
                        </a>
                    </div>
                <?php elseif ((int)$product['is_active'] === 1 && $stock > 0): ?>
                    <form action="<?= e(base_url('actions/cart_action.php')) ?>" method="post" class="detail-cart-form">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= $productId ?>">
                        <input type="hidden" name="return_to" value="<?= e('product.php?id=' . $productId) ?>">

                        <div class="qty-control" data-max="<?= $stock ?>">
                            <button type="button" class="qty-btn" data-step="-1" aria-label="Decrease quantity">&minus;</button>
                            <input type="number" name="quantity" value="1" min="1" max="<?= $stock ?>" aria-label="Quantity">
                            <button type="button" class="qty-btn" data-step="1" aria-label="Increase quantity">+</button>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg flex-1">
                            <?= icon('cart', 18) ?> Add to Cart
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-warning">
                        <span class="alert-icon"><?= icon('alert', 18) ?></span>
                        <span class="alert-text">This item is currently unavailable for purchase.</span>
                    </div>
                <?php endif; ?>

                <div class="detail-perks">
                    <div><?= icon('truck', 16) ?> Free shipping on orders over $100</div>
                    <div><?= icon('shield', 16) ?> Buyer protection &amp; easy order tracking</div>
                    <div><?= icon('check-circle', 16) ?> Verified stock stored in MS Access</div>
                </div>

                <?php if (trim((string)$product['description']) !== ''): ?>
                    <div class="detail-description">
                        <h3>Product Description</h3>
                        <p><?= nl2br(e($product['description'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($related)): ?>
            <div class="related-section">
                <h2 class="section-title">Related Products</h2>
                <div class="product-grid">
                    <?php foreach ($related as $product): ?>
                        <?php include __DIR__ . '/includes/product_card.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
