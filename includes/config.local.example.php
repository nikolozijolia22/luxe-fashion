<?php
/**
 * LUXE FASHION - local configuration (EXAMPLE)
 *
 * 1. Copy this file to  includes/config.local.php
 * 2. Fill in your own values.
 *
 * config.local.php is git-ignored, so your secrets never leave your machine.
 * Every constant is optional: anything you leave out falls back to the
 * default in includes/config.php (XAMPP defaults; Google login and
 * email sending simply stay disabled until configured).
 */

// --- Database (only if different from XAMPP defaults) ---
// define('DB_HOST', 'localhost');
// define('DB_NAME', 'luxe_fashion');
// define('DB_USER', 'root');
// define('DB_PASS', '');

// --- Google OAuth ("Continue with Google") ---
// Google Cloud Console -> APIs & Services -> Credentials -> OAuth client ID (Web)
// Authorized redirect URI: http://localhost/luxe-fashion/pages/google-callback.php
// define('GOOGLE_CLIENT_ID',     'your-client-id.apps.googleusercontent.com');
// define('GOOGLE_CLIENT_SECRET', 'your-client-secret');

// --- SMTP (password reset e-mails) ---
// Gmail: enable 2-Step Verification, then create an App Password.
// define('SMTP_USER',       'you@gmail.com');
// define('SMTP_PASS',       'your-16-char-app-password');
// define('SMTP_FROM_EMAIL', 'you@gmail.com');
