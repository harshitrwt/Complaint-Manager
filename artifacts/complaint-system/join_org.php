<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'user') {
    header('Location: login.php?type=user'); exit;
}
require_once 'db.php';

// If user already has an org
$stmt = $pdo->prepare("SELECT org_id FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$u = $stmt->fetch();
if ($u && $u['org_id']) {
    header('Location: user_dashboard.php'); exit;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['org_id'])) {
    $orgId = (int)($_POST['org_id'] ?? 0);
    // Verify org exists
    $st = $pdo->prepare("SELECT id, name FROM organizations WHERE id = ?");
    $st->execute([$orgId]);
    $org = $st->fetch();
    if ($org) {
        $pdo->prepare("UPDATE users SET org_id = ? WHERE id = ?")->execute([$orgId, $_SESSION['user_id']]);
        $_SESSION['org_id'] = $orgId;
        header('Location: user_dashboard.php');
        exit;
    } else {
        $error = 'Organisation not found.';
    }
}

// Fetch all orgs
$orgs = $pdo->query("
    SELECT o.*, u.name AS admin_name,
           (SELECT COUNT(*) FROM users WHERE org_id = o.id) AS member_count,
           (SELECT COUNT(*) FROM complaints WHERE org_id = o.id) AS complaint_count
    FROM organizations o
    JOIN users u ON o.admin_id = u.id
    ORDER BY o.created_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Join Organisation - ComplaintMS</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .join-wrap {
            min-height: 100vh;
            background: #0f0f1a;
            padding: 50px 20px;
        }
        .join-inner {
            max-width: 720px;
            margin: 0 auto;
        }
        .join-header {
            text-align: center;
            margin-bottom: 36px;
        }
        .join-header h1 { color: #fff; font-size: 1.8rem; margin-bottom: 8px; }
        .join-header p { color: #777; font-size: 0.95rem; }
        .join-header .brand-link {
            color: #e94560; font-size: 1.1rem; font-weight: 700;
            text-decoration: none; display: block; margin-bottom: 24px;
        }

        .org-list { display: flex; flex-direction: column; gap: 14px; }

        .org-item {
            background: #1a1a2e;
            border: 1.5px solid #252540;
            border-radius: 14px;
            padding: 22px 26px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            transition: border-color 0.2s;
        }
        .org-item:hover { border-color: #3498db; }

        .org-info { flex: 1; }
        .org-name { color: #fff; font-size: 1.05rem; font-weight: 700; margin-bottom: 4px; }
        .org-meta { color: #666; font-size: 0.82rem; }
        .org-meta span { margin-right: 14px; }
        .org-desc { color: #888; font-size: 0.85rem; margin-top: 6px; }

        .join-btn {
            background: #3498db;
            color: #fff;
            padding: 9px 22px;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.2s;
        }
        .join-btn:hover { background: #2980b9; }

        .no-orgs {
            text-align: center;
            padding: 60px 20px;
            color: #555;
        }
        .no-orgs p { font-size: 1rem; }

        .search-bar {
            margin-bottom: 20px;
        }
        .search-bar input {
            width: 100%;
            padding: 12px 18px;
            background: #1a1a2e;
            border: 1.5px solid #252540;
            border-radius: 10px;
            color: #fff;
            font-size: 0.95rem;
        }
        .search-bar input::placeholder { color: #555; }
        .search-bar input:focus { outline: none; border-color: #3498db; }

        .org-code-tag {
            display: inline-block;
            background: rgba(52,152,219,0.1);
            color: #3498db;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-family: monospace;
            margin-left: 8px;
        }
    </style>
</head>
<body>
<div class="join-wrap">
    <div class="join-inner">
        <div class="join-header">
            <a href="welcome.php" class="brand-link">ComplaintMS</a>
            <h1>Join an Organisation</h1>
            <p>Select your organisation below to submit and track complaints.</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if (empty($orgs)): ?>
            <div class="no-orgs">
                <p style="color:#666">No organisations have been created yet.<br>Ask your admin to register and set up an organisation.</p>
                <a href="logout.php" style="color:#e94560;text-decoration:none;font-size:0.88rem;display:block;margin-top:20px;">← Back to Welcome</a>
            </div>
        <?php else: ?>
            <div class="search-bar">
                <input type="text" id="org-search" placeholder="Search organisations..." oninput="filterOrgs(this.value)">
            </div>
            <div class="org-list" id="org-list">
                <?php foreach ($orgs as $org): ?>
                <div class="org-item" data-name="<?= strtolower(htmlspecialchars($org['name'])) ?>">
                    <div class="org-info">
                        <div class="org-name">
                            <?= htmlspecialchars($org['name']) ?>
                            <span class="org-code-tag"><?= htmlspecialchars($org['code']) ?></span>
                        </div>
                        <?php if ($org['description']): ?>
                            <div class="org-desc"><?= htmlspecialchars($org['description']) ?></div>
                        <?php endif; ?>
                        <div class="org-meta" style="margin-top:6px;">
                            <span>👤 Admin: <?= htmlspecialchars($org['admin_name']) ?></span>
                            <span>👥 <?= $org['member_count'] ?> members</span>
                            <span>📋 <?= $org['complaint_count'] ?> complaints</span>
                        </div>
                    </div>
                    <form method="POST">
                        <input type="hidden" name="org_id" value="<?= $org['id'] ?>">
                        <button type="submit" class="join-btn">Join</button>
                    </form>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div style="text-align:center;margin-top:28px;">
            <a href="logout.php" style="color:#555;font-size:0.82rem;text-decoration:none;">Sign out</a>
        </div>
    </div>
</div>

<script>
function filterOrgs(q) {
    q = q.toLowerCase();
    document.querySelectorAll('.org-item').forEach(function(el) {
        el.style.display = el.dataset.name.includes(q) ? '' : 'none';
    });
}
</script>
</body>
</html>
