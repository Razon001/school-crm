<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);
$stmt = $pdo->prepare(
    "SELECT e.*, s.full_name AS student_name, s.student_code, s.id AS student_id, c.class_name, c.section
     FROM enrollments e JOIN students s ON s.id = e.student_id JOIN classes c ON c.id = e.class_id
     WHERE e.id = ? AND e.status = 'active'"
);
$stmt->execute([$id]);
$enrollment = $stmt->fetch();

if (!$enrollment) {
    setFlash('error', 'Active enrollment not found.');
    header('Location: ' . BASE_URL . '/enrollments/index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $reason = $_POST['reason'] ?? 'withdrawn'; // 'withdrawn' or 'graduated'
    $withdrawalDate = $_POST['withdrawal_date'] ?? date('Y-m-d');
    $remarks = trim($_POST['remarks'] ?? '');

    if (!in_array($reason, ['withdrawn', 'graduated'], true)) {
        $errors[] = 'Invalid reason selected.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            $enrollmentStatus = $reason === 'graduated' ? 'completed' : 'withdrawn';
            $stmt = $pdo->prepare('UPDATE enrollments SET status = ?, withdrawal_date = ?, remarks = ? WHERE id = ?');
            $stmt->execute([$enrollmentStatus, $withdrawalDate, $remarks, $id]);

            $stmt = $pdo->prepare('UPDATE students SET class_id = NULL, status = ? WHERE id = ?');
            $stmt->execute([$reason, $enrollment['student_id']]);
            $pdo->commit();

            $verb = $reason === 'graduated' ? 'graduated' : 'withdrawn';
            setFlash('success', "{$enrollment['student_name']} has been {$verb} and the class seat has been freed.");
            header('Location: ' . BASE_URL . '/enrollments/index.php');
            exit;
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = 'Could not process withdrawal.';
        }
    }
}

// Outstanding fee summary — shown so staff can settle balances before withdrawal, same
// spirit as a discharge bill summary.
$feeStmt = $pdo->prepare(
    "SELECT invoice_number, fee_type, amount_due, amount_paid, status FROM fees WHERE student_id = ? AND status != 'paid'"
);
$feeStmt->execute([$enrollment['student_id']]);
$outstandingFees = $feeStmt->fetchAll();
$outstandingTotal = array_sum(array_map(fn($f) => $f['amount_due'] - $f['amount_paid'], $outstandingFees));

$pageTitle = 'Withdraw / Graduate Student';
$activeModule = 'enrollments';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:640px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <h3 style="margin-top:0;"><?= e($enrollment['student_name']) ?> <span class="code-chip mono"><?= e($enrollment['student_code']) ?></span></h3>
    <p class="text-soft">Currently enrolled in <?= e($enrollment['class_name'] . ' - ' . $enrollment['section']) ?></p>

    <?php if (!empty($outstandingFees)): ?>
        <div class="alert alert-warning">
            <strong>Outstanding balance: <?= formatCurrency($outstandingTotal) ?></strong>
            <table class="data-table" style="margin-top:8px;">
                <thead><tr><th>Invoice</th><th>Type</th><th>Balance</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($outstandingFees as $f): ?>
                    <tr>
                        <td class="mono"><?= e($f['invoice_number']) ?></td>
                        <td><?= e($f['fee_type']) ?></td>
                        <td class="mono"><?= formatCurrency($f['amount_due'] - $f['amount_paid']) ?></td>
                        <td><span class="badge <?= statusBadgeClass($f['status']) ?>"><?= e($f['status']) ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="mt-2" style="font-size:0.85rem;">You can still proceed — settle this balance from the <a href="<?= BASE_URL ?>/fees/index.php">Fees</a> module before or after.</div>
        </div>
    <?php else: ?>
        <div class="alert alert-success">No outstanding fees for this student.</div>
    <?php endif; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="mb-3">
            <label class="form-label">Reason</label>
            <select name="reason" class="form-select">
                <option value="withdrawn">Withdrawn</option>
                <option value="graduated">Graduated</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Date</label>
            <input type="date" name="withdrawal_date" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Remarks</label>
            <textarea name="remarks" class="form-control" rows="2" placeholder="Optional note"></textarea>
        </div>
        <button type="submit" class="btn btn-marigold">Confirm</button>
        <a href="<?= BASE_URL ?>/enrollments/index.php" class="btn btn-outline-chalk">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
