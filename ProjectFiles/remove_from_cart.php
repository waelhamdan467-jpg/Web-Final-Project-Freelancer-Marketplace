<?php
session_start();
include "db.con.php";

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cart.php');
    exit();
}

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Client') {
    header('Location: login.php');
    exit();
}

$cart_index = isset($_POST['cart_index']) ? intval($_POST['cart_index']) : -1;

if ($cart_index < 0) {
    $_SESSION['error_message'] = "Invalid cart item";
    header('Location: cart.php');
    exit();
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
    $_SESSION['cart_count'] = 0;
    header('Location: cart.php');
    exit();
}

if (!isset($_SESSION['cart'][$cart_index])) {
    $_SESSION['error_message'] = "Item not found in cart";
    header('Location: cart.php');
    exit();
}

array_splice($_SESSION['cart'], $cart_index, 1);
$_SESSION['cart'] = array_values($_SESSION['cart']);

$_SESSION['cart_count'] = count($_SESSION['cart']);

$_SESSION['success_message'] = "Service removed from cart";

header('Location: cart.php');
exit();
