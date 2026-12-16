<?php
require "includes/auth.php";
require "includes/menu.php";
require "includes/db.php";
require "includes/Book.php";
require "includes/Reservation.php";
requireRole(ROLE_MEMBER);

$conn = getConnection();

// A member pressed the Reserve button
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["reserve_book_id"])) {
    $bookId = (int)$_POST["reserve_book_id"];
    $error = "No book was selected.";

    if ($bookId > 0) {
        $reservation = new Reservation($conn);
        $error = $reservation->reserve($_SESSION["user_id"], $bookId);
    }

    if ($error === "") {
        $_SESSION["flash"] = ["success", "Book reserved. You can see it in My Reservations."];
    } else {
        $_SESSION["flash"] = ["error", $error];
    }

    mysqli_close($conn);
    header("Location: member_books.php");
    exit;
}

$bookModel = new Book($conn);
$books = $bookModel->getAll();
mysqli_close($conn);

// A message saved before the redirect, shown once
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

$pageTitle = "Catalogue";
$extraScripts = '<script src="js/catalogue_refresh.js"></script>';
require "includes/header.php";
renderMenu();
?>
<h1>Catalogue</h1>

<?php if ($flash !== null): ?>
    <div class="app-message app-message-<?php echo $flash[0]; ?>" role="alert">
        <?php echo htmlspecialchars($flash[1]); ?>
    </div>
<?php endif; ?>

<p class="small">This list updates by itself every 10 seconds.</p>

<div class="row g-3" id="bookList">
    <?php if (empty($books)): ?>
        <p>There are no books in the catalogue yet.</p>
    <?php else: ?>
        <?php foreach ($books as $book): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5 card-title"><?php echo htmlspecialchars($book['title']); ?></h2>
                        <p class="card-text mb-3"><?php echo htmlspecialchars($book['author']); ?></p>
                        <div class="mt-auto d-flex justify-content-between align-items-center">
                            <?php if ($book['status'] === 'available'): ?>
                                <span class="status-badge status-available">Available</span>
                                <form method="post" action="member_books.php">
                                    <input type="hidden" name="reserve_book_id" value="<?php echo (int)$book['book_id']; ?>">
                                    <button type="submit" class="btn btn-primary btn-sm">Reserve</button>
                                </form>
                            <?php else: ?>
                                <span class="status-badge status-unavailable">Not available</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php require "includes/footer.php"; ?>
