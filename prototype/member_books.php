<?php
require "includes/auth.php";
require "includes/menu.php";
requireRole(ROLE_MEMBER);

$pageTitle = "Catalogue";
require "includes/header.php";
renderMenu();
?>
<h1>Catalogue</h1>
<p>This page is being built.</p>
<?php require "includes/footer.php"; ?>
