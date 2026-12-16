<?php
// Sends the catalogue as JSON. The catalogue page asks for it every 10 seconds
// so a member sees changes made by other users without reloading the page.
require "includes/auth.php";
require "includes/db.php";
require "includes/Book.php";

header("Content-Type: application/json; charset=utf-8");

// Only a logged in user can read the catalogue
if (!isset($_SESSION["user_id"])) {
    http_response_code(401);
    echo json_encode(["error" => "Not logged in"]);
    exit;
}

$conn = getConnection();
$bookModel = new Book($conn);
$books = $bookModel->getAll();
mysqli_close($conn);

echo json_encode($books);
