<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$raw    = file_get_contents('php://input');
$data   = json_decode($raw, true) ?? [];
$action = trim($data['action'] ?? '');

try {
    switch ($action) {

        case 'add':
            $productId = (int)($data['product_id'] ?? 0);
            $qty       = max(1, (int)($data['qty'] ?? 1));

            if (!$productId) {
                echo json_encode(['success' => false, 'message' => 'Invalid product']);
                exit;
            }

            $result = addToCart($productId, $qty);

            echo json_encode([
                'success'    => $result,
                'message'    => $result ? 'Added to cart!' : 'Out of stock or product not found',
                'cart_count' => cartCount(),
                'cart_total' => cartTotal(),
            ]);
            break;

        case 'remove':
            removeFromCart((int)($data['product_id'] ?? 0));
            echo json_encode([
                'success'    => true,
                'cart_count' => cartCount(),
                'cart_total' => cartTotal(),
            ]);
            break;

        case 'update':
            updateCartQty((int)($data['product_id'] ?? 0), (int)($data['qty'] ?? 1));
            echo json_encode([
                'success'    => true,
                'cart_count' => cartCount(),
                'cart_total' => cartTotal(),
            ]);
            break;

        case 'get':
            $items = [];
            foreach ($_SESSION['cart'] ?? [] as $item) {
                $items[] = [
                    'id'    => (int)$item['id'],
                    'name'  => $item['name'],
                    'price' => (float)$item['price'],
                    'image' => $item['image'] ?? '',
                    'qty'   => (int)$item['qty'],
                    'stock' => (int)$item['stock'],
                ];
            }
            echo json_encode([
                'success' => true,
                'items'   => $items,
                'total'   => cartTotal(),
                'count'   => cartCount(),
            ]);
            break;

        case 'count':
            echo json_encode([
                'success' => true,
                'count'   => cartCount(),
                'total'   => cartTotal(),
            ]);
            break;

        case 'coupon':
            $code     = strtoupper(trim($data['code'] ?? ''));
            $subtotal = cartTotal();
            if (!$code) {
                echo json_encode(['success' => false, 'message' => 'Enter a coupon code']);
                exit;
            }
            $coupon = applyCoupon($code, $subtotal);
            if ($coupon) {
                $_SESSION['coupon_code'] = $code;
                $_SESSION['coupon_data'] = $coupon;
                $discount = discountAmount($coupon, $subtotal);
                echo json_encode([
                    'success'  => true,
                    'message'  => 'Coupon applied! You save ' . CURRENCY . number_format($discount, 2),
                    'discount' => $discount,
                ]);
            } else {
                unset($_SESSION['coupon_code'], $_SESSION['coupon_data']);
                echo json_encode(['success' => false, 'message' => 'Invalid or expired coupon']);
            }
            break;

        case 'clear':
            clearCart();
            echo json_encode(['success' => true, 'cart_count' => 0]);
            break;

        default:
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Unknown action: ' . $action]);
    }

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}
?>