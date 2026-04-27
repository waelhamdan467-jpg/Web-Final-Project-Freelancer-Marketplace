<?php
require "db.con.php";

$err = [];
$success = false;
$data = [
    'full_name'    => '',
    'email'        => '',
    'phone'        => '',
    'country'      => '',
    'city'         => '',
    'role'         => '',
    'description'  => ''
];

$city = [
    "Green Line" => ["Jerusalem", "TelAviv", "Haifa", "Nazareth", "Jaffa"],
    "West Bank" => ["Ramallah", "Hebron", "Nablus", "Bethlehem", "Jenin", "Tulkarm", "Qalqilya", "Jericho"],
    "Gaza" => ["Gaza City", "Khan Yunis", "Rafah", "Deir al-Balah", "other"]
];

//it exists if you click the submit button
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Preserve input 
    foreach ($data as $key => $value) {
        if (isset($_POST[$key])) {
            $data[$key] = trim($_POST[$key]);
        }
    }

    if (isset($_POST['password'])) {
        $password = trim($_POST['password']);
    } else {
        $password = '';
    }

    if (isset($_POST['confirm_password'])) {
        $confirm = trim($_POST['confirm_password']);
    } else {
        $confirm = '';
    }

    // Full Name validation
    if (empty($data['full_name'])) {
        $err['full_name'] = "The Full name is required";
    } elseif (!preg_match("/^[A-Za-z ]{2,50}$/", $data['full_name'])) {
        $err['full_name'] = "The full name must be 2–50 letters and spaces only";
    }

    //Full name
    $fullname = preg_split('/\s+/', $data['full_name'], 2);

    $first_name = $fullname[0];
    if (isset($fullname[1])) {
        $last_name = $fullname[1];
    } else {
        $err['full_name'] = "The Last Name is required";
    }

    // Email
    $email = $data['email'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err['email'] = "Invalid Email format";
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetchColumn()) {
            $err['email'] = "The Email is already exists";
        }
    }


    // Password
    if (
        strlen($password) < 8 ||
        !preg_match("/[A-Z]/", $password) ||
        !preg_match("/[a-z]/", $password) ||
        !preg_match("/[0-9]/", $password) ||
        !preg_match("/[\W]/", $password)
    ) {
        $err['password'] =
            "Password must be 8+ chars, include upper, lower, number and symbol";
    }

    // Confirm Password 
    if ($password !== $confirm) {
        $err['confirm'] = "Passwords do not match";
    }

    // Phone 
    $phone = $data["phone"];
    if (!preg_match("/^[0-9]{10}$/", $phone)) {
        $err['phone'] = "The Phone must be exactly 10 digits";
    }

    // City
    $select_city = $data["city"];
    if ($select_city === '') {
        $err['city'] = "The City is required";
    }

    //Country
    $country = $data["country"];
    if ($country === '') {
        $err['country'] = "The country is required";
    }

    // Role 
    $role = $data["role"];
    if (!in_array($role, ['Client', 'Freelancer'])) {
        $err['role'] = "Select a valid role";
    }

    if ($data['role'] === 'Freelancer') {
        if ($data['description'] === '') {
            $err['description'] = "The Description is required for freelancers";
        } elseif (strlen($data['description']) > 500) {
            $err['description'] = "The Description must not exceed 500 characters";
        }
    }

    // Age Verification 
    if (!isset($_POST['age'])) {
        $err['age'] = "The Age verification required";
    }

    // if no errors insert to data base
    if (empty($err)) {

        $user_id = strval(random_int(1000000000, 9999999999));

        // Initial rating
        if ($data['role'] === 'Freelancer') {
            $rating = 0.0;
        } else {
            $rating = null;
        }
        $stmt = $pdo->prepare("INSERT INTO users (user_id, first_name, last_name, email, password, phone, country, city, role, status, registration_date, description)
            VALUES (:id, :fname, :lname, :email, :pass, :phone, :country, :city, :role,  'Active', NOW(), :description)");

        $stmt->execute([
            'id'          => $user_id,
            'fname'       => $first_name,
            'lname'       => $last_name,
            'email'       => $data['email'],
            'pass'        => password_hash($password, PASSWORD_DEFAULT),
            'phone'       => $data['phone'],
            'country'     => $data['country'],
            'city'        => $data['city'],
            'role'        => $data['role'],
            'description' => $data['description']
        ]);

        $success = true;
        header("Refresh:2; url=Sign_up.php");
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Sign up</title>
    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/class.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
</head>

<body>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <hr>

    <main>
        <article>
            <?php if ($success === true): ?>
                <p class="success-message">Account created successfully! Please login.</p>
            <?php endif; ?>

            <form method="post" action="Sign_up.php">
                <section>
                    <fieldset>
                        <legend>Personal Information</legend>
                        <!-- First Name -->
                        <label for="fullname" class="requiredinput">Full Name</label> <br>
                        <input type="text" name="full_name" id="fullname" placeholder="Full Name" required
                            value="<?php echo $data['full_name'] ?>"> <br><br>
                        <?php if (isset($err['full_name'])): ?>
                            <small class="error"><?php echo $err['full_name'] ?></small>
                        <?php endif; ?>

                        <!-- Phone -->
                        <label for="phone" class="requiredinput">Phone</label> <br>
                        <input type="tel" name="phone" id="phone" placeholder="Phone" required
                            value="<?php echo $data['phone'] ?>"> <br><br>
                        <?php if (isset($err['phone'])): ?>
                            <small class="error"><?php echo $err['phone'] ?></small>
                        <?php endif; ?>

                        <!-- Email -->
                        <label for="email" class="requiredinput">Email</label> <br>
                        <input type="email" name="email" id="email" placeholder="Email" required
                            value="<?php echo $data['email'] ?>"> <br><br>
                        <?php if (isset($err['email'])): ?>
                            <small class="error"><?php echo $err['email'] ?></small>
                        <?php endif; ?>
                    </fieldset>
                </section>

                <br>

                <section>
                    <fieldset>
                        <legend>Security Information</legend>
                        <!-- Password -->
                        <label for="pass" class="requiredinput">Password</label> <br>
                        <input type="password" name="password" id="pass" placeholder="Password" required> <br><br>
                        <?php if (isset($err['password'])): ?>
                            <small class="error"><?php echo $err['password'] ?><br></small>
                        <?php endif; ?>

                        <!-- Confirm Password -->
                        <label for="conpass" class="requiredinput">Password</label> <br>
                        <input type="password" name="confirm_password" id="conpass" placeholder="Confirm Password" required> <br><br>
                        <?php if (isset($err['confirm'])): ?>
                            <small class="error"><?php echo $err['confirm'] ?></small>
                        <?php endif; ?>
                    </fieldset>
                </section>

                <br>

                <section>
                    <fieldset>
                        <legend>Other information</legend>
                        <!-- City -->
                        <label for="city" class="requiredinput">Select City:</label>
                        <select id="city" name="city" required>
                            <option value="">Select City</option>

                            <?php foreach ($city as $region => $city_item): ?>
                                <optgroup label="<?php echo $region; ?>">
                                    <?php foreach ($city_item as $city_name): ?>
                                        <option value="<?php echo $city_name; ?>"
                                            <?php
                                            if (isset($data['city']) && $data['city'] === $city_name) {
                                                echo 'selected';
                                            } else {
                                                echo '';
                                            }
                                            ?>>
                                            <?php echo $city_name; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>

                        </select>

                        <?php if (isset($err['city'])): ?>
                            <small class="error"><?php echo $err['city']; ?></small>
                        <?php endif; ?>
                        <br><br>

                        <!-- Country -->
                        <label for="country" class="requiredinput">Country</label>
                        <input type="text" name="country" id="country" placeholder="Country" value="<?php echo $data['country'] ?>" required>
                        <?php if (isset($err['country'])): ?>
                            <small class="error"><?php echo $err['country'] ?></small>
                        <?php endif; ?>

                        <br><br>

                        <!-- Client OR  Freelancer -->
                        <label class="requiredinput"> Selsect Client OR Freelancer</label> <br><br>
                        <input type="radio" name="role" id="client" value="Client" <?php if ($data['role'] === 'Client') echo 'checked'; ?>>
                        <label for="client">Client</label>

                        <input type="radio" name="role" id="freelancer" value="Freelancer" <?php if ($data['role'] === 'Freelancer') echo 'checked'; ?>>
                        <label for="freelancer">Freelancer</label>

                        <?php if (isset($err['role'])): ?>
                            <small class="error"><?php echo $err['role'] ?></small>
                        <?php endif; ?>

                        <br><br>

                        <!-- Description -->
                        <label id="desc" class="requiredinput">Description</label><br><br>
                        <textarea id="desc" name="description" rows="5" cols="40" placeholder="Description" required></textarea>
                        <?php if (isset($err['description'])): ?>
                            <small class="error"><?php echo $err['description'] ?></small>
                        <?php endif; ?>

                        <br><br>
                        <!-- Check age -->
                        <label for="age" class="requiredinput"><input type="checkbox" id="age" name="age" checked required> I am 18+ years old</label>
                        <?php if (isset($err['age'])): ?>
                            <small class="error"><?php echo $err['age'] ?></small>
                        <?php endif; ?>

                    </fieldset>
                </section>

                <br>
                <button type="submit">Register</button>
            </form>
        </article>
    </main>

    <?php include "footer.php"; ?>

</body>

</html>