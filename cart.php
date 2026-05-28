<?php
$pageTitle = 'Shopping Cart';
require_once 'includes/header.php';

$cart = getCart();
$subtotal = cartTotal();
$couponCode = $_SESSION['coupon_code'] ?? null;
$coupon = $couponCode ? applyCoupon($couponCode, $subtotal) : null;
$discountAmt = discountAmount($coupon, $subtotal);
$tax = ($subtotal - $discountAmt) * TAX_RATE;
$shipping = $subtotal >= 50 ? 0 : 5.99;
$total = $subtotal - $discountAmt + $tax + $shipping;
?>

<div style="background:var(--surface-2);padding:24px 0;border-bottom:1px solid var(--border);">
  <div class="container">
    <h1 style="font-family:var(--font-display);font-size:1.8rem;"><i class="fa fa-shopping-bag" style="color:var(--accent);margin-right:10px;"></i> Shopping Cart
      <?php if (cartCount() > 0): ?><span style="font-size:1rem;font-weight:400;color:var(--text-muted);margin-left:10px;">(<?= cartCount() ?> items)</span><?php endif; ?>
    </h1>
  </div>
</div>

<div class="section">
  <div class="container">
    <?php if ($cart): ?>
    <div class="cart-layout">
      <!-- Cart Items -->
      <div>
        <table class="cart-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Price</th>
              <th>Quantity</th>
              <th>Total</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($cart as $id => $item): ?>
            <tr>
              <td>
                <div class="cart-product">
                  <div class="cart-product-img">
                    <?php if ($item['image']): ?>
                      <img src="<?= SITE_URL ?>/uploads/products/<?= sanitize($item['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                      🛍️
                    <?php endif; ?>
                  </div>
                  <div>
                    <div class="cart-product-name"><?= sanitize($item['name']) ?></div>
                    <div style="font-size:.75rem;color:var(--text-muted);margin-top:4px;">In Stock: <?= $item['stock'] ?></div>
                  </div>
                </div>
              </td>
              <td><?= formatPrice($item['price']) ?></td>
              <td>
                <div style="display:flex;align-items:center;gap:8px;border:1.5px solid var(--border);border-radius:50px;width:fit-content;overflow:hidden;">
                  <button class="qty-btn" style="width:36px;height:36px;border:none;background:var(--surface-2);cursor:pointer;" data-action="cart-qty" data-id="<?= $id ?>" data-dir="down">−</button>
                  <span class="cart-qty-val" data-qty-id="<?= $id ?>" style="font-weight:600;min-width:24px;text-align:center;"><?= $item['qty'] ?></span>
                  <button class="qty-btn" style="width:36px;height:36px;border:none;background:var(--surface-2);cursor:pointer;" data-action="cart-qty" data-id="<?= $id ?>" data-dir="up">+</button>
                </div>
              </td>
              <td style="font-weight:700;"><?= formatPrice($item['price'] * $item['qty']) ?></td>
              <td>
                <button class="cart-remove" data-action="remove-cart" data-id="<?= $id ?>" title="Remove"><i class="fa fa-times"></i></button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <div style="display:flex;justify-content:space-between;margin-top:24px;flex-wrap:wrap;gap:12px;">
          <a href="shop.php" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Continue Shopping</a>
        </div>
      </div>

      <!-- Order Summary -->
      <div class="order-summary">
        <h3>Order Summary</h3>

        <!-- Coupon -->
        <form id="couponForm" class="coupon-form">
          <input type="text" class="form-control form-control-sm" placeholder="Coupon code" value="<?= sanitize($couponCode ?? '') ?>">
          <button type="submit" class="btn btn-outline btn-sm">Apply</button>
        </form>
        <?php if ($coupon): ?>
          <div style="font-size:.8rem;color:#16a34a;margin-top:4px;">✓ Coupon "<?= sanitize($coupon['code']) ?>" applied!</div>
        <?php endif; ?>

        <div class="summary-row"><span>Subtotal</span><span><?= formatPrice($subtotal) ?></span></div>
        <?php if ($discountAmt > 0): ?>
          <div class="summary-row" style="color:#16a34a;"><span>Discount</span><span>−<?= formatPrice($discountAmt) ?></span></div>
        <?php endif; ?>
        <div class="summary-row">
          <span>Shipping</span>
          <span><?= $shipping === 0 ? '<span style="color:#16a34a;">Free</span>' : formatPrice($shipping) ?></span>
        </div>
        <div class="summary-row"><span>Tax (<?= TAX_RATE*100 ?>%)</span><span><?= formatPrice($tax) ?></span></div>
        <div class="summary-row total"><span>Total</span><span style="color:var(--accent);font-size:1.2rem;"><?= formatPrice($total) ?></span></div>

        <?php if ($subtotal < 50): ?>
          <div style="background:#fef3c7;color:#92400e;padding:12px;border-radius:8px;font-size:.8rem;margin:12px 0;">
            Add <?= formatPrice(50 - $subtotal) ?> more for free shipping!
          </div>
        <?php endif; ?>

        <a href="checkout.php" class="btn btn-primary btn-lg" style="width:100%;justify-content:center;margin-top:16px;">
          Proceed to Checkout <i class="fa fa-arrow-right"></i>
        </a>

        <div style="display:flex;align-items:center;gap:8px;justify-content:center;margin-top:16px;font-size:.75rem;color:var(--text-muted);">
          <i class="fa fa-lock"></i> Secure checkout
        </div>
      </div>
    </div>

    <?php else: ?>
    <div class="empty-state">
      <div class="empty-icon">🛒</div>
      <h3>Your cart is empty</h3>
      <p>Looks like you haven't added anything yet</p>
      <a href="shop.php" class="btn btn-primary btn-lg">Start Shopping</a>
    </div>
    <?php endif; ?>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
