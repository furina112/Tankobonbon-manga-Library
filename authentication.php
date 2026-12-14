<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require 'dbconfig.php';

$loggedIn = isset($_SESSION['user_id']);

if ($loggedIn): ?>
  Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>!
<?php else: ?>
  <a href="login.php">Login</a> / <a href="register.php">Register</a>
<?php endif; ?>
