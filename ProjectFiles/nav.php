<?php
if (isset($_SESSION['user_id'])) {
    $user_sesion = $_SESSION['user_id'];
} else {
    $user_sesion = null;
}

if (isset($_SESSION['role'])) {
    $role = $_SESSION['role'];
} else {
    $role = null;
}

// this method use to get current page name
$curr_page = basename($_SERVER['PHP_SELF']);
?>

<section class="link">
    <nav>
        <?php if (!$user_sesion): ?>

            <!-- Guest User -->
            <a href="Home.php" class="<?php echo ($curr_page === 'Home.php') ? 'current' : ''; ?>">Home</a>
            <a href="browse-services.php" class="<?php echo ($curr_page === 'browse-services.php') ? 'current' : ''; ?>">Browse Services</a>
            <a href="login.php" class="<?php echo ($curr_page === 'login.php') ? 'current' : ''; ?>">Login</a>
            <a href="Sign_up.php" class="<?php echo ($curr_page === 'Sign_up.php') ? 'current' : ''; ?>">Sign Up</a>

        <?php elseif ($role === 'Client'): ?>

            <!-- Client User -->
            <a href="Home.php" class="<?php echo ($curr_page === 'Home.php') ? 'current' : ''; ?>">Home</a>
            <a href="browse-services.php" class="<?php echo ($curr_page === 'browse-services.php') ? 'current' : ''; ?>">Browse Services</a>
            <a href="cart.php" class="<?php echo ($curr_page === 'cart.php') ? 'current' : ''; ?>">Shopping Cart</a>
            <a href="my-orders.php" class="<?php echo ($curr_page === 'my-orders.php') ? 'current' : ''; ?>">My Orders</a>
            <a href="profile.php" class="<?php echo ($curr_page === 'profile.php') ? 'current' : ''; ?>">My Profile</a>
            <a href="logout.php" class="<?php echo ($curr_page === 'logout.php') ? 'current' : ''; ?>">Logout</a>

        <?php elseif ($role === 'Freelancer'): ?>

            <!-- Freelancer User -->
            <a href="Home.php" class="<?php echo ($curr_page === 'Home.php') ? 'current' : ''; ?>">Home</a>
            <a href="browse-services.php" class="<?php echo ($curr_page === 'browse-services.php') ? 'current' : ''; ?>">Browse Services</a>
            <a href="my-services.php" class="<?php echo ($curr_page === 'my-services.php') ? 'current' : ''; ?>">My Services</a>
            <a href="my-orders.php" class="<?php echo ($curr_page === 'my-orders.php') ? 'current' : ''; ?>">My Orders</a>
            <a href="profile.php" class="<?php echo ($curr_page === 'profile.php') ? 'current' : ''; ?>">My Profile</a>
            <a href="logout.php" class="<?php echo ($curr_page === 'logout.php') ? 'current' : ''; ?>">Logout</a>

        <?php endif; ?>

    </nav>
</section>