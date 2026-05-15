<?php
$pageTitle = 'Wishlist';
require_once 'includes/functions.php';
requireLogin();
$db = getDB();
$items = $db->prepare("SELECT p.*, c.name as cat_name FROM wishlist w JOIN products p ON w.product_id=p.id LEFT JOIN categories c ON p.category_id=c.id WHERE w.user_id=? ORDER BY w.created_at DESC");
$items->execute([$_SESSION['user_id']]);
$items = $items->fetchAll();
require_once 'includes/header.php';
?>
<div style="background:var(--surface-2);padding:24px 0;border-bottom:1px solid var(--border);">
  <div class="container">
    <h1 style="font-family:var(--font-display);font-size:1.8rem;"><i class="fa fa-heart" style="color:var(--accent);margin-right:10px;"></i>My Wishlist
      <?php if ($items): ?><span style="font-size:1rem;font-weight:400;color:var(--text-muted);margin-left:10px;">(<?= count($items) ?> items)</span><?php endif; ?>
    </h1>
  </div>
</div>
<div class="section"><div class="container">
<?php if ($items): ?>
<div class="product-grid">
  <?php foreach ($items as $p):
    $isOnSale = $p['sale_price'] && $p['sale_price'] < $p['price'];
    $cp = $isOnSale ? $p['sale_price'] : $p['price'];
    $d = $isOnSale ? round((($p['price']-$p['sale_price'])/$p['price'])*100) : 0;
  ?>
  <div class="product-card" data-wishlist-item>
    <div class="product-card-image">
      <?php if($p['image']): ?><img src="<?= SITE_URL ?>/uploads/products/<?= sanitize($p['image']) ?>" alt="" loading="lazy"><?php else: ?><div class="product-placeholder">🛍️</div><?php endif; ?>
      <div class="product-badges"><?php if($isOnSale): ?><span class="product-badge badge-sale">-<?=$d?>%</span><?php endif; ?></div>
      <div class="product-actions" style="opacity:1;transform:none;">
        <button class="product-action-btn wishlisted" data-action="wishlist" data-id="<?=$p['id']?>" data-removeonunwish="1" title="Remove from wishlist"><i class="fa fa-heart"></i></button>
        <a href="product.php?slug=<?= sanitize($p['slug']) ?>" class="product-action-btn"><i class="fa fa-eye"></i></a>
      </div>
    </div>
    <div class="product-card-body">
      <div class="product-category"><?= sanitize($p['cat_name']??'') ?></div>
      <a href="product.php?slug=<?= sanitize($p['slug']) ?>" class="product-name"><?= sanitize($p['name']) ?></a>
      <div class="product-price">
        <span class="price-current"><?= formatPrice($cp) ?></span>
        <?php if($isOnSale): ?><span class="price-original"><?= formatPrice($p['price']) ?></span><span class="price-discount">-<?=$d?>%</span><?php endif; ?>
      </div>
    </div>
    <div class="product-card-footer">
      <?php if($p['stock']>0): ?>
        <button class="btn-add-cart" data-action="add-cart" data-id="<?=$p['id']?>"><i class="fa fa-shopping-bag"></i> Add to Cart</button>
      <?php else: ?>
        <button class="btn-add-cart" disabled>Out of Stock</button>
      <?php endif; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="empty-state">
  <div class="empty-icon">♡</div>
  <h3>Your wishlist is empty</h3>
  <p>Click the heart icon on any product to save it here</p>
  <a href="shop.php" class="btn btn-primary">Discover Products</a>
</div>
<?php endif; ?>
</div></div>
<?php require_once 'includes/footer.php'; ?>
