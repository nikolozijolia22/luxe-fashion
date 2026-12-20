<?php
/**
 * LUXE FASHION - Cart AJAX Handler
 */
require_once '../includes/config.php';

header('Content-Type: application/json');

$input  = json_decode(file_get_contents('php://input'), true) ?? [];
$action = $input['action'] ?? '';

function cartResponse($success, $message, $extra = []) {
    echo json_encode(array_merge(['success'=>$success, 'message'=>$message], $extra));
    exit;
}

function getCartTotal() {
    global $pdo;
    if (isLoggedIn()) {
        $s = $pdo->prepare("SELECT COALESCE(SUM(c.price * c.quantity),0) FROM cart c WHERE c.user_id=?");
        $s->execute([$_SESSION['user_id']]);
    } else {
        $s = $pdo->prepare("SELECT COALESCE(SUM(c.price * c.quantity),0) FROM cart c WHERE c.session_id=?");
        $s->execute([session_id()]);
    }
    return (float)$s->fetchColumn();
}

switch ($action) {

    case 'add':
        $productId = (int)($input['product_id'] ?? 0);
        $qty       = max(1, (int)($input['quantity'] ?? 1));
        $size      = $input['size']  ?? null;
        $color     = $input['color'] ?? null;
        $price     = (float)($input['price'] ?? 0);

        if (!$productId) cartResponse(false, 'Invalid product.');

        // Get actual product price
        $pStmt = $pdo->prepare("SELECT price, sale_price, stock FROM products WHERE id=? AND is_active=1");
        $pStmt->execute([$productId]);
        $product = $pStmt->fetch();
        if (!$product) cartResponse(false, 'Product not found.');
        if ($product['stock'] < 1) cartResponse(false, 'This product is out of stock.');

        $price = $product['sale_price'] ?: $product['price'];

        if (isLoggedIn()) {
            $userId = $_SESSION['user_id'];
            $check  = $pdo->prepare("SELECT id, quantity FROM cart WHERE user_id=? AND product_id=? AND size<=>? AND color<=>?");
            $check->execute([$userId, $productId, $size, $color]);
            $existing = $check->fetch();
            if ($existing) {
                $pdo->prepare("UPDATE cart SET quantity=quantity+? WHERE id=?")->execute([$qty, $existing['id']]);
            } else {
                $pdo->prepare("INSERT INTO cart (user_id, product_id, quantity, size, color, price) VALUES (?,?,?,?,?,?)")
                    ->execute([$userId, $productId, $qty, $size, $color, $price]);
            }
        } else {
            $sessId = session_id();
            $check  = $pdo->prepare("SELECT id, quantity FROM cart WHERE session_id=? AND product_id=? AND size<=>? AND color<=>?");
            $check->execute([$sessId, $productId, $size, $color]);
            $existing = $check->fetch();
            if ($existing) {
                $pdo->prepare("UPDATE cart SET quantity=quantity+? WHERE id=?")->execute([$qty, $existing['id']]);
            } else {
                $pdo->prepare("INSERT INTO cart (session_id, product_id, quantity, size, color, price) VALUES (?,?,?,?,?,?)")
                    ->execute([$sessId, $productId, $qty, $size, $color, $price]);
            }
        }

        cartResponse(true, 'Added to cart!', ['cart_count' => getCartCount()]);

    case 'increase':
    case 'decrease':
        $cartId = (int)($input['cart_id'] ?? 0);
        if (!$cartId) cartResponse(false, 'Invalid item.');

        // Verify ownership
        if (isLoggedIn()) {
            $item = $pdo->prepare("SELECT * FROM cart WHERE id=? AND user_id=?");
            $item->execute([$cartId, $_SESSION['user_id']]);
        } else {
            $item = $pdo->prepare("SELECT * FROM cart WHERE id=? AND session_id=?");
            $item->execute([$cartId, session_id()]);
        }
        $item = $item->fetch();
        if (!$item) cartResponse(false, 'Item not found.');

        $newQty = $action === 'increase' ? $item['quantity'] + 1 : $item['quantity'] - 1;

        if ($newQty <= 0) {
            $pdo->prepare("DELETE FROM cart WHERE id=?")->execute([$cartId]);
            $subtotal = getCartTotal();
            cartResponse(true, 'Item removed.', [
                'removed'    => true,
                'cart_count' => getCartCount(),
                'subtotal'   => number_format($subtotal, 2),
                'total'      => number_format($subtotal + ($subtotal < FREE_SHIPPING_THRESHOLD ? SHIPPING_COST : 0) + $subtotal * TAX_RATE, 2),
            ]);
        }

        $pdo->prepare("UPDATE cart SET quantity=? WHERE id=?")->execute([$newQty, $cartId]);
        $subtotal = getCartTotal();
        cartResponse(true, 'Updated.', [
            'removed'    => false,
            'quantity'   => $newQty,
            'line_total' => number_format($item['price'] * $newQty, 2),
            'cart_count' => getCartCount(),
            'subtotal'   => number_format($subtotal, 2),
            'total'      => number_format($subtotal + ($subtotal < FREE_SHIPPING_THRESHOLD ? SHIPPING_COST : 0) + $subtotal * TAX_RATE, 2),
        ]);

    case 'remove':
        $cartId = (int)($input['cart_id'] ?? 0);
        if (!$cartId) cartResponse(false, 'Invalid item.');
        if (isLoggedIn()) $pdo->prepare("DELETE FROM cart WHERE id=? AND user_id=?")->execute([$cartId, $_SESSION['user_id']]);
        else $pdo->prepare("DELETE FROM cart WHERE id=? AND session_id=?")->execute([$cartId, session_id()]);
        cartResponse(true, 'Removed.', ['cart_count' => getCartCount()]);

    case 'clear':
        if (isLoggedIn()) $pdo->prepare("DELETE FROM cart WHERE user_id=?")->execute([$_SESSION['user_id']]);
        else $pdo->prepare("DELETE FROM cart WHERE session_id=?")->execute([session_id()]);
        cartResponse(true, 'Cart cleared.', ['cart_count' => 0]);

    case 'search':
        $q = trim($input['q'] ?? '');
        if (strlen($q) < 2) cartResponse(true, '', ['results'=>[]]);
        $results = $pdo->prepare("SELECT id, name, price, sale_price, main_image FROM products WHERE is_active=1 AND (name LIKE ? OR tags LIKE ?) LIMIT 6");
        $results->execute(["%$q%", "%$q%"]);
        $products = $results->fetchAll();
        $out = array_map(fn($p) => [
            'id'    => $p['id'],
            'name'  => $p['name'],
            'price' => formatPrice($p['sale_price'] ?: $p['price']),
            'image' => getProductImage($p['main_image']),
            'url'   => SITE_URL . '/pages/product.php?id=' . $p['id'],
        ], $products);
        cartResponse(true, '', ['results' => $out]);

    default:
        cartResponse(false, 'Unknown action.');
}
