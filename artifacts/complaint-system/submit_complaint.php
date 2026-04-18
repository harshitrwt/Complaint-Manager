<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php?type=user'); exit;
}
require_once 'db.php';

$userId = $_SESSION['user_id'];

// Verify org membership
$stUser = $pdo->prepare("SELECT org_id FROM users WHERE id = ?");
$stUser->execute([$userId]);
$u = $stUser->fetch();
if (!$u || !$u['org_id']) {
    header('Location: join_org.php'); exit;
}
$orgId = $u['org_id'];

$error   = '';
$success = '';

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $priority    = $_POST['priority'] ?? 'low';

    if (!$title || !$description || !$category_id) {
        $error = 'Title, description, and category are required.';
    } elseif (!in_array($priority, ['low','medium','high'])) {
        $error = 'Invalid priority.';
    } else {
        $imageFile = null;
        if (!empty($_FILES['image']['name'])) {
            $allowed = ['jpg','jpeg','png','gif','webp'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed)) {
                $error = 'Only jpg, jpeg, png, gif, webp allowed.';
            } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                $error = 'Image must be under 5MB.';
            } else {
                $imageFile = uniqid('img_', true) . '.' . $ext;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/uploads/' . $imageFile)) {
                    $error = 'Failed to upload image.';
                    $imageFile = null;
                }
            }
        }

        if (!$error) {
            $stmt = $pdo->prepare("
                INSERT INTO complaints (user_id, org_id, title, description, category_id, priority, image, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $stmt->execute([$userId, $orgId, $title, $description, $category_id, $priority, $imageFile]);
            $success = 'Complaint submitted successfully!';
        }
    }
}

// Org name for display
$stOrg = $pdo->prepare("SELECT name FROM organizations WHERE id = ?");
$stOrg->execute([$orgId]);
$org = $stOrg->fetch();
$orgName = $org['name'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submit Complaint - ComplaintMS</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<nav>
    <a href="user_dashboard.php" class="brand">ComplaintMS</a>
    <div class="nav-links">
        <span style="color:#888;font-size:0.82rem;padding:8px 4px;"><?= htmlspecialchars($orgName) ?></span>
        <a href="user_dashboard.php">Dashboard</a>
        <a href="submit_complaint.php" class="btn-nav">+ New Complaint</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container">
    <div class="card">
        <h1>Submit a Complaint</h1>
        <p class="text-muted" style="margin-bottom:20px;">Organisation: <strong><?= htmlspecialchars($orgName) ?></strong></p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
                <a href="user_dashboard.php" style="margin-left:10px;color:#155724;text-decoration:underline;">View all complaints</a>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label>Complaint Title <span style="color:#e94560">*</span></label>
                <input type="text" name="title" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" placeholder="Brief summary of the issue" required>
            </div>
            <div class="form-group">
                <label>Description <span style="color:#e94560">*</span></label>
                <textarea name="description" placeholder="Describe your complaint in detail..." required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Category <span style="color:#e94560">*</span></label>
                <select name="category_id" required>
                    <option value="">-- Select Category --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= (($_POST['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Priority</label>
                <select name="priority">
                    <option value="low" <?= (($_POST['priority'] ?? 'low')==='low') ? 'selected':'' ?>>Low</option>
                    <option value="medium" <?= (($_POST['priority'] ?? '')==='medium') ? 'selected':'' ?>>Medium</option>
                    <option value="high" <?= (($_POST['priority'] ?? '')==='high') ? 'selected':'' ?>>High</option>
                </select>
            </div>
            <div class="form-group">
                <label>Attach Image <span style="color:#aaa;font-weight:400">(optional, max 5MB)</span></label>
                <input type="file" id="complaint-image" name="image" accept="image/*">
            </div>

            <div style="display:flex; gap:12px; margin-top:8px;">
                <button type="submit" class="btn btn-primary">Submit Complaint</button>
                <a href="user_dashboard.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
<script src="assets/app.js"></script>
</body>
</html>
