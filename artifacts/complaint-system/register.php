<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}
require_once 'db.php';

$type  = in_array($_GET['type'] ?? '', ['user','admin']) ? $_GET['type'] : 'user';
$error = '';

function generateOrgCode($name) {
    $base = strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', substr($name, 0, 5)));
    return $base . strtoupper(substr(uniqid(), -5));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';
    $type  = in_array($_POST['type'] ?? '', ['user','admin']) ? $_POST['type'] : 'user';

    // Admin-only org fields
    $orgName = trim($_POST['org_name'] ?? '');
    $orgDesc = trim($_POST['org_desc'] ?? '');

    if (!$name || !$email || !$pass || !$pass2) {
        $error = 'All fields are required.';
    } elseif ($type === 'admin' && strlen($orgName) < 3) {
        $error = 'Organisation name must be at least 3 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($pass !== $pass2) {
        $error = 'Passwords do not match.';
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'Email already registered.';
        } else {
            $role = ($type === 'admin') ? 'admin' : 'user';
            $hash = password_hash($pass, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hash, $role]);
            $newId = $pdo->lastInsertId();

            // Auto-login
            $_SESSION['user_id']   = $newId;
            $_SESSION['user_name'] = $name;
            $_SESSION['role']      = $role;
            $_SESSION['org_id']    = null;

            if ($role === 'admin') {
                // Create org immediately
                $code = generateOrgCode($orgName);
                do {
                    $st = $pdo->prepare("SELECT id FROM organizations WHERE code = ?");
                    $st->execute([$code]);
                    if ($st->fetch()) $code = generateOrgCode($orgName);
                    else break;
                } while (true);

                $orgStmt = $pdo->prepare("INSERT INTO organizations (name, description, code, admin_id) VALUES (?, ?, ?, ?)");
                $orgStmt->execute([$orgName, $orgDesc ?: null, $code, $newId]);
                $orgId = $pdo->lastInsertId();

                $pdo->prepare("UPDATE users SET org_id = ? WHERE id = ?")->execute([$orgId, $newId]);
                $_SESSION['org_id'] = $orgId;

                header('Location: admin_dashboard.php');
            } else {
                header('Location: join_org.php');
            }
            exit;
        }
    }
}

$isAdmin = ($type === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - ComplaintMS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .section-divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 24px 0 18px;
        }
        .section-divider span {
            background: #f4f4f8;
            color: #888;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        .section-divider::before,
        .section-divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #eee;
        }
    </style>
</head>
<body>
<div class="auth-wrap">
    <div class="auth-box">
        <div style="text-align:center;margin-bottom:20px;">
            <a href="welcome.php" style="color:#999;font-size:0.82rem;text-decoration:none;">← Back to Welcome</a>
        </div>

        <?php if ($isAdmin): ?>
            <div style="text-align:center;margin-bottom:8px;">
                <span style="background:#ffeaea;color:#e94560;padding:4px 14px;border-radius:20px;font-size:0.8rem;font-weight:700;">ADMIN SETUP</span>
            </div>
        <?php else: ?>
            <div style="text-align:center;margin-bottom:8px;">
                <span style="background:#e8f4fd;color:#3498db;padding:4px 14px;border-radius:20px;font-size:0.8rem;font-weight:700;">USER</span>
            </div>
        <?php endif; ?>

        <h1><?= $isAdmin ? 'Set Up Your Account' : 'Create Account' ?></h1>
        <p class="subtitle"><?= $isAdmin ? 'Create your admin account and organisation in one step' : 'Join ComplaintMS to track your complaints' ?></p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="type" value="<?= $type ?>">

            <?php if ($isAdmin): ?>
            <div class="section-divider"><span>YOUR DETAILS</span></div>
            <?php endif; ?>

            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" placeholder="Your full name" required>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="your@email.com" required>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Min. 6 characters" required>
            </div>
            <div class="form-group">
                <label>Confirm Password</label>
                <input type="password" name="password2" placeholder="Repeat password" required>
            </div>

            <?php if ($isAdmin): ?>
            <div class="section-divider"><span>ORGANISATION</span></div>
            <div class="form-group">
                <label>Organisation Name <span style="color:#e94560">*</span></label>
                <input type="text" name="org_name" value="<?= htmlspecialchars($_POST['org_name'] ?? '') ?>"
                       placeholder="e.g. City Municipal Office, ABC University..." required>
            </div>
            <div class="form-group">
                <label>Description <span style="color:#999;font-weight:400">(optional)</span></label>
                <textarea name="org_desc" placeholder="Briefly describe your organisation..."><?= htmlspecialchars($_POST['org_desc'] ?? '') ?></textarea>
            </div>
            <p style="font-size:0.8rem;color:#999;margin-top:-8px;margin-bottom:16px;">
                A unique invite code will be auto-generated. Users can find and join your organisation from the directory.
            </p>
            <?php endif; ?>

            <button type="submit" class="btn" style="width:100%;<?= $isAdmin ? 'background:#e94560;color:#fff;' : 'background:#3498db;color:#fff;' ?>">
                <?= $isAdmin ? 'Create Admin Account & Organisation' : 'Register & Join an Organisation' ?>
            </button>
        </form>

        <div class="bottom-link">Already have an account? <a href="login.php?type=<?= $type ?>">Sign In</a></div>
    </div>
</div>
<script src="assets/app.js"></script>
</body>
</html>
