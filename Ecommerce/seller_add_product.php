<?php
/**
 * Adding / Editing Item Panel for Sellers
 * Includes image upload, preset illustration picker, URL input, and live storefront card preview.
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$seller = require_seller();
$sellerId = (int)$seller['user_id'];
$categories = get_categories();

$editId = (int)($_GET['edit'] ?? 0);
$isEdit = false;
$product = [
    'product_id'  => 0,
    'category_id' => $categories[0]['category_id'] ?? 1,
    'title'       => '',
    'sku'         => '',
    'price'       => '',
    'stock_qty'   => 10,
    'short_desc'  => '',
    'description' => '',
    'image_path'  => 'assets/images/products/placeholder.svg',
    'is_active'   => 1,
];

if ($editId > 0) {
    $found = db_fetch_one(
        'SELECT * FROM [products] WHERE [product_id] = ? AND [seller_id] = ?',
        [$editId, $sellerId]
    );
    if (!$found) {
        flash('error', 'Product not found or access denied.');
        redirect('seller_panel.php');
    }
    $product = $found;
    $isEdit = true;
}

$presetImages = [
    'assets/images/products/laptop.svg'     => 'Laptop',
    'assets/images/products/headphones.svg' => 'Headphones',
    'assets/images/products/smartwatch.svg' => 'Smartwatch',
    'assets/images/products/keyboard.svg'   => 'Keyboard',
    'assets/images/products/monitor.svg'    => 'Monitor',
    'assets/images/products/mouse.svg'      => 'Mouse',
    'assets/images/products/lamp.svg'       => 'Desk Lamp',
    'assets/images/products/backpack.svg'   => 'Backpack',
    'assets/images/products/bottle.svg'     => 'Bottle',
    'assets/images/products/placeholder.svg'=> 'Minimal Box',
];

$pageTitle = $isEdit ? 'Edit Product' : 'Add New Product';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-sm">
    <div class="container">
        <div class="page-header seller-page-header">
            <div>
                <span class="role-pill role-seller mb-1"><?= icon('store', 13) ?> Seller Item Panel</span>
                <h1><?= $isEdit ? 'Edit Product Listing' : 'Add New Product' ?></h1>
                <p class="text-muted">
                    <?= $isEdit ? 'Update details, pricing, stock, or product image.' : 'Publish a new item straight to the BlueCart marketplace.' ?>
                </p>
            </div>
            <a href="<?= e(base_url('seller_panel.php')) ?>" class="btn btn-outline btn-sm">
                <?= icon('arrow-left', 15) ?> Back to Seller Panel
            </a>
        </div>

        <div class="seller-tabs">
            <a href="<?= e(base_url('seller_panel.php')) ?>" class="seller-tab"><?= icon('dashboard', 16) ?> Overview &amp; Products</a>
            <a href="<?= e(base_url('seller_add_product.php')) ?>" class="seller-tab active"><?= icon('plus', 16) ?> Add Item Panel</a>
            <a href="<?= e(base_url('seller_orders.php')) ?>" class="seller-tab"><?= icon('truck', 16) ?> Incoming Orders</a>
            <a href="<?= e(base_url('dashboard.php')) ?>" class="seller-tab"><?= icon('user', 16) ?> Personal Dashboard</a>
        </div>

        <div class="add-item-layout">
            <form action="<?= e(base_url('actions/seller_action.php')) ?>" method="post" enctype="multipart/form-data" class="card">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save_product">
                <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">

                <div class="form-group">
                    <label for="prodTitle">Product Title *</label>
                    <input type="text" id="prodTitle" name="title" class="form-control"
                           value="<?= e($product['title']) ?>" placeholder="e.g. CloudWave Wireless Speaker" maxlength="180" required>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="prodCategory">Category *</label>
                        <select id="prodCategory" name="category_id" class="form-control" required>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int)$cat['category_id'] ?>"
                                    <?= (int)$product['category_id'] === (int)$cat['category_id'] ? 'selected' : '' ?>>
                                    <?= e($cat['cat_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="prodSku">SKU Code (Optional)</label>
                        <input type="text" id="prodSku" name="sku" class="form-control"
                               value="<?= e($product['sku']) ?>" placeholder="Auto-generated if blank">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="prodPrice">Price (USD) *</label>
                        <input type="number" id="prodPrice" name="price" class="form-control" step="0.01" min="0.01"
                               value="<?= e($product['price']) ?>" placeholder="49.99" required>
                    </div>
                    <div class="form-group">
                        <label for="prodStock">Stock Quantity *</label>
                        <input type="number" id="prodStock" name="stock_qty" class="form-control" min="0"
                               value="<?= e($product['stock_qty']) ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="prodShort">Short Summary (shown on product cards)</label>
                    <input type="text" id="prodShort" name="short_desc" class="form-control" maxlength="255"
                           value="<?= e($product['short_desc']) ?>" placeholder="Concise one-line highlight of your product">
                </div>

                <div class="form-group">
                    <label for="prodDesc">Full Description</label>
                    <textarea id="prodDesc" name="description" class="form-control" rows="5"
                              placeholder="Describe key features, materials, specs, and what's included in the box..."><?= e($product['description']) ?></textarea>
                </div>

                <div class="form-section-divider">Product Image</div>

                <div class="form-group">
                    <label for="imageFile" class="upload-dropzone">
                        <span class="upload-icon"><?= icon('upload', 24) ?></span>
                        <strong>Upload Image File</strong>
                        <span>JPG, PNG, WEBP or GIF (max 4 MB)</span>
                        <input type="file" id="imageFile" name="image_file" accept="image/*">
                    </label>
                </div>

                <div class="form-group">
                    <label for="imageUrl">Or Paste Image URL</label>
                    <input type="url" id="imageUrl" name="image_url" class="form-control"
                           placeholder="https://example.com/product.jpg"
                           value="<?= preg_match('#^https?://#i', (string)$product['image_path']) ? e($product['image_path']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="presetImage">Or Pick a Built-In Icon Illustration</label>
                    <select id="presetImage" name="preset_image" class="form-control">
                        <option value="">— Keep current / none —</option>
                        <?php foreach ($presetImages as $path => $label): ?>
                            <option value="<?= e($path) ?>" <?= (string)$product['image_path'] === $path ? 'selected' : '' ?>>
                                <?= e($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <label class="toggle-check mb-4">
                    <input type="checkbox" name="is_active" value="1" <?= (int)$product['is_active'] === 1 ? 'checked' : '' ?>>
                    <span><strong>Publish Immediately</strong> — Make this product visible in the public storefront</span>
                </label>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <?= icon('check-circle', 18) ?> <?= $isEdit ? 'Save Product Changes' : 'Publish Product' ?>
                    </button>
                    <a href="<?= e(base_url('seller_panel.php')) ?>" class="btn btn-outline btn-lg">Cancel</a>
                </div>
            </form>

            <!-- Live Storefront Card Preview -->
            <aside class="preview-sticky">
                <div class="preview-label">Live Card Preview</div>
                <article class="product-card preview-card">
                    <div class="product-thumb">
                        <img id="previewImg" src="<?= e(product_image_src($product['image_path'])) ?>" alt="Preview">
                    </div>
                    <div class="product-body">
                        <div class="product-meta">
                            <span class="product-cat" id="previewCat">Category</span>
                            <span class="product-seller"><?= e(trim((string)($seller['store_name'] ?? '')) !== '' ? $seller['store_name'] : $seller['full_name']) ?></span>
                        </div>
                        <h3 class="product-title" id="previewTitle"><?= e($product['title'] ?: 'Your Product Title') ?></h3>
                        <p class="product-snippet" id="previewShort"><?= e($product['short_desc'] ?: 'Short product summary will appear here.') ?></p>
                        <div class="product-footer">
                            <div class="product-price" id="previewPrice"><?= $product['price'] !== '' ? money($product['price']) : '$0.00' ?></div>
                            <span class="btn btn-primary btn-sm disabled-look"><?= icon('cart', 15) ?> Add</span>
                        </div>
                    </div>
                </article>
                <div class="preview-tip">
                    <?= icon('database', 15) ?>
                    <span>Products are saved directly to <code>database/ecommerce.accdb</code> and appear immediately on the storefront.</span>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
