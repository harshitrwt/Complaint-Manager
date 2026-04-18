<?php
session_start();
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        // Check if admin has an org
        require_once 'db.php';
        $stmt = $pdo->prepare("SELECT id FROM organizations WHERE admin_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        if ($stmt->fetch()) {
            header('Location: admin_dashboard.php');
        } else {
            header('Location: create_org.php');
        }
    } else {
        // Check if user has joined an org
        require_once 'db.php';
        $stmt = $pdo->prepare("SELECT org_id FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $u = $stmt->fetch();
        if ($u && $u['org_id']) {
            header('Location: user_dashboard.php');
        } else {
            header('Location: join_org.php');
        }
    }
    exit;
}
header('Location: welcome.php');
exit;
