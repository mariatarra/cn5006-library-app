<?php
/**
 * Handles the reservations table: making a reservation.
 */
class Reservation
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
     * Reserves a book for a member.
     * Both changes (the book becomes reserved and the reservation is saved)
     * happen in one transaction, so either both are saved or none is.
     * The book is changed only if it is still available, so two members
     * can never reserve the same copy.
     *
     * @param int $userId The member's user_id
     * @param int $bookId The book_id of the copy to reserve
     * @return string Empty if the reservation was made, otherwise an error message
     */
    public function reserve($userId, $bookId)
    {
        mysqli_begin_transaction($this->conn);

        try {
            $stmt = mysqli_prepare($this->conn, "UPDATE books SET status = 'reserved' WHERE book_id = ? AND status = 'available'");
            mysqli_stmt_bind_param($stmt, "i", $bookId);
            mysqli_stmt_execute($stmt);
            $changed = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($changed !== 1) {
                mysqli_rollback($this->conn);
                return "Sorry, this book is no longer available.";
            }

            $stmt = mysqli_prepare($this->conn, "INSERT INTO reservations (user_id, book_id) VALUES (?, ?)");
            mysqli_stmt_bind_param($stmt, "ii", $userId, $bookId);
            $saved = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if (!$saved) {
                mysqli_rollback($this->conn);
                return "Reservation failed. Please try again.";
            }

            mysqli_commit($this->conn);
            return "";
        } catch (Throwable $e) {
            mysqli_rollback($this->conn);
            return "Reservation failed. Please try again.";
        }
    }
}
