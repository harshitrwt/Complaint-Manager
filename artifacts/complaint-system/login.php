<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}
require_once 'db.php';

$type  = in_array($_GET['type'] ?? '', ['user','admin']) ? $_GET['type'] : 'user';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $type  = in_array($_POST['type'] ?? '', ['user','admin']) ? $_POST['type'] : 'user';

    if (!$email || !$pass) {
        $error = 'Email and password are required.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            // Role check
            if ($type === 'admin' && $user['role'] !== 'admin') {
                $error = 'This account is not an admin account.';
            } elseif ($type === 'user' && $user['role'] !== 'user') {
                $error = 'This is an admin account. Use the admin login.';
            } else {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['role']      = $user['role'];
                $_SESSION['org_id']    = $user['org_id'];

                if ($user['role'] === 'admin') {
                    // Check if admin has an org
                    $st = $pdo->prepare("SELECT id FROM organizations WHERE admin_id = ?");
                    $st->execute([$user['id']]);
                    $org = $st->fetch();
                    if ($org) {
                        $_SESSION['org_id'] = $org['id'];
                        header('Location: admin_dashboard.php');
                    } else {
                        header('Location: create_org.php');
                    }
                } else {
                    if ($user['org_id']) {
                        header('Location: user_dashboard.php');
                    } else {
                        header('Location: join_org.php');
                    }
                }
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$isAdmin = ($type === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= $isAdmin ? 'Admin' : 'User' ?> Login - ComplaintMS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-box">
        <div style="text-align:center;margin-bottom:20px;">
            <a href="welcome.php" style="color:#999;font-size:0.82rem;text-decoration:none;">← Back to Welcome</a>
        </div>

        <?php if ($isAdmin): ?>
            <div style="text-align:center;margin-bottom:8px;">
                <span style="background:#ffeaea;color:#e94560;padding:4px 14px;border-radius:20px;font-size:0.8rem;font-weight:700;">ADMIN</span>
            </div>
        <?php else: ?>
            <div style="text-align:center;margin-bottom:8px;">
                <span style="background:#e8f4fd;color:#3498db;padding:4px 14px;border-radius:20px;font-size:0.8rem;font-weight:700;">USER</span>
            </div>
        <?php endif; ?>

        <h1>Sign In</h1>
        <p class="subtitle">Complaint Management System</p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="type" value="<?= $type ?>">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="your@email.com" required autofocus>
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" placeholder="Your password" required>
            </div>
            <button type="submit" class="btn <?= $isAdmin ? 'btn-primary' : '' ?>" style="width:100%;<?= !$isAdmin ? 'background:#3498db;color:#fff;' : '' ?>">Sign In</button>
        </form>

        <div class="bottom-link">
            Don't have an account?
            <a href="register.php?type=<?= $type ?>">Register<?= $isAdmin ? ' as Admin' : '' ?></a>
        </div>

        <?php if ($isAdmin): ?>
        <div style="margin-top:16px;padding:10px 14px;background:#f9f9f9;border-radius:8px;font-size:0.82rem;color:#888;border:1px solid #eee;">
            Admins can create an organisation after registering and manage all complaints within it.
        </div>
        <?php endif; ?>
    </div>
</div>
<script src="assets/app.js"></script>
</body>
</html>
