<?php
/**
 * ============================================================
 * LUXE FASHION - Footer
 * File: includes/footer.php
 * 
 * Included at the BOTTOM of every public page.
 * Contains: Footer columns, newsletter form, scripts
 * ============================================================
 */

$footerCategories = $pdo->query("
    SELECT c.id, c.name, c.slug
    FROM categories c
    INNER JOIN (
        SELECT MIN(id) AS keep_id
        FROM categories
        WHERE is_active = 1
        GROUP BY slug
    ) k ON k.keep_id = c.id
    ORDER BY c.sort_order ASC, c.name ASC
    LIMIT 10
")->fetchAll();
?>
</main><!-- End #main-content -->

<!-- ============================================================
     SITE FOOTER
     ============================================================ -->
<footer class="site-footer">
    <!-- Newsletter Section -->
    <div class="footer-newsletter">
        <div class="container">
            <div class="newsletter-inner">
                <div class="newsletter-text">
                    <h3 class="newsletter-title">Stay in the Loop</h3>
                    <p>Get first access to new drops, private edits, and subscriber-only offers.</p>
                </div>
                <form class="newsletter-form" id="newsletter-form">
                    <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                    <div class="newsletter-input-group">
                        <input type="email" name="email" placeholder="Your email address" 
                               class="newsletter-input" required>
                        <button type="submit" class="newsletter-btn">Subscribe</button>
                    </div>
                    <p class="newsletter-privacy">No spam, ever. Unsubscribe anytime.</p>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Main Footer Grid -->
    <div class="footer-main">
        <div class="container">
            <div class="footer-grid">
                <!-- Brand Column -->
                <div class="footer-col footer-brand-col">
                    <a href="<?= SITE_URL ?>/" class="footer-logo">
                        LUXE<span>✦</span>FASHION
                    </a>
                    <p class="footer-brand-desc">
                        Premium fashion crafted for those who believe style is a form of self-expression. 
                        Quality you can feel, design you can live in.
                    </p>
                    <div class="footer-social">
                        <a href="#" class="social-link" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link" aria-label="TikTok"><i class="fab fa-tiktok"></i></a>
                        <a href="#" class="social-link" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                        <a href="#" class="social-link" aria-label="Twitter/X"><i class="fab fa-x-twitter"></i></a>
                    </div>
                </div>
                
                <!-- Shop Column -->
                <div class="footer-col">
                    <h4 class="footer-heading">Shop</h4>
                    <ul class="footer-links">
                        <?php foreach ($footerCategories as $cat): ?>
                        <li><a href="<?= SITE_URL ?>/pages/products.php?category=<?= e($cat['slug']) ?>"><?= e($cat['name']) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <!-- Help Column -->
                <div class="footer-col">
                    <h4 class="footer-heading">Help</h4>
                    <ul class="footer-links">
                        <li><a href="<?= SITE_URL ?>/pages/contact.php">Contact Us</a></li>
                        <li><a href="#">Shipping Information</a></li>
                        <li><a href="#">Returns & Exchanges</a></li>
                        <li><a href="#">Size Guide</a></li>
                        <li><a href="#">FAQs</a></li>
                        <li><a href="#">Track Your Order</a></li>
                    </ul>
                </div>
                
                <!-- Account Column -->
                <div class="footer-col">
                    <h4 class="footer-heading">Account</h4>
                    <ul class="footer-links">
                        <?php if (isLoggedIn()): ?>
                            <li><a href="<?= SITE_URL ?>/pages/profile.php">My Profile</a></li>
                            <li><a href="<?= SITE_URL ?>/pages/orders.php">Order History</a></li>
                            <li><a href="<?= SITE_URL ?>/pages/wishlist.php">Wishlist</a></li>
                            <li><a href="<?= SITE_URL ?>/pages/cart.php">Shopping Cart</a></li>
                            <li><a href="<?= SITE_URL ?>/pages/logout.php">Sign Out</a></li>
                        <?php else: ?>
                            <li><a href="<?= SITE_URL ?>/pages/login.php">Sign In</a></li>
                            <li><a href="<?= SITE_URL ?>/pages/register.php">Create Account</a></li>
                            <li><a href="<?= SITE_URL ?>/pages/cart.php">Shopping Cart</a></li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <!-- Contact Column -->
                <div class="footer-col">
                    <h4 class="footer-heading">Contact</h4>
                    <ul class="footer-contact-info">
                        <li>
                            <i class="fas fa-map-marker-alt"></i>
                            <span>123 Fashion District<br>New York, NY 10001</span>
                        </li>
                        <li>
                            <i class="fas fa-envelope"></i>
                            <a href="mailto:<?= SITE_EMAIL ?>"><?= SITE_EMAIL ?></a>
                        </li>
                        <li>
                            <i class="fas fa-phone"></i>
                            <span>+1 (800) LUXE-FAB</span>
                        </li>
                        <li>
                            <i class="fas fa-clock"></i>
                            <span>Mon–Fri: 9am – 6pm EST</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Payment Methods + Copyright Bar -->
    <div class="footer-bottom">
        <div class="container footer-bottom-inner">
            <p class="copyright">
                &copy; <?= date('Y') ?> <?= SITE_NAME ?>. All rights reserved. 
                <a href="#">Privacy Policy</a> · <a href="#">Terms of Service</a>
            </p>
            <div class="payment-methods">
                <span class="payment-label">We Accept:</span>
                <i class="fab fa-cc-visa" title="Visa"></i>
                <i class="fab fa-cc-mastercard" title="Mastercard"></i>
                <i class="fab fa-cc-amex" title="American Express"></i>
                <i class="fab fa-cc-paypal" title="PayPal"></i>
                <i class="fab fa-cc-apple-pay" title="Apple Pay"></i>
            </div>
        </div>
    </div>
</footer>

<!-- Back to Top Button -->
<button id="back-to-top" class="back-to-top" aria-label="Back to top" title="Back to top">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- ============================================================
     JAVASCRIPT FILES
     Load scripts at the bottom for faster page display
     ============================================================ -->
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>

<?php if (isset($extraJS)) echo $extraJS; ?>

</body>
</html>
