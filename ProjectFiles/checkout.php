<?php
session_start();
include "db.con.php";

// check if user is logged in as client
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Client') {
    header("Location: login.php");
    exit();
}

// going to a specific step via GET (stepper click)
if (isset($_GET['step'])) {
    $step = intval($_GET['step']);
    if ($step >= 1 && $step <= 3) {
        $_SESSION['checkout_step'] = $step;
    }
}


$user_id = $_SESSION['user_id'];

// Get cart items
$checkout_services = $_SESSION['cart'] ?? [];

if (empty($checkout_services)) {
    $_SESSION['error_message'] = "Your cart is empty";
    header("Location: cart.php");
    exit();
}

// Initialize session variables if not set
if (!isset($_SESSION['checkout_step'])) {
    $_SESSION['checkout_step'] = 1;
}
if (!isset($_SESSION['service_requirements'])) {
    $_SESSION['service_requirements'] = [];
}
if (!isset($_SESSION['payment_info'])) {
    $_SESSION['payment_info'] = [];
}

$curr_step = $_SESSION['checkout_step'];
$err = [];

// Handle Step 1: Service Requirements
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step1_submit'])) {
    $all_valid = true;
    $_SESSION['service_requirements'] = [];

    foreach ($checkout_services as $item) {
        $service_id = $item['service_id'];
        $requirements = trim($_POST['requirements_' . $service_id] ?? '');
        $special_instructions = trim($_POST['special_instructions_' . $service_id] ?? '');
        $deadline = $_POST['deadline_' . $service_id] ?? '';

        // Validate requirements
        if (empty($requirements)) {
            $err[] = "Service requirements are required for: " . $item['title'];
            $all_valid = false;
        } elseif (strlen($requirements) < 50 || strlen($requirements) > 1000) {
            $err[] = "Requirements must be 50-1000 characters for: " . $item['title'];
            $all_valid = false;
        }

        // Validate special instructions
        if (!empty($special_instructions) && strlen($special_instructions) > 500) {
            $err[] = "Special instructions must be up to 500 characters for: " . $item['title'];
            $all_valid = false;
        }

        // Validate deadline
        if (!empty($deadline)) {
            $min_date = date('Y-m-d', strtotime("+{$item['delivery_time']} days"));
            if ($deadline < $min_date) {
                $err[] = "Deadline must be at least {$item['delivery_time']} days from today for: " . $item['title'];
                $all_valid = false;
            }
        }

        // Handle file uploads
        $uploaded_files = [];
        if (isset($_FILES['requirement_files_' . $service_id])) {
            $files = $_FILES['requirement_files_' . $service_id];
            $file_count = count($files['name']);

            if ($file_count > 3) {
                $err[] = "Maximum 3 files allowed for: " . $item['title'];
                $all_valid = false;
            }

            for ($i = 0; $i < min($file_count, 3); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $file_size = $files['size'][$i];
                    $file_name = $files['name'][$i];
                    $file_tmp = $files['tmp_name'][$i];
                    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                    $allowed_types = ['pdf', 'doc', 'docx', 'txt', 'zip', 'jpg', 'png'];

                    if ($file_size > 10485760) { // 10MB
                        $err[] = "File size must be under 10MB: " . $file_name;
                        $all_valid = false;
                    } elseif (!in_array($file_ext, $allowed_types)) {
                        $err[] = "Invalid file type: " . $file_name;
                        $all_valid = false;
                    } else {
                        $uploaded_files[] = [
                            'name' => $file_name,
                            'tmp' => $file_tmp,
                            'size' => $file_size,
                            'ext' => $file_ext
                        ];
                    }
                }
            }
        }

        $_SESSION['service_requirements'][$service_id] = [
            'requirements' => $requirements,
            'special_instructions' => $special_instructions,
            'deadline' => $deadline,
            'files' => $uploaded_files
        ];
    }

    if ($all_valid) {
        $_SESSION['checkout_step'] = 2;
        header("Location: checkout.php");
        exit();
    }
}

