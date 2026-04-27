<?php
session_start();
include "db.con.php";

// get freelancer id from URL
if (isset($_GET['id'])) {
    $freelancer_id = (int) $_GET['id'];
} else {
    header("Location: browse-services.php");
    exit();
}

// check freelancer id
if ($freelancer_id <= 0) {
    header("Location: browse-services.php");
    exit();
}

/* Freelancer information */
$user_sql = "SELECT user_id, first_name, last_name, profile_photo, country, city,
                    registration_date, title, description, skills, experience
             FROM users
             WHERE user_id = ? AND role = 'Freelancer' AND status = 'Active'";

$user_stmt = $pdo->prepare($user_sql);
$user_stmt->execute([$freelancer_id]);
$freelancer = $user_stmt->fetch(PDO::FETCH_ASSOC);

// if freelancer not found
if (!$freelancer) {
    echo "<p>Freelancer not found.</p>";
    exit();
}

/* Freelancer Services information */
$services_sql = "SELECT service_id, title, category, price, image_1, image_2, image_3, featured_status
                 FROM services
                 WHERE freelancer_id = ? AND status = 'Active'
                 ORDER BY created_date DESC";

$services_stmt = $pdo->prepare($services_sql);
$services_stmt->execute([$freelancer_id]);
$services = $services_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?php echo $freelancer['first_name'] . ' ' . $freelancer['last_name']; ?> - Profile</title>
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

    <main>

        <!-- Freelancer Profile Card -->
        <article class="article">
            <section class="freelancer-card">

                <!-- Title -->
                <h1 class="title-card">Freelancer Information</h1>

                <!-- Content -->
                <section class="freelancer-content">

                    <!-- Freelancer information Left -->
                    <section class="freelancer-left">
                        <img class="border-photo"
                            src="<?php echo !empty($freelancer['profile_photo']) ? $freelancer['profile_photo'] : '../images/profilephoto.png'; ?>"
                            alt="<?php echo $freelancer['first_name']; ?>" title="Freelancer Profile Photo">

                        <h2 class="freelancer-name">
                            <?php echo $freelancer['first_name'] . ' ' . $freelancer['last_name']; ?>
                        </h2>

                        <p class="freelancer-location">
                            📍 <?php echo $freelancer['country'] . ' - ' . $freelancer['city']; ?>
                        </p>

                        <p class="freelancer-date">
                            Member since <br>
                            <?php echo $freelancer['registration_date']; ?>
                        </p>
                    </section>

                    <!-- Freelancer information Right -->
                    <section class="freelancer-right">

                        <?php if (!empty($freelancer['title'])): ?>
                            <section class="information">
                                <h3>Professional Title</h3>
                                <p><?php echo $freelancer['title']; ?></p>
                            </section>
                        <?php endif; ?>

                        <?php if (!empty($freelancer['description'])): ?>
                            <section class="information">
                                <h3>About Me</h3>
                                <p><?php echo nl2br($freelancer['description']); ?></p>
                            </section>
                        <?php endif; ?>

                        <?php if (!empty($freelancer['skills'])): ?>
                            <section class="information">
                                <h3>Skills</h3>
                                <p><?php echo $freelancer['skills']; ?></p>
                            </section>
                        <?php endif; ?>

                        <?php if (!empty($freelancer['experience'])): ?>
                            <section class="information">
                                <h3>Experience</h3>
                                <p><?php echo $freelancer['experience']; ?></p>
                            </section>
                        <?php endif; ?>

                    </section>
                </section>
                <br>
                <a href="browse-services.php" class="back">← Back</a>

            </section>

        </article>

        <br>

        <!-- Freelancer Services -->
        <article class="article">
            <section class="services-card">
                <h3 class="title-card">
                    Services by <?php echo $freelancer['first_name'] . ' ' . $freelancer['last_name']; ?>
                </h3>

                <?php if (!empty($services)): ?>
                    <section class="services-grid">
                        <?php foreach ($services as $service): ?>


                            <article class="service-card">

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

                                <?php if ($service['featured_status'] === 'Yes'): ?>
                                    <small class="featured-inprofile">⭐ Featured</small>
                                <?php endif; ?>

                                <a href="service-detail-page.php?id=<?php echo $service['service_id']; ?>">
                                    <img src="<?php echo $service_image; ?>" alt="<?php echo $service['title']; ?>" title="<?php echo $service['title']; ?>">
                                </a>

                                <section class="service-info">
                                    <h4><a href="browse-services.php" class="title-link"><?php echo $service['title']; ?></a> </h4>
                                    <small><?php echo $service['category']; ?></small>
                                    <p>$<?php echo number_format($service['price'], 2); ?></p>
                                </section>
                            </article>

                        <?php endforeach; ?>
                    </section>
                <?php else: ?>
                    <p class="no-services">No services available.</p>
                <?php endif; ?>
            </section>
        </article>


    </main>

    <?php include "footer.php"; ?>

</body>

</html>