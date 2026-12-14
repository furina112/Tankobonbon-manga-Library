<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'dbconfig.php';

if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }

$uid       = (int)$_SESSION['user_id'];
$cartCount = array_sum($_SESSION['cart'] ?? []);
$id        = (int)($_GET['id'] ?? 0);
$order     = null;
$items     = [];
$orders    = [];

if ($id > 0) {
    $s = $pdo->prepare("SELECT * FROM orders WHERE order_id = ? AND customer_id = ?");
    $s->execute([$id, $uid]);
    $order = $s->fetch(PDO::FETCH_ASSOC);

    if (!$order) { header("Location: orders.php"); exit; }

    $i = $pdo->prepare("SELECT oi.quantity, oi.unit_price, b.title, b.author, b.cover
                        FROM order_items oi
                        JOIN books b ON oi.book_id = b.book_id
                        WHERE oi.order_id = ?");
    $i->execute([$id]);
    $items = $i->fetchAll(PDO::FETCH_ASSOC);
} else {
    $s = $pdo->prepare("SELECT * FROM orders WHERE customer_id = ? ORDER BY order_id DESC");
    $s->execute([$uid]);
    $orders = $s->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Orders - Tankobonbon Manga Library</title>
  <link rel="icon" href="images/logo.png">
  <style>
    :root { --yellow:#ffc107; --yellow-dark:#e0a800; --text-dark:#2b2b2b; }
    * { box-sizing:border-box; }
    body { font-family:Arial,sans-serif; background:#f4f4f4; margin:0; }
    .topbar { display:flex; justify-content:space-between; align-items:center; background:var(--yellow);
              padding:14px 24px; position:sticky; top:0; z-index:100; box-shadow:0 2px 8px rgba(0,0,0,.2); }
    .topbar a { color:var(--text-dark); text-decoration:none; font-weight:bold; }
    .topbar a:hover { text-decoration:underline; }
    .brand { display:flex; align-items:center; gap:12px; }
    .brand h1 { margin:0; font-size:22px; }
    .logo { width:52px; height:52px; border-radius:50%; object-fit:cover; }
    .wrap { max-width:800px; margin:30px auto; padding:0 20px; }
    .box { background:#fff; border:1px solid #ddd; border-radius:8px; padding:24px; margin-bottom:16px; }
    .success { text-align:center; }
    .success h2 { margin:0 0 8px; }
    .item { display:flex; align-items:center; gap:14px; padding:12px 0; border-bottom:1px solid #eee; }
    .item:last-child { border-bottom:none; }
    .item img, .item .noimg { width:50px; height:72px; object-fit:cover; border-radius:4px; background:#ddd; flex-shrink:0; }
    .item .info { flex:1; }
    .item .info b { display:block; }
    .item .info span { color:#777; font-size:14px; }
    .total { display:flex; justify-content:space-between; font-size:20px; font-weight:bold; margin-top:14px; }
    .badge { display:inline-block; padding:3px 12px; border-radius:12px; background:var(--yellow); font-size:13px; font-weight:bold; }
    .btn { display:inline-block; margin-top:16px; padding:12px 28px; background:var(--yellow); color:var(--text-dark);
           border-radius:6px; text-decoration:none; font-weight:bold; }
    .btn:hover { background:var(--yellow-dark); }
    table { width:100%; border-collapse:collapse; }
    th, td { padding:12px; text-align:left; border-bottom:1px solid #eee; }
    th { font-size:12px; text-transform:uppercase; color:#777; }
    td a { color:var(--text-dark); font-weight:bold; }
    .empty { text-align:center; color:#777; padding:40px 0; }
    .track { display:flex; justify-content:space-between; margin:20px 0 4px; }
.track .step { flex:1; text-align:center; font-size:13px; color:#aaa; position:relative; }
.track .step::before { content:''; display:block; width:18px; height:18px; border-radius:50%; background:#ddd; margin:0 auto 6px; }
.track .step.done { color:var(--text-dark); font-weight:bold; }
.track .step.done::before { background:var(--yellow); }
  </style>
</head>
<body>

  <div class="topbar">
    <a href="customers_index.php" class="brand">
      <img src="images/logo.png" alt="logo" class="logo"><h1>Tankobonbon Manga Library</h1>
    </a>
    <div>
      <a href="customers_index.php">Shop</a> |
      <a href="cart.php">🛒 Cart (<?= $cartCount ?>)</a> |
      <a href="orders.php">My Orders</a> |
      Welcome, <?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>! | <a href="logout.php">Logout</a>
    </div>
  </div>

  <div class="wrap">

  <?php if ($order): ?>

    <div class="box success">
      <h2> Order Placed!</h2>
      <p>Thank you! Your order <b>#<?= (int)$order['order_id'] ?></b> is now
      <?php
$steps = ['pending','processing','shipped','delivered'];
$current = array_search($order['order_status'], $steps);
?>
<?php if ($order['order_status'] === 'cancelled'): ?>
  <p><span class="badge" style="background:#f8d7da;">cancelled</span></p>
<?php else: ?>
  <div class="track">
    <?php foreach ($steps as $i => $st): ?>
      <div class="step <?= ($current !== false && $i <= $current) ? 'done' : '' ?>"><?= ucfirst($st) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
         <span class="badge"><?= htmlspecialchars($order['order_status']) ?></span></p>
    </div>

    <div class="box">
      <h3 style="margin-top:0;">Items</h3>
      <?php foreach ($items as $it): ?>
        <div class="item">
          <?php if (!empty($it['cover'])): ?>
            <img src="images/<?= htmlspecialchars($it['cover']) ?>" alt="">
          <?php else: ?>
            <div class="noimg"></div>
          <?php endif; ?>
          <div class="info">
            <b><?= htmlspecialchars($it['title']) ?></b>
            <span><?= htmlspecialchars($it['author']) ?> · ₱<?= number_format($it['unit_price'], 2) ?> × <?= (int)$it['quantity'] ?></span>
          </div>
          <div><b>₱<?= number_format($it['unit_price'] * $it['quantity'], 2) ?></b></div>
        </div>
      <?php endforeach; ?>
      <div class="total"><span>Total</span><span>₱<?= number_format($order['total_amount'], 2) ?></span></div>
    </div>

    <a class="btn" href="customers_index.php">Continue shopping</a>
    <a class="btn" href="orders.php" style="background:#eee;">View all orders</a>

  <?php else: ?>

    <h2>My Orders</h2>
    <div class="box">
      <?php if (!$orders): ?>
        <div class="empty">
          <p>You have no orders yet.</p>
          <a class="btn" href="customers_index.php">Browse books</a>
        </div>
      <?php else: ?>
        <table>
          <tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th></tr>
          <?php foreach ($orders as $o): ?>
            <tr>
              <td><a href="orders.php?id=<?= (int)$o['order_id'] ?>">#<?= (int)$o['order_id'] ?></a></td>
              <td><?= htmlspecialchars($o['order_date'] ?? '') ?></td>
              <td>₱<?= number_format($o['total_amount'], 2) ?></td>
              <td><span class="badge"><?= htmlspecialchars($o['order_status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </div>

  <?php endif; ?>

  </div>

</body>
</html>
