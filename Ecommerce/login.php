<?php
/**
 * User Login Page
 */
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $emailValue = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($emailValue === '' || $password === '') {
        $error = 'Please enter both your email address and password.';
    } else {
        $user = db_fetch_one(
            'SELECT [user_id], [full_name], [email], [password_hash], [role], [store_name] FROM [users] WHERE LCase([email]) = ?',
            [$emailValue]
        );
        if (!$user || !password_verify($password, (string)$user['password_hash'])) {
            $error = 'Invalid email or password. Please try again.';
        } else {
            login_user($user);
            $intended = $_SESSION['intended_url'] ?? '';
            unset($_SESSION['intended_url']);

            flash('success', 'Welcome back, ' . $user['full_name'] . '!');
            if ($intended !== '' && !str_contains($intended, 'login.php') && !str_contains($intended, 'register.php')) {
                redirect($intended);
            }
            redirect(strtolower((string)$user['role']) === 'seller' ? 'seller_panel.php' : 'dashboard.php');
        }
    }
}

$pageTitle = 'Sign In';
require_once __DIR__ . '/includes/header.php';
?>

<section class="auth-section">
    <div class="container auth-grid">
        <div class="auth-aside">
            <span class="hero-eyebrow"><?= icon('shield', 14) ?> Secure Account Access</span>
            <h2>Welcome back to BlueCart</h2>
            <p>Sign in to access your personal dashboard, saved cart, order tracking, and seller tools — all backed by Microsoft Access.</p>

            <div class="demo-creds-box">
                <h4>Quick Demo Accounts</h4>
                <div class="demo-cred-row" data-email="buyer@bluecart.demo" data-pass="Buyer@123">
                    <div>
                        <span class="role-pill role-buyer">Buyer</span>
                        <strong>buyer@bluecart.demo</strong>
                        <small>Password: Buyer@123</small>
                    </div>
                    <button type="button" class="btn btn-soft btn-xs fill-demo-btn">Use</button>
                </div>
                <div class="demo-cred-row" data-email="seller@bluecart.demo" data-pass="Seller@123">
                    <div>
                        <span class="role-pill role-seller">Seller</span>
                        <strong>seller@bluecart.demo</strong>
                        <small>Password: Seller@123 · Azure Tech Store</small>
                    </div>
                    <button type="button" class="btn btn-soft btn-xs fill-demo-btn">Use</button>
                </div>
                <div class="demo-cred-row" data-email="studio@bluecart.demo" data-pass="Studio@123">
                    <div>
                        <span class="role-pill role-seller">Seller</span>
                        <strong>studio@bluecart.demo</strong>
                        <small>Password: Studio@123 · Cobalt Living</small>
                    </div>
                    <button type="button" class="btn btn-soft btn-xs fill-demo-btn">Use</button>
                </div>
            </div>
        </div>

        <div class="card auth-card">
            <h1>Sign In</h1>
            <p class="text-muted mb-4">Enter your credentials to continue.</p>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error mb-4">
                    <span class="alert-icon"><?= icon('alert', 18) ?></span>
                    <span class="alert-text"><?= e($error) ?></span>
                </div>
            <?php endif; ?>

            <form method="post" action="login.php">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="loginEmail">Email Address</label>
                    <input type="email" id="loginEmail" name="email" class="form-control"
                           value="<?= e($emailValue) ?>" placeholder="you@example.com" required autofocus>
                </div>

                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <input type="password" id="loginPassword" name="password" class="form-control"
                           placeholder="Enter your password" required>
                </div>

                <button type="submit" class="btn btn-primary btn-lg btn-block">Sign In</button>
            </form>

            <p class="auth-switch">
                New to BlueCart? <a href="<?= e(base_url('register.php')) ?>">Create a free account</a>
            </p>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
