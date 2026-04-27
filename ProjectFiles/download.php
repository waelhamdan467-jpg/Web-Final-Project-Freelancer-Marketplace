<?php
session_start();
include "db.con.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$file_id = isset($_GET['file_id']) ? intval($_GET['file_id']) : 0;

// Get file details
$stmt = $pdo->prepare("SELECT fa.*, o.client_id, o.freelancer_id 
                        FROM file_attachments fa
                        JOIN orders o ON fa.order_id = o.order_id
                        WHERE fa.file_id = :file_id");
$stmt->bindParam(':file_id', $file_id);
$stmt->execute();
$file = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if file exists and user has access
if (!$file || ($file['client_id'] != $user_id && $file['freelancer_id'] != $user_id)) {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>File not found or Access denied.</p></article></main></body></html>');
}

// Check if file exists on server
if (!file_exists($file['file_path'])) {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>File not found on server.</p></article></main></body></html>');
}

// Set headers for file download
header('Content-Type: ' . $file['mime_type']);
header('Content-Disposition: attachment; filename="' . $file['original_filename'] . '"');
header('Content-Length: ' . $file['file_size']);
header('Cache-Control: no-cache, must-revalidate');
header('Expires: 0');

// Output file
readfile($file['file_path']);
exit();
