<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'teacher']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/exams/index.php');
    exit;
}
requireValidCsrf();

$id = (int) ($_POST['id'] ?? 0);

try {
    $stmt = $pdo->prepare('DELETE FROM exam_results WHERE id = ?');
    $stmt->execute([$id]);
    setFlash('success', 'Exam result deleted.');
} catch (PDOException $e) {
    setFlash('error', 'Could not delete exam result.');
}

header('Location: ' . BASE_URL . '/exams/index.php');
exit;
