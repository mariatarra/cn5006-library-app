// Checks the add/edit book form in the browser before it is sent.
// The server checks the same rules again in librarian_books.php.
var form = document.getElementById("bookForm");
var errorBox = document.getElementById("bookFormError");

if (form) {
    form.addEventListener("submit", function (event) {
        var title = document.getElementById("title").value.trim();
        var author = document.getElementById("author").value.trim();

        if (title === "" || author === "") {
            event.preventDefault();
            errorBox.textContent = "Please fill in the title and the author.";
            errorBox.hidden = false;
        }
    });
}

// Ask before deleting a book
var deleteForms = document.querySelectorAll(".delete-form");
for (var i = 0; i < deleteForms.length; i++) {
    deleteForms[i].addEventListener("submit", function (event) {
        if (!confirm("Delete this book?")) {
            event.preventDefault();
        }
    });
}
