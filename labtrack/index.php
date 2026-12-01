<?php
require_once __DIR__ . '/app/bootstrap.php';

$pdo = Database::getInstance()->getConnection();
$rows = $pdo->query("SELECT id_user, nama, username, role FROM users")->fetchAll();

echo "<h1>" . e(APP_NAME) . " - Tes OOP User</h1>";

foreach ($rows as $row) {
    $user = User::fromRow($row);   // dapat objek Admin atau Peminjam

    echo "<hr>";
    echo "<p>Nama: <strong>" . e($user->getNama()) . "</strong></p>";
    echo "<p>Class: " . e(get_class($user)) . "</p>";
    echo "<p>Role: " . e($user->getRole()) . "</p>";
    echo "<p>Dashboard: " . e($user->getDashboardUrl()) . "</p>";
    echo "<p>Menu: " . e(implode(', ', array_keys($user->getMenu()))) . "</p>";
    echo "<p>Instance of User? " . ($user instanceof User ? 'Ya' : 'Tidak') . "</p>";
    echo "<p>Instance of Authenticatable? " . ($user instanceof Authenticatable ? 'Ya' : 'Tidak') . "</p>";
}