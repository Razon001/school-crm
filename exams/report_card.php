<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireLogin();

$studentId = (int) ($_GET['student_id'] ?? 0);
$stmt = $pdo->prepare("SELECT s.*, c.class_name, c.section FROM students s LEFT JOIN classes c ON c.id = s.class_id WHERE s.id = ?");
$stmt->execute([$studentId]);
$student = $stmt->fetch();

if (!$student) {
    setFlash('error', 'Student not found.');
    header('Location: ' . BASE_URL . '/students/index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM exam_results WHERE student_id = ? ORDER BY exam_date, subject");
$stmt->execute([$studentId]);
$results = $stmt->fetchAll();

$totalObtained = array_sum(array_column($results, 'marks_obtained'));
$totalMax = array_sum(array_column($results, 'max_marks'));
$overallPct = $totalMax > 0 ? round($totalObtained / $totalMax * 100, 1) : 0;
$overallGrade = $totalMax > 0 ? calculateGrade($overallPct) : '—';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Report Card · <?= e($student['full_name']) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<style>
    body { background: var(--paper); padding: 30px; }
    .card-sheet { max-width: 680px; margin: 0 auto; background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 36px 40px; box-shadow: var(--shadow-card); }
    .card-head { text-align:center; border-bottom: 2px dashed var(--border); padding-bottom:18px; margin-bottom:20px; }
    .overall-box { background: var(--chalkboard); color: var(--chalk); border-radius: var(--radius-md); padding:16px 20px; display:flex; justify-content:space-around; text-align:center; margin-top:20px; }
    .overall-box .num { font-family:'Fraunces',serif; font-size:1.6rem; font-weight:700; color: var(--marigold); }
    @media print { .no-print { display:none !important; } body { padding:0; background:#fff; } .card-sheet { box-shadow:none; border:none; } }
</style>
</head>
<body>
<div class="no-print" style="max-width:680px;margin:0 auto 16px;display:flex;justify-content:space-between;">
    <a href="<?= BASE_URL ?>/students/view.php?id=<?= $student['id'] ?>" class="btn btn-outline-chalk btn-sm"><i class="bi bi-arrow-left"></i> Back to Profile</a>
    <button onclick="window.print()" class="btn btn-marigold btn-sm"><i class="bi bi-printer"></i> Print Report Card</button>
</div>
<div class="card-sheet">
    <div class="card-head">
        <div style="font-family:'Fraunces',serif;font-size:1.4rem;font-weight:700;">EduCore <span style="color:var(--marigold)">SMS</span></div>
        <div class="text-soft" style="font-size:0.85rem;">Academic Report Card</div>
    </div>

    <div class="row mb-2">
        <div class="col-6"><span class="text-soft" style="font-size:0.75rem;">STUDENT</span><br><strong><?= e($student['full_name']) ?></strong> <span class="code-chip mono"><?= e($student['student_code']) ?></span></div>
        <div class="col-6" style="text-align:right;"><span class="text-soft" style="font-size:0.75rem;">CLASS</span><br><?= $student['class_name'] ? e($student['class_name'] . ' - ' . $student['section']) : '—' ?></div>
    </div>

    <?php if (empty($results)): ?>
        <div class="empty-state"><div class="empty-icon"><i class="bi bi-bar-chart"></i></div>No exam results recorded yet.</div>
    <?php else: ?>
        <table class="data-table mt-3">
            <thead><tr><th>Subject</th><th>Type</th><th>Marks</th><th>%</th><th>Grade</th></tr></thead>
            <tbody>
            <?php foreach ($results as $r): $pct = round($r['marks_obtained'] / $r['max_marks'] * 100, 1); ?>
                <tr>
                    <td><?= e($r['subject']) ?></td>
                    <td class="text-soft"><?= e($r['exam_type']) ?></td>
                    <td class="mono"><?= e($r['marks_obtained']) ?>/<?= e($r['max_marks']) ?></td>
                    <td class="mono"><?= $pct ?>%</td>
                    <td><span class="badge <?= gradeBadgeClass($r['grade']) ?>"><?= e($r['grade']) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div class="overall-box">
            <div><div class="text-soft" style="font-size:0.72rem;color:rgba(241,239,227,0.65);">TOTAL</div><div class="num"><?= $totalObtained ?>/<?= $totalMax ?></div></div>
            <div><div class="text-soft" style="font-size:0.72rem;color:rgba(241,239,227,0.65);">PERCENTAGE</div><div class="num"><?= $overallPct ?>%</div></div>
            <div><div class="text-soft" style="font-size:0.72rem;color:rgba(241,239,227,0.65);">OVERALL GRADE</div><div class="num"><?= e($overallGrade) ?></div></div>
        </div>
    <?php endif; ?>

    <p class="text-faint mt-4" style="font-size:0.78rem; text-align:center;">System-generated report card from EduCore SMS · Bangladesh National Curriculum grading scale.</p>
</div>
</body>
</html>
