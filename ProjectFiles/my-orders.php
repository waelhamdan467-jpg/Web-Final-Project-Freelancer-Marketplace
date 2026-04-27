<?php
session_start();
include "db.con.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Get filter status
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'All';

// Build query based on user role
if ($user_role === 'Freelancer') {
    $sql = "SELECT o.order_id, o.service_title, o.price, o.status, o.order_date, o.expected_delivery,
                   u.first_name, u.last_name, u.user_id as other_party_id
            FROM orders o
            JOIN users u ON o.client_id = u.user_id
            WHERE o.freelancer_id = :user_id";
} else {
    $sql = "SELECT o.order_id, o.service_title, o.price, o.status, o.order_date, o.expected_delivery,
                   u.first_name, u.last_name, u.user_id as other_party_id
            FROM orders o
            JOIN users u ON o.freelancer_id = u.user_id
            WHERE o.client_id = :user_id";
}

// Add status filter if not "All"
if ($filter_status !== 'All') {
    $sql .= " AND o.status = :status";
}

$sql .= " ORDER BY o.order_date DESC";

$stmt = $pdo->prepare($sql);
$stmt->bindParam(':user_id', $user_id);
if ($filter_status !== 'All') {
    $stmt->bindParam(':status', $filter_status);
}
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Success message handling
$success_message = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'cancelled') {
        $success_message = 'Order cancelled successfully.';
    } elseif ($_GET['msg'] === 'completed') {
        $success_message = 'Order marked as completed successfully.';
    } elseif ($_GET['msg'] === 'delivered') {
        $success_message = 'Delivery uploaded successfully.';
    } elseif ($_GET['msg'] === 'revision_requested') {
        $success_message = 'Revision request submitted successfully.';
    } elseif ($_GET['msg'] === 'revision_accepted') {
        $success_message = 'Revision accepted and work uploaded successfully.';
    } elseif ($_GET['msg'] === 'revision_rejected') {
        $success_message = 'Revision request rejected successfully.';
    }
}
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
                <h2>My Orders</h2>
            </section>

            <?php if ($success_message): ?>
                <article class="alert alert-success">
                    <p><?php echo $success_message; ?></p>
                </article>
            <?php endif; ?>

            <section class="filter-section">
                <form method="GET" action="my-orders.php" class="filter-form">
                    <label for="status">Filter by Status:</label>
                    <select name="status" id="status">
                        <option value="All" <?php echo $filter_status === 'All' ? 'selected' : ''; ?>>All</option>
                        <option value="Pending" <?php echo $filter_status === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="In Progress" <?php echo $filter_status === 'In Progress' ? 'selected' : ''; ?>>In Progress</option>
                        <option value="Delivered" <?php echo $filter_status === 'Delivered' ? 'selected' : ''; ?>>Delivered</option>
                        <option value="Completed" <?php echo $filter_status === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="Cancelled" <?php echo $filter_status === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                    <button type="submit" class="view-deta">Apply Filter</button>
                </form>
            </section>


            <section class="table-block">
                <?php if (count($orders) > 0): ?>
                    <table class="contant-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Service Title</th>
                                <th><?php echo $user_role === 'freelancer' ? 'Client' : 'Freelancer'; ?></th>
                                <th>Price</th>
                                <th>Status</th>
                                <th>Order Date</th>
                                <th>Expected Delivery</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td><a href="order-details.php?id=<?php echo $order['order_id']; ?>" class="order-link">#<?php echo $order['order_id']; ?></a></td>
                                    <td><?php echo $order['service_title']; ?></td>
                                    <td><?php echo $order['first_name'] . ' ' . $order['last_name']; ?></td>
                                    <td>$<?php echo number_format($order['price'], 2); ?></td>
                                    <td><span class="badge <?php echo getStatusClass($order['status']); ?>"><?php echo $order['status']; ?></span></td>
                                    <td><?php echo date('M d, Y', strtotime($order['order_date'])); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($order['expected_delivery'])); ?></td>
                                    <td>
                                        <a href="order-details.php?id=<?php echo $order['order_id']; ?>" class="view-deta">Details</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <article class="alert alert-info">
                        <p>No orders found.</p>
                    </article>
                <?php endif; ?>
            </section>
        </article>

    </main>

    <?php include "footer.php"; ?>
</body>

</html>