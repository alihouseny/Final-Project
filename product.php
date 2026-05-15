<?php
require_once 'includes/functions.php';
$db = getDB();

$slug = $_GET['slug'] ?? '';
if (!$slug) { header('Location: shop.php'); exit; }

$stmt = $db->prepare("SELECT p.*, c.name as cat_name, c.slug as cat_slug FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.slug = ? AND p.is_active = 1");
$stmt->execute([$slug]);
$product = $stmt->fetch();
if (!$product) { header('Location: shop.php'); exit; }

// Increment views
$db->prepare("UPDATE products SET views = views + 1 WHERE id = ?")->execute([$product['id']]);

// Reviews
$reviews = $db->prepare("SELECT r.*, u.name as user_name FROM reviews r LEFT JOIN users u ON r.user_id = u.id WHERE r.product_id = ? AND r.is_approved = 1 ORDER BY r.created_at DESC");
$reviews->execute([$product['id']]);
$reviews = $reviews->fetchAll();

// Related
$related = $db->prepare("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.category_id = ? AND p.id != ? AND p.is_active = 1 LIMIT 4");
$related->execute([$product['category_id'], $product['id']]);
$related = $related->fetchAll();

// Handle review submission
if ($_POST && isset($_POST['submit_review'])) {
    $rating = (int)$_POST['rating'];
    $title = sanitize($_POST['title'] ?? '');
    $body = sanitize($_POST['body'] ?? '');
    $name = isLoggedIn() ? currentUser()['name'] : sanitize($_POST['name'] ?? 'Anonymous');
    $email = isLoggedIn() ? currentUser()['email'] : sanitize($_POST['email'] ?? '');
    $userId = isLoggedIn() ? $_SESSION['user_id'] : null;
    if ($rating >= 1 && $rating <= 5 && $body) {
        $db->prepare("INSERT INTO reviews (product_id, user_id, name, email, rating, title, body) VALUES (?,?,?,?,?,?,?)")->execute([$product['id'], $userId, $name, $email, $rating, $title, $body]);
        setFlash('success', 'Review submitted! It will appear after approval.');
        header('Location: product.php?slug=' . $slug);
        exit;
    }
}

$isOnSale = $product['sale_price'] && $product['sale_price'] < $product['price'];
$currentPrice = $isOnSale ? $product['sale_price'] : $product['price'];
$discount = $isOnSale ? round((($product['price'] - $product['sale_price']) / $product['price']) * 100) : 0;
$isWished = in_array($product['id'], getWishlistIds());
$pageTitle = $product['name'];
$pageDesc = $product['short_description'];

require_once 'includes/header.php';
?>

<!-- Breadcrumb -->
<div style="background:var(--surface-2);padding:16px 0;border-bottom:1px solid var(--border);">
  <div class="container">
    <div class="breadcrumb">
      <a href="<?= SITE_URL ?>">Home</a>
      <span class="breadcrumb-sep">›</span>
      <a href="shop.php">Shop</a>
      <span class="breadcrumb-sep">›</span>
      <?php if ($product['cat_name']): ?>
        <a href="shop.php?category=<?= sanitize($product['cat_slug']) ?>"><?= sanitize($product['cat_name']) ?></a>
        <span class="breadcrumb-sep">›</span>
      <?php endif; ?>
      <span><?= sanitize($product['name']) ?></span>
    </div>
  </div>
</div>

