<?php
session_start();
include "db.con.php";

// Check user authentication
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Freelancer') {
    header("Location: login.php");
    exit;
}

$freelancer_id = $_SESSION['user_id'];

// Determine current step
if (!isset($_SESSION['current_step'])) {
    $_SESSION['current_step'] = 1;
}

$curr_step = $_SESSION['current_step'];

// Categories array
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

$err = [];

// Initialize step 1 data
if (!isset($_SESSION['create_service'])) {
    $_SESSION['create_service'] = [
        'title' => '',
        'category' => '',
        'subcategory' => '',
        'description' => '',
        'delivery_time' => '',
        'revisions' => '',
        'price' => ''
    ];
}

$data = $_SESSION['create_service'];

// Initialize step 2 data
if (!isset($_SESSION['service_images'])) {
    $_SESSION['service_images'] = [];
}

if (!isset($_SESSION['main_image'])) {
    $_SESSION['main_image'] = 0;
}

// Always set main image if radio selected
if (isset($_POST['main_image'])) {
    $_SESSION['main_image'] = $_POST['main_image'];
} else {
    if (!isset($_SESSION['main_image'])) {
        $_SESSION['main_image'] = 0;
    }
}


// Handle navigation between steps
if (isset($_GET['step'])) {
    $requested_step = (int)$_GET['step'];

    // Allow navigation to completed steps
    if ($requested_step >= 1 && $requested_step <= 3) {
        if ($requested_step == 1) {
            $_SESSION['current_step'] = 1;
            $curr_step = 1;
        } elseif ($requested_step == 2 && isset($_SESSION['create_service']['title'])) {
            $_SESSION['current_step'] = 2;
            $curr_step = 2;
        } elseif ($requested_step == 3 && isset($_SESSION['service_images']) && !empty($_SESSION['service_images'])) {
            $_SESSION['current_step'] = 3;
            $curr_step = 3;
        }
    }
}

// STEP 1: Basic Information Processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $curr_step == 1) {

    foreach ($data as $key => $value) {
        if (isset($_POST[$key])) {
            $data[$key] = trim($_POST[$key]);
        }
    }

    // Validate title
    if (strlen($data['title']) < 10 || strlen($data['title']) > 100) {
        $err['title'] = "Service title must be between 10 - 100 characters";
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM services WHERE title = ? AND freelancer_id = ?");
        $stmt->execute([$data['title'], $freelancer_id]);
        if ($stmt->fetchColumn() > 0) {
            $err['title'] = "You already have a service with this title";
        }
    }

    // Validate category
    if (empty($data['category'])) {
        $err['category'] = "The Category is required";
    }

    // Validate subcategory
    if (empty($data['subcategory'])) {
        $err['subcategory'] = "The Subcategory is required";
    }

    // Validate description
    if (strlen($data['description']) < 100 || strlen($data['description']) > 2000) {
        $err['description'] = "Description must be between 100 - 2000 characters";
    }

    // Validate delivery time
    if (!filter_var($data['delivery_time'], FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 90]])) {
        $err['delivery_time'] = "Delivery time must be 1-90 days";
    }

    // Validate revisions
    if (!filter_var($data['revisions'], FILTER_VALIDATE_INT, ["options" => ["min_range" => 0, "max_range" => 999]])) {
        $err['revisions'] = "Revisions must be 0-999";
    }

    // Validate price
    if (!is_numeric($data['price']) || $data['price'] < 5 || $data['price'] > 10000) {
        $err['price'] = "Price must be between $5 and $10,000";
    }

    // Success - move to step 2
    if (empty($err)) {
        $_SESSION['create_service'] = $data;
        $_SESSION['current_step'] = 2;
        header("Location: create-service.php?step=2");
        exit;
    }
}

