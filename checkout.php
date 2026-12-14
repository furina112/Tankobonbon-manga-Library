<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'dbconfig.php';

if (!isset($_SESSION['user_id']) || (isset($_SESSION['role']) && $_SESSION['role'] !== 'customer')) {
    header("Location: login.php");
    exit;
}

$cart = $_SESSION['cart'] ?? [];
if (!$cart) { header("Location: cart.php"); exit; }

$uid = (int)$_SESSION['user_id'];
$error = '';

if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }

$c = $pdo->prepare("SELECT full_name, phone_number, address FROM customers WHERE customer_id = ?");
$c->execute([$uid]);
$customer = $c->fetch(PDO::FETCH_ASSOC) ?: ['full_name'=>'', 'phone_number'=>'', 'address'=>''];

$ids = array_keys($cart);
$ph  = implode(',', array_fill(0, count($ids), '?'));
$s   = $pdo->prepare("SELECT * FROM books WHERE book_id IN ($ph)");
$s->execute($ids);
$items = []; $total = 0;
foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $b) {
    $b['qty'] = $cart[$b['book_id']];
    $b['subtotal'] = $b['qty'] * $b['price'];
    $total += $b['subtotal'];
    $items[] = $b;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone   = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $method  = $_POST['payment_method'] ?? '';
    $allowed = ['Cash on Delivery', 'GCash', 'Bank Transfer'];

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $error = 'Session expired. Please try again.';
    } elseif ($phone === '' || $address === '') {
        $error = 'Please enter your phone number and address.';
    } elseif (!in_array($method, $allowed, true)) {
        $error = 'Please choose a payment method.';
    } else {
        try {
            $pdo->beginTransaction();

            $dec = $pdo->prepare("UPDATE books
                                  SET stock_quantity = stock_quantity - ?,
                                      availability = IF(stock_quantity - ? <= 0, 'Out of Stock', availability)
                                  WHERE book_id = ? AND stock_quantity >= ?");
            $real_total = 0;
            foreach ($items as $b) {
                $dec->execute([$b['qty'], $b['qty'], $b['book_id'], $b['qty']]);
                if ($dec->rowCount() === 0) {
                    throw new Exception('Sorry, "' . $b['title'] . '" does not have enough stock anymore.');
                }
                $real_total += $b['subtotal'];
            }

            $pdo->prepare("UPDATE customers SET phone_number = ?, address = ? WHERE customer_id = ?")
                ->execute([$phone, $address, $uid]);

            $pdo->prepare("INSERT INTO orders (customer_id, total_amount, order_status) VALUES (?,?, 'pending')")
                ->execute([$uid, $real_total]);
            $orderId = (int)$pdo->lastInsertId();

            $ins = $pdo->prepare("INSERT INTO order_items (order_id, book_id, quantity, unit_price) VALUES (?,?,?,?)");
            foreach ($items as $b) {
                $ins->execute([$orderId, $b['book_id'], $b['qty'], $b['price']]);
            }

            $pdo->prepare("INSERT INTO payments (order_id, payment_method, amount, payment_status) VALUES (?,?,?, 'pending')")
                ->execute([$orderId, $method, $real_total]);

            $pdo->commit();

            $_SESSION['cart'] = [];
            header("Location: orders.php?id=" . $orderId);
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $error = $e->getMessage();
        }
    }
}

$cartCount = array_sum($cart);
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Checkout - Tankobonbon Manga Library</title>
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
    .wrap { max-width:1000px; margin:30px auto; padding:0 20px; }
    .layout { display:grid; grid-template-columns:1fr 340px; gap:24px; align-items:start; }
    .box { background:#fff; border:1px solid #ddd; border-radius:8px; padding:20px; margin-bottom:20px; }
    .box h3 { margin:0 0 14px; }
    label { display:block; font-size:14px; color:#555; margin:12px 0 4px; }
    input[type=text], textarea { width:100%; padding:10px; border:1px solid #ccc; border-radius:4px; font-family:inherit; }
    textarea { min-height:80px; resize:vertical; }
    .pay { display:flex; align-items:center; gap:10px; padding:12px; border:1px solid #ddd; border-radius:6px; margin-bottom:8px; cursor:pointer; }
    .pay:hover { border-color:var(--yellow); }
    .pay input { margin:0; }
    .line { display:flex; justify-content:space-between; gap:10px; margin-bottom:10px; font-size:14px; }
    .total { display:flex; justify-content:space-between; border-top:1px solid #ddd; padding-top:14px; margin-top:14px; font-size:20px; font-weight:bold; }
    .btn { display:block; width:100%; padding:12px; margin-top:16px; background:var(--yellow); color:var(--text-dark);
           border:none; border-radius:6px; font-weight:bold; font-size:15px; cursor:pointer; text-align:center; text-decoration:none; }
    .btn:hover { background:var(--yellow-dark); }
    .err { background:#f8d7da; color:#842029; padding:12px; border-radius:6px; margin-bottom:16px; }
    @media (max-width:800px) { .layout { grid-template-columns:1fr; } }
  </style>
</head>
<body>

  <div class="topbar">
    <a href="customers_index.php" class="brand">
      <img src="images/logo.png" alt="logo" class="logo"><h1>Tankobonbon Manga Library</h1>
    </a>
    <div>
      <a href="cart.php">← Back to cart</a> |
      Welcome, <?= htmlspecialchars($_SESSION['full_name'] ?? '') ?>! | <a href="logout.php">Logout</a>
    </div>
  </div>

  <div class="wrap">
    <h2>Checkout</h2>

    <?php if ($error): ?><div class="err"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <form method="post">
      <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <div class="layout">

        <div>
          <div class="box">
            <h3>Delivery details</h3>
            <label>Name</label>
            <input type="text" value="<?= htmlspecialchars($customer['full_name']) ?>" disabled>
            <label>Phone number</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($_POST['phone'] ?? $customer['phone_number']) ?>" required>
            <label>Delivery address</label>
            <textarea name="address" required><?= htmlspecialchars($_POST['address'] ?? $customer['address']) ?></textarea>
          </div>

          <div class="box">
            <h3>Payment method</h3>
            <?php foreach (['Cash on Delivery', 'GCash', 'Bank Transfer'] as $i => $m): ?>
              <label class="pay">
                <input type="radio" name="payment_method" value="<?= $m ?>"
                  <?= (($_POST['payment_method'] ?? 'Cash on Delivery') === $m) ? 'checked' : '' ?>>
                <?= $m ?>
              </label>
            <?php endforeach; ?>
          </div>
        </div>

        <div class="box">
          <h3>Order summary</h3>
          <?php foreach ($items as $b): ?>
            <div class="line">
              <span><?= htmlspecialchars($b['title']) ?> × <?= $b['qty'] ?></span>
              <span>₱<?= number_format($b['subtotal'], 2) ?></span>
            </div>
          <?php endforeach; ?>
          <div class="total"><span>Total</span><span>₱<?= number_format($total, 2) ?></span></div>
          <button type="submit" class="btn">Place Order</button>
        </div>

      </div>
    </form>
  </div>

</body>
</html>
