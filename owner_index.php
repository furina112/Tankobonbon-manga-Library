

<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'dbconfig.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'owner') {
    header("Location: login.php");
    exit;
}
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }

$page = basename($_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Owner - Tankobonbon Manga Library</title>
  <link rel="icon" href="images/logo.png">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    :root { --yellow:#ffc107; --yellow-dark:#e0a800; --text-dark:#2b2b2b; }
    * { box-sizing:border-box; }
    body { font-family:Arial,sans-serif; background:#f4f4f4; margin:0; color:var(--text-dark); min-height:100vh; display:flex; flex-direction:column; }

    .topbar { display:flex; justify-content:space-between; align-items:center; background:var(--yellow); padding:12px 24px; position:sticky; top:0; z-index:100; box-shadow:0 2px 8px rgba(0,0,0,.2); }
    .brand { display:flex; align-items:center; gap:12px; text-decoration:none; color:var(--text-dark); }
    .brand h1 { margin:0; font-size:20px; }
    .brand small { display:block; font-size:12px; font-weight:normal; opacity:.75; }
    .logo { width:46px; height:46px; border-radius:50%; object-fit:cover; }
    .nav a { color:var(--text-dark); text-decoration:none; font-weight:bold; padding:8px 12px; border-radius:6px; }
    .nav a:hover, .nav a.active { background:rgba(0,0,0,.12); }

    .wrap { flex:1; width:100%; max-width:1150px; margin:28px auto; padding:0 20px; }
    h2 { margin:0 0 16px; }
    .muted { color:#777; }

    .stats { display:grid; grid-template-columns:repeat(4,1fr); gap:16px; margin-bottom:24px; }
    .stat { background:#fff; border:1px solid #ddd; border-radius:8px; padding:18px; }
    .stat b { display:block; font-size:26px; margin-bottom:4px; }
    .stat span { color:#777; font-size:14px; }

    .box { background:#fff; border:1px solid #ddd; border-radius:8px; padding:20px; margin-bottom:24px; overflow-x:auto; }
    .box h3 { margin:0 0 14px; }
    table { width:100%; border-collapse:collapse; }
    th, td { padding:10px; text-align:left; border-bottom:1px solid #eee; font-size:14px; vertical-align:top; }
    th { font-size:12px; text-transform:uppercase; color:#777; }

    .badge { display:inline-block; padding:3px 12px; border-radius:12px; background:var(--yellow); font-size:12px; font-weight:bold; }
    .badge.cancelled { background:#f8d7da; }
    .badge.delivered { background:#d4edda; }

    .btn { padding:8px 14px; background:var(--yellow); color:var(--text-dark); border:none; border-radius:4px; font-weight:bold; cursor:pointer; text-decoration:none; font-size:14px; display:inline-block; }
    .btn:hover { background:var(--yellow-dark); }
    .btn.danger { background:#fff; color:#c0392b; border:1px solid #c0392b; }
    .btn.danger:hover { background:#c0392b; color:#fff; }

    input, select, textarea { padding:8px; border:1px solid #ccc; border-radius:4px; font-family:inherit; font-size:14px; }
    .msg { padding:12px; border-radius:6px; margin-bottom:16px; }
    .msg.ok { background:#d4edda; color:#155724; }
    .msg.err { background:#f8d7da; color:#842029; }
    .tabs a { display:inline-block; padding:6px 14px; margin:0 6px 8px 0; border-radius:16px; background:#fff; border:1px solid #ddd; color:var(--text-dark); text-decoration:none; font-size:13px; font-weight:bold; }
    .tabs a.active { background:var(--yellow); border-color:var(--yellow); }
    .items { margin:0; padding-left:16px; color:#555; }
    .addform { display:grid; grid-template-columns:repeat(3,1fr); gap:10px; }
    .addform textarea { grid-column:1 / -1; }

    .footer { background:var(--yellow); text-align:center; padding:30px 20px; margin-top:50px; }
    .footer img { width:70px; height:70px; border-radius:50%; margin-bottom:8px; }
    .footer h1 { margin:0 0 8px; font-size:22px; }
    .footer h3 { margin:0 0 14px; font-weight:normal; }
    .socials { display:flex; justify-content:center; gap:14px; }
    .socials a { width:42px; height:42px; display:flex; align-items:center; justify-content:center; background:rgba(0,0,0,.12); color:var(--text-dark); border-radius:50%; font-size:18px; text-decoration:none; transition:background .2s, transform .2s; }
    .socials a:hover { background:var(--text-dark); color:var(--yellow); transform:translateY(-3px); }
    .copy { margin:18px 0 0; font-size:13px; opacity:.8; }

    @media (max-width:800px) {
      .stats { grid-template-columns:repeat(2,1fr); }
      .addform { grid-template-columns:1fr; }
      .topbar { flex-direction:column; gap:8px; }
    }
  </style>
</head>
<body>
  <div class="topbar">
    <a href="owner_index.php" class="brand">
      <img src="images/logo.png" alt="Tankobonbon logo" class="logo">
      <h1>Tankobonbon Manga Library<small>Owner Dashboard</small></h1>
    </a>
    <div class="nav">
      <a href="owner_index.php" class="<?= $page === 'owner_index.php' ? 'active' : '' ?>">Dashboard</a>
      <a href="owner_orders.php" class="<?= $page === 'owner_orders.php' ? 'active' : '' ?>">Orders</a>
      <a href="owner_books.php" class="<?= $page === 'owner_books.php' ? 'active' : '' ?>">Inventory</a>
      <a href="customers_index.php" target="_blank">View shop</a>
      <a href="logout.php">Logout</a>
    </div>
  </div>
  <div class="wrap">

<?php if (!defined('OWNER_SUB')):

$pending = $pdo->query("SELECT o.*, c.full_name FROM orders o
                        JOIN customers c ON o.customer_id = c.customer_id
                        WHERE o.order_status = 'pending'
                        ORDER BY o.order_id DESC")->fetchAll(PDO::FETCH_ASSOC);
$sales   = $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE order_status = 'delivered'")->fetchColumn();
$titles  = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$low     = $pdo->query("SELECT * FROM books WHERE stock_quantity <= 5 ORDER BY stock_quantity ASC")->fetchAll(PDO::FETCH_ASSOC);
$best    = $pdo->query("SELECT b.title, SUM(oi.quantity) AS sold
                        FROM order_items oi
                        JOIN orders o ON oi.order_id = o.order_id
                        JOIN books b ON oi.book_id = b.book_id
                        WHERE o.order_status <> 'cancelled'
                        GROUP BY b.book_id, b.title
                        ORDER BY sold DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?> </h2>

<div class="stats">
  <div class="stat"><b><?= count($pending) ?></b><span>Pending orders</span></div>
  <div class="stat"><b>₱<?= number_format($sales, 2) ?></b><span>Total sales (delivered)</span></div>
  <div class="stat"><b><?= (int)$titles ?></b><span>Book titles</span></div>
  <div class="stat"><b><?= count($low) ?></b><span>Low stock alerts</span></div>
</div>
<div class="footer">
  <img src="images/logo.png" alt="Tankobonbon logo">
  <h1>Tankobonbon Manga Library</h1>
  <h3>Contact us</h3>
  <div class="socials">
    <!-- Email -->
    <a href="mailto:library@tankobonbon.com" title="Email"><i class="fa-solid fa-envelope"></i></a>
    <!-- Phone -->
    <a href="tel:+639524673152" title="Call us"><i class="fa-solid fa-phone"></i></a>
    <!-- Facebook: real link from your first footer -->
    <a href="https://www.facebook.com/tankobonbon" target="_blank" rel="noopener" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
    <!-- Instagram: removed the long ?fbclid=... tracking part, it isn't needed -->
    <a href="https://www.instagram.com/tankobonbon" target="_blank" rel="noopener" title="Instagram"><i class="fa-brands fa-instagram"></i></a>
  </div>
<div class="box">
  <h3> Pending Orders</h3>
  <?php if (!$pending): ?>
    <p class="muted">No pending orders right now.</p>
  <?php else: ?>
    <table>
      <tr><th>Order</th><th>Customer</th><th>Date</th><th>Total</th><th></th></tr>
      <?php foreach ($pending as $o): ?>
        <tr>
          <td>#<?= (int)$o['order_id'] ?></td>
          <td><?= htmlspecialchars($o['full_name']) ?></td>
          <td><?= htmlspecialchars($o['order_date']) ?></td>
          <td>₱<?= number_format($o['total_amount'], 2) ?></td>
          <td><a class="btn" href="owner_orders.php?status=pending">Process</a></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>

<div class="box">
  <h3> Low Stock (5 or less)</h3>
  <?php if (!$low): ?>
    <p class="muted">All books are well stocked.</p>
  <?php else: ?>
    <table>
      <tr><th>Title</th><th>Author</th><th>Stock left</th></tr>
      <?php foreach ($low as $b): ?>
        <tr>
          <td><?= htmlspecialchars($b['title']) ?></td>
          <td><?= htmlspecialchars($b['author']) ?></td>
          <td><b><?= (int)$b['stock_quantity'] ?></b></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>

<div class="box">
  <h3> Best Sellers</h3>
  <?php if (!$best): ?>
    <p class="muted">No sales yet.</p>
  <?php else: ?>
    <table>
      <tr><th>Title</th><th>Copies sold</th></tr>
      <?php foreach ($best as $b): ?>
        <tr><td><?= htmlspecialchars($b['title']) ?></td><td><?= (int)$b['sold'] ?></td></tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>


  <!-- Year updates automatically -->
  <p class="copy">&copy; <?= date('Y') ?> Tankobonbon Manga Library</p>
</div>

<?php require 'owner_footer.php'; endif; ?>
