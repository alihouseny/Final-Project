<?php
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$action = $_GET['action'] ?? 'list';
$msg = '';

// Delete
if ($action === 'delete' && isset($_GET['id'])) {
    $db->prepare("UPDATE products SET is_active=0 WHERE id=?")->execute([(int)$_GET['id']]);
    header('Location: products.php?msg=deleted'); exit;
}

// Save (add/edit)
if ($_POST && isset($_POST['save_product'])) {
    $id = (int)($_POST['id'] ?? 0);
    $data = [
        sanitize($_POST['name']),
        slugify($_POST['name'] . ($id ? '-'.$id : '-'.time())),
        sanitize($_POST['description'] ?? ''),
        sanitize($_POST['short_description'] ?? ''),
        (float)$_POST['price'],
        !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null,
        sanitize($_POST['sku'] ?? ''),
        (int)($_POST['stock'] ?? 0),
        (int)($_POST['category_id'] ?? 0) ?: null,
        sanitize($_POST['tags'] ?? ''),
        !empty($_POST['is_featured']) ? 1 : 0,
        !empty($_POST['is_active']) ? 1 : 0,
    ];
    if ($id) {
        $db->prepare("UPDATE products SET name=?,slug=?,description=?,short_description=?,price=?,sale_price=?,sku=?,stock=?,category_id=?,tags=?,is_featured=?,is_active=? WHERE id=?")->execute([...$data, $id]);
    } else {
        $db->prepare("INSERT INTO products (name,slug,description,short_description,price,sale_price,sku,stock,category_id,tags,is_featured,is_active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)")->execute($data);
        $id = $db->lastInsertId();
    }
    header('Location: products.php?msg=saved'); exit;
}

// Edit form data
$editing = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM products WHERE id=?");
    $stmt->execute([(int)$_GET['id']]);
    $editing = $stmt->fetch();
}

