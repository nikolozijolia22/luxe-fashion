<?php
/**
 * LUXE FASHION - Google OAuth Start
 */
require_once '../includes/config.php';

if (isLoggedIn()) redirect(SITE_URL . '/pages/profile.php');

if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
    setFlash('error', 'Google login is not configured yet.');
    redirect(SITE_URL . '/pages/login.php');
}

$state = bin2hex(random_bytes(16));
$_SESSION['google_oauth_state'] = $state;

$params = [
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'openid email profile',
    'state' => $state,
    'prompt' => 'select_account',
];

redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
