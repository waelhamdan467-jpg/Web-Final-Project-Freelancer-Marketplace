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
    $response_message = isset($_POST['response_message']) ? trim($_POST['response_message']) : '';

    // Validate response message
    if (empty($response_message)) {
        $error = 'Response message is required.';
    } elseif (strlen($response_message) < 50 || strlen($response_message) > 500) {
        $error = 'Response message must be between 50 and 500 characters.';
    } elseif (!isset($_FILES['revision_files']) || empty($_FILES['revision_files']['name'][0])) {
        $error = 'At least one revised file is required.';
    } else {
        // Validate files
        $files = $_FILES['revision_files'];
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
                $stmt = $pdo->prepare("INSERT INTO file_attachments (order_id, file_path, original_filename, file_size, mime_type, file_type, upload_timestamp) VALUES (:order_id, :file_path, :original_filename, :file_size, :mime_type, 'deliverable', NOW())");

                foreach ($uploaded_files as $file) {
                    $stmt->bindParam(':order_id', $order_id);
                    $stmt->bindParam(':file_path', $file['path']);
                    $stmt->bindParam(':original_filename', $file['original']);
                    $stmt->bindParam(':file_size', $file['size']);
                    $stmt->bindParam(':mime_type', $file['mime']);
                    $stmt->execute();
                }

                // Update revision request
                $update_rev = $pdo->prepare("UPDATE revision_requests SET request_status = 'Accepted', freelancer_response = :response, response_date = NOW() WHERE revision_id = :revision_id");
                $update_rev->bindParam(':response', $response_message);
                $update_rev->bindParam(':revision_id', $revision_id);
                $update_rev->execute();

                // Update order status
                $update_order = $pdo->prepare("UPDATE orders SET status = 'Delivered' WHERE order_id = :order_id");
                $update_order->bindParam(':order_id', $order_id);
                $update_order->execute();

                header("Location: my-orders.php?msg=revision_accepted");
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
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
    <link rel="stylesheet" href="../style/order.css">
</head>

<body>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main class="container">
        <section class="page-header">
            <h2>Accept & Upload Revision - Order #<?php echo $order_id; ?></h2>
        </section>

        <?php if ($error): ?>
            <article class="alert alert-danger">
                <svg width="20" height="20" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM5.354 4.646a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293 5.354 4.646z" />
                </svg>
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
                    <dd><?php echo nl2br(htmlspecialchars($revision['revision_notes'])); ?></dd>
                </dl>
            </article>
        </section>

        <section class="revision-response-form">
            <h3>Upload Revised Work</h3>
            <form method="POST" action="" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="response_message">Response Message: *</label>
                    <textarea name="response_message" id="response_message" rows="4" required minlength="50" maxlength="500" placeholder="Describe the changes you've made (50-500 characters)"><?php echo isset($_POST['response_message']) ? htmlspecialchars($_POST['response_message']) : ''; ?></textarea>
                    <small>Character count: <span id="char-count">0</span> / 500 (minimum 50)</small>
                </div>

                <div class="form-group">
                    <label for="revision_files">Revised Files: * (1-5 files, max 50MB each)</label>
                    <input type="file" name="revision_files[]" id="revision_files" multiple required accept="*/*">
                    <small>Upload your revised work files. You can upload between 1 and 5 files. Maximum file size: 50MB per file.</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Accept & Upload Revision</button>
                    <a href="order-details.php?id=<?php echo $order_id; ?>" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </section>
    </main>

    <?php include "footer.php"; ?>

    <script>
        // Character counter
        const textarea = document.getElementById('response_message');
        const charCount = document.getElementById('char-count');

        textarea.addEventListener('input', function() {
            charCount.textContent = this.value.length;
        });

        // Initial count
        charCount.textContent = textarea.value.length;
    </script>
</body>

</html>