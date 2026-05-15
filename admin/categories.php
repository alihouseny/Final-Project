<?php
require_once '../includes/functions.php';
requireAdmin();
$db     = getDB();
$action = $_GET['action'] ?? 'list';
$msg    = $_GET['msg']    ?? '';

// ── Delete ────────────────────────────────────────
if ($action === 'delete' && isset($_GET['id'])) {
    $db->prepare("UPDATE categories SET is_active=0 WHERE id=?")->execute([(int)$_GET['id']]);
    header('Location: categories.php?msg=deleted'); exit;
}

// ── Save ──────────────────────────────────────────
if ($_POST && isset($_POST['save_cat'])) {
    $id   = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $slug = slugify($name);
    $desc = trim($_POST['description'] ?? '');
    $sort = (int)($_POST['sort_order'] ?? 0);
    $active = !empty($_POST['is_active']) ? 1 : 0;

    if ($name) {
        if ($id) {
            $db->prepare("UPDATE categories SET name=?,slug=?,description=?,sort_order=?,is_active=? WHERE id=?")
               ->execute([$name,$slug,$desc,$sort,$active,$id]);
        } else {
            $db->prepare("INSERT INTO categories (name,slug,description,sort_order,is_active) VALUES (?,?,?,?,?)")
               ->execute([$name,$slug,$desc,$sort,$active]);
        }
    }
    header('Location: categories.php?msg=saved'); exit;
}

// ── Edit ──────────────────────────────────────────
$editing = null;
if ($action === 'edit' && isset($_GET['id'])) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id=?");
    $stmt->execute([(int)$_GET['id']]);
    $editing = $stmt->fetch();
}

