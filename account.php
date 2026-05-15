<?php
$pageTitle = 'My Account';
require_once 'includes/functions.php';
requireLogin();
$user = currentUser();
$db = getDB();

// Update profile
if ($_POST && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');
    $country = sanitize($_POST['country'] ?? '');
    if ($name) {
        $db->prepare("UPDATE users SET name=?, phone=?, address=?, city=?, country=? WHERE id=?")->execute([$name, $phone, $address, $city, $country, $user['id']]);
        $_SESSION['user_name'] = $name;
        setFlash('success', 'Profile updated successfully!');
        redirect(SITE_URL . '/account.php');
    }
}

// Change password
if ($_POST && isset($_POST['change_password'])) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!password_verify($current, $user['password'])) {
        setFlash('error', 'Current password is incorrect.');
    } elseif (strlen($new) < 6) {
        setFlash('error', 'New password must be at least 6 characters.');
    } elseif ($new !== $confirm) {
        setFlash('error', 'Passwords do not match.');
    } else {
        $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        setFlash('success', 'Password changed successfully!');
    }
    redirect(SITE_URL . '/account.php?tab=security');
}

// Recent orders
$orders = $db->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
$orders->execute([$user['id']]);
$orders = $orders->fetchAll();

// Wishlist items
$wishItems = $db->prepare("SELECT p.*, c.name as cat_name FROM wishlist w JOIN products p ON w.product_id=p.id LEFT JOIN categories c ON p.category_id=c.id WHERE w.user_id=? ORDER BY w.created_at DESC");
$wishItems->execute([$user['id']]);
$wishItems = $wishItems->fetchAll();

$tab = $_GET['tab'] ?? 'profile';
require_once 'includes/header.php';
?>

<div style="background:var(--surface-2);padding:24px 0;border-bottom:1px solid var(--border);">
  <div class="container">
    <div style="display:flex;align-items:center;gap:20px;">
      <div style="width:60px;height:60px;border-radius:50%;background:var(--accent);display:flex;align-items:center;justify-content:center;font-size:1.5rem;font-weight:700;color:#fff;">
        <?= strtoupper(substr($user['name'],0,1)) ?>
      </div>
      <div>
        <h1 style="font-family:var(--font-display);font-size:1.6rem;">Welcome, <?= sanitize($user['name']) ?></h1>
        <p style="color:var(--text-muted);font-size:.875rem;margin:0;"><?= sanitize($user['email']) ?> · Member since <?= date('M Y', strtotime($user['created_at'])) ?></p>
      </div>
    </div>
  </div>
</div>

