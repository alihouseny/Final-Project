<?php
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$action = $_GET['action'] ?? 'list';
$msg = $_GET['msg'] ?? '';

// Delete
if ($action === 'delete' && isset($_GET['id'])) {
    $db->prepare("UPDATE products SET is_active=0 WHERE id=?")->execute([(int)$_GET['id']]);
    header('Location: products.php?msg=deleted'); exit;
}

// Save (add/edit)
if ($_POST && isset($_POST['save_product'])) {
    $id = (int)($_POST['id'] ?? 0);
    
    // --- كود معالجة رفع الصورة ---
    $image_name = $_POST['existing_image'] ?? ''; 
    if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] == 0) {
        $upload_dir = '../uploads/products/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true); // إنشاء المجلد لو مش موجود
        
        $ext = pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION);
        $image_name = time() . '_' . uniqid() . '.' . $ext;
        move_uploaded_file($_FILES['product_image']['tmp_name'], $upload_dir . $image_name);
    }

    // FIX 1: Store empty SKU as NULL so multiple products without a SKU
    //         don't collide on the UNIQUE constraint (MySQL allows many NULLs).
    $skuRaw = trim($_POST['sku'] ?? '');
    $sku    = $skuRaw !== '' ? sanitize($skuRaw) : null;

    $data = [
        sanitize($_POST['name']),
        slugify($_POST['name'] . ($id ? '-'.$id : '-'.time())),
        sanitize($_POST['description'] ?? ''),
        sanitize($_POST['short_description'] ?? ''),
        (float)$_POST['price'],
        !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null,
        $sku,   // NULL when blank
        (int)($_POST['stock'] ?? 0),
        (int)($_POST['category_id'] ?? 0) ?: null,
        sanitize($_POST['tags'] ?? ''),
        !empty($_POST['is_featured']) ? 1 : 0,
        !empty($_POST['is_active']) ? 1 : 0,
        $image_name
    ];

    // FIX 2: Catch duplicate-SKU (and duplicate-slug) violations instead of
    //         letting PHP throw a fatal error. SQLSTATE 23000 = integrity
    //         constraint violation; MySQL error 1062 = duplicate entry.
    try {
        if ($id) {
            $db->prepare("UPDATE products SET name=?,slug=?,description=?,short_description=?,price=?,sale_price=?,sku=?,stock=?,category_id=?,tags=?,is_featured=?,is_active=?, image=? WHERE id=?")->execute([...$data, $id]);
        } else {
            $db->prepare("INSERT INTO products (name,slug,description,short_description,price,sale_price,sku,stock,category_id,tags,is_featured,is_active, image) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute($data);
        }
        header('Location: products.php?msg=saved'); exit;
    } catch (\PDOException $e) {
        // 23000 = Integrity constraint violation (covers duplicate entry)
        if ($e->getCode() === '23000') {
            $msg = 'error_sku'; // show friendly message below
        } else {
            throw $e; // re-throw unexpected DB errors
        }
    }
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
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Products — Admin</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<!-- تغيير الأيقونة هنا -->
<link rel="icon" type="image/png" href="images/logo.png"> 

<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--primary:#1a1a2e;--accent:#e63946;--border:#e5e7eb;--muted:#6b7280;--font:'DM Sans',sans-serif}
body{font-family:var(--font);background:#f8f9fa;display:flex;min-height:100vh}
/* Sidebar & Layout */
.admin-sidebar{width:240px;background:var(--primary);position:fixed;top:0;left:0;bottom:0;overflow-y:auto}
.sidebar-logo{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.1)}
.sidebar-logo a{font-size:1.3rem;font-weight:800;color:#fff;text-decoration:none}
.sidebar-logo a span{color:#e63946}
.sidebar-nav{padding:166px 12px; padding-top: 20px;}
.sidebar-link{display:flex;align-items:center;gap:10px;padding:11px 14px;border-radius:8px;color:rgba(255,255,255,.7);font-size:.875rem;font-weight:500;text-decoration:none;transition:all .2s;margin-bottom:2px}
.sidebar-link:hover,.sidebar-link.active{background:rgba(255,255,255,.1);color:#fff}
.sidebar-link.active{background:var(--accent)}
.sidebar-main{margin-left:240px;flex:1; width: calc(100% - 240px);}
.admin-main{margin-left:240px;flex:1}
.topbar{background:#fff;border-bottom:1px solid var(--border);padding:16px 28px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:50}
.topbar h2{font-size:1.1rem;font-weight:700}
.content{padding:28px}
/* Buttons & UI */
.btn{display:inline-flex;align-items:center;gap:6px;padding:8px 16px;border-radius:8px;font-weight:600;font-size:.8rem;cursor:pointer;border:1.5px solid transparent;transition:all .2s;font-family:var(--font);text-decoration:none}
.btn-primary{background:var(--accent);color:#fff;border-color:var(--accent)}
.btn-outline{border-color:var(--border);color:#374151;background:#fff}
.btn-danger{background:#ef4444;color:#fff;border-color:#ef4444}
.card{background:#fff;border:1px solid var(--border);border-radius:12px;overflow:hidden;margin-bottom:24px}
table{width:100%;border-collapse:collapse}
th{padding:12px 16px;text-align:left;font-size:.72rem;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border);font-weight:700}
td{padding:12px 16px;border-bottom:1px solid var(--border);font-size:.875rem;vertical-align:middle}
/* Form Styles */
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.form-group{margin-bottom:16px}
.form-label{display:block;font-size:.8rem;font-weight:600;margin-bottom:6px;color:#374151}
.form-control{width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:8px;font-family:var(--font);font-size:.875rem;outline:none}
.form-control:focus{border-color:var(--accent)}
/* Header Responsive Style */
.hero-header-preview {
    width: 100%;
    height: 300px;
    background: linear-gradient(rgba(0,0,0,0.5), rgba(0,0,0,0.5)), url('images/home-bg.jpg');
    background-size: cover;
    background-position: center;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    margin-bottom: 20px;
}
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
    <?php if ($msg==='saved'): ?>
      <div style="color:green;padding:10px;background:#e7ffe7;border-radius:8px;margin-bottom:15px;">✓ Product saved successfully!</div>
    <?php elseif ($msg==='error_sku'): ?>
      <div style="color:#b91c1c;padding:10px;background:#fee2e2;border-radius:8px;margin-bottom:15px;">
        ✗ That SKU is already used by another product. Please choose a unique SKU, or leave the field blank.
      </div>
    <?php endif; ?>

    <?php if ($action === 'list'): ?>
    <div class="card">
      <table>
        <thead><tr><th>Image</th><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($products as $p): ?>
        <tr>
          <td>
            <img src="../uploads/products/<?= $p['image'] ?: 'default.png' ?>" style="width:50px; height:50px; object-fit:cover; border-radius:6px;">
          </td>
          <td>
            <div style="font-weight:600;"><?= sanitize($p['name']) ?></div>
            <div style="font-size:.75rem;color:var(--muted);">SKU: <?= sanitize($p['sku']??'—') ?></div>
          </td>
          <td><?= sanitize($p['cat_name']??'—') ?></td>
          <td><?= formatPrice($p['price']) ?></td>
          <td><?= $p['stock'] ?></td>
          <td>
            <div style="display:flex;gap:6px;">
              <a href="products.php?action=edit&id=<?= $p['id'] ?>" class="btn btn-outline btn-sm"><i class="fa fa-edit"></i></a>
              <a href="products.php?action=delete&id=<?= $p['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete?')"><i class="fa fa-trash"></i></a>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php else: /* Add / Edit form */ ?>
    <!-- تم إضافة enctype لرفع الملفات -->
    <form method="post" enctype="multipart/form-data">
      <input type="hidden" name="id" value="<?= $editing['id'] ?? '' ?>">
      <input type="hidden" name="existing_image" value="<?= $editing['image'] ?? '' ?>">
      
      <div class="card" style="padding:28px;">
        <h3 style="margin-bottom:24px;">Product Details</h3>
        
        <div class="form-row">
          <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Product Image *</label>
            <?php if(!empty($editing['image'])): ?>
                <img src="../uploads/products/<?= $editing['image'] ?>" width="100" style="margin-bottom:10px; border-radius:8px; display:block;">
            <?php endif; ?>
            <input type="file" name="product_image" class="form-control" accept="image/*" <?= $editing?'':'required' ?>>
          </div>

          <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Product Name *</label>
            <input type="text" name="name" class="form-control" required value="<?= sanitize($editing['name']??'') ?>">
          </div>

          <div class="form-group">
            <label class="form-label">Price ($) *</label>
            <input type="number" name="price" class="form-control" step="0.01" required value="<?= $editing['price']??'' ?>">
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
            <label class="form-label">SKU</label>
            <input type="text" name="sku" class="form-control" value="<?= sanitize($editing['sku']??'') ?>">
          </div>

          <div class="form-group" style="grid-column:1/-1;">
            <label class="form-label">Full Description</label>
            <textarea name="description" class="form-control" rows="4"><?= sanitize($editing['description']??'') ?></textarea>
          </div>
        </div>

        <div style="display:flex;gap:20px;margin-top:15px;">
           <label><input type="checkbox" name="is_featured" value="1" <?= !empty($editing['is_featured'])?'checked':'' ?>> Featured</label>
           <label><input type="checkbox" name="is_active" value="1" <?= ($editing['is_active']??1)?'checked':'' ?>> Active</label>
        </div>
      </div>

      <div style="display:flex;gap:12px;">
        <button type="submit" name="save_product" class="btn btn-primary"><i class="fa fa-save"></i> Save Product</button>
        <a href="products.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
    <?php endif; ?>
  </div>
</div>
</body></html>