// STEP 2: Upload Images Processing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $curr_step == 2) {

    // to remove image 
    if (isset($_POST['remove_image'])) {
        $removeIndex = (int)$_POST['remove_image'];
        if (isset($_SESSION['service_images'][$removeIndex])) {
            // Delete image file if exists
            $imgToDelete = $_SESSION['service_images'][$removeIndex];
            if (file_exists($imgToDelete)) {
                unlink($imgToDelete);
            }

            // Remove from session array
            array_splice($_SESSION['service_images'], $removeIndex, 1);

            // Adjust main image index
            if ($_SESSION['main_image'] == $removeIndex) {
                $_SESSION['main_image'] = 0; // default to first image
            } elseif ($_SESSION['main_image'] > $removeIndex) {
                $_SESSION['main_image']--;
            }

            // Refresh page to update preview
            header("Location: create-service.php?step=2");
            exit;
        }
    }

    // update image main section 
    if (isset($_POST['main_image'])) {
        $_SESSION['main_image'] = $_POST['main_image'];
    } else {
        if (!isset($_SESSION['main_image'])) {
            $_SESSION['main_image'] = 0;
        }
    }

    // to uplode new image
    $typeimage = ['image/jpeg', 'image/png'];
    $maxsize = 5 * 1024 * 1024; // 5MB
    $minwidth = 800;
    $minheight = 600;
    $uploadpath = "uploads/tmp/";

    if (!is_dir($uploadpath)) {
        mkdir($uploadpath, 0777, true);
    }

    // If no new files uploaded, go to step 3
    if (empty($_FILES['images']['name'][0]) && !empty($_SESSION['service_images'])) {
        $_SESSION['current_step'] = 3;
        header("Location: create-service.php?step=3");
        exit;
    }

    if (!empty($_FILES['images']['name'][0])) {
        $numberimage = count($_FILES['images']['name']);

        if ($numberimage > 3) {
            $err['images'] = "Maximum 3 images allowed";
        }

        $tempimage = [];

        for ($i = 0; $i < $numberimage; $i++) {
            $file_type = $_FILES['images']['type'][$i];
            $file_name = $_FILES['images']['name'][$i];
            $file_tmp  = $_FILES['images']['tmp_name'][$i];
            $file_size = $_FILES['images']['size'][$i];

            if (!in_array($file_type, $typeimage)) {
                $err['images'] = "Only JPG, JPEG, PNG files are allowed";
                break;
            }

            if ($file_size > $maxsize) {
                $err['images'] = "Each image must be less than 5MB";
                break;
            }

            $informationimage = getimagesize($file_tmp);
            if ($informationimage === false) {
                $err['images'] = "Invalid image file";
                break;
            }

            $width  = $informationimage[0];
            $height = $informationimage[1];

            if ($width < $minwidth || $height < $minheight) {
                $err['images'] = "Minimum image dimensions: 800x600 pixels";
                break;
            }

            $extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $new_name_image = uniqid("tmp_") . "." . strtolower($extension);
            $destination = $uploadpath . $new_name_image;

            if (!move_uploaded_file($file_tmp, $destination)) {
                $err['images'] = "Failed to upload image";
                break;
            }

            $tempimage[] = $destination;
        }

        if (empty($err)) {
            $_SESSION['service_images'] = $tempimage;

            // The main image already set above
            $_SESSION['current_step'] = 3;
            header("Location: create-service.php?step=3");
            exit;
        }
    }
}

// STEP 3: Confirm & Create Service
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $curr_step == 3) {

    $servicestep1 = $_SESSION['create_service'];
    $image = $_SESSION['service_images'];
    $nummainimg = $_SESSION['main_image'];

    $serviceid = createServiceId($pdo);

    $dir = "uploads/services/$serviceid/";
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $pathimage = [];
    foreach ($image as $i => $imgpath) {
        $extension = pathinfo($imgpath, PATHINFO_EXTENSION);
        $newName = "image_0" . ($i + 1) . "." . $extension;
        $finalpath = $dir . $newName;
        rename($imgpath, $finalpath);
        $pathimage[] = $finalpath;
    }

    // Swap main image to first position
    if ($nummainimg != 0) {
        $temp = $pathimage[0];
        $pathimage[0] = $pathimage[$nummainimg];
        $pathimage[$nummainimg] = $temp;
    }

    $image2 = isset($pathimage[1]) ? $pathimage[1] : null;
    $image3 = isset($pathimage[2]) ? $pathimage[2] : null;

    $stmt = $pdo->prepare("INSERT INTO services (service_id, freelancer_id, title, category, subcategory, description, price, delivery_time, revisions_included, image_1, image_2, image_3, status, featured_status, created_date)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', 'No', NOW())");

    $stmt->execute([
        $serviceid,
        $freelancer_id,
        $servicestep1['title'],
        $servicestep1['category'],
        $servicestep1['subcategory'],
        $servicestep1['description'],
        $servicestep1['price'],
        $servicestep1['delivery_time'],
        $servicestep1['revisions'],
        $pathimage[0],
        $image2,
        $image3
    ]);

    // Clear session
    unset($_SESSION['create_service']);
    unset($_SESSION['service_images']);
    unset($_SESSION['main_image']);
    unset($_SESSION['current_step']);

    $_SESSION['success'] = "Service created successfully! ID: $serviceid";
    header("Location: my-services.php");
    exit;
}

