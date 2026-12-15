<?php
require "includes/auth.php";
require "includes/menu.php";
requireRole(ROLE_MEMBER);

$pageTitle = "My Reservations";
require "includes/header.php";
renderMenu();
?>
<h1>My Reservations</h1>
<p>This page is being built.</p>
<?php require "includes/footer.php"; ?>
