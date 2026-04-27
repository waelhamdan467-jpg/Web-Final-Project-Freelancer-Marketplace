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
$stmt = $pdo->prepare("SELECT o.*, s.category, s.subcategory, 
                        c.first_name as client_fname, c.last_name as client_lname, c.profile_photo as client_photo,
                        f.first_name as freelancer_fname, f.last_name as freelancer_lname, f.profile_photo as freelancer_photo
                        FROM orders o
                        LEFT JOIN services s ON o.service_id = s.service_id
                        LEFT JOIN users c ON o.client_id = c.user_id
                        LEFT JOIN users f ON o.freelancer_id = f.user_id
                        WHERE o.order_id = :order_id");
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if order exists and user has access
if (!$order || ($order['client_id'] != $user_id && $order['freelancer_id'] != $user_id)) {
    die('<html><head><title>Error</title><link rel="stylesheet" href="style.css"></head><body><main class="container"><article class="alert alert-danger"><p>Order not found or Access denied.</p></article></main></body></html>');
}

$is_client = ($order['client_id'] == $user_id);
$is_freelancer = ($order['freelancer_id'] == $user_id);

// Get requirement files
$stmt = $pdo->prepare("SELECT * FROM file_attachments WHERE order_id = :order_id AND file_type = 'requirement' ORDER BY upload_timestamp ASC");
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$requirement_files = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get deliverable files
$stmt = $pdo->prepare("SELECT * FROM file_attachments WHERE order_id = :order_id AND file_type = 'deliverable' ORDER BY upload_timestamp DESC");
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$deliverable_files = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get revision requests
$stmt = $pdo->prepare("SELECT * FROM revision_requests WHERE order_id = :order_id ORDER BY request_date ASC");
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Count revision stats
$total_revisions = count($revisions);
$accepted_revisions = 0;
$rejected_revisions = 0;
$pending_revisions = 0;

foreach ($revisions as $rev) {
    if ($rev['request_status'] === 'Accepted') $accepted_revisions++;
    elseif ($rev['request_status'] === 'Rejected') $rejected_revisions++;
    elseif ($rev['request_status'] === 'New') $pending_revisions++;
}

$revisions_used = $accepted_revisions + $rejected_revisions;
$revisions_remaining = ($order['revisions_included'] == 999) ? 'Unlimited' : ($order['revisions_included'] - $revisions_used);

function getStatusBadgeClass($status)
{
    $map = [
        'Pending' => 'statuspending',
        'In Progress' => 'status-inprogress',
        'Delivered' => 'statuscompleted',
        'Completed' => 'statuscompleted',
        'Cancelled' => 'statuscancelled',
        'Revision Requested' => 'badgewarning'
    ];
    return isset($map[$status]) ? $map[$status] : 'badgestatus';
}


function formatFileSize($bytes)
{
    if ($bytes >= 1073741824) {
        return number_format($bytes / 1073741824, 2) . ' GB';
    } elseif ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 2) . ' MB';
    } elseif ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }
    return $bytes . ' bytes';
}

