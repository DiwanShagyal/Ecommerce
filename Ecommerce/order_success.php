<?php
/**
 * Order Confirmation / Receipt Page
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$user = require_login();
$orderNumber = trim((string)($_GET['order'] ?? ''));

$order = db_fetch_one(
    'SELECT * FROM [orders] WHERE [order_number] = ? AND [buyer_id] = ?',
    [$orderNumber, (int)$user['user_id']]
);

if (!$order) {
    flash('error', 'Order not found.');
    redirect('orders.php');
}

$items = db_fetch_all(
    'SELECT oi.*, p.[image_path], u.[store_name], u.[full_name] AS seller_name
     FROM ([order_items] oi
     INNER JOIN [products] p ON oi.[product_id] = p.[product_id])
     INNER JOIN [users] u ON oi.[seller_id] = u.[user_id]
     WHERE oi.[order_id] = ?
     ORDER BY oi.[order_item_id] ASC',
    [(int)$order['order_id']]
);

$pageTitle = 'Order Confirmed · ' . $order['order_number'];
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-sm">
    <div class="container container-narrow">
        <div class="card success-card">
            <div class="success-icon-wrap">
                <?= icon('check-circle', 42) ?>
            </div>
            <h1>Thank you for your order!</h1>
            <p class="text-muted">
                Your order <strong><?= e($order['order_number']) ?></strong> has been recorded and sent to the seller(s).
            </p>

            <div class="receipt-meta-grid">
                <div>
                    <small>Order Number</small>
                    <strong><?= e($order['order_number']) ?></strong>
                </div>
                <div>
                    <small>Date</small>
                    <strong><?= e(format_date($order['created_at'], 'M j, Y g:i A')) ?></strong>
                </div>
                <div>
                    <small>Payment Method</small>
                    <strong><?= e($order['payment_method']) ?></strong>
                </div>
                <div>
                    <small>Status</small>
                    <span class="badge <?= status_badge_class($order['order_status']) ?>"><?= e($order['order_status']) ?></span>
                </div>
            </div>

            <div class="receipt-section">
                <h3>Items Ordered</h3>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Unit Price</th>
                                <th>Status</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td>
                                        <div class="cart-product-cell">
                                            <span class="table-thumb thumb-sm">
                                                <img src="<?= e(product_image_src($item['image_path'])) ?>" alt="">
                                            </span>
                                            <div>
                                                <strong><?= e($item['product_title']) ?></strong>
                                                <div class="row-meta"><?= e(trim((string)($item['store_name'] ?? '')) !== '' ? $item['store_name'] : $item['seller_name']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= (int)$item['quantity'] ?></td>
                                    <td><?= money($item['unit_price']) ?></td>
                                    <td><span class="badge <?= status_badge_class($item['item_status']) ?>"><?= e($item['item_status']) ?></span></td>
                                    <td class="text-right font-bold"><?= money($item['line_total']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="4" class="text-right font-bold">Total Amount</td>
                                <td class="text-right font-bold text-navy total-lg"><?= money($order['total_amount']) ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="receipt-shipping">
                <h3>Shipping To</h3>
                <p>
                    <strong><?= e($order['shipping_name']) ?></strong><br>
                    <?= nl2br(e($order['shipping_address'])) ?>, <?= e($order['shipping_city']) ?><br>
                    Phone: <?= e($order['shipping_phone']) ?>
                </p>
                <?php if (trim((string)$order['order_notes']) !== ''): ?>
                    <p class="text-muted small mt-2">Note: <?= e($order['order_notes']) ?></p>
                <?php endif; ?>
            </div>

            <div class="success-actions">
                <a href="<?= e(base_url('orders.php')) ?>" class="btn btn-primary btn-lg">View All My Orders</a>
                <a href="<?= e(base_url('index.php')) ?>" class="btn btn-outline btn-lg">Continue Shopping</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
