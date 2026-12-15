<?php
/**
 * Handles the books table: reading the catalogue.
 */
class Book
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
     * Returns every book in the catalogue, ordered by title.
     * Each book is one copy, and its status shows if it can be reserved.
     *
     * @return array List of books (book_id, title, author, status)
     */
    public function getAll()
    {
        $books = [];
        $result = mysqli_query($this->conn, "SELECT book_id, title, author, status FROM books ORDER BY title");

        while ($row = mysqli_fetch_assoc($result)) {
            $books[] = $row;
        }

        mysqli_free_result($result);

        return $books;
    }
}
