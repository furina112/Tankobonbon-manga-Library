<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'dbconfig.php';

if (isset($_SESSION['user_id'])) {
    header("Location: " . (($_SESSION['role'] ?? '') === 'owner' ? 'owner_index.php' : 'customers_index.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT owner_id, full_name, password FROM owner WHERE email = ?");
    $stmt->execute([$email]);
    $owner = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($owner && password_verify($password, $owner['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $owner['owner_id'];
        $_SESSION['full_name'] = $owner['full_name'];
        $_SESSION['role']      = 'owner';
        header("Location: owner_index.php");
        exit;
    }

    $stmt = $pdo->prepare("SELECT customer_id, full_name, password FROM customers WHERE email = ?");
    $stmt->execute([$email]);
    $customer = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($customer && password_verify($password, $customer['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']   = $customer['customer_id'];
        $_SESSION['full_name'] = $customer['full_name'];
        $_SESSION['role']      = 'customer';
        header("Location: customers_index.php");
        exit;
    }

    $error = 'Invalid email or password!';
}

$cartCount = array_sum($_SESSION['cart'] ?? []);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - Tankobonbon Manga Library</title>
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
    .card button { width:100%; padding:12px; margin-top:12px; background:var(--yellow); color:var(--text-dark);
                   border:none; border-radius:6px; font-weight:bold; font-size:15px; cursor:pointer; }
    .card button:hover { background:var(--yellow-dark); }
    .card p { font-size:14px; margin:14px 0 0; }
    .card a { color:var(--text-dark); font-weight:bold; }
    .err { background:#f8d7da; color:#842029; padding:10px; border-radius:4px; font-size:14px !important; }
    .ok  { background:#d4edda; color:#155724; padding:10px; border-radius:4px; font-size:14px !important; }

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
      <h2>Login</h2>
      <?php if ($error): ?><p class="err"><?= htmlspecialchars($error) ?></p><?php endif; ?>
      <?php if (isset($_GET['registered'])): ?><p class="ok">Account created! You can log in now.</p><?php endif; ?>
      <input name="email" type="email" placeholder="Email" required>
      <input name="password" type="password" placeholder="Password" required>
      <button type="submit">Login</button>
      <p>No account? <a href="register.php">Register</a></p>
      <p><a href="customers_index.php">← Browse without logging in</a></p>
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
