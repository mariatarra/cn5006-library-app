<?php
require "includes/auth.php";
require "includes/menu.php";
require "includes/db.php";
require "includes/Book.php";
requireRole(ROLE_MEMBER);

$conn = getConnection();
$bookModel = new Book($conn);
$books = $bookModel->getAll();
mysqli_close($conn);

$pageTitle = "Catalogue";
require "includes/header.php";
renderMenu();
?>
<h1>Catalogue</h1>

<?php if (empty($books)): ?>
    <p>There are no books in the catalogue yet.</p>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($books as $book): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h2 class="h5 card-title"><?php echo htmlspecialchars($book['title']); ?></h2>
                        <p class="card-text mb-3"><?php echo htmlspecialchars($book['author']); ?></p>
                        <p class="mt-auto mb-0">
                            <?php if ($book['status'] === 'available'): ?>
                                <span class="badge text-bg-success">Available</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Not available</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require "includes/footer.php"; ?>
