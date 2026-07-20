<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $stmt = $pdo->prepare("SELECT * FROM book_issues WHERE id = ? AND status IN ('issued','overdue')");
    $stmt->execute([$id]);
    $issue = $stmt->fetch();

    if (!$issue) {
        setFlash('error', 'Issue record not found or already returned.');
        header('Location: ' . BASE_URL . '/library/return.php');
        exit;
    }

    $today = date('Y-m-d');
    $daysLate = max(0, (int) ((strtotime($today) - strtotime($issue['due_date'])) / 86400));
    $fine = round($daysLate * DEFAULT_LATE_FEE_PER_DAY, 2);

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('UPDATE book_issues SET return_date = ?, status = "returned", fine_amount = ? WHERE id = ?');
        $stmt->execute([$today, $fine, $id]);
        $pdo->prepare('UPDATE library_books SET available_copies = available_copies + 1 WHERE id = ?')->execute([$issue['book_id']]);
        $pdo->commit();
        setFlash('success', $fine > 0 ? "Book returned. Overdue fine: " . formatCurrency($fine) . " ({$daysLate} day(s) late)." : 'Book returned on time — no fine.');
        header('Location: ' . BASE_URL . '/library/index.php');
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        setFlash('error', 'Could not process return.');
        header('Location: ' . BASE_URL . '/library/return.php');
        exit;
    }
}

// Update any newly-overdue issues for accurate display (defensive housekeeping)
$pdo->exec("UPDATE book_issues SET status = 'overdue' WHERE status = 'issued' AND due_date < CURDATE()");

$issued = $pdo->query(
    "SELECT bi.*, b.title, b.book_code, s.full_name AS student_name, s.student_code
     FROM book_issues bi JOIN library_books b ON b.id = bi.book_id JOIN students s ON s.id = bi.student_id
     WHERE bi.status IN ('issued','overdue') ORDER BY bi.due_date"
)->fetchAll();

$pageTitle = 'Return Book';
$activeModule = 'library';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="table-panel">
    <?php if (empty($issued)): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-box-arrow-in-down-left"></i></div>No books are currently checked out.</div>
    <?php else: ?>
    <table class="data-table">
        <thead><tr><th>Book</th><th>Student</th><th>Issued</th><th>Due</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($issued as $row):
            $daysLate = max(0, (int) ((strtotime(date('Y-m-d')) - strtotime($row['due_date'])) / 86400));
            $estFine = round($daysLate * DEFAULT_LATE_FEE_PER_DAY, 2);
        ?>
            <tr>
                <td><?= e($row['title']) ?> <span class="code-chip mono"><?= e($row['book_code']) ?></span></td>
                <td><?= e($row['student_name']) ?> <span class="text-faint mono" style="font-size:0.78rem;"><?= e($row['student_code']) ?></span></td>
                <td class="text-soft"><?= e(formatDate($row['issue_date'])) ?></td>
                <td class="text-soft"><?= e(formatDate($row['due_date'])) ?></td>
                <td>
                    <span class="badge <?= statusBadgeClass($row['status']) ?>"><?= e($row['status']) ?></span>
                    <?php if ($estFine > 0): ?><div class="text-red-pen" style="font-size:0.78rem;margin-top:2px;">Est. fine <?= formatCurrency($estFine) ?></div><?php endif; ?>
                </td>
                <td>
                    <form action="<?= BASE_URL ?>/library/return.php" method="POST"
                          onsubmit="return confirm('Mark this book as returned?<?= $estFine > 0 ? ' A fine of ' . formatCurrency($estFine) . ' will be recorded.' : '' ?>')">
                        <?php csrfField(); ?>
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <button type="submit" class="btn btn-marigold btn-sm">Mark Returned</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
