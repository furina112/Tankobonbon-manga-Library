<?php
define('OWNER_SUB', true);
require 'owner_index.php';

$statuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid    = (int)($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $err = 'Session expired. Please try again.';
    } elseif ($oid <= 0 || !in_array($status, $statuses, true)) {
        $err = 'Invalid request.';
    } else {
        try {
            $pdo->beginTransaction();

            $cur = $pdo->prepare("SELECT order_status FROM orders WHERE order_id = ? FOR UPDATE");
            $cur->execute([$oid]);
            $current = $cur->fetchColumn();

            if ($current === false) { throw new Exception('Order not found.'); }
            if ($current === 'cancelled') { throw new Exception('Cancelled orders cannot be changed.'); }

            if ($status === 'cancelled') {
                $pdo->prepare("UPDATE books b
                               JOIN order_items oi ON b.book_id = oi.book_id
                               SET b.stock_quantity = b.stock_quantity + oi.quantity,
                                   b.availability = 'Available'
                               WHERE oi.order_id = ?")->execute([$oid]);
                $pdo->prepare("UPDATE payments SET payment_status = 'cancelled' WHERE order_id = ?")->execute([$oid]);
            } elseif ($status === 'delivered') {
                $pdo->prepare("UPDATE payments SET payment_status = 'paid' WHERE order_id = ?")->execute([$oid]);
            }

            $pdo->prepare("UPDATE orders SET order_status = ? WHERE order_id = ?")->execute([$status, $oid]);
            $pdo->commit();
            $msg = "Order #$oid is now $status.";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $err = $e->getMessage();
        }
    }
}

$filter = $_GET['status'] ?? 'all';
$sql = "SELECT o.*, c.full_name, c.phone_number, c.address, p.payment_method, p.payment_status
        FROM orders o
        JOIN customers c ON o.customer_id = c.customer_id
        LEFT JOIN payments p ON p.order_id = o.order_id";
$params = [];
if (in_array($filter, $statuses, true)) {
    $sql .= " WHERE o.order_status = ?";
    $params[] = $filter;
}
$sql .= " ORDER BY o.order_id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$itemsByOrder = [];
if ($orders) {
    $ids = array_column($orders, 'order_id');
    $ph  = implode(',', array_fill(0, count($ids), '?'));
    $i = $pdo->prepare("SELECT oi.order_id, oi.quantity, b.title
                        FROM order_items oi JOIN books b ON oi.book_id = b.book_id
                        WHERE oi.order_id IN ($ph)");
    $i->execute($ids);
    foreach ($i->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $itemsByOrder[$row['order_id']][] = $row;
    }
}
?>

<h2>Orders</h2>

<?php if ($msg): ?><div class="msg ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="tabs">
  <a href="owner_orders.php" class="<?= $filter === 'all' ? 'active' : '' ?>">All</a>
  <?php foreach ($statuses as $st): ?>
    <a href="owner_orders.php?status=<?= $st ?>" class="<?= $filter === $st ? 'active' : '' ?>"><?= ucfirst($st) ?></a>
  <?php endforeach; ?>
</div>

<div class="box">
  <?php if (!$orders): ?>
    <p class="muted">No orders found.</p>
  <?php else: ?>
    <table>
      <tr><th>Order</th><th>Customer</th><th>Items</th><th>Payment</th><th>Total</th><th>Status</th><th>Update</th></tr>
      <?php foreach ($orders as $o): ?>
        <tr>
          <td>#<?= (int)$o['order_id'] ?><br><small class="muted"><?= htmlspecialchars($o['order_date']) ?></small></td>
          <td>
            <b><?= htmlspecialchars($o['full_name']) ?></b><br>
            <?= htmlspecialchars($o['phone_number'] ?? '') ?><br>
            <small><?= htmlspecialchars($o['address'] ?? '') ?></small>
          </td>
          <td>
            <ul class="items">
              <?php foreach ($itemsByOrder[$o['order_id']] ?? [] as $it): ?>
                <li><?= htmlspecialchars($it['title']) ?> × <?= (int)$it['quantity'] ?></li>
              <?php endforeach; ?>
            </ul>
          </td>
          <td><?= htmlspecialchars($o['payment_method'] ?? '-') ?><br><small><?= htmlspecialchars($o['payment_status'] ?? '') ?></small></td>
          <td>₱<?= number_format($o['total_amount'], 2) ?></td>
          <td><span class="badge <?= htmlspecialchars($o['order_status']) ?>"><?= htmlspecialchars($o['order_status']) ?></span></td>
          <td>
            <?php if ($o['order_status'] === 'cancelled'): ?>
              <small class="muted">Locked</small>
            <?php else: ?>
              <form method="post" style="display:flex; gap:6px;">
                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                <input type="hidden" name="order_id" value="<?= (int)$o['order_id'] ?>">
                <select name="status">
                  <?php foreach ($statuses as $st): ?>
                    <option value="<?= $st ?>" <?= $o['order_status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn" type="submit">Save</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>

<?php require 'owner_footer.php'; ?>
