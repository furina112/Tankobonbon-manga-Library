<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'dbconfig.php';

$loggedIn  = isset($_SESSION['user_id']);
$cartCount = array_sum($_SESSION['cart'] ?? []);

$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare("SELECT * FROM books WHERE book_id = ?");
$s->execute([$id]);
$b = $s->fetch(PDO::FETCH_ASSOC);

if (!$b) {
    echo "Book not found. <a href='customers_index.php'>Back to shop</a>";
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($b['title']) ?> - Tankobonbon</title>
  <link rel="icon" href="images/logo.png">
  <style>
  :root { --yellow:#ffc107; --yellow-dark:#e0a800; --text-dark:#2b2b2b; }
  * { box-sizing:border-box; }
  body { font-family:Arial,sans-serif; background:#f4f4f4; margin:0; }

  .topbar { display:flex; justify-content:space-between; align-items:center; background:var(--yellow);
            padding:14px 24px; position:sticky; top:0; z-index:100; box-shadow:0 2px 8px rgba(0,0,0,.2); }
  .topbar a { color:var(--text-dark); text-decoration:none; font-weight:bold; }
  .brand { display:flex; align-items:center; gap:12px; }
  .brand h1 { margin:0; font-size:22px; }
  .logo { width:52px; height:52px; border-radius:50%; object-fit:cover; }

  .wrap { max-width:1200px; margin:40px auto; padding:0 24px; }
  .back { display:inline-block; margin-bottom:18px; color:var(--text-dark); font-weight:bold; font-size:18px; text-decoration:none; }
  .back:hover { text-decoration:underline; }

  .detail { display:flex; gap:50px; background:#fff; border:1px solid #ddd; border-radius:8px; padding:40px; }
  .detail img, .detail .noimg { width:380px; height:560px; object-fit:cover; border-radius:6px; background:#ddd; flex-shrink:0; }
  .detail h2 { font-size:38px; margin:0 0 10px; }
  .detail p { font-size:18px; line-height:1.6; }
  .author { color:#777; font-size:20px; margin:0 0 20px; }
  .price { font-size:38px; font-weight:bold; margin:24px 0; }
  .stock { color:#777; font-size:17px; margin-bottom:24px; }

  .btn { padding:16px 44px; background:var(--yellow); color:var(--text-dark); border:none; border-radius:6px;
         font-weight:bold; font-size:18px; cursor:pointer; }
  .btn:hover { background:var(--yellow-dark); }
  .btn:disabled { background:#ccc; color:#777; cursor:not-allowed; }

  @media (max-width:800px) {
    .detail { flex-direction:column; padding:24px; }
    .detail img, .detail .noimg { width:100%; height:auto; }
  }
</style>
</head>
<body>

  <div class="topbar">
    <a href="customers_index.php" class="brand">
      <img src="images/logo.png" alt="logo" class="logo"><h1>Tankobonbon Manga Library</h1>
    </a>
    <div>
      <a href="cart.php">🛒 Cart (<?= $cartCount ?>)</a> |
      <?php if ($loggedIn): ?>
        Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>! | <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php">Login</a> / <a href="register.php">Register</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="wrap">
    <a class="back" href="customers_index.php">← Back to books</a>

    <div class="detail">
      <?php if (!empty($b['cover'])): ?>
        <img src="images/<?= htmlspecialchars($b['cover']) ?>" alt="<?= htmlspecialchars($b['title']) ?>">
      <?php else: ?>
        <div class="noimg"></div>
      <?php endif; ?>

      <div>
        <h2><?= htmlspecialchars($b['title']) ?></h2>
        <p class="author">by <?= htmlspecialchars($b['author']) ?></p>
        <p><?= nl2br(htmlspecialchars($b['description'] ?? '')) ?></p>
        <div class="price">₱<?= number_format($b['price'], 2) ?></div>
        <div class="stock"><?= (int)$b['stock_quantity'] ?> in stock</div>

        <?php if ($b['stock_quantity'] > 0): ?>
          <form method="post" action="cart_action.php">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="book_id" value="<?= (int)$b['book_id'] ?>">
            <button class="btn" type="submit">Add to Cart</button>
          </form>
        <?php else: ?>
          <button class="btn" disabled>Out of Stock</button>
        <?php endif; ?>
      </div>
    </div>
  </div>

</body>
</html>
