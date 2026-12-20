<?php
/**
 * User Registration Page (Buyer or Seller)
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$form = [
    'full_name'  => '',
    'email'      => '',
    'role'       => (isset($_GET['role']) && $_GET['role'] === 'seller') ? 'seller' : 'buyer',
    'store_name' => '',
    'phone'      => '',
    'city'       => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form['full_name']  = trim((string)($_POST['full_name'] ?? ''));
    $form['email']      = strtolower(trim((string)($_POST['email'] ?? '')));
    $form['role']       = ($_POST['role'] ?? 'buyer') === 'seller' ? 'seller' : 'buyer';
    $form['store_name'] = trim((string)($_POST['store_name'] ?? ''));
    $form['phone']      = trim((string)($_POST['phone'] ?? ''));
    $form['city']       = trim((string)($_POST['city'] ?? ''));
    $password           = (string)($_POST['password'] ?? '');
    $confirm            = (string)($_POST['confirm_password'] ?? '');

    if ($form['full_name'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter your full name and a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif ($form['role'] === 'seller' && $form['store_name'] === '') {
        $error = 'Please enter a Store Name for your seller account.';
    } else {
        try {
            $exists = db_scalar('SELECT COUNT(*) FROM [users] WHERE LCase([email]) = ?', [$form['email']], 0);
            if ((int)$exists > 0) {
                $error = 'An account with that email address already exists.';
            } else {
                $newId = db_insert(
                    'INSERT INTO [users] ([full_name], [email], [password_hash], [role], [store_name], [phone], [address], [city], [created_at])
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $form['full_name'],
                        $form['email'],
                        password_hash($password, PASSWORD_DEFAULT),
                        $form['role'],
                        $form['role'] === 'seller' ? $form['store_name'] : '',
                        $form['phone'],
                        '',
                        $form['city'],
                        db_now(),
                    ]
                );

                login_user([
                    'user_id' => $newId,
                    'full_name' => $form['full_name'],
                    'role' => $form['role'],
                ]);

                flash('success', 'Welcome to BlueCart, ' . $form['full_name'] . '! Your account is ready.');
                redirect($form['role'] === 'seller' ? 'seller_panel.php' : 'dashboard.php');
            }
        } catch (Throwable $e) {
            if (db_is_duplicate_error($e)) {
                $error = 'An account with that email address already exists.';
            } else {
                $error = 'Could not create account: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Create Account';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container auth-grid">
        <div class="auth-aside">
            <span class="hero-eyebrow"><?= icon('sparkles', 14) ?> Join BlueCart</span>
            <h2>Shop smart or launch your own store</h2>
            <p>Every account includes a personalized dashboard, persistent MS Access shopping cart, and live order tracking. Sellers also get a complete inventory and order management panel.</p>

            <div class="feature-bullets">
                <div><?= icon('check-circle', 18) ?><span>Personal dashboard tailored to your activity</span></div>
                <div><?= icon('check-circle', 18) ?><span>Persistent cart synced across logins</span></div>
                <div><?= icon('check-circle', 18) ?><span>Sellers can add, edit, and track products instantly</span></div>
                <div><?= icon('check-circle', 18) ?><span>Real bcrypt password hashing &amp; CSRF protection</span></div>
            </div>
        </div>

        <div class="card auth-card">
            <h1>Create Account</h1>
            <p class="text-muted mb-4">Choose Buyer or Seller — you can also upgrade later.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error mb-4">
                    <span class="alert-icon"><?= icon('alert', 18) ?></span>
                    <span class="alert-text"><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="register.php">
                <?= csrf_field() ?>

                <div class="role-selector mb-3">
                    <label class="role-option">
                        <input type="radio" name="role" value="buyer" <?= $form['role'] === 'buyer' ? 'checked' : '' ?>>
                        <span>
                            <?= icon('bag', 18) ?>
                            <strong>Buyer</strong>
                            <small>Shop &amp; track orders</small>
                        </span>
                    </label>
                    <label class="role-option">
                        <input type="radio" name="role" value="seller" <?= $form['role'] === 'seller' ? 'checked' : '' ?>>
                        <span>
                            <?= icon('store', 18) ?>
                            <strong>Seller</strong>
                            <small>Sell &amp; manage items</small>
                        </span>
                    </label>
                </div>

                <div class="form-group" id="storeNameGroup" style="<?= $form['role'] === 'seller' ? '' : 'display:none;' ?>">
                    <label for="store_name">Store Name *</label>
                    <input type="text" id="store_name" name="store_name" class="form-control"
                           value="<?= e($form['store_name']) ?>" placeholder="e.g. Horizon Gadgets">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="full_name">Full Name *</label>
                        <input type="text" id="full_name" name="full_name" class="form-control"
                               value="<?= e($form['full_name']) ?>" placeholder="Jane Doe" required>
                    </div>
                    <div class="form-group">
                        <label for="reg_phone">Phone (Optional)</label>
                        <input type="text" id="reg_phone" name="phone" class="form-control"
                               value="<?= e($form['phone']) ?>" placeholder="+1 (555) 123-4567">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="reg_email">Email Address *</label>
                        <input type="email" id="reg_email" name="email" class="form-control"
                               value="<?= e($form['email']) ?>" placeholder="you@example.com" required>
                    </div>
                    <div class="form-group">
                        <label for="reg_city">City (Optional)</label>
                        <input type="text" id="reg_city" name="city" class="form-control"
                               value="<?= e($form['city']) ?>" placeholder="Seattle">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="reg_password">Password *</label>
                        <input type="password" id="reg_password" name="password" class="form-control"
                               placeholder="Min. 6 characters" minlength="6" required>
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Confirm Password *</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                               placeholder="Repeat password" minlength="6" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Create Account</button>
            </form>

            <p class="auth-switch">
                Already have an account? <a href="<?= e(base_url('login.php')) ?>">Sign in</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
