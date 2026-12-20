<?php
/**
 * LUXE FASHION - Reset Password With Code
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

$pageTitle = 'Set New Password';
$errors = [];
$email = trim($_POST['email'] ?? ($_SESSION['reset_email'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $errors[] = 'Security check failed.';
    } else {
        $code = preg_replace('/\D+/', '', $_POST['code'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm'] ?? '';

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (strlen($code) !== 6) $errors[] = 'Please enter the 6-digit code.';
        if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (!$errors) {
            $codeHash = hash('sha256', $code);
            $stmt = $pdo->prepare("
                SELECT pr.*, u.id AS account_id
                FROM password_resets pr
                JOIN users u ON u.id=pr.user_id
                WHERE u.email=? AND pr.token_hash=? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND u.is_active=1
                ORDER BY pr.id DESC
                LIMIT 1
            ");
            $stmt->execute([$email, $codeHash]);
            $reset = $stmt->fetch();

            if (!$reset) {
                $errors[] = 'The code is invalid or expired.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $reset['account_id']]);
                $pdo->prepare("UPDATE password_resets SET used_at=NOW() WHERE id=?")->execute([$reset['id']]);
                unset($_SESSION['reset_email']);
                setFlash('success', 'Your password has been updated. You can sign in now.');
                redirect(SITE_URL . '/pages/login.php');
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
            <h1 class="auth-title">Enter Reset Code</h1>
            <p class="auth-subtitle">Use the code from your email and choose a new password.</p>

            <?php if ($errors): ?>
            <div class="alert alert-error">
                <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="auth-form">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" required value="<?= e($email) ?>" placeholder="you@example.com">
                </div>
                <div class="form-group">
                    <label class="form-label">Reset Code</label>
                    <input type="text" name="code" class="form-control" required inputmode="numeric" maxlength="6" placeholder="123456">
                </div>
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <div class="password-wrap">
                        <input type="password" name="password" class="form-control" required id="password-input" placeholder="Min. 6 characters">
                        <button type="button" class="password-toggle" onclick="togglePassword('password-input', this)">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm" class="form-control" required placeholder="Repeat password">
                </div>
                <button type="submit" class="btn btn-primary btn-full btn-lg">Update Password</button>
            </form>

            <p class="auth-switch"><a href="<?= SITE_URL ?>/pages/forgot-password.php">Send a new code</a></p>
        </div>
    </div>
</section>

<script>
function togglePassword(id, btn) {
    const input = document.getElementById(id);
    const icon = btn.querySelector('i');
    input.type = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'password' ? 'far fa-eye' : 'far fa-eye-slash';
}
</script>

<?php require_once '../includes/footer.php'; ?>
