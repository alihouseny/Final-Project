<?php
// This file is included by productCard() in functions.php
// Variables available: $p, $wishIds, $isOnSale, $currentPrice, $discount, $isWished
?>
<div class="product-card <?= $p['stock'] == 0 ? 'out-of-stock' : '' ?>">
  <div class="product-card-image">
    <?php if (!empty($p['image'])): ?>
      <img src="<?= SITE_URL ?>/images/<?= htmlspecialchars($p['image'],ENT_QUOTES,'UTF-8') ?>"
           alt="<?= htmlspecialchars($p['name'],ENT_QUOTES,'UTF-8') ?>" loading="lazy">
    <?php else: ?>
      <div class="product-placeholder">🛍️</div>
    <?php endif; ?>

    <div class="product-badges">
      <?php if ($isOnSale): ?>
        <span class="product-badge badge-sale">-<?= $discount ?>%</span>
      <?php endif; ?>
      <?php if (!empty($p['is_featured'])): ?>
        <span class="product-badge badge-featured">Featured</span>
      <?php endif; ?>
      <?php if ($p['stock'] == 0): ?>
        <span class="product-badge" style="background:#6b7280;color:#fff;">Sold Out</span>
      <?php endif; ?>
    </div>

    <div class="product-actions">
      <button class="product-action-btn <?= $isWished ? 'wishlisted' : '' ?>"
              data-action="wishlist" data-id="<?= (int)$p['id'] ?>" title="Wishlist">
        <i class="fa fa-heart"></i>
      </button>
      <a href="<?= SITE_URL ?>/product.php?slug=<?= htmlspecialchars($p['slug'],ENT_QUOTES,'UTF-8') ?>"
         class="product-action-btn" title="View Product">
        <i class="fa fa-eye"></i>
      </a>
    </div>
  </div>

  <div class="product-card-body">
    <?php if (!empty($p['cat_name'])): ?>
      <div class="product-category"><?= htmlspecialchars($p['cat_name'],ENT_QUOTES,'UTF-8') ?></div>
    <?php endif; ?>
    <a href="<?= SITE_URL ?>/product.php?slug=<?= htmlspecialchars($p['slug'],ENT_QUOTES,'UTF-8') ?>" class="product-name">
      <?= htmlspecialchars($p['name'],ENT_QUOTES,'UTF-8') ?>
    </a>
    <div class="product-rating">
      <div class="stars"><?= renderStars($p['rating'] ?? 0) ?></div>
      <span class="rating-count">(<?= (int)($p['review_count'] ?? 0) ?>)</span>
    </div>
    <div class="product-price">
      <span class="price-current"><?= formatPrice($currentPrice) ?></span>
      <?php if ($isOnSale): ?>
        <span class="price-original"><?= formatPrice($p['price']) ?></span>
        <span class="price-discount">Save <?= $discount ?>%</span>
      <?php endif; ?>
    </div>
  </div>

  <div class="product-card-footer">
    <?php if ($p['stock'] > 0): ?>
      <button class="btn-add-cart" data-action="add-cart" data-id="<?= (int)$p['id'] ?>">
        <i class="fa fa-shopping-bag"></i> Add to Cart
      </button>
    <?php else: ?>
      <button class="btn-add-cart" disabled>Out of Stock</button>
    <?php endif; ?>
  </div>
</div>
