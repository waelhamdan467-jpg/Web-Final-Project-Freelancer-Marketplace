<?php
session_start();
include "db.con.php";

// pagination settings
$per_page = 12;

$curr_page = 1; // default

if (isset($_GET['page']) && is_numeric($_GET['page'])) {
    $curr_page = (int)$_GET['page'];
    if ($curr_page < 1) {
        $curr_page = 1;
    }
} else {
    $curr_page = 1;
}


$offset = ((int)$curr_page - 1) * $per_page;

// get search filter
if (isset($_GET['search'])) {
    $search = trim($_GET['search']);
} else {
    $search = '';
}

// get category filter
if (isset($_GET['category'])) {
    $category = trim($_GET['category']);
} else {
    $category = '';
}

// get sort filter
if (isset($_GET['sort'])) {
    $sort = trim($_GET['sort']);
} else {
    $sort = 'newest';
}


$sql = "SELECT s.*, u.first_name, u.last_name, u.profile_photo
        FROM services s
        INNER JOIN users u ON s.freelancer_id = u.user_id
        WHERE s.status = 'Active'";

$params = [];

// apply search filter
if (!empty($search)) {
    $sql .= " AND (s.title LIKE ? OR s.description LIKE ?)";
    $search_param = "%$search%"; //search any part from entered text
    $params[] = $search_param; //title
    $params[] = $search_param; //description
}

// apply category filter
if (!empty($category)) {
    $sql .= " AND s.category = ?";
    $params[] = $category;
}

// Apply sorting
if ($sort === 'oldest') {
    $sql .= " ORDER BY s.created_date ASC";
} elseif ($sort === 'price_low') {
    $sql .= " ORDER BY s.price ASC";
} elseif ($sort === 'price_high') {
    $sql .= " ORDER BY s.price DESC";
} else { // deafult sort
    $sql .= " ORDER BY s.created_date DESC";
}


// get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM services s WHERE s.status = 'Active'";
$count_params = [];

if (!empty($search)) {
    $count_sql .= " AND (s.title LIKE ? OR s.description LIKE ?)";
    $count_params[] = $search_param; //title
    $count_params[] = $search_param; //description
}

if (!empty($category)) {
    $count_sql .= " AND s.category = ?";
    $count_params[] = $category;
}

$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($count_params);
$total_services = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
$total_pages = ceil($total_services / $per_page);

$per_page = (int)$per_page;
$offset = (int)$offset;

// add pagination to main query
$sql .= " LIMIT $per_page OFFSET $offset";

// execute main query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$services = $stmt->fetchAll(PDO::FETCH_ASSOC);

// get featured services
$featured_sql = "SELECT s.*, u.first_name, u.last_name, u.profile_photo
                 FROM services s
                 INNER JOIN users u ON s.freelancer_id = u.user_id
                 WHERE s.status = 'Active' AND s.featured_status = 'Yes'
                 ORDER BY s.created_date DESC
                 LIMIT 6";
$featured_stmt = $pdo->query($featured_sql);
$featured_services = $featured_stmt->fetchAll(PDO::FETCH_ASSOC);

// get all categoryes for filter dropdown
$category_sql = "SELECT DISTINCT category FROM services WHERE status = 'Active' ORDER BY category";
$category_stmt = $pdo->query($category_sql);
$categoryes = $category_stmt->fetchAll(PDO::FETCH_COLUMN);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Services</title>
    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/class.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/browse-server.css">
    <link rel="stylesheet" href="../style/footer.css">

</head>

