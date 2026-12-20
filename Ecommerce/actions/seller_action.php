<?php
/**
 * Seller Action Handler (POST)
 * Actions: save_product, toggle_status, delete_product, update_item_status
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('seller_panel.php');
}

verify_csrf();
$user = require_seller();
$sellerId = (int)$user['user_id'];
$action = trim((string)($_POST['action'] ?? ''));

/**
 * Handle optional product image upload securely.
 */
function handle_product_image_upload(): ?string
{
    if (empty($_FILES['image_file']) || !is_array($_FILES['image_file'])) {
        return null;
    }
    $file = $_FILES['image_file'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Image upload failed (code ' . (int)$file['error'] . ').');
    }
    if (($file['size'] ?? 0) > 4 * 1024 * 1024) {
        throw new RuntimeException('Image file must be smaller than 4 MB.');
    }

    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($ext, $allowedExt, true)) {
        throw new RuntimeException('Allowed image types: JPG, PNG, WEBP, GIF.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file((string)$file['tmp_name']);
    $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($mime, $allowedMime, true)) {
        throw new RuntimeException('Uploaded file is not a valid image.');
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $filename = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = UPLOAD_DIR . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file((string)$file['tmp_name'], $dest)) {
        throw new RuntimeException('Could not save uploaded image.');
    }

    return UPLOAD_URL . '/' . $filename;
}

/**
 * Recompute overall parent order status from its order_items.
 */
function sync_parent_order_status(int $orderId): void
{
    $rows = db_fetch_all('SELECT [item_status] FROM [order_items] WHERE [order_id] = ?', [$orderId]);
    if (empty($rows)) {
        return;
    }
    $statuses = array_map(fn($r) => strtolower((string)$r['item_status']), $rows);
    $unique = array_unique($statuses);

    if (count($unique) === 1) {
        $newStatus = ucfirst($unique[0]);
    } elseif (in_array('processing', $statuses, true) || in_array('shipped', $statuses, true) || in_array('delivered', $statuses, true)) {
        $activeNonCancelled = array_values(array_filter($statuses, fn($s) => $s !== 'cancelled'));
        if (!empty($activeNonCancelled) && count(array_unique($activeNonCancelled)) === 1 && $activeNonCancelled[0] === 'delivered') {
            $newStatus = 'Delivered';
        } elseif (in_array('shipped', $statuses, true) || in_array('delivered', $statuses, true)) {
            $newStatus = 'Shipped';
        } else {
            $newStatus = 'Processing';
        }
    } else {
        $newStatus = 'Pending';
    }

    db_exec('UPDATE [orders] SET [order_status] = ? WHERE [order_id] = ?', [$newStatus, $orderId]);
}

