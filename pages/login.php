<?php
/**
 * LUXE FASHION - Login
 */
require_once '../includes/config.php';

if (isLoggedIn()) redirect(SITE_URL . '/pages/profile.php');

$pageTitle = 'Sign In';
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) { $errors[] = 'Security check failed.'; }
    else {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (!$email || !$password) {
            $errors[] = 'Please fill in all fields.';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['first_name'];
                $_SESSION['user_email']= $user['email'];
                // Merge guest cart
                $pdo->prepare("UPDATE cart SET user_id=?, session_id=NULL WHERE session_id=?")->execute([$user['id'], session_id()]);
                setFlash('success', 'Welcome back, ' . $user['first_name'] . '!');
                redirect($_GET['redirect'] ?? SITE_URL . '/');
            } else {
                $errors[] = 'Invalid email or password.';
            }
        }
    }
}

require_once '../includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <div class="auth-brand">LUXE<span>✦</span>FASHION</div>
            <h1 class="auth-title">Welcome Back</h1>
            <p class="auth-subtitle">Sign in to your account</p>

            <a href="<?= SITE_URL ?>/pages/google-login.php" class="btn btn-outline btn-full btn-lg google-auth-btn">
                <i class="fab fa-google"></i> Continue with Google
            </a>
            <div class="auth-divider"><span>or</span></div>

            <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $e): ?><p><?= e($e) ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required
                           value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com">
                </div>
                <div class="form-group">
                    <label class="form-label">
                        Password
                        <a href="<?= SITE_URL ?>/pages/forgot-password.php" class="forgot-link">Forgot password?</a>
                    </label>
                    <div class="password-wrap">
                        <input type="password" name="password" class="form-control" required
                               placeholder="••••••••" id="password-input">
                        <button type="button" class="password-toggle" onclick="togglePassword('password-input', this)">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>
                <label class="form-check">
                    <input type="checkbox" name="remember"> Remember me
                </label>
                <button type="submit" class="btn btn-primary btn-full btn-lg">Sign In</button>
            </form>

            <div class="auth-demo">
                <p><strong>Demo credentials:</strong></p>
                <p>Email: <code>emma@example.com</code> · Password: <code>password</code></p>
            </div>

            <p class="auth-switch">Don't have an account? <a href="<?= SITE_URL ?>/pages/register.php">Create one</a></p>
        </div>
    </div>
</section>

<script>
function togglePassword(id, btn) {
    const input = document.getElementById(id);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'far fa-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'far fa-eye';
    }
}
</script>

<?php require_once '../includes/footer.php'; ?>
