<?php
require "includes/auth.php";
require "includes/menu.php";
require "includes/db.php";
require "includes/Reservation.php";
requireRole(ROLE_MEMBER);

$conn = getConnection();
$reservationModel = new Reservation($conn);

// A member pressed the Cancel button
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cancel_reservation_id"])) {
    $error = $reservationModel->cancel($_SESSION["user_id"], (int)$_POST["cancel_reservation_id"]);

    if ($error === "") {
        $_SESSION["flash"] = ["success", "Reservation cancelled. The book is available again."];
    } else {
        $_SESSION["flash"] = ["error", $error];
    }

    mysqli_close($conn);
    header("Location: member_reservations.php");
    exit;
}

$reservations = $reservationModel->getActiveByUser($_SESSION["user_id"]);
mysqli_close($conn);

// A message saved before the redirect, shown once
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

$pageTitle = "My Reservations";
require "includes/header.php";
renderMenu();
?>
<h1>My Reservations</h1>

<?php if ($flash !== null): ?>
    <div class="app-message app-message-<?php echo $flash[0]; ?>" role="alert">
        <?php echo htmlspecialchars($flash[1]); ?>
    </div>
<?php endif; ?>

<?php if (empty($reservations)): ?>
    <p>You have no active reservations. Find a book in the <a href="member_books.php">catalogue</a>.</p>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($reservations as $item): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5 card-title"><?php echo htmlspecialchars($item['title']); ?></h2>
                        <p class="card-text mb-1"><?php echo htmlspecialchars($item['author']); ?></p>
                        <p class="card-text mb-3">Reserved on <?php echo htmlspecialchars(date("d/m/Y", strtotime($item['reservation_date']))); ?></p>
                        <form method="post" action="member_reservations.php" class="mt-auto">
                            <input type="hidden" name="cancel_reservation_id" value="<?php echo (int)$item['reservation_id']; ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Cancel reservation</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require "includes/footer.php"; ?>
