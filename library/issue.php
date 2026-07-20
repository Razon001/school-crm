<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

$errors = [];
$formData = ['book_id' => '', 'student_id' => '', 'issue_date' => date('Y-m-d')];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $formData['book_id']    = (int) ($_POST['book_id'] ?? 0);
    $formData['student_id'] = (int) ($_POST['student_id'] ?? 0);
    $formData['issue_date'] = $_POST['issue_date'] ?? date('Y-m-d');

    if (!$formData['book_id']) $errors[] = 'Please select a book.';
    if (!$formData['student_id']) $errors[] = 'Please select a student.';

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT available_copies FROM library_books WHERE id = ?');
        $stmt->execute([$formData['book_id']]);
        $book = $stmt->fetch();
        if (!$book || $book['available_copies'] < 1) {
            $errors[] = 'No copies of this book are currently available.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $dueDate = date('Y-m-d', strtotime($formData['issue_date'] . ' + ' . LIBRARY_LOAN_DAYS . ' days'));
            $stmt = $pdo->prepare('INSERT INTO book_issues (book_id, student_id, issue_date, due_date, status) VALUES (?,?,?,?,"issued")');
            $stmt->execute([$formData['book_id'], $formData['student_id'], $formData['issue_date'], $dueDate]);
            $pdo->prepare('UPDATE library_books SET available_copies = available_copies - 1 WHERE id = ?')->execute([$formData['book_id']]);
            $pdo->commit();
            setFlash('success', 'Book issued successfully. Due back ' . formatDate($dueDate) . '.');
            header('Location: ' . BASE_URL . '/library/index.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Could not issue book.';
        }
    }
}

$availableBooks = $pdo->query("SELECT id, book_code, title, available_copies FROM library_books WHERE available_copies > 0 ORDER BY title")->fetchAll();
$students = $pdo->query("SELECT id, full_name, student_code FROM students WHERE status = 'active' ORDER BY full_name")->fetchAll();

$pageTitle = 'Issue Book';
$activeModule = 'library';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:560px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <div class="mb-3">
            <label class="form-label">Book</label>
            <select name="book_id" class="form-select" required>
                <option value="">Select an available book</option>
                <?php foreach ($availableBooks as $b): ?>
                    <option value="<?= $b['id'] ?>" <?= (string) $formData['book_id'] === (string) $b['id'] ? 'selected' : '' ?>><?= e($b['title']) ?> (<?= (int) $b['available_copies'] ?> available)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Student</label>
            <select name="student_id" class="form-select" required>
                <option value="">Select student</option>
                <?php foreach ($students as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= (string) $formData['student_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?> (<?= e($s['student_code']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Issue Date</label>
            <input type="date" name="issue_date" class="form-control" required value="<?= e($formData['issue_date']) ?>">
            <div class="text-faint" style="font-size:0.78rem;margin-top:4px;">Due date will be set automatically, <?= LIBRARY_LOAN_DAYS ?> days from issue.</div>
        </div>
        <button type="submit" class="btn btn-marigold">Issue Book</button>
        <a href="<?= BASE_URL ?>/library/index.php" class="btn btn-outline-chalk">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
