<?php
/**
 * LUXE FASHION - Wishlist AJAX Handler
 */
require_once '../includes/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success'=>false,'message'=>'Please sign in to use wishlist.','redirect'=>SITE_URL.'/pages/login.php']);
    exit;
}

$input     = json_decode(file_get_contents('php://input'), true) ?? [];
$productId = (int)($input['product_id'] ?? 0);
$action    = $input['action'] ?? 'toggle';

if (!$productId) { echo json_encode(['success'=>false,'message'=>'Invalid product.']); exit; }

$check = $pdo->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=?");
$check->execute([$_SESSION['user_id'], $productId]);
$exists = $check->fetch();

if ($exists) {
    $pdo->prepare("DELETE FROM wishlist WHERE user_id=? AND product_id=?")->execute([$_SESSION['user_id'], $productId]);
    echo json_encode(['success'=>true,'added'=>false,'message'=>'Removed from wishlist.','wishlist_count'=>getWishlistCount()]);
} else {
    $pdo->prepare("INSERT IGNORE INTO wishlist (user_id, product_id) VALUES (?,?)")->execute([$_SESSION['user_id'], $productId]);
    echo json_encode(['success'=>true,'added'=>true,'message'=>'Added to wishlist!','wishlist_count'=>getWishlistCount()]);
}
