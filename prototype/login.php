<?php
session_start();
require "includes/db.php";
require "includes/User.php";

/**
 * Checks the login data on the server.
 *
 * @param string $email    The email address
 * @param string $password The password
 * @return array List of error messages (empty if everything is valid)
 */
function validateLogin($email, $password)
{
    $errors = [];

    if ($email === "") {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email is not valid.";
    }

    if ($password === "") {
        $errors[] = "Password is required.";
    }

    return $errors;
}



$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $errors = validateLogin($email, $password);

    if (empty($errors)) {
        $conn = getConnection();
                $userModel = new User($conn);
        $user = $userModel->checkCredentials($email, $password);
        mysqli_close($conn);

        if ($user === null) {
            $errors[] = "Invalid email or password.";
        } else {
            // A new session id after login, so an old id can not be reused
            session_regenerate_id(true);
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["username"] = $user["username"];
            $_SESSION["role_id"] = $user["role_id"];
            header("Location: dashboard.php");
            exit;
        }
    }
}
?>
<?php
$pageTitle = "Login";
require "includes/header.php";
?>
<h1>Login</h1>

<div id="errorMessages">
    <?php if (!empty($errors)): ?>
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<form id="loginForm" method="post" action="login.php" novalidate>
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email">
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password">
    </div>

    <button type="submit" class="btn btn-primary">Login</button>
</form>

<p class="mt-3">Don't have an account? <a href="register.php">Register</a></p>
<?php
$extraScripts = '<script src="js/login.js"></script>';
require "includes/footer.php";
?>