// Function to create unique service ID
function createServiceId($pdo)
{
    $isUnique = false;
    while (!$isUnique) {
        $serviceid = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT service_id FROM services WHERE service_id = ?");
        $stmt->execute([$serviceid]);
        if ($stmt->rowCount() === 0) {
            $isUnique = true;
        }
    }
    return $serviceid;
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Create Service</title>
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
            <!-- Progress Breadcrumb -->
            <?php
            $steps = [
                1 => 'Service Requirements',
                2 => 'Payment Information',
                3 => 'Review & Confirmation'
            ];

            $lastStep = array_key_last($steps);
            ?>

            <section class="stepper">

                <?php foreach ($steps as $step => $label): ?>

                    <?php
                    if ($step < $curr_step) {
                        $state = 'completed';
                    } elseif ($step == $curr_step) {
                        $state = 'current';
                    } else {
                        $state = 'pending';
                    }
                    ?>

                    <section class="step <?= $state ?>">

                        <?php if ($state === 'completed'): ?>
                            <a href="create-service.php?step=<?php echo $step; ?>" class="step-link">
                            <?php endif; ?>

                            <section class="circle" data-step="<?php echo $step; ?>"></section>
                            <small><?php echo $label; ?></small>

                            <?php if ($state === 'completed'): ?>
                            </a>
                        <?php endif; ?>

                    </section>

                    <?php if ($step !== $lastStep): ?>
                        <span class="connector <?= ($step < $curr_step ? 'completed' : 'pending') ?>"></span>
                    <?php endif; ?>

                <?php endforeach; ?>

            </section>


            <!-- STEP 1: Basic Information -->
            <?php if ($curr_step == 1): ?>
                <section>
                    <fieldset>
                        <legend>Step 1: Basic Information</legend>
                        <form method="POST">

                            <label for="title" class="requiredinput">Service Title</label><br>
                            <input type="text" name="title" id="title" value="<?php echo $data['title']; ?>" required>
                            <?php if (isset($err['title'])): ?>
                                <small class="error"><?php echo $err['title']; ?></small>
                            <?php endif; ?><br><br>

                            <label for="category" class="requiredinput">Category</label><br>
                            <select name="category" class="custom-select" id="category" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categorye_ser as $cat => $subs): ?>
                                    <option value="<?php echo $cat; ?>" <?php if ($data['category'] === $cat) echo 'selected'; ?>>
                                        <?php echo $cat; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($err['category'])): ?>
                                <small class="error"><?php echo $err['category']; ?></small>
                            <?php endif; ?><br><br>

                            <label for="subcat" class="requiredinput">Subcategory</label><br>
                            <select name="subcategory" id="subcat" class="custom-select" required>
                                <option value="">Select Subcategory</option>
                                <?php foreach ($categorye_ser as $cat => $subs): ?>
                                    <optgroup label="<?php echo $cat; ?>">
                                        <?php foreach ($subs as $sub): ?>
                                            <option value="<?php echo $sub; ?>" <?php if ($data['subcategory'] === $sub) echo 'selected'; ?>>
                                                <?php echo $sub; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </optgroup>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($err['subcategory'])): ?>
                                <small class="error"><?php echo $err['subcategory']; ?></small>
                            <?php endif; ?><br><br>

                            <label for="description" class="requiredinput">Description</label><br>
                            <textarea name="description" id="description" minlength="100" maxlength="2000" rows="6" required><?php echo $data['description']; ?></textarea>
                            <?php if (isset($err['description'])): ?>
                                <small class="error"><?php echo $err['description']; ?></small>
                            <?php endif; ?><br><br>

                            <label for="time" class="requiredinput">Delivery Time (days)</label><br>
                            <input type="number" name="delivery_time" id="time" min="1" max="90" step="1" value="<?php echo $data['delivery_time']; ?>" required>
                            <?php if (isset($err['delivery_time'])): ?>
                                <small class="error"><?php echo $err['delivery_time']; ?></small>
                            <?php endif; ?><br><br>

                            <label for="revis" class="requiredinput">Revisions Included</label><br>
                            <input type="number" name="revisions" id="revis" min="0" max="999" step="1" value="<?php echo $data['revisions']; ?>" required>
                            <?php if (isset($err['revisions'])): ?>
                                <small class="error"><?php echo $err['revisions']; ?></small>
                            <?php endif; ?><br><br>

                            <label for="price" class="requiredinput">Price ($)</label><br>
                            <input type="number" name="price" id="price" min="5" max="10000" step="5" value="<?php echo $data['price']; ?>" required>
                            <?php if (isset($err['price'])): ?>
                                <small class="error"><?php echo $err['price']; ?></small>
                            <?php endif; ?><br><br>

                            <button type="submit">Next: Upload Images</button>
                        </form>
                    </fieldset>
                </section>
            <?php endif; ?>

            <!-- STEP 2: Upload Images -->
            <?php if ($curr_step == 2): ?>
                <section>
                    <fieldset>
                        <legend>Step 2: Upload Images</legend>

                        <form method="POST" enctype="multipart/form-data">

                            <label for="image">Service Images (1-3 images)</label><br>
                            <input type="file" name="images[]" id="image" multiple accept=".jpg,.jpeg,.png">
                            <small class="Selectimage">
                                Press and hold the Ctrl (or Cmd) key to select multiple images at once.
                            </small>

                            <?php if (isset($err['images'])): ?>
                                <small class="error"><br><?php echo $err['images']; ?></small>
                            <?php endif; ?>

                            <br><br>

                            <?php if (!empty($_SESSION['service_images'])): ?>
                                <h4>Select Main Image</h4>

                                <?php foreach ($_SESSION['service_images'] as $index => $img): ?>
                                    <?php
                                    $ext = strtolower(pathinfo($img, PATHINFO_EXTENSION));
                                    $type = in_array($ext, ['jpg', 'jpeg', 'png', 'gif']) ? $ext : 'file';
                                    ?>

                                    <section class="file-item">

                                        <!-- file icon -->
                                        <section class="file-icon" data-type="<?php echo $type; ?>"></section>

                                        <!-- file information -->
                                        <section class="file-info">
                                            <span class="file-name">
                                                <?php echo basename($img); ?>
                                            </span>

                                            <label>
                                                <input type="radio" name="main_image"
                                                    value="<?php echo $index; ?>"
                                                    <?php echo ($index == ($_SESSION['main_image'] ?? 0)) ? 'checked' : ''; ?>>
                                                Main Image
                                            </label>
                                        </section>

                                        <!-- Remove Button -->
                                        <button type="submit" name="remove_image" value="<?php echo $index; ?>" class="remove-image-btn" title="Remove"> ×</button>

                                    </section>

                                <?php endforeach; ?>

                            <?php else: ?>
                                <section class="files-empty">No files uploaded</section>
                            <?php endif; ?>

                            <br>

                            <a href="create-service.php?step=1">
                                <button type="button">Back</button>
                            </a>

                            <button type="submit">Next</button>

                        </form>
                    </fieldset>
                </section>
            <?php endif; ?>



            <!-- STEP 3: Review & Confirm -->
            <?php if ($curr_step == 3):
                $servicestep1 = $_SESSION['create_service'];
                $image = $_SESSION['service_images'];
                $nummainimg = $_SESSION['main_image'];
            ?>
                <section>
                    <fieldset>
                        <legend>Step 3: Review & Confirm</legend>

                        <h3><?php echo $servicestep1['title']; ?></h3><br><br>

                        <p><strong>Description:</strong><textarea disabled><?php echo $servicestep1['description']; ?></textarea></p><br>
                        <p><strong>Category:</strong> <?php echo $servicestep1['category']; ?></p><br>
                        <p><strong>Subcategory:</strong> <?php echo $servicestep1['subcategory']; ?></p><br>
                        <p><strong>Price:</strong> $<?php echo $servicestep1['price']; ?></p><br>
                        <p><strong>Delivery Time:</strong><?php echo $servicestep1['delivery_time']; ?> days</p><br>
                        <p><strong>Revisions:</strong> <?php echo $servicestep1['revisions']; ?></p><br>

                        <h3>Images</h3><br>
                        <section class="service-images-preview">
                            <?php foreach ($image as $i => $img): ?>
                                <section class="image-wrapper">
                                    <img src="<?php echo $img; ?>" width="150">
                                    <?php if ($i == $nummainimg): ?>
                                        <span class="main-image-star"></span>
                                    <?php endif; ?>
                                </section>
                            <?php endforeach; ?>
                        </section>

                        <br><br>

                        <form method="POST">
                            <a href="create-service.php?step=2"><button type="button">Back</button></a>
                            <button type="submit" class="loginbutton">Confirm & Create Service</button>

                        </form>
                    </fieldset>
                </section>
            <?php endif; ?>

        </article>
    </main>

    <?php include "footer.php"; ?>
</body>

</html>