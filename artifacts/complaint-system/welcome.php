<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ComplaintMS — Welcome</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        .welcome-page {
            min-height: 100vh;
            background: #0f0f1a;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .welcome-logo {
            color: #fff;
            font-size: 1.8rem;
            font-weight: 800;
            letter-spacing: 1px;
            margin-bottom: 8px;
            text-align: center;
        }

        .welcome-logo span { color: #e94560; }

        .welcome-tagline {
            color: #888;
            font-size: 0.95rem;
            text-align: center;
            margin-bottom: 52px;
        }

        .welcome-title {
            color: #fff;
            font-size: 1.3rem;
            font-weight: 600;
            text-align: center;
            margin-bottom: 32px;
        }

        .role-cards {
            display: flex;
            gap: 24px;
            flex-wrap: wrap;
            justify-content: center;
            width: 100%;
            max-width: 680px;
        }

        .role-card {
            background: #1a1a2e;
            border: 1.5px solid #2a2a45;
            border-radius: 18px;
            padding: 40px 36px;
            flex: 1;
            min-width: 240px;
            max-width: 300px;
            text-align: center;
            text-decoration: none;
            cursor: pointer;
            transition: border-color 0.2s, transform 0.2s, background 0.2s;
            display: flex;
            flex-direction: column;
            align-items: center;
        }

        .role-card:hover {
            border-color: #e94560;
            transform: translateY(-4px);
            background: #1f1f38;
        }

        .role-icon {
            width: 64px;
            height: 64px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            font-size: 1.8rem;
        }

        .role-icon.user-icon { background: rgba(52, 152, 219, 0.15); }
        .role-icon.admin-icon { background: rgba(233, 69, 96, 0.15); }

        .role-title {
            color: #fff;
            font-size: 1.15rem;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .role-desc {
            color: #888;
            font-size: 0.85rem;
            line-height: 1.6;
            margin-bottom: 24px;
        }

        .role-btn {
            display: inline-block;
            padding: 9px 24px;
            border-radius: 8px;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            transition: background 0.2s;
        }

        .role-btn.user { background: #3498db; color: #fff; }
        .role-btn.user:hover { background: #2980b9; }
        .role-btn.admin { background: #e94560; color: #fff; }
        .role-btn.admin:hover { background: #c73652; }

        .welcome-footer {
            margin-top: 48px;
            color: #555;
            font-size: 0.82rem;
            text-align: center;
        }

        .welcome-footer a { color: #888; text-decoration: none; }
        .welcome-footer a:hover { color: #e94560; }
    </style>
</head>
<body>
<div class="welcome-page">
    <div class="welcome-logo">Complaint<span>MS</span></div>
    <p class="welcome-tagline">Submit, track, and resolve complaints — all in one place</p>

    <p class="welcome-title">Who are you?</p>

    <div class="role-cards">
        <div class="role-card">
            <div class="role-icon user-icon">👤</div>
            <div class="role-title">I'm a User</div>
            <p class="role-desc">Join an organisation and submit complaints. Track the status of your issues in real time.</p>
            <a href="login.php?type=user" class="role-btn user">Sign In as User</a>
            <div style="margin-top:10px;">
                <a href="register.php?type=user" style="color:#888;font-size:0.8rem;text-decoration:none;">New here? Register</a>
            </div>
        </div>

        <div class="role-card">
            <div class="role-icon admin-icon">🛡️</div>
            <div class="role-title">I'm an Admin</div>
            <p class="role-desc">Create and manage your organisation. Review and respond to all incoming complaints.</p>
            <a href="login.php?type=admin" class="role-btn admin">Sign In as Admin</a>
            <div style="margin-top:10px;">
                <a href="register.php?type=admin" style="color:#888;font-size:0.8rem;text-decoration:none;">New? Create an org</a>
            </div>
        </div>
    </div>

    <div class="welcome-footer">
        ComplaintMS &mdash; Secure complaint tracking for teams
    </div>
</div>
</body>
</html>
