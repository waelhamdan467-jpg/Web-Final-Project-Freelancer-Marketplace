<?php
session_start();
include "db.con.php"; // $pdo is the PDO object

// Check if user is logged in as client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Client') {
    header("Location: login.php");
    exit();
}

// Check if order IDs exist in session
if (empty($_SESSION['created_order_ids'])) {
    header("Location: browse_services.php");
    exit();
}

$user_id   = $_SESSION['user_id'];
$order_ids = $_SESSION['created_order_ids'];

/* GET ORDER DETAILS (PDO) */
$placeholders = implode(',', array_fill(0, count($order_ids), '?'));

$order_query = "SELECT o.order_id, o.service_title, o.freelancer_id, o.status, o.price, o.expected_delivery,
        CONCAT(u.first_name, ' ', u.last_name) AS freelancer_name
    FROM orders o
    JOIN users u ON o.freelancer_id = u.user_id
    WHERE o.order_id IN ($placeholders)
    ORDER BY o.order_date DESC
";

$stmt = $pdo->prepare($order_query);
$stmt->execute($order_ids);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Clear order IDs from session after retrieving
unset($_SESSION['created_order_ids']);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Success</title>
    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/class.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
    <link rel="stylesheet" href="../style/checkout.css">

</head>

<body>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main class="order-success-page">
        <article>
            <!-- Success Banner -->
            <section class="success-banner">
                <P class="checkmark-circle">✓</P>
                <h1>Orders Placed Successfully!</h1>
                <p class="subtext">You have placed <?php echo count($orders); ?> order<?php echo count($orders) > 1 ? 's' : ''; ?></p>
                <p class="total-amount">Total: $<?php echo number_format($grand_total ?? 0, 2); ?></p>
            </section>

            <!-- Orders List -->
            <section class="orders-container">
                <?php foreach ($orders as $order): ?>
                    <article class="order-card">
                        <section class="order-header">
                            <span class="order-id">Order ID: <?php echo $order['order_id']; ?></span>
                            <span class="order-status"><?php echo $order['status']; ?></span>
                        </section>

                        <section class="order-details">
                            <p class="service-title"><?php echo $order['service_title']; ?></p>

                            <p class="freelancer-name">
                                Freelancer:
                                <a href="freelancer_profile.php?id=<?php echo $order['freelancer_id']; ?>">
                                    <?php echo $order['freelancer_name']; ?>
                                </a>
                            </p>

                            <p class="total-amount"><strong>Total Amount:</strong> $<?php echo number_format($order['price'] * 1.05, 2); ?></p>
                            <p class="expected-delivery"><strong>Expected Delivery:</strong> <?php echo date('F j, Y', strtotime($order['expected_delivery'])); ?></p>
                        </section>

                        <footer class="order-actions">
                            <a href="order_details.php?order_id=<?php echo $order['order_id']; ?>" class="btn btn-primary">
                                View Order Details
                            </a>
                        </footer>
                    </article>
                <?php endforeach; ?>

                <!-- Navigation Buttons -->
                <section class="page-actions">
                    <a href="my_orders.php" class="btn btn-primary btn-lg">View All Orders</a>
                    <a href="browse_services.php" class="btn btn-secondary btn-lg">Browse More Services</a>
                </section>
            </section>
        </article>

    </main>

    <?php include "footer.php"; ?>

</body>

</html>