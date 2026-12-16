// Refreshes the catalogue every 10 seconds, so the status of each book
// (Available / Not available) is always up to date without reloading the page.

var REFRESH_SECONDS = 10;
var bookList = document.getElementById("bookList");

/**
 * Builds the card of one book, with the same markup as the page made by PHP.
 * textContent is used so a title can never add HTML to the page.
 */
function buildCard(book) {
    var col = document.createElement("div");
    col.className = "col-12 col-md-6 col-lg-4";

    var card = document.createElement("div");
    card.className = "card h-100";

    var body = document.createElement("div");
    body.className = "card-body d-flex flex-column";

    var title = document.createElement("h2");
    title.className = "h5 card-title";
    title.textContent = book.title;

    var author = document.createElement("p");
    author.className = "card-text mb-3";
    author.textContent = book.author;

    var row = document.createElement("div");
    row.className = "mt-auto d-flex justify-content-between align-items-center";

    var badge = document.createElement("span");
    badge.className = "status-badge";

    if (book.status === "available") {
        badge.className += " status-available";
        badge.textContent = "Available";
        row.appendChild(badge);

        var form = document.createElement("form");
        form.method = "post";
        form.action = "member_books.php";

        var hidden = document.createElement("input");
        hidden.type = "hidden";
        hidden.name = "reserve_book_id";
        hidden.value = book.book_id;

        var button = document.createElement("button");
        button.type = "submit";
        button.className = "btn btn-primary btn-sm";
        button.textContent = "Reserve";

        form.appendChild(hidden);
        form.appendChild(button);
        row.appendChild(form);
    } else {
        badge.className += " status-unavailable";
        badge.textContent = "Not available";
        row.appendChild(badge);
    }

    body.appendChild(title);
    body.appendChild(author);
    body.appendChild(row);
    card.appendChild(body);
    col.appendChild(card);

    return col;
}

/** Asks the server for the catalogue and redraws the cards. */
function refreshCatalogue() {
    fetch("api_books.php")
        .then(function (response) {
            if (!response.ok) {
                throw new Error("Could not load the catalogue");
            }
            return response.json();
        })
        .then(function (books) {
            bookList.innerHTML = "";

            if (books.length === 0) {
                var empty = document.createElement("p");
                empty.textContent = "There are no books in the catalogue yet.";
                bookList.appendChild(empty);
                return;
            }

            books.forEach(function (book) {
                bookList.appendChild(buildCard(book));
            });
        })
        .catch(function () {
            // If the refresh fails (for example the server is off), keep the page as it is
        });
}

if (bookList) {
    setInterval(refreshCatalogue, REFRESH_SECONDS * 1000);
}
