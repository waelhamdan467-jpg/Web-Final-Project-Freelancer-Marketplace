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
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = :order_id AND client_id = :user_id");
$stmt->bindParam(':order_id', $order_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if order exists and can be cancelled
if (!$order) {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>Order not found or Access denied.</p></article></main></body></html>');
}

if ($order['status'] !== 'Pending') {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>This order cannot be cancelled. Only pending orders can be cancelled.</p></article></main></body></html>');
}

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cancellation_reason = isset($_POST['cancellation_reason']) ? trim($_POST['cancellation_reason']) : '';
    $confirm = isset($_POST['confirm']);

    if (!$confirm) {
        $error = 'Please confirm that you want to cancel this order.';
    } else {
        // Update order status
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Cancelled', deliverable_notes = :reason WHERE order_id = :order_id");
        $reason = 'Cancelled by client. Reason: ' . ($cancellation_reason ? $cancellation_reason : 'No reason provided');
        $stmt->bindParam(':reason', $reason);
        $stmt->bindParam(':order_id', $order_id);

        if ($stmt->execute()) {
            header("Location: my-orders.php?msg=cancelled");
            exit();
        } else {
            $error = 'Failed to cancel order. Please try again.';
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
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
    <link rel="stylesheet" href="../style/order.css">
</head>

<body>

    <?php
    function getStatusClass($status)
    {
        $classes = [
            'Pending' => 'statuspending',
            'In Progress' => 'status-inprogress',
            'Delivered' => 'statuscompleted',
            'Completed' => 'statuscompleted',
            'Cancelled' => 'statuscancelled',
            'Revision Requested' => 'badgewarning'
        ];
        return isset($classes[$status]) ? $classes[$status] : 'badgestatus';
    }
    ?>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main class="container">
        <article class="arrr">
            <section class="page-header">
                <h2>Cancel Order #<?php echo $order_id; ?></h2>
            </section>

            <article class="alert alert-danger">
                <p>You are about to cancel this order. This action cannot be undone. A refund will be processed automatically.</p>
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

                        <dt>Order Date:</dt>
                        <dd><?php echo date('M d, Y', strtotime($order['order_date'])); ?></dd>

                        <dt>Status:</dt>
                        <dd><span class="badge <?php echo getStatusClass($order['status']); ?>"><?php echo $order['status']; ?></span></dd>
                    </dl>
                </article>
            </section>

            <section class="cancellation-form">
                <h3>Cancellation Request</h3>
                <form method="POST" action="">
                    <section class="form-group">
                        <label for="cancellation_reason">Cancellation Reason (Optional):</label>
                        <textarea name="cancellation_reason" id="cancellation_reason" rows="4" placeholder="Please provide a reason for cancelling this order (optional)"><?php echo isset($_POST['cancellation_reason']) ? $_POST['cancellation_reason'] : ''; ?></textarea>
                    </section>

                    <section class="form-group checkbox-group">
                        <label>
                            <input type="checkbox" name="confirm" value="1" required>
                            I confirm that I want to cancel this order and understand that this action cannot be undone.
                        </label>
                    </section>

                    <section class="form-actions">
                        <button type="submit" class="btn btn-danger">Cancel Order</button>
                        <a href="order-details.php?id=<?php echo $order_id; ?>" class="btn btn-secondary">Go Back</a>
                    </section>
                </form>
            </section>
        </article>

    </main>

    <?php include "footer.php"; ?>
</body>

</html>