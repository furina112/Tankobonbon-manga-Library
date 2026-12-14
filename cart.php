<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'dbconfig.php';

$loggedIn  = isset($_SESSION['user_id']);
$cart      = $_SESSION['cart'] ?? [];
$cartCount = array_sum($cart);
$items     = [];
$total     = 0;

if ($cart) {
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id IN ($placeholders)");
    $stmt->execute($ids);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
        $b['qty']      = $cart[$b['book_id']];
        $b['subtotal'] = $b['qty'] * $b['price'];
        $total        += $b['subtotal'];
        $items[]       = $b;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Your Cart - Tankobonbon Manga Library</title>
  <link rel="icon" href="images/logo.png">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    :root {
      --yellow: #ffc107;
      --yellow-dark: #e0a800;
      --text-dark: #2b2b2b;
    }
    * { box-sizing: border-box; }
    body {
      font-family: Arial, sans-serif;
      background: #f4f4f4;
      margin: 0;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }

    /* TOPBAR */
    .topbar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: var(--yellow);
      color: var(--text-dark);
      padding: 14px 24px;
      position: sticky;
      top: 0;
      z-index: 100;
      box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
    .topbar a { color: var(--text-dark); text-decoration: none; font-weight: bold; }
    .topbar a:hover { text-decoration: underline; }
    .brand { display: flex; align-items: center; gap: 12px; }
    .brand h1 { margin: 0; font-size: 22px; }
    .logo { width: 52px; height: 52px; border-radius: 50%; object-fit: cover; }

    /* PAGE LAYOUT */
    .wrap {
      flex: 1;
      width: 100%;
      max-width: 1100px;
      margin: 30px auto;
      padding: 0 20px;
    }
    .wrap h2 { margin: 0 0 20px; }

    .layout {
      display: grid;
      grid-template-columns: 1fr 320px;
      gap: 24px;
      align-items: start;
    }

    /* CART ITEMS */
    .item {
      display: flex;
      align-items: center;
      gap: 16px;
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 14px;
      margin-bottom: 12px;
    }
    .item img, .item .noimg {
      width: 80px;
      height: 115px;
      object-fit: cover;
      border-radius: 4px;
      background: #ddd;
      flex-shrink: 0;
    }
    .info { flex: 1; }
    .info h3 { margin: 0 0 4px; font-size: 16px; }
    .info p { margin: 0 0 10px; color: #777; font-size: 14px; }

    .qty-form { display: flex; align-items: center; gap: 8px; }
    .qty-form input[type=number] {
      width: 64px;
      padding: 6px;
      border: 1px solid #ccc;
      border-radius: 4px;
    }
    .qty-form button {
      padding: 7px 12px;
      background: var(--yellow);
      color: var(--text-dark);
      border: none;
      border-radius: 4px;
      font-weight: bold;
      cursor: pointer;
    }
    .qty-form button:hover { background: var(--yellow-dark); }

    .stock-note { font-size: 12px; color: #999; margin-top: 6px; }

    .sub-col { text-align: right; min-width: 100px; }
    .sub { font-weight: bold; font-size: 18px; margin-bottom: 10px; }
    .remove-btn {
      background: none;
      border: none;
      color: #c0392b;
      cursor: pointer;
      font-size: 14px;
    }
    .remove-btn:hover { text-decoration: underline; }

    /* SUMMARY */
    .summary {
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 20px;
      position: sticky;
      top: 100px;
    }
    .summary h3 { margin: 0 0 16px; }
    .sum-row { display: flex; justify-content: space-between; margin-bottom: 10px; color: #555; }
    .sum-total {
      display: flex;
      justify-content: space-between;
      border-top: 1px solid #ddd;
      padding-top: 14px;
      margin-top: 14px;
      font-size: 20px;
      font-weight: bold;
    }
    .btn {
      display: block;
      width: 100%;
      text-align: center;
      padding: 12px;
      margin-top: 16px;
      background: var(--yellow);
      color: var(--text-dark);
      border: none;
      border-radius: 6px;
      font-weight: bold;
      font-size: 15px;
      text-decoration: none;
      cursor: pointer;
    }
    .btn:hover { background: var(--yellow-dark); }
    .btn.secondary { background: #eee; }
    .btn.secondary:hover { background: #ddd; }
    .login-note { font-size: 13px; color: #777; text-align: center; margin-top: 10px; }

    /* EMPTY CART */
    .empty {
      text-align: center;
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 60px 20px;
    }
    .empty i { font-size: 48px; color: #ccc; margin-bottom: 14px; }
    .empty p { color: #777; margin-bottom: 20px; }
    .empty .btn { display: inline-block; width: auto; padding: 12px 28px; }

    /* FOOTER */
    .footer {
      background: var(--yellow);
      color: var(--text-dark);
      text-align: center;
      padding: 30px 20px;
      margin-top: 40px;
    }
    .footer img { width: 70px; height: 70px; border-radius: 50%; margin-bottom: 8px; }
    .footer h1 { margin: 0 0 8px; font-size: 22px; }
    .footer h3 { margin: 0 0 14px; font-weight: normal; }
    .socials { display: flex; justify-content: center; gap: 14px; }
    .socials a {
      width: 42px;
      height: 42px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(0,0,0,0.12);
      color: var(--text-dark);
      border-radius: 50%;
      font-size: 18px;
      text-decoration: none;
      transition: background 0.2s, transform 0.2s;
    }
    .socials a:hover { background: var(--text-dark); color: var(--yellow); transform: translateY(-3px); }
    .copy { margin: 18px 0 0; font-size: 13px; opacity: 0.8; }

    /* RESPONSIVE */
    @media (max-width: 800px) {
      .layout { grid-template-columns: 1fr; }
      .summary { position: static; }
      .item { flex-wrap: wrap; }
    }
    .clear-form { margin-top: 8px; }
.clear-btn {
  width: 100%;
  padding: 12px;
  background: #fff;
  color: #c0392b;
  border: 2px solid #c0392b;
  border-radius: 6px;
  font-weight: bold;
  font-size: 14px;
  cursor: pointer;
  transition: background 0.2s, color 0.2s;
}
.clear-btn:hover {
  background: #c0392b;
  color: #fff;
}
  </style>
</head>
<body>



  <div class="topbar">
    <a href="customers_index.php" class="brand">
      <img src="images/logo.png" alt="Tankobonbon logo" class="logo">
      <h1>Tankobonbon Manga Library</h1>
    </a>
    <div>
      <a href="customers_index.php">← Keep shopping</a> |
      <a href="cart.php">🛒 Cart (<?= $cartCount ?>)</a> |
      <?php if ($loggedIn): ?>
        Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>! | <a href="logout.php">Logout</a>
      <?php else: ?>
        <a href="login.php">Login</a> / <a href="register.php">Register</a>
      <?php endif; ?>
    </div>
  </div>

  <div class="wrap">
    <h2>🛒 Your Cart</h2>

    <?php if (!$items): ?>

      <div class="empty">
        <i class="fa-solid fa-cart-shopping"></i>
        <p>Your cart is empty.</p>
        <a href="customers_index.php" class="btn">Browse books</a>
      </div>

    <?php else: ?>

      <div class="layout">

   
      
        <div>
          <?php foreach ($items as $b): ?>
            <div class="item">
              <?php if (!empty($b['cover'])): ?>
                <img src="images/<?= htmlspecialchars($b['cover']) ?>" alt="<?= htmlspecialchars($b['title']) ?>">
              <?php else: ?>
                <div class="noimg"></div>
              <?php endif; ?>

              <div class="info">
                <h3><?= htmlspecialchars($b['title']) ?></h3>
                <p><?= htmlspecialchars($b['author']) ?> · ₱<?= number_format($b['price'], 2) ?> each</p>

                <form method="post" action="cart_action.php" class="qty-form">
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="book_id" value="<?= $b['book_id'] ?>">
                  <input type="number" name="quantity" value="<?= $b['qty'] ?>" min="1" max="<?= $b['stock_quantity'] ?>">
                  <button type="submit">Update</button>
                </form>
                <div class="stock-note"><?= $b['stock_quantity'] ?> in stock</div>
              </div>

              <div class="sub-col">
                <div class="sub">₱<?= number_format($b['subtotal'], 2) ?></div>
                <form method="post" action="cart_action.php">
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="book_id" value="<?= $b['book_id'] ?>">
                  <button type="submit" class="remove-btn"><i class="fa-solid fa-trash"></i> Remove</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>

          <form method="post" action="cart_action.php" class="clear-form"
      onsubmit="return confirm('Remove all books from your cart?');">
  <input type="hidden" name="action" value="clear">
  <button type="submit" class="clear-btn"><i class="fa-solid fa-trash"></i> Clear entire cart</button>
</form>
        </div>

      
    
        <div class="summary">
          <h3>Order Summary</h3>
          <div class="sum-row"><span>Items</span><span><?= $cartCount ?></span></div>
          <div class="sum-row"><span>Subtotal</span><span>₱<?= number_format($total, 2) ?></span></div>
          <div class="sum-total"><span>Total</span><span>₱<?= number_format($total, 2) ?></span></div>

          <?php if ($loggedIn): ?>
            <a href="checkout.php" class="btn">Proceed to Checkout</a>
          <?php else: ?>
            <a href="login.php" class="btn">Login to Checkout</a>
            <p class="login-note">Your cart will be saved while you log in.</p>
          <?php endif; ?>
          <a href="customers_index.php" class="btn secondary">Continue Shopping</a>
        </div>

      </div>

    <?php endif; ?>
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
