<?php
session_start();
include "db.con.php";
include 'Service.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: Home.php');
    exit();
}

$service_id = isset($_POST['service_id']) ? intval($_POST['service_id']) : 0;
$action = isset($_POST['action']) ? $_POST['action'] : 'add-to-cart';

if ($service_id <= 0) {
    header('Location: Home.php');
    exit();
}

// check login
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please Log in to continue";
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

try {

    $stmt = $pdo->prepare("SELECT s.service_id, s.freelancer_id, s.title, s.category, s.subcategory,
               s.price, s.delivery_time, s.revisions_included, s.image_1, s.status,
               CONCAT(u.first_name, ' ', u.last_name) AS freelancer_name
        FROM services s
        JOIN users u ON s.freelancer_id = u.user_id
        WHERE s.service_id = :service_id ");

    $stmt->execute([':service_id' => $service_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$service) {
        $_SESSION['error_message'] = "Service not found";
        header('Location: Home.php');
        exit();
    }

    // service must be active
    if ($service['status'] !== 'Active') {
        $_SESSION['error_message'] = "This service is not active";
        header('Location: service-detail-page.php?id=' . $service_id);
        exit();
    }

    // user cannot order his own service
    if ($service['freelancer_id'] == $user_id) {
        $_SESSION['error_message'] = "You cannot order your own service";
        header('Location: service-detail-page.php?id=' . $service_id);
        exit();
    }

    /* order now */
    if ($action === 'order_now') {

        // overwrite cart with single service
        $_SESSION['cart'] = [[
            'service_id' => (int)$service['service_id'],
            'title' => $service['title'],
            'category' => $service['category'],
            'subcategory' => $service['subcategory'],
            'price' => (float)$service['price'],
            'delivery_time' => (int)$service['delivery_time'],
            'revisions_included' => (int)$service['revisions_included'],
            'freelancer_id' => (int)$service['freelancer_id'],
            'freelancer_name' => $service['freelancer_name'],
            'image' => $service['image_1'],
            'added_at' => date('Y-m-d H:i:s')
        ]];

        $_SESSION['cart_count'] = 1;

        header('Location: checkout.php');
        exit();
    }

    /* add to cart */
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    foreach ($_SESSION['cart'] as $item) {
        if ($item['service_id'] == $service_id) {
            $_SESSION['error_message'] = "Service already in cart";
            header('Location: service-detail-page.php?id=' . $service_id);
            exit();
        }
    }

    $_SESSION['cart'][] = [
        'service_id' => (int)$service['service_id'],
        'title' => $service['title'],
        'category' => $service['category'],
        'subcategory' => $service['subcategory'],
        'price' => (float)$service['price'],
        'delivery_time' => (int)$service['delivery_time'],
        'revisions_included' => (int)$service['revisions_included'],
        'freelancer_id' => (int)$service['freelancer_id'],
        'freelancer_name' => $service['freelancer_name'],
        'image' => $service['image_1'],
        'added_at' => date('Y-m-d H:i:s')
    ];

    $_SESSION['cart_count'] = count($_SESSION['cart']);
    $_SESSION['success_message'] = "Service added to cart successfully";

    header('Location: service-detail-page.php?id=' . $service_id);
    exit();
} catch (Exception $e) {
    $_SESSION['error_message'] = "Error processing your request";
    header('Location: service-detail-page.php?id=' . $service_id);
    exit();
}
