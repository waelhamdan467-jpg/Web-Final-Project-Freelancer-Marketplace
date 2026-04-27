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
$stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = :order_id AND freelancer_id = :user_id");
$stmt->bindParam(':order_id', $order_id);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if order exists and is in correct status
if (!$order) {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>Order not found or Access denied.</p></article></main></body></html>');
}

if (!in_array($order['status'], ['In Progress', 'Revision Requested'])) {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>Cannot upload delivery for this order. Order status must be "In Progress" or "Revision Requested".</p></article></main></body></html>');
}

$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $delivery_message = isset($_POST['delivery_message']) ? trim($_POST['delivery_message']) : '';
    $delivery_notes = isset($_POST['delivery_notes']) ? trim($_POST['delivery_notes']) : '';

    // Validate delivery message
    if (empty($delivery_message)) {
        $error = 'Delivery message is required.';
    } elseif (strlen($delivery_message) < 50 || strlen($delivery_message) > 500) {
        $error = 'Delivery message must be between 50 and 500 characters.';
    } elseif (!isset($_FILES['delivery_files']) || empty($_FILES['delivery_files']['name'][0])) {
        $error = 'At least one delivery file is required.';
    } else {
        // Validate files
        $files = $_FILES['delivery_files'];
        $file_count = count($files['name']);

        if ($file_count > 5) {
            $error = 'Maximum 5 files allowed.';
        } else {
            $upload_errors = [];
            $uploaded_files = [];

            // Create upload directory
            $upload_dir = "uploads/orders/" . $order_id . "/deliverables/";
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            // Process each file
            for ($i = 0; $i < $file_count; $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $file_size = $files['size'][$i];
                    $max_size = 50 * 1024 * 1024; // 50MB

                    if ($file_size > $max_size) {
                        $upload_errors[] = $files['name'][$i] . ' exceeds 50MB limit.';
                        continue;
                    }

                    $original_filename = $files['name'][$i];
                    $file_extension = pathinfo($original_filename, PATHINFO_EXTENSION);
                    $new_filename = uniqid() . '_' . time() . '.' . $file_extension;
                    $file_path = $upload_dir . $new_filename;

                    if (move_uploaded_file($files['tmp_name'][$i], $file_path)) {
                        $uploaded_files[] = [
                            'path' => $file_path,
                            'original' => $original_filename,
                            'size' => $file_size,
                            'mime' => $files['type'][$i]
                        ];
                    } else {
                        $upload_errors[] = 'Failed to upload ' . $original_filename;
                    }
                }
            }

            if (count($upload_errors) > 0) {
                $error = implode('<br>', $upload_errors);
            } elseif (count($uploaded_files) === 0) {
                $error = 'No files were uploaded successfully.';
            } else {
                // Insert files into database
                $stmt = $pdo->prepare("INSERT INTO file_attachments  (order_id, file_path, original_filename, file_size, file_type, upload_timestamp)
                 VALUES (:order_id, :file_path, :original_filename, :file_size, :file_type, NOW()) ");

                foreach ($uploaded_files as $file) {
                    $stmt->bindParam(':order_id', $order_id, PDO::PARAM_INT);
                    $stmt->bindParam(':file_path', $file['path']);
                    $stmt->bindParam(':original_filename', $file['original']);
                    $stmt->bindParam(':file_size', $file['size'], PDO::PARAM_INT);
                    $stmt->bindParam(':file_type', $file['mime']);

                    $stmt->execute();
                }


                // Update order status and delivery notes
                $update_stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered', deliverable_notes = :notes WHERE order_id = :order_id");
                $notes = "Delivery Message: " . $delivery_message . ($delivery_notes ? "\n\nAdditional Notes: " . $delivery_notes : "");
                $update_stmt->bindParam(':notes', $notes);
                $update_stmt->bindParam(':order_id', $order_id);
                $update_stmt->execute();

                // If it was a revision, update the revision request status
                if ($order['status'] === 'Revision Requested') {
                    $rev_stmt = $pdo->prepare("UPDATE revision_requests SET request_status = 'Accepted', response_date = NOW() WHERE order_id = :order_id AND request_status = 'New'");
                    $rev_stmt->bindParam(':order_id', $order_id);
                    $rev_stmt->execute();
                }

                header("Location: my-orders.php?msg=delivered");
                exit();
            }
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
                <h2>Upload Delivery - Order #<?php echo $order_id; ?></h2>
            </section>

            <?php if ($error): ?>
                <article class="alert alert-danger">
                    <p><?php echo $error; ?></p>
                </article>
            <?php endif; ?>

            <section class="order-summary">
                <h3>Order Details</h3>
                <article class="info-card">
                    <dl>
                        <dt>Service:</dt>
                        <dd><?php echo $order['service_title']; ?></dd>

                        <dt>Requirements:</dt>
                        <dd><?php echo nl2br($order['requirements']); ?></dd>

                        <dt>Expected Delivery:</dt>
                        <dd><?php echo date('M d, Y', strtotime($order['expected_delivery'])); ?></dd>
                    </dl>
                </article>
            </section>

            <section class="delivery-form">
                <fieldset>
                    <legend>Upload Your Work</legend>
                    <form method="POST" action="" enctype="multipart/form-data">
                        <section class="form-group">
                            <label for="delivery_message" class="requiredinput">Delivery Message:</label>
                            <textarea name="delivery_message" id="delivery_message" rows="4" required minlength="50" maxlength="500" ] placeholder="Describe the work you've completed (50-500 characters)"><?php echo isset($_POST['delivery_message']) ? htmlspecialchars($_POST['delivery_message']) : ''; ?></textarea>
                            <small>
                                Message length must be between <strong>50</strong> and <strong>500</strong> characters.
                            </small>
                        </section>


                        <section class="form-group">
                            <label for="delivery_files" class="requiredinput"> Delivery Files: (1–5 files, max 50MB each) </label>

                            <input type="file" name="delivery_files[]" id="delivery_files" multiple required accept="*/*">

                            <small>
                                Select between 1 and 5 files. Each file must not exceed 50MB.
                            </small>
                        </section>

                        <section class="form-group">
                            <label for="delivery_notes" class="optionalinput">Additional Notes:</label>
                            <textarea name="delivery_notes" id="delivery_notes" rows="3" placeholder="Any additional information for the client"><?php echo isset($_POST['delivery_notes']) ? $_POST['delivery_notes'] : ''; ?></textarea>
                        </section>

                        <section class="form-actions">
                            <button type="submit" class="btn btn-primary">Upload Delivery</button>
                            <a href="order-details.php?id=<?php echo $order_id; ?>" class="btn btn-secondary">Cancel</a>
                        </section>
                    </form>
                </fieldset>

            </section>
    </main>

    <?php include "footer.php"; ?>


</body>

</html>