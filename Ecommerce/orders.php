<?php
/**
 * Buyer Order History Page
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$user = require_login();
$uid = (int)$user['user_id'];

$orders = db_fetch_all(
    'SELECT * FROM [orders] WHERE [buyer_id] = ? ORDER BY [order_id] DESC',
    [$uid]
);

$itemsByOrder = [];
if (!empty($orders)) {
    $allItems = db_fetch_all(
        'SELECT oi.*, p.[image_path], u.[store_name], u.[full_name] AS seller_name
         FROM (([order_items] oi
         INNER JOIN [orders] o ON oi.[order_id] = o.[order_id])
         INNER JOIN [products] p ON oi.[product_id] = p.[product_id])
         INNER JOIN [users] u ON oi.[seller_id] = u.[user_id]
         WHERE o.[buyer_id] = ?
         ORDER BY oi.[order_item_id] ASC',
        [$uid]
    );
    foreach ($allItems as $it) {
        $itemsByOrder[(int)$it['order_id']][] = $it;
    }
}

$pageTitle = 'My Orders';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-sm">
    <div class="container">
        <div class="page-header">
            <div>
                <h1>My Orders</h1>
                <p class="text-muted">Track every order you have placed across BlueCart sellers.</p>
            </div>
            <div class="header-btn-group">
                <a href="<?= e(base_url('dashboard.php')) ?>" class="btn btn-outline btn-sm">Dashboard</a>
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-primary btn-sm">Shop More</a>
            </div>
        </div>

        <?php if (empty($orders)): ?>
            <div class="empty-state">
                <div class="empty-icon"><?= icon('box', 34) ?></div>
                <h3>No orders yet</h3>
                <p>When you place an order, you'll be able to track its status and items right here.</p>
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-primary btn-lg">Browse Products</a>
            </div>
        <?php else: ?>
            <div class="orders-stack">
                <?php foreach ($orders as $order): ?>
                    <?php
                        $oid = (int)$order['order_id'];
                        $orderItems = $itemsByOrder[$oid] ?? [];
                    ?>
                    <article class="card card-flush order-card">
                        <div class="order-card-head">
                            <div class="och-meta">
                                <div>
                                    <small>Order</small>
                                    <strong><?= e($order['order_number']) ?></strong>
                                </div>
                                <div>
                                    <small>Placed On</small>
                                    <span><?= e(format_date($order['created_at'])) ?></span>
                                </div>
                                <div>
                                    <small>Payment</small>
                                    <span><?= e($order['payment_method']) ?></span>
                                </div>
                                <div>
                                    <small>Total</small>
                                    <strong class="text-navy"><?= money($order['total_amount']) ?></strong>
                                </div>
                            </div>
                            <div class="och-right">
                                <span class="badge <?= status_badge_class($order['order_status']) ?>"><?= e($order['order_status']) ?></span>
                                <a href="<?= e(base_url('order_success.php?order=' . urlencode((string)$order['order_number']))) ?>" class="btn btn-soft btn-xs">Receipt</a>
                            </div>
                        </div>

                        <div class="order-items-list">
                            <?php foreach ($orderItems as $item): ?>
                                <div class="order-item-row">
                                    <a href="<?= e(base_url('product.php?id=' . (int)$item['product_id'])) ?>" class="table-thumb thumb-sm">
                                        <img src="<?= e(product_image_src($item['image_path'])) ?>" alt="">
                                    </a>
                                    <div class="oir-main">
                                        <a href="<?= e(base_url('product.php?id=' . (int)$item['product_id'])) ?>" class="row-title"><?= e($item['product_title']) ?></a>
                                        <div class="row-meta">
                                            Seller: <?= e(trim((string)($item['store_name'] ?? '')) !== '' ? $item['store_name'] : $item['seller_name']) ?>
                                            · Qty <?= (int)$item['quantity'] ?> &times; <?= money($item['unit_price']) ?>
                                        </div>
                                    </div>
                                    <span class="badge <?= status_badge_class($item['item_status']) ?>"><?= e($item['item_status']) ?></span>
                                    <div class="oir-total"><?= money($item['line_total']) ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="order-card-foot">
                            <span><?= icon('truck', 14) ?> Shipping to: <strong><?= e($order['shipping_name']) ?></strong>, <?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?></span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
