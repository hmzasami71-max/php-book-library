<?php
session_start();

//  Data Structure
$genres = ["Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology"];

// Initialize Session 
if (!isset($_SESSION['books'])) {
    $_SESSION['books'] = [
        ["id" => 1, "title" => "Enviroment", "author" => "Hamza Samy", "genre" => "Fiction", "year" => 1925, "pages" => 180],
        ["id" => 2, "title" => "Garden", "author" => "Hamza Mohammad", "genre" => "History", "year" => 2011, "pages" => 443],
        ["id" => 3, "title" => "Cloud", "author" => "Mohammad Ahmad", "genre" => "Technology", "year" => 2008, "pages" => 464],
    ];
}

$errors = [];
$submittedData = ['id' => '', 'title' => '', 'author' => '', 'genre' => '', 'year' => '', 'pages' => ''];
$editMode = false;

// Form Handling & Validation Logic

// Detect POST for Delete
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $deleteId = (int)$_POST['id'];
    $_SESSION['books'] = array_values(array_filter($_SESSION['books'], function($book) use ($deleteId) {
        return $book['id'] !== $deleteId;
    }));
    $_SESSION['success'] = "Book deleted successfully!";
    header("Location: index.php");
    exit;
}

// Detect Edit Mode via GET
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    foreach ($_SESSION['books'] as $book) {
        if ($book['id'] === $editId) {
            $submittedData = $book;
            $editMode = true;
            break;
        }
    }
}

// Detect POST for Add/Update
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_book'])) {
    // Sanitize Inputs
    foreach ($_POST as $key => $value) {
        if (array_key_exists($key, $submittedData)) {
            $submittedData[$key] = htmlspecialchars(trim($value));
        }
    }

    // Validation Rules
    if (empty($submittedData['title']) || strlen($submittedData['title']) < 3 || strlen($submittedData['title']) > 120) {
        $errors['title'] = "Title is required (3-120 characters).";
    }
    
    $authorParts = explode(' ', trim($submittedData['author']));
    if (empty($submittedData['author']) || count($authorParts) < 2) {
        $errors['author'] = "Author must include at least first and last name.";
    }

    if (!in_array($submittedData['genre'], $genres)) {
        $errors['genre'] = "Please select a valid genre from the list.";
    }

    $currentYear = (int)date("Y");
    if (!filter_var($submittedData['year'], FILTER_VALIDATE_INT) || $submittedData['year'] < 1000 || $submittedData['year'] > $currentYear) {
        $errors['year'] = "Enter a valid 4-digit year (1000-$currentYear).";
    }

    if (!filter_var($submittedData['pages'], FILTER_VALIDATE_INT) || $submittedData['pages'] <= 0) {
        $errors['pages'] = "Pages must be a positive integer.";
    }

    // On Success
    if (empty($errors)) {
        if ($editMode) {
            foreach ($_SESSION['books'] as &$book) {
                if ($book['id'] == $submittedData['id']) {
                    $book = [
                        'id' => (int)$submittedData['id'],
                        'title' => $submittedData['title'],
                        'author' => $submittedData['author'],
                        'genre' => $submittedData['genre'],
                        'year' => (int)$submittedData['year'],
                        'pages' => (int)$submittedData['pages']
                    ];
                }
            }
            $_SESSION['success'] = "Book updated successfully!";
        } else {
            // ID Generation 
            $maxId = 0;
            foreach ($_SESSION['books'] as $book) {
                if ($book['id'] > $maxId) $maxId = $book['id'];
            }
            $newBook = [
                'id' => $maxId + 1,
                'title' => $submittedData['title'],
                'author' => $submittedData['author'],
                'genre' => $submittedData['genre'],
                'year' => (int)$submittedData['year'],
                'pages' => (int)$submittedData['pages']
            ];
            $_SESSION['books'][] = $newBook;
            $_SESSION['success'] = "Book added successfully!";
        }
        header("Location: index.php");
        exit;
    }
}

// Challenge Features Search & Sort
$displayBooks = $_SESSION['books'];

// Search Logic
$searchTerm = $_GET['search'] ?? '';
if ($searchTerm !== '') {
    $displayBooks = array_filter($displayBooks, function($book) use ($searchTerm) {
        return stripos($book['title'], $searchTerm) !== false || stripos($book['author'], $searchTerm) !== false;
    });
}

