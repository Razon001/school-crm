<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/departments/index.php');
    exit;
}
requireValidCsrf();

$id = (int) ($_POST['id'] ?? 0);

try {
    $stmt = $pdo->prepare('DELETE FROM departments WHERE id = ?');
    $stmt->execute([$id]);
    setFlash('success', 'Department deleted. Any assigned teachers have been unassigned.');
} catch (PDOException $e) {
    setFlash('error', 'Could not delete department.');
}

header('Location: ' . BASE_URL . '/departments/index.php');
exit;
