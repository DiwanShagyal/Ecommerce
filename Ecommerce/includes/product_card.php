<?php
/**
 * Reusable Product Card Component
 * Expects $product array with product_id, title, price, stock_qty, image_path, cat_name, store_name, seller_name, short_desc.
 */
$pId    = (int)$product['product_id'];
$pStock = (int)$product['stock_qty'];
$pImg   = product_image_src($product['image_path'] ?? '');
$pStore = trim((string)($product['store_name'] ?? '')) !== '' ? $product['store_name'] : ($product['seller_name'] ?? 'BlueCart Seller');
$returnUrl = basename($_SERVER['REQUEST_URI'] ?? 'index.php');
?>
<article class="product-card">
    <a href="<?= e(base_url('product.php?id=' . $pId)) ?>" class="product-thumb">
        <img src="<?= e($pImg) ?>" alt="<?= e($product['title']) ?>" loading="lazy">
        <?php if ($pStock <= 0): ?>
            <span class="stock-chip chip-out">Out of stock</span>
        <?php elseif ($pStock <= 5): ?>
            <span class="stock-chip chip-low">Only <?= $pStock ?> left</span>
        <?php endif; ?>
    </a>

    <div class="product-body">
        <div class="product-meta">
            <span class="product-cat"><?= e($product['cat_name'] ?? 'General') ?></span>
            <span class="product-seller" title="Seller"><?= e($pStore) ?></span>
        </div>

        <h3 class="product-title">
            <a href="<?= e(base_url('product.php?id=' . $pId)) ?>"><?= e($product['title']) ?></a>
        </h3>

        <p class="product-snippet"><?= e($product['short_desc'] ?? '') ?></p>

        <div class="product-footer">
            <div class="product-price"><?= money($product['price']) ?></div>

            <?php if ($pStock > 0): ?>
                <form action="<?= e(base_url('actions/cart_action.php')) ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= $pId ?>">
                    <input type="hidden" name="quantity" value="1">
                    <input type="hidden" name="return_to" value="<?= e($returnUrl) ?>">
                    <button type="submit" class="btn btn-primary btn-sm add-cart-btn">
                        <?= icon('cart', 15) ?>
                        <span>Add</span>
                    </button>
                </form>
            <?php else: ?>
                <a href="<?= e(base_url('product.php?id=' . $pId)) ?>" class="btn btn-outline btn-sm">Details</a>
            <?php endif; ?>
        </div>
    </div>
</article>