// Handle Step 2: Payment Information
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step2_submit'])) {
    $payment_method = $_POST['payment_method'] ?? '';
    $card_number = $_POST['card_number'] ?? '';
    $cardholder_name = trim($_POST['cardholder_name'] ?? '');
    $expiration_date = $_POST['expiration_date'] ?? '';
    $cvv = $_POST['cvv'] ?? '';
    $address_line1 = trim($_POST['address_line1'] ?? '');
    $address_line2 = trim($_POST['address_line2'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $postal_code = trim($_POST['postal_code'] ?? '');
    $country = trim($_POST['country'] ?? '');

    $payment_valid = true;

    if (empty($payment_method)) {
        $err[] = "Payment method is required";
        $payment_valid = false;
    }

    if ($payment_method === 'Credit Card') {
        if (!preg_match('/^\d{16}$/', $card_number)) {
            $err[] = "Card number must be 16 digits";
            $payment_valid = false;
        }
        if (empty($cardholder_name) || !preg_match('/^[a-zA-Z\s]{2,100}$/', $cardholder_name)) {
            $err[] = "Cardholder name must be 2-100 alphabetic characters";
            $payment_valid = false;
        }
        if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expiration_date)) {
            $err[] = "Expiration date must be in MM/YY format";
            $payment_valid = false;
        } else {
            list($month, $year) = explode('/', $expiration_date);
            $exp_date = "20" . $year . "-" . $month . "-01";
            if (strtotime($exp_date) < strtotime(date('Y-m-01'))) {
                $err[] = "Card has expired";
                $payment_valid = false;
            }
        }
        if (!preg_match('/^\d{3}$/', $cvv)) {
            $err[] = "CVV must be 3 digits";
            $payment_valid = false;
        }
    }

    if (empty($address_line1)) {
        $err[] = "Address Line 1 is required";
        $payment_valid = false;
    }
    if (empty($city)) {
        $err[] = "City is required";
        $payment_valid = false;
    }
    if (empty($state)) {
        $err[] = "State/Province is required";
        $payment_valid = false;
    }
    if (empty($postal_code)) {
        $err[] = "Postal Code is required";
        $payment_valid = false;
    }
    if (empty($country)) {
        $err[] = "Country is required";
        $payment_valid = false;
    }

    if ($payment_valid) {
        $_SESSION['payment_info'] = [
            'payment_method' => $payment_method,
            'cardholder_name' => $cardholder_name,
            'card_last4' => substr($card_number, -4),
            'address_line1' => $address_line1,
            'address_line2' => $address_line2,
            'city' => $city,
            'state' => $state,
            'postal_code' => $postal_code,
            'country' => $country
        ];
        $_SESSION['checkout_step'] = 3;
        header("Location: checkout.php");
        exit();
    }
}

// Handle navigation
if (isset($_POST['back_to_step1'])) {
    $_SESSION['checkout_step'] = 1;
    header("Location: checkout.php");
    exit();
}
if (isset($_POST['back_to_step2'])) {
    $_SESSION['checkout_step'] = 2;
    header("Location: checkout.php");
    exit();
}
if (isset($_POST['edit_cart'])) {
    header("Location: cart.php");
    exit();
}

// Calculate totals
$subtotal = 0;
foreach ($checkout_services as $item) {
    $subtotal += $item['price'];
}
$service_fee = $subtotal * 0.05;
$grand_total = $subtotal + $service_fee;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Page</title>

    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/class.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
    <link rel="stylesheet" href="../style/checkout.css">
</head>