// Listing
$search = trim($_GET['s'] ?? '');
$page = max(1,(int)($_GET['page']??1));
$perPage = 20; $offset = ($page-1)*$perPage;
$where = ['p.is_active=1']; $params = [];
if ($search) { $where[]='p.name LIKE ?'; $params[]="%$search%"; }
$whereStr = 'WHERE '.implode(' AND ',$where);
$products = $db->prepare("SELECT p.*, c.name as cat_name FROM products p LEFT JOIN categories c ON p.category_id=c.id $whereStr ORDER BY p.created_at DESC LIMIT $perPage OFFSET $offset");
$products->execute($params);
$products = $products->fetchAll();
$total = $db->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON p.category_id=c.id $whereStr");
$total->execute($params);
$total = $total->fetchColumn();
$totalPages = ceil($total/$perPage);

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Products — Admin</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--primary:#1a1a2e;--accent:#e63946;--border:#e5e7eb;--muted:#6b7280;--font:'DM Sans',sans-serif}
body{font-family:var(--font);background:#f8f9fa;display:flex;min-height:100vh}
.admin-sidebar{width:240px;background:var(--primary);position:fixed;top:0;left:0;bottom:0;overflow-y:auto}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.1)}
.sidebar-logo a{font-size:1.3rem;font-weight:800;color:#fff;text-decoration:none}
.sidebar-logo a span{color:#e63946}
.sidebar-nav{padding:16px 12px}
.sidebar-link{display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:8px;color:rgba(255,255,255,.7);font-size:.875rem;font-weight:500;text-decoration:none;transition:all .2s;margin-bottom:2px}
.sidebar-link:hover,.sidebar-link.active{background:rgba(255,255,255,.1);color:#fff}
.sidebar-link.active{background:var(--accent)}
.sidebar-link i{width:18px;text-align:center}
.admin-main{margin-left:240px;flex:1}
.topbar{background:#fff;border-bottom:1px solid var(--border);padding:16px 28px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50}
.topbar h2{font-size:1.1rem;font-weight:700}
.content{padding:28px}
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-weight:600;font-size:.8rem;cursor:pointer;border:1.5px solid transparent;transition:all .2s;font-family:var(--font);text-decoration:none}
.btn-sm{padding:6px 12px;font-size:.75rem}
.btn-primary{background:var(--accent);color:#fff;border-color:var(--accent)}
.btn-outline{border-color:var(--border);color:#374151;background:#fff}
.btn-danger{background:#ef4444;color:#fff;border-color:#ef4444}
.card{background:#fff;border:1px solid var(--border);border-radius:12px;overflow:hidden;margin-bottom:24px}
table{width:100%;border-collapse:collapse}
th{padding:12px 16px;text-align:left;font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:700}
td{padding:12px 16px;border-bottom:1px solid var(--border);font-size:.875rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.form-group{margin-bottom:16px}
.form-label{display:block;font-size:.8rem;font-weight:600;margin-bottom:6px;color:#374151}
.form-control{width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-family:var(--font);font-size:.875rem;outline:none;transition:all .2s}
.form-control:focus{border-color:var(--accent)}
textarea.form-control{resize:vertical;min-height:100px}
select.form-control{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='7'%3E%3Cpath d='M1 1l4 4 4-4' stroke='%236b7280' fill='none' stroke-width='1.5'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;padding-right:36px}
.flash-success{background:#d1fae5;color:#065f46;padding:12px 16px;border-radius:8px;margin-bottom:16px;font-size:.875rem;border:1px solid #a7f3d0}
.toggle{position:relative;display:inline-block;width:44px;height:24px}
.toggle input{opacity:0;width:0;height:0}
.toggle-slider{position:absolute;cursor:pointer;inset:0;background:#ccc;border-radius:24px;transition:.3s}
.toggle-slider:before{content:'';position:absolute;width:18px;height:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.3s}
.toggle input:checked+.toggle-slider{background:var(--accent)}
.toggle input:checked+.toggle-slider:before{transform:translateX(20px)}
.pagination{display:flex;gap:6px;justify-content:center;margin-top:20px}
.page-btn{width:36px;height:36px;display:flex;align-items:center;justify-content:center;border:1.5px solid var(--border);border-radius:8px;font-size:.8rem;font-weight:600;text-decoration:none;color:var(--muted)}
.page-btn.active{background:var(--accent);border-color:var(--accent);color:#fff}
</style>
</head>
<body>
<aside class="admin-sidebar">
  <div class="sidebar-logo"><a href="index.php">Shop<span>Nest</span></a></div>
  <nav class="sidebar-nav">
    <a href="index.php" class="sidebar-link"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
    <a href="orders.php" class="sidebar-link"><i class="fa fa-box"></i> Orders</a>
    <a href="products.php" class="sidebar-link active"><i class="fa fa-tag"></i> Products</a>
    <a href="categories.php" class="sidebar-link"><i class="fa fa-th-large"></i> Categories</a>
    <a href="users.php" class="sidebar-link"><i class="fa fa-users"></i> Users</a>
    <a href="reviews.php" class="sidebar-link"><i class="fa fa-star"></i> Reviews</a>
    <a href="coupons.php" class="sidebar-link"><i class="fa fa-percent"></i> Coupons</a>
  </nav>
</aside>

<div class="admin-main">
  <div class="topbar">
    <h2><?= $action==='list'?'Products':''.($editing?'Edit':'Add').' Product' ?></h2>
    <div style="display:flex;gap:10px;">
      <?php if ($action !== 'list'): ?><a href="products.php" class="btn btn-outline"><i class="fa fa-arrow-left"></i> Back</a><?php endif; ?>
      <?php if ($action === 'list'): ?><a href="products.php?action=add" class="btn btn-primary"><i class="fa fa-plus"></i> Add Product</a><?php endif; ?>
    </div>
  </div>

  <div class="content">
    <?php if ($msg==='saved'): ?><div class="flash-success">✓ Product saved successfully!</div><?php endif; ?>
    <?php if ($msg==='deleted'): ?><div class="flash-success">✓ Product deleted.</div><?php endif; ?>

    <?php if ($action === 'list'): ?>
    <!-- Search -->
    <form style="display:flex;gap:12px;margin-bottom:20px;" method="get">
      <input type="text" name="s" class="form-control" placeholder="Search products…" value="<?= sanitize($search) ?>" style="max-width:320px;">
      <button type="submit" class="btn btn-primary">Search</button>
      <?php if($search): ?><a href="products.php" class="btn btn-outline">Clear</a><?php endif; ?>
    </form>

    <div class="card">
      <table>
        <thead><tr><th>Product</th><th>Category</th><th>Price</th><th>Sale</th><th>Stock</th><th>Featured</th><th>Rating</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): ?>
        <tr>
          <td>
            <div style="font-weight:600;font-size:.875rem;"><?= sanitize($p['name']) ?></div>
            <div style="font-size:.75rem;color:var(--muted);">SKU: <?= sanitize($p['sku']??'—') ?></div>
          </td>
          <td style="font-size:.85rem;color:var(--muted);"><?= sanitize($p['cat_name']??'—') ?></td>
          <td style="font-weight:600;"><?= formatPrice($p['price']) ?></td>
          <td><?= $p['sale_price']?'<span style="color:#16a34a;font-weight:600;">'.formatPrice($p['sale_price']).'</span>':'<span style="color:var(--muted);">—</span>' ?></td>
          <td><span style="font-weight:700;color:<?= $p['stock']<=5?'#ef4444':($p['stock']<=20?'#f59e0b':'#16a34a') ?>;"><?= $p['stock'] ?></span></td>
          <td><?= $p['is_featured']?'⭐':'—' ?></td>
          <td>⭐ <?= number_format($p['rating'],1) ?> (<?= $p['review_count'] ?>)</td>
          <td>
            <div style="display:flex;gap:6px;">
              <a href="products.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-outline btn-sm"><i class="fa fa-edit"></i></a>
              <a href="<?= SITE_URL ?>/product.php?slug=<?= $p['slug'] ?>" target="_blank" class="btn btn-outline btn-sm"><i class="fa fa-eye"></i></a>
              <a href="products.php?action=delete&id=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this product?')"><i class="fa fa-trash"></i></a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($totalPages>1): ?>
    <div class="pagination">
      <?php for($i=1;$i<=$totalPages;$i++): ?>
        <a href="?<?= http_build_query(array_merge($_GET,['page'=>$i])) ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
      <?php endfor; ?>
    </div>
    <?php endif; ?>

    <?php else: /* Add / Edit form */ ?>
    <form method="post">
      <input type="hidden" name="id" value="<?= $editing['id'] ?? '' ?>">
      <div class="card" style="padding:28px;">
        <h3 style="margin-bottom:24px;">Basic Information</h3>
        <div class="form-row">
          <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Product Name *</label>
            <input type="text" name="name" class="form-control" required value="<?= sanitize($editing['name']??'') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Price ($) *</label>
            <input type="number" name="price" class="form-control" step="0.01" required value="<?= $editing['price']??'' ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Sale Price ($) — leave blank for no sale</label>
            <input type="number" name="sale_price" class="form-control" step="0.01" value="<?= $editing['sale_price']??'' ?>">
          </div>
          <div class="form-group">
            <label class="form-label">SKU</label>
            <input type="text" name="sku" class="form-control" value="<?= sanitize($editing['sku']??'') ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Stock Quantity *</label>
            <input type="number" name="stock" class="form-control" required value="<?= $editing['stock']??0 ?>">
          </div>
          <div class="form-group">
            <label class="form-label">Category</label>
            <select name="category_id" class="form-control">
              <option value="">No Category</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= ($editing['category_id']??0)==$cat['id']?'selected':'' ?>><?= sanitize($cat['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Tags (comma-separated)</label>
            <input type="text" name="tags" class="form-control" placeholder="e.g. wireless, audio, premium" value="<?= sanitize($editing['tags']??'') ?>">
          </div>
          <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Short Description</label>
            <input type="text" name="short_description" class="form-control" value="<?= sanitize($editing['short_description']??'') ?>">
          </div>
          <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Full Description</label>
            <textarea name="description" class="form-control" rows="6"><?= sanitize($editing['description']??'') ?></textarea>
          </div>
        </div>

        <div style="display:flex;gap:32px;margin-top:8px;">
          <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
            <label class="toggle"><input type="checkbox" name="is_featured" value="1" <?= !empty($editing['is_featured'])?'checked':'' ?>><span class="toggle-slider"></span></label>
            <span style="font-size:.875rem;font-weight:600;">Featured Product</span>
          </label>
          <label style="display:flex;align-items:center;gap:10px;cursor:pointer;">
            <label class="toggle"><input type="checkbox" name="is_active" value="1" <?= ($editing['is_active']??1)?'checked':'' ?>><span class="toggle-slider"></span></label>
            <span style="font-size:.875rem;font-weight:600;">Active (visible in store)</span>
          </label>
        </div>
      </div>

      <div style="display:flex;gap:12px;">
        <button type="submit" name="save_product" class="btn btn-primary btn-lg"><i class="fa fa-save"></i> Save Product</button>
        <a href="products.php" class="btn btn-outline btn-lg">Cancel</a>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
</body></html>
