<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare(
    "SELECT f.*, s.full_name AS student_name, s.student_code, s.guardian_name, c.class_name, c.section
     FROM fees f JOIN students s ON s.id = f.student_id LEFT JOIN classes c ON c.id = s.class_id WHERE f.id = ?"
);
$stmt->execute([$id]);
$fee = $stmt->fetch();

if (!$fee) {
    setFlash('error', 'Fee record not found.');
    header('Location: ' . BASE_URL . '/fees/index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Receipt <?= e($fee['invoice_number']) ?> · <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<style>
    body { background: var(--paper); padding: 30px; }
    .receipt { max-width: 620px; margin: 0 auto; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 36px 40px; box-shadow: var(--shadow-card); }
    .receipt-head { display:flex; justify-content:space-between; align-items:flex-start; border-bottom: 2px dashed var(--border); padding-bottom:18px; margin-bottom:18px; }
    .receipt-row { display:flex; justify-content:space-between; padding:6px 0; border-bottom:1px solid var(--border); font-size:0.92rem; }
    .receipt-total { display:flex; justify-content:space-between; padding-top:14px; margin-top:6px; font-family:'Fraunces',serif; font-size:1.3rem; font-weight:700; }
    @media print { .no-print { display:none !important; } body { padding: 0; background: #fff; } .receipt { box-shadow:none; border:none; } }
</style>
</head>
<body>
<div class="no-print" style="max-width:620px;margin:0 auto 16px;display:flex;justify-content:space-between;">
    <a href="<?= BASE_URL ?>/fees/index.php" class="btn btn-outline-chalk btn-sm"><i class="bi bi-arrow-left"></i> Back to Fees</a>
    <button onclick="window.print()" class="btn btn-marigold btn-sm"><i class="bi bi-printer"></i> Print Receipt</button>
</div>
<div class="receipt">
    <div class="receipt-head">
        <div>
            <div class="brand-name" style="font-family:'Fraunces',serif;font-size:1.4rem;font-weight:700;">EduCore <span style="color:var(--marigold)">SMS</span></div>
            <div class="text-soft" style="font-size:0.85rem;">School Management System</div>
        </div>
        <div style="text-align:right;">
            <div class="text-soft" style="font-size:0.78rem;">RECEIPT</div>
            <div class="mono" style="font-weight:700;"><?= e($fee['invoice_number']) ?></div>
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-6">
            <div class="text-soft" style="font-size:0.75rem;">STUDENT</div>
            <div><?= e($fee['student_name']) ?> (<?= e($fee['student_code']) ?>)</div>
            <?php if ($fee['class_name']): ?><div class="text-soft" style="font-size:0.85rem;"><?= e($fee['class_name'] . ' - ' . $fee['section']) ?></div><?php endif; ?>
        </div>
        <div class="col-6" style="text-align:right;">
            <div class="text-soft" style="font-size:0.75rem;">DATE ISSUED</div>
            <div><?= e(formatDate($fee['payment_date'] ?? $fee['created_at'])) ?></div>
        </div>
    </div>

    <div class="receipt-row"><span>Fee Type</span><strong><?= e($fee['fee_type']) ?></strong></div>
    <div class="receipt-row"><span>Term</span><strong><?= e($fee['term']) ?></strong></div>
    <div class="receipt-row"><span>Due Date</span><strong><?= e(formatDate($fee['due_date'])) ?></strong></div>
    <div class="receipt-row"><span>Amount Due</span><strong class="mono"><?= formatCurrency($fee['amount_due']) ?></strong></div>
    <div class="receipt-row"><span>Amount Paid</span><strong class="mono"><?= formatCurrency($fee['amount_paid']) ?></strong></div>
    <div class="receipt-row"><span>Status</span><span class="badge <?= statusBadgeClass($fee['status']) ?>"><?= e($fee['status']) ?></span></div>

    <div class="receipt-total">
        <span>Balance</span>
        <span class="<?= $fee['amount_due'] - $fee['amount_paid'] > 0 ? 'text-red-pen' : 'text-marigold' ?>"><?= formatCurrency($fee['amount_due'] - $fee['amount_paid']) ?></span>
    </div>

    <p class="text-faint mt-4" style="font-size:0.78rem; text-align:center;">This is a system-generated receipt from EduCore SMS.</p>
</div>
</body>
</html>
