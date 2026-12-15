<?php
require "includes/db.php";
require "includes/User.php";
/**
 * Checks the registration data on the server.
 *
 * @param string $username The username
 * @param string $email    The email address
 * @param string $password The password
 * @param string $role     The chosen role id ("1" = Member, "2" = Librarian)
 * @param string $code     The special registration code
 * @return array List of error messages (empty if everything is valid)
 */
function validateRegistration($username, $email, $password, $role, $code)
{
    $errors = [];
    $codes = ["1" => "MEMB2026", "2" => "LIBR2026"];

    if ($username === "") {
        $errors[] = "Username is required.";
    }

    if ($email === "") {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email is not valid.";
    }

    if ($password === "") {
        $errors[] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    }

    if ($role !== "1" && $role !== "2") {
        $errors[] = "Please select a role.";
    }

    if ($code === "") {
        $errors[] = "Registration code is required.";
    } elseif (isset($codes[$role]) && $code !== $codes[$role]) {
        $errors[] = "Invalid registration code.";
    }

    return $errors;
}

$errors = [];
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $role = $_POST["role"] ?? "";
    $code = trim($_POST["code"] ?? "");

    $errors = validateRegistration($username, $email, $password, $role, $code);

                  if (empty($errors)) {
           $conn = getConnection();
           $user = new User($conn);

           if ($user->exists($username, $email)) {
               $errors[] = "Username or email is already registered.";
           } elseif (!$user->create($username, $email, $password, (int)$role)) {
               $errors[] = "Registration failed. Please try again.";
           } else {
               $message = "Registration successful. You can now log in.";
           }

           mysqli_close($conn);
       }
}
?>
<?php
$pageTitle = "Register";
require "includes/header.php";
?>
<h1>Register</h1>

<div id="errorMessages"><?php echo implode("<br>", $errors); ?></div>
<p><?php echo htmlspecialchars($message); ?></p>

<form id="registerForm" method="post" action="register.php" novalidate>
    <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" class="form-control" id="username" name="username">
    </div>

    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input type="email" class="form-control" id="email" name="email">
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password">
    </div>

    <div class="mb-3">
        <label for="role" class="form-label">Role</label>
        <select class="form-select" id="role" name="role">
            <option value="">-- Select role --</option>
            <option value="1">Member</option>
            <option value="2">Librarian</option>
        </select>
    </div>

    <div class="mb-3">
        <label for="code" class="form-label">Registration code</label>
        <input type="text" class="form-control" id="code" name="code">
    </div>

    <button type="submit" class="btn btn-primary">Register</button>
</form>

<p class="mt-3">Already have an account? <a href="login.php">Login</a></p>
<?php
$extraScripts = '<script src="js/register.js"></script>';
require "includes/footer.php";
?>
