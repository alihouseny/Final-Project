<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
    echo json_encode(['products' => []]);
    exit;
}

try {
    $db   = getDB();
    $stmt = $db->prepare("
        SELECT p.id, p.name, p.slug, p.image,
               COALESCE(p.sale_price, p.price) as price,
               c.name as category
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.is_active = 1
          AND (p.name LIKE ? OR p.description LIKE ? OR p.tags LIKE ?)
        ORDER BY p.is_featured DESC, p.rating DESC
        LIMIT 6
    ");
    $stmt->execute(["%$q%", "%$q%", "%$q%"]);
    $products = $stmt->fetchAll();

    echo json_encode(['products' => $products]);

} catch (Throwable $e) {
    echo json_encode(['products' => [], 'error' => $e->getMessage()]);
}
?>