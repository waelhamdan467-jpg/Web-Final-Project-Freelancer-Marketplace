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
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = :order_id AND client_id = :user_id AND status = 'Delivered'");
$stmt->bindParam(':order_id', $order_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if order exists
if (!$order) {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>Order not found or cannot be completed at this time.</p></article></main></body></html>');
}

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $confirm = isset($_POST['confirm']);

    if (!$confirm) {
        $error = 'Please confirm that you want to mark this order as completed.';
    } else {
        // Update order status
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Completed', completion_date = NOW() WHERE order_id = :order_id");
        $stmt->bindParam(':order_id', $order_id);

        if ($stmt->execute()) {
            header("Location: my-orders.php?msg=completed");
            exit();
        } else {
            $error = 'Failed to complete order. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>
    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/class.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
    <link rel="stylesheet" href="../style/order.css">
</head>

<body>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main class="container">
        <article class="arrr">
            <section class="page-header">
                <h2>Complete Order #<?php echo $order_id; ?></h2>
            </section>

            <article class="alert alert-info">
                <p>Are you sure you want to mark this order as completed? This action cannot be undone.</p>
            </article>

            <?php if ($error): ?>
                <article class="alert alert-danger">
                    <p><?php echo $error; ?></p>
                </article>
            <?php endif; ?>

            <section class="order-summary">
                <h3>Order Details</h3>
                <article class="info-card">
                    <dl>
                        <dt>Order ID:</dt>
                        <dd>#<?php echo $order_id; ?></dd>

                        <dt>Service:</dt>
                        <dd><?php echo $order['service_title']; ?></dd>

                        <dt>Price:</dt>
                        <dd>$<?php echo number_format($order['price'], 2); ?></dd>

                        <dt>Status:</dt>
                        <dd><span class="badge badge-delivered"><?php echo $order['status']; ?></span></dd>
                    </dl>
                </article>
            </section>

            <section class="completion-form">
                <h3>Confirm Order Completion</h3>
                <form method="POST" action="">
                    <section class="form-group checkbox-group">
                        <label>
                            <input type="checkbox" name="confirm" value="1" required>
                            I confirm that I have reviewed the delivered work and am satisfied with the results. I understand that marking this order as completed cannot be undone.
                        </label>
                    </section>

                    <section class="form-actions">
                        <button type="submit" class="btn btn-success">Mark as Completed</button>
                        <a href="order-details.php?id=<?php echo $order_id; ?>" class="btn btn-secondary">Go Back</a>
                    </section>
                </form>
            </section>
        </article>

    </main>

    <?php include "footer.php"; ?>

</body>

</html>