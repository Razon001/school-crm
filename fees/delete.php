<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';

requireRole(['admin', 'registrar']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/fees/index.php');
    exit;
}
requireValidCsrf();

$id = (int) ($_POST['id'] ?? 0);

try {
    $stmt = $pdo->prepare('DELETE FROM fees WHERE id = ?');
    $stmt->execute([$id]);
    setFlash('success', 'Fee invoice deleted.');
} catch (PDOException $e) {
    setFlash('error', 'Could not delete fee invoice.');
}

header('Location: ' . BASE_URL . '/fees/index.php');
exit;
