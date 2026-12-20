<?php
/**
 * Seller Panel - Main Seller Dashboard
 * KPIs, My Products table (edit / toggle active / delete), recent incoming orders.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$seller = require_seller();
$sellerId = (int)$seller['user_id'];
$storeName = trim((string)($seller['store_name'] ?? '')) !== '' ? $seller['store_name'] : $seller['full_name'] . "'s Store";

$totalProducts  = (int)db_scalar('SELECT COUNT(*) FROM [products] WHERE [seller_id] = ?', [$sellerId], 0);
$activeProducts = (int)db_scalar('SELECT COUNT(*) FROM [products] WHERE [seller_id] = ? AND [is_active] = 1', [$sellerId], 0);
$lowStockCount  = (int)db_scalar('SELECT COUNT(*) FROM [products] WHERE [seller_id] = ? AND [stock_qty] <= 5 AND [is_active] = 1', [$sellerId], 0);
$totalRevenue   = (float)db_scalar("SELECT SUM([line_total]) FROM [order_items] WHERE [seller_id] = ? AND [item_status] <> 'Cancelled'", [$sellerId], 0);
$pendingItems   = (int)db_scalar("SELECT COUNT(*) FROM [order_items] WHERE [seller_id] = ? AND [item_status] = 'Pending'", [$sellerId], 0);
$totalSoldItems = (int)db_scalar("SELECT SUM([quantity]) FROM [order_items] WHERE [seller_id] = ? AND [item_status] <> 'Cancelled'", [$sellerId], 0);

$products = db_fetch_all(
    'SELECT p.*, cat.[cat_name]
     FROM [products] p
     INNER JOIN [categories] cat ON p.[category_id] = cat.[category_id]
     WHERE p.[seller_id] = ?
     ORDER BY p.[product_id] DESC',
    [$sellerId]
);

$recentIncoming = db_fetch_all(
    'SELECT TOP 5 oi.*, o.[order_number], o.[shipping_name], o.[shipping_city], o.[created_at]
     FROM [order_items] oi
     INNER JOIN [orders] o ON oi.[order_id] = o.[order_id]
     WHERE oi.[seller_id] = ?
     ORDER BY oi.[order_item_id] DESC',
    [$sellerId]
);

$pageTitle = 'Seller Panel';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-sm">
    <div class="container">
        <div class="page-header seller-page-header">
            <div>
                <span class="role-pill role-seller mb-1"><?= icon('store', 13) ?> Seller Panel</span>
                <h1><?= e($storeName) ?></h1>
                <p class="text-muted">Manage your product catalog, track stock, and fulfill incoming customer orders.</p>
            </div>
            <div class="header-btn-group">
                <a href="<?= e(base_url('seller_orders.php')) ?>" class="btn btn-outline">
                    <?= icon('box', 16) ?> Incoming Orders
                    <?php if ($pendingItems > 0): ?>
                        <span class="pill-count"><?= $pendingItems ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= e(base_url('seller_add_product.php')) ?>" class="btn btn-primary">
                    <?= icon('plus', 17) ?> Add New Product
                </a>
            </div>
        </div>

        <div class="seller-tabs">
            <a href="<?= e(base_url('seller_panel.php')) ?>" class="seller-tab active"><?= icon('dashboard', 16) ?> Overview &amp; Products</a>
            <a href="<?= e(base_url('seller_add_product.php')) ?>" class="seller-tab"><?= icon('plus', 16) ?> Add Item Panel</a>
            <a href="<?= e(base_url('seller_orders.php')) ?>" class="seller-tab"><?= icon('truck', 16) ?> Incoming Orders (<?= $pendingItems ?> pending)</a>
            <a href="<?= e(base_url('dashboard.php')) ?>" class="seller-tab"><?= icon('user', 16) ?> Personal Dashboard</a>
        </div>

        <div class="kpi-grid kpi-grid-4">
            <div class="kpi-card">
                <span class="kpi-icon kpi-blue"><?= icon('dollar', 22) ?></span>
                <div>
                    <small>Store Revenue</small>
                    <strong><?= money($totalRevenue) ?></strong>
                </div>
            </div>
            <div class="kpi-card">
                <span class="kpi-icon kpi-emerald"><?= icon('box', 22) ?></span>
                <div>
                    <small>Units Sold</small>
                    <strong><?= $totalSoldItems ?></strong>
                </div>
            </div>
            <div class="kpi-card">
                <span class="kpi-icon kpi-sky"><?= icon('tag', 22) ?></span>
                <div>
                    <small>Active Listings</small>
                    <strong><?= $activeProducts ?> / <?= $totalProducts ?></strong>
                </div>
            </div>
            <div class="kpi-card">
                <span class="kpi-icon <?= $lowStockCount > 0 ? 'kpi-amber' : 'kpi-indigo' ?>"><?= icon('alert', 22) ?></span>
                <div>
                    <small>Low Stock Alerts</small>
                    <strong><?= $lowStockCount ?></strong>
                </div>
            </div>
        </div>

        <!-- Products Table -->
        <div class="card card-flush mb-4">
            <div class="card-head-row">
                <div>
                    <h3>My Products</h3>
                    <p class="small text-muted">All items listed under <?= e($storeName) ?> (stored in MS Access)</p>
                </div>
                <a href="<?= e(base_url('seller_add_product.php')) ?>" class="btn btn-primary btn-sm">
                    <?= icon('plus', 15) ?> Add Item
                </a>
            </div>

            <?php if (empty($products)): ?>
                <div class="empty-inline">
                    <p>You haven't added any products yet. Create your first listing to start selling!</p>
                    <a href="<?= e(base_url('seller_add_product.php')) ?>" class="btn btn-primary">Add Your First Product</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th class="text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($products as $p): ?>
                                <?php
                                    $pid = (int)$p['product_id'];
                                    $stock = (int)$p['stock_qty'];
                                    $active = (int)$p['is_active'] === 1;
                                ?>
                                <tr>
                                    <td>
                                        <div class="cart-product-cell">
                                            <a href="<?= e(base_url('product.php?id=' . $pid)) ?>" class="table-thumb thumb-sm">
                                                <img src="<?= e(product_image_src($p['image_path'])) ?>" alt="">
                                            </a>
                                            <div>
                                                <a href="<?= e(base_url('product.php?id=' . $pid)) ?>" class="row-title"><?= e($p['title']) ?></a>
                                                <div class="row-meta">SKU: <?= e($p['sku'] ?: '—') ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="badge badge-neutral"><?= e($p['cat_name']) ?></span></td>
                                    <td class="font-bold nowrap"><?= money($p['price']) ?></td>
                                    <td>
                                        <?php if ($stock <= 0): ?>
                                            <span class="badge badge-danger">Out (0)</span>
                                        <?php elseif ($stock <= 5): ?>
                                            <span class="badge badge-warning">Low (<?= $stock ?>)</span>
                                        <?php else: ?>
                                            <span class="font-medium"><?= $stock ?> units</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="badge <?= $active ? 'badge-success' : 'badge-neutral' ?>">
                                            <?= $active ? 'Active' : 'Hidden' ?>
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <div class="table-actions">
                                            <a href="<?= e(base_url('seller_add_product.php?edit=' . $pid)) ?>" class="btn btn-soft btn-xs" title="Edit">
                                                <?= icon('edit', 14) ?> Edit
                                            </a>
                                            <form action="<?= e(base_url('actions/seller_action.php')) ?>" method="post">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="toggle_status">
                                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                                <button type="submit" class="btn btn-outline btn-xs" title="Toggle visibility">
                                                    <?= $active ? 'Hide' : 'Show' ?>
                                                </button>
                                            </form>
                                            <form action="<?= e(base_url('actions/seller_action.php')) ?>" method="post"
                                                  onsubmit="return confirm('Delete this product? Products with order history will be archived instead.');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete_product">
                                                <input type="hidden" name="product_id" value="<?= $pid ?>">
                                                <button type="submit" class="icon-btn icon-btn-danger" title="Delete">
                                                    <?= icon('trash', 15) ?>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Incoming Orders -->
        <div class="card card-flush">
            <div class="card-head-row">
                <div>
                    <h3>Recent Incoming Orders</h3>
                    <p class="small text-muted">Latest customer purchases containing your products</p>
                </div>
                <a href="<?= e(base_url('seller_orders.php')) ?>" class="btn btn-soft btn-xs">Manage All Orders</a>
            </div>

            <?php if (empty($recentIncoming)): ?>
                <div class="empty-inline">
                    <p>No customer orders received yet.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order #</th>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Amount</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentIncoming as $row): ?>
                                <tr>
                                    <td><strong><?= e($row['order_number']) ?></strong><div class="row-meta"><?= e(format_date($row['created_at'])) ?></div></td>
                                    <td><?= e($row['shipping_name']) ?><div class="row-meta"><?= e($row['shipping_city']) ?></div></td>
                                    <td><?= e($row['product_title']) ?></td>
                                    <td><?= (int)$row['quantity'] ?></td>
                                    <td class="font-bold"><?= money($row['line_total']) ?></td>
                                    <td>
                                        <form action="<?= e(base_url('actions/seller_action.php')) ?>" method="post" class="status-inline-form">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="action" value="update_item_status">
                                            <input type="hidden" name="order_item_id" value="<?= (int)$row['order_item_id'] ?>">
                                            <input type="hidden" name="return_to" value="seller_panel.php">
                                            <select name="item_status" class="select-control select-sm" onchange="this.form.submit()">
                                                <?php foreach (['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'] as $st): ?>
                                                    <option value="<?= $st ?>" <?= $row['item_status'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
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
