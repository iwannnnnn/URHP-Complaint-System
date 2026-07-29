<?php
// ============================================================
//   staff_dashboard.php — Live statistics from MySQL
// ============================================================
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$pdo = getDB();
$studentPdo = getStudentDB();

$total_active   = $pdo->query("
    SELECT COUNT(*) FROM Complaint c
    JOIN Status s ON c.Status_StatusID = s.StatusID
    WHERE s.StatusName NOT IN ('Completed','Rejected')
")->fetchColumn();

$total_resolved = $pdo->query("
    SELECT COUNT(*) FROM Complaint c
    JOIN Status s ON c.Status_StatusID = s.StatusID
    WHERE s.StatusName IN ('Completed','Rejected')
")->fetchColumn();

$total_high_urgency = $pdo->query("
    SELECT COUNT(*) FROM Complaint c
    JOIN UrgencyLevel ul ON c.UrgencyLevel_UrgencyID = ul.UrgencyID
    JOIN Status s ON c.Status_StatusID = s.StatusID
    WHERE ul.UrgName = 'High' AND s.StatusName NOT IN ('Completed','Rejected')
")->fetchColumn();

// Check student counts from the lecturer's database connection
$total_students = $studentPdo->query("SELECT COUNT(*) FROM students")->fetchColumn();

$name = $_SESSION['user_name'] ?? 'Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Dashboard — UiTM e-Aduan</title>
    <style>
        :root { --purple: #4A154B; --gold: #D4AF37; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        body {
            min-height: 100vh;
            background: linear-gradient(rgba(0,0,0,0.75), rgba(0,0,0,0.75)),
                        url('https://images.unsplash.com/photo-1497366216548-37526070297c?q=80&w=2069');
            background-size: cover; background-position: center; background-attachment: fixed;
            color: white; display: flex; flex-direction: column; align-items: center;
            padding-bottom: 40px;
        }
        .nav {
            background: rgba(0,0,0,0.5); backdrop-filter: blur(15px);
            padding: 20px 40px; display: flex; justify-content: space-between; align-items: center;
            border-radius: 50px; margin: 20px auto; width: 90%; border: 1px solid rgba(255,255,255,0.1);
        }
        .nav a { color: white; text-decoration: none; font-weight: 700; font-size: 13px; margin-left: 25px; transition: 0.3s; }
        .nav a:hover { color: var(--gold); }
        
        .welcome-section { text-align: center; margin-top: 60px; padding: 0 20px; width: 100%; max-width: 1200px; animation: fadeIn 0.8s ease; }
        h1 { font-size: 3rem; font-weight: 900; letter-spacing: -1px; margin-bottom: 8px; }
        
        .stats-grid { display: flex; gap: 25px; margin-top: 50px; flex-wrap: wrap; justify-content: center; width: 100%; }
        .stat-card {
            background: rgba(255,255,255,0.08); backdrop-filter: blur(20px);
            padding: 35px 30px; border-radius: 24px; border: 1px solid rgba(255,255,255,0.1);
            width: 220px; text-align: center; transition: 0.3s;
        }
        .stat-card:hover { transform: translateY(-8px); background: rgba(255,255,255,0.15); }
        .stat-card h3 { font-size: 11px; text-transform: uppercase; letter-spacing: 2px; opacity: 0.6; margin-bottom: 10px; }
        .stat-card .number { font-size: 48px; font-weight: 900; color: var(--gold); }
        .stat-card.danger .number { color: #ff4d4d; }
        
        .action-btn {
            display: inline-block; margin-top: 16px; padding: 10px 22px;
            background: var(--purple); color: white; text-decoration: none;
            border-radius: 50px; font-weight: bold; font-size: 12px; border: 1px solid var(--gold);
            transition: 0.2s;
        }
        .action-btn:hover { background: #5f1d61; }
        @keyframes fadeIn { from { opacity:0; transform:translateY(20px); } to { opacity:1; transform:translateY(0); } }

        /* ============================================================ */
        /* STAFF DASHBOARD METRICS RESPONSIVE ENGINE                    */
        /* ============================================================ */
        @media screen and (max-width: 768px) {
            .nav { flex-direction: column; gap: 15px; border-radius: 24px; padding: 20px; text-align: center; margin: 10px auto; }
            .nav div:last-child { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
            .nav a { margin-left: 10px; margin-right: 10px; font-size: 12px; }
            
            .welcome-section { margin-top: 30px; }
            h1 { font-size: 2rem; }
            
            .stats-grid { gap: 15px; margin-top: 30px; }
            .stat-card { width: calc(50% - 8px); min-width: 145px; padding: 25px 15px; border-radius: 16px; }
            .stat-card .number { font-size: 36px; }
            .action-btn { width: 100%; padding: 10px 5px; font-size: 11px; }
        }

        @media screen and (max-width: 380px) {
            .stats-grid { flex-direction: column; align-items: center; }
            .stat-card { width: 100%; }
        }
    </style>
</head>
<body>
    <nav class="nav">
        <div style="font-weight:900; letter-spacing:2px; color:var(--gold);">UiTM e-ADUAN STAFF</div>
        <div>
            <a href="staff_dashboard.php">DASHBOARD</a>
            <a href="staff_complaints.php">QUEUE</a>
            <a href="staff_history.php">HISTORY</a>
            <a href="login.php?logout=1" style="color:#ff4d4d;">LOGOUT</a>
        </div>
    </nav>

    <div class="welcome-section">
        <h1>Welcome, <?php echo htmlspecialchars($name); ?>.</h1>
        <p style="opacity:0.6;">Here is what's happening in the residency right now.</p>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Active Reports</h3>
                <div class="number"><?php echo $total_active; ?></div>
                <a href="staff_complaints.php" class="action-btn">View Queue</a>
            </div>
            <div class="stat-card danger">
                <h3>High Urgency</h3>
                <div class="number"><?php echo $total_high_urgency; ?></div>
                <a href="staff_complaints.php" class="action-btn" style="background:rgba(231,76,60,0.4); border-color:#ff4d4d;">Attend Now</a>
            </div>
            <div class="stat-card">
                <h3>Resolved Cases</h3>
                <div class="number"><?php echo $total_resolved; ?></div>
                <a href="staff_history.php" class="action-btn" style="background:rgba(255,255,255,0.15);">History</a>
            </div>
            <div class="stat-card">
                <h3>Registered Students</h3>
                <div class="number"><?php echo $total_students; ?></div>
            </div>
        </div>
    </div>
</body>
</html>