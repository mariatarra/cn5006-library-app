<?php
/**
 * Handles the reservations table: reserving, listing and cancelling.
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

    /**
     * Returns the active reservations of one member, newest first.
     *
     * @param int $userId The member's user_id
     * @return array List of reservations (reservation_id, reservation_date, title, author)
     */
    public function getActiveByUser($userId)
    {
        $list = [];

        $stmt = mysqli_prepare($this->conn, "SELECT r.reservation_id, r.reservation_date, b.title, b.author FROM reservations r JOIN books b ON b.book_id = r.book_id WHERE r.user_id = ? AND r.status = 'active' ORDER BY r.reservation_date DESC");
        mysqli_stmt_bind_param($stmt, "i", $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $reservationId, $date, $title, $author);

        while (mysqli_stmt_fetch($stmt)) {
            $list[] = [
                "reservation_id" => $reservationId,
                "reservation_date" => $date,
                "title" => $title,
                "author" => $author
            ];
        }

        mysqli_stmt_close($stmt);

        return $list;
    }

    /**
     * Cancels a reservation that belongs to the given member.
     * The reservation becomes cancelled and the book becomes available again,
     * in one transaction. A member can cancel only their own active reservation.
     *
     * @param int $userId        The member's user_id
     * @param int $reservationId The reservation to cancel
     * @return string Empty if it was cancelled, otherwise an error message
     */
    public function cancel($userId, $reservationId)
    {
        mysqli_begin_transaction($this->conn);

        try {
            $stmt = mysqli_prepare($this->conn, "SELECT book_id FROM reservations WHERE reservation_id = ? AND user_id = ? AND status = 'active' FOR UPDATE");
            mysqli_stmt_bind_param($stmt, "ii", $reservationId, $userId);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $bookId);
            $found = mysqli_stmt_fetch($stmt);
            mysqli_stmt_close($stmt);

            if (!$found) {
                mysqli_rollback($this->conn);
                return "This reservation cannot be cancelled.";
            }

            $stmt = mysqli_prepare($this->conn, "UPDATE reservations SET status = 'cancelled' WHERE reservation_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $reservationId);
            $first = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $stmt = mysqli_prepare($this->conn, "UPDATE books SET status = 'available' WHERE book_id = ?");
            mysqli_stmt_bind_param($stmt, "i", $bookId);
            $second = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if (!$first || !$second) {
                mysqli_rollback($this->conn);
                return "Cancelling failed. Please try again.";
            }

            mysqli_commit($this->conn);
            return "";
        } catch (Throwable $e) {
            mysqli_rollback($this->conn);
            return "Cancelling failed. Please try again.";
        }
    }

    /**
     * Returns all active reservations of all members, the oldest first.
     * Used by the librarian.
     *
     * @return array List of reservations (reservation_id, reservation_date, username, title, author)
     */
    public function getAllActive()
    {
        $list = [];
        $result = mysqli_query($this->conn, "SELECT r.reservation_id, r.reservation_date, u.username, b.title, b.author FROM reservations r JOIN users u ON u.user_id = r.user_id JOIN books b ON b.book_id = r.book_id WHERE r.status = 'active' ORDER BY r.reservation_date ASC");

        while ($row = mysqli_fetch_assoc($result)) {
            $list[] = $row;
        }

        mysqli_free_result($result);

        return $list;
    }
}
