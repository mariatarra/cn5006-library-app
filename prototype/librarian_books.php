<?php
require "includes/auth.php";
require "includes/menu.php";
requireRole(ROLE_LIBRARIAN);

$pageTitle = "Manage Books";
require "includes/header.php";
renderMenu();
?>
<h1>Manage Books</h1>
<p>This page is being built.</p>
<?php require "includes/footer.php"; ?>
