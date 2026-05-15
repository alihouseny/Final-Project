<?php
require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>86400,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
    session_start();
}

// ── Auth ──────────────────────────────────────────
function isLoggedIn()  { return isset($_SESSION['user_id']); }
function isAdmin()     { return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin'; }

function requireLogin() {
    if (!isLoggedIn()) { setFlash('error','Please login to continue.'); redirect(SITE_URL.'/login.php'); }
}
function requireAdmin() {
    if (!isAdmin()) redirect(SITE_URL.'/login.php');
}
function currentUser() {
    if (!isLoggedIn()) return null;
    $stmt = getDB()->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

// ── Cart ──────────────────────────────────────────
function getCart()      { return $_SESSION['cart'] ?? []; }
function cartCount()    { return (int)array_sum(array_column(getCart(),'qty')); }
function cartTotal()    { $t=0; foreach(getCart() as $i) $t+=(float)$i['price']*(int)$i['qty']; return $t; }
function clearCart()    { $_SESSION['cart']=[]; unset($_SESSION['coupon_code'],$_SESSION['coupon_data']); }

function addToCart($productId, $qty = 1) {
    $stmt = getDB()->prepare(
        "SELECT * FROM products WHERE id = ? AND is_active = 1 LIMIT 1"
    );
    $stmt->execute([$productId]);
    $p = $stmt->fetch();

    if (!$p || $p['stock'] < 1) return false;

    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

    $id = (int)$productId;

    if (isset($_SESSION['cart'][$id])) {
        $_SESSION['cart'][$id]['qty'] += (int)$qty;
    } else {
        $_SESSION['cart'][$id] = [
            'id'    => (int)$p['id'],
            'name'  => $p['name'],
            'price' => (float)($p['sale_price'] ?? $p['price']),
            'image' => $p['image'] ?? '',
            'qty'   => (int)$qty,
            'stock' => (int)$p['stock'],
        ];
    }

    if ($_SESSION['cart'][$id]['qty'] > $p['stock']) {
        $_SESSION['cart'][$id]['qty'] = (int)$p['stock'];
    }

    return true;
}

function removeFromCart($productId) { unset($_SESSION['cart'][(int)$productId]); }

function updateCartQty($productId,$qty) {
    $id=(int)$productId; $qty=(int)$qty;
    if ($qty<=0) { removeFromCart($id); return; }
    if (isset($_SESSION['cart'][$id])) $_SESSION['cart'][$id]['qty']=min($qty,$_SESSION['cart'][$id]['stock']??999);
}

// ── Wishlist ──────────────────────────────────────
function getWishlistIds() {
    if (!isLoggedIn()) return [];
    $stmt=getDB()->prepare("SELECT product_id FROM wishlist WHERE user_id=?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
function toggleWishlist($productId) {
    if (!isLoggedIn()) return ['status'=>'login_required'];
    $db=getDB(); $uid=$_SESSION['user_id'];
    $stmt=$db->prepare("SELECT id FROM wishlist WHERE user_id=? AND product_id=?");
    $stmt->execute([$uid,$productId]);
    if ($stmt->fetch()) { $db->prepare("DELETE FROM wishlist WHERE user_id=? AND product_id=?")->execute([$uid,$productId]); return ['status'=>'removed']; }
    else { $db->prepare("INSERT INTO wishlist (user_id,product_id) VALUES (?,?)")->execute([$uid,$productId]); return ['status'=>'added']; }
}

// ── Coupons ───────────────────────────────────────
function applyCoupon($code,$subtotal) {
    $stmt=getDB()->prepare("SELECT * FROM coupons WHERE code=? AND is_active=1 AND (expires_at IS NULL OR expires_at>NOW()) AND (max_uses IS NULL OR used_count<max_uses) AND minimum_order<=? LIMIT 1");
    $stmt->execute([strtoupper($code),$subtotal]);
    return $stmt->fetch()?:null;
}
function discountAmount($coupon,$subtotal) {
    if (!$coupon) return 0;
    if ($coupon['discount_type']==='percent') return min($subtotal,$subtotal*($coupon['discount_value']/100));
    return min($subtotal,(float)$coupon['discount_value']);
}

// ── Flash ─────────────────────────────────────────
function setFlash($type,$msg) { $_SESSION['flash']=['type'=>$type,'msg'=>$msg]; }
function getFlash() { if(isset($_SESSION['flash'])){$f=$_SESSION['flash'];unset($_SESSION['flash']);return $f;} return null; }

// ── Helpers ───────────────────────────────────────
function sanitize($s)      { return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8'); }
function formatPrice($a)   { return CURRENCY.number_format((float)$a,2); }
function slugify($s)       { return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/','-',$s),'-'))?:'p-'.time(); }
function generateOrderNumber() { return 'SN-'.strtoupper(substr(md5(uniqid()),0,8)); }

// FIX: Use if(!function_exists) to prevent redeclare fatal error
if (!function_exists('renderStars')) {
    function renderStars($rating) {
        $html='';
        for($i=1;$i<=5;$i++) $html.='<span style="color:'.($i<=round($rating)?'#f59e0b':'#d1d5db').';">★</span>';
        return $html;
    }
}

// FIX: redirect MUST happen before any output
function redirect($url) {
    if (!headers_sent()) {
        header("Location: $url"); exit;
    }
    // fallback JS redirect if headers already sent
    echo '<script>window.location.href="'.addslashes($url).'";</script>';
    exit;
}

// ── Categories & Wishlist (global) ───────────────
try {
    $db = getDB();
    if (!isset($categories)) {
        $categories = $db->query("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order,name")->fetchAll();
    }
} catch (\Throwable $e) { $categories=[]; }

$wishIds = isLoggedIn() ? getWishlistIds() : [];
?>
<?php
// productCard helper — used in index.php, shop.php, wishlist.php
if (!function_exists('productCard')) {
    function productCard($p, $wishIds = []) {
        $isOnSale    = $p['sale_price'] && $p['sale_price'] < $p['price'];
        $currentPrice = $isOnSale ? $p['sale_price'] : $p['price'];
        $discount    = $isOnSale ? round((($p['price'] - $p['sale_price']) / $p['price']) * 100) : 0;
        $isWished    = in_array($p['id'], $wishIds);
        ob_start();
        ?>
<div class="product-card <?= $p['stock'] == 0 ? 'out-of-stock' : '' ?>">
  <div class="product-card-image">
    <?php if ($p['image']): ?>
      <img src="<?= SITE_URL ?>/uploads/products/<?= htmlspecialchars($p['image'],ENT_QUOTES,'UTF-8') ?>" alt="<?= htmlspecialchars($p['name'],ENT_QUOTES,'UTF-8') ?>" loading="lazy">
    <?php else: ?>
      <div class="product-placeholder">🛍️</div>
    <?php endif; ?>
    <div class="product-badges">
      <?php if ($isOnSale): ?><span class="product-badge badge-sale">-<?= $discount ?>%</span><?php endif; ?>
      <?php if (!empty($p['is_featured'])): ?><span class="product-badge badge-featured">Featured</span><?php endif; ?>
      <?php if ($p['stock'] == 0): ?><span class="product-badge" style="background:#6b7280;color:#fff;">Sold Out</span><?php endif; ?>
    </div>
    <div class="product-actions">
      <button class="product-action-btn <?= $isWished ? 'wishlisted' : '' ?>" data-action="wishlist" data-id="<?= $p['id'] ?>" title="Wishlist">
        <i class="fa fa-heart"></i>
      </button>
      <a href="<?= SITE_URL ?>/product.php?slug=<?= htmlspecialchars($p['slug'],ENT_QUOTES,'UTF-8') ?>" class="product-action-btn" title="View">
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
      <button class="btn-add-cart" data-action="add-cart" data-id="<?= $p['id'] ?>">
        <i class="fa fa-shopping-bag"></i> Add to Cart
      </button>
    <?php else: ?>
      <button class="btn-add-cart" disabled>Out of Stock</button>
    <?php endif; ?>
  </div>
</div>
        <?php
        return ob_get_clean();
    }
}

if (!function_exists('productCard')) {
    function productCard($p, $wishIds = []) {
        $isOnSale    = $p['sale_price'] && $p['sale_price'] < $p['price'];
        $currentPrice = $isOnSale ? $p['sale_price'] : $p['price'];
        $discount    = $isOnSale ? round((($p['price'] - $p['sale_price']) / $p['price']) * 100) : 0;
        $isWished    = in_array($p['id'], $wishIds);
        ob_start();
        include __DIR__ . '/product_card.php';
        return ob_get_clean();
    }
}
?>
