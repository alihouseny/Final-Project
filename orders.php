<?php
$pageTitle = 'My Orders';
require_once 'includes/functions.php';
requireLogin();
$db = getDB();
$orders = $db->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC");
$orders->execute([$_SESSION['user_id']]);
$orders = $orders->fetchAll();
require_once 'includes/header.php';
?>
<div style="background:var(--surface-2);padding:24px 0;border-bottom:1px solid var(--border);">
  <div class="container"><h1 style="font-family:var(--font-display);font-size:1.8rem;"><i class="fa fa-box" style="color:var(--accent);margin-right:10px;"></i>My Orders</h1></div>
</div>
<div class="section"><div class="container">
<?php if ($orders): ?>
<div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;">
  <table class="cart-table">
    <thead><tr><th>Order #</th><th>Date</th><th>Items</th><th>Status</th><th>Payment</th><th>Total</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o):
      $statusColors=['pending'=>'#fef3c7|#92400e','processing'=>'#dbeafe|#1e40af','shipped'=>'#ede9fe|#5b21b6','delivered'=>'#d1fae5|#065f46','cancelled'=>'#fee2e2|#991b1b'];
      [$bg,$tc]=explode('|',$statusColors[$o['status']]??'#f3f4f6|#374151');
      $itemCount=$db->prepare("SELECT SUM(quantity) FROM order_items WHERE order_id=?");
      $itemCount->execute([$o['id']]);
      $ic=$itemCount->fetchColumn();
    ?>
    <tr>
      <td style="font-weight:700;"><?= sanitize($o['order_number']) ?></td>
      <td><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
      <td><?= $ic ?> item<?= $ic!=1?'s':'' ?></td>
      <td><span style="padding:4px 12px;border-radius:50px;font-size:.75rem;font-weight:700;background:<?=$bg?>;color:<?=$tc?>;"><?= ucfirst($o['status']) ?></span></td>
      <td style="font-size:.85rem;text-transform:capitalize;"><?= sanitize($o['payment_method']) ?></td>
      <td style="font-weight:700;"><?= formatPrice($o['total']) ?></td>
      <td><a href="order-detail.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline">View Details</a></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php else: ?>
<div class="empty-state"><div class="empty-icon">📦</div><h3>No orders yet</h3><p>Start shopping to see your orders here</p><a href="shop.php" class="btn btn-primary">Shop Now</a></div>
<?php endif; ?>
</div></div>
<?php require_once 'includes/footer.php'; ?>
