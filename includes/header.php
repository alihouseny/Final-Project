<?php
// Start output buffering to prevent header issues
if (ob_get_level() === 0) ob_start();

require_once __DIR__ . '/functions.php';

$flash    = getFlash();
$cartCnt  = cartCount();
$isLogged = isLoggedIn();
$isAdm    = isAdmin();
$user     = $isLogged ? currentUser() : null;

// Search
$searchQ  = sanitize($_GET['q'] ?? '');
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= isset($pageTitle) ? sanitize($pageTitle).' — '.SITE_NAME : SITE_NAME ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=DM+Serif+Display&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/css/style.css">
<link rel="stylesheet" href="<?= SITE_URL ?>/css/features.css">
<link rel="icon" type="image/png" href="<?= SITE_URL ?>/assets/logo.png">
<style>
/* ── HEADER BASE ─────────────────────────────── */
#mainHeader {
  position: sticky; top: 0; z-index: 200;
  background: #fff;
  border-bottom: 1px solid #e5e7eb;
  transition: background .3s, box-shadow .3s;
}
#mainHeader.scrolled { box-shadow: 0 4px 20px rgba(0,0,0,.08); }

/* Dark mode header */
[data-theme="dark"] #mainHeader { background: #111; border-color: #222; }

/* ── TOP BAR ──────────────────────────────────── */
.header-topbar {
  display: flex; align-items: center;
  padding: 14px 32px; gap: 20px;
}
.header-logo {
  font-size: 1.5rem; font-weight: 800;
  color: #111; text-decoration: none;
  font-family: 'DM Serif Display', serif;
  flex-shrink: 0;
}
[data-theme="dark"] .header-logo { color: #fff; }
.header-logo span { color: #e63946; }

/* Search */
.header-search {
  flex: 1; max-width: 540px; margin: 0 auto;
  display: flex; border: 2px solid #e5e7eb;
  border-radius: 50px; overflow: hidden;
  transition: border-color .2s;
  background: #f9fafb;
}
[data-theme="dark"] .header-search { background: #1e1e1e; border-color: #333; }
.header-search:focus-within { border-color: #e63946; }
.header-search input {
  flex: 1; padding: 10px 18px; border: none;
  background: transparent; font-size: .875rem;
  font-family: inherit; outline: none; color: inherit;
}
.header-search button {
  padding: 10px 20px; background: #e63946; color: #fff;
  border: none; cursor: pointer; font-weight: 600;
  font-size: .875rem; transition: background .2s;
}
.header-search button:hover { background: #c1121f; }

/* Actions */
.header-actions {
  display: flex; align-items: center; gap: 6px; flex-shrink: 0;
}
.hdr-btn {
  display: flex; flex-direction: column; align-items: center;
  padding: 6px 10px; border-radius: 10px;
  text-decoration: none; color: #374151;
  font-size: .72rem; font-weight: 500;
  transition: all .2s; gap: 2px; position: relative;
  border: none; background: transparent; cursor: pointer;
}
[data-theme="dark"] .hdr-btn { color: #d1d5db; }
.hdr-btn:hover { background: #f3f4f6; color: #e63946; }
[data-theme="dark"] .hdr-btn:hover { background: #252525; color: #e63946; }
.hdr-btn i { font-size: 1.1rem; }

/* Cart badge */
.cart-badge {
  position: absolute; top: 2px; right: 4px;
  background: #e63946; color: #fff;
  width: 18px; height: 18px; border-radius: 50%;
  font-size: .62rem; font-weight: 700;
  display: flex; align-items: center; justify-content: center;
  border: 2px solid #fff;
}
[data-theme="dark"] .cart-badge { border-color: #111; }

/* Dark toggle */
.dark-toggle {
  width: 38px; height: 38px; border-radius: 50%;
  border: 1.5px solid #e5e7eb;
  background: transparent; cursor: pointer;
  display: flex; align-items: center; justify-content: center;
  font-size: 1rem; transition: all .2s;
  color: #374151;
}
[data-theme="dark"] .dark-toggle { border-color: #333; color: #d1d5db; }
.dark-toggle:hover { border-color: #e63946; transform: scale(1.1); }

/* Admin badge */
.admin-badge {
  padding: 4px 12px; background: #e63946; color: #fff;
  border-radius: 50px; font-size: .72rem; font-weight: 700;
  text-decoration: none; transition: background .2s;
}
.admin-badge:hover { background: #c1121f; color: #fff; }

/* ── NAV ──────────────────────────────────────── */
.header-nav {
  border-top: 1px solid #f3f4f6;
  padding: 0 32px;
}
[data-theme="dark"] .header-nav { border-color: #222; }
.nav-list {
  display: flex; align-items: center;
  list-style: none; gap: 2px; overflow-x: auto;
}
.nav-link {
  display: flex; align-items: center; gap: 6px;
  padding: 12px 14px; text-decoration: none;
  color: #374151; font-size: .875rem; font-weight: 500;
  border-bottom: 2px solid transparent;
  transition: all .2s; white-space: nowrap;
}
[data-theme="dark"] .nav-link { color: #d1d5db; }
.nav-link:hover { color: #e63946; border-bottom-color: #e63946; }
.nav-link.featured { color: #f59e0b; }
.nav-link.sale     { color: #e63946; font-weight: 700; }

/* ── FLASH MSG ────────────────────────────────── */
.flash {
  padding: 14px 24px; font-size: .875rem;
  display: flex; align-items: center; gap: 10px;
  font-weight: 500;
}
.flash-success { background: #dcfce7; color: #166534; }
.flash-error   { background: #fee2e2; color: #991b1b; }
.flash-info    { background: #dbeafe; color: #1e40af; }

/* ── TOAST CONTAINER ─────────────────────────── */
#toastContainer {
  position: fixed; top: 20px; right: 20px;
  z-index: 9999; display: flex; flex-direction: column; gap: 8px;
}
@keyframes slideIn { from{opacity:0;transform:translateX(20px)} to{opacity:1;transform:translateX(0)} }
</style>

<script>
// Apply theme BEFORE render to avoid flash
(function(){
  var t = localStorage.getItem('shopnest_theme') || 'light';
  document.documentElement.dataset.theme = t;
})();
</script>
</head>
<body>

<div id="toastContainer"></div>

<header id="mainHeader">
  <!-- Top Bar -->
  <div class="header-topbar">
    <!-- Logo -->
    <a href="<?= SITE_URL ?>" class="header-logo">Shop<span>Nest</span></a>

    <!-- Search -->
  <form class="header-search" onsubmit="return false;">
  <input type="text" id="liveSearchInput"
         placeholder="Search for products..."
         autocomplete="off"
         oninput="liveSearch(this.value)">
  <button type="button" onclick="goSearch()">
    <i class="fa fa-search"></i> Search
  </button>
</form>

<!-- Live Results Dropdown -->
<div id="searchDropdown" style="
  display:none;
  position:absolute;
  top:100%;
  left:0;right:0;
  background:#fff;
  border:1px solid #e5e7eb;
  border-radius:12px;
  box-shadow:0 8px 32px rgba(0,0,0,.12);
  z-index:999;
  max-height:400px;
  overflow-y:auto;
  margin-top:4px;
"></div>

    <!-- Actions -->
    <div class="header-actions">
      <?php if ($isLogged): ?>
        <a href="<?= SITE_URL ?>/account.php" class="hdr-btn">
          <i class="fa fa-user-circle"></i>
          <span><?= sanitize(explode(' ', $user['name'] ?? 'Account')[0]) ?></span>
        </a>
      <?php else: ?>
        <a href="<?= SITE_URL ?>/login.php" class="hdr-btn">
          <i class="fa fa-sign-in-alt"></i>
          <span>Login</span>
        </a>
      <?php endif; ?>

      <a href="<?= SITE_URL ?>/wishlist.php" class="hdr-btn">
        <i class="fa fa-heart"></i>
        <span>Wishlist</span>
      </a>

      <button class="hdr-btn" data-open-cart style="position:relative;">
        <i class="fa fa-shopping-cart"></i>
        <span>Cart</span>
        <span class="cart-badge cart-count-badge" style="display:<?= $cartCnt>0?'flex':'none' ?>;"><?= $cartCnt ?></span>
      </button>

      <button class="dark-toggle" title="Toggle Dark Mode">🌙</button>

      <?php if ($isAdm): ?>
        <a href="<?= SITE_URL ?>/admin/" class="admin-badge">⚙ Admin</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- Nav -->
  <nav class="header-nav">
    <ul class="nav-list">
      <li><a href="<?= SITE_URL ?>/shop.php" class="nav-link">🏪 All Products</a></li>
      <?php foreach ($categories as $cat): ?>
     <li>
  <a href="<?= SITE_URL ?>/shop.php?category=<?= sanitize($cat['slug']) ?>" 
     class="nav-link">
    <?= sanitize($cat['name']) ?>
  </a>
</li>
      <?php endforeach; ?>
      <li style="margin-left:auto;"><a href="<?= SITE_URL ?>/shop.php?featured=1" class="nav-link featured">⭐ Featured</a></li>
      <li><a href="<?= SITE_URL ?>/shop.php?sale=1" class="nav-link sale">🔥 Sale</a></li>
    </ul>
  </nav>
</header>

<?php if ($flash): ?>
<div class="flash flash-<?= sanitize($flash['type']) ?>">
  <?= $flash['type']==='success' ? '✅' : '❌' ?> <?= $flash['msg'] ?>
</div>
<?php endif; ?>
