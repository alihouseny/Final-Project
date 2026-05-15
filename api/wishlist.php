<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

$data      = json_decode(file_get_contents('php://input'), true) ?? [];
$productId = (int)($data['product_id'] ?? 0);

if (!$productId) {
    echo json_encode(['status'=>'error','message'=>'Invalid product']);
    exit;
}

try {
    echo json_encode(toggleWishlist($productId));
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['status'=>'error','message'=>'Server error']);
}
?>
