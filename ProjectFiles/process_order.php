<?php
session_start();
require "db.con.php";

// AUTH & CHECK
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Client') {
    header("Location: login.php");
    exit();
}

if (!isset($_SESSION['checkout_step']) || $_SESSION['checkout_step'] !== 3) {
    header("Location: checkout.php");
    exit();
}

if (empty($_SESSION['service_requirements']) || empty($_SESSION['payment_info'])) {
    header("Location: checkout.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$payment_method = $_SESSION['payment_info']['payment_method'];

// GET CART ITEMS FROM SESSION
$cart_items = $_SESSION['cart'] ?? [];

if (empty($cart_items)) {
    header("Location: cart.php");
    exit();
}

// START TRANSACTION
try {
    $pdo->beginTransaction();
    $created_order_ids = [];

    foreach ($cart_items as $item) {
        $service_id = $item['service_id'];
        $order_id = random_int(1000000000, 9999999999);

        // REQUIREMENTS
        $req = $_SESSION['service_requirements'][$service_id]['requirements'] ?? '';
        $special = $_SESSION['service_requirements'][$service_id]['special_instructions'] ?? '';
        $deadline = $_SESSION['service_requirements'][$service_id]['deadline'] ?? '';

        $full_requirements = $req;
        if ($special) $full_requirements .= "\n\nSpecial Instructions:\n" . $special;
        if ($deadline) $full_requirements .= "\n\nPreferred Deadline: " . $deadline;

        $expected_delivery = date('Y-m-d', strtotime("+{$item['delivery_time']} days"));

        // INSERT ORDER
        $order_stmt = $pdo->prepare("
            INSERT INTO orders (
                order_id, client_id, freelancer_id, service_id,
                service_title, price, delivery_time, revisions_included,
                requirements, status, payment_method, order_date, expected_delivery
            ) VALUES (
                :order_id, :client_id, :freelancer_id, :service_id,
                :title, :price, :delivery_time, :revisions,
                :requirements, 'Pending', :payment_method, NOW(), :expected_delivery
            )
        ");

        $order_stmt->execute([
            'order_id' => $order_id,
            'client_id' => $user_id,
            'freelancer_id' => $item['freelancer_id'],
            'service_id' => $service_id,
            'title' => $item['title'],
            'price' => $item['price'],
            'delivery_time' => $item['delivery_time'],
            'revisions' => $item['revisions_included'],
            'requirements' => $full_requirements,
            'payment_method' => $payment_method,
            'expected_delivery' => $expected_delivery
        ]);

        // FILE UPLOADS
        if (!empty($_SESSION['service_requirements'][$service_id]['files'])) {
            $upload_dir = "uploads/orders/{$order_id}/requirements/";
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

            $file_stmt = $pdo->prepare("
                INSERT INTO file_attachments (
                    order_id, file_path, original_filename, file_size, file_type, upload_timestamp
                ) VALUES (:order_id, :path, :name, :size, 'requirement', NOW())
            ");

            foreach ($_SESSION['service_requirements'][$service_id]['files'] as $file) {
                $unique_name = time() . "_" . uniqid() . "." . $file['ext'];
                $path = $upload_dir . $unique_name;
                if (move_uploaded_file($file['tmp'], $path)) {
                    $file_stmt->execute([
                        'order_id' => $order_id,
                        'path' => $path,
                        'name' => $file['name'],
                        'size' => $file['size']
                    ]);
                }
            }
        }

        $created_order_ids[] = $order_id;
    }

    // CLEAR CART SESSION
    unset($_SESSION['cart']);

    $pdo->commit();

    $_SESSION['created_order_ids'] = $created_order_ids;
    unset($_SESSION['checkout_step'], $_SESSION['service_requirements'], $_SESSION['payment_info']);

    header("Location: order-success.php");
    exit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log("Order Error: " . $e->getMessage());
    $_SESSION['checkout_error'] = "Failed to process order. Please try again.";
    header("Location: checkout.php");
    exit();
}
