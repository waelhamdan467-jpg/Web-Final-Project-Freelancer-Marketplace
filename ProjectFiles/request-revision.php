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
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>Order not found or cannot request revision at this time.</p></article></main></body></html>');
}

// Count used revisions
$stmt = $pdo->prepare("SELECT COUNT(*) as used_count FROM revision_requests WHERE order_id = :order_id AND request_status IN ('Accepted', 'Rejected')");
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$revision_count = $stmt->fetch(PDO::FETCH_ASSOC);
$used_revisions = $revision_count['used_count'];

// Check if revisions are available
$revisions_allowed = $order['revisions_included'];
$can_request_revision = ($revisions_allowed == 999) || ($used_revisions < $revisions_allowed);

if (!$can_request_revision) {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>You have used all ' . $revisions_allowed . ' revision requests for this order.</p></article></main></body></html>');
}

$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $revision_notes = isset($_POST['revision_notes']) ? trim($_POST['revision_notes']) : '';
    $confirm = isset($_POST['confirm']);

    if (empty($revision_notes)) {
        $error = 'Revision description is required.';
    } elseif (strlen($revision_notes) < 50 || strlen($revision_notes) > 500) {
        $error = 'Revision description must be between 50 and 500 characters.';
    } elseif (!$confirm) {
        $error = 'Please confirm that you understand this request counts toward your revision limit.';
    } else {
        // Insert revision request
        $stmt = $pdo->prepare("INSERT INTO revision_requests (order_id, revision_notes, request_status, request_date) VALUES (:order_id, :revision_notes, 'New', NOW())");
        $stmt->bindParam(':order_id', $order_id);
        $stmt->bindParam(':revision_notes', $revision_notes);

        if ($stmt->execute()) {
            // Update order status
            $update_stmt = $pdo->prepare("UPDATE orders SET status = 'Revision Requested' WHERE order_id = :order_id");
            $update_stmt->bindParam(':order_id', $order_id);
            $update_stmt->execute();

            header("Location: my-orders.php?msg=revision_requested");
            exit();
        } else {
            $error = 'Failed to submit revision request. Please try again.';
        }
    }
}

$revisions_remaining = ($revisions_allowed == 999) ? 'Unlimited' : ($revisions_allowed - $used_revisions);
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
                <h2>Request Revision - Order #<?php echo $order_id; ?></h2>
            </section>

            <article class="alert alert-warning">
                <p>Each revision request (whether accepted or rejected by the freelancer)
                    counts toward your revision limit.
                </p>
            </article>

            <?php if (!empty($error)): ?>
                <article class="alert alert-danger">
                    <p><?php echo $error; ?></p>
                </article>
            <?php endif; ?>

            <section class="revision-info">
                <h3>Revision Limits</h3>
                <article class="info-card">
                    <dl>
                        <dt>Total Revisions Allowed:</dt>
                        <dd>
                            <?php echo ($revisions_allowed == 999) ? 'Unlimited' : $revisions_allowed; ?>
                        </dd>

                        <dt>Revisions Used:</dt>
                        <dd><?php echo $used_revisions; ?></dd>

                        <dt>Revisions Remaining:</dt>
                        <dd><strong><?php echo $revisions_remaining; ?></strong></dd>
                    </dl>
                </article>
            </section>

            <section class="revision-form">
                <h3>Describe the Changes Needed</h3>

                <form method="POST">

                    <section class="form-group">
                        <label for="revision_notes" class="requiredinput">Revision Description </label>

                        <textarea name="revision_notes" id="revision_notes" rows="6" required minlength="50" maxlength="500" placeholder="Please describe in detail what changes you need (50–500 characters)"><?php echo isset($_POST['revision_notes']) ? $_POST['revision_notes'] : ''; ?></textarea>

                        <small>
                            Minimum 50 characters – Maximum 500 characters
                        </small>
                    </section>

                    <section class="form-group checkbox-group">
                        <label>
                            <input type="checkbox" name="confirm" value="1" required>
                            I understand that this revision request will count toward my revision limit,
                            regardless of whether it is accepted or rejected by the freelancer.
                        </label>
                    </section>

                    <section class="form-actions">
                        <button type="submit" class="btn btn-warning">
                            Submit Revision Request
                        </button>

                        <a href="order-details.php?id=<?php echo $order_id; ?>"
                            class="btn btn-secondary">
                            Cancel
                        </a>
                    </section>

                </form>
            </section>

        </article>
    </main>

    <?php include "footer.php"; ?>

</body>


</html>