function getFileIcon($mime_type)
{
    if (strpos($mime_type, 'image') !== false) return 'image';
    if (strpos($mime_type, 'pdf') !== false) return 'pdf';
    if (strpos($mime_type, 'word') !== false) return 'word';
    if (strpos($mime_type, 'zip') !== false) return 'zip';
    return '📎';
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
        <article class="arrr">
            <section class="page-header">
                <h2>Order Details #<?php echo $order_id; ?></h2>
                <span class="badge <?php echo getStatusBadgeClass($order['status']); ?>"><?php echo $order['status']; ?></span>
            </section>

            <?php if ($order['status'] === 'Delivered' && $is_client): ?>
                <article class="alert alert-info">
                    <p>The freelancer has delivered the work. Please review and mark as completed or request revisions if needed.</p>
                </article>
            <?php endif; ?>

            <?php if ($order['status'] === 'Revision Requested' && $is_freelancer): ?>
                <article class="alert alert-warning">
                    <p>The client has requested a revision. Please review the request and respond.</p>
                </article>
            <?php endif; ?>

            <section class="order-info-grid">
                <article class="info-card">
                    <h3>Order Information</h3>
                    <dl>
                        <dt>Order ID:</dt>
                        <dd>#<?php echo $order_id; ?></dd>

                        <dt>Service:</dt>
                        <dd><?php echo $order['service_title']; ?></dd>

                        <dt>Category:</dt>
                        <dd><?php echo $order['category'] . ' > ' . $order['subcategory']; ?></dd>

                        <dt>Order Date:</dt>
                        <dd><?php echo date('M d, Y', strtotime($order['order_date'])); ?></dd>

                        <dt>Expected Delivery:</dt>
                        <dd><?php echo date('M d, Y', strtotime($order['expected_delivery'])); ?></dd>

                        <?php if ($order['completion_date']): ?>
                            <dt>Completion Date:</dt>
                            <dd><?php echo date('M d, Y', strtotime($order['completion_date'])); ?></dd>
                        <?php endif; ?>
                    </dl>
                </article>

                <article class="info-card">
                    <h3>Pricing Details</h3>
                    <dl>
                        <dt>Service Price:</dt>
                        <dd>$<?php echo number_format($order['price'], 2); ?></dd>

                        <dt>Platform Fee:</dt>
                        <dd>$0.00</dd>

                        <dt>Total:</dt>
                        <dd><strong>$<?php echo number_format($order['price'], 2); ?></strong></dd>

                        <dt>Payment Method:</dt>
                        <dd><?php echo $order['payment_method']; ?></dd>
                    </dl>
                </article>

                <article class="info-card">
                    <h3>Service Details</h3>
                    <dl>
                        <dt>Delivery Time:</dt>
                        <dd><?php echo $order['delivery_time']; ?> days</dd>

                        <dt>Revisions Included:</dt>
                        <dd><?php echo ($order['revisions_included'] == 999) ? 'Unlimited' : $order['revisions_included']; ?></dd>
                    </dl>
                </article>

                <article class="info-card">
                    <h3><?php echo $is_client ? 'Freelancer' : 'Client'; ?> Information</h3>
                    <section class="user-info">
                        <?php
                        $other_photo = $is_client ? $order['freelancer_photo'] : $order['client_photo'];
                        $other_name = $is_client ? ($order['freelancer_fname'] . ' ' . $order['freelancer_lname']) : ($order['client_fname'] . ' ' . $order['client_lname']);
                        ?>
                        <?php if ($other_photo): ?>
                            <img src="<?php echo $other_photo; ?>" alt="Profile Photo" class="profile-photo">
                        <?php else: ?>
                            <p class="profile-photo-placeholder"><?php echo strtoupper(substr($other_name, 0, 1)); ?></p>
                        <?php endif; ?>
                        <p><strong><?php echo $other_name; ?></strong></p>
                    </section>
                </article>
            </section>

            <section class="order-requirements">
                <h3>Service Requirements</h3>
                <article class="requirements-card">
                    <p><?php echo nl2br($order['requirements']); ?></p>

                    <?php if ($order['deliverable_notes']): ?>
                        <section class="special-notes">
                            <h4>Special Instructions:</h4>
                            <p><?php echo nl2br($order['deliverable_notes']); ?></p>
                        </section>
                    <?php endif; ?>

                    <?php if (count($requirement_files) > 0): ?>
                        <section class="attached-files">
                            <h4>Attached Files:</h4>
                            <?php foreach ($requirement_files as $file): ?>
                                <article class="file-item">
                                    <span class="file-icon"><?php echo getFileIcon($file['mime_type']); ?></span>
                                    <section class="file-info">
                                        <a href="download.php?file_id=<?php echo $file['file_id']; ?>" class="file-name"><?php echo $file['original_filename']; ?></a>
                                        <p class="file-meta"><?php echo formatFileSize($file['file_size']); ?> • <?php echo date('M d, Y', strtotime($file['upload_timestamp'])); ?></p>
                                    </section>
                                </article>
                            <?php endforeach; ?>
                        </section>
                    <?php endif; ?>
                </article>
            </section>

            <?php if (count($deliverable_files) > 0): ?>
                <section class="delivery-files">
                    <h3>Delivered Files</h3>
                    <section class="files-list">
                        <?php foreach ($deliverable_files as $file): ?>
                            <article class="file-item">
                                <span class="file-icon"><?php echo getFileIcon($file['mime_type']); ?></span>
                                <section class="file-info">
                                    <a href="download.php?file_id=<?php echo $file['file_id']; ?>" class="file-name"><?php echo $file['original_filename']; ?></a>
                                    <p class="file-meta"><?php echo formatFileSize($file['file_size']); ?> • <?php echo date('M d, Y H:i', strtotime($file['upload_timestamp'])); ?></p>
                                </section>
                            </article>
                        <?php endforeach; ?>
                    </section>
                </section>
            <?php endif; ?>

            <?php if (count($revisions) > 0): ?>
                <section class="revision-history-section">
                    <h3>Revision History</h3><br>
                    <article class="revision-card">
                        <section class="revision-summary">
                            <section class="summary-item">
                                <span class="summary-number"><?php echo $total_revisions; ?></span>
                                <span class="summary-label">Total Requests</span>
                            </section>
                            <section class="summary-item summary-accepted">
                                <span class="summary-number"><?php echo $accepted_revisions; ?></span>
                                <span class="summary-label">Accepted</span>
                            </section>
                            <section class="summary-item summary-rejected">
                                <span class="summary-number"><?php echo $rejected_revisions; ?></span>
                                <span class="summary-label">Rejected</span>
                            </section>
                            <section class="summary-item summary-pending">
                                <span class="summary-number"><?php echo $pending_revisions; ?></span>
                                <span class="summary-label">Pending</span>
                            </section>
                            <section class="summary-item">
                                <span class="summary-number"><?php echo $revisions_remaining; ?></span>
                                <span class="summary-label">Remaining</span>
                            </section>
                        </section>

                        <table class="revision-table">
                            <thead>
                                <tr>
                                    <th>Request #</th>
                                    <th>Date</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th>Response</th>
                                    <th>Response Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($revisions as $index => $rev): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($rev['request_date'])); ?></td>
                                        <td><?php echo $rev['revision_notes']; ?></td>
                                        <td><span class="badge badge-<?php echo strtolower($rev['request_status']); ?>"><?php echo $rev['request_status']; ?></span></td>
                                        <td><?php echo $rev['freelancer_response'] ? $rev['freelancer_response'] : '-'; ?></td>
                                        <td><?php echo $rev['response_date'] ? date('M d, Y', strtotime($rev['response_date'])) : '-'; ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </article>
                </section>
            <?php endif; ?>

            <section class="order-timeline">
                <h3>Order Timeline</h3>
                <section class="timeline-container">
                    <article class="timeline-item <?php echo in_array($order['status'], ['Pending', 'In Progress', 'Delivered', 'Completed', 'Revision Requested']) ? 'completed' : ''; ?>">
                        <p class="timeline-icon">🗂️</p>
                        <section class="timeline-content">
                            <h4>Order Placed</h4>
                            <time><?php echo date('M d, Y H:i', strtotime($order['order_date'])); ?></time>
                            <p>Order was created and payment processed</p>
                        </section>
                    </article>

                    <?php if (in_array($order['status'], ['In Progress', 'Delivered', 'Completed', 'Revision Requested'])): ?>
                        <article class="timeline-item completed">
                            <p class="timeline-icon">🚀</p>
                            <section class="timeline-content">
                                <h4>Work Started</h4>
                                <time>In Progress</time>
                                <p>Freelancer started working on the order</p>
                            </section>
                        </article>
                    <?php endif; ?>

                    <?php if (in_array($order['status'], ['Delivered', 'Completed', 'Revision Requested'])): ?>
                        <article class="timeline-item completed">
                            <p class="timeline-icon">📦</p>
                            <section class="timeline-content">
                                <h4>Work Delivered</h4>
                                <time>Delivered</time>
                                <p>Freelancer submitted the deliverables</p>
                            </section>
                        </article>
                    <?php endif; ?>

                    <?php if ($order['status'] === 'Completed'): ?>
                        <article class="timeline-item completed">
                            <p class="timeline-icon">✅</p>
                            <section class="timeline-content">
                                <h4>Order Completed</h4>
                                <time><?php echo date('M d, Y H:i', strtotime($order['completion_date'])); ?></time>
                                <p>Order marked as completed by client</p>
                            </section>
                        </article>
                    <?php endif; ?>

                    <?php if ($order['status'] === 'Cancelled'): ?>
                        <article class="timeline-item completed">
                            <p class="timeline-icon">❌</p>
                            <section class="timeline-content">
                                <h4>Order Cancelled</h4>
                                <time>Cancelled</time>
                                <p>Order was cancelled</p>
                            </section>
                        </article>
                    <?php endif; ?>
                </section>
            </section>

            <section class="order-actions">
                <?php if ($order['status'] === 'Pending' && $is_client): ?>
                    <a href="cancel-order.php?id=<?php echo $order_id; ?>" class="btn btn-danger">Cancel Order</a>
                <?php endif; ?>

                <?php if ($order['status'] === 'Pending' && $is_freelancer): ?>
                    <a href="start-order.php?id=<?php echo $order_id; ?>" class="btn btn-primary">Start Working</a>
                <?php endif; ?>

                <?php if ($order['status'] === 'In Progress' && $is_freelancer): ?>
                    <a href="upload-delivery.php?id=<?php echo $order_id; ?>" class="btn btn-primary">Upload Delivery</a>
                <?php endif; ?>

                <?php if ($order['status'] === 'Delivered' && $is_client): ?>
                    <a href="complete-order.php?id=<?php echo $order_id; ?>" class="btn btn-success">Mark as Completed</a>
                    <?php
                    $can_request_revision = ($order['revisions_included'] == 999) || ($revisions_used < $order['revisions_included']);
                    if ($can_request_revision):
                    ?>
                        <a href="request-revision.php?id=<?php echo $order_id; ?>" class="btn btn-warning">Request Revision</a>
                    <?php else: ?>
                        <button class="btn btn-secondary" disabled>No Revisions Left</button>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($order['status'] === 'Revision Requested' && $is_freelancer): ?>
                    <?php
                    // Get the latest pending revision
                    $stmt = $pdo->prepare("SELECT * FROM revision_requests WHERE order_id = :order_id AND request_status = 'New' ORDER BY request_date DESC LIMIT 1");
                    $stmt->bindParam(':order_id', $order_id);
                    $stmt->execute();
                    $pending_revision = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($pending_revision):
                    ?>
                        <a href="respond-revision.php?id=<?php echo $order_id; ?>&revision_id=<?php echo $pending_revision['revision_id']; ?>" class="btn btn-primary">Accept & Upload Revision</a>
                        <a href="reject-revision.php?id=<?php echo $order_id; ?>&revision_id=<?php echo $pending_revision['revision_id']; ?>" class="btn btn-danger">Reject Revision</a>
                    <?php endif; ?>
                <?php endif; ?>

                <a href="my-orders.php" class="btn btn-secondary">Back to Orders</a>
            </section>
        </article>

    </main>

    <?php include "footer.php"; ?>
</body>

</html>