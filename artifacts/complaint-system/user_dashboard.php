<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php?type=user'); exit;
}
require_once 'db.php';

$userId = $_SESSION['user_id'];
$userName = $_SESSION['user_name'];

// Ensure user has an org
$stUser = $pdo->prepare("SELECT org_id FROM users WHERE id = ?");
$stUser->execute([$userId]);
$u = $stUser->fetch();
if (!$u || !$u['org_id']) {
    header('Location: join_org.php'); exit;
}
$orgId = $u['org_id'];
$_SESSION['org_id'] = $orgId;

// Get org name
$stOrg = $pdo->prepare("SELECT name FROM organizations WHERE id = ?");
$stOrg->execute([$orgId]);
$org = $stOrg->fetch();
$orgName = $org['name'] ?? '';

// Stats
$stmtAll = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ?");
$stmtAll->execute([$userId]); $total = $stmtAll->fetchColumn();

$stmtPending = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status='pending'");
$stmtPending->execute([$userId]); $pending = $stmtPending->fetchColumn();

$stmtProgress = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status='in_progress'");
$stmtProgress->execute([$userId]); $inProgress = $stmtProgress->fetchColumn();

$stmtResolved = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status='resolved'");
$stmtResolved->execute([$userId]); $resolved = $stmtResolved->fetchColumn();

// Complaints
$stmt = $pdo->prepare("
    SELECT c.*, cat.name AS category_name
    FROM complaints c
    JOIN categories cat ON c.category_id = cat.id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$userId]);
$complaints = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Dashboard - ComplaintMS</title>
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

<div class="container-wide">
    <div class="welcome-bar">
        <div>
            <h2>Welcome back, <?= htmlspecialchars($userName) ?></h2>
            <p>Organisation: <?= htmlspecialchars($orgName) ?></p>
        </div>
        <a href="submit_complaint.php" class="btn btn-primary">Submit New Complaint</a>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?= $total ?></div>
            <div class="stat-label">Total</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:#c0392b"><?= $pending ?></div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:#d68910"><?= $inProgress ?></div>
            <div class="stat-label">In Progress</div>
        </div>
        <div class="stat-card">
            <div class="stat-number" style="color:#1e8449"><?= $resolved ?></div>
            <div class="stat-label">Resolved</div>
        </div>
    </div>

    <div class="card">
        <div class="section-header">
            <h2>My Complaints</h2>
            <a href="submit_complaint.php" class="btn btn-secondary btn-sm">+ Submit New</a>
        </div>

        <?php if (empty($complaints)): ?>
            <div class="empty-state">
                <p>No complaints submitted yet. <a href="submit_complaint.php" style="color:#e94560">Submit your first complaint</a>.</p>
            </div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Admin Remark</th>
                        <th>Date</th>
                        <th>Image</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaints as $i => $c): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <strong><?= htmlspecialchars($c['title']) ?></strong><br>
                            <span class="text-muted"><?= htmlspecialchars(substr($c['description'], 0, 60)) ?>...</span>
                        </td>
                        <td><?= htmlspecialchars($c['category_name']) ?></td>
                        <td><span class="priority-<?= $c['priority'] ?>"><?= ucfirst($c['priority']) ?></span></td>
                        <td>
                            <span class="badge badge-<?= $c['status'] ?>">
                                <?= str_replace('_', ' ', ucfirst($c['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($c['remark']): ?>
                                <div class="remark-box"><?= htmlspecialchars($c['remark']) ?></div>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-muted"><?= date('M j, Y', strtotime($c['created_at'])) ?></td>
                        <td>
                            <?php if ($c['image']): ?>
                                <a href="uploads/<?= htmlspecialchars($c['image']) ?>" target="_blank">
                                    <img src="uploads/<?= htmlspecialchars($c['image']) ?>" class="uploaded-img" alt="Attachment">
                                </a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>
<script src="assets/app.js"></script>
</body>
</html>
