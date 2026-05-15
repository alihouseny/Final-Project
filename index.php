<?php
$pageTitle = 'Home';
require_once 'includes/header.php';

$db = getDB();
$featured    = $db->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_featured=1 AND p.is_active=1 ORDER BY p.created_at DESC LIMIT 8")->fetchAll();
$newArrivals = $db->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_active=1 ORDER BY p.created_at DESC LIMIT 4")->fetchAll();
$onSale      = $db->query("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.sale_price IS NOT NULL AND p.is_active=1 LIMIT 4")->fetchAll();
?>

<!-- Hero -->
<!-- Hero -->

<section class="hero" style="
  position:relative;
  min-height: 80vh; /* يغطي 80% من طول الشاشة */
  display:flex;
  align-items:center;
  justify-content:center;
  overflow:hidden;
  background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('<?= SITE_URL ?>/images/hero.jpg') no-repeat;
  background-size: cover;      /* أهم خاصية لجعل الصورة تغطي المساحة بالكامل */
  background-position: center; /* لتوسيط الصورة */
  background-attachment: fixed; /* اختياري: يعطي تأثير بارالاكس جميل */
">
  <div class="container" style="position:relative; z-index:2; text-align:center; color:white;">
    <h1 style="font-size: 3.5rem; font-weight: 800; margin-bottom: 20px;">Welcome to Our Store</h1>
    <p style="font-size: 1.2rem; margin-bottom: 30px;">Discover the best deals on your favorite products</p>
    <a href="shop.php" class="btn btn-primary btn-lg">Shop Now</a>
  </div>
</section>
<!-- Category Strip -->
<section class="section-sm category-strip">
  <div class="container">
    <div class="category-grid">
      <div class="cat-card" data-cat="">
        <div class="cat-icon">🏪</div>
        <h4>All</h4>
      </div>
      <?php
      $catIcons = ['electronics'=>'⚡','fashion'=>'👗','home-garden'=>'🏡','sports'=>'🏃','books'=>'📚','beauty'=>'💄'];
      foreach ($categories as $cat): ?>
      <div class="cat-card" data-cat="<?= sanitize($cat['slug']) ?>">
        <div class="cat-icon"><?= $catIcons[$cat['slug']] ?? '🛒' ?></div>
        <h4><?= sanitize($cat['name']) ?></h4>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Featured -->
<?php if ($featured): ?>
<section class="section">
  <div class="container">
    <div class="section-header text-center">
      <div class="section-tag">Handpicked</div>
      <h2 class="font-display">Featured Products</h2>
    </div>
    <div class="product-grid">
      <?php foreach ($featured as $p): echo productCard($p, $wishIds); endforeach; ?>
    </div>
    <div style="text-align:center;margin-top:40px;">
      <a href="<?= SITE_URL ?>/shop.php?featured=1" class="btn btn-outline btn-lg">View All Featured <i class="fa fa-arrow-right"></i></a>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Promo -->
<section style="background:linear-gradient(135deg,#f4a261,#e63946);padding:60px 0;color:#fff;text-align:center;">
  <div class="container">
    <div class="section-tag" style="color:rgba(255,255,255,.8);">Limited Time</div>
    <h2 class="font-display" style="color:#fff;margin-bottom:12px;">Up to 40% Off Sale Items</h2>
    <p style="color:rgba(255,255,255,.85);margin-bottom:28px;">Use code <strong>WELCOME10</strong> for extra 10% off</p>
    <a href="<?= SITE_URL ?>/shop.php?sale=1" class="btn btn-lg" style="background:#fff;color:#e63946;">Shop the Sale</a>
  </div>
</section>

<!-- New Arrivals -->
<?php if ($newArrivals): ?>
<section class="section" style="background:var(--surface-2);">
  <div class="container">
    <div class="section-header" style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:32px;">
      <div>
        <div class="section-tag">Just In</div>
        <h2 class="font-display">New Arrivals</h2>
      </div>
      <a href="<?= SITE_URL ?>/shop.php" class="btn btn-outline">View All <i class="fa fa-arrow-right"></i></a>
    </div>
    <div class="product-grid product-grid-4">
      <?php foreach ($newArrivals as $p): echo productCard($p, $wishIds); endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- On Sale -->
<?php if ($onSale): ?>
<section class="section">
  <div class="container">
    <div class="section-header" style="display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:32px;">
      <div>
        <div class="section-tag" style="color:var(--accent);">🔥 Hot Deals</div>
        <h2 class="font-display">On Sale Now</h2>
      </div>
      <a href="<?= SITE_URL ?>/shop.php?sale=1" class="btn btn-outline">All Deals <i class="fa fa-arrow-right"></i></a>
    </div>
    <div class="product-grid product-grid-4">
      <?php foreach ($onSale as $p): echo productCard($p, $wishIds); endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Trust Badges -->
<section class="section-sm" style="background:var(--surface-2);">
  <div class="container">
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:24px;">
      <?php foreach ([['🚚','Free Shipping','On orders over $50'],['🔄','Easy Returns','30-day return policy'],['🔒','Secure Payment','SSL encrypted'],['💬','24/7 Support','Always here to help']] as $b): ?>
      <div style="display:flex;align-items:center;gap:16px;padding:20px;background:#fff;border-radius:var(--radius);border:1.5px solid var(--border);">
        <span style="font-size:2rem;"><?= $b[0] ?></span>
        <div>
          <strong style="font-size:.9rem;"><?= $b[1] ?></strong>
          <p style="font-size:.8rem;color:var(--text-muted);margin:0;"><?= $b[2] ?></p>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require_once 'includes/footer.php'; ?>