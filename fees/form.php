<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : null);
$isEdit = !empty($id);
$fee = [
    'invoice_number' => '', 'student_id' => '', 'term' => 'Term 1 - ' . date('Y'), 'fee_type' => 'Tuition',
    'amount_due' => '', 'due_date' => date('Y-m-d', strtotime('+30 days')),
];
$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM fees WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        setFlash('error', 'Fee record not found.');
        header('Location: ' . BASE_URL . '/fees/index.php');
        exit;
    }
    $fee = $found;
    if ($fee['amount_paid'] > 0) {
        setFlash('error', 'This invoice already has payments recorded — amount due can no longer be edited. Delete and recreate if this was an error.');
        header('Location: ' . BASE_URL . '/fees/index.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $fee['student_id'] = (int) ($_POST['student_id'] ?? 0);
    $fee['term']       = trim($_POST['term'] ?? '');
    $fee['fee_type']   = trim($_POST['fee_type'] ?? '');
    $fee['amount_due'] = (float) ($_POST['amount_due'] ?? 0);
    $fee['due_date']   = $_POST['due_date'] ?? date('Y-m-d');

    if (!$fee['student_id']) $errors[] = 'Please select a student.';
    if ($fee['term'] === '') $errors[] = 'Term is required.';
    if ($fee['fee_type'] === '') $errors[] = 'Fee type is required.';
    if ($fee['amount_due'] <= 0) $errors[] = 'Amount due must be greater than zero.';

    if (empty($errors)) {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare('UPDATE fees SET student_id=?, term=?, fee_type=?, amount_due=?, due_date=? WHERE id=?');
                $stmt->execute([$fee['student_id'], $fee['term'], $fee['fee_type'], $fee['amount_due'], $fee['due_date'], $id]);
                setFlash('success', 'Fee invoice updated.');
            } else {
                $fee['invoice_number'] = generateInvoiceNumber($pdo);
                $stmt = $pdo->prepare(
                    'INSERT INTO fees (invoice_number, student_id, term, fee_type, amount_due, amount_paid, due_date, status)
                     VALUES (?,?,?,?,?,0,?,"pending")'
                );
                $stmt->execute([$fee['invoice_number'], $fee['student_id'], $fee['term'], $fee['fee_type'], $fee['amount_due'], $fee['due_date']]);
                setFlash('success', "Invoice {$fee['invoice_number']} created.");
            }
            header('Location: ' . BASE_URL . '/fees/index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Could not save fee invoice.';
        }
    }
}

$students = $pdo->query("SELECT id, full_name, student_code FROM students WHERE status = 'active' ORDER BY full_name")->fetchAll();

$pageTitle = $isEdit ? 'Edit Fee Invoice' : 'New Fee Invoice';
$activeModule = 'fees';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:640px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="mb-3">
            <label class="form-label">Student</label>
            <select name="student_id" class="form-select" required>
                <option value="">Select student</option>
                <?php foreach ($students as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= (string) $fee['student_id'] === (string) $s['id'] ? 'selected' : '' ?>><?= e($s['full_name']) ?> (<?= e($s['student_code']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Fee Type</label>
                <select name="fee_type" class="form-select">
                    <?php foreach (['Tuition','Exam Fee','Transport','Library','Lab','Other'] as $ft): ?>
                        <option value="<?= $ft ?>" <?= $fee['fee_type'] === $ft ? 'selected' : '' ?>><?= $ft ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Term</label>
                <input type="text" name="term" class="form-control" required value="<?= e($fee['term']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Amount Due (<?= APP_CURRENCY_SYMBOL ?>)</label>
                <input type="number" step="0.01" min="0.01" name="amount_due" class="form-control" required value="<?= e((string) $fee['amount_due']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Due Date</label>
                <input type="date" name="due_date" class="form-control" required value="<?= e($fee['due_date']) ?>">
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-marigold"><?= $isEdit ? 'Save Changes' : 'Create Invoice' ?></button>
            <a href="<?= BASE_URL ?>/fees/index.php" class="btn btn-outline-chalk">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
