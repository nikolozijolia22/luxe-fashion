<?php
/**
 * LUXE FASHION - Register
 */
require_once '../includes/config.php';

if (isLoggedIn()) redirect(SITE_URL . '/pages/profile.php');

$pageTitle = 'Create Account';
$errors    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) { $errors[] = 'Security check failed.'; }
    else {
        $fn       = trim($_POST['first_name'] ?? '');
        $ln       = trim($_POST['last_name']  ?? '');
        $email    = trim($_POST['email']      ?? '');
        $password = $_POST['password']        ?? '';
        $confirm  = $_POST['confirm']         ?? '';
        $newsletter = isset($_POST['newsletter']) ? 1 : 0;

        if (!$fn || !$ln || !$email || !$password) $errors[] = 'All fields are required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (!$errors) {
            // Check existing
            $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check->execute([$email]);
            if ($check->fetch()) { $errors[] = 'An account with this email already exists.'; }
        }

        if (!$errors) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $ins  = $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, newsletter) VALUES (?,?,?,?,?)");
            $ins->execute([$fn, $ln, $email, $hash, $newsletter]);
            $userId = $pdo->lastInsertId();

            $_SESSION['user_id']   = $userId;
            $_SESSION['user_name'] = $fn;
            $_SESSION['user_email']= $email;

            // Merge guest cart
            $pdo->prepare("UPDATE cart SET user_id=?, session_id=NULL WHERE session_id=?")->execute([$userId, session_id()]);

            if ($newsletter) {
                $pdo->prepare("INSERT IGNORE INTO newsletter_subscribers (email, name) VALUES (?,?)")->execute([$email, $fn.' '.$ln]);
            }

            setFlash('success', 'Account created! Welcome to LUXE FASHION, ' . $fn . '!');
            redirect(SITE_URL . '/');
        }
    }
}

require_once '../includes/header.php';
?>

<section class="auth-section">
    <div class="container">
        <div class="auth-card">
            <div class="auth-brand">LUXE<span>✦</span>FASHION</div>
            <h1 class="auth-title">Create Account</h1>
            <p class="auth-subtitle">Join the LUXE family</p>

            <a href="<?= SITE_URL ?>/pages/google-login.php" class="btn btn-outline btn-full btn-lg google-auth-btn">
                <i class="fab fa-google"></i> Continue with Google
            </a>
            <div class="auth-divider"><span>or</span></div>

            <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">First Name *</label>
                        <input type="text" name="first_name" class="form-control" required
                               value="<?= e($_POST['first_name'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Last Name *</label>
                        <input type="text" name="last_name" class="form-control" required
                               value="<?= e($_POST['last_name'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address *</label>
                    <input type="email" name="email" class="form-control" required
                           value="<?= e($_POST['email'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Password *</label>
                    <div class="password-wrap">
                        <input type="password" name="password" class="form-control" required
                               placeholder="Min. 6 characters" id="password-input">
                        <button type="button" class="password-toggle" onclick="togglePassword('password-input', this)">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm Password *</label>
                    <input type="password" name="confirm" class="form-control" required
                           placeholder="Repeat password" id="confirm-input">
                </div>
                <label class="form-check">
                    <input type="checkbox" name="newsletter" checked> Subscribe to newsletter for exclusive offers
                </label>
                <label class="form-check">
                    <input type="checkbox" required> I agree to the <a href="#">Terms of Service</a>
                </label>
                <button type="submit" class="btn btn-primary btn-full btn-lg">Create Account</button>
            </form>

            <p class="auth-switch">Already have an account? <a href="<?= SITE_URL ?>/pages/login.php">Sign in</a></p>
        </div>
    </div>
</section>

<script>
function togglePassword(id, btn) {
    const input = document.getElementById(id);
    const icon  = btn.querySelector('i');
    input.type  = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'far fa-eye' : 'far fa-eye-slash';
}
</script>

<?php require_once '../includes/footer.php'; ?>
