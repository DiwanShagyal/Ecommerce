<?php
/**
 * Shared HTML Head, Navigation Bar & Flash Alerts
 */
require_once dirname(__DIR__) . '/config/app.php';

$pageTitle = isset($pageTitle) && $pageTitle !== '' ? $pageTitle . ' · ' . APP_NAME : APP_NAME . ' · ' . APP_TAGLINE;
$currentPage = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$authUser = current_user();
$cartCount = cart_count();
$searchValue = isset($_GET['q']) ? (string)$_GET['q'] : '';
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(base_url('assets/css/style.css')) ?>">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a href="<?= e(base_url('index.php')) ?>" class="brand">
            <span class="brand-mark"><?= icon('bag', 20) ?></span>
            <span class="brand-text">Blue<span>Cart</span></span>
        </a>

        <form action="<?= e(base_url('index.php')) ?>" method="get" class="header-search" role="search">
            <span class="search-icon"><?= icon('search', 17) ?></span>
            <input type="text" name="q" value="<?= e($searchValue) ?>" placeholder="Search products, brands, or categories..." aria-label="Search products">
            <?php if (!empty($_GET['cat'])): ?>
                <input type="hidden" name="cat" value="<?= e((string)$_GET['cat']) ?>">
            <?php endif; ?>
            <button type="submit" class="search-btn">Search</button>
        </form>

        <nav class="header-nav" id="headerNav">
            <a href="<?= e(base_url('index.php')) ?>" class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Shop</a>
            <?php if ($authUser): ?>
                <a href="<?= e(base_url('dashboard.php')) ?>" class="nav-link <?= in_array($currentPage, ['dashboard.php', 'profile.php'], true) ? 'active' : '' ?>">Dashboard</a>
                <a href="<?= e(base_url('orders.php')) ?>" class="nav-link <?= in_array($currentPage, ['orders.php', 'order_success.php'], true) ? 'active' : '' ?>">Orders</a>
                <?php if (strtolower((string)$authUser['role']) === 'seller'): ?>
                    <a href="<?= e(base_url('seller_panel.php')) ?>" class="nav-link nav-seller <?= in_array($currentPage, ['seller_panel.php', 'seller_add_product.php', 'seller_orders.php'], true) ? 'active' : '' ?>">
                        <?= icon('store', 16) ?>
                        <span>Seller Panel</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>

        <div class="header-actions">
            <a href="<?= e(base_url('cart.php')) ?>" class="cart-btn <?= $currentPage === 'cart.php' ? 'active' : '' ?>" title="Shopping Cart">
                <?= icon('cart', 19) ?>
                <span class="cart-label">Cart</span>
                <?php if ($cartCount > 0): ?>
                    <span class="cart-badge"><?= $cartCount ?></span>
                <?php endif; ?>
            </a>

            <?php if ($authUser): ?>
                <div class="user-menu">
                    <button type="button" class="user-trigger" id="userMenuBtn" aria-expanded="false">
                        <span class="user-avatar"><?= e(strtoupper(substr((string)$authUser['full_name'], 0, 1))) ?></span>
                        <span class="user-name"><?= e(explode(' ', (string)$authUser['full_name'])[0]) ?></span>
                    </button>
                    <div class="user-dropdown" id="userDropdown">
                        <div class="dropdown-head">
                            <strong><?= e($authUser['full_name']) ?></strong>
                            <span><?= e($authUser['email']) ?></span>
                            <span class="role-pill <?= strtolower((string)$authUser['role']) === 'seller' ? 'role-seller' : 'role-buyer' ?>">
                                <?= ucfirst(e($authUser['role'])) ?>
                            </span>
                        </div>
                        <a href="<?= e(base_url('dashboard.php')) ?>"><?= icon('dashboard', 16) ?> Personal Dashboard</a>
                        <a href="<?= e(base_url('orders.php')) ?>"><?= icon('box', 16) ?> My Orders</a>
                        <a href="<?= e(base_url('profile.php')) ?>"><?= icon('settings', 16) ?> Account Settings</a>
                        <?php if (strtolower((string)$authUser['role']) === 'seller'): ?>
                            <div class="dropdown-divider"></div>
                            <a href="<?= e(base_url('seller_panel.php')) ?>"><?= icon('store', 16) ?> Seller Panel</a>
                            <a href="<?= e(base_url('seller_add_product.php')) ?>"><?= icon('plus', 16) ?> Add New Product</a>
                        <?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <a href="<?= e(base_url('logout.php')) ?>" class="dropdown-logout"><?= icon('logout', 16) ?> Sign Out</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="<?= e(base_url('login.php')) ?>" class="btn btn-ghost btn-sm">Sign In</a>
                <a href="<?= e(base_url('register.php')) ?>" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>

            <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Toggle Menu">
                <?= icon('menu', 22) ?>
            </button>
        </div>
    </div>

    <div class="mobile-drawer" id="mobileDrawer">
        <form action="<?= e(base_url('index.php')) ?>" method="get" class="mobile-search">
            <input type="text" name="q" value="<?= e($searchValue) ?>" placeholder="Search products...">
            <button type="submit" class="btn btn-primary btn-sm">Go</button>
        </form>
        <a href="<?= e(base_url('index.php')) ?>">Shop Catalog</a>
        <a href="<?= e(base_url('cart.php')) ?>">Cart (<?= $cartCount ?>)</a>
        <?php if ($authUser): ?>
            <a href="<?= e(base_url('dashboard.php')) ?>">Personal Dashboard</a>
            <a href="<?= e(base_url('orders.php')) ?>">My Orders</a>
            <a href="<?= e(base_url('profile.php')) ?>">Account Settings</a>
            <?php if (strtolower((string)$authUser['role']) === 'seller'): ?>
                <a href="<?= e(base_url('seller_panel.php')) ?>">Seller Panel</a>
                <a href="<?= e(base_url('seller_add_product.php')) ?>">Add New Product</a>
            <?php endif; ?>
            <a href="<?= e(base_url('logout.php')) ?>" class="text-danger">Sign Out</a>
        <?php else: ?>
            <a href="<?= e(base_url('login.php')) ?>">Sign In</a>
            <a href="<?= e(base_url('register.php')) ?>">Create Account</a>
        <?php endif; ?>
    </div>
</header>

<main class="main-content">
    <?php if (!empty($flashes)): ?>
        <div class="container flash-stack">
            <?php foreach ($flashes as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="alert">
                    <span class="alert-icon">
                        <?= $f['type'] === 'success' ? icon('check-circle', 18) : icon('alert', 18) ?>
                    </span>
                    <span class="alert-text"><?= e($f['message']) ?></span>
                    <button type="button" class="alert-close" aria-label="Dismiss">&times;</button>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
