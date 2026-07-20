<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : 0);
$stmt = $pdo->prepare("SELECT f.*, s.full_name AS student_name, s.student_code FROM fees f JOIN students s ON s.id = f.student_id WHERE f.id = ?");
$stmt->execute([$id]);
$fee = $stmt->fetch();

if (!$fee) {
    setFlash('error', 'Fee record not found.');
    header('Location: ' . BASE_URL . '/fees/index.php');
    exit;
}
if ($fee['status'] === 'paid') {
    setFlash('error', 'This invoice is already fully paid.');
    header('Location: ' . BASE_URL . '/fees/index.php');
    exit;
}

$balance = $fee['amount_due'] - $fee['amount_paid'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $amount = (float) ($_POST['amount'] ?? 0);

    if ($amount <= 0) {
        $errors[] = 'Payment amount must be greater than zero.';
    } elseif ($amount > $balance + 0.001) {
        $errors[] = 'Payment amount cannot exceed the remaining balance of ' . formatCurrency($balance) . '.';
    }

    if (empty($errors)) {
        $newPaid = round($fee['amount_paid'] + $amount, 2);
        $newStatus = $newPaid >= $fee['amount_due'] ? 'paid' : 'partial';
        $paymentDate = $newStatus === 'paid' ? date('Y-m-d') : $fee['payment_date'];

        $stmt = $pdo->prepare('UPDATE fees SET amount_paid = ?, status = ?, payment_date = ? WHERE id = ?');
        $stmt->execute([$newPaid, $newStatus, $paymentDate, $id]);

        setFlash('success', 'Payment of ' . formatCurrency($amount) . ' recorded for invoice ' . $fee['invoice_number'] . '.');
        header('Location: ' . BASE_URL . '/fees/receipt.php?id=' . $id);
        exit;
    }
}

$pageTitle = 'Record Payment';
$activeModule = 'fees';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:520px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <h3 style="margin-top:0;">Invoice <span class="code-chip mono"><?= e($fee['invoice_number']) ?></span></h3>
    <p class="text-soft"><?= e($fee['student_name']) ?> (<?= e($fee['student_code']) ?>) · <?= e($fee['fee_type']) ?> · <?= e($fee['term']) ?></p>

    <div class="row text-center mb-3">
        <div class="col-4"><div class="text-soft" style="font-size:0.75rem;">DUE</div><div class="mono"><?= formatCurrency($fee['amount_due']) ?></div></div>
        <div class="col-4"><div class="text-soft" style="font-size:0.75rem;">PAID</div><div class="mono"><?= formatCurrency($fee['amount_paid']) ?></div></div>
        <div class="col-4"><div class="text-soft" style="font-size:0.75rem;">BALANCE</div><div class="mono text-red-pen"><?= formatCurrency($balance) ?></div></div>
    </div>

    <form method="POST">
        <?php csrfField(); ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="mb-3">
            <label class="form-label">Payment Amount (<?= APP_CURRENCY_SYMBOL ?>)</label>
            <input type="number" step="0.01" min="0.01" max="<?= $balance ?>" name="amount" class="form-control" required value="<?= $balance ?>">
        </div>
        <button type="submit" class="btn btn-marigold">Record Payment</button>
        <a href="<?= BASE_URL ?>/fees/index.php" class="btn btn-outline-chalk">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
