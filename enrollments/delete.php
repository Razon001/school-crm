<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/enrollments/index.php');
    exit;
}
requireValidCsrf();

$id = (int) ($_POST['id'] ?? 0);

try {
    $stmt = $pdo->prepare('SELECT student_id, status FROM enrollments WHERE id = ?');
    $stmt->execute([$id]);
    $enrollment = $stmt->fetch();

    if ($enrollment) {
        $pdo->prepare('DELETE FROM enrollments WHERE id = ?')->execute([$id]);
        // If this was the student's active enrollment, clear their current class pointer too.
        if ($enrollment['status'] === 'active') {
            $pdo->prepare("UPDATE students SET class_id = NULL WHERE id = ?")->execute([$enrollment['student_id']]);
        }
    }
    setFlash('success', 'Enrollment record deleted.');
} catch (PDOException $e) {
    setFlash('error', 'Could not delete enrollment.');
}

header('Location: ' . BASE_URL . '/enrollments/index.php');
exit;
