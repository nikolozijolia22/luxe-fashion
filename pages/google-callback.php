<?php
/**
 * LUXE FASHION - Google OAuth Callback
 */
require_once '../includes/config.php';

if (isLoggedIn()) redirect(SITE_URL . '/pages/profile.php');

if (GOOGLE_CLIENT_ID === '' || GOOGLE_CLIENT_SECRET === '') {
    setFlash('error', 'Google login is not configured yet.');
    redirect(SITE_URL . '/pages/login.php');
}

$state = $_GET['state'] ?? '';
$code = $_GET['code'] ?? '';

if (!$state || !$code || !hash_equals($_SESSION['google_oauth_state'] ?? '', $state)) {
    unset($_SESSION['google_oauth_state']);
    setFlash('error', 'Google login failed. Please try again.');
    redirect(SITE_URL . '/pages/login.php');
}
unset($_SESSION['google_oauth_state']);

function googlePost($url, $data) {
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($data),
            'ignore_errors' => true,
            'timeout' => 15,
        ],
    ];
    $response = file_get_contents($url, false, stream_context_create($options));
    return $response ? json_decode($response, true) : null;
}

function googleGet($url, $accessToken) {
    $options = [
        'http' => [
            'method' => 'GET',
            'header' => "Authorization: Bearer {$accessToken}\r\n",
            'ignore_errors' => true,
            'timeout' => 15,
        ],
    ];
    $response = file_get_contents($url, false, stream_context_create($options));
    return $response ? json_decode($response, true) : null;
}

$token = googlePost('https://oauth2.googleapis.com/token', [
    'code' => $code,
    'client_id' => GOOGLE_CLIENT_ID,
    'client_secret' => GOOGLE_CLIENT_SECRET,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'grant_type' => 'authorization_code',
]);

if (empty($token['access_token'])) {
    setFlash('error', 'Could not complete Google login.');
    redirect(SITE_URL . '/pages/login.php');
}

$profile = googleGet('https://www.googleapis.com/oauth2/v3/userinfo', $token['access_token']);
if (empty($profile['sub']) || empty($profile['email'])) {
    setFlash('error', 'Google did not return the required account details.');
    redirect(SITE_URL . '/pages/login.php');
}

$googleId = (string)$profile['sub'];
$email = strtolower(trim($profile['email']));
$firstName = trim($profile['given_name'] ?? '');
$lastName = trim($profile['family_name'] ?? '');
if ($firstName === '') $firstName = trim(explode('@', $email)[0]);

$stmt = $pdo->prepare("SELECT * FROM users WHERE google_id=? OR email=? LIMIT 1");
$stmt->execute([$googleId, $email]);
$user = $stmt->fetch();

if ($user) {
    if (empty($user['google_id'])) {
        $pdo->prepare("UPDATE users SET google_id=?, email_verified=1 WHERE id=?")->execute([$googleId, $user['id']]);
        $user['google_id'] = $googleId;
    }
    if (!(int)$user['is_active']) {
        setFlash('error', 'This account is inactive.');
        redirect(SITE_URL . '/pages/login.php');
    }
    $userId = (int)$user['id'];
    $displayName = $user['first_name'];
} else {
    $randomPassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO users (first_name, last_name, email, password, google_id, email_verified, is_active) VALUES (?,?,?,?,?,?,1)")
        ->execute([$firstName, $lastName, $email, $randomPassword, $googleId, 1]);
    $userId = (int)$pdo->lastInsertId();
    $displayName = $firstName;
}

$_SESSION['user_id'] = $userId;
$_SESSION['user_name'] = $displayName;
$_SESSION['user_email'] = $email;

$pdo->prepare("UPDATE cart SET user_id=?, session_id=NULL WHERE session_id=?")->execute([$userId, session_id()]);
setFlash('success', 'Signed in with Google.');
redirect(SITE_URL . '/');
