<?php
require "includes/auth.php";
require "includes/menu.php";
requireLogin();

$roleName = ($_SESSION['role_id'] == ROLE_LIBRARIAN) ? "Librarian" : "Member";
$pageTitle = "Dashboard";
require "includes/header.php";
?>
<?php renderMenu(); ?>

<h1>Dashboard</h1>
<p>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>.</p>
<p>Your role: <?php echo $roleName; ?></p>

<?php require "includes/footer.php"; ?>