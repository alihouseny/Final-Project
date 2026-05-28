<?php
$pageTitle = 'Checkout';
require_once 'includes/header.php';

$cart = getCart();
if (!$cart) { setFlash('error', 'Your cart is empty.'); redirect(SITE_URL . '/cart.php'); }

$subtotal = cartTotal();
$couponCode = $_SESSION['coupon_code'] ?? null;
$coupon = $couponCode ? applyCoupon($couponCode, $subtotal) : null;
$discountAmt = discountAmount($coupon, $subtotal);
$tax = ($subtotal - $discountAmt) * TAX_RATE;
$shipping = $subtotal >= 50 ? 0 : 5.99;
$total = $subtotal - $discountAmt + $tax + $shipping;

$user = currentUser();

// Place order
if ($_POST && isset($_POST['place_order'])) {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $country = sanitize($_POST['country'] ?? '');
    $payment = $_POST['payment_method'] ?? 'cash';
    $notes = sanitize($_POST['notes'] ?? '');

    if ($name && $email && $address && $city) {
        $db = getDB();
        $orderNum = generateOrderNumber();
        $db->prepare("INSERT INTO orders (order_number, user_id, guest_email, payment_method, subtotal, tax, shipping_cost, discount, total, shipping_name, shipping_email, shipping_phone, shipping_address, shipping_city, shipping_country, notes, coupon_code) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([
            $orderNum, isLoggedIn() ? $_SESSION['user_id'] : null, $email, $payment, $subtotal, $tax, $shipping, $discountAmt, $total, $name, $email, $phone, $address, $city, $country, $notes, $couponCode
        ]);
        $orderId = $db->lastInsertId();
        
        // WhatsApp Notification via wa.me link stored in session
$_SESSION['wa_notify'] = [
    'order_number' => $orderNumber,
    'total'        => $total,
    'name'         => $_POST['shipping_name'] ?? 'Customer',
    'items'        => cartCount(),
];
        foreach ($cart as $item) {
            $db->prepare("INSERT INTO order_items (order_id, product_id, product_name, quantity, price, total) VALUES (?,?,?,?,?,?)")->execute([$orderId, $item['id'], $item['name'], $item['qty'], $item['price'], $item['price']*$item['qty']]);
            $db->prepare("UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?")->execute([$item['qty'], $item['id'], $item['qty']]);
        }
        if ($coupon) $db->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?")->execute([$coupon['code']]);
        clearCart();
        unset($_SESSION['coupon_code']);
        setFlash('success', "Order placed! Your order number is <strong>$orderNum</strong>.");
        redirect(SITE_URL . '/orders.php');
    }
}
?>

<div style="background:var(--surface-2);padding:24px 0;border-bottom:1px solid var(--border);">
  <div class="container">
    <h1 style="font-family:var(--font-display);font-size:1.8rem;"><i class="fa fa-credit-card" style="color:var(--accent);margin-right:10px;"></i> Checkout</h1>
  </div>
</div>

