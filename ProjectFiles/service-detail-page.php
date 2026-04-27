<?php
session_start();
include "db.con.php";

// get service id from URL
if (isset($_GET['id'])) {
    $service_id = (int) $_GET['id'];
} else {
    $service_id = 0;
}

// check service id
if ($service_id <= 0) {
    header("Location: browse-services.php");
    exit();
}

// check if user is logged in and get their id
if (isset($_SESSION['user_id'])) {
    $curr_user = $_SESSION['user_id'];
} else {
    $curr_user = null;
}

// Fetch service details with freelancer information
if ($curr_user) {
    //User is Freelncer, can view all services it self such as Active or InActive 
    $sql = "SELECT s.*, u.user_id, u.first_name, u.last_name, u.profile_photo, u.registration_date
        FROM services s
        INNER JOIN users u ON s.freelancer_id = u.user_id
        WHERE s.service_id = ? AND (s.freelancer_id = ? OR s.status = 'Active')";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$service_id, $curr_user]);
} else {
    //Othe Users can view only Active service  
    $sql = "SELECT s.*, u.user_id, u.first_name, u.last_name, u.profile_photo, u.registration_date
        FROM services s
        INNER JOIN users u ON s.freelancer_id = u.user_id
        WHERE s.service_id = ? AND s.status = 'Active' ";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$service_id]);
}

$service = $stmt->fetch(PDO::FETCH_ASSOC);



// if service not found, show error
if (!$service) {
    echo "Service not found or no longer available.";
    exit();
}

// check if current user is the service owner
$is_owner = false;

if ($curr_user && $curr_user == $service['freelancer_id']) {
    $is_owner = true;
}

// get all service image
$service_image = [];
if (!empty($service['image_1'])) $service_image[] = $service['image_1'];
if (!empty($service['image_2'])) $service_image[] = $service['image_2'];
if (!empty($service['image_3'])) $service_image[] = $service['image_3'];

// if no image, use default
if (empty($service_image)) {
    $service_image[] = '../images/service.png';
}

// update recently Viewed services cookie
$cookie_name = 'recently_viewed';
$cookie_time = 30 * 24 * 60 * 60; // 30 days

// get existing cookie, if it in browser or not
if (isset($_COOKIE[$cookie_name])) {
    $recently_viewed = $_COOKIE[$cookie_name];
} else {
    $recently_viewed = '';
}

if (!empty($recently_viewed)) {
    $view_array = explode(',', $recently_viewed);
} else {
    $view_array = [];
}

// remove current service if exists , to remove redondance
$new_view_array = [];
foreach ($view_array as $id) {
    if ($id != $service_id) {
        $new_view_array[] = $id;
    }
}

$view_array = $new_view_array;


// add current service to end
$view_array[] = $service_id;

// keep only last 4
if (count($view_array) > 4) {
    $view_array = array_slice($view_array, -4); //get last 4 item in array
}

// update cookie to text
$cookie_value = implode(',', $view_array);
setcookie($cookie_name, $cookie_value, time() + $cookie_time, '/');

// get user role
if (isset($_SESSION['role'])) {
    $role_user = $_SESSION['role'];
} else {
    $role_user = null;
}

// check if user is client
if ($role_user === 'Client') {
    $client_user = true;
} else {
    $client_user = false;
}

