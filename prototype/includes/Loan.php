<?php
/**
 * Handles the loans table: reading loans, registering a loan and registering a return.
 */
class Loan
{
    /** Number of days a book can be kept */
    const LOAN_DAYS = 14;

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

    /**
     * Turns an active reservation into a loan.
     * Three changes happen in one transaction, so either all are saved or none is:
     * the loan is created (today, return date 14 days later), the reservation becomes
     * completed and the book becomes borrowed.
     *
     * @param int $reservationId The reservation to turn into a loan
     * @return string Empty if the loan was registered, otherwise an error message
     */
    public function createFromReservation($reservationId)
    {
        mysqli_begin_transaction($this->conn);

        try {
            $stmt = mysqli_prepare($this->conn, "SELECT user_id, book_id FROM reservations WHERE reservation_id = ? AND status = 'active' FOR UPDATE");
            mysqli_stmt_bind_param($stmt, "i", $reservationId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $userId, $bookId);
            $found = mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);

            if (!$found) {
                mysqli_rollback($this->conn);
                return "This reservation is no longer active.";
            }

            $days = self::LOAN_DAYS;
            $stmt = mysqli_prepare($this->conn, "INSERT INTO loans (user_id, book_id, loan_date, due_date, status) VALUES (?, ?, CURDATE(), DATE_ADD(CURDATE(), INTERVAL ? DAY), 'active')");
            mysqli_stmt_bind_param($stmt, "iii", $userId, $bookId, $days);
            $first = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($this->conn, "UPDATE reservations SET status = 'completed' WHERE reservation_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $reservationId);
            $second = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($this->conn, "UPDATE books SET status = 'borrowed' WHERE book_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $bookId);
            $third = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if (!$first || !$second || !$third) {
                mysqli_rollback($this->conn);
                return "The loan could not be registered. Please try again.";
            }

            mysqli_commit($this->conn);
            return "";
        } catch (Throwable $e) {
            mysqli_rollback($this->conn);
            return "The loan could not be registered. Please try again.";
        }
    }

    /**
     * Returns all loans that are still active, for all members, the earliest return date first.
     * Used by the librarian.
     *
     * @return array List of loans (loan_id, username, title, author, loan_date, due_date)
     */
    public function getAllActive()
    {
        $list = [];
        $result = mysqli_query($this->conn, "SELECT l.loan_id, u.username, b.title, b.author, l.loan_date, l.due_date FROM loans l JOIN users u ON u.user_id = l.user_id JOIN books b ON b.book_id = l.book_id WHERE l.status = 'active' ORDER BY l.due_date ASC");

        while ($row = mysqli_fetch_assoc($result)) {
            $list[] = $row;
        }

        mysqli_free_result($result);

        return $list;
    }

    /**
     * Registers the return of a book.
     * Two changes happen in one transaction: the loan becomes returned
     * with today's date, and the book becomes available again.
     *
     * @param int $loanId The loan to close
     * @return string Empty if the return was registered, otherwise an error message
     */
    public function registerReturn($loanId)
    {
        mysqli_begin_transaction($this->conn);

        try {
            $stmt = mysqli_prepare($this->conn, "SELECT book_id FROM loans WHERE loan_id = ? AND status = 'active' FOR UPDATE");
            mysqli_stmt_bind_param($stmt, "i", $loanId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $bookId);
            $found = mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);

            if (!$found) {
                mysqli_rollback($this->conn);
                return "This loan is already closed.";
            }

            $stmt = mysqli_prepare($this->conn, "UPDATE loans SET status = 'returned', returned_date = CURDATE() WHERE loan_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $loanId);
            $first = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($this->conn, "UPDATE books SET status = 'available' WHERE book_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $bookId);
            $second = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if (!$first || !$second) {
                mysqli_rollback($this->conn);
                return "The return could not be registered. Please try again.";
            }

            mysqli_commit($this->conn);
            return "";
        } catch (Throwable $e) {
            mysqli_rollback($this->conn);
            return "The return could not be registered. Please try again.";
        }
    }
}
