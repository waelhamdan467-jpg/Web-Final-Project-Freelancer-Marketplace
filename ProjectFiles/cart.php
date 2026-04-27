<?php
session_start();
include "db.con.php";

//  check if user is logg in 
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error_message'] = "Please login to view cart";
    header('Location: login.php');
    exit();
}

//  check if user is client
if ($_SESSION['role'] !== 'Client') {
    $_SESSION['error_message'] = "Please login as client to view cart";
    header('Location: login.php');
    exit();
}

// initialize  cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
    $_SESSION['cart_count'] = 0;
}

$cart_items = $_SESSION['cart'];
$subtotal = 0;
$service_fee_total = 0;

// claculate price
foreach ($cart_items as $item) {
    $subtotal += $item['price'];
    $service_fee_total += $item['price'] * 0.05;
}

$total = $subtotal + $service_fee_total;

$recently_viewed = [];

if (isset($_COOKIE['recently_viewed']) && !empty($_COOKIE['recently_viewed'])) {

    // cookie is comma-separated string
    $viewed_ids = explode(',', $_COOKIE['recently_viewed']);

    // keep only last 4
    $viewed_ids = array_slice($viewed_ids, -4);

    // ensure values are numeric
    $viewed_ids = array_filter($viewed_ids, 'is_numeric');

    if (!empty($viewed_ids)) {

        $placeholders = implode(',', array_fill(0, count($viewed_ids), '?'));

        $sql = "SELECT s.*, u.first_name, u.last_name, u.profile_photo
            FROM services s
            INNER JOIN users u ON s.freelancer_id = u.user_id
            WHERE s.service_id IN ($placeholders) AND s.status = 'Active'
            LIMIT 4 ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($viewed_ids);
        $recently_viewed = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart</title>
    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/cart.css">
    <link rel="stylesheet" href="../style/footer.css">
    <link rel="stylesheet" href="../style/browse-server.css">
    <link rel="stylesheet" href="../style/service.css">
</head>

<body>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main class="main-cart">
        <article class="article-cart">
            <h1 class="page-title">Shopping Cart</h1>

            <!-- message -->
            <section>
                <?php if (isset($_SESSION['success_message'])): ?>
                    <section class="alert alert-success">
                        <?php
                        echo $_SESSION['success_message'];
                        unset($_SESSION['success_message']);
                        ?>
                    </section>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <section class="alert alert-error">
                        <?php
                        echo $_SESSION['error_message'];
                        unset($_SESSION['error_message']);
                        ?>
                    </section>
                <?php endif; ?>

                <?php if (isset($_SESSION['warning_message'])): ?>
                    <section class="alert alert-warning">
                        <?php
                        echo $_SESSION['warning_message'];
                        unset($_SESSION['warning_message']);
                        ?>
                    </section>
                <?php endif; ?>
            </section>


            <!-- Empty Cart -->
            <?php if (empty($cart_items)): ?>

                <section class="empty-cart">
                    <section class="empty-cart-icon">
                        <a href="browse-services.php">
                            <img src="../images/cart.png" alt="Shopping Cart" title="Shopping Cart" class="icon-cart">
                        </a>

                    </section>
                    <h2>Your cart is empty</h2>
                    <a href="browse-services.php">
                        <button class="browse-service">Browse Services</button>
                    </a>
                </section>

                <!-- Recently Viewed Services -->
                <?php if (!empty($recently_viewed)): ?>
                    <section class="recently-viewed">
                        <h2 class="section-title">Recently Viewed Services</h2>
                        <section class="services-grid">
                            <?php foreach ($recently_viewed as $service): ?>
                                <article class="service-card">
                                    <a href="service-detail-page.php?id=<?php echo $service['service_id']; ?>" class="service-image-link">
                                        <?php
                                        $service_image = '../images/default-service.jpg';
                                        if (!empty($service['image_1'])) {
                                            $service_image = $service['image_1'];
                                        } elseif (!empty($service['image_2'])) {
                                            $service_image = $service['image_2'];
                                        } elseif (!empty($service['image_3'])) {
                                            $service_image = $service['image_3'];
                                        }
                                        ?>
                                        <img class="service-image" src="<?php echo $service_image; ?>" alt="<?php echo $service['title']; ?>">
                                    </a>

                                    <section class="service-content">
                                        <h3 class="service-title">
                                            <a href="service-detail-page.php?id=<?php echo $service['service_id']; ?>" class="service-title-link">
                                                <?php echo $service['title']; ?>
                                            </a>
                                        </h3>

                                        <section class="freelancer-info">
                                            <img class="freelancer-photo"
                                                src="<?php echo !empty($service['profile_photo']) ? $service['profile_photo'] : '../images/profilephoto.png'; ?>"
                                                alt="<?php echo $service['first_name']; ?>">
                                            <small class="freelancer-name">
                                                <?php echo $service['first_name'] . ' ' . $service['last_name']; ?>
                                            </small>
                                        </section>

                                        <section class="service-meta">
                                            <small class="service-category">
                                                <?php echo $service['category']; ?>
                                            </small>
                                            <small class="service-price">
                                                Starting at $<?php echo number_format($service['price'], 2); ?>
                                            </small>
                                        </section>
                                    </section>
                                </article>
                            <?php endforeach; ?>
                        </section>
                    </section>
                <?php endif; ?>

            <?php else: ?>

                <!-- Cart has service - Not Empty -->
                <section class="cart-layout">

                    <!-- Main - Table -->
                    <section class="table-block">

                        <table class="contant-table">
                            <thead>
                                <tr>
                                    <th>Service</th>
                                    <th>Title</th>
                                    <th>Freelancer</th>
                                    <th>Category</th>
                                    <th>Delivery</th>
                                    <th>Revisions</th>
                                    <th>Price</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart_items as $index => $item): ?>
                                    <tr>
                                        <td class="service-cell">
                                            <a href="service-detail-page.php?id=<?php echo $item['service_id']; ?>">
                                                <img src="<?php echo $item['image']; ?>" alt="<?php echo $item['title']; ?>" class="image">
                                            </a>
                                        </td>

                                        <td><a href="service-detail-page.php?id=<?php echo $item['service_id']; ?>" class="navigation">
                                                <?php echo $item['title']; ?>
                                            </a>
                                        </td>
                                        <td>
                                            <p><?php echo $item['freelancer_name']; ?></p>
                                        </td>

                                        <td>
                                            <p><?php echo $item['category']; ?></p>
                                        </td>
                                        <td><?php echo intval($item['delivery_time']); ?> days</td>
                                        <td>
                                            <?php
                                            if ($item['revisions_included'] == 999) {
                                                echo "Unlimited";
                                            } else {
                                                echo intval($item['revisions_included']);
                                            }
                                            ?>
                                        </td>
                                        <td>$<?php echo number_format($item['price'], 0); ?></td>
                                        <td>
                                            <form action="remove_from_cart.php" method="POST">
                                                <input type="hidden" name="cart_index" value="<?php echo $index; ?>">
                                                <button type="submit" class="delete-service" title="Remove from cart">X</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </section>

                    <!-- Summary Sidebar -->
                    <aside class="cart-sidebar">
                        <section class="sidebar-container">
                            <h2>Order Summary</h2>

                            <section class="sidebar-item">
                                <section class="sidebar-row">
                                    <p>Subtotal</p>
                                    <p class="price">$<?php echo number_format($subtotal, 2); ?></p>
                                </section>
                                <section class="sidebar-row">
                                    <p>Service Fee (5%)</p>
                                    <p class="price">$<?php echo number_format($service_fee_total, 2); ?></p>
                                </section>
                                <hr>
                                <section class="sidebar-row total-row">
                                    <p class="price">Total</p>
                                    <p class="total">$<?php echo number_format($total, 2); ?></p>
                                </section>
                            </section>

                            <form action="checkout.php" method="POST">
                                <button type="submit" class="checkout-button">Proceed to Checkout</button>
                            </form>
                        </section>
                    </aside>

                </section>

            <?php endif; ?>
        </article>



    </main>

    <?php include "footer.php"; ?>

</body>

</html>