<?php
$pageTitle = 'Login';
require_once 'includes/functions.php';

if (isLoggedIn()) { redirect(SITE_URL . '/account.php'); }

$error = '';
$tab = $_GET['tab'] ?? 'login';

// Login
if ($_POST && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        setFlash('success', 'Welcome back, ' . $user['name'] . '!');
        $redirect = $_GET['redirect'] ?? SITE_URL . '/account.php';
        redirect($redirect);
    } else {
        $error = 'Invalid email or password.';
    }
}

// Register
if ($_POST && isset($_POST['register'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['reg_email'] ?? '');
    $password = $_POST['reg_password'] ?? '';
    $confirm = $_POST['reg_confirm'] ?? '';
    if (!$name || !$email || !$password) { $error = 'All fields required.'; $tab = 'register'; }
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $error = 'Invalid email.'; $tab = 'register'; }
    elseif (strlen($password) < 6) { $error = 'Password must be at least 6 characters.'; $tab = 'register'; }
    elseif ($password !== $confirm) { $error = 'Passwords do not match.'; $tab = 'register'; }
    else {
        $db = getDB();
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $db->prepare("INSERT INTO users (name, email, password) VALUES (?,?,?)")->execute([$name, $email, $hash]);
            $userId = $db->lastInsertId();
            $_SESSION['user_id'] = $userId;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_role'] = 'customer';
            setFlash('success', 'Welcome to ShopNest, ' . $name . '!');
            redirect(SITE_URL . '/account.php');
        } catch (PDOException $e) {
            $error = 'Email already registered.'; $tab = 'register';
        }
    }
}

require_once 'includes/header.php';
?>

<div style="background:var(--surface-2);min-height:calc(100vh - 200px);padding:60px 20px;display:flex;align-items:center;justify-content:center;">
  <div class="auth-container" style="width:100%;">
    <div class="auth-logo">
      <a href="<?= SITE_URL ?>" class="logo" style="font-size:2rem;">Shop<span>Nest</span></a>
    </div>

    <?php if ($error): ?>
      <div class="flash flash-error"><i class="fa fa-exclamation-circle"></i><?= sanitize($error) ?></div>
    <?php endif; ?>

    <!-- Tabs -->
    <div style="display:flex;border-bottom:2px solid var(--border);margin-bottom:28px;">
      <button class="tab-btn <?= $tab==='login'?'active':'' ?>" onclick="switchTab('login')" style="flex:1;" data-tab="auth-login">Sign In</button>
      <button class="tab-btn <?= $tab==='register'?'active':'' ?>" onclick="switchTab('register')" style="flex:1;" data-tab="auth-register">Create Account</button>
    </div>

    <!-- Login Form -->
    <div id="auth-login" class="tab-panel <?= $tab==='login'?'active':'' ?>">
      <form method="post">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" placeholder="you@example.com" required autocomplete="email">
        </div>
        <div class="form-group">
          <label class="form-label" style="display:flex;justify-content:space-between;">
            Password <a href="#" style="font-size:.8rem;color:var(--accent);">Forgot?</a>
          </label>
          <input type="password" name="password" class="form-control" placeholder="••••••••" required autocomplete="current-password">
        </div>
        <button type="submit" name="login" class="btn btn-primary btn-lg" style="width:100%;justify-content:center;">
          Sign In <i class="fa fa-arrow-right"></i>
        </button>
        <p class="auth-switch">Don't have an account? <a href="#" onclick="switchTab('register')">Create one</a></p>
      </form>
    </div>

    <!-- Register Form -->
    <div id="auth-register" class="tab-panel <?= $tab==='register'?'active':'' ?>">
      <form method="post">
        <div class="form-group">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control" placeholder="John Doe" required>
        </div>
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input type="email" name="reg_email" class="form-control" placeholder="you@example.com" required>
        </div>
        <div class="form-group">
          <label class="form-label">Password</label>
          <input type="password" name="reg_password" class="form-control" placeholder="Min. 6 characters" required>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="reg_confirm" class="form-control" placeholder="Repeat password" required>
        </div>
        <button type="submit" name="register" class="btn btn-primary btn-lg" style="width:100%;justify-content:center;">
          Create Account <i class="fa fa-arrow-right"></i>
        </button>
        <p class="auth-switch">Already have an account? <a href="#" onclick="switchTab('login')">Sign in</a></p>
      </form>
    </div>
  </div>
</div>

<script>
function switchTab(tab) {
  document.querySelectorAll('.auth-container .tab-btn').forEach(b => b.classList.remove('active'));
  document.querySelectorAll('.auth-container .tab-panel').forEach(p => p.classList.remove('active'));
  document.querySelector('[data-tab="auth-'+tab+'"]').classList.add('active');
  document.getElementById('auth-'+tab).classList.add('active');
}
</script>

<?php require_once 'includes/footer.php'; ?>
