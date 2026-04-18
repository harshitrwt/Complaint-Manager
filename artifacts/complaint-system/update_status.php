<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php'); exit;
}
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int)($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $remark = trim($_POST['remark'] ?? '');

    $allowedStatus = ['pending', 'in_progress', 'resolved'];
    if (!$id || !in_array($status, $allowedStatus)) {
        $_SESSION['flash_error'] = 'Invalid request.';
        header('Location: admin_dashboard.php'); exit;
    }

    $stmt = $pdo->prepare("UPDATE complaints SET status = ?, remark = ? WHERE id = ?");
    $stmt->execute([$status, $remark ?: null, $id]);

    $_SESSION['flash_success'] = 'Complaint updated successfully.';
}

header('Location: admin_dashboard.php');
exit;
