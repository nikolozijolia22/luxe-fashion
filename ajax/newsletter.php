<?php
/**
 * LUXE FASHION - Newsletter Subscribe AJAX
 */
require_once '../includes/config.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
if (!is_array($input)) $input = [];

$email = trim($input['email'] ?? $_POST['email'] ?? '');
$csrf = $input['csrf_token'] ?? $_POST['csrf_token'] ?? '';

if (!$csrf || !hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
    echo json_encode(['success' => false, 'message' => 'Security check failed.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Please enter a valid email address.']);
    exit;
}

$check = $pdo->prepare("SELECT id, is_active FROM newsletter_subscribers WHERE email=?");
$check->execute([$email]);
$subscriber = $check->fetch();

if ($subscriber) {
    if (!(int)$subscriber['is_active']) {
        $pdo->prepare("UPDATE newsletter_subscribers SET is_active=1 WHERE id=?")->execute([$subscriber['id']]);
        echo json_encode(['success' => true, 'message' => 'Welcome back. You are subscribed again.']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'You are already subscribed.']);
    exit;
}

$pdo->prepare("INSERT INTO newsletter_subscribers (email, is_active) VALUES (?,1)")->execute([$email]);
echo json_encode(['success' => true, 'message' => 'Thanks for subscribing.']);
