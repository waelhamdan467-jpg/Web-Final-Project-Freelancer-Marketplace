<?php
$user_session = $_SESSION['user_id'] ?? null;
$role         = $_SESSION['role'] ?? null;
$user_name    = $_SESSION['name'] ?? null;
$cart_count   = $_SESSION['cart_count'] ?? 0;

// get profile photo
$user_photo = '../images/profilephoto.png';

if ($user_session) {
    // check if profile_photo exists in session
    if (isset($_SESSION['profile_photo']) && !empty($_SESSION['profile_photo'])) {
        $user_photo = $_SESSION['profile_photo'];
    } else {
        try {
            $stmt = $pdo->prepare("SELECT profile_photo FROM users WHERE user_id = ?");
            $stmt->execute([$user_session]);
            $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user_data && !empty($user_data['profile_photo'])) {
                $user_photo = $user_data['profile_photo'];
                $_SESSION['profile_photo'] = $user_photo;
            }
        } catch (Exception $e) {
            $user_photo = '../images/profilephoto.png';
        }
    }
}
?>

<header>
    <section>

        <!-- Logo -->
        <a href="Home.php" class="logo">
            <img src="../images/FreeLance_Logo.png" alt="Freelance Services Marketplace" title="Freelance Services Marketplace">
        </a>

        <!-- Search Box -->
        <form class="search-box" action="search.php" method="get">
            <input type="search" name="query" id="search" placeholder="Search services...">
            <button type="submit" class="search-btn">
                <img src="../images/search.svg" alt="Search" title="Search">
            </button>
        </form>

        <!-- Auth Buttons / User Controls -->
        <section class="auth-buttons">

            <?php if (!$user_session): ?>
                <!-- Guests -->
                <a href="Sign_up.php"><button type="button">Sign up</button></a>
                <a href="login.php"><button type="button">Log in</button></a>

            <?php else: ?>
                <!-- Logged-in Users -->
                <?php if ($role === 'Client'): ?>
                    <a href="cart.php" class="cart-icon" style="position: relative;">
                        <img src="../images/shopping-cart.png" alt="Cart" title="Shopping Cart" class="cart">
                        <?php if ($cart_count > 0): ?>
                            <small class="num-cart"><?php echo $cart_count; ?></small>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>

                <!-- Profile Card -->
                <a href="profile.php">
                    <img src="<?php echo $user_photo ?>" alt="Profile Photo" class="top_you_image"><br>
                    <small class="text_name"><?php echo $user_name ?></small>
                </a>

                <!-- Logout -->
                <a href="logout.php"><button type="button">Logout</button></a>

            <?php endif; ?>

        </section>
    </section>
</header>