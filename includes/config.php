<?php
/**
 * ============================================================
 * LUXE FASHION - Database Configuration
 * File: includes/config.php
 * 
 * This file handles the database connection and global settings.
 * It uses PDO (PHP Data Objects) which is more secure and flexible
 * than the older mysql_ functions.
 * 
 * IMPORTANT: This file is included at the top of almost every page.
 * ============================================================
 */

// ============================================================
// SESSION CONFIGURATION
// Start the session so we can use $_SESSION throughout the app.
// Session must be started before any HTML output.
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
// LOCAL OVERRIDES (secrets live here, NOT in git)
// Copy includes/config.local.example.php to includes/config.local.php
// and fill in your own values. This file is listed in .gitignore.
// Anything defined there wins over the defaults below.
// ============================================================
$_localConfig = __DIR__ . '/config.local.php';
if (is_file($_localConfig)) {
    require $_localConfig;
}
unset($_localConfig);

// ============================================================
// DATABASE SETTINGS
// Change these to match your XAMPP setup.
// Default XAMPP settings: host=localhost, user=root, password=''
// ============================================================
defined('DB_HOST')    || define('DB_HOST', 'localhost');     // Database server (usually localhost on XAMPP)
defined('DB_NAME')    || define('DB_NAME', 'luxe_fashion');  // The database created by database/luxe_fashion.sql
defined('DB_USER')    || define('DB_USER', 'root');          // Default XAMPP MySQL username
defined('DB_PASS')    || define('DB_PASS', '');              // Default XAMPP MySQL password (empty)
defined('DB_CHARSET') || define('DB_CHARSET', 'utf8mb4');    // Character set (supports emojis and special chars)

// ============================================================
// SITE SETTINGS
// ============================================================
define('SITE_NAME', 'LUXE FASHION');
// Auto-detect SITE_URL so styles load regardless of folder name or server port
$_protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$_host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$_docRoot  = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$_projDir  = rtrim(str_replace('\\', '/', realpath(__DIR__ . '/..')), '/');
$_basePath = str_replace($_docRoot, '', $_projDir);
define('SITE_URL', $_protocol . '://' . $_host . $_basePath);
define('SITE_EMAIL', 'info@luxefashion.com');
define('SHOP_CURRENCY', '$');
define('FREE_SHIPPING_THRESHOLD', 150.00);  // Orders over this get free shipping
define('SHIPPING_COST', 9.99);              // Standard shipping cost
define('TAX_RATE', 0.08);                   // 8% tax rate

// ============================================================
// GOOGLE OAUTH SETTINGS
// Create credentials in Google Cloud Console and paste them here.
// Authorized redirect URI:
// http://localhost/luxe-fashion/pages/google-callback.php
// ============================================================
defined('GOOGLE_CLIENT_ID')     || define('GOOGLE_CLIENT_ID', '');      // set in config.local.php
defined('GOOGLE_CLIENT_SECRET') || define('GOOGLE_CLIENT_SECRET', '');  // set in config.local.php
defined('GOOGLE_REDIRECT_URI')  || define('GOOGLE_REDIRECT_URI', SITE_URL . '/pages/google-callback.php');

// ============================================================
// SMTP SETTINGS
// For Gmail, create an App Password and use it as SMTP_PASS.
// ============================================================
defined('SMTP_HOST')       || define('SMTP_HOST', 'smtp.gmail.com');
defined('SMTP_PORT')       || define('SMTP_PORT', 587);
defined('SMTP_USER')       || define('SMTP_USER', '');        // set in config.local.php
defined('SMTP_PASS')       || define('SMTP_PASS', '');        // set in config.local.php
defined('SMTP_FROM_EMAIL') || define('SMTP_FROM_EMAIL', SMTP_USER);
defined('SMTP_FROM_NAME')  || define('SMTP_FROM_NAME', 'LUXE FASHION');

// ============================================================
// SECURITY SETTINGS
// ============================================================
define('ADMIN_PATH', '/admin');   // Admin panel path
define('UPLOAD_DIR', __DIR__ . '/../assets/images/uploads/'); // Where uploaded images go
define('UPLOAD_URL', SITE_URL . '/assets/images/uploads/');   // Public URL for uploads
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);  // 5MB max file size
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'image/avif']);

