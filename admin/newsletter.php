<?php
require_once '../includes/functions.php';
requireAdmin();
$db = getDB();

// Stats
$totalSubs    = $db->query("SELECT COUNT(*) FROM newsletter")->fetchColumn();
$newThisMonth = $db->query("SELECT COUNT(*) FROM newsletter WHERE MONTH(subscribed_at)=MONTH(NOW()) AND YEAR(subscribed_at)=YEAR(NOW())")->fetchColumn();
$newUsers     = $db->query("SELECT COUNT(*) FROM users WHERE MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW())")->fetchColumn();

// Recent subscribers
$subscribers  = $db->query("SELECT * FROM newsletter ORDER BY subscribed_at DESC LIMIT 100")->fetchAll();

// Recent user signups (who joined the website)
$recentSignups = $db->query("SELECT id,name,email,role,created_at,email_verified FROM users ORDER BY created_at DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><title>Newsletter & Signups — ShopNest Admin</title>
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
.topbar{background:#fff;border-bottom:1px solid var(--border);padding:16px 28px;display:flex;align-items:center;gap:12px;position:sticky;top:0;z-index:50}
.topbar h2{font-size:1.1rem;font-weight:700;flex:1}
.content{padding:28px}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:28px}
.stat{background:#fff;border:1px solid var(--border);border-radius:12px;padding:20px 24px;display:flex;align-items:center;justify-content:space-between}
.stat-num{font-size:1.8rem;font-weight:800}
.stat-lbl{font-size:.8rem;color:var(--muted);margin-top:2px}
.stat-icon{width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:1rem}
.tabs{display:flex;gap:0;border-bottom:2px solid var(--border);margin-bottom:20px}
.tab{padding:12px 24px;font-size:.875rem;font-weight:600;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-2px;color:var(--muted);transition:all .2s;background:none;border-top:none;border-left:none;border-right:none;font-family:inherit}
.tab.active{color:var(--accent);border-bottom-color:var(--accent)}
.panel{display:none}
.panel.active{display:block}
.card{background:#fff;border:1px solid var(--border);border-radius:12px;overflow:hidden;margin-bottom:20px}
table{width:100%;border-collapse:collapse}
th{padding:12px 16px;text-align:left;font-size:.72rem;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);border-bottom:1px solid var(--border);font-weight:700}
td{padding:13px 16px;border-bottom:1px solid var(--border);font-size:.875rem;vertical-align:middle}
tr:last-child td{border-bottom:none}
tr:hover td{background:#fafafa}
.new-badge{display:inline-block;padding:2px 8px;border-radius:50px;font-size:.68rem;font-weight:700;background:#dcfce7;color:#166534;margin-left:6px;}
</style></head><body>

<aside class="sidebar">
  <a href="index.php" class="s-logo">Shop<span>Nest</span><small>Admin Panel</small></a>
  <nav class="s-nav">
    <div class="s-sec">Main</div>
    <a href="index.php"      class="s-link"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
    <a href="orders.php"     class="s-link"><i class="fa fa-box"></i> Orders</a>
    <div class="s-sec">Catalog</div>
    <a href="products.php"   class="s-link"><i class="fa fa-tag"></i> Products</a>
    <a href="categories.php" class="s-link"><i class="fa fa-th-large"></i> Categories</a>
    <div class="s-sec">Customers</div>
    <a href="users.php"      class="s-link"><i class="fa fa-users"></i> Users</a>
    <a href="reviews.php"    class="s-link"><i class="fa fa-star"></i> Reviews</a>
    <div class="s-sec">Marketing</div>
    <a href="coupons.php"    class="s-link"><i class="fa fa-percent"></i> Coupons</a>
    <a href="newsletter.php" class="s-link active"><i class="fa fa-envelope"></i> Newsletter</a>
    <div style="margin-top:24px;padding-top:16px;border-top:1px solid rgba(255,255,255,.1);">
      <a href="<?= SITE_URL ?>"            class="s-link"><i class="fa fa-external-link-alt"></i> View Store</a>
      <a href="<?= SITE_URL ?>/logout.php" class="s-link" style="color:#f87171"><i class="fa fa-sign-out-alt"></i> Logout</a>
    </div>
  </nav>
</aside>

<div class="main">
  <div class="topbar">
    <h2><i class="fa fa-envelope" style="color:var(--accent);margin-right:8px;"></i>Newsletter & User Signups</h2>
  </div>
  <div class="content">

    <!-- Stats -->
    <div class="stats">
      <div class="stat">
        <div><div class="stat-num"><?= $totalSubs ?></div><div class="stat-lbl">Total Subscribers</div></div>
        <div class="stat-icon" style="background:#dbeafe;color:#1d4ed8;"><i class="fa fa-envelope"></i></div>
      </div>
      <div class="stat">
        <div><div class="stat-num" style="color:#16a34a;"><?= $newThisMonth ?></div><div class="stat-lbl">New Subs This Month</div></div>
        <div class="stat-icon" style="background:#dcfce7;color:#166534;"><i class="fa fa-chart-line"></i></div>
      </div>
      <div class="stat">
        <div><div class="stat-num" style="color:#7c3aed;"><?= $newUsers ?></div><div class="stat-lbl">New Users This Month</div></div>
        <div class="stat-icon" style="background:#ede9fe;color:#5b21b6;"><i class="fa fa-user-plus"></i></div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="tabs">
      <button class="tab active" onclick="switchTab(this,'tab-subs')">📧 Newsletter Subscribers (<?= $totalSubs ?>)</button>
      <button class="tab"        onclick="switchTab(this,'tab-signups')">👥 New User Signups (<?= count($recentSignups) ?>)</button>
    </div>

    <!-- Newsletter Subscribers -->
    <div id="tab-subs" class="panel active">
      <div class="card">
        <table>
          <thead><tr><th>#</th><th>Email</th><th>Status</th><th>Subscribed On</th></tr></thead>
          <tbody>
          <?php foreach ($subscribers as $i => $sub): ?>
          <tr>
            <td style="color:var(--muted);font-size:.8rem;"><?= $i+1 ?></td>
            <td style="font-weight:500;"><?= sanitize($sub['email']) ?></td>
            <td><span style="padding:3px 10px;border-radius:50px;font-size:.72rem;font-weight:700;background:<?=$sub['is_active']?'#dcfce7':'#fee2e2'?>;color:<?=$sub['is_active']?'#166534':'#991b1b'?>;"><?=$sub['is_active']?'Active':'Unsubscribed'?></span></td>
            <td style="font-size:.82rem;color:var(--muted);">
              <?= date('M d, Y — h:i A', strtotime($sub['subscribed_at'])) ?>
              <?php if (strtotime($sub['subscribed_at']) > strtotime('-7 days')): ?>
                <span class="new-badge">NEW</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(!$subscribers): ?><tr><td colspan="4" style="text-align:center;padding:40px;color:var(--muted);">No subscribers yet</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Recent User Signups -->
    <div id="tab-signups" class="panel">
      <div style="background:#f0f9ff;border:1px solid #bae6fd;border-radius:10px;padding:14px 18px;margin-bottom:16px;font-size:.85rem;color:#0369a1;">
        <strong>ℹ️ How to know when someone joins:</strong> This table shows everyone who registered on the site. New users in the last 7 days are marked <span class="new-badge">NEW</span>.
      </div>
      <div class="card">
        <table>
          <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Verified</th><th>Joined</th></tr></thead>
          <tbody>
          <?php foreach ($recentSignups as $u): ?>
          <tr>
            <td style="font-weight:600;"><?= sanitize($u['name']) ?></td>
            <td style="color:var(--muted);font-size:.83rem;"><?= sanitize($u['email']) ?></td>
            <td><span style="padding:3px 10px;border-radius:50px;font-size:.72rem;font-weight:700;background:<?=$u['role']==='admin'?'#fee2e2':'#f3f4f6'?>;color:<?=$u['role']==='admin'?'#991b1b':'#374151'?>;"><?=ucfirst($u['role'])?></span></td>
            <td><?=$u['email_verified']?'<span style="color:#16a34a;font-size:.82rem;font-weight:600;">✓ Yes</span>':'<span style="color:var(--muted);font-size:.82rem;">No</span>'?></td>
            <td style="font-size:.82rem;color:var(--muted);">
              <?= date('M d, Y — h:i A', strtotime($u['created_at'])) ?>
              <?php if (strtotime($u['created_at']) > strtotime('-7 days')): ?>
                <span class="new-badge">NEW</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if(!$recentSignups): ?><tr><td colspan="5" style="text-align:center;padding:40px;color:var(--muted);">No users yet</td></tr><?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>

<script>
function switchTab(btn, panelId) {
  document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
  document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById(panelId).classList.add('active');
}
</script>
</body></html>
