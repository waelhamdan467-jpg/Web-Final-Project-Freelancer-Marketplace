<?php
session_start();
include "db.con.php";

//check user
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Freelancer') {
    header("Location: login.php");
    exit;
}

$freelancer_id = $_SESSION['user_id'];

$err = [];
$data = [
    'title' => '',
    'category' => '',
    'subcategory' => '',
    'description' => '',
    'delivery_time' => '',
    'revisions' => '',
    'price' => ''
];

$categorye_ser = [
    "Web Development"       => ["Frontend Development", "Backend Development", "Full Stack Development", "WordPress Development"],
    "Graphic Design"        => ["Logo Design", "Brand Identity", "Print Design", "Web Design", "Illustration", "UI/UX Design"],
    "Writing & Translation" => ["Article Writing", "Copywriting", "Proofreading", "Translation", "Technical Writing"],
    "Digital Marketing"     => ["SEO", "Social Media Marketing", "Email Marketing", "Content Marketing", "PPC Advertising"],
    "Video & Animation"     => ["Video Editing", "Animation", "Whiteboard Animation", "Video Production"],
    "Music & Audio"         => ["Audio Engineering", "Performance & Voice", "Podcast Services", "Production & Composition"],
    "Business Consulting"   => ["Business Planning", "Financial Consulting", "Legal Consulting", "HR Consulting"],
    "Tutoring & Education"  => ["Academic Tutoring", "Language Learning", "Skills & Tech Training", "Educational Consulting"]
];


//submit step one
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($data as $key => $value) {
        if (isset($_POST[$key])) {
            $data[$key] = trim($_POST[$key]);
        } else {
            $data[$key] = '';
        }
    }

    //check title
    if (strlen($data['title']) < 10 || strlen($data['title']) > 100) {
        $err['title'] = "Service title must be between 10 - 100 character";
    } else {
        // check uniqueness per freelancer
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM services 
            WHERE title = ? AND freelancer_id = ?
        ");
        $stmt->execute([$data['title'], $freelancer_id]);
        if ($stmt->fetchColumn() > 0) {
            $err['title'] = "You already have a service with this title";
        }
    }

    //check category
    if (empty($data['category'])) {
        $err['category'] = "The Category is required";
    }

    //check subcategory
    if (empty($data['subcategory'])) {
        $err['subcategory'] = "The Subcategory is required";
    }

    //check description
    if (strlen($data['description']) < 100 || strlen($data['description']) > 2000) {
        $err['description'] = "Description must be between 100 - 2000 characters";
    }

    //check delivery Time
    if (!filter_var($data['delivery_time'], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 90]])) {
        $err['delivery_time'] = "Delivery time is required, Delivery time must be 1-90 days";
    }

    //check revisions
    if (!filter_var($data['revisions'], FILTER_VALIDATE_INT, ["options" => ["min_range" => 0, "max_range" => 999]])) {
        $err['revisions'] = "Number of revisions is required, Revisions must be 0-999";
    }

    //check price
    if (!is_numeric($data['price']) || $data['price'] < 5 || $data['price'] > 10000) {
        $err['price'] = "Price is required, Price must be between $5 and $10,000";
    }

    //success & save to session 
    if (empty($err)) {
        $_SESSION['create_service'] = $data;
        header("Location: create-service-step2.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Create Service - Step 1</title>
    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/class.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
    <link rel="stylesheet" href="../style/create-service.css">
</head>

<body>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main>
        <article>
            <section>
                <fieldset>
                    <legend>Step 1: Basic Information</legend>
                    <form method="POST">

                        <!-- Title -->
                        <label for="title" class="requiredinput">Service Title</label><br>
                        <input type="text" name="title" id="title" value="<?php echo $data['title'] ?>" required>
                        <?php if (isset($err['title'])): ?>
                            <small class="error"><?php echo $err['title'] ?></small>
                        <?php endif; ?> <br><br>

                        <!-- Category -->
                        <label for="category" class="requiredinput">Category</label><br>
                        <select name="category" id="category" required>
                            <option value="">Select Category</option>

                            <?php foreach ($categorye_ser as $cat => $subs): ?>
                                <option value="<?php echo $cat; ?>"
                                    <?php if ($data['category'] === $cat) echo 'selected'; ?>>
                                    <?php echo $cat; ?>
                                </option>
                            <?php endforeach; ?>

                        </select>

                        <?php if (isset($err['category'])): ?>
                            <small class="error"><?php echo $err['category']; ?></small>
                        <?php endif; ?>
                        <br><br>


                        <!-- Subcategory -->
                        <label for="subcat" class="requiredinput">Subcategory</label><br>
                        <select name="subcategory" id="subcat" required>
                            <option value="">Select Subcategory</option>

                            <?php foreach ($categorye_ser as $cat => $subs): ?>
                                <optgroup label="<?php echo $cat; ?>">
                                    <?php foreach ($subs as $sub): ?>
                                        <option value="<?php echo $sub; ?>"
                                            <?php if ($data['subcategory'] === $sub) echo 'selected'; ?>>
                                            <?php echo $sub; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            <?php endforeach; ?>

                        </select>

                        <?php if (isset($err['subcategory'])): ?>
                            <small class="error"><?php echo $err['subcategory']; ?></small>
                        <?php endif; ?>
                        <br><br>

                        <!-- Description -->
                        <label for="description" class="requiredinput">Description</label><br>
                        <textarea name="description" id="description" minlength="100" maxlength="2000" rows="6" required><?php echo $data['description'] ?></textarea>
                        <?php if (isset($err['description'])): ?>
                            <small class="error"><?php echo $err['description'] ?></small>
                        <?php endif; ?> <br><br>

                        <!-- Delivery Time -->
                        <label for="time" class="requiredinput">Delivery Time (days)</label><br>
                        <input type="number" name="delivery_time" id="time" min="1" max="90" step="1" value="<?php echo $data['delivery_time'] ?>" required>
                        <?php if (isset($err['delivery_time'])): ?>
                            <small class="error"><?php echo $err['delivery_time'] ?></small>
                        <?php endif; ?> <br><br>

                        <!-- Revisions -->
                        <label for="revis" class="requiredinput">Revisions Included</label><br>
                        <input type="number" name="revisions" id="revis" min="0" max="999" step="1" value="<?php echo $data['revisions'] ?>" required>
                        <?php if (isset($err['revisions'])): ?>
                            <small class="error"><?php echo $err['revisions'] ?></small>
                        <?php endif; ?> <br><br>

                        <!-- Price -->
                        <label for="price" class="requiredinput">Price ($)</label><br>
                        <input type="number" name="price" id="price" min="5" max="10000" step="5" value="<?php echo $data['price'] ?>" required>
                        <?php if (isset($err['price'])): ?>
                            <small class="error"><?php echo $err['price'] ?></small>
                        <?php endif; ?> <br><br>

                        <button type="submit">Step 2</button>


                    </form>
                </fieldset>
            </section>
        </article>
    </main>

    <?php include "footer.php"; ?>

</body>

</html>