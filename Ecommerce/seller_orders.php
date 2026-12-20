<?php
/**
 * Seller Incoming Orders Management Page
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$seller = require_seller();
$sellerId = (int)$seller['user_id'];
$statusFilter = trim((string)($_GET['status'] ?? ''));

$where = ['oi.[seller_id] = ?'];
$params = [$sellerId];

$allowed = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
if (in_array($statusFilter, $allowed, true)) {
    $where[] = 'oi.[item_status] = ?';
    $params[] = $statusFilter;
}

$items = db_fetch_all(
    'SELECT oi.*, o.[order_number], o.[shipping_name], o.[shipping_phone], o.[shipping_address],
            o.[shipping_city], o.[payment_method], o.[created_at],
            p.[image_path]
     FROM ([order_items] oi
     INNER JOIN [orders] o ON oi.[order_id] = o.[order_id])
     INNER JOIN [products] p ON oi.[product_id] = p.[product_id]
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY oi.[order_item_id] DESC',
    $params
);

$pageTitle = 'Seller Incoming Orders';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-sm">
    <div class="container">
        <div class="page-header seller-page-header">
            <div>
                <span class="role-pill role-seller mb-1"><?= icon('truck', 13) ?> Fulfillment</span>
                <h1>Incoming Orders</h1>
                <p class="text-muted">Update order item fulfillment statuses — buyers see changes immediately on their Order History.</p>
            </div>
            <a href="<?= e(base_url('seller_add_product.php')) ?>" class="btn btn-primary btn-sm">
                <?= icon('plus', 15) ?> Add New Product
            </a>
        </div>

        <div class="seller-tabs">
            <a href="<?= e(base_url('seller_panel.php')) ?>" class="seller-tab"><?= icon('dashboard', 16) ?> Overview &amp; Products</a>
            <a href="<?= e(base_url('seller_add_product.php')) ?>" class="seller-tab"><?= icon('plus', 16) ?> Add Item Panel</a>
            <a href="<?= e(base_url('seller_orders.php')) ?>" class="seller-tab active"><?= icon('truck', 16) ?> Incoming Orders</a>
            <a href="<?= e(base_url('dashboard.php')) ?>" class="seller-tab"><?= icon('user', 16) ?> Personal Dashboard</a>
        </div>

        <div class="category-chips mb-3">
            <a href="<?= e(base_url('seller_orders.php')) ?>" class="chip <?= $statusFilter === '' ? 'active' : '' ?>">All Orders</a>
            <?php foreach ($allowed as $st): ?>
                <a href="<?= e(base_url('seller_orders.php?status=' . urlencode($st))) ?>"
                   class="chip <?= $statusFilter === $st ? 'active' : '' ?>"><?= $st ?></a>
            <?php endforeach; ?>
        </div>

        <div class="card card-flush">
            <?php if (empty($items)): ?>
                <div class="empty-state">
                    <div class="empty-icon"><?= icon('box', 32) ?></div>
                    <h3>No orders found</h3>
                    <p><?= $statusFilter !== '' ? 'No order items currently match status "' . e($statusFilter) . '".' : 'When customers purchase your products, they will appear here.' ?></p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order &amp; Date</th>
                                <th>Product</th>
                                <th>Buyer &amp; Shipping</th>
                                <th>Payment</th>
                                <th>Total</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $row): ?>
                                <tr>
                                    <td class="nowrap">
                                        <strong><?= e($row['order_number']) ?></strong>
                                        <div class="row-meta"><?= e(format_date($row['created_at'], 'M j, Y')) ?></div>
                                    </td>
                                    <td>
                                        <div class="cart-product-cell">
                                            <span class="table-thumb thumb-sm">
                                                <img src="<?= e(product_image_src($row['image_path'])) ?>" alt="">
                                            </span>
                                            <div>
                                                <strong><?= e($row['product_title']) ?></strong>
                                                <div class="row-meta">Qty <?= (int)$row['quantity'] ?> &times; <?= money($row['unit_price']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <strong><?= e($row['shipping_name']) ?></strong>
                                        <div class="row-meta"><?= e($row['shipping_address']) ?>, <?= e($row['shipping_city']) ?></div>
                                        <div class="row-meta"><?= e($row['shipping_phone']) ?></div>
                                    </td>
                                    <td><?= e($row['payment_method']) ?></td>
                                    <td class="font-bold text-navy nowrap"><?= money($row['line_total']) ?></td>
                                    <td>
                                        <form action="<?= e(base_url('actions/seller_action.php')) ?>" method="post" class="status-inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_item_status">
                                            <input type="hidden" name="order_item_id" value="<?= (int)$row['order_item_id'] ?>">
                                            <input type="hidden" name="return_to" value="seller_orders.php">
                                            <select name="item_status" class="select-control select-sm" onchange="this.form.submit()">
                                                <?php foreach ($allowed as $st): ?>
                                                    <option value="<?= $st ?>" <?= $row['item_status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                        <div class="mt-1">
                                            <span class="badge <?= status_badge_class($row['item_status']) ?>"><?= e($row['item_status']) ?></span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
