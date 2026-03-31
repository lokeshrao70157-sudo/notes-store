<?php
session_start();

$host = 'localhost';
$dbname = 'notes_store';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

function getUserByPhone($pdo, $phone) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE phone = ?");
    $stmt->execute([$phone]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function createUser($pdo, $phone, $name = '', $branch = '') {
    $stmt = $pdo->prepare("INSERT IGNORE INTO users (phone, name, branch) VALUES (?, ?, ?)");
    $stmt->execute([$phone, $name, $branch]);
}
?>