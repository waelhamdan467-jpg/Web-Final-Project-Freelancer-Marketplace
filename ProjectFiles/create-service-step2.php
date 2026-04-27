<?php
session_start();
include "db.con.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Freelancer') {
    header("Location: login.php");
    exit;
}

if (!isset($_SESSION['create_service'])) {
    header("Location: create-service-step1.php");
    exit;
}

$err = [];

//check previously uploaded images
if (isset($_SESSION['service_images'])) {
    $imageupload = $_SESSION['service_images'];
} else {
    $imageupload = [];
}

//Requirement image
$typeimage = ['image/jpeg', 'image/png'];
$maxsize = 5 * 1024 * 1024; // 5MB size
$minwidth = 800;
$minheight = 600;
$uploadpath = "uploads/tmp/";

//create a folder to save a image
if (!is_dir($uploadpath)) {
    mkdir($uploadpath, 0777, true);
}

//submit step two
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (empty($_FILES['images']['name'][0])) {
        $err['images'] = "At least one image is required";
    } else {

        //number of image (max is 3)
        $numberimage = count($_FILES['images']['name']);
        if ($numberimage > 3) {
            $err['images'] = "Maximum 3 images allowed";
        }

        //array to save image path
        $tempimage = [];

        for ($i = 0; $i < $numberimage; $i++) {

            $file_type = $_FILES['images']['type'][$i];
            $file_name = $_FILES['images']['name'][$i];
            $file_tmp  = $_FILES['images']['tmp_name'][$i];
            $file_size = $_FILES['images']['size'][$i];

            //check format image (extension (jpg, jpeg, png))
            if (!in_array($file_type, $typeimage)) {
                $err['images'] = "Only JPG, JPEG, PNG file is allowed";
                break;
            }

            //check size
            if ($file_size > $maxsize) {
                $err['images'] = "Each image size must be less than 5MB ";
                break;
            }

            //check width & height for image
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

            //extension (jpg, jpeg, png)
            $extension = pathinfo($file_name, PATHINFO_EXTENSION);

            // generate unique temp name with original extension
            $new_name_image = uniqid("tmp_") . "." . strtolower($extension);

            // final destination
            $destination = $uploadpath . $new_name_image;

            // move file
            if (!move_uploaded_file($file_tmp, $destination)) {
                $err['images'] = "Failed to upload image";
                break;
            }

            $tempimage[] = $destination;
        }
    }

    //main image 
    if (isset($_POST['main_image'])) {
        $_SESSION['main_image'] = $_POST['main_image'];
    } else {
        $_SESSION['main_image'] = 0; //first image is default
    }

    //success
    if (empty($err)) {
        $_SESSION['service_images'] = $tempimage;
        $_SESSION['main_image'] = $_POST['main_image'];
        header("Location: create-service-step3.php");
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
                    <legend>Step 2: Upload Images</legend>
                    <form method="POST" enctype="multipart/form-data">

                        <label for="image">Service Images (1-3 images)</label><br>
                        <input type="file" name="images[]" id="image" multiple accept=".jpg,.jpeg,.png">
                        <small class="Selectimage">Press and hold the Ctrl (or Cmd) key to select multiple images at once.</small>

                        <?php if (isset($err['images'])): ?>
                            <small class="error"><br> <?php echo $err['images'] ?></small>
                        <?php endif; ?> <br><br>

                        <?php if (!empty($imageupload)): ?>
                            <h4>Select Main Image</h4>
                            <?php foreach ($imageupload as $index => $img): ?>
                                <div>
                                    <img src="<?php echo $img ?>" width="150"><br>
                                    <input type="radio" name="main_image" value="<?php echo $index ?>"
                                        <?php
                                        if (isset($_SESSION['main_image']) && $index == $_SESSION['main_image']) {
                                            echo 'checked';
                                        } else {
                                            echo '';
                                        }
                                        ?>>
                                    Main Image
                                </div><br>
                            <?php endforeach; ?>
                            <?php if (isset($err['main_image'])): ?>
                                <small class="error"> <?php echo $err['main_image'] ?></small>
                            <?php endif; ?> <br><br>

                        <?php endif; ?>

                        <button type="submit">Continue to Review</button>

                    </form>
                </fieldset>
            </section>
        </article>
    </main>

    <?php include "footer.php"; ?>

</body>

</html>