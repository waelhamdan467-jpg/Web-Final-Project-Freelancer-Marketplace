<?php
session_start();
include "db.con.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$err = [];
$success = "";

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: login.php");
    exit;
}

$total_services = 0;
$active_services = 0;
$featured_services = 0;
$total_order_complete = 0;

if ($user['role'] === 'Freelancer') {

    $stmt = $pdo->prepare(" SELECT status, featured_status FROM services WHERE freelancer_id = ? ");
    $stmt->execute([$user_id]);
    $services = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $total_services = count($services);

    foreach ($services as $service) {
        if ($service['status'] === 'Active') {
            $active_services++;
        }
        if ($service['featured_status'] === 'Yes') {
            $featured_services++;
        }
    }

    $stmt = $pdo->prepare("SELECT COUNT(*)  FROM orders  WHERE freelancer_id = ? AND status = 'Completed' ");
    $stmt->execute([$user_id]);
    $total_order_complete = $stmt->fetchColumn();
}

//validation after submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $first_name = trim($_POST['first_name']);
    $last_name  = trim($_POST['last_name']);
    $email      = trim($_POST['email']);
    $phone      = trim($_POST['phone']);
    $country    = trim($_POST['country']);
    $city       = trim($_POST['city']);

    if (!preg_match("/^[A-Za-z]{2,50}$/", $first_name))
        $err['first_name'] = "The First name must be 2–50 characters";

    if (!preg_match("/^[A-Za-z]{2,50}$/", $last_name))
        $err['last_name'] = "The Last name must be 2–50 characters";

    if (!filter_var($email, FILTER_VALIDATE_EMAIL))
        $err['email'] = "Invalid email format";

    if (!preg_match("/^[0-9]{10}$/", $phone))
        $err['phone'] = "The Phone number must be 10 digits";

    if (empty($country))
        $err['country'] = "The Country is required";

    if (strlen($city) < 2 || strlen($city) > 50)
        $err['city'] = "City must be 2–50 characters";

    //check email if unique
    if ($email !== $user['email']) {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
        $stmt->execute([$email, $user_id]);
        if ($stmt->rowCount() > 0) {
            $err['email'] = "The Email already in use";
        }
    }

    //password change
    if (!empty($_POST['new_password'])) {

        if (
            empty($_POST['current_password']) ||
            !password_verify($_POST['current_password'], $user['password'])
        ) {
            $err['current_password'] = "Current password is incorrect";
        }

        if (
            strlen($_POST['new_password']) < 8 ||
            !preg_match("/[A-Z]/", $_POST['new_password']) ||
            !preg_match("/[a-z]/", $_POST['new_password']) ||
            !preg_match("/[0-9]/", $_POST['new_password']) ||
            !preg_match("/[\W]/", $_POST['new_password'])
        ) {
            $err['new_password'] = "Password must be 8+ chars, include upper, lower, number and symbol";
        }

        if ($_POST['new_password'] !== $_POST['confirm_password']) {
            $err['confirm_password'] = "Passwords do not match";
        }
    }

    //profile photo
    //check if the path in data base
    if (isset($user['profile_photo']) && !empty($user['profile_photo'])) {
        $photopath = $user['profile_photo'];
    } else {
        $photopath = null;
    }

    //check if the user uplode photo
    if (!empty($_FILES['profile_photo']['name'])) {
        $file = $_FILES['profile_photo'];

        $allow = ['image/jpeg', 'image/png', 'image/jpg'];

        if (!in_array($file['type'], $allow)) {
            $err['profile_photo'] = "Invalid image type";
        }

        if ($file['size'] > 2 * 1024 * 1024) {
            $err['profile_photo'] = "The image size exceeds 2 MB.";
        }

        //create profiles folder
        if (empty($err)) {
            $dir = "uploads/profiles/$user_id/";
            if (!is_dir($dir)) mkdir($dir, 0777, true);

            $photopath = $dir . "profile_photo.jpg";
            move_uploaded_file($file['tmp_name'], $photopath);
        }
    }

    // Freelancer fields
    if ($user['role'] === 'Freelancer') {
        $title = trim($_POST['title']);
        $description   = trim($_POST['description']);
        $skills = trim($_POST['skills']);
        $experience = (int)$_POST['experience'];

        //professional title
        if (strlen($title) < 10 || strlen($title) > 100)
            $err['title'] = "The Title must be 10–100 characters";

        //Description/bio
        if (strlen($description) < 50 || strlen($description) > 500)
            $err['description'] = "The description must be 50–500 characters";

        //skills
        if (!empty($skills) && strlen($skills) > 200) {
            $err['skills'] = "The Skills must not exceed 200 characters";
        }

        if (!preg_match('/^[A-Za-z ]+(,\s*[A-Za-z ]+)*$/', $skills)) {
            $err['skills'] = "Skills must be comma-separated (e.g. PHP, HTML, CSS)";
        }

        //experience
        if ($experience < 0 || $experience > 50) {
            $err['experience'] = "The Experience must be between 0 and 50 years";
        }
    }

    //updated in data base
    if (empty($err)) {

        $sql = "UPDATE users SET 
                first_name=?, last_name=?, email=?, phone=?, country=?, city=?";

        $params = [$first_name, $last_name, $email, $phone, $country, $city];

        if (!empty($_POST['new_password'])) {
            $sql .= ", password=?";
            $params[] = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        }

        if ($photopath) {
            $sql .= ", profile_photo=?";
            $params[] = $photopath;
        }

        if ($user['role'] === 'Freelancer') {
            $sql .= ", title=?, description=?, skills=?, experience=?";
            array_push($params, $title, $description, $skills, $experience);
        }

        $sql .= " WHERE user_id=?";
        $params[] = $user_id;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        $_SESSION['email'] = $email;
        $_SESSION['name']  = $first_name;

        //this statmenet, using path photo in header 
        $_SESSION['profile_photo'] = $photopath;


        $success = "Profile updated successfully";

        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>My Profile</title>
    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/class.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
</head>

<body>

    <?php include "header.php" ?>
    <?php include "nav.php" ?>

    <main class="profile-container">
        <article>
            <!-- left column -->
            <section class="profile-left">
                <section class="profile-card">

                    <!-- img path -->
                    <?php
                    if (isset($user['profile_photo']) && !empty($user['profile_photo'])) {
                        $imgpath = $user['profile_photo'];
                    } else {
                        $imgpath = '../images/profilephoto.png';
                    }
                    ?>
                    <img class="profile-avatar" src="<?php echo $imgpath ?>">


                    <h3 class="profile-name">
                        <?php echo $user['first_name'] . " " . $user['last_name'] ?>
                    </h3>

                    <p class="profile-role <?php echo $user['role'] ?>">
                        <?php echo $user['role'] ?>
                    </p>

                    <p class="profile-email"><?php echo $user['email'] ?></p>
                    <p class="profile-date">
                        Member since: <?php echo $user['registration_date'] ?>
                    </p>
                    <br>
                </section>

                <!-- Statistics -->
                <section>
                    <?php if ($user['role'] === 'Freelancer'): ?>
                        <section class="profile-stats">
                            <h4>Statistics</h4>
                            <br>

                            <p>
                                Skills:
                                <?php
                                if (isset($user['skills']) && !empty($user['skills'])) {
                                    echo $user['skills'];
                                } else {
                                    echo '-';
                                }
                                ?>
                            </p>

                            <p>
                                Experience:
                                <?php
                                if (isset($user['experience']) && !empty($user['experience'])) {
                                    echo $user['experience'];
                                } else {
                                    echo 0;
                                }
                                ?> years
                            </p>

                        </section>

                        <section class="stats">

                            <section class="card">
                                <p class="number"><?php echo $total_services; ?></p>
                                <span class="label">Total Services</span>
                            </section>

                            <section class="card active">
                                <p class="number"><?php echo $active_services; ?></p>
                                <span class="label">Active Services</span>
                            </section>

                            <section class="card featured">
                                <p class="number"><?php echo $featured_services; ?>/3</p>
                                <span class="label">Featured Services</span>
                            </section>

                            <section class="card">
                                <p class="number"><?php echo $total_order_complete; ?></p>
                                <span class="label">Total Orders</span>
                            </section>

                        </section>

                    <?php endif; ?>
                </section>

            </section>

            <!-- right column -->
            <section class="profile-right">

                <fieldset class="profile-form">
                    <legend>My Profile</legend>

                    <?php if (!empty($success)): ?>
                        <p class="success-message"><?php echo $success ?></p>
                    <?php endif; ?>

                    <form method="post" action="profile.php" enctype="multipart/form-data">

                        <fieldset class="form-section">
                            <legend>Account Information</legend>

                            <!-- Email -->
                            <label for="email">Email</label>
                            <input name="email" id="email" value="<?php echo $user['email'] ?>" placeholder="Email">
                            <small class="errorlogin">
                                <?php
                                if (isset($err['email']) && !empty($err['email'])) {
                                    echo '⚠️ ' . $err['email'] . '<br>';
                                } else {
                                    echo '';
                                }
                                ?>
                            </small>

                            <!-- Current Password -->
                            <label for="passw">Current Password</label>
                            <input type="password" id="passw" name="current_password" placeholder="Password">
                            <small class="errorlogin">
                                <?php
                                if (isset($err['current_password']) && !empty($err['current_password'])) {
                                    echo '⚠️ ' . $err['current_password'];
                                } else {
                                    echo '';
                                }
                                ?>
                            </small>

                            <!-- New Password -->
                            <label for="newpass">New Password</label>
                            <input type="password" id="newpass" name="new_password" placeholder="New Password">
                            <small class="errorlogin">
                                <?php
                                if (isset($err['new_password']) && !empty($err['new_password'])) {
                                    echo '⚠️ ' . $err['new_password'];
                                } else {
                                    echo '';
                                }
                                ?>
                            </small>

                            <!-- Confirm Password -->
                            <label for="confpass">Confirm Password</label>
                            <input type="password" id="confpass" name="confirm_password" placeholder="Confirm Password">
                            <small class="errorlogin">
                                <?php
                                if (isset($err['confirm_password']) && !empty($err['confirm_password'])) {
                                    echo '⚠️ ' . $err['confirm_password'];
                                } else {
                                    echo '';
                                }
                                ?>
                            </small>

                        </fieldset>

                        <br>

                        <fieldset class="form-section">
                            <legend>Personal Information</legend>

                            <!-- First Name -->
                            <label for="firstname">First Name</label>
                            <input type="text" name="first_name" id="firstname" placeholder="First Name"
                                value="<?php echo $user['first_name'] ?>"> <br>
                            <?php if (isset($err['first_name'])): ?>
                                <small class="errorlogin">⚠️<?php echo $err['first_name'] ?></small>
                            <?php endif; ?>

                            <!-- Last Name -->
                            <label for="lastname">Last Name</label>
                            <input type="text" name="last_name" id="lastname" placeholder="Last Name"
                                value="<?php echo $user['last_name'] ?>"> <br>
                            <?php if (isset($err['last_name'])): ?>
                                <small class="errorlogin">⚠️<?php echo $err['last_name'] ?></small>
                            <?php endif; ?>

                            <!-- Phone -->
                            <label for="phone">Phone</label>
                            <input type="tel" name="phone" id="phone" placeholder="Phone Number"
                                value="<?php echo $user['phone'] ?>"> <br>
                            <?php if (isset($err['phone'])): ?>
                                <small class="errorlogin">⚠️<?php echo $err['phone'] ?></small>
                            <?php endif; ?>

                            <!-- Country -->
                            <label for="country">Country</label>
                            <input type="text" name="country" id="country" placeholder="Country"
                                value="<?php echo $user['country'] ?>"><br>
                            <?php if (isset($err['country'])): ?>
                                <small class="errorlogin">⚠️<?php echo $err['country'] ?></small>
                            <?php endif; ?>

                            <!-- City -->
                            <label for="city">City</label>
                            <input type="text" name="city" id="city" placeholder="City"
                                value="<?php echo $user['city'] ?>"><br>
                            <?php if (isset($err['city'])): ?>
                                <small class="errorlogin">⚠️<?php echo $err['city'] ?></small>
                            <?php endif; ?>

                            <!-- Photo -->
                            <label for="photo">Photo</label>
                            <input type="file" name="profile_photo" id="photo"> <br>
                            <?php if (isset($err['profile_photo'])): ?>
                                <small class="errorlogin">⚠️<?php echo $err['profile_photo'] ?></small>
                            <?php endif; ?>
                        </fieldset>

                        <?php if ($user['role'] === 'Freelancer'): ?>
                            <fieldset class="form-section">
                                <legend>Professional Information</legend>

                                <!-- Title -->
                                <label for="title">Professional Title</label>
                                <input type="title" name="title" id="title" placeholder="Title" required
                                    value="<?php
                                            if (isset($user['title']) && !empty($user['title'])) {
                                                echo $user['title'];
                                            } else {
                                                echo '';
                                            }
                                            ?>">
                                <?php if (isset($err['title'])): ?>
                                    <small class="errorlogin">⚠️<?php echo $err['title'] ?></small>
                                <?php endif; ?>

                                <!-- Bio/Description -->
                                <label for="descrip">Description</label>
                                <textarea name="description" id="descrip" placeholder="Description" required><?php
                                                                                                                if (isset($user['description']) && !empty($user['description'])) {
                                                                                                                    echo $user['description'];
                                                                                                                } else {
                                                                                                                    echo '';
                                                                                                                }
                                                                                                                ?>
                                </textarea>
                                <?php if (isset($err['description'])): ?>
                                    <small class="errorlogin">⚠️<?php echo $err['description'] ?></small>
                                <?php endif; ?>

                                <!-- Skills -->
                                <label for="skills">Skills</label>
                                <input type="text" name="skills" id="skills" placeholder="Skills"
                                    value="<?php
                                            if (isset($user['skills']) && !empty($user['skills'])) {
                                                echo $user['skills'];
                                            } else {
                                                echo '';
                                            }
                                            ?>">
                                <?php if (isset($err['skills'])): ?>
                                    <small class="errorlogin">⚠️<?php echo $err['skills'] ?></small>
                                <?php endif; ?>

                                <!-- Experience (years) -->
                                <label for="expr">Experience (years)</label>
                                <input type="number" name="experience" id="expr" min="0" max="50" step="1"
                                    value="<?php
                                            if (isset($user['experience']) && !empty($user['experience'])) {
                                                echo $user['experience'];
                                            } else {
                                                echo 0;
                                            }
                                            ?>">
                                <?php if (isset($err['experience'])): ?>
                                    <small class="errorlogin">⚠️<?php echo $err['experience'] ?></small>
                                <?php endif; ?>
                            </fieldset>
                        <?php endif; ?>

                        <button type="submit">Save Changes</button>

                    </form>
                </fieldset>
            </section>
        </article>

    </main>

    <?php include "footer.php" ?>

</body>

</html>