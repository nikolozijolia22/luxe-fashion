<?php
/**
 * LUXE FASHION - User Profile
 */
require_once '../includes/config.php';

if (!isLoggedIn()) redirect(SITE_URL . '/pages/login.php?redirect=' . urlencode(SITE_URL . '/pages/profile.php'));

$pageTitle = 'My Profile';
$errors    = [];
$success   = false;

$uStmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$uStmt->execute([$_SESSION['user_id']]);
$user = $uStmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) { $errors[] = 'Security check failed.'; }
    else {
        $fn    = trim($_POST['first_name'] ?? '');
        $ln    = trim($_POST['last_name']  ?? '');
        $phone = trim($_POST['phone']      ?? '');
        $addr  = trim($_POST['address']    ?? '');
        $city  = trim($_POST['city']       ?? '');
        $zip   = trim($_POST['zip_code']   ?? '');

        if (!$fn || !$ln) $errors[] = 'Name is required.';

        if (!$errors) {
            $pdo->prepare("UPDATE users SET first_name=?, last_name=?, phone=?, address=?, city=?, zip_code=? WHERE id=?")
                ->execute([$fn, $ln, $phone, $addr, $city, $zip, $_SESSION['user_id']]);
            $_SESSION['user_name'] = $fn;

            // Password change
            if (!empty($_POST['new_password'])) {
                if (!password_verify($_POST['current_password'] ?? '', $user['password'])) {
                    $errors[] = 'Current password is incorrect.';
                } elseif (strlen($_POST['new_password']) < 6) {
                    $errors[] = 'New password must be at least 6 characters.';
                } else {
                    $hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $_SESSION['user_id']]);
                }
            }

            if (!$errors) {
                $success = true;
                $uStmt->execute([$_SESSION['user_id']]);
                $user = $uStmt->fetch();
            }
        }
    }
}

require_once '../includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1 class="page-title">My Profile</h1>
        <nav class="breadcrumb-nav"><a href="<?= SITE_URL ?>/">Home</a> <span>/</span> <span>Profile</span></nav>
    </div>
</section>

<section class="section account-section">
    <div class="container">
        <div class="account-layout">
            <?php include '../includes/account-nav.php'; ?>

            <div class="account-content">
                <?php if ($success): ?>
                <div class="alert alert-success"><i class="fas fa-check-circle"></i> Profile updated successfully!</div>
                <?php endif; ?>
                <?php foreach ($errors as $err): ?>
                <div class="alert alert-error"><?= e($err) ?></div>
                <?php endforeach; ?>

                <form method="POST" class="profile-form">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                    <div class="form-section">
                        <h3>Personal Information</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">First Name</label>
                                <input type="text" name="first_name" class="form-control" value="<?= e($user['first_name']) ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="last_name" class="form-control" value="<?= e($user['last_name']) ?>" required>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Email (read-only)</label>
                                <input type="email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Phone</label>
                                <input type="tel" name="phone" class="form-control" value="<?= e($user['phone'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Default Address</h3>
                        <div class="form-group">
                            <label class="form-label">Street Address</label>
                            <input type="text" name="address" class="form-control" value="<?= e($user['address'] ?? '') ?>">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">City</label>
                                <input type="text" name="city" class="form-control" value="<?= e($user['city'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">ZIP Code</label>
                                <input type="text" name="zip_code" class="form-control" value="<?= e($user['zip_code'] ?? '') ?>">
                            </div>
                        </div>
                    </div>

                    <div class="form-section">
                        <h3>Change Password</h3>
                        <div class="form-group">
                            <label class="form-label">Current Password</label>
                            <input type="password" name="current_password" class="form-control" placeholder="Leave blank to keep current">
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">New Password</label>
                                <input type="password" name="new_password" class="form-control" placeholder="Min. 6 characters">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>
