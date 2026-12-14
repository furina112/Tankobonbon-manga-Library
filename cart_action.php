<?php
session_start();
require 'dbconfig.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: customers_index.php"); exit; }

$action = $_POST['action'] ?? '';
$id     = (int)($_POST['book_id'] ?? 0);
$_SESSION['cart'] = $_SESSION['cart'] ?? [];

if ($action === 'clear') {
    $_SESSION['cart'] = [];
} elseif ($id > 0) {
    $stmt = $pdo->prepare("SELECT stock_quantity FROM books WHERE book_id = ?");
    $stmt->execute([$id]);
    $stock = $stmt->fetchColumn();

    if ($stock !== false) {
        if ($action === 'add') {
            $qty = ($_SESSION['cart'][$id] ?? 0) + 1;
            $_SESSION['cart'][$id] = min($qty, (int)$stock);
        } elseif ($action === 'update') {
            $qty = (int)($_POST['quantity'] ?? 1);
            if ($qty <= 0) {
                unset($_SESSION['cart'][$id]);
            } else {
                $_SESSION['cart'][$id] = min($qty, (int)$stock);
            }
        } elseif ($action === 'remove') {
            unset($_SESSION['cart'][$id]);
        }
    }
}

header("Location: " . ($action === 'add' ? 'customers_index.php' : 'cart.php'));
exit;