// ── List ──────────────────────────────────────────
$categories = $db->query("
    SELECT c.*, COUNT(p.id) as product_count
    FROM categories c
    LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
    GROUP BY c.id
    ORDER BY c.sort_order ASC, c.name ASC
")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><title>Categories — ShopNest Admin</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="icon" type="image/png" href="images/logo.png">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--accent:#e63946;--border:#e5e7eb;--muted:#6b7280;--primary:#1a1a2e}
body{font-family:'DM Sans',sans-serif;background:#f8f9fa;display:flex;min-height:100vh}
.sidebar{width:240px;background:var(--primary);position:fixed;top:0;left:0;bottom:0;overflow-y:auto;z-index:100}
.s-logo{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.1);font-size:1.3rem;font-weight:800;color:#fff;text-decoration:none;display:block}
.s-logo span{color:#e63946}
.s-logo small{display:block;font-size:.7rem;color:rgba(255,255,255,.4);font-weight:400;margin-top:2px}
.s-nav{padding:16px 12px}
.s-sec{font-size:.65rem;font-weight:700;letter-spacing:.1em;text-transform:uppercase;color:rgba(255,255,255,.3);padding:12px 8px 6px}
.s-link{display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:8px;color:rgba(255,255,255,.7);font-size:.875rem;font-weight:500;text-decoration:none;transition:all .2s;margin-bottom:2px}
.s-link:hover,.s-link.active{background:rgba(255,255,255,.1);color:#fff}
.s-link.active{background:var(--accent)}
.s-link i{width:18px;text-align:center}
.main{margin-left:240px;flex:1}
.topbar{background:#fff;border-bottom:1px solid var(--border);padding:16px 28px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50}
.topbar h2{font-size:1.1rem;font-weight:700}
.content{padding:28px}
.card{background:#fff;border:1px solid var(--border);border-radius:12px;overflow:hidden;margin-bottom:20px}
.card-body{padding:28px}
table{width:100%;border-collapse:collapse}
th{padding:12px 16px;text-align:left;font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:700}
td{padding:13px 16px;border-bottom:1px solid var(--border);font-size:.875rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafa}
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-size:.875rem;font-weight:600;cursor:pointer;border:1.5px solid transparent;text-decoration:none;transition:all .2s;font-family:inherit}
.btn-primary{background:var(--accent);color:#fff;border-color:var(--accent)}
.btn-primary:hover{background:#c1121f}
.btn-outline{background:#fff;color:#374151;border-color:var(--border)}
.btn-outline:hover{border-color:var(--accent);color:var(--accent)}
.btn-danger{background:#fee2e2;color:#991b1b;border-color:#fecaca}
.btn-sm{padding:5px 10px;font-size:.78rem}
.form-group{margin-bottom:16px}
.form-label{display:block;font-size:.875rem;font-weight:600;margin-bottom:6px}
.form-control{width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-size:.875rem;font-family:inherit;outline:none;transition:border-color .2s}
.form-control:focus{border-color:var(--accent)}
.alert{padding:12px 16px;border-radius:8px;font-size:.875rem;margin-bottom:20px;font-weight:500}
.alert-success{background:#dcfce7;color:#166534}
.alert-info{background:#dbeafe;color:#1e40af}
</style></head><body>

<aside class="sidebar">
  <a href="index.php" class="s-logo">Shop<span>Nest</span><small>Admin Panel</small></a>
  <nav class="s-nav">
    <div class="s-sec">Main</div>
    <a href="index.php"      class="s-link"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
    <a href="orders.php"     class="s-link"><i class="fa fa-box"></i> Orders</a>
    <div class="s-sec">Catalog</div>
    <a href="products.php"   class="s-link"><i class="fa fa-tag"></i> Products</a>
    <a href="categories.php" class="s-link active"><i class="fa fa-th-large"></i> Categories</a>
    <div class="s-sec">Customers</div>
    <a href="users.php"      class="s-link"><i class="fa fa-users"></i> Users</a>
    <a href="reviews.php"    class="s-link"><i class="fa fa-star"></i> Reviews</a>
    <div class="s-sec">Marketing</div>
    <a href="coupons.php"    class="s-link"><i class="fa fa-percent"></i> Coupons</a>
    <a href="newsletter.php" class="s-link"><i class="fa fa-envelope"></i> Newsletter</a>
    <div style="margin-top:24px;padding-top:16px;border-top:1px solid rgba(255,255,255,.1);">
      <a href="<?= SITE_URL ?>"            class="s-link"><i class="fa fa-external-link-alt"></i> View Store</a>
      <a href="<?= SITE_URL ?>/logout.php" class="s-link" style="color:#f87171"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>
  </nav>
</aside>

<div class="main">
  <div class="topbar">
    <h2><i class="fa fa-th-large" style="color:var(--accent);margin-right:8px;"></i>Categories</h2>
    <a href="categories.php?action=add" class="btn btn-primary"><i class="fa fa-plus"></i> Add Category</a>
  </div>
  <div class="content">
    <?php if($msg==='saved'):?><div class="alert alert-success">✅ Category saved!</div><?php endif;?>
    <?php if($msg==='deleted'):?><div class="alert alert-info">🗑️ Category hidden.</div><?php endif;?>

    <?php if($action==='add'||$action==='edit'): ?>
    <div class="card"><div class="card-body">
      <h3 style="margin-bottom:20px;"><?=$editing?'✏️ Edit Category':'➕ Add Category'?></h3>
      <form method="post" style="max-width:520px;">
        <input type="hidden" name="id" value="<?=$editing['id']??0?>">
        <div class="form-group">
          <label class="form-label">Category Name *</label>
          <input type="text" name="name" class="form-control" required value="<?=sanitize($editing['name']??'')?>">
        </div>
        <div class="form-group">
          <label class="form-label">Description</label>
          <textarea name="description" class="form-control" rows="3"><?=sanitize($editing['description']??'')?></textarea>
        </div>
        <div class="form-group">
          <label class="form-label">Sort Order</label>
          <input type="number" name="sort_order" class="form-control" value="<?=$editing['sort_order']??0?>" style="max-width:120px;">
        </div>
        <label style="display:flex;align-items:center;gap:8px;font-size:.875rem;margin-bottom:20px;cursor:pointer;">
          <input type="checkbox" name="is_active" value="1" <?=($editing['is_active']??1)?'checked':''?>> Active
        </label>
        <div style="display:flex;gap:10px;">
          <button type="submit" name="save_cat" class="btn btn-primary"><i class="fa fa-save"></i> Save</button>
          <a href="categories.php" class="btn btn-outline">Cancel</a>
        </div>
      </form>
    </div></div>

    <?php else: ?>
    <div class="card">
      <table>
        <thead><tr><th>Name</th><th>Slug</th><th>Products</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach($categories as $cat): ?>
        <tr>
          <td><strong><?=sanitize($cat['name'])?></strong></td>
          <td style="color:var(--muted);font-size:.8rem;font-family:monospace;"><?=sanitize($cat['slug'])?></td>
          <td><span style="font-weight:600;"><?=$cat['product_count']?></span> products</td>
          <td><?=$cat['sort_order']?></td>
          <td><span style="padding:3px 10px;border-radius:50px;font-size:.72rem;font-weight:700;background:<?=$cat['is_active']?'#dcfce7':'#fee2e2'?>;color:<?=$cat['is_active']?'#166534':'#991b1b'?>;"><?=$cat['is_active']?'Active':'Hidden'?></span></td>
          <td>
            <div style="display:flex;gap:6px;">
              <a href="categories.php?action=edit&id=<?=$cat['id']?>" class="btn btn-outline btn-sm"><i class="fa fa-edit"></i> Edit</a>
              <a href="categories.php?action=delete&id=<?=$cat['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Hide this category?')"><i class="fa fa-trash"></i></a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if(!$categories): ?><tr><td colspan="6" style="text-align:center;padding:40px;color:var(--muted);">No categories yet</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>
</body></html>
