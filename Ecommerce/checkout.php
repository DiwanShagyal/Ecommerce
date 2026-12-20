<?php
/**
 * Checkout Page
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$user = require_login('checkout.php');
$cart = get_cart_details();

if (empty($cart['items'])) {
    flash('info', 'Your cart is empty. Add items before checking out.');
    redirect('index.php');
}

$pageTitle = 'Checkout';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-sm">
    <div class="container">
        <div class="page-header">
            <div>
                <h1>Checkout</h1>
                <p class="text-muted">Review your items and enter your shipping details to place your order.</p>
            </div>
            <a href="<?= e(base_url('cart.php')) ?>" class="btn btn-outline btn-sm">
                <?= icon('arrow-left', 15) ?> Back to Cart
            </a>
        </div>

        <form action="<?= e(base_url('actions/checkout_action.php')) ?>" method="post" class="checkout-layout">
            <?= csrf_field() ?>

            <div class="checkout-main">
                <div class="card">
                    <div class="card-head">
                        <span class="step-badge">1</span>
                        <h3>Shipping Information</h3>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="shipping_name">Full Name *</label>
                            <input type="text" id="shipping_name" name="shipping_name" class="form-control"
                                   value="<?= e($user['full_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="shipping_phone">Phone Number *</label>
                            <input type="text" id="shipping_phone" name="shipping_phone" class="form-control"
                                   value="<?= e($user['phone']) ?>" placeholder="+1 (555) 123-4567" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="shipping_address">Street Address *</label>
                        <textarea id="shipping_address" name="shipping_address" class="form-control" rows="2"
                                  placeholder="Apartment, suite, street address" required><?= e($user['address']) ?></textarea>
                    </div>

                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="shipping_city">City / State *</label>
                            <input type="text" id="shipping_city" name="shipping_city" class="form-control"
                                   value="<?= e($user['city']) ?>" placeholder="e.g. Seattle, WA" required>
                        </div>
                        <div class="form-group">
                            <label for="order_notes">Delivery Notes (Optional)</label>
                            <input type="text" id="order_notes" name="order_notes" class="form-control"
                                   placeholder="Gate code, drop-off preference...">
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-head">
                        <span class="step-badge">2</span>
                        <h3>Payment Method (Demo)</h3>
                    </div>

                    <div class="payment-options">
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="Cash on Delivery" checked>
                            <span class="po-body">
                                <strong><?= icon('dollar', 16) ?> Cash on Delivery</strong>
                                <small>Pay securely when your order arrives</small>
                            </span>
                        </label>

                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="Demo Card">
                            <span class="po-body">
                                <strong><?= icon('credit', 16) ?> Credit / Debit Card (Demo)</strong>
                                <small>Simulated card approval for demo purposes</small>
                            </span>
                        </label>

                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="Bank Transfer">
                            <span class="po-body">
                                <strong><?= icon('shield', 16) ?> Direct Bank Transfer</strong>
                                <small>Order confirmed upon transfer receipt</small>
                            </span>
                        </label>
                    </div>
                </div>
            </div>

            <aside class="card summary-card">
                <h3>Order Summary</h3>

                <div class="mini-cart-list">
                    <?php foreach ($cart['items'] as $item): ?>
                        <div class="mini-cart-item">
                            <img src="<?= e(product_image_src($item['image_path'])) ?>" alt="<?= e($item['title']) ?>">
                            <div class="mci-info">
                                <strong><?= e($item['title']) ?></strong>
                                <span>Qty <?= (int)$item['quantity'] ?> &times; <?= money($item['price']) ?></span>
                            </div>
                            <div class="mci-total"><?= money($item['line_total']) ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="summary-rows">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong><?= money($cart['subtotal']) ?></strong>
                    </div>
                    <div class="summary-row">
                        <span>Shipping</span>
                        <strong><?= $cart['shipping'] == 0.0 ? '<span class="text-success">Free</span>' : money($cart['shipping']) ?></strong>
                    </div>
                    <div class="summary-divider"></div>
                    <div class="summary-row summary-total">
                        <span>Total Due</span>
                        <strong><?= money($cart['total']) ?></strong>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">
                    <?= icon('check-circle', 18) ?> Place Order · <?= money($cart['total']) ?>
                </button>
                <p class="small text-muted text-center mt-2">
                    Your order will be saved directly to MS Access and inventory updated automatically.
                </p>
            </aside>
        </form>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
