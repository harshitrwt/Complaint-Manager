<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php?type=admin'); exit;
}
require_once 'db.php';

$adminId   = $_SESSION['user_id'];
$adminName = $_SESSION['user_name'];

// Get admin's org
$stOrg = $pdo->prepare("SELECT * FROM organizations WHERE admin_id = ?");
$stOrg->execute([$adminId]);
$org = $stOrg->fetch();

if (!$org) {
    header('Location: create_org.php'); exit;
}

$orgId   = $org['id'];
$orgName = $org['name'];
$_SESSION['org_id'] = $orgId;

// Flash messages
$flashSuccess = $_SESSION['flash_success'] ?? '';
$flashError   = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_success'], $_SESSION['flash_error']);

// Filters
$filterStatus   = $_GET['status'] ?? '';
$filterPriority = $_GET['priority'] ?? '';
$filterCategory = $_GET['category'] ?? '';
$search         = trim($_GET['search'] ?? '');

// Org stats
$total      = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE org_id = ?");
$total->execute([$orgId]); $total = $total->fetchColumn();

$pending = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE org_id=? AND status='pending'");
$pending->execute([$orgId]); $pending = $pending->fetchColumn();

$inProgress = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE org_id=? AND status='in_progress'");
$inProgress->execute([$orgId]); $inProgress = $inProgress->fetchColumn();

$resolved = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE org_id=? AND status='resolved'");
$resolved->execute([$orgId]); $resolved = $resolved->fetchColumn();

$memberCount = $pdo->prepare("SELECT COUNT(*) FROM users WHERE org_id = ?");
$memberCount->execute([$orgId]); $memberCount = $memberCount->fetchColumn();

// Categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Build query
$where  = ["c.org_id = ?"];
$params = [$orgId];

