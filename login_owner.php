<?php
require 'dbconfig.php';

$email    = 'library@tankobonbon.com';
$password = 'Bon12345.';
$name     = 'Tanko Bon';

$hash = password_hash($password, PASSWORD_DEFAULT);
$row  = $pdo->query("SELECT owner_id FROM owner ORDER BY owner_id LIMIT 1")->fetch(PDO::FETCH_ASSOC);

if ($row) {
    $pdo->prepare("UPDATE owner SET full_name = ?, email = ?, password = ? WHERE owner_id = ?")
        ->execute([$name, $email, $hash, $row['owner_id']]);
    echo "Updated owner #" . $row['owner_id'];
} else {
    $pdo->prepare("INSERT INTO owner (full_name, email, password) VALUES (?,?,?)")
        ->execute([$name, $email, $hash]);
    echo "Created owner";
}
echo "<br>Email: " . htmlspecialchars($email);
