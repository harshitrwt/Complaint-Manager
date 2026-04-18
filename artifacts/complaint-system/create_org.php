<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php?type=admin'); exit;
}
require_once 'db.php';

// If admin already has an org, go to dashboard
$stmt = $pdo->prepare("SELECT id FROM organizations WHERE admin_id = ?");
$stmt->execute([$_SESSION['user_id']]);
if ($stmt->fetch()) {
    header('Location: admin_dashboard.php'); exit;
}

$error   = '';
$success = '';

function generateOrgCode($name) {
    $base = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', substr($name, 0, 5)));
    return $base . strtoupper(substr(uniqid(), -5));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['org_name'] ?? '');
    $desc = trim($_POST['org_desc'] ?? '');

    if (strlen($name) < 3) {
        $error = 'Organisation name must be at least 3 characters.';
    } else {
        $code = generateOrgCode($name);
        // Make sure code is unique
        do {
            $st = $pdo->prepare("SELECT id FROM organizations WHERE code = ?");
            $st->execute([$code]);
            if ($st->fetch()) $code = generateOrgCode($name);
            else break;
        } while (true);

        $stmt = $pdo->prepare("INSERT INTO organizations (name, description, code, admin_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $desc ?: null, $code, $_SESSION['user_id']]);
        $orgId = $pdo->lastInsertId();

        // Update admin's org_id too
        $pdo->prepare("UPDATE users SET org_id = ? WHERE id = ?")->execute([$orgId, $_SESSION['user_id']]);
        $_SESSION['org_id'] = $orgId;

        header('Location: admin_dashboard.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Organisation - ComplaintMS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .create-org-wrap {
            min-height: 100vh;
            background: #0f0f1a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }
        .create-org-box {
            background: #fff;
            border-radius: 16px;
            padding: 44px 48px;
            width: 100%;
            max-width: 500px;
            box-shadow: 0 8px 40px rgba(0,0,0,0.3);
        }
        .step-badge {
            display: inline-block;
            background: #ffeaea;
            color: #e94560;
            padding: 4px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            margin-bottom: 16px;
        }
        .org-preview-code {
            background: #f8f9fa;
            border: 1px dashed #ddd;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 0.82rem;
            color: #666;
            margin-top: 8px;
        }
        .org-preview-code strong { color: #1a1a2e; font-family: monospace; font-size: 1rem; }
    </style>
</head>
<body>
<div class="create-org-wrap">
    <div class="create-org-box">
        <div class="step-badge">ADMIN SETUP</div>
        <h1>Create Your Organisation</h1>
        <p style="color:#888;font-size:0.92rem;margin-bottom:28px;">
            Set up your organisation. A unique code will be generated that users can use to identify and join your org.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Organisation Name <span style="color:#e94560">*</span></label>
                <input type="text" name="org_name" id="org-name-input"
                       value="<?= htmlspecialchars($_POST['org_name'] ?? '') ?>"
                       placeholder="e.g. City Municipal Office, ABC University..." required>
            </div>
            <div class="form-group">
                <label>Description <span style="color:#999;font-weight:400">(optional)</span></label>
                <textarea name="org_desc" placeholder="Briefly describe your organisation..."><?= htmlspecialchars($_POST['org_desc'] ?? '') ?></textarea>
            </div>

            <div class="org-preview-code">
                An invite code will be auto-generated from your org name.<br>
                Users will see your organisation in the directory and can join it.
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;margin-top:20px;">Create Organisation &amp; Continue</button>
        </form>

        <div style="text-align:center;margin-top:16px;">
            <a href="logout.php" style="color:#aaa;font-size:0.82rem;text-decoration:none;">Sign out</a>
        </div>
    </div>
</div>
</body>
</html>
