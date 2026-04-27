<?php
session_start();
include "db.con.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Freelancer') {
    header("Location: login.php");
    exit;
}

//check if complete step 1 + 2
if (!isset($_SESSION['create_service']) || !isset($_SESSION['service_images'])) {
    header("Location: create-service-step1.php");
    exit;
}

//Loading session data into variables
$servicestep1 = $_SESSION['create_service'];
$image     = $_SESSION['service_images'];
$freelancerId = $_SESSION['user_id'];

//number of main image by default is 0
if (isset($_SESSION['main_image'])) {
    $nummainimg = $_SESSION['main_image'];
} else {
    $nummainimg = 0;
}

//submit step-3
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $serviceid = Createserviceid($pdo);

    //create services folder
    $dir = "uploads/services/$serviceid/";
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    //Array to Save final path of images
    $pathimage = [];
    foreach ($image as $i => $imgpath) {
        $extension = pathinfo($imgpath, PATHINFO_EXTENSION);
        $newName = "image_0" . ($i + 1) . "." . $extension;
        $finalpath = $dir . $newName;
        rename($imgpath, $finalpath); //move the image from the temporary folder to the permanent folder
        $pathimage[] = $finalpath;
    }

    //Save The main image as image_01 (Swap)
    if ($nummainimg != 0) {
        $temp = $pathimage[0];
        $pathimage[0] = $pathimage[$nummainimg];
        $pathimage[$nummainimg] = $temp;
    }

    //check if the image path is exist
    if (isset($pathimage[1])) {
        $image2 = $pathimage[1];
    } else {
        $image2 = null;
    }

    if (isset($pathimage[2])) {
        $image3 = $pathimage[2];
    } else {
        $image3 = null;
    }

    //insert into Data Base  
    $stmt = $pdo->prepare("INSERT INTO services (service_id, freelancer_id, title, category, subcategory, description, price, delivery_time, revisions_included, image_1, image_2, image_3, status, featured_status, created_date) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', 'No', NOW())");

    $stmt->execute([
        $serviceid,
        $freelancerId,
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


    //clear session data
    unset($_SESSION['create_service']);
    unset($_SESSION['service_images']);
    unset($_SESSION['main_image']);

    $_SESSION['success'] = "Service created successfully! ID: $serviceid";
    header("Location: my-services.php");
    exit;
}

//method to Create unique 10 digit service id 
function createServiceId($pdo)
{
    $isUnique = false;

    while (!$isUnique) {
        $serviceid = str_pad(rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("SELECT service_id FROM services WHERE service_id = ?");
        $stmt->execute([$serviceid]);

        // if no rows found, The id is unique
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
    <title>Create Service - Review</title>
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
                    <legend>Step 3: Review & Confirm</legend>
                    <h3><?php echo $servicestep1['title'] ?></h3> <br><br>
                    <p> <strong>Description: </strong>
                        <?php echo $servicestep1['description'] ?>
                    </p><br>

                    <!-- Category -->
                    <p>
                        <strong>Category: </strong> <?php echo $servicestep1['category'] ?>
                    </p><br>

                    <!-- SubCategory -->
                    <p>
                        <strong>SubCategory: </strong><?php echo $servicestep1['subcategory'] ?>
                    </p><br>

                    <!-- Price -->
                    <p>
                        <strong>Price: </strong> $<?php echo $servicestep1['price'] ?>
                    </p><br>

                    <!-- Delivery Time -->
                    <p>
                        <strong>Delivery Time:</strong> <?php echo $servicestep1['delivery_time'] ?> days
                    </p><br>

                    <!-- Revisions -->
                    <p>
                        <strong>Revisions:</strong> <?php echo $servicestep1['revisions'] ?>
                    </p><br>

                    <section>
                        <!-- Revisions -->
                        <h3>Images</h3> <br>
                        <?php foreach ($image as $i => $img): ?>
                            <img src="<?php echo $img ?>" width="150">
                            <?php if ($i == $nummainimg): ?>
                                <strong> (Main) </strong>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </section>

                    <section>
                        <!-- submit -->
                        <form method="POST" action="create-service-step3.php">
                            <br>
                            <button type="submit" class="loginbutton">Confirm & Create Service</button>

                        </form>

                    </section>

                </fieldset>
            </section>
        </article>
    </main>

    <?php include "footer.php"; ?>
</body>

</html>