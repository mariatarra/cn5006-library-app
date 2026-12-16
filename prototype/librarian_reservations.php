<?php
require "includes/auth.php";
require "includes/menu.php";
require "includes/db.php";
require "includes/Reservation.php";
require "includes/Loan.php";
requireRole(ROLE_LIBRARIAN);

$conn = getConnection();

// The librarian pressed Register loan
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["lend_reservation_id"])) {
    $reservationId = (int)$_POST["lend_reservation_id"];
    $error = "No reservation was selected.";

    if ($reservationId > 0) {
        $loan = new Loan($conn);
        $error = $loan->createFromReservation($reservationId);
    }

    if ($error === "") {
        $_SESSION["flash"] = ["success", "Loan registered. The member can see it in My Loans."];
    } else {
        $_SESSION["flash"] = ["error", $error];
    }

    mysqli_close($conn);
    header("Location: librarian_reservations.php");
    exit;
}

$reservationModel = new Reservation($conn);
$reservations = $reservationModel->getAllActive();
mysqli_close($conn);

// A message saved before the redirect, shown once
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

/**
 * Shows a database date (2026-12-16) as day/month/year (16/12/2026).
 *
 * @param string $date The date from the database
 * @return string The date for the page
 */
function showDate($date)
{
    return date("d/m/Y", strtotime($date));
}

$pageTitle = "All Reservations";
require "includes/header.php";
renderMenu();
?>
<h1>All Reservations</h1>

<?php if ($flash !== null): ?>
    <div class="app-message app-message-<?php echo $flash[0]; ?>" role="alert">
        <?php echo htmlspecialchars($flash[1]); ?>
    </div>
<?php endif; ?>

<?php if (empty($reservations)): ?>
    <p>There are no active reservations right now.</p>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($reservations as $item): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5 card-title"><?php echo htmlspecialchars($item['title']); ?></h2>
                        <p class="card-text mb-1"><?php echo htmlspecialchars($item['author']); ?></p>
                        <p class="card-text mb-1">Reserved by <?php echo htmlspecialchars($item['username']); ?></p>
                        <p class="card-text mb-3">Reserved on <?php echo showDate($item['reservation_date']); ?></p>
                        <form method="post" action="librarian_reservations.php" class="mt-auto">
                            <input type="hidden" name="lend_reservation_id" value="<?php echo (int)$item['reservation_id']; ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Register loan</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require "includes/footer.php"; ?>
