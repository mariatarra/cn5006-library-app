<?php
require "includes/auth.php";
require "includes/menu.php";
require "includes/db.php";
require "includes/Book.php";
requireRole(ROLE_LIBRARIAN);

$conn = getConnection();
$bookModel = new Book($conn);

/**
 * Checks the title and author sent from the form.
 *
 * @param string $title The title
 * @param string $author The author
 * @return string Empty text if valid, otherwise the error message
 */
function checkBookFields($title, $author)
{
    if ($title === "" || $author === "") {
        return "Please fill in the title and the author.";
    }
    if (strlen($title) > 100 || strlen($author) > 100) {
        return "The title and the author must be 100 characters or less.";
    }
    return "";
}

// A form was sent: add, edit or delete
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $title = trim($_POST["title"] ?? "");
    $author = trim($_POST["author"] ?? "");
    $bookId = (int)($_POST["book_id"] ?? 0);
    $redirect = "librarian_books.php";

    if ($action === "add") {
        $error = checkBookFields($title, $author);
        if ($error === "" && !$bookModel->create($title, $author)) {
            $error = "The book could not be added.";
        }
        $_SESSION["flash"] = $error === "" ? ["success", "Book added."] : ["error", $error];
    } elseif ($action === "edit" && $bookId > 0) {
        $error = checkBookFields($title, $author);
        if ($error === "" && !$bookModel->update($bookId, $title, $author)) {
            $error = "The book could not be saved.";
        }
        if ($error === "") {
            $_SESSION["flash"] = ["success", "Book saved."];
        } else {
            $_SESSION["flash"] = ["error", $error];
            $redirect = "librarian_books.php?edit=" . $bookId;
        }
    } elseif ($action === "delete" && $bookId > 0) {
        $error = $bookModel->delete($bookId);
        $_SESSION["flash"] = $error === "" ? ["success", "Book deleted."] : ["error", $error];
    } else {
        $_SESSION["flash"] = ["error", "Nothing was done."];
    }

    mysqli_close($conn);
    header("Location: " . $redirect);
    exit;
}

// Edit mode: the book to change is in the address (?edit=3)
$editBook = null;
if (isset($_GET["edit"])) {
    $editBook = $bookModel->getById((int)$_GET["edit"]);
}

$books = $bookModel->getAll();
mysqli_close($conn);

// A message saved before the redirect, shown once
$flash = $_SESSION["flash"] ?? null;
unset($_SESSION["flash"]);

$pageTitle = "Manage Books";
$extraScripts = '<script src="js/book_form.js"></script>';
require "includes/header.php";
renderMenu();
?>
<h1>Manage Books</h1>

<?php if ($flash !== null): ?>
    <div class="app-message app-message-<?php echo $flash[0]; ?>" role="alert">
        <?php echo htmlspecialchars($flash[1]); ?>
    </div>
<?php endif; ?>

<div class="card mb-4">
    <div class="card-body">
        <h2 class="h5 card-title"><?php echo $editBook ? "Edit book" : "Add a book"; ?></h2>
        <div id="bookFormError" class="app-message app-message-error" role="alert" hidden></div>
        <form id="bookForm" method="post" action="librarian_books.php" novalidate>
            <input type="hidden" name="action" value="<?php echo $editBook ? "edit" : "add"; ?>">
            <?php if ($editBook): ?>
                <input type="hidden" name="book_id" value="<?php echo (int)$editBook['book_id']; ?>">
            <?php endif; ?>
            <div class="mb-3">
                <label for="title" class="form-label">Title</label>
                <input type="text" class="form-control" id="title" name="title" maxlength="100"
                       value="<?php echo $editBook ? htmlspecialchars($editBook['title']) : ""; ?>">
            </div>
            <div class="mb-3">
                <label for="author" class="form-label">Author</label>
                <input type="text" class="form-control" id="author" name="author" maxlength="100"
                       value="<?php echo $editBook ? htmlspecialchars($editBook['author']) : ""; ?>">
            </div>
            <button type="submit" class="btn btn-primary"><?php echo $editBook ? "Save changes" : "Add book"; ?></button>
            <?php if ($editBook): ?>
                <a href="librarian_books.php" class="btn btn-outline-secondary">Cancel</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<h2 class="h4">All books</h2>
<?php if (empty($books)): ?>
    <p>There are no books yet. Add the first one above.</p>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($books as $book): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h3 class="h5 card-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                        <p class="card-text mb-2"><?php echo htmlspecialchars($book['author']); ?></p>
                        <p class="mb-3">
                            <?php if ($book['status'] === 'available'): ?>
                                <span class="status-badge status-available">Available</span>
                            <?php else: ?>
                                <span class="status-badge status-unavailable"><?php echo ucfirst($book['status']); ?></span>
                            <?php endif; ?>
                        </p>
                        <div class="mt-auto d-flex gap-2">
                            <a href="librarian_books.php?edit=<?php echo (int)$book['book_id']; ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
                            <form method="post" action="librarian_books.php" class="delete-form">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="book_id" value="<?php echo (int)$book['book_id']; ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require "includes/footer.php"; ?>
