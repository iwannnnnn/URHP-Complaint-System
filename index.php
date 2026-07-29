<?php
// ============================================================
//   index.php — Role-based portal hub
// ============================================================
session_start();

if (!isset($_SESSION['user_role'])) {
    header("Location: login.php");
    exit();
}

$role = $_SESSION['user_role'];
$name = $_SESSION['user_name'] ?? 'User';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UiTM Raub Maintenance Portal</title>
    <style>
        :root { --uitm-purple: #4A154B; --uitm-gold: #D4AF37; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        body {
            min-height: 100vh; background: #120314; color: white;
            display: flex; align-items: center; justify-content: center;
            padding: 20px; 
        }
        .portal-card {
            background: rgba(255, 255, 255, 0.04); backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 24px;
            padding: 50px 40px; text-align: center; max-width: 500px; width: 100%;
            box-shadow: 0 30px 60px rgba(0,0,0,0.4);
        }
        h1 { font-size: 28px; font-weight: 800; color: var(--uitm-gold); letter-spacing: 1px; margin-bottom: 8px; }
        p  { font-size: 14px; opacity: 0.7; margin-bottom: 40px; }
        .role-btn {
            display: block; width: 100%; padding: 18px; margin-bottom: 15px;
            border-radius: 14px; border: 2px solid var(--uitm-gold);
            background: var(--uitm-purple); color: white; font-weight: bold;
            font-size: 16px; text-decoration: none; transition: 0.3s; text-align: center;
        }
        .role-btn:hover { background: #5f1d61; transform: translateY(-2px); box-shadow: 0 10px 20px rgba(74,21,75,0.5); }
        .logout-link { display: inline-block; margin-top: 15px; color: #ff4d4d; font-size: 13px; text-decoration: none; opacity: 0.8; }
        .logout-link:hover { opacity: 1; text-decoration: underline; }

        @media screen and (max-width: 480px) {
            .portal-card {
                padding: 35px 20px; 
                border-radius: 20px;
            }
            h1 { font-size: 24px; }
            p { font-size: 13px; margin-bottom: 30px; }
            .role-btn { padding: 15px; font-size: 14px; border-radius: 10px; }
        }
    </style>
</head>
<body>
    <div class="portal-card">
        <div style="font-size: 50px; margin-bottom: 15px;">🏛️</div>
        <h1>UiTM e-Aduan</h1>
        <p>Kampus Raub Maintenance Management System</p>

        <?php if ($role === 'student'): ?>
            <p style="margin-top:-25px; margin-bottom:25px; font-style:italic; color:var(--uitm-gold);">
                Logged in as Student — <?php echo htmlspecialchars($name); ?>
            </p>
            <a href="complaints.php" class="role-btn">ENTER STUDENT PORTAL</a>
        <?php elseif ($role === 'staff'): ?>
            <p style="margin-top:-25px; margin-bottom:25px; font-style:italic; color:var(--uitm-gold);">
                Logged in as Staff — <?php echo htmlspecialchars($name); ?>
            </p>
            <a href="staff_dashboard.php" class="role-btn">ENTER STAFF PANEL</a>
        <?php endif; ?>

        <a href="login.php?logout=1" class="logout-link">Switch Account / Logout</a>
    </div>
</body>
</html>