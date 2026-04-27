<?php
session_start();
include "db.con.php";

$timeoutsession = 24 * 60 * 60;
$attemptnum    = 5;
$minuteclose    = 30;
$err            = [];

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    unset($_SESSION['logged_in']);
    unset($_SESSION['user_id']);
    unset($_SESSION['name']);
    unset($_SESSION['role']);
    unset($_SESSION['last_activity']);
    unset($_SESSION['profile_photo']);
}

//check to finish the session
if (isset($_SESSION['logged_in'], $_SESSION['last_activity'])) {
    if (time() - $_SESSION['last_activity'] > $timeoutsession) {
        session_unset();
        session_destroy();
        header("Location: login.php");
        exit;
    } else {
        $_SESSION['last_activity'] = time();
    }
}

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['first_attempt_time'] = time();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['email']) && $_POST['email'] !== '') {
        $email = trim($_POST['email']);
    } else {
        $email = '';
    }

    if (isset($_POST['password']) && $_POST['password'] !== '') {
        $password = $_POST['password'];
    } else {
        $password = '';
    }

    //check email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $err[] = "Invalid email or password";
    }

    //Remaining time to the first attempt time in the session
    $elaps = time() - $_SESSION['first_attempt_time'];
    if ($_SESSION['login_attempts'] >= $attemptnum && $elaps < $minuteclose * 60) {
        $remainingtime = ceil(($minuteclose * 60 - $elaps) / 60);
        $err[] = "Account temporarily locked. Please try again in $remainingtime minutes.";
    }

    //after check the error
    if (empty($err)) {

        $sql = "SELECT user_id, first_name, last_name, role, password, status FROM users WHERE email = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $_SESSION['login_attempts'] += 1;
            if ($_SESSION['login_attempts'] >= 3 && $_SESSION['login_attempts'] < $attemptnum) {
                $remainingtime = $attemptnum - $_SESSION['login_attempts'];
                $err[] = "Invalid email or password. Remaining attempts: $remainingtime";
            } else {
                $err[] = "Invalid email or password";
            }
        } elseif ($user['status'] !== 'Active') {
            $err[] = "Invalid email or password";
        } elseif (!password_verify($password, $user['password'])) {

            // if the password felse,add one to attempt number
            $_SESSION['login_attempts'] += 1;

            if ($_SESSION['login_attempts'] >= 3 && $_SESSION['login_attempts'] < $attemptnum) {
                $remainingtime = $attemptnum - $_SESSION['login_attempts'];
                $err[] = "Invalid email or password. Remaining attempts: $remainingtime";
            } else {
                $err[] = "Invalid email or password";
            }
        } else {

            // success login
            unset($_SESSION['login_attempts']);
            unset($_SESSION['first_attempt_time']);

            // create a session
            $_SESSION['logged_in']     = true;
            $_SESSION['user_id']       = $user['user_id'];
            $_SESSION['name']          = $user['first_name'] . ' ' . $user['last_name'];
            $_SESSION['role']          = $user['role'];
            $_SESSION['last_activity'] = time();

            //redirecte
            if ($user['role'] === 'Client') {
                header("Location: profile.php ");
            } else {
                header("Location: profile.php");
            }
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html>

<head>
    <title>Login</title>
    <link rel="stylesheet" href="../style/Style.css">
    <link rel="stylesheet" href="../style/header.css">
    <link rel="stylesheet" href="../style/class.css">
    <link rel="stylesheet" href="../style/Nav.css">
    <link rel="stylesheet" href="../style/footer.css">
</head>

<body>

    <?php include "header.php"; ?>
    <?php include "nav.php"; ?>

    <main>
        <article>
            <section>
                <form method="post" action="login.php">

                    <fieldset>
                        <legend>Login to Your Account</legend>

                        <!-- Email -->
                        <label for="email" class="requiredinput">Email</label>
                        <input type="email" name="email" id="email" placeholder="Email" required>
                        <br><br>

                        <!-- password -->
                        <label for="passo" class="requiredinput">Password</label>
                        <input type="password" name="password" id="passo" placeholder="Password" required>
                        <br><br>

                        <?php foreach ($err as $error): ?>
                            <small class="errorlogin"><?php echo $error ?></small>
                        <?php endforeach; ?>

                        <!-- Remember -->
                        <label>
                            <input type="checkbox" name="remember" disabled>
                            Remember Me (Sooooooooooooon)
                        </label>

                        <br><br>

                        <!--other requirement -->
                        <button type="submit" class="loginbutton">Login</button>

                        <br><br>
                        <p>
                            <a href="">Forgot password?</a>
                        </p>
                        <br>
                        <p>
                            Don't have an account?
                            <a href="Sign_up.php">Sign up</a>
                        </p>
                    </fieldset>

                </form>
            </section>
        </article>

    </main>

    <?php include "footer.php"; ?>

</body>

</html>