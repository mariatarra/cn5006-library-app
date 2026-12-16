<?php
require "includes/auth.php";
require "includes/menu.php";
require "includes/db.php";
require "includes/Loan.php";
requireRole(ROLE_MEMBER);

$conn = getConnection();
$loanModel = new Loan($conn);
$activeLoans = $loanModel->getActiveByUser($_SESSION["user_id"]);
$history = $loanModel->getHistoryByUser($_SESSION["user_id"]);
mysqli_close($conn);

$today = strtotime("today");

/**
 * Formats a database date as day/month/year.
 *
 * @param string $date A date such as 2026-12-15
 * @return string The date as 15/12/2026
 */
function showDate($date)
{
    return date("d/m/Y", strtotime($date));
}

$pageTitle = "My Loans";
require "includes/header.php";
renderMenu();
?>
<h1>My Loans</h1>

<h2>Current loans</h2>
<?php if (empty($activeLoans)): ?>
    <p>You have no books on loan right now.</p>
<?php else: ?>
    <div class="row g-3 mb-4">
        <?php foreach ($activeLoans as $loan): ?>
            <?php $overdue = strtotime($loan['due_date']) < $today; ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h3 class="h5 card-title"><?php echo htmlspecialchars($loan['title']); ?></h3>
                        <p class="card-text mb-1"><?php echo htmlspecialchars($loan['author']); ?></p>
                        <p class="card-text mb-1">Borrowed on <?php echo showDate($loan['loan_date']); ?></p>
                        <p class="card-text mb-2">Return by <strong><?php echo showDate($loan['due_date']); ?></strong></p>
                        <?php if ($overdue): ?>
                            <span class="status-badge status-overdue">Overdue</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<h2>Loan history</h2>
<?php if (empty($history)): ?>
    <p>Your returned books will appear here.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Borrowed</th>
                    <th>Due</th>
                    <th>Returned</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($history as $loan): ?>
                    <tr>
                        <td>
                            <?php echo htmlspecialchars($loan['title']); ?><br>
                            <small><?php echo htmlspecialchars($loan['author']); ?></small>
                        </td>
                        <td><?php echo showDate($loan['loan_date']); ?></td>
                        <td><?php echo showDate($loan['due_date']); ?></td>
                        <td><?php echo showDate($loan['returned_date']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
<?php require "includes/footer.php"; ?>
