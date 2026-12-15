<?php
/**
 * Shows the navigation menu that matches the role of the logged-in user.
 * On phones it is a bottom navigation bar, on larger screens a top bar.
 * Needs includes/auth.php to be loaded first.
 *
 * @return void
 */
function renderMenu()
{
    if ($_SESSION['role_id'] == ROLE_LIBRARIAN) {
        $items = [
            ['dashboard.php', 'bi-house', 'Home'],
            ['librarian_books.php', 'bi-book', 'Books'],
            ['librarian_reservations.php', 'bi-bookmark', 'Reservations'],
            ['librarian_loans.php', 'bi-arrow-left-right', 'Loans'],
            ['logout.php', 'bi-box-arrow-right', 'Logout']
        ];
    } else {
        $items = [
            ['dashboard.php', 'bi-house', 'Home'],
            ['member_books.php', 'bi-book', 'Catalogue'],
            ['member_reservations.php', 'bi-bookmark', 'Reservations'],
            ['member_loans.php', 'bi-arrow-left-right', 'Loans'],
            ['logout.php', 'bi-box-arrow-right', 'Logout']
        ];
    }

    $current = basename($_SERVER['PHP_SELF']);

    echo '<nav class="app-nav" aria-label="Main menu">';

    foreach ($items as $item) {
        $isActive = ($item[0] === $current);
        $attributes = $isActive ? ' class="active" aria-current="page"' : '';

        echo '<a href="' . $item[0] . '"' . $attributes . '>';
        echo '<i class="bi ' . $item[1] . '"></i><span>' . $item[2] . '</span>';
        echo '</a>';
    }

    echo '</nav>';
}