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
$revision_id = isset($_GET['revision_id']) ? intval($_GET['revision_id']) : 0;

// Get order details
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = :order_id AND freelancer_id = :user_id AND status = 'Revision Requested'");
$stmt->bindParam(':order_id', $order_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Get revision request
$stmt = $pdo->prepare("SELECT * FROM revision_requests WHERE revision_id = :revision_id AND order_id = :order_id AND request_status = 'New'");
$stmt->bindParam(':revision_id', $revision_id);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$revision = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if order and revision exist
if (!$order || !$revision) {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>Order or revision request not found.</p></article></main></body></html>');
}

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rejection_reason = isset($_POST['rejection_reason']) ? trim($_POST['rejection_reason']) : '';

    if (empty($rejection_reason)) {
        $error = 'Rejection reason is required.';
    } elseif (strlen($rejection_reason) < 50 || strlen($rejection_reason) > 500) {
        $error = 'Rejection reason must be between 50 and 500 characters.';
    } else {
        // Update revision request
        $stmt = $pdo->prepare("UPDATE revision_requests SET request_status = 'Rejected', freelancer_response = :response, response_date = NOW() WHERE revision_id = :revision_id");
        $stmt->bindParam(':response', $rejection_reason);
        $stmt->bindParam(':revision_id', $revision_id);

        if ($stmt->execute()) {
            // Update order status back to Delivered
            $update_order = $pdo->prepare("UPDATE orders SET status = 'Delivered' WHERE order_id = :order_id");
            $update_order->bindParam(':order_id', $order_id);
            $update_order->execute();

            header("Location: my-orders.php?msg=revision_rejected");
            exit();
        } else {
            $error = 'Failed to reject revision request. Please try again.';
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

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main class="container">
        <article>
            <section class="page-header">
                <h2>Reject Revision Request - Order #<?php echo $order_id; ?></h2>
            </section>

            <article class="alert alert-warning">
                <p>Rejecting this revision request will count toward the client's revision limit. The order status will return to "Delivered".</p>
            </article>

            <?php if ($error): ?>
                <article class="alert alert-danger">
                    <p><?php echo $error; ?></p>
                </article>
            <?php endif; ?>

            <section class="revision-request-details">
                <h3>Client's Revision Request</h3>
                <article class="info-card">
                    <dl>
                        <dt>Request Date:</dt>
                        <dd><?php echo date('M d, Y H:i', strtotime($revision['request_date'])); ?></dd>

                        <dt>Requested Changes:</dt>
                        <dd><?php echo nl2br($revision['revision_notes']); ?></dd>
                    </dl>
                </article>
            </section>

            <section class="rejection-form">
                <h3>Provide Rejection Reason</h3>
                <form method="POST" action="">
                    <section class="form-group">
                        <label for="rejection_reason">Rejection Reason: *</label>
                        <textarea name="rejection_reason" id="rejection_reason" rows="6" required minlength="50" maxlength="500" placeholder="Explain why you are rejecting this revision request (50-500 characters)"><?php echo isset($_POST['rejection_reason']) ? $_POST['rejection_reason'] : ''; ?></textarea>
                        <small>Minimum 50 characters – Maximum 500 characters</small>
                    </section>

                    <section class="form-actions">
                        <button type="submit" class="btn btn-danger">Reject Revision Request</button>
                        <a href="order-details.php?id=<?php echo $order_id; ?>" class="btn btn-secondary">Cancel</a>
                    </section>
                </form>
            </section>
        </article>

    </main>

    <?php include "footer.php"; ?>

</body>

</html>