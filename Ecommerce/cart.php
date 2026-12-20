<?php
/**
 * Shopping Cart Page
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$cart = get_cart_details();
$pageTitle = 'Shopping Cart';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-sm">
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Shopping Cart</h1>
                <p class="text-muted">
                    <?= count($cart['items']) ?> unique item<?= count($cart['items']) === 1 ? '' : 's' ?>
                    <?php if (is_logged_in()): ?>
                        · Saved to your account in MS Access
                    <?php else: ?>
                        · <a href="<?= e(base_url('login.php')) ?>">Sign in</a> to save your cart and checkout
                    <?php endif; ?>
                </p>
            </div>
            <?php if (!empty($cart['items'])): ?>
                <form action="<?= e(base_url('actions/cart_action.php')) ?>" method="post" onsubmit="return confirm('Clear all items from your cart?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="btn btn-outline btn-sm">Clear Cart</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if (empty($cart['items'])): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= icon('cart', 34) ?></div>
                <h3>Your cart is empty</h3>
                <p>Explore our marketplace and add products you love to get started.</p>
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-primary btn-lg">Start Shopping</a>
            </div>
        <?php else: ?>
            <div class="cart-layout">
                <div class="card card-flush">
                    <div class="table-responsive">
                        <table class="data-table cart-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>Price</th>
                                    <th>Quantity</th>
                                    <th>Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart['items'] as $item): ?>
                                    <?php
                                        $pid = (int)$item['product_id'];
                                        $stock = (int)$item['stock_qty'];
                                        $store = trim((string)($item['store_name'] ?? '')) !== '' ? $item['store_name'] : $item['seller_name'];
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="cart-product-cell">
                                                <a href="<?= e(base_url('product.php?id=' . $pid)) ?>" class="table-thumb">
                                                    <img src="<?= e(product_image_src($item['image_path'])) ?>" alt="<?= e($item['title']) ?>">
                                                </a>
                                                <div>
                                                    <a href="<?= e(base_url('product.php?id=' . $pid)) ?>" class="row-title"><?= e($item['title']) ?></a>
                                                    <div class="row-meta"><?= e($item['cat_name']) ?> · <?= e($store) ?></div>
                                                    <?php if ($stock <= 5 && $stock > 0): ?>
                                                        <div class="text-warning small">Only <?= $stock ?> left in stock</div>
                                                    <?php elseif ($stock <= 0): ?>
                                                        <div class="text-danger small">Out of stock</div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="nowrap font-medium"><?= money($item['price']) ?></td>
                                        <td>
                                            <form action="<?= e(base_url('actions/cart_action.php')) ?>" method="post" class="inline-qty-form">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                                <div class="qty-control qty-sm" data-max="<?= max(1, $stock) ?>">
                                                    <button type="button" class="qty-btn" data-step="-1">&minus;</button>
                                                    <input type="number" name="quantity" value="<?= (int)$item['quantity'] ?>" min="1" max="<?= max(1, $stock) ?>">
                                                    <button type="button" class="qty-btn" data-step="1">+</button>
                                                </div>
                                                <button type="submit" class="btn btn-soft btn-xs">Update</button>
                                            </form>
                                        </td>
                                        <td class="nowrap font-bold text-navy"><?= money($item['line_total']) ?></td>
                                        <td class="text-right">
                                            <form action="<?= e(base_url('actions/cart_action.php')) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="remove">
                                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                                <button type="submit" class="icon-btn icon-btn-danger" title="Remove item" aria-label="Remove item">
                                                    <?= icon('trash', 16) ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <aside class="card summary-card">
                    <h3>Order Summary</h3>
                    <div class="summary-rows">
                        <div class="summary-row">
                            <span>Subtotal</span>
                            <strong><?= money($cart['subtotal']) ?></strong>
                        </div>
                        <div class="summary-row">
                            <span>Shipping</span>
                            <strong><?= $cart['shipping'] == 0.0 ? '<span class="text-success">Free</span>' : money($cart['shipping']) ?></strong>
                        </div>
                        <?php if ($cart['subtotal'] > 0 && $cart['subtotal'] < 100): ?>
                            <div class="shipping-note">
                                Add <strong><?= money(100 - $cart['subtotal']) ?></strong> more for free shipping!
                            </div>
                        <?php endif; ?>
                        <div class="summary-divider"></div>
                        <div class="summary-row summary-total">
                            <span>Total</span>
                            <strong><?= money($cart['total']) ?></strong>
                        </div>
                    </div>

                    <?php if (is_logged_in()): ?>
                        <a href="<?= e(base_url('checkout.php')) ?>" class="btn btn-primary btn-lg btn-block">
                            Proceed to Checkout <?= icon('arrow-right', 17) ?>
                        </a>
                    <?php else: ?>
                        <a href="<?= e(base_url('checkout.php')) ?>" class="btn btn-primary btn-lg btn-block">
                            Sign In to Checkout <?= icon('arrow-right', 17) ?>
                        </a>
                    <?php endif; ?>

                    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-ghost btn-block mt-2">
                        <?= icon('arrow-left', 16) ?> Continue Shopping
                    </a>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
