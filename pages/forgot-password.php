<?php
/**
 * LUXE FASHION - Forgot Password
 */
require_once '../includes/config.php';

if (isLoggedIn()) redirect(SITE_URL . '/pages/profile.php');

$pdo->exec("
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_password_resets_token (token_hash),
    INDEX idx_password_resets_user (user_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)");

$pageTitle = 'Forgot Password';
$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Security check failed.';
    } else {
        $email = trim($_POST['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare("SELECT id, first_name, email FROM users WHERE email=? AND is_active=1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $code = (string)random_int(100000, 999999);
                $codeHash = hash('sha256', $code);
                $pdo->prepare("UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL")
                    ->execute([$user['id']]);
                $pdo->prepare("INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?,?,DATE_ADD(NOW(), INTERVAL 15 MINUTE))")
                    ->execute([$user['id'], $codeHash]);

                $subject = 'Your LUXE FASHION password reset code';
                $message = "Hi {$user['first_name']},\n\nYour password reset code is: {$code}\n\nThis code expires in 15 minutes.\n\nIf you did not request this, you can ignore this email.";
                if (!sendSiteEmail($user['email'], $subject, $message)) {
                    $errors[] = 'Could not send email. Please configure SMTP settings.';
                }
            }

            if (!$errors) {
                $_SESSION['reset_email'] = $email;
                setFlash('success', 'If an active account exists for that email, a reset code has been sent.');
                redirect(SITE_URL . '/pages/reset-password.php');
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
            <h1 class="auth-title">Reset Password</h1>
            <p class="auth-subtitle">Enter your email and we will send a 6-digit reset code.</p>

            <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if ($success): ?>
            <div class="alert alert-success"><p><?= e($success) ?></p></div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@example.com">
                </div>
                <button type="submit" class="btn btn-primary btn-full btn-lg">Send Reset Code</button>
            </form>

            <p class="auth-switch">Already have a code? <a href="<?= SITE_URL ?>/pages/reset-password.php">Enter code</a></p>
            <p class="auth-switch">Remembered it? <a href="<?= SITE_URL ?>/pages/login.php">Sign in</a></p>
        </div>
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>
