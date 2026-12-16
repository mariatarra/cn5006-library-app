<?php
/**
 * Handles the loans table: reading the loans of a member.
 */
class Loan
{
    /** @var mysqli The database connection */
    private $conn;

    /**
     * Creates the object with an open database connection.
     *
     * @param mysqli $conn The database connection
     */
    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    /**
     * Returns the loans of one member that are still active, the earliest return date first.
     *
     * @param int $userId The member's user_id
     * @return array List of loans (loan_id, title, author, loan_date, due_date)
     */
    public function getActiveByUser($userId)
    {
        $list = [];

        $stmt = mysqli_prepare($this->conn, "SELECT l.loan_id, b.title, b.author, l.loan_date, l.due_date FROM loans l JOIN books b ON b.book_id = l.book_id WHERE l.user_id = ? AND l.status = 'active' ORDER BY l.due_date ASC");
        mysqli_stmt_bind_param($stmt, "i", $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $loanId, $title, $author, $loanDate, $dueDate);

        while (mysqli_stmt_fetch($stmt)) {
            $list[] = [
                "loan_id" => $loanId,
                "title" => $title,
                "author" => $author,
                "loan_date" => $loanDate,
                "due_date" => $dueDate
            ];
        }

        mysqli_stmt_close($stmt);

        return $list;
    }

    /**
     * Returns the loan history of one member: the loans that were returned, the latest first.
     *
     * @param int $userId The member's user_id
     * @return array List of loans (loan_id, title, author, loan_date, due_date, returned_date)
     */
    public function getHistoryByUser($userId)
    {
        $list = [];

        $stmt = mysqli_prepare($this->conn, "SELECT l.loan_id, b.title, b.author, l.loan_date, l.due_date, l.returned_date FROM loans l JOIN books b ON b.book_id = l.book_id WHERE l.user_id = ? AND l.status = 'returned' ORDER BY l.returned_date DESC");
        mysqli_stmt_bind_param($stmt, "i", $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $loanId, $title, $author, $loanDate, $dueDate, $returnedDate);

        while (mysqli_stmt_fetch($stmt)) {
            $list[] = [
                "loan_id" => $loanId,
                "title" => $title,
                "author" => $author,
                "loan_date" => $loanDate,
                "due_date" => $dueDate,
                "returned_date" => $returnedDate
            ];
        }

        mysqli_stmt_close($stmt);

        return $list;
    }
}