// Sort Logic
$sortCol = $_GET['sort'] ?? 'id';
$sortDir = $_GET['dir'] ?? 'asc';
usort($displayBooks, function($a, $b) use ($sortCol, $sortDir) {
    $valA = $a[$sortCol];
    $valB = $b[$sortCol];
    if (is_string($valA)) {
        $res = strcasecmp($valA, $valB);
    } else {
        $res = $valA <=> $valB;
    }
    return ($sortDir === 'asc') ? $res : -$res;
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Personal Library Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; }
        .invalid-feedback { display: block; }
    </style>
</head>
<body>

<div class="container my-5">
    <h1 class="text-center mb-4">📚 My Personal Book Library</h1>

    <!-- Success Alert -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <?= htmlspecialchars($_SESSION['success']); unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Form Section -->
        <div class="col-lg-4 mb-4">
            <div class="card shadow">
                <div class="card-body">
                    <h5 class="card-title mb-3"><?= $editMode ? "📝 Edit Book" : "➕ Add New Book" ?></h5>
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger">Please correct the errors in the form.</div>
                    <?php endif; ?>

                    <form method="POST" action="index.php<?= $editMode ? "?edit_id=".$submittedData['id'] : "" ?>">
                        <input type="hidden" name="id" value="<?= htmlspecialchars($submittedData['id']) ?>">
                        
                        <div class="mb-3">
                            <label class="form-label">Book Title</label>
                            <input type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($submittedData['title']) ?>">
                            <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= $errors['title'] ?></div><?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Author Name</label>
                            <input type="text" name="author" class="form-control <?= isset($errors['author']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($submittedData['author']) ?>">
                            <?php if (isset($errors['author'])): ?><div class="invalid-feedback"><?= $errors['author'] ?></div><?php endif; ?>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Genre</label>
                            <select name="genre" class="form-select <?= isset($errors['genre']) ? 'is-invalid' : '' ?>">
                                <option value="">Select Genre</option>
                                <?php foreach ($genres as $g): ?>
                                    <option value="<?= $g ?>" <?= $submittedData['genre'] === $g ? 'selected' : '' ?>><?= $g ?></option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['genre'])): ?><div class="invalid-feedback"><?= $errors['genre'] ?></div><?php endif; ?>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Year</label>
                                <input type="number" name="year" class="form-control <?= isset($errors['year']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($submittedData['year']) ?>">
                                <?php if (isset($errors['year'])): ?><div class="invalid-feedback"><?= $errors['year'] ?></div><?php endif; ?>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Pages</label>
                                <input type="number" name="pages" class="form-control <?= isset($errors['pages']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($submittedData['pages']) ?>">
                                <?php if (isset($errors['pages'])): ?><div class="invalid-feedback"><?= $errors['pages'] ?></div><?php endif; ?>
                            </div>
                        </div>

                        <button type="submit" name="save_book" class="btn btn-primary w-100"><?= $editMode ? "Update Book" : "Add Book" ?></button>
                        <?php if ($editMode): ?>
                            <a href="index.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>
        </div>

        <!-- Table Section -->
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-body">
                    <form method="GET" class="mb-4 row g-2">
                        <div class="col-md-8">
                            <input type="text" name="search" class="form-control" placeholder="Search by title or author..." value="<?= htmlspecialchars($searchTerm) ?>">
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-dark w-100">Search</button>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th><a href="?sort=id&dir=<?= $sortCol==='id'&&$sortDir==='asc'?'desc':'asc' ?>">ID</a></th>
                                    <th><a href="?sort=title&dir=<?= $sortCol==='title'&&$sortDir==='asc'?'desc':'asc' ?>">Title</a></th>
                                    <th>Author</th>
                                    <th>Genre</th>
                                    <th>Year</th>
                                    <th>Pages</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($displayBooks)): ?>
                                    <tr><td colspan="7" class="text-center">No books found.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($displayBooks as $book): ?>
                                        <tr>
                                            <td><?= $book['id'] ?></td>
                                            <td><strong><?= htmlspecialchars($book['title']) ?></strong></td>
                                            <td><?= htmlspecialchars($book['author']) ?></td>
                                            <td><span class="badge bg-info text-dark"><?= $book['genre'] ?></span></td>
                                            <td><?= $book['year'] ?></td>
                                            <td><?= $book['pages'] ?></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="?edit_id=<?= $book['id'] ?>" class="btn btn-outline-primary">Edit</a>
                                                    
                                                    <!-- ADd & Delate-->
                                                    <form method="POST" action="index.php" onsubmit="return confirm('Are you sure?');" style="display:inline;">
                                                        <input type="hidden" name="id" value="<?= $book['id'] ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <button type="submit" class="btn btn-outline-danger">Delete</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://jsdelivr.net"></script>
</body>
</html>
