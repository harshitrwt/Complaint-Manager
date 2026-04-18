<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php?type=admin'); exit;
}
require_once 'db.php';

$adminId = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['confirm'] ?? '') === 'yes') {
    $stOrg = $pdo->prepare("SELECT id FROM organizations WHERE admin_id = ?");
    $stOrg->execute([$adminId]);
    $org = $stOrg->fetch();

    if ($org) {
        $orgId = $org['id'];
        // Remove org from all members
        $pdo->prepare("UPDATE users SET org_id = NULL WHERE org_id = ?")->execute([$orgId]);
        // Delete all complaints in this org
        $pdo->prepare("DELETE FROM complaints WHERE org_id = ?")->execute([$orgId]);
        // Delete the org
        $pdo->prepare("DELETE FROM organizations WHERE id = ?")->execute([$orgId]);
    }

    // Clear session org
    $_SESSION['org_id'] = null;
    $_SESSION['flash_success'] = 'Organisation deleted successfully.';
    header('Location: create_org.php'); exit;
}

header('Location: admin_dashboard.php'); exit;
