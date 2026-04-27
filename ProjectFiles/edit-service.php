<?php
session_start();
include "db.con.php";

// check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// check user is a freelancer
$stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || $user['role'] !== 'Freelancer') {
    header("Location: login.php");
    exit;
}

// get service id from URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my-services.php");
    exit;
}

$service_id = (int)$_GET['id'];

// get service and verify ownership
$stmt = $pdo->prepare("SELECT * FROM services WHERE service_id = ? AND freelancer_id = ?");
$stmt->execute([$service_id, $user_id]);
$service = $stmt->fetch(PDO::FETCH_ASSOC);

// if service not found or user is not the owner
if (!$service) {
    header("Location: my-services.php");
    exit;
}

$err = [];

// handle submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title']);
    $category = trim($_POST['category']);
    $subcategory = trim($_POST['subcategory']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $delivery_time = (int)$_POST['delivery_time'];
    $revisions = (int)$_POST['revisions'];
    $status = $_POST['status'];

    if (isset($_POST['featured'])) {
        $featured = 'Yes';
    } else {
        $featured = 'No';
    }

    // check title
    if (strlen($title) < 10 || strlen($title) > 200) {
        $err['title'] = "Service title must be between 10 - 100 character";
    }

    // check category
    $category_valid = ['Web Development', 'Graphic Design', 'Writing & Translation', 'Digital Marketing', 'Video & Animation'];
    if (!in_array($category, $category_valid)) {
        $err['category'] = "Invalid category selected";
    }

    // check subcategory
    if (strlen($subcategory) < 2 || strlen($subcategory) > 100) {
        $err['subcategory'] = "Subcategory must be 2–100 characters";
    }

    // check description
    if (strlen($description) < 100 || strlen($description) > 2000) {
        $err['description'] = "Description must be between 100 - 2000 characters";
    }

    // check price
    if (!is_numeric($price) || $price < 5 || $price > 10000) {
        $err['price'] = "Price is required, Price must be between $5 and $10,000";
    }

    // check delivery time
    if ($delivery_time < 1 || $delivery_time > 90) {
        $err['delivery_time'] = "Delivery time must be between 1 and 90 days";
    }

    // check revisions
    if ($revisions < 0 || $revisions > 999) {
        $err['revisions'] = "Revisions must be between 0 and 999";
    }

    // check status
    if (!in_array($status, ['Active', 'Inactive'])) {
        $err['status'] = "Invalid status";
    }

    // check featured
    if ($featured === 'Yes') {
        // only Active service can be featured
        if ($status === 'Inactive') {
            $err['featured'] = "Only Active services can be featured";
            $featured = 'No';
        } else {
            // check featured count 
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM services WHERE freelancer_id = ? AND featured_status = 'Yes' AND service_id != ?");
            $stmt->execute([$user_id, $service_id]);
            $featured_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

            if ($featured_count >= 3) {
                $err['featured'] = "Maximum of 3 featured services allowed";
                $featured = 'No';
            }
        }
    }

    // if status is Inactive, remove featured
    if ($status === 'Inactive') {
        $featured = 'No';
    }

    // handle image upload
    $image_1 = $service['image_1'];
    $image_2 = $service['image_2'];
    $image_3 = $service['image_3'];

    $upload_path = "uploads/services/$service_id/";
    if (!is_dir($upload_path)) {
        mkdir($upload_path, 0777, true);
    }

    $image_type = ['image/jpeg', 'image/jpg', 'image/png'];
    $max_size = 5 * 1024 * 1024;

    // handle image_1 
    if (!empty($_FILES['image_1']['name'])) {
        $file = $_FILES['image_1'];

        if (!in_array($file['type'], $image_type)) {
            $err['image_1'] = "Only JPG, JPEG, and PNG images are allowed";
        } elseif ($file['size'] > $max_size) {
            $err['image_1'] = "Image must be less than 5MB";
        } else {
            // delete old image if exists
            if (!empty($image_1) && file_exists($image_1)) {
                unlink($image_1);
            }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_path_image = $upload_path . "image_1." . $extension;

            if (move_uploaded_file($file['tmp_name'], $new_path_image)) {
                $image_1 = $new_path_image;
            }
        }
    }

    // handle image 2
    if (!empty($_FILES['image_2']['name'])) {
        $file = $_FILES['image_2'];

        if (!in_array($file['type'], $image_type)) {
            $err['image_2'] = "Only JPG, JPEG, and PNG images are allowed";
        } elseif ($file['size'] > $max_size) {
            $err['image_2'] = "Image must be less than 5MB";
        } else {
            // delete old image if exists
            if (!empty($image_2) && file_exists($image_2)) {
                unlink($image_2);
            }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_path_image = $upload_path . "image_2." . $extension;

            if (move_uploaded_file($file['tmp_name'], $new_path_image)) {
                $image_2 = $new_path_image;
            }
        }
    }

    // handle image 3 
    if (!empty($_FILES['image_3']['name'])) {
        $file = $_FILES['image_3'];

        if (!in_array($file['type'], $image_type)) {
            $err['image_3'] = "Only JPG, JPEG, and PNG images are allowed";
        } elseif ($file['size'] > $max_size) {
            $err['image_3'] = "Image must be less than 5MB";
        } else {
            // delete old image if exists
            if (!empty($image_3) && file_exists($image_3)) {
                unlink($image_3);
            }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $new_path_image = $upload_path . "image_3." . $extension;

            if (move_uploaded_file($file['tmp_name'], $new_path_image)) {
                $image_3 = $new_path_image;
            }
        }
    }

    // handle image deletion
    if (isset($_POST['delete_image_2']) && !empty($image_2)) {
        if (file_exists($image_2)) {
            unlink($image_2);
        }
        $image_2 = NULL;
    }

    if (isset($_POST['delete_image_3']) && !empty($image_3)) {
        if (file_exists($image_3)) {
            unlink($image_3);
        }
        $image_3 = NULL;
    }

    // check at least one image required
    if (empty($image_1)) {
        $err['image_1'] = "Primary image is required";
    }

    // update datat in database
    if (empty($err)) {

        $sql = "UPDATE services SET  title = ?,  category = ?, subcategory = ?, description = ?,  price = ?,  delivery_time = ?,  revisions_included = ?,
                status = ?,  featured_status = ?,  image_1 = ?, image_2 = ?, image_3 = ? WHERE service_id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$title, $category, $subcategory, $description, $price, $delivery_time, $revisions, $status, $featured, $image_1, $image_2, $image_3, $service_id]);

        $_SESSION['success'] = "Service updated successfully";
        header("Location: my-services.php");
        exit;
    } else {
        // preserve form data
        $service['title'] = $title;
        $service['category'] = $category;
        $service['subcategory'] = $subcategory;
        $service['description'] = $description;
        $service['price'] = $price;
        $service['delivery_time'] = $delivery_time;
        $service['revisions_included'] = $revisions;
        $service['status'] = $status;
        $service['featured_status'] = $featured;
        $service['image_1'] = $image_1;
        $service['image_2'] = $image_2;
        $service['image_3'] = $image_3;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Edit Service</title>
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
        <article>

            <!-- Error Messages -->
            <section>
                <?php if (!empty($err)): ?>

                    <h2>Please fix the following errors:</h2>

                    <?php foreach ($err as $error): ?>
                        <p class="erorr-message"><?php echo $error; ?></p>
                    <?php endforeach; ?>

                <?php endif; ?>
            </section>

            <!-- Edit Service Form -->
            <section>
                <form method="POST" action="edit-service.php?id=<?php echo $service_id; ?>" enctype="multipart/form-data">

                    <section>
                        <!-- Basic Information -->
                        <fieldset>
                            <legend>Basic Information</legend>

                            <!-- Service Title -->
                            <section>
                                <label for="title" class="requiredinput">Service Title</label>
                                <input type="text" id="title" name="title" value="<?php echo $service['title']; ?>" required minlength="10" maxlength="200">
                                <?php if (isset($err['title'])): ?>
                                    <small><?php echo $err['title']; ?></small>
                                <?php endif; ?>
                            </section>

                            <br>

                            <!-- Category -->
                            <section>
                                <label for="category" class="requiredinput">Category</label>
                                <select id="category" name="category" required>
                                    <option value="">Select Category</option>
                                    <option value="Web Development" <?php if ($service['category'] === 'Web Development') echo 'selected'; ?>>Web Development</option>
                                    <option value="Graphic Design" <?php if ($service['category'] === 'Graphic Design') echo 'selected'; ?>>Graphic Design</option>
                                    <option value="Writing & Translation" <?php if ($service['category'] === 'Writing & Translation') echo 'selected'; ?>>Writing & Translation</option>
                                    <option value="Digital Marketing" <?php if ($service['category'] === 'Digital Marketing') echo 'selected'; ?>>Digital Marketing</option>
                                    <option value="Video & Animation" <?php if ($service['category'] === 'Video & Animation') echo 'selected'; ?>>Video & Animation</option>
                                    <option value="Music & Audio" <?php if ($service['category'] === 'Music & Audio') echo 'selected'; ?>>Music & Audio</option>
                                    <option value="Business Consulting" <?php if ($service['category'] === 'Business Consulting') echo 'selected'; ?>>Business Consulting</option>
                                    <option value="Tutoring & Education" <?php if ($service['category'] === 'Tutoring & Education') echo 'selected'; ?>>Tutoring & Education</option>
                                </select>
                                <?php if (isset($err['category'])): ?>
                                    <small class="errorlogin"><?php echo $err['category']; ?></small>
                                <?php endif; ?>
                            </section>

                            <br>

                            <!-- Subcategory -->
                            <section>
                                <label for="subcategory" class="requiredinput">Subcategory</label>
                                <input type="text" id="subcategory" name="subcategory" value="<?php echo $service['subcategory']; ?>" required minlength="2" maxlength="100">
                                <?php if (isset($err['subcategory'])): ?>
                                    <small><?php echo $err['subcategory']; ?></small>
                                <?php endif; ?>
                            </section>

                            <br>

                            <!-- Description -->
                            <section>
                                <label for="description" class="requiredinput">Description</label>
                                <textarea id="description" name="description" required minlength="100" maxlength="2000" rows="6"><?php echo $service['description']; ?></textarea>
                                <?php if (isset($err['description'])): ?>
                                    <small><?php echo $err['description']; ?></small>
                                <?php endif; ?>
                            </section>

                        </fieldset>
                    </section>

                    <br>

                    <!-- Pricing & Delivery -->
                    <section>
                        <fieldset>
                            <legend>Pricing & Delivery</legend>

                            <!-- Price -->
                            <label for="price" class="requiredinput">Price ($)</label>
                            <input type="number" id="price" name="price" value="<?php echo $service['price']; ?>" min="5" max="10000" step="5" required>
                            <?php if (isset($err['price'])): ?>
                                <small><?php echo $err['price']; ?></small>
                            <?php endif; ?>

                            <br><br>

                            <!-- Delivery Time -->
                            <label for="delivery_time" class="requiredinput">Delivery Time (Days)</label>
                            <input type="number" id="delivery_time" name="delivery_time" value="<?php echo $service['delivery_time']; ?>" min="1" max="90" step="1" required>
                            <?php if (isset($err['delivery_time'])): ?>
                                <small><?php echo $err['delivery_time']; ?></small>
                            <?php endif; ?>

                            <br><br>

                            <!-- Revisions Included -->
                            <label for="revisions" class="requiredinput">Revisions Included</label>
                            <input type="number" id="revisions" name="revisions" value="<?php echo $service['revisions_included']; ?>" min="0" max="999" step="1" required>
                            <?php if (isset($err['revisions'])): ?>
                                <small><?php echo $err['revisions']; ?></small>
                            <?php endif; ?>
                        </fieldset>
                    </section>

                    <br>

                    <!-- Images -->
                    <section class="img-sections">
                        <fieldset>
                            <legend>Service Images</legend>

                            <!-- Image 1 (Required) -->
                            <section class="section-img">
                                <label class="requiredinput">Main Image</label>
                                <?php if (!empty($service['image_1'])): ?>
                                    <figure>
                                        <img src="<?php echo $service['image_1']; ?>" alt="Current Image 1" title="Main Image" width="200">
                                        <figcaption>Current Image 1</figcaption>
                                    </figure>
                                <?php endif; ?>
                                <input type="file" name="image_1" accept="image/jpeg,image/jpg,image/png">
                                <small>JPG, JPEG, PNG (Max 5MB)</small>
                                <?php if (isset($err['image_1'])): ?>
                                    <small><?php echo $err['image_1']; ?></small>
                                <?php endif; ?>
                            </section>

                            <!-- Image 2 (Optional) -->
                            <section class="section-img">
                                <label class="optionalinput">Image 2</label>
                                <?php if (!empty($service['image_2'])): ?>

                                    <figure>
                                        <img src="<?php echo $service['image_2']; ?>" alt="Current Image 2" title="Image 2" width="200">
                                        <figcaption>Current Image 2</figcaption>
                                        <label>
                                            <input type="checkbox" name="delete_image_2" value="1">
                                            Delete this image
                                        </label>
                                    </figure>

                                <?php endif; ?>
                                <input type="file" name="image_2" accept="image/jpeg,image/jpg,image/png">
                                <small>JPG, JPEG, PNG (Max 5MB)</small>
                                <?php if (isset($err['image_2'])): ?>
                                    <small><?php echo $err['image_2']; ?></small>
                                <?php endif; ?>
                            </section>

                            <!-- Image 3 (Optional) -->
                            <section class="section-img">
                                <label class="optionalinput">Image 3</label>
                                <?php if (!empty($service['image_3'])): ?>
                                    <figure>
                                        <img src="<?php echo $service['image_3']; ?>" alt="Current Image 3" title="Image 3" width="200">
                                        <figcaption>Current Image 3</figcaption>
                                        <label>
                                            <input type="checkbox" name="delete_image_3" value="1">
                                            Delete this image
                                        </label>
                                    </figure>
                                <?php endif; ?>
                                <input type="file" name="image_3" accept="image/jpeg,image/jpg,image/png">
                                <small>JPG, JPEG, PNG (Max 5MB)</small>
                                <?php if (isset($err['image_3'])): ?>
                                    <small><?php echo $err['image_3']; ?></small>
                                <?php endif; ?>
                            </section>

                        </fieldset>
                    </section>

                    <br>

                    <!-- Service Status -->
                    <section>
                        <fieldset>
                            <legend>Service Status</legend>

                            <!-- Status Active/Inactive -->
                            <section>
                                <label class="requiredinput">Status</label><br>
                                <label>
                                    <input type="radio" name="status" value="Active" <?php if ($service['status'] === 'Active') echo 'checked'; ?> required>
                                    Active
                                </label>
                                <label>
                                    <input type="radio" name="status" value="Inactive" <?php if ($service['status'] === 'Inactive') echo 'checked'; ?> required>
                                    Inactive
                                </label>
                                <?php if (isset($err['status'])): ?>
                                    <small><?php echo $err['status']; ?></small>
                                <?php endif; ?>
                            </section>

                            <br>

                            <!-- Featured Status -->
                            <section>
                                <label>
                                    <input type="checkbox" name="featured" value="1" <?php if ($service['featured_status'] === 'Yes') echo 'checked'; ?>>
                                    Mark as Featured (Max 3 featured services, only Active services can be featured)
                                </label>
                                <?php if (isset($err['featured'])): ?>
                                    <small><br> <?php echo $err['featured']; ?></small>
                                <?php endif; ?>
                            </section>

                        </fieldset>
                    </section>

                    <br>

                    <!-- Submit Buttons -->
                    <section class="save-edit">
                        <button type="submit">Update Service</button>
                        <a href="my-services.php" class="navigation">Cancel</a>
                    </section>
                </form>
            </section>

        </article>
    </main>

    <?php include "footer.php"; ?>

</body>

</html>