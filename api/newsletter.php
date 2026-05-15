<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

$data  = json_decode(file_get_contents('php://input'), true) ?? [];
$email = strtolower(trim($data['email'] ?? ''));

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success'=>false,'message'=>'Please enter a valid email address']);
    exit;
}

try {
    $db   = getDB();
    $stmt = $db->prepare("SELECT id FROM newsletter WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->fetch()) {
        echo json_encode(['success'=>true,'message'=>'You are already subscribed!']);
    } else {
        $db->prepare("INSERT INTO newsletter (email) VALUES (?)")->execute([$email]);
        echo json_encode(['success'=>true,'message'=>'Thanks for subscribing! 🎉']);
    }
} catch (Throwable $e) {
    echo json_encode(['success'=>false,'message'=>'Could not subscribe. Try again later.']);
}
?>
