<?php
/**
 * Personal Dashboard for Each User
 * Displays personalized KPIs, recent orders, saved shipping info, and Seller Panel access or 1-click upgrade.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$user = require_login();
$uid = (int)$user['user_id'];
$isSeller = strtolower((string)$user['role']) === 'seller';

$totalOrders = (int)db_scalar('SELECT COUNT(*) FROM [orders] WHERE [buyer_id] = ?', [$uid], 0);
$totalSpent  = (float)db_scalar("SELECT SUM([total_amount]) FROM [orders] WHERE [buyer_id] = ? AND [order_status] <> 'Cancelled'", [$uid], 0);
$activeCart  = cart_count();

$recentOrders = db_fetch_all(
    'SELECT TOP 5 [order_id], [order_number], [total_amount], [payment_method], [order_status], [created_at]
     FROM [orders]
     WHERE [buyer_id] = ?
     ORDER BY [order_id] DESC',
    [$uid]
);

$sellerStats = null;
if ($isSeller) {
    $sellerStats = [
        'products' => (int)db_scalar('SELECT COUNT(*) FROM [products] WHERE [seller_id] = ?', [$uid], 0),
        'active'   => (int)db_scalar('SELECT COUNT(*) FROM [products] WHERE [seller_id] = ? AND [is_active] = 1', [$uid], 0),
        'sales'    => (int)db_scalar("SELECT COUNT(*) FROM [order_items] WHERE [seller_id] = ? AND [item_status] <> 'Cancelled'", [$uid], 0),
        'revenue'  => (float)db_scalar("SELECT SUM([line_total]) FROM [order_items] WHERE [seller_id] = ? AND [item_status] <> 'Cancelled'", [$uid], 0),
        'pending'  => (int)db_scalar("SELECT COUNT(*) FROM [order_items] WHERE [seller_id] = ? AND [item_status] = 'Pending'", [$uid], 0),
    ];
}

$pageTitle = 'Personal Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-sm">
    <div class="container">
        <div class="dash-welcome">
            <div class="dash-welcome-left">
                <div class="dash-avatar"><?= e(strtoupper(substr((string)$user['full_name'], 0, 1))) ?></div>
                <div>
                    <div class="dash-greeting-meta">
                        <span class="role-pill <?= $isSeller ? 'role-seller' : 'role-buyer' ?>">
                            <?= $isSeller ? 'Seller Account' : 'Buyer Account' ?>
                        </span>
                        <span>Member since <?= e(format_date($user['created_at'], 'M Y')) ?></span>
                    </div>
                    <h1>Welcome, <?= e($user['full_name']) ?></h1>
                    <p><?= e($user['email']) ?><?= $isSeller && !empty($user['store_name']) ? ' · Store: ' . e($user['store_name']) : '' ?></p>
                </div>
            </div>
            <div class="dash-welcome-actions">
                <a href="<?= e(base_url('profile.php')) ?>" class="btn btn-outline-white btn-sm">
                    <?= icon('settings', 15) ?> Account Settings
                </a>
                <?php if ($isSeller): ?>
                    <a href="<?= e(base_url('seller_add_product.php')) ?>" class="btn btn-white btn-sm">
                        <?= icon('plus', 15) ?> Add Product
                    </a>
                <?php else: ?>
                    <a href="<?= e(base_url('index.php')) ?>" class="btn btn-white btn-sm">
                        <?= icon('bag', 15) ?> Shop Now
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- KPI Stat Cards -->
        <div class="kpi-grid">
            <div class="kpi-card">
                <span class="kpi-icon kpi-blue"><?= icon('box', 22) ?></span>
                <div>
                    <small>Orders Placed</small>
                    <strong><?= $totalOrders ?></strong>
                </div>
            </div>
            <div class="kpi-card">
                <span class="kpi-icon kpi-sky"><?= icon('dollar', 22) ?></span>
                <div>
                    <small>Total Spent</small>
                    <strong><?= money($totalSpent) ?></strong>
                </div>
            </div>
            <div class="kpi-card">
                <span class="kpi-icon kpi-indigo"><?= icon('cart', 22) ?></span>
                <div>
                    <small>Items in Cart</small>
                    <strong><?= $activeCart ?></strong>
                </div>
            </div>
            <?php if ($isSeller && $sellerStats): ?>
                <div class="kpi-card">
                    <span class="kpi-icon kpi-emerald"><?= icon('store', 22) ?></span>
                    <div>
                        <small>Seller Revenue</small>
                        <strong><?= money($sellerStats['revenue']) ?></strong>
                    </div>
                </div>
            <?php else: ?>
                <div class="kpi-card">
                    <span class="kpi-icon kpi-emerald"><?= icon('shield', 22) ?></span>
                    <div>
                        <small>Account Status</small>
                        <strong>Verified</strong>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($isSeller && $sellerStats): ?>
            <div class="card seller-strip">
                <div class="seller-strip-left">
                    <span class="seller-strip-icon"><?= icon('store', 24) ?></span>
                    <div>
                        <h3><?= e(trim((string)$user['store_name']) !== '' ? $user['store_name'] : 'Your Seller Store') ?></h3>
                        <p>
                            <strong><?= $sellerStats['active'] ?></strong> active listing<?= $sellerStats['active'] === 1 ? '' : 's' ?>
                            · <strong><?= $sellerStats['sales'] ?></strong> item order<?= $sellerStats['sales'] === 1 ? '' : 's' ?> received
                            <?php if ($sellerStats['pending'] > 0): ?>
                                · <span class="text-warning font-semibold"><?= $sellerStats['pending'] ?> pending fulfillment</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="header-btn-group">
                    <a href="<?= e(base_url('seller_panel.php')) ?>" class="btn btn-primary btn-sm">Open Seller Panel</a>
                    <a href="<?= e(base_url('seller_orders.php')) ?>" class="btn btn-outline btn-sm">Seller Orders</a>
                    <a href="<?= e(base_url('seller_add_product.php')) ?>" class="btn btn-soft btn-sm"><?= icon('plus', 15) ?> Add Item</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="dash-grid">
            <div class="card card-flush">
                <div class="card-head-row">
                    <div>
                        <h3>Recent Orders</h3>
                        <p class="small text-muted">Your latest 5 purchases</p>
                    </div>
                    <a href="<?= e(base_url('orders.php')) ?>" class="btn btn-soft btn-xs">View All</a>
                </div>

                <?php if (empty($recentOrders)): ?>
                    <div class="empty-inline">
                        <p>You haven't placed any orders yet.</p>
                        <a href="<?= e(base_url('index.php')) ?>" class="btn btn-primary btn-sm">Explore Storefront</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Date</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentOrders as $ord): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= e(base_url('order_success.php?order=' . urlencode((string)$ord['order_number']))) ?>" class="link-strong">
                                                <?= e($ord['order_number']) ?>
                                            </a>
                                        </td>
                                        <td><?= e(format_date($ord['created_at'])) ?></td>
                                        <td><?= e($ord['payment_method']) ?></td>
                                        <td><span class="badge <?= status_badge_class($ord['order_status']) ?>"><?= e($ord['order_status']) ?></span></td>
                                        <td class="text-right font-bold"><?= money($ord['total_amount']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <div class="dash-side">
                <div class="card">
                    <h3>Quick Actions</h3>
                    <div class="quick-links">
                        <a href="<?= e(base_url('cart.php')) ?>" class="quick-link">
                            <span><?= icon('cart', 18) ?> View Shopping Cart (<?= $activeCart ?>)</span>
                            <?= icon('arrow-right', 15) ?>
                        </a>
                        <a href="<?= e(base_url('orders.php')) ?>" class="quick-link">
                            <span><?= icon('box', 18) ?> Track My Orders</span>
                            <?= icon('arrow-right', 15) ?>
                        </a>
                        <a href="<?= e(base_url('profile.php')) ?>" class="quick-link">
                            <span><?= icon('user', 18) ?> Edit Profile &amp; Address</span>
                            <?= icon('arrow-right', 15) ?>
                        </a>
                        <?php if ($isSeller): ?>
                            <a href="<?= e(base_url('seller_add_product.php')) ?>" class="quick-link">
                                <span><?= icon('plus', 18) ?> Add New Product</span>
                                <?= icon('arrow-right', 15) ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="card">
                    <h3>Default Shipping Details</h3>
                    <?php if (trim((string)$user['address']) !== ''): ?>
                        <p class="shipping-preview">
                            <strong><?= e($user['full_name']) ?></strong><br>
                            <?= nl2br(e($user['address'])) ?><br>
                            <?= e($user['city']) ?><br>
                            <?= e($user['phone']) ?>
                        </p>
                    <?php else: ?>
                        <p class="text-muted small">No shipping address saved yet. Add one for faster checkout.</p>
                    <?php endif; ?>
                    <a href="<?= e(base_url('profile.php')) ?>" class="btn btn-outline btn-sm mt-2">Update Address</a>
                </div>

                <?php if (!$isSeller): ?>
                    <div class="card upgrade-card">
                        <div class="upgrade-icon"><?= icon('store', 22) ?></div>
                        <h3>Start Selling on BlueCart</h3>
                        <p>Activate your free seller account to list products, upload photos, and manage customer orders from your own Seller Panel.</p>
                        <form action="<?= e(base_url('actions/user_action.php')) ?>" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="become_seller">
                            <div class="form-group">
                                <label for="upgradeStore">Your Store Name</label>
                                <input type="text" id="upgradeStore" name="store_name" class="form-control"
                                       placeholder="e.g. <?= e(explode(' ', (string)$user['full_name'])[0]) ?>'s Shop" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">Activate Seller Panel</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
