<?php
/**
 * Cart Action Handler (POST)
 * Actions: add, update, remove, clear
 * Persists in MS Access cart_items for authenticated users, or session for guests.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('cart.php');
}

verify_csrf();

$action = trim((string)($_POST['action'] ?? ''));
$returnTo = trim((string)($_POST['return_to'] ?? ''));
$safeReturn = ($returnTo !== '' && !preg_match('#^https?://#i', $returnTo) && !str_starts_with($returnTo, '//'))
    ? $returnTo
    : 'cart.php';

$uid = current_user_id();

try {
    if ($action === 'add') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['quantity'] ?? 1));

        $product = db_fetch_one(
            'SELECT [product_id], [title], [stock_qty], [is_active], [seller_id] FROM [products] WHERE [product_id] = ?',
            [$productId]
        );

        if (!$product || (int)$product['is_active'] !== 1) {
            flash('error', 'This product is currently unavailable.');
            redirect($safeReturn);
        }

        $stock = (int)$product['stock_qty'];
        if ($stock <= 0) {
            flash('warning', 'Sorry, "' . $product['title'] . '" is out of stock.');
            redirect($safeReturn);
        }

        if ($uid !== null && (int)$product['seller_id'] === $uid) {
            flash('warning', 'You cannot add your own listed product to your cart.');
            redirect($safeReturn);
        }

        if ($uid !== null) {
            $existing = db_fetch_one(
                'SELECT [cart_id], [quantity] FROM [cart_items] WHERE [user_id] = ? AND [product_id] = ?',
                [$uid, $productId]
            );
            if ($existing) {
                $newQty = min($stock, (int)$existing['quantity'] + $qty);
                db_exec(
                    'UPDATE [cart_items] SET [quantity] = ? WHERE [cart_id] = ?',
                    [$newQty, (int)$existing['cart_id']]
                );
            } else {
                $newQty = min($stock, $qty);
                db_insert(
                    'INSERT INTO [cart_items] ([user_id], [product_id], [quantity], [added_at]) VALUES (?, ?, ?, ?)',
                    [$uid, $productId, $newQty, db_now()]
                );
            }
        } else {
            $_SESSION['guest_cart'] = $_SESSION['guest_cart'] ?? [];
            $cur = (int)($_SESSION['guest_cart'][$productId] ?? 0);
            $_SESSION['guest_cart'][$productId] = min($stock, $cur + $qty);
        }

        flash('success', 'Added "' . $product['title'] . '" to your cart.');
        redirect($safeReturn);
    }

    if ($action === 'update') {
        $productId = (int)($_POST['product_id'] ?? 0);
        $qty = (int)($_POST['quantity'] ?? 1);

        if ($qty <= 0) {
            if ($uid !== null) {
                db_exec('DELETE FROM [cart_items] WHERE [user_id] = ? AND [product_id] = ?', [$uid, $productId]);
            } else {
                unset($_SESSION['guest_cart'][$productId]);
            }
            flash('info', 'Item removed from your cart.');
            redirect('cart.php');
        }

        $product = db_fetch_one(
            'SELECT [product_id], [title], [stock_qty] FROM [products] WHERE [product_id] = ?',
            [$productId]
        );
        if (!$product) {
            flash('error', 'Product not found.');
            redirect('cart.php');
        }

        $stock = (int)$product['stock_qty'];
        if ($stock <= 0) {
            if ($uid !== null) {
                db_exec('DELETE FROM [cart_items] WHERE [user_id] = ? AND [product_id] = ?', [$uid, $productId]);
            } else {
                unset($_SESSION['guest_cart'][$productId]);
            }
            flash('warning', '"' . $product['title'] . '" is now out of stock and was removed.');
            redirect('cart.php');
        }

        $clamped = min($stock, $qty);
        if ($uid !== null) {
            db_exec(
                'UPDATE [cart_items] SET [quantity] = ? WHERE [user_id] = ? AND [product_id] = ?',
                [$clamped, $uid, $productId]
            );
        } else {
            $_SESSION['guest_cart'][$productId] = $clamped;
        }

        if ($qty > $stock) {
            flash('warning', 'Quantity adjusted to available stock (' . $stock . ').');
        } else {
            flash('success', 'Cart updated.');
        }
        redirect('cart.php');
    }

    if ($action === 'remove') {
        $productId = (int)($_POST['product_id'] ?? 0);
        if ($uid !== null) {
            db_exec('DELETE FROM [cart_items] WHERE [user_id] = ? AND [product_id] = ?', [$uid, $productId]);
        } else {
            unset($_SESSION['guest_cart'][$productId]);
        }
        flash('info', 'Item removed from cart.');
        redirect('cart.php');
    }

    if ($action === 'clear') {
        if ($uid !== null) {
            db_exec('DELETE FROM [cart_items] WHERE [user_id] = ?', [$uid]);
        } else {
            unset($_SESSION['guest_cart']);
        }
        flash('info', 'Your cart has been cleared.');
        redirect('cart.php');
    }

    flash('error', 'Invalid cart action.');
    redirect('cart.php');
} catch (Throwable $e) {
    flash('error', 'Cart error: ' . $e->getMessage());
    redirect('cart.php');
}
