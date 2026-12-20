<?php
/**
 * LUXE FASHION - Contact
 */
require_once '../includes/config.php';

$pageTitle = 'Contact Us';
$errors    = [];
$sent      = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) { $errors[] = 'Security check failed.'; }
    else {
        $name    = trim($_POST['name']    ?? '');
        $email   = trim($_POST['email']   ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (!$name || !$email || !$message) $errors[] = 'Please fill in all required fields.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';

        if (!$errors) {
            $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)")
                ->execute([$name, $email, $subject, $message]);
            $sent = true;
        }
    }
}

require_once '../includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <h1 class="page-title">Contact Us</h1>
        <nav class="breadcrumb-nav"><a href="<?= SITE_URL ?>/">Home</a> <span>/</span> <span>Contact</span></nav>
    </div>
</section>

<section class="section contact-section">
    <div class="container">
        <div class="contact-layout">

            <!-- Info -->
            <div class="contact-info">
                <h2>Get in Touch</h2>
                <p>We'd love to hear from you. Send us a message and we'll respond within 24 hours.</p>

                <div class="contact-info-items">
                    <div class="contact-info-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <div>
                            <strong>Visit Us</strong>
                            <p>123 Fashion District<br>New York, NY 10001</p>
                        </div>
                    </div>
                    <div class="contact-info-item">
                        <i class="fas fa-envelope"></i>
                        <div>
                            <strong>Email Us</strong>
                            <a href="mailto:<?= SITE_EMAIL ?>"><?= SITE_EMAIL ?></a>
                        </div>
                    </div>
                    <div class="contact-info-item">
                        <i class="fas fa-phone"></i>
                        <div>
                            <strong>Call Us</strong>
                            <p>+1 (800) LUXE-FAB</p>
                        </div>
                    </div>
                    <div class="contact-info-item">
                        <i class="fas fa-clock"></i>
                        <div>
                            <strong>Hours</strong>
                            <p>Mon–Fri: 9am – 6pm EST</p>
                        </div>
                    </div>
                </div>

                <div class="contact-social">
                    <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-tiktok"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-pinterest-p"></i></a>
                    <a href="#" class="social-link"><i class="fab fa-x-twitter"></i></a>
                </div>
            </div>

            <!-- Form -->
            <div class="contact-form-card">
                <?php if ($sent): ?>
                <div class="contact-success">
                    <i class="fas fa-check-circle"></i>
                    <h3>Message Sent!</h3>
                    <p>Thank you for reaching out. We'll get back to you shortly.</p>
                    <a href="<?= SITE_URL ?>/pages/contact.php" class="btn btn-outline">Send Another</a>
                </div>
                <?php else: ?>

                <?php if ($errors): ?>
                <div class="alert alert-error">
                    <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
                </div>
                <?php endif; ?>

                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Name *</label>
                            <input type="text" name="name" class="form-control" required
                                   value="<?= e($_POST['name'] ?? '') ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Email *</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?= e($_POST['email'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subject</label>
                        <select name="subject" class="form-control">
                            <option value="">Select a topic</option>
                            <option value="Order Inquiry" <?= ($_POST['subject']??'')==='Order Inquiry'?'selected':'' ?>>Order Inquiry</option>
                            <option value="Returns & Exchanges" <?= ($_POST['subject']??'')==='Returns & Exchanges'?'selected':'' ?>>Returns & Exchanges</option>
                            <option value="Product Question" <?= ($_POST['subject']??'')==='Product Question'?'selected':'' ?>>Product Question</option>
                            <option value="General" <?= ($_POST['subject']??'')==='General'?'selected':'' ?>>General</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Message *</label>
                        <textarea name="message" class="form-control" rows="6" required
                                  placeholder="How can we help you?"><?= e($_POST['message'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once '../includes/footer.php'; ?>