if ($filterStatus) { $where[] = "c.status = ?"; $params[] = $filterStatus; }
if ($filterPriority) { $where[] = "c.priority = ?"; $params[] = $filterPriority; }
if ($filterCategory) { $where[] = "c.category_id = ?"; $params[] = $filterCategory; }
if ($search) {
    $where[] = "(c.title LIKE ? OR u.name LIKE ? OR c.description LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare("
    SELECT c.*, u.name AS user_name, u.email AS user_email, cat.name AS category_name
    FROM complaints c
    JOIN users u ON c.user_id = u.id
    JOIN categories cat ON c.category_id = cat.id
    $whereSQL
    ORDER BY c.created_at DESC
");
$stmt->execute($params);
$complaints = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - ComplaintMS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .filter-bar { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:20px; }
        .filter-bar input, .filter-bar select { padding:8px 12px; border:1.5px solid #ddd; border-radius:8px; font-size:0.88rem; background:#fafafa; }
        .filter-bar input:focus, .filter-bar select:focus { outline:none; border-color:#e94560; }
        .org-info-bar {
            display:flex; align-items:center; gap:12px; margin-bottom:6px;
        }
        .org-tag {
            background:#ffeaea; color:#e94560; padding:3px 12px; border-radius:20px;
            font-size:0.78rem; font-weight:700; letter-spacing:0.5px;
        }
    </style>
</head>
<body>
<nav>
    <a href="admin_dashboard.php" class="brand">ComplaintMS</a>
    <div class="nav-links">
        <span style="color:#888;font-size:0.82rem;padding:8px 4px;"><?= htmlspecialchars($orgName) ?></span>
        <a href="admin_dashboard.php">Complaints</a>
        <a href="logout.php">Logout</a>
    </div>
</nav>

<div class="container-wide">
    <div class="welcome-bar" style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div>
            <div class="org-info-bar">
                <span class="org-tag">ADMIN</span>
                <h2 style="margin:0;color:#fff;font-size:1.1rem;"><?= htmlspecialchars($orgName) ?></h2>
            </div>
            <p style="margin-top:4px;">Welcome, <?= htmlspecialchars($adminName) ?> &mdash; <?= $memberCount ?> member<?= $memberCount != 1 ? 's' : '' ?> in your org</p>
            <p style="font-size:0.78rem;color:#666;margin-top:2px;">Org Code: <strong style="color:#e94560;font-family:monospace"><?= htmlspecialchars($org['code']) ?></strong></p>
        </div>
        <div>
            <button onclick="openModal('deleteOrgModal')"
                    class="btn btn-sm"
                    style="background:#c0392b;color:#fff;border:none;padding:8px 18px;font-size:0.82rem;cursor:pointer;">
                Delete Organisation
            </button>
        </div>
    </div>

    <?php if ($flashSuccess): ?>
        <div class="alert alert-success"><?= htmlspecialchars($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div class="alert alert-error"><?= htmlspecialchars($flashError) ?></div>
    <?php endif; ?>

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
        <h2>All Complaints — <?= htmlspecialchars($orgName) ?></h2>

        <form method="GET" class="filter-bar">
            <input type="text" name="search" placeholder="Search title / user..." value="<?= htmlspecialchars($search) ?>">
            <select name="status">
                <option value="">All Statuses</option>
                <option value="pending" <?= $filterStatus==='pending' ? 'selected':'' ?>>Pending</option>
                <option value="in_progress" <?= $filterStatus==='in_progress' ? 'selected':'' ?>>In Progress</option>
                <option value="resolved" <?= $filterStatus==='resolved' ? 'selected':'' ?>>Resolved</option>
            </select>
            <select name="priority">
                <option value="">All Priorities</option>
                <option value="low" <?= $filterPriority==='low' ? 'selected':'' ?>>Low</option>
                <option value="medium" <?= $filterPriority==='medium' ? 'selected':'' ?>>Medium</option>
                <option value="high" <?= $filterPriority==='high' ? 'selected':'' ?>>High</option>
            </select>
            <select name="category">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $filterCategory==$cat['id'] ? 'selected':'' ?>><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-secondary btn-sm">Filter</button>
            <a href="admin_dashboard.php" class="btn btn-sm" style="background:#eee;color:#333;">Clear</a>
        </form>

        <?php if (empty($complaints)): ?>
            <div class="empty-state"><p>No complaints found.</p></div>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>User</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Remark</th>
                        <th>Date</th>
                        <th>Image</th>
                        <th>Update</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($complaints as $i => $c): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td>
                            <strong><?= htmlspecialchars($c['user_name']) ?></strong><br>
                            <span class="text-muted"><?= htmlspecialchars($c['user_email']) ?></span>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($c['title']) ?></strong><br>
                            <span class="text-muted"><?= htmlspecialchars(substr($c['description'], 0, 50)) ?>...</span>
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
                                <div class="remark-box"><?= htmlspecialchars(substr($c['remark'], 0, 60)) ?><?= strlen($c['remark'])>60?'...':'' ?></div>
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
                        <td>
                            <button onclick="openUpdateModal(<?= $c['id'] ?>, '<?= $c['status'] ?>', <?= htmlspecialchars(json_encode($c['remark'] ?? ''), ENT_QUOTES) ?>)"
                                    class="btn btn-primary btn-sm">Update</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Update Status Modal -->
<div class="modal-overlay" id="updateModal">
    <div class="modal-box" style="position:relative">
        <h2 style="margin-bottom:6px;">Update Complaint</h2>
        <p style="color:#888;font-size:0.85rem;margin-bottom:20px;">Change the status and optionally add a remark visible to the user.</p>
        <form method="POST" action="update_status.php">
            <input type="hidden" name="id" id="update-id">
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="update-status" style="width:100%;padding:10px 12px;border:1.5px solid #ddd;border-radius:8px;font-size:0.95rem;background:#fafafa;">
                    <option value="pending">Pending</option>
                    <option value="in_progress">In Progress</option>
                    <option value="resolved">Resolved</option>
                </select>
            </div>
            <div class="form-group">
                <label>Admin Remark <span style="color:#999;font-weight:400">(optional)</span></label>
                <textarea name="remark" id="update-remark" placeholder="Add a note or response visible to the user..." style="min-height:90px;"></textarea>
            </div>
            <div style="display:flex; gap:10px; margin-top:8px;">
                <button type="submit" class="btn btn-primary" style="flex:1;">Save Changes</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('updateModal')" style="flex:1;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Org Confirmation Modal -->
<div class="modal-overlay" id="deleteOrgModal">
    <div class="modal-box" style="position:relative;max-width:420px;">
        <h2 style="color:#c0392b;margin-bottom:8px;">Delete Organisation</h2>
        <p style="color:#555;font-size:0.9rem;margin-bottom:6px;">
            This will permanently delete <strong><?= htmlspecialchars($orgName) ?></strong> and all associated data:
        </p>
        <ul style="color:#555;font-size:0.88rem;margin:8px 0 20px 20px;line-height:1.8;">
            <li>All complaints submitted under this org</li>
            <li>All member associations (members will be unlinked)</li>
        </ul>
        <p style="background:#fff3f3;border:1px solid #f5c6c6;border-radius:8px;padding:10px 14px;color:#c0392b;font-size:0.85rem;font-weight:600;">
            This action cannot be undone.
        </p>
        <form method="POST" action="delete_org.php" style="margin-top:20px;">
            <input type="hidden" name="confirm" value="yes">
            <div style="display:flex; gap:10px;">
                <button type="submit" class="btn btn-sm" style="flex:1;background:#c0392b;color:#fff;padding:10px;">Yes, Delete Everything</button>
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteOrgModal')" style="flex:1;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script src="assets/app.js"></script>
</body>
</html>
