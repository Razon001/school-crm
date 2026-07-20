<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin']);

$id = isset($_GET['id']) ? (int) $_GET['id'] : (isset($_POST['id']) ? (int) $_POST['id'] : null);
$isEdit = !empty($id);
$entry = [
    'class_id' => '', 'teacher_id' => '', 'subject' => '', 'day_of_week' => 'Sunday',
    'start_time' => '09:00', 'end_time' => '09:45', 'room_number' => '',
];
$errors = [];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM timetable WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        setFlash('error', 'Timetable entry not found.');
        header('Location: ' . BASE_URL . '/timetable/index.php');
        exit;
    }
    $entry = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf();
    $entry['class_id']    = (int) ($_POST['class_id'] ?? 0);
    $entry['teacher_id']  = (int) ($_POST['teacher_id'] ?? 0);
    $entry['subject']     = trim($_POST['subject'] ?? '');
    $entry['day_of_week'] = $_POST['day_of_week'] ?? 'Sunday';
    $entry['start_time']  = $_POST['start_time'] ?? '';
    $entry['end_time']    = $_POST['end_time'] ?? '';
    $entry['room_number'] = trim($_POST['room_number'] ?? '');

    if (!$entry['class_id']) $errors[] = 'Class is required.';
    if (!$entry['teacher_id']) $errors[] = 'Teacher is required.';
    if ($entry['subject'] === '') $errors[] = 'Subject is required.';
    if ($entry['start_time'] === '' || $entry['end_time'] === '') {
        $errors[] = 'Start and end time are required.';
    } elseif ($entry['end_time'] <= $entry['start_time']) {
        $errors[] = 'End time must be after start time.';
    }

    // Conflict checks: same teacher or same room, same day, overlapping time range
    if (empty($errors)) {
        $conflictSql = "SELECT tt.*, c.class_name, c.section FROM timetable tt JOIN classes c ON c.id = tt.class_id
                         WHERE tt.day_of_week = ? AND tt.start_time < ? AND tt.end_time > ?
                         AND (tt.teacher_id = ? OR (tt.room_number = ? AND tt.room_number != ''))";
        $conflictParams = [$entry['day_of_week'], $entry['end_time'], $entry['start_time'], $entry['teacher_id'], $entry['room_number']];
        if ($isEdit) { $conflictSql .= " AND tt.id != ?"; $conflictParams[] = $id; }
        $cStmt = $pdo->prepare($conflictSql);
        $cStmt->execute($conflictParams);
        $conflict = $cStmt->fetch();
        if ($conflict) {
            $errors[] = "Schedule conflict: {$conflict['class_name']} - {$conflict['section']} already has "
                . formatTime($conflict['start_time']) . '–' . formatTime($conflict['end_time'])
                . " booked for that teacher or room on {$entry['day_of_week']}.";
        }
    }

    if (empty($errors)) {
        try {
            if ($isEdit) {
                $stmt = $pdo->prepare(
                    'UPDATE timetable SET class_id=?, teacher_id=?, subject=?, day_of_week=?, start_time=?, end_time=?, room_number=? WHERE id=?'
                );
                $stmt->execute([
                    $entry['class_id'], $entry['teacher_id'], $entry['subject'], $entry['day_of_week'],
                    $entry['start_time'], $entry['end_time'], $entry['room_number'], $id,
                ]);
                setFlash('success', 'Timetable entry updated successfully.');
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO timetable (class_id, teacher_id, subject, day_of_week, start_time, end_time, room_number) VALUES (?,?,?,?,?,?,?)'
                );
                $stmt->execute([
                    $entry['class_id'], $entry['teacher_id'], $entry['subject'], $entry['day_of_week'],
                    $entry['start_time'], $entry['end_time'], $entry['room_number'],
                ]);
                setFlash('success', 'Timetable entry added successfully.');
            }
            header('Location: ' . BASE_URL . '/timetable/index.php');
            exit;
        } catch (PDOException $e) {
            $errors[] = 'Could not save timetable entry.';
        }
    }
}

$classes = $pdo->query('SELECT id, class_name, section FROM classes ORDER BY class_name, section')->fetchAll();
$teachers = $pdo->query("SELECT id, full_name FROM teachers WHERE status='active' ORDER BY full_name")->fetchAll();

$pageTitle = $isEdit ? 'Edit Timetable Entry' : 'Add Timetable Entry';
$activeModule = 'timetable';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="card-panel" style="max-width:640px; padding:24px 28px;">
    <?php foreach ($errors as $err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endforeach; ?>

    <form method="POST">
        <?php csrfField(); ?>
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Class</label>
                <select name="class_id" class="form-select" required>
                    <option value="">Select class</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= (string) $entry['class_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['class_name'] . ' - ' . $c['section']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Teacher</label>
                <select name="teacher_id" class="form-select" required>
                    <option value="">Select teacher</option>
                    <?php foreach ($teachers as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= (string) $entry['teacher_id'] === (string) $t['id'] ? 'selected' : '' ?>><?= e($t['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Subject</label>
                <input type="text" name="subject" class="form-control" required value="<?= e($entry['subject']) ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Day</label>
                <select name="day_of_week" class="form-select">
                    <?php foreach (['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $d): ?>
                        <option value="<?= $d ?>" <?= $entry['day_of_week'] === $d ? 'selected' : '' ?>><?= $d ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Start Time</label>
                <input type="time" name="start_time" class="form-control" required value="<?= e(substr($entry['start_time'],0,5)) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">End Time</label>
                <input type="time" name="end_time" class="form-control" required value="<?= e(substr($entry['end_time'],0,5)) ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label">Room</label>
                <input type="text" name="room_number" class="form-control" value="<?= e($entry['room_number']) ?>">
            </div>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-marigold"><?= $isEdit ? 'Save Changes' : 'Add to Timetable' ?></button>
            <a href="<?= BASE_URL ?>/timetable/index.php" class="btn btn-outline-chalk">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
