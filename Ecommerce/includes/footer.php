</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand-col">
            <a href="<?= e(base_url('index.php')) ?>" class="brand footer-brand">
                <span class="brand-mark"><?= icon('bag', 20) ?></span>
                <span class="brand-text">Blue<span>Cart</span></span>
            </a>
            <p class="footer-desc">
                A clean, modern multi-vendor e-commerce demo powered by PHP &amp; Microsoft Access (<code>.accdb</code>) via PDO ODBC.
            </p>
            <div class="db-badge">
                <?= icon('database', 14) ?>
                <span>Connected to MS Access (.accdb)</span>
            </div>
        </div>

        <div>
            <h4>Shop</h4>
            <ul>
                <li><a href="<?= e(base_url('index.php')) ?>">All Products</a></li>
                <li><a href="<?= e(base_url('index.php?cat=electronics')) ?>">Electronics</a></li>
                <li><a href="<?= e(base_url('index.php?cat=audio-wearables')) ?>">Audio &amp; Wearables</a></li>
                <li><a href="<?= e(base_url('index.php?cat=home-office')) ?>">Home &amp; Office</a></li>
                <li><a href="<?= e(base_url('index.php?cat=apparel-bags')) ?>">Apparel &amp; Bags</a></li>
            </ul>
        </div>

        <div>
            <h4>Account</h4>
            <ul>
                <li><a href="<?= e(base_url('dashboard.php')) ?>">Personal Dashboard</a></li>
                <li><a href="<?= e(base_url('orders.php')) ?>">Order History</a></li>
                <li><a href="<?= e(base_url('cart.php')) ?>">Shopping Cart</a></li>
                <li><a href="<?= e(base_url('profile.php')) ?>">Profile &amp; Security</a></li>
            </ul>
        </div>

        <div>
            <h4>Sellers</h4>
            <ul>
                <li><a href="<?= e(base_url('seller_panel.php')) ?>">Seller Panel</a></li>
                <li><a href="<?= e(base_url('seller_add_product.php')) ?>">Add New Product</a></li>
                <li><a href="<?= e(base_url('seller_orders.php')) ?>">Manage Orders</a></li>
                <li><a href="<?= e(base_url('register.php?role=seller')) ?>">Open a Store</a></li>
            </ul>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <span>&copy; <?= date('Y') ?> <?= APP_NAME ?> Demo Marketplace. Built with PHP &amp; MS Access.</span>
            <span>Blue &amp; White Clean UI System</span>
        </div>
    </div>
</footer>

<script src="<?= e(base_url('assets/js/app.js')) ?>"></script>
</body>
</html>
