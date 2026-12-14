<?php
define('OWNER_SUB', true);
require 'owner_index.php';

$msg = '';
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $do = $_POST['do'] ?? '';

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $err = 'Session expired. Please try again.';

    } elseif ($do === 'add') {
        $title  = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $desc   = trim($_POST['description'] ?? '');
        $price  = (float)($_POST['price'] ?? 0);
        $stock  = max(0, (int)($_POST['stock'] ?? 0));
        $cover  = trim($_POST['cover'] ?? '');

        if ($title === '' || $author === '' || $price <= 0) {
            $err = 'Title, author and a price above 0 are required.';
        } else {
            $pdo->prepare("INSERT INTO books (owner_id, title, author, description, price, stock_quantity, availability, cover)
                           VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$_SESSION['user_id'], $title, $author, $desc, $price, $stock,
                           $stock > 0 ? 'Available' : 'Out of Stock', $cover !== '' ? $cover : null]);
            $msg = 'Book added.';
        }

    } elseif ($do === 'update') {
        $id    = (int)($_POST['book_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock = max(0, (int)($_POST['stock'] ?? 0));

        if ($id > 0 && $price > 0) {
            $pdo->prepare("UPDATE books SET price = ?, stock_quantity = ?, availability = ? WHERE book_id = ?")
                ->execute([$price, $stock, $stock > 0 ? 'Available' : 'Out of Stock', $id]);
            $msg = 'Book updated.';
        } else {
            $err = 'Enter a valid price.';
        }

    } elseif ($do === 'delete') {
        $id = (int)($_POST['book_id'] ?? 0);
        try {
            $pdo->prepare("DELETE FROM books WHERE book_id = ?")->execute([$id]);
            $msg = 'Book deleted.';
        } catch (PDOException $e) {
            $err = 'This book is part of past orders, so it cannot be deleted. Set its stock to 0 instead.';
        }
    }
}

$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $pdo->prepare("SELECT * FROM books WHERE title LIKE ? OR author LIKE ? ORDER BY title");
    $stmt->execute(["%$search%", "%$search%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM books ORDER BY title");
}
$books = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2>Inventory</h2>

<?php if ($msg): ?><div class="msg ok"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="msg err"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="box">
  <h3>➕ Add a book</h3>
  <form method="post" class="addform">
    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
    <input type="hidden" name="do" value="add">
    <input name="title" placeholder="Title" required>
    <input name="author" placeholder="Author" required>
    <input name="cover" placeholder="Cover file (e.g. cote3_vol2.png)">
    <input name="price" type="number" step="0.01" min="0.01" placeholder="Price" required>
    <input name="stock" type="number" min="0" placeholder="Stock" required>
    <button class="btn" type="submit">Add book</button>
    <textarea name="description" placeholder="Description"></textarea>
  </form>
</div>

<div class="box">
  <form method="get" style="margin-bottom:14px; display:flex; gap:8px;">
    <input name="search" placeholder="Search title or author" value="<?= htmlspecialchars($search) ?>" style="flex:1;">
    <button class="btn" type="submit">Search</button>
  </form>

  <table>
    <tr><th>ID</th><th>Title</th><th>Author</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr>
    <?php foreach ($books as $b): $f = 'f' . (int)$b['book_id']; ?>
      <tr>
        <td><?= (int)$b['book_id'] ?></td>
        <td><?= htmlspecialchars($b['title']) ?></td>
        <td><?= htmlspecialchars($b['author']) ?></td>
        <td><input form="<?= $f ?>" name="price" type="number" step="0.01" min="0.01" value="<?= htmlspecialchars($b['price']) ?>" style="width:90px;"></td>
        <td><input form="<?= $f ?>" name="stock" type="number" min="0" value="<?= (int)$b['stock_quantity'] ?>" style="width:70px;"></td>
        <td><?= htmlspecialchars($b['availability']) ?></td>
        <td style="white-space:nowrap;">
          <form id="<?= $f ?>" method="post">
            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
            <input type="hidden" name="book_id" value="<?= (int)$b['book_id'] ?>">
            <button class="btn" name="do" value="update" type="submit">Save</button>
            <button class="btn danger" name="do" value="delete" type="submit" onclick="return confirm('Delete this book?');">Delete</button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$books): ?><tr><td colspan="7" class="muted">No books found.</td></tr><?php endif; ?>
  </table>
</div>

<?php require 'owner_footer.php'; ?>
