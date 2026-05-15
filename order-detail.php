<?php
require_once 'includes/functions.php';
requireLogin();
$db = getDB();
$id = (int)($_GET['id'] ?? 0);
$order = $db->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");
$order->execute([$id, $_SESSION['user_id']]);
$order = $order->fetch();
if (!$order) { setFlash('error','Order not found.'); redirect(SITE_URL.'/orders.php'); }
$items = $db->prepare("SELECT * FROM order_items WHERE order_id=?");
$items->execute([$order['id']]);
$items = $items->fetchAll();
$pageTitle = 'Order ' . $order['order_number'];
require_once 'includes/header.php';
$statusColors=['pending'=>'#fef3c7|#92400e','processing'=>'#dbeafe|#1e40af','shipped'=>'#ede9fe|#5b21b6','delivered'=>'#d1fae5|#065f46','cancelled'=>'#fee2e2|#991b1b'];
[$bg,$tc]=explode('|',$statusColors[$order['status']]??'#f3f4f6|#374151');
$steps=['pending','processing','shipped','delivered'];
$currentStep=array_search($order['status'],$steps);
?>
<div style="background:var(--surface-2);padding:24px 0;border-bottom:1px solid var(--border);">
  <div class="container">
    <div class="breadcrumb"><a href="<?=SITE_URL?>">Home</a><span class="breadcrumb-sep">›</span><a href="orders.php">Orders</a><span class="breadcrumb-sep">›</span><span><?= sanitize($order['order_number']) ?></span></div>
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-top:12px;">
      <h1 style="font-family:var(--font-display);font-size:1.5rem;"><?= sanitize($order['order_number']) ?></h1>
      <span style="padding:6px 16px;border-radius:50px;font-size:.8rem;font-weight:700;background:<?=$bg?>;color:<?=$tc?>;"><?= ucfirst($order['status']) ?></span>
    </div>
  </div>
</div>
<div class="section"><div class="container">

  <!-- Progress -->
  <?php if (!in_array($order['status'],['cancelled','refunded'])): ?>
  <div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:32px;margin-bottom:32px;">
    <h3 style="margin-bottom:24px;">Order Progress</h3>
    <div style="display:flex;position:relative;">
      <div style="position:absolute;top:16px;left:16px;right:16px;height:3px;background:var(--border);z-index:0;"></div>
      <div style="position:absolute;top:16px;left:16px;height:3px;background:var(--accent);z-index:1;width:<?= $currentStep===false?0:($currentStep/3)*100 ?>%;transition:width .5s;"></div>
      <?php foreach ($steps as $i=>$step): $done=$currentStep!==false&&$i<=$currentStep; ?>
      <div style="flex:1;text-align:center;position:relative;z-index:2;">
        <div style="width:36px;height:36px;border-radius:50%;border:3px solid <?=$done?'var(--accent)':'var(--border)'?>;background:<?=$done?'var(--accent)':'#fff'?>;color:<?=$done?'#fff':'var(--text-muted)'?>;display:flex;align-items:center;justify-content:center;margin:0 auto 8px;font-size:.85rem;font-weight:700;">
          <?= $done?'✓':($i+1) ?>
        </div>
        <div style="font-size:.75rem;font-weight:600;color:<?=$done?'var(--accent)':'var(--text-muted)'?>;"><?= ucfirst($step) ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <div style="display:grid;grid-template-columns:1fr 360px;gap:24px;">
    <!-- Items -->
    <div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;">
      <div style="padding:20px 24px;border-bottom:1px solid var(--border);"><h3>Order Items</h3></div>
      <table class="cart-table">
        <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach ($items as $item): ?>
        <tr>
          <td style="font-weight:600;font-size:.9rem;"><?= sanitize($item['product_name']) ?></td>
          <td><?= formatPrice($item['price']) ?></td>
          <td><?= $item['quantity'] ?></td>
          <td style="font-weight:700;"><?= formatPrice($item['total']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Summary -->
    <div style="display:flex;flex-direction:column;gap:16px;">
      <div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:24px;">
        <h3 style="margin-bottom:16px;">Order Summary</h3>
        <div class="summary-row"><span>Subtotal</span><span><?= formatPrice($order['subtotal']) ?></span></div>
        <?php if($order['discount']>0): ?><div class="summary-row" style="color:#16a34a;"><span>Discount</span><span>−<?= formatPrice($order['discount']) ?></span></div><?php endif; ?>
        <div class="summary-row"><span>Shipping</span><span><?= $order['shipping_cost']>0?formatPrice($order['shipping_cost']):'<span style="color:#16a34a;">Free</span>' ?></span></div>
        <div class="summary-row"><span>Tax</span><span><?= formatPrice($order['tax']) ?></span></div>
        <div class="summary-row total"><span>Total</span><span style="color:var(--accent);"><?= formatPrice($order['total']) ?></span></div>
      </div>

      <div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:24px;">
        <h3 style="margin-bottom:16px;">Shipping Address</h3>
        <p style="font-size:.875rem;line-height:1.8;color:var(--text-muted);">
          <strong style="color:var(--text);"><?= sanitize($order['shipping_name']) ?></strong><br>
          <?= sanitize($order['shipping_address']) ?><br>
          <?= sanitize($order['shipping_city']) ?>, <?= sanitize($order['shipping_country']) ?><br>
          <?php if($order['shipping_phone']): ?><i class="fa fa-phone"></i> <?= sanitize($order['shipping_phone']) ?><?php endif; ?>
        </p>
      </div>

      <div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:24px;">
        <h3 style="margin-bottom:12px;">Payment</h3>
        <p style="font-size:.875rem;color:var(--text-muted);text-transform:capitalize;"><?= sanitize($order['payment_method']) ?></p>
        <span style="padding:4px 12px;border-radius:50px;font-size:.75rem;font-weight:700;background:<?= $order['payment_status']==='paid'?'#d1fae5':'#fef3c7' ?>;color:<?= $order['payment_status']==='paid'?'#065f46':'#92400e' ?>;">
          <?= ucfirst($order['payment_status']) ?>
        </span>
      </div>

      <a href="orders.php" class="btn btn-outline" style="justify-content:center;"><i class="fa fa-arrow-left"></i> Back to Orders</a>
    </div>
  </div>
</div></div>
<?php require_once 'includes/footer.php'; ?>
