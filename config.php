<?php
// Database Configuration
$host = '127.0.0.1';
$port = '3300';
$dbname = 'bank_app';
$username = 'root';
$password = '2045';

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

function generateAccountNumber() {
    return str_pad(mt_rand(1, 99999999), 8, '0', STR_PAD_LEFT);
}
?>