<body>

    <?php include "header.php" ?>
    <?php include "nav.php" ?>

    <main>
        <article class="article">
            <h1 class="page-title">Browse Services</h1>

            <!-- Search and Filter -->
            <section class="filter">
                <form method="GET" action="browse-services.php" class="form_filter">

                    <!-- Search -->
                    <fieldset class="filter-group">
                        <label for="search">Search</label>
                        <input type="text" id="search" name="search" placeholder="Search services"
                            value="<?php echo $search; ?>">
                    </fieldset>

                    <!-- Category Filter -->
                    <fieldset class="filter-group">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">All categoryes</option>
                            <?php foreach ($categoryes as $cat): ?>
                                <option value="<?php echo $cat; ?>"
                                    <?php echo $category === $cat ? 'selected' : ''; ?>>
                                    <?php echo $cat; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </fieldset>

                    <!-- Sort -->
                    <fieldset class="filter-group">
                        <label for="sort">Sort By</label>
                        <select id="sort" name="sort">
                            <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>
                                Newest First
                            </option>
                            <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>
                                Oldest First
                            </option>
                            <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>
                                Price: Low to High
                            </option>
                            <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>
                                Price: High to Low
                            </option>
                        </select>
                    </fieldset>

                    <!-- Submit Button -->
                    <section class="newservice-bt">
                        <button type="submit">Apply Filters</button>
                    </section>

                </form>
            </section>

            <!-- Results Info -->
            <?php if (!empty($search) || !empty($category)): ?>
                <section class="result">
                    <h2 class="result-title">
                        <?php if (!empty($search)): ?>
                            Search Results for "<?php echo $search; ?>"
                        <?php endif; ?>
                        <?php if (!empty($category)): ?>
                            <?php echo !empty($search) ? ' in ' : ''; ?>
                            Category: <?php echo $category; ?>
                        <?php endif; ?>
                    </h2>
                    <p class="result-link">
                        Result Count <?php echo $total_services; ?> Service<?php echo $total_services !== 1 ? 's' : ''; ?>
                        <a href="browse-services.php">Show All Services</a>
                    </p>
                </section>
            <?php endif; ?>

        </article>

        <br>
        <!-- Featured Services Section -->
        <?php if (!empty($featured_services) && empty($search) && empty($category)): ?>
            <article class="article">

                <h2 class="section-title">Featured Services</h2>
                <section class="services-grid">
                    <?php foreach ($featured_services as $service): ?>
                        <article class="service-card">
                            <a href="service-detail-page.php?id=<?php echo $service['service_id']; ?>" class="service-image-link">
                                <?php if ($service['featured_status'] === 'Yes'): ?>
                                    <small class="featured-badge">⭐ Featured</small>
                                <?php endif; ?>


                                <?php
                                // Determine which image to display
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

            </article>
        <?php endif; ?>


        <br>

        <!-- All Services Section -->
        <article class="article">

            <?php if (!empty($featured_services) && empty($search) && empty($category)): ?>
                <h2 class="section-title">All Services</h2>
            <?php endif; ?>

            <?php if (!empty($services)): ?>
                <section class="services-grid">
                    <?php foreach ($services as $service): ?>
                        <article class="service-card">
                            <?php if ($service['featured_status'] === 'Yes'): ?>
                                <small class="featured-badge">⭐ Featured</small>
                            <?php endif; ?>


                            <a href="service-detail-page.php?id=<?php echo $service['service_id']; ?>" class="service-image-link">
                                <?php
                                // Determine which image to display
                                $service_image = '../images/default-service.jpg';
                                if (!empty($service['image_1'])) {
                                    $service_image = $service['image_1'];
                                } elseif (!empty($service['image_2'])) {
                                    $service_image = $service['image_2'];
                                } elseif (!empty($service['image_3'])) {
                                    $service_image = $service['image_3'];
                                }
                                ?>
                                <img class="service-image"
                                    src="<?php echo $service_image; ?>"
                                    alt="<?php echo $service['title']; ?>">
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

        </article>

        <section>
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <section class="pagination">

                    <!-- Previous -->
                    <?php if ($curr_page > 1): ?>
                        <a href="browse-services.php?page=<?php echo max(1, (int)$curr_page - 1); ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>"
                            class="pagination-link">
                            Previous
                        </a>
                    <?php else: ?>
                        <small class="pagination-disabled">Previous</small>
                    <?php endif; ?>



                    <!-- Page Numbers -->
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i === (int) $curr_page + 1): ?>
                            <small class="pagination-current"><?php echo $i; ?></small>
                        <?php else: ?>
                            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>"
                                class="pagination-link">
                                <?php echo $i; ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <!-- Next -->
                    <?php if ((int)$curr_page < $total_pages): ?>
                        <a href="browse-services.php?page=<?php echo  (int)$curr_page + 2; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&sort=<?php echo urlencode($sort); ?>"
                            class="pagination-link">
                            Next
                        </a>
                    <?php else: ?>
                        <small class="pagination-disabled">Next</small>
                    <?php endif; ?>


                </section>
            <?php endif; ?>
        </section>


    <?php else: ?>
        <!-- No Results -->
        <section class="no-results">
            <h3 class="no-results-title">No services found</h3>
            <p class="no-results-text">Try adjusting your search criteria or filters</p>
            <a href="browse-services.php" class="no-results-link">Show All Services</a>
        </section>
    <?php endif; ?>



    </main>

    <?php include "footer.php"; ?>

</body>

</html>