try {
    if ($action === 'save_product') {
        $productId  = (int)($_POST['product_id'] ?? 0);
        $title      = trim((string)($_POST['title'] ?? ''));
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $sku        = trim((string)($_POST['sku'] ?? ''));
        $price      = (float)($_POST['price'] ?? 0);
        $stockQty   = max(0, (int)($_POST['stock_qty'] ?? 0));
        $shortDesc  = trim((string)($_POST['short_desc'] ?? ''));
        $desc       = trim((string)($_POST['description'] ?? ''));
        $imageUrl   = trim((string)($_POST['image_url'] ?? ''));
        $presetImg  = trim((string)($_POST['preset_image'] ?? ''));
        $isActive   = isset($_POST['is_active']) ? 1 : 0;

        $backUrl = $productId > 0 ? 'seller_add_product.php?edit=' . $productId : 'seller_add_product.php';

        if ($title === '' || $categoryId <= 0 || $price <= 0) {
            flash('error', 'Product title, category, and a positive price are required.');
            redirect($backUrl);
        }

        if ($sku === '') {
            $sku = 'SKU-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        }
        if ($shortDesc === '' && $desc !== '') {
            $shortDesc = mb_substr(preg_replace('/\s+/', ' ', $desc), 0, 140);
        }

        $uploadedPath = handle_product_image_upload();
        $finalImage = '';
        if ($uploadedPath !== null) {
            $finalImage = $uploadedPath;
        } elseif ($imageUrl !== '' && preg_match('#^https?://#i', $imageUrl)) {
            $finalImage = $imageUrl;
        } elseif ($presetImg !== '' && str_starts_with($presetImg, 'assets/images/products/')) {
            $finalImage = $presetImg;
        }

        $now = db_now();

        if ($productId > 0) {
            $existing = db_fetch_one(
                'SELECT [product_id], [image_path] FROM [products] WHERE [product_id] = ? AND [seller_id] = ?',
                [$productId, $sellerId]
            );
            if (!$existing) {
                flash('error', 'Product not found or you do not have permission to edit it.');
                redirect('seller_panel.php');
            }
            if ($finalImage === '') {
                $finalImage = (string)$existing['image_path'];
            }
            db_exec(
                'UPDATE [products]
                 SET [category_id] = ?, [title] = ?, [sku] = ?, [price] = ?, [stock_qty] = ?,
                     [short_desc] = ?, [description] = ?, [image_path] = ?, [is_active] = ?, [updated_at] = ?
                 WHERE [product_id] = ? AND [seller_id] = ?',
                [$categoryId, $title, $sku, $price, $stockQty, $shortDesc, $desc, $finalImage, $isActive, $now, $productId, $sellerId]
            );
            flash('success', 'Product "' . $title . '" updated successfully.');
            redirect('seller_panel.php');
        } else {
            if ($finalImage === '') {
                $finalImage = 'assets/images/products/placeholder.svg';
            }
            db_insert(
                'INSERT INTO [products] ([seller_id], [category_id], [title], [sku], [price], [stock_qty], [short_desc], [description], [image_path], [is_active], [created_at], [updated_at])
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$sellerId, $categoryId, $title, $sku, $price, $stockQty, $shortDesc, $desc, $finalImage, $isActive, $now, $now]
            );
            flash('success', 'Product "' . $title . '" added to your store!');
            redirect('seller_panel.php');
        }
    }

    if ($action === 'toggle_status') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $product = db_fetch_one(
            'SELECT [product_id], [is_active], [title] FROM [products] WHERE [product_id] = ? AND [seller_id] = ?',
            [$productId, $sellerId]
        );
        if (!$product) {
            flash('error', 'Product not found.');
            redirect('seller_panel.php');
        }
        $next = (int)$product['is_active'] === 1 ? 0 : 1;
        db_exec(
            'UPDATE [products] SET [is_active] = ?, [updated_at] = ? WHERE [product_id] = ? AND [seller_id] = ?',
            [$next, db_now(), $productId, $sellerId]
        );
        flash('info', '"' . $product['title'] . '" is now ' . ($next === 1 ? 'Active (visible in store)' : 'Hidden') . '.');
        redirect('seller_panel.php');
    }

    if ($action === 'delete_product') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $product = db_fetch_one(
            'SELECT [product_id], [title] FROM [products] WHERE [product_id] = ? AND [seller_id] = ?',
            [$productId, $sellerId]
        );
        if (!$product) {
            flash('error', 'Product not found.');
            redirect('seller_panel.php');
        }

        // Check if referenced in historical orders to preserve order integrity
        $orderRef = (int)db_scalar(
            'SELECT COUNT(*) FROM [order_items] WHERE [product_id] = ?',
            [$productId],
            0
        );
        if ($orderRef > 0) {
            db_exec(
                'UPDATE [products] SET [is_active] = 0, [updated_at] = ? WHERE [product_id] = ? AND [seller_id] = ?',
                [db_now(), $productId, $sellerId]
            );
            db_exec('DELETE FROM [cart_items] WHERE [product_id] = ?', [$productId]);
            flash('warning', '"' . $product['title'] . '" has order history, so it was archived (hidden) instead of permanently deleted.');
        } else {
            db_exec('DELETE FROM [cart_items] WHERE [product_id] = ?', [$productId]);
            db_exec('DELETE FROM [products] WHERE [product_id] = ? AND [seller_id] = ?', [$productId, $sellerId]);
            flash('success', '"' . $product['title'] . '" was deleted.');
        }
        redirect('seller_panel.php');
    }

    if ($action === 'update_item_status') {
        $orderItemId = (int)($_POST['order_item_id'] ?? 0);
        $newStatus   = trim((string)($_POST['item_status'] ?? ''));
        $allowed = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];
        if (!in_array($newStatus, $allowed, true)) {
            flash('error', 'Invalid status selected.');
            redirect('seller_orders.php');
        }

        $item = db_fetch_one(
            'SELECT [order_item_id], [order_id] FROM [order_items] WHERE [order_item_id] = ? AND [seller_id] = ?',
            [$orderItemId, $sellerId]
        );
        if (!$item) {
            flash('error', 'Order item not found.');
            redirect('seller_orders.php');
        }

        db_exec(
            'UPDATE [order_items] SET [item_status] = ? WHERE [order_item_id] = ? AND [seller_id] = ?',
            [$newStatus, $orderItemId, $sellerId]
        );
        sync_parent_order_status((int)$item['order_id']);

        flash('success', 'Order item status updated to ' . $newStatus . '.');
        $ref = trim((string)($_POST['return_to'] ?? 'seller_orders.php'));
        redirect(in_array($ref, ['seller_panel.php', 'seller_orders.php'], true) ? $ref : 'seller_orders.php');
    }

    flash('error', 'Unknown seller action.');
    redirect('seller_panel.php');
} catch (Throwable $e) {
    flash('error', 'Error: ' . $e->getMessage());
    redirect('seller_panel.php');
}