<div class="section">
  <div class="container">
    <div style="display:grid;grid-template-columns:240px 1fr;gap:32px;align-items:start;">

      <!-- Sidebar -->
      <div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;position:sticky;top:100px;">
        <?php
        $tabs = [
          ['profile','fa-user','Profile'],
          ['orders','fa-box','My Orders'],
          ['wishlist','fa-heart','Wishlist'],
          ['security','fa-lock','Security'],
        ];
        foreach ($tabs as [$t,$icon,$label]):
        ?>
        <a href="account.php?tab=<?= $t ?>" style="display:flex;align-items:center;gap:12px;padding:16px 20px;border-bottom:1px solid var(--border);font-size:.875rem;font-weight:500;color:<?= $tab===$t?'var(--accent)':'var(--text)' ?>;background:<?= $tab===$t?'rgba(230,57,70,.05)':'#fff' ?>;transition:var(--transition);">
          <i class="fa <?= $icon ?>" style="width:18px;text-align:center;"></i> <?= $label ?>
          <?php if ($t==='orders' && count($orders)): ?><span class="badge badge-danger" style="margin-left:auto;font-size:.65rem;"><?= count($orders) ?></span><?php endif; ?>
          <?php if ($t==='wishlist' && count($wishItems)): ?><span class="badge badge-danger" style="margin-left:auto;font-size:.65rem;"><?= count($wishItems) ?></span><?php endif; ?>
        </a>
        <?php endforeach; ?>
        <a href="logout.php" style="display:flex;align-items:center;gap:12px;padding:16px 20px;font-size:.875rem;font-weight:500;color:#ef4444;transition:var(--transition);">
          <i class="fa fa-sign-out-alt" style="width:18px;text-align:center;"></i> Sign Out
        </a>
      </div>

      <!-- Content -->
      <div>

        <!-- Profile Tab -->
        <?php if ($tab === 'profile'): ?>
        <div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:32px;">
          <h2 style="font-family:var(--font-display);margin-bottom:24px;">Personal Information</h2>
          <form method="post">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
              <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Full Name</label>
                <input type="text" name="name" class="form-control" value="<?= sanitize($user['name']) ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label">Email (cannot change)</label>
                <input type="email" class="form-control" value="<?= sanitize($user['email']) ?>" disabled style="opacity:.6;">
              </div>
              <div class="form-group">
                <label class="form-label">Phone</label>
                <input type="tel" name="phone" class="form-control" value="<?= sanitize($user['phone'] ?? '') ?>">
              </div>
              <div class="form-group" style="grid-column:1/-1;">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="form-control" value="<?= sanitize($user['address'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">City</label>
                <input type="text" name="city" class="form-control" value="<?= sanitize($user['city'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Country</label>
                <select name="country" class="form-control">
                  <?php foreach (['Egypt','Saudi Arabia','UAE','Jordan','Kuwait','USA','UK','Other'] as $c): ?>
                    <option <?= ($user['country']??'')===$c?'selected':'' ?>><?= $c ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
          </form>
        </div>

        <!-- Orders Tab -->
        <?php elseif ($tab === 'orders'): ?>
        <div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;">
          <div style="padding:24px 28px;border-bottom:1px solid var(--border);">
            <h2 style="font-family:var(--font-display);">My Orders</h2>
          </div>
          <?php if ($orders): ?>
          <table class="cart-table" style="margin:0;">
            <thead>
              <tr>
                <th>Order #</th>
                <th>Date</th>
                <th>Status</th>
                <th>Total</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($orders as $o):
                $statusColors = ['pending'=>'#fef3c7|#92400e','processing'=>'#dbeafe|#1e40af','shipped'=>'#ede9fe|#5b21b6','delivered'=>'#d1fae5|#065f46','cancelled'=>'#fee2e2|#991b1b','refunded'=>'#f3f4f6|#374151'];
                [$bg,$tc] = explode('|', $statusColors[$o['status']] ?? '#f3f4f6|#374151');
              ?>
              <tr>
                <td style="font-weight:700;font-size:.85rem;"><?= sanitize($o['order_number']) ?></td>
                <td style="font-size:.85rem;"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                <td><span style="padding:4px 12px;border-radius:50px;font-size:.75rem;font-weight:700;background:<?= $bg ?>;color:<?= $tc ?>;"><?= ucfirst($o['status']) ?></span></td>
                <td style="font-weight:700;"><?= formatPrice($o['total']) ?></td>
                <td><a href="order-detail.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline">View</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div class="empty-state"><div class="empty-icon">📦</div><h3>No orders yet</h3><p>Your orders will appear here</p><a href="shop.php" class="btn btn-primary">Start Shopping</a></div>
          <?php endif; ?>
        </div>

        <!-- Wishlist Tab -->
        <?php elseif ($tab === 'wishlist'): ?>
        <div>
          <h2 style="font-family:var(--font-display);margin-bottom:24px;">My Wishlist</h2>
          <?php if ($wishItems): ?>
          <div class="product-grid">
            <?php foreach ($wishItems as $p):
              $isOnSale = $p['sale_price'] && $p['sale_price'] < $p['price'];
              $cp = $isOnSale ? $p['sale_price'] : $p['price'];
            ?>
            <div class="product-card" data-wishlist-item>
              <div class="product-card-image">
                <?php if($p['image']): ?><img src="<?= SITE_URL ?>/images/<?= sanitize($p['image']) ?>" alt="" loading="lazy"><?php else: ?><div class="product-placeholder">🛍️</div><?php endif; ?>
                <div class="product-actions" style="opacity:1;transform:none;">
                  <button class="product-action-btn wishlisted" data-action="wishlist" data-id="<?= $p['id'] ?>" data-removeonunwish="1"><i class="fa fa-heart"></i></button>
                </div>
              </div>
              <div class="product-card-body">
                <div class="product-category"><?= sanitize($p['cat_name']??'') ?></div>
                <a href="product.php?slug=<?= sanitize($p['slug']) ?>" class="product-name"><?= sanitize($p['name']) ?></a>
                <div class="product-price"><span class="price-current"><?= formatPrice($cp) ?></span><?php if($isOnSale): ?><span class="price-original"><?= formatPrice($p['price']) ?></span><?php endif; ?></div>
              </div>
              <div class="product-card-footer">
                <?php if($p['stock']>0): ?><button class="btn-add-cart" data-action="add-cart" data-id="<?= $p['id'] ?>"><i class="fa fa-shopping-bag"></i> Add to Cart</button><?php else: ?><button class="btn-add-cart" disabled>Out of Stock</button><?php endif; ?>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php else: ?>
          <div class="empty-state"><div class="empty-icon">♡</div><h3>Your wishlist is empty</h3><p>Save items you love</p><a href="shop.php" class="btn btn-primary">Browse Products</a></div>
          <?php endif; ?>
        </div>

        <!-- Security Tab -->
        <?php elseif ($tab === 'security'): ?>
        <div style="background:#fff;border:1.5px solid var(--border);border-radius:var(--radius-lg);padding:32px;max-width:480px;">
          <h2 style="font-family:var(--font-display);margin-bottom:24px;">Change Password</h2>
          <form method="post">
            <div class="form-group">
              <label class="form-label">Current Password</label>
              <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="form-group">
              <label class="form-label">New Password</label>
              <input type="password" name="new_password" class="form-control" required minlength="6">
            </div>
            <div class="form-group">
              <label class="form-label">Confirm New Password</label>
              <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" name="change_password" class="btn btn-primary">Update Password</button>
          </form>
        </div>
        <?php endif; ?>

      </div>
    </div>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>
