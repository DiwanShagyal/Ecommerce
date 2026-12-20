<?php
/**
 * User Profile, Address & Password Management Page
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

$user = require_login();
$isSeller = strtolower((string)$user['role']) === 'seller';

$pageTitle = 'Account Settings';
require_once __DIR__ . '/includes/header.php';
?>

<section class="section section-sm">
    <div class="container container-narrow">
        <div class="page-header">
            <div>
                <h1>Account Settings</h1>
                <p class="text-muted">Manage your personal details, shipping address, and account password.</p>
            </div>
            <a href="<?= e(base_url('dashboard.php')) ?>" class="btn btn-outline btn-sm">
                <?= icon('arrow-left', 15) ?> Back to Dashboard
            </a>
        </div>

        <div class="card mb-4">
            <div class="card-head">
                <?= icon('user', 20) ?>
                <h3>Profile &amp; Shipping Details</h3>
            </div>
            <form action="<?= e(base_url('actions/user_action.php')) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update_profile">

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="pf_name">Full Name *</label>
                        <input type="text" id="pf_name" name="full_name" class="form-control"
                               value="<?= e($user['full_name']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="pf_email">Email Address</label>
                        <input type="email" id="pf_email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                    </div>
                </div>

                <?php if ($isSeller): ?>
                    <div class="form-group">
                        <label for="pf_store">Store Name (Visible to Buyers)</label>
                        <input type="text" id="pf_store" name="store_name" class="form-control"
                               value="<?= e($user['store_name']) ?>" placeholder="Your storefront brand name">
                    </div>
                <?php endif; ?>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="pf_phone">Phone Number</label>
                        <input type="text" id="pf_phone" name="phone" class="form-control"
                               value="<?= e($user['phone']) ?>" placeholder="+1 (555) 123-4567">
                    </div>
                    <div class="form-group">
                        <label for="pf_city">City</label>
                        <input type="text" id="pf_city" name="city" class="form-control"
                               value="<?= e($user['city']) ?>" placeholder="Seattle">
                    </div>
                </div>

                <div class="form-group">
                    <label for="pf_address">Default Shipping Address</label>
                    <textarea id="pf_address" name="address" class="form-control" rows="2"
                              placeholder="Street address, apartment or suite"><?= e($user['address']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary">Save Profile Changes</button>
            </form>
        </div>

        <div class="card mb-4">
            <div class="card-head">
                <?= icon('shield', 20) ?>
                <h3>Change Password</h3>
            </div>
            <form action="<?= e(base_url('actions/user_action.php')) ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="change_password">

                <div class="form-group">
                    <label for="cp_current">Current Password *</label>
                    <input type="password" id="cp_current" name="current_password" class="form-control" required>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="cp_new">New Password *</label>
                        <input type="password" id="cp_new" name="new_password" class="form-control" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label for="cp_confirm">Confirm New Password *</label>
                        <input type="password" id="cp_confirm" name="confirm_password" class="form-control" minlength="6" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-outline">Update Password</button>
            </form>
        </div>

        <?php if (!$isSeller): ?>
            <div class="card upgrade-card">
                <div class="upgrade-icon"><?= icon('store', 22) ?></div>
                <h3>Upgrade to Seller Account</h3>
                <p>Want to add your own products and view a dedicated Seller Panel? Activate your store below.</p>
                <form action="<?= e(base_url('actions/user_action.php')) ?>" method="post" class="inline-upgrade-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="become_seller">
                    <input type="text" name="store_name" class="form-control" placeholder="Enter your store name" required>
                    <button type="submit" class="btn btn-primary">Become a Seller</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
