<?php
/**
 * Checkout Action Handler (POST)
 * Creates order + order_items in MS Access, deducts stock, clears cart.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('checkout.php');
}

verify_csrf();
$user = require_login('checkout.php');
$uid = (int)$user['user_id'];

$shippingName    = trim((string)($_POST['shipping_name'] ?? ''));
$shippingPhone   = trim((string)($_POST['shipping_phone'] ?? ''));
$shippingAddress = trim((string)($_POST['shipping_address'] ?? ''));
$shippingCity    = trim((string)($_POST['shipping_city'] ?? ''));
$paymentMethod   = trim((string)($_POST['payment_method'] ?? 'Cash on Delivery'));
$orderNotes      = trim((string)($_POST['order_notes'] ?? ''));

$allowedMethods = ['Cash on Delivery', 'Demo Card', 'Bank Transfer'];
if (!in_array($paymentMethod, $allowedMethods, true)) {
    $paymentMethod = 'Cash on Delivery';
}

if ($shippingName === '' || $shippingPhone === '' || $shippingAddress === '' || $shippingCity === '') {
    flash('error', 'Please fill in all required shipping details.');
    redirect('checkout.php');
}

$cart = get_cart_details();
if (empty($cart['items'])) {
    flash('warning', 'Your cart is empty.');
    redirect('cart.php');
}

// Validate live stock before creating order
foreach ($cart['items'] as $item) {
    if ((int)$item['is_active'] !== 1) {
        flash('error', '"' . $item['title'] . '" is no longer available. Please remove it from your cart.');
        redirect('cart.php');
    }
    if ((int)$item['quantity'] > (int)$item['stock_qty']) {
        flash('error', 'Insufficient stock for "' . $item['title'] . '". Only ' . (int)$item['stock_qty'] . ' left.');
        redirect('cart.php');
    }
}

$pdo = db();
$orderId = 0;
$orderNumber = '';

try {
    $pdo->beginTransaction();

    $orderNumber = 'BC-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    $totalAmount = (float)$cart['total'];
    $now = db_now();

    $orderId = db_insert(
        'INSERT INTO [orders] ([order_number], [buyer_id], [total_amount], [shipping_name], [shipping_phone], [shipping_address], [shipping_city], [payment_method], [order_status], [order_notes], [created_at])
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [
            $orderNumber,
            $uid,
            $totalAmount,
            $shippingName,
            $shippingPhone,
            $shippingAddress,
            $shippingCity,
            $paymentMethod,
            'Pending',
            $orderNotes,
            $now,
        ]
    );

    foreach ($cart['items'] as $item) {
        $pid = (int)$item['product_id'];
        $qty = (int)$item['quantity'];
        $price = (float)$item['price'];
        $lineTotal = round($price * $qty, 2);

        db_insert(
            'INSERT INTO [order_items] ([order_id], [product_id], [seller_id], [product_title], [unit_price], [quantity], [line_total], [item_status])
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $orderId,
                $pid,
                (int)$item['seller_id'],
                (string)$item['title'],
                $price,
                $qty,
                $lineTotal,
                'Pending',
            ]
        );

        // Deduct stock safely
        db_exec(
            'UPDATE [products] SET [stock_qty] = [stock_qty] - ?, [updated_at] = ? WHERE [product_id] = ? AND [stock_qty] >= ?',
            [$qty, $now, $pid, $qty]
        );
    }

    // Clear buyer cart
    db_exec('DELETE FROM [cart_items] WHERE [user_id] = ?', [$uid]);

    // Optionally save shipping address on user profile if empty
    if (trim((string)$user['address']) === '' || trim((string)$user['phone']) === '') {
        db_exec(
            'UPDATE [users] SET [phone] = ?, [address] = ?, [city] = ? WHERE [user_id] = ?',
            [$shippingPhone, $shippingAddress, $shippingCity, $uid]
        );
    }

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', 'Order could not be placed: ' . $e->getMessage());
    redirect('checkout.php');
}

flash('success', 'Order ' . $orderNumber . ' has been placed successfully!');
redirect('order_success.php?order=' . urlencode($orderNumber));
