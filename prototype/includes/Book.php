<?php
/**
 * Handles the books table: reading, adding, editing and deleting books.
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

    /**
     * Finds one book by its id.
     *
     * @param int $bookId The book id
     * @return array|null The book (book_id, title, author, status) or null if not found
     */
    public function getById($bookId)
    {
        $stmt = mysqli_prepare($this->conn, "SELECT book_id, title, author, status FROM books WHERE book_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $bookId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $book = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        return $book ?: null;
    }

    /**
     * Adds a new book. A new book starts as available.
     *
     * @param string $title The book title
     * @param string $author The author name
     * @return bool True if the book was added
     */
    public function create($title, $author)
    {
        $stmt = mysqli_prepare($this->conn, "INSERT INTO books (title, author) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ss", $title, $author);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return $ok;
    }

    /**
     * Changes the title and author of a book.
     *
     * @param int $bookId The book id
     * @param string $title The new title
     * @param string $author The new author
     * @return bool True if the query worked
     */
    public function update($bookId, $title, $author)
    {
        $stmt = mysqli_prepare($this->conn, "UPDATE books SET title = ?, author = ? WHERE book_id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $title, $author, $bookId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return $ok;
    }

    /**
     * Checks if a book has any reservation or loan (active or old).
     * A book with history must not be deleted.
     *
     * @param int $bookId The book id
     * @return bool True if the book has reservations or loans
     */
    public function hasHistory($bookId)
    {
        $sql = "SELECT (SELECT COUNT(*) FROM reservations WHERE book_id = ?)
                     + (SELECT COUNT(*) FROM loans WHERE book_id = ?) AS total";
        $stmt = mysqli_prepare($this->conn, $sql);
        mysqli_stmt_bind_param($stmt, "ii", $bookId, $bookId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        mysqli_stmt_close($stmt);

        return (int)$row["total"] > 0;
    }

    /**
     * Deletes a book, but only if it has no reservations or loans.
     *
     * @param int $bookId The book id
     * @return string Empty text if deleted, otherwise the error message
     */
    public function delete($bookId)
    {
        if ($this->hasHistory($bookId)) {
            return "This book has reservations or loans, so it cannot be deleted.";
        }

        $stmt = mysqli_prepare($this->conn, "DELETE FROM books WHERE book_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $bookId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        return $ok ? "" : "The book could not be deleted.";
    }
}
