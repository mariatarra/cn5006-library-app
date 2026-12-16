<?php
require "includes/auth.php";
require "includes/menu.php";
require "includes/db.php";
require "includes/Loan.php";
requireRole(ROLE_LIBRARIAN);

$conn = getConnection();
$loanModel = new Loan($conn);

// The librarian pressed Register return
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["return_loan_id"])) {
    $loanId = (int)$_POST["return_loan_id"];
    $error = "No loan was selected.";

    if ($loanId > 0) {
        $error = $loanModel->registerReturn($loanId);
    }

    if ($error === "") {
        $_SESSION["flash"] = ["success", "Return registered. The book is available again."];
    } else {
        $_SESSION["flash"] = ["error", $error];
    }

    mysqli_close($conn);
    header("Location: librarian_loans.php");
    exit;
}

$loans = $loanModel->getAllActive();
mysqli_close($conn);

// A message saved before the redirect, shown once
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

$today = strtotime("today");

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

$pageTitle = "All Loans";
require "includes/header.php";
renderMenu();
?>
<h1>All Loans</h1>

<?php if ($flash !== null): ?>
    <div class="app-message app-message-<?php echo $flash[0]; ?>" role="alert">
        <?php echo htmlspecialchars($flash[1]); ?>
    </div>
<?php endif; ?>

<?php if (empty($loans)): ?>
    <p>No books are on loan right now.</p>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($loans as $loan): ?>
            <?php $overdue = strtotime($loan['due_date']) < $today; ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5 card-title"><?php echo htmlspecialchars($loan['title']); ?></h2>
                        <p class="card-text mb-1"><?php echo htmlspecialchars($loan['author']); ?></p>
                        <p class="card-text mb-1">Borrowed by <?php echo htmlspecialchars($loan['username']); ?></p>
                        <p class="card-text mb-1">Borrowed on <?php echo showDate($loan['loan_date']); ?></p>
                        <p class="card-text mb-3">
                            Return by <?php echo showDate($loan['due_date']); ?>
                            <?php if ($overdue): ?>
                                <span class="status-badge status-overdue ms-2">Overdue</span>
                            <?php endif; ?>
                        </p>
                        <form method="post" action="librarian_loans.php" class="mt-auto">
                            <input type="hidden" name="return_loan_id" value="<?php echo (int)$loan['loan_id']; ?>">
                            <button type="submit" class="btn btn-primary btn-sm">Register return</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require "includes/footer.php"; ?>
