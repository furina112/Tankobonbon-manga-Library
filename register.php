<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'dbconfig.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . (($_SESSION['role'] ?? '') === 'owner' ? 'owner_index.php' : 'customers_index.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first    = trim($_POST['first_name'] ?? '');
    $last     = trim($_POST['last_name'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($first === '' || $last === '' || $email === '') {
        $error = 'Please fill in all required fields!';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters!';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $error = 'Password must contain at least one uppercase letter!';
    } elseif (!preg_match('/[a-z]/', $password)) {
        $error = 'Password must contain at least one lowercase letter!';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $error = 'Password must contain at least one number!';
    } else {
        $c = $pdo->prepare("SELECT customer_id FROM customers WHERE email = ?");
        $c->execute([$email]);

        if ($c->fetch()) {
            $error = 'That email is already registered!';
        } else {
            $pdo->prepare("INSERT INTO customers (full_name, email, password) VALUES (?,?,?)")
                ->execute([$first . ' ' . $last, $email, password_hash($password, PASSWORD_DEFAULT)]);
            header("Location: login.php?registered=1");
            exit;
        }
    }
}

$cartCount = array_sum($_SESSION['cart'] ?? []);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Register - Tankobonbon Manga Library</title>
  <link rel="icon" href="images/logo.png">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    :root { --yellow:#ffc107; --yellow-dark:#e0a800; --text-dark:#2b2b2b; }
    * { box-sizing:border-box; }
    body { font-family:Arial,sans-serif; background:#f4f4f4; margin:0; min-height:100vh; display:flex; flex-direction:column; }

    .topbar { display:flex; justify-content:space-between; align-items:center; background:var(--yellow); color:var(--text-dark);
              padding:14px 24px; position:sticky; top:0; z-index:100; box-shadow:0 2px 8px rgba(0,0,0,.2); }
    .topbar a { color:var(--text-dark); text-decoration:none; font-weight:bold; }
    .topbar a:hover { text-decoration:underline; }
    .brand { display:flex; align-items:center; gap:12px; }
    .brand h1 { margin:0; font-size:22px; }
    .logo { width:52px; height:52px; border-radius:50%; object-fit:cover; }

    .main { flex:1; display:flex; justify-content:center; align-items:center; padding:40px 20px; }
    .card { background:#fff; border:1px solid #ddd; border-radius:8px; padding:32px; width:100%; max-width:380px;
            text-align:center; box-shadow:0 2px 8px rgba(0,0,0,.08); }
    .card img { width:80px; height:80px; border-radius:50%; object-fit:cover; }
    .card h2 { margin:10px 0 18px; }
    .card input { width:100%; padding:11px; margin:6px 0; border:1px solid #ccc; border-radius:4px; font-size:14px; }
    .card input:focus { outline:none; border-color:var(--yellow); box-shadow:0 0 0 2px rgba(255,193,7,.3); }
    .row { display:flex; gap:8px; }
    .card button { width:100%; padding:12px; margin-top:12px; background:var(--yellow); color:var(--text-dark);
                   border:none; border-radius:6px; font-weight:bold; font-size:15px; cursor:pointer; }
    .card button:hover { background:var(--yellow-dark); }
    .card p { font-size:14px; margin:14px 0 0; }
    .card a { color:var(--text-dark); font-weight:bold; }
    .err { background:#f8d7da; color:#842029; padding:10px; border-radius:4px; font-size:14px !important; }
    .hint { color:#777; font-size:12px !important; margin:4px 0 0 !important; text-align:left; }

    .footer { background:var(--yellow); color:var(--text-dark); text-align:center; padding:30px 20px; }
    .footer img { width:70px; height:70px; border-radius:50%; margin-bottom:8px; }
    .footer h1 { margin:0 0 8px; font-size:22px; }
    .footer h3 { margin:0 0 14px; font-weight:normal; }
    .socials { display:flex; justify-content:center; gap:14px; }
    .socials a { width:42px; height:42px; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,.12);
                 color:var(--text-dark); border-radius:50%; font-size:18px; text-decoration:none; transition:background .2s, transform .2s; }
    .socials a:hover { background:var(--text-dark); color:var(--yellow); transform:translateY(-3px); }
    .copy { margin:18px 0 0; font-size:13px; opacity:.8; }
  </style>
</head>
<body>

  <div class="topbar">
    <a href="customers_index.php" class="brand">
      <img src="images/logo.png" alt="Tankobonbon logo" class="logo">
      <h1>Tankobonbon Manga Library</h1>
    </a>
    <div>
      <a href="customers_index.php">← Shop</a> |
      <a href="cart.php">🛒 Cart (<?= $cartCount ?>)</a> |
      <a href="login.php">Login</a> / <a href="register.php">Register</a>
    </div>
  </div>

  <div class="main">
    <form method="post" class="card">
      <img src="images/logo.png" alt="logo">
      <h2>Create account</h2>
      <?php if ($error): ?><p class="err"><?= htmlspecialchars($error) ?></p><?php endif; ?>
      <div class="row">
        <input name="first_name" placeholder="First name" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
        <input name="last_name" placeholder="Last name" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
      </div>
      <input name="email" type="email" placeholder="Email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      <input name="password" type="password" placeholder="Password" required>
      <p class="hint">At least 8 characters, with an uppercase letter, a lowercase letter and a number.</p>
      <button type="submit">Register</button>
      <p>Already have an account? <a href="login.php">Login</a></p>
    </form>
  </div>

  <div class="footer">
    <img src="images/logo.png" alt="Tankobonbon logo">
    <h1>Tankobonbon Manga Library</h1>
    <h3>Contact us</h3>
    <div class="socials">
      <a href="mailto:library@tankobonbon.com" title="Email"><i class="fa-solid fa-envelope"></i></a>
      <a href="tel:+639524673152" title="Call us"><i class="fa-solid fa-phone"></i></a>
      <a href="https://facebook.com/YOUR_PAGE" target="_blank" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
      <a href="https://instagram.com/YOUR_HANDLE" target="_blank" title="Instagram"><i class="fa-brands fa-instagram"></i></a>
    </div>
    <p class="copy">&copy; 2026 Tankobonbon Manga Library</p>
  </div>

</body>
</html>