<body>


    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main>

        <!-- Progress Breadcrumb -->
        <section class="stepper">
            <?php
            $steps = [
                1 => 'Service Requirements',
                2 => 'Payment Information',
                3 => 'Review & Confirmation'
            ];

            $lastStep = array_key_last($steps);

            foreach ($steps as $step => $label):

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
                        <a href="checkout.php?step=<?= $step ?>" class="step-link">
                        <?php endif; ?>

                        <section class="circle" data-step="<?= $step ?>"></section>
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

        <!-- display error if exiset-->
        <section>
            <?php if (!empty($err)): ?>
                <section>
                    <?php foreach ($err as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>
        </section>

        <!-- Step 1: Service Requirements -->
        <article>
            <?php if ($curr_step === 1): ?>
                <fieldset>
                    <legend>Step 1: Service Requirements</legend>
                    <form method="POST" enctype="multipart/form-data">
                        <?php foreach ($checkout_services as $item): ?>
                            <section>
                                <h3>Title: <?php echo $item['title']; ?></h3> <br>
                                <p>Freelancer: <a href="profile-detail.php?id=<?php echo $item['freelancer_id']; ?>" class="freelancer-name"><?php echo $item['freelancer_name']; ?></a></p>
                                <p>Price: $<?php echo number_format($item['price'], 2); ?></p>
                                <p>Delivery Time: <?php echo $item['delivery_time']; ?> days</p>

                                <br>
                                <label for="req" class="requiredinput">Service Requirements</label><label class="hent"> (50-1000 characters)</label><br>
                                <textarea id="req" name="requirements_<?php echo $item['service_id']; ?>" rows="5" cols="50" required><?php echo $_SESSION['service_requirements'][$item['service_id']]['requirements'] ?? ''; ?></textarea>

                                <br><br>
                                <label>Special Instructions <label class="hent">(up to 500 characters)</label></label><br>
                                <textarea name="special_instructions_<?php echo $item['service_id']; ?>" rows="3" cols="50"><?php echo $_SESSION['service_requirements'][$item['service_id']]['special_instructions'] ?? ''; ?></textarea>

                                <br><br>
                                <label for="deliv">Preferred Deadline</label><br>
                                <input type="date" class="date" id="deliv" name="deadline_<?php echo $item['service_id']; ?>"
                                    min="<?php echo date('Y-m-d', strtotime("+{$item['delivery_time']} days")); ?>"
                                    value="<?php echo $_SESSION['service_requirements'][$item['service_id']]['deadline'] ?? ''; ?>">

                                <br><br>
                                <label for="reqfile_<?php echo $item['service_id']; ?>">
                                    Requirement Files
                                    <label class="hent">(up to 3 files, 10MB each)</label>
                                </label><br>

                                <input type="file" id="reqfile_<?php echo $item['service_id']; ?>" name="requirement_files_<?php echo $item['service_id']; ?>[]" multiple accept=".pdf,.doc,.docx,.txt,.zip,.jpg,.png" class="file-input">

                                <section class="files-preview" id="files_preview_<?php echo $item['service_id']; ?>">

                                </section>
                            </section>

                            <br>
                            <hr>
                            <br>
                        <?php endforeach; ?>

                        <button type="submit" name="edit_cart">Edit Cart</button>
                        <button type="submit" name="step1_submit">Continue</button>

                    </form>
                </fieldset>

        </article>

        <!-- Step 2: Payment Information -->
        <article>
        <?php elseif ($curr_step === 2): ?>
            <fieldset>
                <legend>Step 2: Payment Information</legend>
                <form method="POST">
                    <fieldset>
                        <legend><label id="payment" class="requiredinput">Payment Method</label><br></legend>
                        <select id="payment" name="payment_method" required onchange="this.form.submit()">
                            <option value="Credit Card" <?php echo ($_SESSION['payment_info']['payment_method'] ?? 'Credit Card') === 'Credit Card' ? 'selected' : ''; ?>>Credit Card</option>
                            <option value="PayPal" <?php echo ($_SESSION['payment_info']['payment_method'] ?? '') === 'PayPal' ? 'selected' : ''; ?>>PayPal</option>
                            <option value="Bank Transfer" <?php echo ($_SESSION['payment_info']['payment_method'] ?? '') === 'Bank Transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                        </select>

                        <?php if (($_SESSION['payment_info']['payment_method'] ?? 'Credit Card') === 'Credit Card'): ?>
                            <br><br>
                            <label for="cartnum" class="requiredinput">Card Number (16 digits)</label><br>
                            <input id="cartnum" type="text" name="card_number" maxlength="16" pattern="\d{16}" required>

                            <br><br>
                            <label for="card" class="requiredinput">Cardholder Name</label><br>
                            <input id="card" type="text" name="cardholder_name" value="<?php echo $_SESSION['payment_info']['cardholder_name'] ?? ''; ?>" required>

                            <br><br>
                            <label for="date" class="requiredinput">Expiration Date (MM/YY)</label><br>
                            <input id="date" type="text" name="expiration_date" placeholder="MM/YY" pattern="(0[1-9]|1[0-2])\/\d{2}" required>

                            <br><br>
                            <label for="cvv" class="requiredinput">CVV (3 digits)</label><br>
                            <input id="cvv" type="text" name="cvv" maxlength="3" pattern="\d{3}" required>
                        <?php endif; ?>
                    </fieldset>

                    <br><br>

                    <fieldset>
                        <legend>Billing Address</legend>
                        <label for="addres1" class="requiredinput">Address Line 1</label><br>
                        <input id="addres1" type="text" name="address_line1" value="<?php echo $_SESSION['payment_info']['address_line1'] ?? ''; ?>" required>

                        <br><br>
                        <label for="addres2" class="optionalinput">Address Line 2</label><br>
                        <input id="addres2" type="text" name="address_line2" value="<?php echo $_SESSION['payment_info']['address_line2'] ?? ''; ?>">

                        <br><br>
                        <label for="city" class="requiredinput">City</label><br>
                        <input id="city" type="text" name="city" value="<?php echo $_SESSION['payment_info']['city'] ?? ''; ?>" required>

                        <br><br>
                        <label for="country" class="requiredinput">Country</label><br>
                        <input id="country" type="text" name="country" value="<?php echo $_SESSION['payment_info']['country'] ?? ''; ?>" required>

                        <br><br>
                        <label for="state" class="requiredinput">State/Province</label><br>
                        <input id="state" type="text" name="state" value="<?php echo $_SESSION['payment_info']['state'] ?? ''; ?>" required>

                        <br><br>
                        <label for="postal" class="requiredinput">Postal Code</label><br>
                        <input id="postal" type="text" name="postal_code" value="<?php echo $_SESSION['payment_info']['postal_code'] ?? ''; ?>" required>


                    </fieldset>

                    <br><br>
                    <button type="submit" name="back_to_step1">Back</button>

                    <button type="submit" name="step2_submit">Continue</button>
                </form>
            </fieldset>

        </article>

        <!-- Step 3: Review and Confirmation -->
        <article>
        <?php elseif ($curr_step === 3): ?>
            <fieldset class="checkout-step3">
                <legend>Step 3: Review and Confirmation</legend>

                <section class="checkout-content">
                    <!-- Main Content (Left) -->
                    <section class="checkout-main">
                        <h3>Service Requirements</h3>
                        <?php foreach ($checkout_services as $item): ?>
                            <details class="service-card">
                                <summary>
                                    <?php echo $item['title']; ?> -
                                    Freelancer: <?php echo $item['freelancer_name']; ?> -
                                    $<?php echo number_format($item['price'], 2); ?>
                                </summary>

                                <section class="service-details">
                                    <p><strong>Requirements:</strong><br><?php echo nl2br($_SESSION['service_requirements'][$item['service_id']]['requirements']); ?></p>

                                    <?php if (!empty($_SESSION['service_requirements'][$item['service_id']]['special_instructions'])): ?>
                                        <p><strong>Special Instructions:</strong><br><?php echo nl2br($_SESSION['service_requirements'][$item['service_id']]['special_instructions']); ?></p>
                                    <?php endif; ?>

                                    <?php if (!empty($_SESSION['service_requirements'][$item['service_id']]['deadline'])): ?>
                                        <p><strong>Preferred Deadline:</strong> <?php echo $_SESSION['service_requirements'][$item['service_id']]['deadline']; ?></p>
                                    <?php endif; ?>

                                    <p><strong>Uploaded Files:</strong></p>
                                    <section class="files-container">
                                        <?php if (!empty($_SESSION['service_requirements'][$item['service_id']]['files'])): ?>
                                            <?php foreach ($_SESSION['service_requirements'][$item['service_id']]['files'] as $file): ?>
                                                <section class="file-item">
                                                    <?php

                                                    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                                                    $file_type = 'file';
                                                    if (in_array($ext, ['pdf'])) $file_type = 'pdf';
                                                    elseif (in_array($ext, ['doc', 'docx'])) $file_type = 'doc';
                                                    elseif (in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) $file_type = 'jpg';
                                                    elseif (in_array($ext, ['zip', 'rar'])) $file_type = 'zip';
                                                    ?>
                                                    <p class="file-icon" data-type="<?php echo $file_type; ?>"></p>
                                                    <section class="file-info">
                                                        <a href="#" class="file-name" title="<?php echo $file['name']; ?>"><?php echo $file['name']; ?></a>
                                                        <span class="file-size"><?php echo round($file['size'] / 1024, 2); ?> KB</span>
                                                        <?php if (!empty($file['upload_date'])): ?>
                                                            <span class="file-date"><?php echo $file['upload_date']; ?></span>
                                                        <?php endif; ?>
                                                    </section>
                                                </section>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <p class="files-empty">No files uploaded</p>
                                        <?php endif; ?>
                                    </section>

                                </section>
                            </details>
                        <?php endforeach; ?>

                        <h3>Payment Information</h3>
                        <p><strong>Payment Method:</strong> <?php echo $_SESSION['payment_info']['payment_method']; ?></p>
                        <?php if ($_SESSION['payment_info']['payment_method'] === 'Credit Card'): ?>
                            <br>
                            <p><strong>Card:</strong> **** **** **** <?php echo $_SESSION['payment_info']['card_last4']; ?></p>
                        <?php endif; ?><br>
                        <p><strong>Address:</strong><br>
                            <?php echo $_SESSION['payment_info']['address_line1']; ?><br>
                            <?php if (!empty($_SESSION['payment_info']['address_line2'])): ?>
                                <?php echo $_SESSION['payment_info']['address_line2']; ?><br>
                            <?php endif; ?>
                            <?php echo $_SESSION['payment_info']['city']; ?>, <?php echo $_SESSION['payment_info']['state']; ?> <?php echo $_SESSION['payment_info']['postal_code']; ?><br>
                            <?php echo $_SESSION['payment_info']['country']; ?>
                        </p>

                        <form method="POST" class="terms-form">
                            <br> <input type="checkbox" id="terms_agree" name="terms_agree" required>
                            <label for="terms_agree">I agree to the <a href="terms.php">Terms of Service</a> and <a href="privacy.php">Privacy Policy</a> *</label>
                            <section class="action-buttons">
                                <button type="submit" name="back_to_step2" class="btn edit-btn">Edit Payment Information</button>
                                <button type="submit" name="back_to_step1" class="btn edit-btn">Edit Service Requirements</button>
                            </section>
                        </form>
                    </section>

                    <!-- Order Summary Sidebar Right -->
                    <aside class="checkout-sidebar">
                        <p class="order-count">
                            You will place <?php echo count($checkout_services); ?> order<?php echo count($checkout_services) > 1 ? 's' : ''; ?><br>
                            Each service creates a separate order
                        </p>

                        <?php foreach ($checkout_services as $item): ?>
                            <section class="summary-card">
                                <p class="service-title"><?php echo $item['title']; ?></p>
                                <p class="freelancer"><a href="freelancer_profile.php?id=<?php echo $item['freelancer_id']; ?>"><?php echo $item['freelancer_name']; ?></a></p>
                                <p>Price: $<?php echo number_format($item['price'], 2); ?></p>
                                <p>Service Fee: $<?php echo number_format($item['price'] * 0.05, 2); ?></p>
                                <p>Total: $<?php echo number_format($item['price'] * 1.05, 2); ?></p>
                                <p class="checkmark">✓</p>
                            </section>
                        <?php endforeach; ?>

                        <hr>
                        <section class="summary-totals">
                            <p>Subtotal: $<?php echo number_format($subtotal, 2); ?></p>
                            <p>Service Fee (5%): $<?php echo number_format($service_fee, 2); ?></p>
                            <p class="grand-total">Grand Total: $<?php echo number_format($grand_total, 2); ?></p>
                        </section>

                        <form method="POST" action="process_order.php">
                            <button type="submit" name="place_order" class="btn place-order-btn">Place Order</button>
                        </form>
                    </aside>
                </section>
            </fieldset>
        <?php endif; ?>
        </article>




    </main>

    <?php include "footer.php"; ?>


</body>

</html>