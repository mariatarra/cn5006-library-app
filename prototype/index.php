<?php
// Public home page of the library.
$pageTitle = "Home";
$extraHead = '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">';
require "includes/header.php";
?>
<header class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <h1 class="mb-0">Municipal Library</h1>
    <div class="d-flex gap-2 mt-2 mt-md-0">
        <a class="btn btn-outline-primary" href="login.php">Login</a>
        <a class="btn btn-primary" href="register.php">Register</a>
    </div>
</header>

<div class="row g-4">
    <section class="col-md-6">
        <h2>About the library</h2>
        <p>The Municipal Library has been part of the city for many years. Our shelves hold novels, children's books, school textbooks, history, science and books about our own area. We also keep a quiet reading room that is open to everyone. Members can borrow books to take home, reserve a title that is already out, and ask our librarians for help finding what they need.</p>
        <img class="img-fluid" src="pictures/library1.jpg" alt="Inside the library">
    </section>

    <section class="col-md-6">
        <h2>Visit us</h2>
        <p>Address: 12 Eleftherias Square, Athens</p>
        <p>Opening hours: Monday to Friday from 9:00 to 20:00, Saturday from 10:00 to 14:00. We are closed on Sundays and public holidays.</p>
        <p>To join, click Register, choose your role and enter the registration code you were given by the library. After that you can log in and use your account.</p>
        <img class="img-fluid" src="pictures/library2.jpg" alt="Library bookshelves">
    </section>

    <section class="col-12">
        <h2>Where to find us</h2>
        <div id="map"></div>
    </section>
</div>
<?php
$extraScripts = '<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><script src="js/map.js"></script>';
require "includes/footer.php";
?>
