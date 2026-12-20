<?php
/**
 * LUXE FASHION - Coupon AJAX Handler
 */
require_once '../includes/config.php';

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$code  = strtoupper(trim($input['code'] ?? ''));

if (!$code) { echo json_encode(['success'=>false,'message'=>'Enter a coupon code.']); exit; }

$stmt = $pdo->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1 AND (expires_at IS NULL OR expires_at > NOW()) AND (max_uses IS NULL OR used_count < max_uses)");
$stmt->execute([$code]);
$coupon = $stmt->fetch();

if (!$coupon) {
    echo json_encode(['success'=>false,'message'=>'Invalid or expired coupon code.']);
    exit;
}

// Check min order
if (isLoggedIn()) {
    $s = $pdo->prepare("SELECT COALESCE(SUM(price*quantity),0) FROM cart WHERE user_id=?");
    $s->execute([$_SESSION['user_id']]);
} else {
    $s = $pdo->prepare("SELECT COALESCE(SUM(price*quantity),0) FROM cart WHERE session_id=?");
    $s->execute([session_id()]);
}
$subtotal = (float)$s->fetchColumn();

if ($coupon['min_order'] && $subtotal < $coupon['min_order']) {
    echo json_encode(['success'=>false,'message'=>'Minimum order of '.formatPrice($coupon['min_order']).' required.']);
    exit;
}

$_SESSION['coupon_code'] = $code;
$discount = $coupon['type'] === 'percentage'
    ? $subtotal * ($coupon['value'] / 100)
    : min($coupon['value'], $subtotal);

echo json_encode([
    'success'  => true,
    'message'  => 'Coupon applied! You save ' . formatPrice($discount),
    'discount' => number_format($discount, 2),
]);