// ============================================================
// PDO DATABASE CONNECTION
// PDO is the modern, secure way to connect to MySQL in PHP.
// It supports prepared statements which prevent SQL injection attacks.
// ============================================================
try {
    // Build the DSN (Data Source Name) string
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    
    // PDO options for security and performance
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Throw exceptions on errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Return arrays by column name
        PDO::ATTR_EMULATE_PREPARES   => false,                     // Use real prepared statements
        PDO::MYSQL_ATTR_FOUND_ROWS   => true,                      // Correct row counts on UPDATE
    ];
    
    // Create the connection - $pdo is available globally throughout the app
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // If connection fails, show a friendly error message
    // In production, you'd log this error instead of displaying it
    die('
    <!DOCTYPE html>
    <html>
    <head><title>Database Error</title>
    <style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#0a0a0a;color:#fff;}
    .box{text-align:center;padding:40px;border:1px solid #333;border-radius:12px;max-width:500px;}
    h2{color:#c9a84c;}p{color:#999;}code{background:#1a1a1a;padding:8px 16px;border-radius:6px;display:block;margin-top:16px;font-size:13px;color:#c9a84c;}</style>
    </head>
    <body>
    <div class="box">
        <h2>⚠️ Database Connection Failed</h2>
        <p>Could not connect to MySQL. Please check your XAMPP settings.</p>
        <p>Make sure:</p>
        <ul style="text-align:left;color:#999">
            <li>XAMPP Apache and MySQL are running</li>
            <li>The database <strong>luxe_fashion</strong> exists</li>
            <li>The credentials in <code>includes/config.php</code> are correct</li>
        </ul>
        <code>' . htmlspecialchars($e->getMessage()) . '</code>
    </div>
    </body></html>');
}

// ============================================================
// HELPER FUNCTIONS
// These functions are available on every page that includes config.php
// ============================================================

/**
 * Sanitize output to prevent XSS (Cross-Site Scripting) attacks.
 * Always use this when displaying user-provided data in HTML.
 * 
 * @param string $str - The string to sanitize
 * @return string - Safe string for HTML output
 */
function e($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

/**
 * Format a price with currency symbol and 2 decimal places.
 * Example: formatPrice(49.99) returns "$49.99"
 * 
 * @param float $price
 * @return string
 */
function formatPrice($price) {
    return SHOP_CURRENCY . number_format((float)$price, 2);
}

/**
 * Check if a user is logged in by checking their session.
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Check if an admin is logged in.
 * @return bool
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Redirect to another page. Stops script execution after redirect.
 * @param string $url - The URL to redirect to
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Create a URL-friendly slug from a string.
 * Example: "Hello World!" becomes "hello-world"
 * @param string $str
 * @return string
 */
function makeSlug($str) {
    $str = strtolower(trim($str));
    $str = preg_replace('/[^a-z0-9-]/', '-', $str);
    $str = preg_replace('/-+/', '-', $str);
    return trim($str, '-');
}

/**
 * Get the total number of items in the current user's cart.
 * Used to show the cart count in the navbar.
 * @return int
 */
function getCartCount() {
    global $pdo;
    
    if (isLoggedIn()) {
        // Logged in: count by user_id
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
    } else {
        // Guest: count by session_id
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE session_id = ?");
        $stmt->execute([session_id()]);
    }
    
    return (int)$stmt->fetchColumn();
}

/**
 * Get the number of items in user's wishlist.
 * @return int
 */
function getWishlistCount() {
    global $pdo;
    if (!isLoggedIn()) return 0;
    
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return (int)$stmt->fetchColumn();
}

/**
 * Set a flash message to display on the next page load.
 * Flash messages disappear after being shown once.
 * @param string $type - 'success', 'error', 'info', 'warning'
 * @param string $message - The message to show
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear a flash message.
 * @return array|null - Returns ['type', 'message'] or null if no message
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']); // Remove after reading
        return $flash;
    }
    return null;
}

function smtpRead($socket) {
    $data = '';
    while (($line = fgets($socket, 515)) !== false) {
        $data .= $line;
        if (isset($line[3]) && $line[3] === ' ') break;
    }
    return $data;
}

function smtpCommand($socket, $command, $expectedCodes) {
    fwrite($socket, $command . "\r\n");
    $response = smtpRead($socket);
    $code = (int)substr($response, 0, 3);
    return in_array($code, (array)$expectedCodes, true);
}

function sendSiteEmail($to, $subject, $body) {
    if (SMTP_USER === '' || SMTP_PASS === '') {
        $headers = 'From: ' . SMTP_FROM_EMAIL . "\r\n" . 'Content-Type: text/plain; charset=UTF-8';
        return @mail($to, $subject, $body, $headers);
    }

    $socket = @stream_socket_client('tcp://' . SMTP_HOST . ':' . SMTP_PORT, $errno, $errstr, 20);
    if (!$socket) return false;

    smtpRead($socket);
    if (!smtpCommand($socket, 'EHLO localhost', 250)) { fclose($socket); return false; }
    if (!smtpCommand($socket, 'STARTTLS', 220)) { fclose($socket); return false; }
    if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { fclose($socket); return false; }
    if (!smtpCommand($socket, 'EHLO localhost', 250)) { fclose($socket); return false; }
    if (!smtpCommand($socket, 'AUTH LOGIN', 334)) { fclose($socket); return false; }
    if (!smtpCommand($socket, base64_encode(SMTP_USER), 334)) { fclose($socket); return false; }
    if (!smtpCommand($socket, base64_encode(SMTP_PASS), 235)) { fclose($socket); return false; }
    if (!smtpCommand($socket, 'MAIL FROM:<' . SMTP_FROM_EMAIL . '>', 250)) { fclose($socket); return false; }
    if (!smtpCommand($socket, 'RCPT TO:<' . $to . '>', [250, 251])) { fclose($socket); return false; }
    if (!smtpCommand($socket, 'DATA', 354)) { fclose($socket); return false; }

    $headers = [
        'From: ' . SMTP_FROM_NAME . ' <' . SMTP_FROM_EMAIL . '>',
        'To: <' . $to . '>',
        'Subject: ' . $subject,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
    ];
    fwrite($socket, implode("\r\n", $headers) . "\r\n\r\n" . $body . "\r\n.\r\n");
    $ok = in_array((int)substr(smtpRead($socket), 0, 3), [250], true);
    smtpCommand($socket, 'QUIT', 221);
    fclose($socket);
    return $ok;
}

/**
 * Generate a CSRF token for form security.
 * CSRF tokens prevent malicious websites from submitting forms on behalf of your users.
 */
function csrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify that a submitted CSRF token matches the session token.
 * @return bool
 */
function verifyCsrf() {
    return isset($_POST['csrf_token']) && 
           hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token']);
}

/**
 * Generate a unique order number like LUX-2024-00042
 * @return string
 */
function generateOrderNumber() {
    global $pdo;
    $year = date('Y');
    $stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE YEAR(created_at) = $year");
    $count = (int)$stmt->fetchColumn() + 1;
    return 'LUX-' . $year . '-' . str_pad($count, 5, '0', STR_PAD_LEFT);
}

/**
 * Get product image URL. Falls back to placeholder if image not found.
 * @param string|null $image - Image filename
 * @return string - Full URL to image
 */
function getProductImage($image) {
    if ($image && file_exists(UPLOAD_DIR . $image)) {
        return UPLOAD_URL . $image;
    }
    // Return a CSS-generated placeholder
    return SITE_URL . '/assets/images/placeholder.jpg';
}

/**
 * Truncate a string to a maximum length and add "..." if truncated.
 * Useful for product descriptions in cards.
 * @param string $str
 * @param int $maxLength
 * @return string
 */
function truncate($str, $maxLength = 100) {
    if (strlen($str) <= $maxLength) return $str;
    return substr($str, 0, $maxLength - 3) . '...';
}

/**
 * Display star rating as HTML
 * @param float $rating - Rating from 0 to 5
 * @return string - HTML string with stars
 */
function renderStars($rating) {
    $html = '<div class="stars">';
    for ($i = 1; $i <= 5; $i++) {
        if ($i <= floor($rating)) {
            $html .= '<i class="fas fa-star filled"></i>';
        } elseif ($i - 0.5 <= $rating) {
            $html .= '<i class="fas fa-star-half-alt filled"></i>';
        } else {
            $html .= '<i class="far fa-star"></i>';
        }
    }
    $html .= '</div>';
    return $html;
}