<div class="section">
  <div class="container">
    <form method="post">
      <div class="checkout-layout">
        <!-- Left: Shipping -->
        <div>
          <h3 style="font-family:var(--font-display);margin-bottom:24px;">Shipping Information</h3>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
            <div class="form-group" style="grid-column:1/-1;">
              <label class="form-label">Full Name *</label>
              <input type="text" name="name" class="form-control" required value="<?= sanitize($user['name'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Email *</label>
              <input type="email" name="email" class="form-control" required value="<?= sanitize($user['email'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Phone</label>
              <input type="tel" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? '') ?>">
            </div>
            <div class="form-group" style="grid-column:1/-1;">
              <label class="form-label">Address *</label>
              <input type="text" name="address" class="form-control" required value="<?= sanitize($user['address'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">City *</label>
              <input type="text" name="city" class="form-control" required value="<?= sanitize($user['city'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Country</label>
              <select name="country" class="form-control">
                <option value="Egypt" <?= ($user['country']??'Egypt')==='Egypt'?'selected':'' ?>>Egypt</option>
                <option value="Saudi Arabia">Saudi Arabia</option>
                <option value="UAE">UAE</option>
                <option value="Jordan">Jordan</option>
                <option value="Kuwait">Kuwait</option>
                <option value="USA">USA</option>
                <option value="UK">UK</option>
                <option value="Other">Other</option>
              </select>
            </div>
          </div>

          <h3 style="font-family:var(--font-display);margin:32px 0 20px;">Payment Method</h3>
          <div style="display:flex;flex-direction:column;gap:12px;">
            <?php
            $methods = [['cash','💵','Cash on Delivery','Pay when your order arrives'],['card','💳','Credit / Debit Card','Visa, Mastercard accepted'],['wallet','📱','Digital Wallet','Pay with PayPal or similar']];
            foreach ($methods as [$val,$icon,$label,$sub]):
            ?>
            <label style="display:flex;align-items:center;gap:16px;padding:16px;border:1.5px solid var(--border);border-radius:var(--radius);cursor:pointer;transition:var(--transition);" onmouseover="this.style.borderColor='var(--accent)'" onmouseout="if(!this.querySelector('input').checked)this.style.borderColor='var(--border)'">
              <input type="radio" name="payment_method" value="<?= $val ?>" <?= $val==='cash'?'checked':'' ?> style="accent-color:var(--accent);">
              <span style="font-size:1.4rem;"><?= $icon ?></span>
              <div>
                <strong style="font-size:.9rem;"><?= $label ?></strong>
                <p style="font-size:.8rem;color:var(--text-muted);margin:0;"><?= $sub ?></p>
              </div>
            </label>
            <?php endforeach; ?>
          </div>

          <div class="form-group" style="margin-top:20px;">
            <label class="form-label">Order Notes (optional)</label>
            <textarea name="notes" class="form-control" rows="3" placeholder="Special instructions for delivery…"></textarea>
          </div>
        </div>

        <!-- Right: Order Summary -->
        <div class="order-summary">
          <h3>Your Order</h3>
          <?php foreach ($cart as $item): ?>
          <div style="display:flex;align-items:center;gap:12px;padding:12px 0;border-bottom:1px solid var(--border);">
            <div style="width:48px;height:48px;background:var(--surface-3);border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:1.2rem;overflow:hidden;">
              <?php if ($item['image']): ?>
                <img src="<?= SITE_URL ?>/uploads/products/<?= sanitize($item['image']) ?>" style="width:100%;height:100%;object-fit:cover;">
              <?php else: ?>
                🛍️
              <?php endif; ?>
            </div>
            <div style="flex:1;">
              <div style="font-size:.85rem;font-weight:600;"><?= sanitize($item['name']) ?></div>
              <div style="font-size:.75rem;color:var(--text-muted);">Qty: <?= $item['qty'] ?></div>
            </div>
            <div style="font-weight:600;font-size:.9rem;"><?= formatPrice($item['price'] * $item['qty']) ?></div>
          </div>
          <?php endforeach; ?>

          <div class="summary-row"><span>Subtotal</span><span><?= formatPrice($subtotal) ?></span></div>
          <?php if ($discountAmt > 0): ?><div class="summary-row" style="color:#16a34a;"><span>Discount</span><span>−<?= formatPrice($discountAmt) ?></span></div><?php endif; ?>
          <div class="summary-row"><span>Shipping</span><span><?= $shipping===0?'<span style="color:#16a34a;">Free</span>':formatPrice($shipping) ?></span></div>
          <div class="summary-row"><span>Tax</span><span><?= formatPrice($tax) ?></span></div>
          <div class="summary-row total"><span>Total</span><span style="color:var(--accent);font-size:1.3rem;"><?= formatPrice($total) ?></span></div>

          <button type="submit" name="place_order" class="btn btn-primary btn-lg" style="width:100%;justify-content:center;margin-top:20px;">
            <i class="fa fa-lock"></i> Place Order
          </button>
          <p style="text-align:center;font-size:.75rem;color:var(--text-muted);margin-top:12px;">
            By placing your order you agree to our <a href="#" style="color:var(--accent);">Terms & Conditions</a>
          </p>
        </div>
      </div>
    </form>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
