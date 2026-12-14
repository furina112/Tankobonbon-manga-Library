<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'dbconfig.php';

$loggedIn  = isset($_SESSION['user_id']);
$cartCount = array_sum($_SESSION['cart'] ?? []);

$search = trim($_GET['search'] ?? '');

if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM books
                           WHERE title LIKE ? OR author LIKE ?
                           ORDER BY title");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM books");
}
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Tankobonbon Manga Library</title>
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
    }

    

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

    /* BOOK GRID (5 per row) */
    .grid {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 16px;
      padding: 20px;
      max-width: 1200px;
      margin: 0 auto;
    }

    .card {
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 16px;
      text-align: center;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      transition: box-shadow 0.2s, transform 0.2s;
    }
    .card:hover {
      box-shadow: 0 4px 14px rgba(0,0,0,0.15);
      transform: translateY(-3px);
    }

    .card-link { text-decoration: none; color: inherit; }

    .placeholder {
      height: 220px;
      background: #ddd;
      border-radius: 4px;
      margin-bottom: 10px;
    }
    .cover {
      width: 100%;
      height: 220px;
      object-fit: cover;
      border-radius: 4px;
      margin-bottom: 10px;
    }

    .title h3 { font-size: 16px; margin: 8px 0 4px; }
    .author h4 { font-size: 14px; color: #777; font-weight: normal; margin: 0 0 8px; }
    .price p { font-weight: bold; color: var(--text-dark); font-size: 18px; margin: 0 0 12px; }

    /* ADD TO CART */
    .button button {
      width: 100%;
      padding: 10px;
      background: var(--yellow);
      color: var(--text-dark);
      border: none;
      border-radius: 4px;
      font-weight: bold;
      cursor: pointer;
    }
    .button button:hover { background: var(--yellow-dark); }
    .button button:disabled { background: #ccc; color: #777; cursor: not-allowed; }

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
    .socials a:hover {
      background: var(--text-dark);
      color: var(--yellow);
      transform: translateY(-3px);
    }
    .copy { margin: 18px 0 0; font-size: 13px; opacity: 0.8; }
    .searchbar {
  display: flex;
  gap: 8px;
  max-width: 700px;
  margin: 24px auto 0;
  padding: 0 20px;
}
.searchbar input {
  flex: 1;
  padding: 12px 16px;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 15px;
}
.searchbar input:focus {
  outline: none;
  border-color: var(--yellow);
  box-shadow: 0 0 0 2px rgba(255,193,7,.3);
}
.searchbar button {
  padding: 12px 22px;
  background: var(--yellow);
  color: var(--text-dark);
  border: none;
  border-radius: 6px;
  font-weight: bold;
  cursor: pointer;
}
.searchbar button:hover { background: var(--yellow-dark); }
.clear-search {
  align-self: center;
  color: var(--text-dark);
  font-weight: bold;
  text-decoration: none;
}
.result-note { text-align: center; color: #777; margin: 12px 0 0; }

    /* RESPONSIVE */
    @media (max-width: 1000px) { .grid { grid-template-columns: repeat(4, 1fr); } }
    @media (max-width: 800px)  { .grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 550px)  { .grid { grid-template-columns: repeat(2, 1fr); } }
  </style>
</head>
<body>

 

  <div class="topbar">
    <a href="customers_index.php" class="brand">
      <img src="images/logo.png" alt="Tankobonbon logo" class="logo">
      <h1>Tankobonbon Manga Library</h1>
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

 <form method="get" class="searchbar">
  <input type="text" name="search" placeholder="Search by title or author..." value="<?= htmlspecialchars($search) ?>">
  <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Search</button>
  <?php if ($search !== ''): ?>
    <a href="customers_index.php" class="clear-search">Clear</a>
  <?php endif; ?>
</form>

<?php if ($search !== ''): ?>
  <p class="result-note"><?= count($books) ?> result(s) for "<?= htmlspecialchars($search) ?>"</p>
<?php endif; ?>

  <div class="grid">
    <?php foreach ($books as $b): ?>
      <div class="card">
        <a href="book_details.php?id=<?= $b['book_id'] ?>" class="card-link">
          <?php if (!empty($b['cover'])): ?>
            <img src="images/<?= htmlspecialchars($b['cover']) ?>" alt="<?= htmlspecialchars($b['title']) ?>" class="cover">
          <?php else: ?>
            <div class="placeholder"></div>
          <?php endif; ?>
          <div class="title"><h3><?= htmlspecialchars($b['title']) ?></h3></div>
          <div class="author"><h4><?= htmlspecialchars($b['author']) ?></h4></div>
          <div class="price"><p>₱<?= number_format($b['price'], 2) ?></p></div>
        </a>

        <div class="button">
          <?php if ($b['stock_quantity'] > 0): ?>
            <form method="post" action="cart_action.php">
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="book_id" value="<?= $b['book_id'] ?>">
              <button type="submit">Add to Cart</button>
            </form>
          <?php else: ?>
            <button type="button" disabled>Out of Stock</button>
          <?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>


      <?php if (!$books): ?>
  <p style="grid-column:1/-1; text-align:center; color:#777;">No books found. Try another title or author.</p>
<?php endif; ?>
    
  </div>

  
  <div class="footer">
    <img src="images/logo.png" alt="Tankobonbon logo">
    <h1>Tankobonbon Manga Library</h1>
    <h3>Contact us</h3>
    <div class="socials">
      <a href="mailto:library@tankobonbon.com" title="Email"><i class="fa-solid fa-envelope"></i></a>
      <a href="tel:+639524673152" title="Call us"><i class="fa-solid fa-phone"></i></a>
      <a href="https://www.facebook.com/tankobonbon" target="_blank" title="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
      <a href="https://www.instagram.com/tankobonbon?fbclid=IwY2xjawWMkyBleHRuA2FlbQIxMABwZG9mBWJyaWQRMWFYNDNPZFh6aEhSTUluVWpzcnRjBmFwcF9pZBAyMjIwMzkxNzg4MjAwODkyAAEfxgUY2rjV5HVAogDHghN__H6vgIChdw29AJBKxnGDuCXf2lozKFkuZ7okuho_aem_zWf_nXrCNZFZBTCk5vT0WQ" target="_blank" title="Instagram"><i class="fa-brands fa-instagram"></i></a>
    </div>
    <p class="copy">&copy; 2026 Tankobonbon Manga Library</p>
  </div>

</body>
</html>
