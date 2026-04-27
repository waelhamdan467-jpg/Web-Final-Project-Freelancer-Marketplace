<?php
session_start();
include "db.con.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Get order details
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = :order_id AND freelancer_id = :user_id AND status = 'Pending'");
$stmt->bindParam(':order_id', $order_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if order exists
if (!$order) {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>Order not found or Access denied.</p></article></main></body></html>');
}

// Update order status to In Progress
$stmt = $pdo->prepare("UPDATE orders SET status = 'In Progress' WHERE order_id = :order_id");
$stmt->bindParam(':order_id', $order_id);

if ($stmt->execute()) {
    header("Location: order-details.php?id=" . $order_id);
    exit();
} else {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>Failed to start order. Please try again.</p></article></main></body></html>');
}
?>