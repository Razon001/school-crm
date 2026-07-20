<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : null);
$isEdit = !empty($id);
$book = ['book_code' => '', 'title' => '', 'author' => '', 'isbn' => '', 'category' => '', 'total_copies' => 1, 'available_copies' => 1];
$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM library_books WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        setFlash('error', 'Book not found.');
        header('Location: ' . BASE_URL . '/library/index.php');
        exit;
    }
    $book = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $book['title']        = trim($_POST['title'] ?? '');
    $book['author']       = trim($_POST['author'] ?? '');
    $book['isbn']         = trim($_POST['isbn'] ?? '');
    $book['category']     = trim($_POST['category'] ?? '');
    $book['total_copies'] = (int) ($_POST['total_copies'] ?? 1);

    if ($book['title'] === '') $errors[] = 'Title is required.';
    if ($book['total_copies'] < 1) $errors[] = 'Total copies must be at least 1.';

    if (empty($errors)) {
        try {
            if ($isEdit) {
                // Keep available_copies consistent when total_copies changes
                $issuedOut = $found['total_copies'] - $found['available_copies'];
                $newAvailable = max(0, $book['total_copies'] - $issuedOut);
                $stmt = $pdo->prepare('UPDATE library_books SET title=?, author=?, isbn=?, category=?, total_copies=?, available_copies=? WHERE id=?');
                $stmt->execute([$book['title'], $book['author'], $book['isbn'], $book['category'], $book['total_copies'], $newAvailable, $id]);
                setFlash('success', 'Book updated successfully.');
            } else {
                $book['book_code'] = generateBookCode($pdo);
                $stmt = $pdo->prepare(
                    'INSERT INTO library_books (book_code, title, author, isbn, category, total_copies, available_copies) VALUES (?,?,?,?,?,?,?)'
                );
                $stmt->execute([$book['book_code'], $book['title'], $book['author'], $book['isbn'], $book['category'], $book['total_copies'], $book['total_copies']]);
                setFlash('success', "Book added with code {$book['book_code']}.");
            }
            header('Location: ' . BASE_URL . '/library/index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Could not save book.';
        }
    }
}

$pageTitle = $isEdit ? 'Edit Book' : 'Add Book';
$activeModule = 'library';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:640px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="mb-3">
            <label class="form-label">Title</label>
            <input type="text" name="title" class="form-control" required value="<?= e($book['title']) ?>">
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Author</label>
                <input type="text" name="author" class="form-control" value="<?= e($book['author']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">ISBN</label>
                <input type="text" name="isbn" class="form-control" value="<?= e($book['isbn']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Category</label>
                <input type="text" name="category" class="form-control" value="<?= e($book['category']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Total Copies</label>
                <input type="number" name="total_copies" min="1" class="form-control" required value="<?= e((string) $book['total_copies']) ?>">
                <?php if ($isEdit): ?><div class="text-faint" style="font-size:0.78rem;margin-top:4px;">Currently <?= (int)($book['total_copies']-$book['available_copies']) ?> copy/copies checked out.</div><?php endif; ?>
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-marigold"><?= $isEdit ? 'Save Changes' : 'Add Book' ?></button>
            <a href="<?= BASE_URL ?>/library/index.php" class="btn btn-outline-chalk">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
