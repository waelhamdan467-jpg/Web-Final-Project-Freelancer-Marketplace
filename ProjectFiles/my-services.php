<?php
session_start();
include "db.con.php";

// check if user is login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// get data
$stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

//check user is freelancer
if (!$user || $user['role'] !== 'Freelancer') {
    header("Location: login.php");
    exit;
}

// sorting
if (isset($_GET['sort'])) {
    $sort = $_GET['sort'];
} else {
    $sort = 'created_date';
}

if (isset($_GET['order'])) {
    $order = $_GET['order'];
} else {
    $order = 'desc';
}

$allow_sort = [
    'title',
    'category',
    'price',
    'status',
    'featured_status',
    'created_date',
];

if (!in_array($sort, $allow_sort)) {
    $sort = 'created_date';
}

if ($order === 'asc') {
    $order = 'ASC';
} else {
    $order = 'DESC';
}

// handle & submit  
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $service_id = (int)$_POST['service_id'];

    $stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ? AND freelancer_id = ?");
    $stmt->execute([$service_id, $user_id]);
    $service = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($service) {
        if ($_POST['action'] === 'Inactive') {

            // set status to Inactive and remove Featured
            $stmt = $pdo->prepare("UPDATE services SET status = 'Inactive', featured_status = 'No' WHERE service_id = ?");
            $stmt->execute([$service_id]);
            $_SESSION['success'] = "Service updated successfully";
        } elseif ($_POST['action'] === 'Active') {

            // set status to Active
            $stmt = $pdo->prepare("UPDATE services SET status = 'Active' WHERE service_id = ?");
            $stmt->execute([$service_id]);
            $_SESSION['success'] = "Service updated successfully";
        }
    }

    header("Location: my-services.php");
    exit;
}

// get all services for the log in freelancer
$stmt = $pdo->prepare("SELECT * FROM services WHERE freelancer_id = ? ORDER BY $sort $order");
$stmt->execute([$user_id]);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

function SortColumn($text, $sort, $order)
{
    if ($sort === $text) {
        return strtolower($order);
    }
    return '';
}



// calculate statistics number
$total_services = count($services);
$active_services = 0;
$inactive_services = 0;
$featured_services = 0;

foreach ($services as $service) {

    if ($service['status'] === 'Active') {
        $active_services++;
    }

    if ($service['status'] === 'Inactive') {
        $inactive_services++;
    }

    if ($service['featured_status'] === 'Yes') {
        $featured_services++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Services</title>
    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/class.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
    <link rel="stylesheet" href="../style/service.css">
</head>

<body>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main>
        <!-- success message -->
        <?php if (isset($_SESSION['success'])): ?>
            <section>
                <p class="success-message">Success: <?php echo $_SESSION['success']; ?></p>
                <?php unset($_SESSION['success']);
                ?>
            </section>
        <?php endif; ?>

        <!-- statistics card -->
        <section class="container-stat">
            <h2 class="stat-title">Service Statistics</h2>

            <section class="stats-card">
                <h3 class="stat-title">Total Services</h3>
                <p><?php echo $total_services; ?></p>
            </section>

            <section class="stats-card">
                <h3>Active Services</h3>
                <p><?php echo $active_services; ?></p>
            </section>

            <section class="stats-card">
                <h3>Inactive Services</h3>
                <p><?php echo $inactive_services; ?></p>
            </section>

            <section class="stats-card">
                <h3>Featured Services</h3>
                <p><?php echo $featured_services; ?> / 3</p>
            </section>
        </section>

        <br>
        <section class="newservice">
            <h2 class="newservice-title">Your Services</h2>
            <a href="create-service.php" class="newservice-bt">Create New Service</a>
        </section>


        <br>

        <!-- services table -->
        <?php if (count($services) > 0): ?>
            <section class="table-block">

                <table class="contant-table">
                    <thead>
                        <tr>

                            <th>Image</th>
                            <th class="sort <?php echo SortColumn('title', $sort, $order) ?>">
                                <a href="?sort=title&order=<?php echo ($sort === 'title' && $order === 'ASC') ? 'desc' : 'asc' ?>" class="table-sort">
                                    Service Title
                                </a>
                            </th>
                            <th class="sort <?php echo SortColumn('category', $sort, $order) ?>">
                                <a href="?sort=category&order=<?php echo ($sort === 'category' && $order === 'ASC') ? 'desc' : 'asc' ?>" class="table-sort">
                                    Category
                                </a>
                            </th>
                            <th class="sort <?php echo SortColumn('price', $sort, $order) ?>">
                                <a href="?sort=price&order=<?php echo ($sort === 'price' && $order === 'ASC') ? 'desc' : 'asc' ?>" class="table-sort">
                                    Price
                                </a>
                            </th>
                            <th class="sort <?php echo SortColumn('status', $sort, $order) ?>">
                                <a href="?sort=status&order=<?php echo ($sort === 'status' && $order === 'ASC') ? 'desc' : 'asc' ?>" class="table-sort">
                                    Status
                                </a>
                            </th>
                            <th class="sort <?php echo SortColumn('featured_status', $sort, $order) ?>">
                                <a href="?sort=featured_status&order=<?php echo ($sort === 'featured_status' && $order === 'ASC') ? 'desc' : 'asc' ?>" class="table-sort">
                                    Featured
                                </a>
                            </th>
                            <th class="sort <?php echo SortColumn('created_date', $sort, $order) ?>">
                                <a href="?sort=created_date&order=<?php echo ($sort === 'created_date' && $order === 'ASC') ? 'desc' : 'asc' ?>" class="table-sort">
                                    Created Date
                                </a>
                            </th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($services as $service): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($service['image_1'])): ?>
                                        <img src="<?php echo $service['image_1']; ?>" alt="Service Image" title="Service Image 1" class="image">
                                    <?php else: ?>
                                        <small>No Image</small>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a href="service-detail-page.php?id=<?php echo $service['service_id'] ?>" class="navigation">
                                        <?php echo $service['title']; ?>
                                    </a>
                                </td>

                                <td><?php echo $service['category']; ?></td>

                                <td>$<?php echo number_format($service['price'], 2); ?></td>

                                <td>
                                    <p><?php echo $service['status']; ?></p>
                                </td>

                                <td>
                                    <?php if ($service['featured_status'] === 'Yes'): ?>
                                        <p class="featured">Yes</p>
                                    <?php else: ?>
                                        <p>No</p>
                                    <?php endif; ?>
                                </td>

                                <td><?php echo date('Y-m-d', strtotime($service['created_date'])); ?></td>

                                <td>
                                    <section class="edit">
                                        <!-- edit Link -->
                                        <a href="edit-service.php?id=<?php echo $service['service_id']; ?>" class="navigation">Edit</a>

                                        <!-- Activate/Inactive Button -->
                                        <?php if ($service['status'] === 'Active'): ?>
                                            <form method="POST">
                                                <input type="hidden" name="service_id" value="<?php echo $service['service_id']; ?>">
                                                <input type="hidden" name="action" value="Inactive">
                                                <button type="submit">Inactive</button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST">
                                                <input type="hidden" name="service_id" value="<?php echo $service['service_id']; ?>">
                                                <input type="hidden" name="action" value="Active">
                                                <button type="submit">Activate</button>
                                            </form>
                                        <?php endif; ?>
                                    </section>

                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>

        <?php else: ?>
            <section>
                <p>You have no services yet.</p><br>
                <a href="create-service-step1.php" class="first-srevice">Create Your First Service</a>
            </section>
        <?php endif; ?>

    </main>

    <?php include "footer.php"; ?>
</body>

</html>