// check if user is freelancer
if ($role_user === 'Freelancer') {
    $freelance_user = true;
} else {
    $freelance_user = false;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $service['title']; ?> - Service Details</title>
    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
    <link rel="stylesheet" href="../style/service-detail.css">
    <link rel="stylesheet" href="../style/service.css">
</head>

<body>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <!-- Main Layout -->
    <main class="main-content">
        <article class="article">

            <!-- Show notice if service is inactive and user is owner -->
            <?php if ($is_owner && $service['status'] !== 'Active'): ?>
                <p class="inActive-note">
                    This service is currently inactive and not visible to clients.
                </p>
            <?php endif; ?>

            <?php
            if (isset($_SESSION['success_message'])) {
                echo '<section class="success-add-to-cart">' . $_SESSION['success_message'] . '</section>';
                unset($_SESSION['success_message']);
            }

            if (isset($_SESSION['error_message'])) {
                echo '<section class="errorr-add-to-cart">' . $_SESSION['error_message'] . '</section>';
                unset($_SESSION['error_message']);
            }
            ?>

            <!-- Two Column Layout -->
            <section class="service-layout">

                <!-- Left Column (65%) -->
                <section class="service-left-column">

                    <!-- Service Title -->
                    <section class="service-title-section">
                        <h1 class="service-title"><?php echo $service['title']; ?></h1>

                        <!-- Category & Subcategory -->
                        <small class="category">
                            <?php echo $service['category']; ?>
                            <?php if (!empty($service['subcategory'])): ?>
                                > <?php echo $service['subcategory']; ?>
                            <?php endif; ?>
                        </small>

                        <br>

                        <!-- Featured Badge -->
                        <?php if ($service['featured_status'] === 'Yes'): ?>
                            <small class="featured-badge">⭐ Featured</small>
                        <?php endif; ?>

                    </section>

                    <!-- image  -->
                    <!-- Service Images Gallery -->
                    <section class="image-section">

                        <!-- Main Images -->
                        <?php foreach ($service_image as $index => $image):
                            $img_id = 'img' . ($index + 1);
                        ?>
                            <section id="<?php echo $img_id; ?>" class="main-image-wrapper">
                                <img src="<?php echo $image; ?>" alt="Service Image <?php echo $index + 1; ?>" class="main-image">
                            </section>
                        <?php endforeach; ?>

                        <!-- Thumbnails -->
                        <section class="other-image-section">
                            <?php foreach ($service_image as $index => $image):
                                $img_id = 'img' . ($index + 1);
                            ?>
                                <a href="#<?php echo $img_id; ?>">
                                    <img src="<?php echo $image; ?>" class="other-image">
                                </a>
                            <?php endforeach; ?>
                        </section>

                    </section>

                    <!-- Freelancer Info Card -->
                    <section class="freelancer-info-card">
                        <h3 class="card-title">About the Freelancer</h3>
                        <section class="freelancer-content">
                            <figure class="freelancer-photo">
                                <img class="freelancer-photo"
                                    src="<?php echo !empty($service['profile_photo']) ? $service['profile_photo'] : '../images/profilephoto.png'; ?>"
                                    alt="<?php echo $service['first_name']; ?>">
                            </figure>
                            <section class="freelancer-details">
                                <a href="profile-detail.php?id=<?php echo $service['freelancer_id']; ?>"
                                    class="freelancer-name">
                                    <?php echo $service['first_name'] . ' ' . $service['last_name']; ?>
                                </a>
                                <p class="member-since">
                                    Member since: <?php echo $service['registration_date']; ?>
                                </p>
                                <a href="profile-detail.php?id=<?php echo $service['freelancer_id']; ?>"
                                    class="view-profile">View Profile </a>
                            </section>
                        </section>
                    </section>

                    <!-- Service Description -->
                    <section class="service-description-section">
                        <h3 class="section-title-desc">About This Service</h3>
                        <p class="service-description"><?php echo $service['description']; ?></p>
                    </section>

                </section>

                <!--  Booking Card -->
                <aside class="right-column">
                    <section class="booking-card">

                        <!-- Price -->
                        <section class="price-section">
                            <p class="price-label">Starting at</p>
                            <p class="price-number">$<?php echo number_format($service['price'], 2); ?></p>
                        </section>

                        <!-- Service Info -->
                        <section class="service-info-items">
                            <section class="info-item">
                                <p class="time"><?php echo $service['delivery_time']; ?> Days</p>
                            </section>
                            <section class="info-item">
                                <p class="revisions"><?php echo $service['revisions_included']; ?> Included</p>
                            </section>
                        </section>

                        <!-- Buttons -->
                        <section class="button-section">

                            <!--message -->
                            <?php if (isset($_SESSION['success_message'])): ?>
                                <section class="alert alert-success">
                                    <?php
                                    echo htmlspecialchars($_SESSION['success_message']);
                                    unset($_SESSION['success_message']);
                                    ?>
                                </section>
                            <?php endif; ?>

                            <?php if (isset($_SESSION['error_message'])): ?>
                                <section class="alert alert-error">
                                    <?php
                                    echo htmlspecialchars($_SESSION['error_message']);
                                    unset($_SESSION['error_message']);
                                    ?>
                                </section>
                            <?php endif; ?>

                            <!-- Guest User -->
                            <?php if (!$curr_user): ?>
                                <a href="login.php" class="btn order-now">Login to Order</a>

                                <!-- Service Owner -->
                            <?php elseif ($is_owner): ?>
                                <a href="edit-service.php?id=<?php echo $service['service_id']; ?>"
                                    class="btn btn-edit">Edit Service</a>

                                <!-- Client or Freelancer -->
                            <?php else: ?>

                                <?php if ($service['status'] === 'Active'): ?>
                                    <form method="POST" action="add-to-cart.php" class="cart-form">
                                        <input type="hidden" name="service_id" value="<?php echo $service['service_id']; ?>">
                                        <button type="submit" name="action" value="add-to-cart" class="btn add-card">
                                            Add to Cart
                                        </button>
                                        <button type="submit" name="action" value="order_now" class="btn order-now">
                                            Order Now
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <p class="service-inactive-message">This service is not available</p>
                                <?php endif; ?>

                                <a href="contact-seller.php?freelancer_id=<?php echo $service['freelancer_id']; ?>"
                                    class="btn btn-contact">Contact Seller</a>
                            <?php endif; ?>
                        </section>
                    </section>
                </aside>

            </section>

            <!-- Back Button -->
            <br><br>
            <nav>
                <a href="browse-services.php" class="newservice-bt">Back</a>
            </nav>

        </article>
    </main>

    <!-- Footer -->
    <?php include "footer.php"; ?>

</body>

</html>