<div class="section">
  <div class="container">
    <div class="product-detail">

      <!-- Gallery -->
      <div class="product-gallery">
        <div class="gallery-main" id="galleryMain">
          <?php if ($product['image']): ?>
            <img src="<?= SITE_URL ?>/uploads/products/<?= sanitize($product['image']) ?>" alt="<?= sanitize($product['name']) ?>">
          <?php else: ?>
            <div class="product-placeholder" style="height:320px;"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg><span>No Image</span></div>
          <?php endif; ?>
        </div>
        <div class="gallery-thumbs">
          <div class="gallery-thumb active">
            <?php if ($product['image']): ?>
              <img src="<?= SITE_URL ?>/uploads/products/<?= sanitize($product['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
            <?php else: ?>
              <div class="product-placeholder" style="height:60px;"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:24px;height:24px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></div>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Info -->
      <div class="product-info">
        <div class="product-category" style="font-size:.8rem;text-transform:uppercase;letter-spacing:.1em;color:var(--text-muted);margin-bottom:8px;"><?= sanitize($product['cat_name'] ?? '') ?></div>
        <h1><?= sanitize($product['name']) ?></h1>

        <div class="product-meta">
          <div class="product-rating" style="display:flex;align-items:center;gap:6px;">
            <div class="stars">
              <?php for ($i=1; $i<=5; $i++): ?>
                <span class="star <?= $i<=round($product['rating'])?'':'empty' ?>">★</span>
              <?php endfor; ?>
            </div>
            <span style="font-size:.875rem;color:var(--text-muted);"><?= number_format($product['rating'],1) ?> (<?= $product['review_count'] ?> reviews)</span>
          </div>
          <?php if ($product['sku']): ?>
            <span class="product-sku">SKU: <?= sanitize($product['sku']) ?></span>
          <?php endif; ?>
          <?php
          if ($product['stock'] > 10): echo '<span class="stock-badge in-stock">✓ In Stock</span>';
          elseif ($product['stock'] > 0): echo "<span class='stock-badge low-stock'>⚠ Only {$product['stock']} left</span>";
          else: echo '<span class="stock-badge no-stock">✕ Out of Stock</span>';
          endif;
          ?>
        </div>

        <!-- Price -->
        <div class="price-box">
          <div class="product-price" style="margin:0;">
            <span class="price-current"><?= formatPrice($currentPrice) ?></span>
            <?php if ($isOnSale): ?>
              <span class="price-original"><?= formatPrice($product['price']) ?></span>
              <span class="price-discount">Save <?= $discount ?>%</span>
            <?php endif; ?>
          </div>
        </div>

        <!-- Description -->
        <p class="product-description"><?= nl2br(sanitize($product['description'] ?? $product['short_description'] ?? '')) ?></p>

        <!-- Qty + CTA -->
        <?php if ($product['stock'] > 0): ?>
          <div class="qty-selector">
            <button class="qty-btn" onclick="changeQty(-1)">−</button>
            <input type="number" id="qtyInput" class="qty-input" value="1" min="1" max="<?= $product['stock'] ?>">
            <button class="qty-btn" onclick="changeQty(1)">+</button>
          </div>
          <div class="product-ctas">
            <button class="btn btn-primary btn-lg" data-action="add-cart" data-id="<?= $product['id'] ?>">
              <i class="fa fa-shopping-bag"></i> Add to Cart
            </button>
            <button class="btn btn-icon btn-lg btn-outline <?= $isWished?'wishlisted':'' ?>" data-action="wishlist" data-id="<?= $product['id'] ?>" style="border-radius:50%;<?= $isWished?'border-color:var(--accent);color:var(--accent);':'' ?>">
              <i class="fa fa-heart"></i>
            </button>
          </div>
          <a href="checkout.php" class="btn btn-dark btn-lg" style="width:100%;justify-content:center;">
            <i class="fa fa-bolt"></i> Buy Now
          </a>
        <?php else: ?>
          <div class="flash flash-error">This product is currently out of stock.</div>
        <?php endif; ?>

        <!-- Features -->
        <div class="product-features">
          <div class="feature-item">
            <div class="feature-icon"><i class="fa fa-truck"></i></div>
            <div class="feature-text">
              <strong>Free Shipping</strong>
              <span>On orders over $50</span>
            </div>
          </div>
          <div class="feature-item">
            <div class="feature-icon"><i class="fa fa-undo"></i></div>
            <div class="feature-text">
              <strong>30-Day Returns</strong>
              <span>Hassle-free return policy</span>
            </div>
          </div>
          <div class="feature-item">
            <div class="feature-icon"><i class="fa fa-shield-alt"></i></div>
            <div class="feature-text">
              <strong>2-Year Warranty</strong>
              <span>Full manufacturer warranty</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Tabs: Description / Reviews -->
    <div style="margin-top:64px;">
      <div class="tabs" data-tabs>
        <button class="tab-btn active" data-tab="tab-desc">Description</button>
        <button class="tab-btn" data-tab="tab-reviews">Reviews (<?= count($reviews) ?>)</button>
        <button class="tab-btn" data-tab="tab-write">Write a Review</button>
      </div>

      <div id="tab-desc" class="tab-panel active">
        <p style="line-height:1.9;color:var(--text-muted);max-width:720px;"><?= nl2br(sanitize($product['description'] ?? '')) ?></p>
        <?php if ($product['tags']): ?>
          <div style="margin-top:20px;">
            <strong style="font-size:.85rem;">Tags: </strong>
            <?php foreach (explode(',', $product['tags']) as $tag): ?>
              <a href="shop.php?q=<?= urlencode(trim($tag)) ?>" style="display:inline-block;padding:4px 12px;background:var(--surface-2);border-radius:50px;font-size:.8rem;margin:3px;border:1px solid var(--border);"><?= sanitize(trim($tag)) ?></a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div id="tab-reviews" class="tab-panel">
        <?php if ($reviews): ?>
          <?php foreach ($reviews as $r): ?>
          <div style="padding:24px 0;border-bottom:1px solid var(--border);">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px;">
              <div style="width:40px;height:40px;border-radius:50%;background:var(--surface-3);display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.9rem;color:var(--text-muted);">
                <?= strtoupper(substr($r['name'] ?? 'A', 0, 1)) ?>
              </div>
              <div>
                <strong style="font-size:.9rem;"><?= sanitize($r['name'] ?? 'Anonymous') ?></strong>
                <div class="stars" style="font-size:.8rem;">
                  <?php for ($i=1;$i<=5;$i++): ?><span class="star <?= $i<=$r['rating']?'':'empty' ?>">★</span><?php endfor; ?>
                </div>
              </div>
              <span style="margin-left:auto;font-size:.75rem;color:var(--text-muted);"><?= date('M d, Y', strtotime($r['created_at'])) ?></span>
            </div>
            <?php if ($r['title']): ?><strong style="font-size:.9rem;"><?= sanitize($r['title']) ?></strong><?php endif; ?>
            <p style="margin-top:6px;color:var(--text-muted);font-size:.9rem;"><?= sanitize($r['body']) ?></p>
          </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="empty-state" style="padding:40px;">
            <div class="empty-icon">💬</div>
            <h3>No reviews yet</h3>
            <p>Be the first to review this product!</p>
          </div>
        <?php endif; ?>
      </div>

      <div id="tab-write" class="tab-panel">
        <div style="max-width:560px;">
          <h3 style="margin-bottom:20px;">Write Your Review</h3>
          <form method="post">
            <?php if (!isLoggedIn()): ?>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
              <div class="form-group">
                <label class="form-label">Your Name</label>
                <input type="text" name="name" class="form-control" required>
              </div>
              <div class="form-group">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" required>
              </div>
            </div>
            <?php endif; ?>
            <div class="form-group">
              <label class="form-label">Rating</label>
              <div style="display:flex;gap:8px;font-size:1.5rem;cursor:pointer;" id="ratingPicker">
                <?php for ($i=1;$i<=5;$i++): ?>
                  <label style="cursor:pointer;"><input type="radio" name="rating" value="<?= $i ?>" required style="display:none;">⭐</label>
                <?php endfor; ?>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Review Title</label>
              <input type="text" name="title" class="form-control" placeholder="Summarize your experience">
            </div>
            <div class="form-group">
              <label class="form-label">Review</label>
              <textarea name="body" class="form-control" rows="5" placeholder="Tell others about this product…" required></textarea>
            </div>
            <button type="submit" name="submit_review" class="btn btn-primary">Submit Review</button>
          </form>
        </div>
      </div>
    </div>

    <!-- Related Products -->
    <?php if ($related): ?>
    <div style="margin-top:64px;">
      <div class="section-header" style="margin-bottom:32px;">
        <div class="section-tag">You May Also Like</div>
        <h2 class="font-display">Related Products</h2>
      </div>
      <div class="product-grid product-grid-4">
        <?php foreach ($related as $p):
          $isOnSale2 = $p['sale_price'] && $p['sale_price'] < $p['price'];
          $cp = $isOnSale2 ? $p['sale_price'] : $p['price'];
          $d2 = $isOnSale2 ? round((($p['price']-$p['sale_price'])/$p['price'])*100) : 0;
          $iw = in_array($p['id'], getWishlistIds());
        ?>
        <div class="product-card">
          <div class="product-card-image">
            <?php if($p['image']): ?><img src="<?= SITE_URL ?>/uploads/products/<?= sanitize($p['image']) ?>" alt="<?= sanitize($p['name']) ?>" loading="lazy"><?php else: ?><div class="product-placeholder"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg><span>No Image</span></div><?php endif; ?>
            <div class="product-badges"><?php if($isOnSale2): ?><span class="product-badge badge-sale">-<?= $d2 ?>%</span><?php endif; ?></div>
            <div class="product-actions">
              <button class="product-action-btn <?= $iw?'wishlisted':'' ?>" data-action="wishlist" data-id="<?= $p['id'] ?>"><i class="fa fa-heart"></i></button>
            </div>
          </div>
          <div class="product-card-body">
            <a href="product.php?slug=<?= sanitize($p['slug']) ?>" class="product-name"><?= sanitize($p['name']) ?></a>
            <div class="product-price"><span class="price-current"><?= formatPrice($cp) ?></span><?php if($isOnSale2): ?><span class="price-original"><?= formatPrice($p['price']) ?></span><?php endif; ?></div>
          </div>
          <div class="product-card-footer">
            <?php if($p['stock']>0): ?><button class="btn-add-cart" data-action="add-cart" data-id="<?= $p['id'] ?>"><i class="fa fa-shopping-bag"></i> Add to Cart</button><?php else: ?><button class="btn-add-cart" disabled>Out of Stock</button><?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="product-gallery">
  <div class="gallery-thumbs">
    <img class="gallery-thumb active"
         src="images/product1.jpg"
         data-full="images/product1.jpg">
    <img class="gallery-thumb"
         src="images/product2.jpg"
         data-full="images/product2.jpg">
  </div>

  <div class="gallery-main-wrap">
    <img id="galleryMain" src="images/hero.jpg" alt="Product">
    <button class="gallery-zoom-btn" id="galleryZoom">🔍</button>
  </div>
</div>

<?php require_once 'includes/footer.php'; ?>