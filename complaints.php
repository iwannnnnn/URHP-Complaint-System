
<?php
// ============================================================
//   complaints.php — Student complaint submission & tracking
// ============================================================
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header("Location: login.php");
    exit();
}

$pdo        = getDB(); // This now correctly connects to db_eaduan
$student_id = $_SESSION['user_id'];

// ── Pull lookup data ─────────────────────────────────────────
$categories = $pdo->query("SELECT CategoryID, CategoryName FROM Category ORDER BY CategoryName")->fetchAll();
$statuses   = $pdo->query("SELECT StatusID, StatusName FROM Status ORDER BY StatusID")->fetchAll();
$urgencies  = $pdo->query("SELECT UrgencyID, UrgName FROM UrgencyLevel ORDER BY UrgencyID")->fetchAll();

// ── Handle new complaint submission ─────────────────────────
$success_msg = '';
$error_msg   = '';

if (isset($_POST['submit_report'])) {
    $photo_path = null;

    if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] == 0) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
        $filename    = rand(100, 999) . '_' . basename($_FILES['photo']['name']);
        $target_file = $target_dir . $filename;
        if (move_uploaded_file($_FILES['photo']['tmp_name'], $target_file)) {
            $photo_path = $target_file;
        }
    }

    $cat_id     = (int)$_POST['cat'];
    $block      = trim($_POST['block']);
    $room       = trim($_POST['room']);
    $desc       = trim($_POST['desc']);
    $sub_date   = date('Y-m-d H:i:s');

    $default_status  = $statuses[0]['StatusID']  ?? 1;
    $default_urgency = $urgencies[0]['UrgencyID'] ?? 1;

    $full_desc = "[$block – $room] " . ($desc ?: "No description provided.");

    // Note: Assuming your Complaint table schema column holds the combined location & text within its description target field.
    // If your production database separates description fields or uses a plain content body text string, pass $full_desc into your insert text parameter column.
    $stmt = $pdo->prepare("
        INSERT INTO Complaint
            (PhotoPath, SubDate, Student_StudentID, Category_CategoryID, Status_StatusID, UrgencyLevel_UrgencyID)
        VALUES
            (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$photo_path, $sub_date, $student_id, $cat_id, $default_status, $default_urgency]);

    $ticket_id = $pdo->lastInsertId();
    $pdo->prepare("
        INSERT INTO ComplaintHistory (ChangeDate, Complaint_TicketID)
        VALUES (?, ?)
    ")->execute([$sub_date, $ticket_id]);

    $success_msg = "✅ Complaint submitted successfully! Ticket #" . str_pad($ticket_id, 4, '0', STR_PAD_LEFT);
}

// ── Fetch this student's complaints ──────────────────────────
$stmt = $pdo->prepare("
    SELECT
        c.TicketID,
        c.PhotoPath,
        c.SubDate,
        c.ResDate,
        cat.CategoryName,
        s.StatusName,
        ul.UrgName
    FROM Complaint c
    JOIN Category     cat ON c.Category_CategoryID    = cat.CategoryID
    JOIN Status       s   ON c.Status_StatusID        = s.StatusID
    JOIN UrgencyLevel ul  ON c.UrgencyLevel_UrgencyID = ul.UrgencyID
    WHERE c.Student_StudentID = ?
    ORDER BY c.SubDate DESC
");
$stmt->execute([$student_id]);
$all_complaints = $stmt->fetchAll();

$active_list  = [];
$history_list = [];
foreach ($all_complaints as $c) {
    if (in_array($c['StatusName'], ['Completed', 'Rejected'])) {
        $history_list[] = $c;
    } else {
        $active_list[] = $c;
    }
}

function parseLocation(string $desc): array {
    if (preg_match('/^\[(.+?) – (.+?)\]/', $desc, $m)) {
        return ['block' => $m[1], 'room' => $m[2], 'desc' => trim(substr($desc, strlen($m[0])))];
    }
    return ['block' => 'N/A', 'room' => 'N/A', 'desc' => $desc];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UiTM Student Portal</title>
    <style>
        :root { --purple: #4A154B; --gold: #D4AF37; --glass: rgba(255, 255, 255, 0.05); }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        body {
            min-height: 100vh; background: #120314; color: white;
            background: linear-gradient(rgba(18,3,20,0.85), rgba(18,3,20,0.85)),
                        url('https://images.unsplash.com/photo-1523050854058-8df90110c9f1?q=80&w=2070');
            background-size: cover; background-attachment: fixed;
        }
        .nav {
            background: rgba(74,21,75,0.3); backdrop-filter: blur(15px);
            padding: 20px 40px; display: flex; justify-content: space-between; align-items: center;
            border-radius: 50px; margin: 20px auto; width: 90%; border: 1px solid rgba(212,175,55,0.2);
        }
        .nav a { color: white; text-decoration: none; font-weight: bold; margin-left: 20px; font-size: 13px; }
        .nav a:hover { color: var(--gold); }
        
        .menu-container { display: flex; justify-content: center; gap: 40px; margin-top: 80px; padding: 0 20px; }
        .circle-option { text-align: center; cursor: pointer; transition: 0.3s; }
        .circle-option:hover { transform: scale(1.05); }
        .circle-icon {
            width: 130px; height: 130px; border-radius: 50%; background: var(--glass);
            border: 1px solid rgba(255,255,255,0.1); display: flex; align-items: center;
            justify-content: center; font-size: 40px; margin-bottom: 12px;
        }
        .circle-option:hover .circle-icon { border-color: var(--gold); box-shadow: 0 0 25px rgba(212,175,55,0.2); }
        
        .glass-box {
            display: none; max-width: 850px; margin: 40px auto; width: 90%;
            background: var(--glass); backdrop-filter: blur(25px);
            padding: 40px; border-radius: 24px; border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 20px 50px rgba(0,0,0,0.5);
        }
        label { display: block; font-size: 11px; letter-spacing: 1px; color: var(--gold); margin-bottom: 6px; font-weight: bold; text-transform: uppercase; }
        input, select, textarea { width: 100%; padding: 14px; margin-bottom: 20px; border-radius: 10px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.4); color: white; outline: none; font-size: 14px; }
        input:focus, select:focus, textarea:focus { border-color: var(--gold); }
        select option { background: #1a0a1e; }
        
        .loc-row { display: flex; gap: 20px; }
        .btn-uitm { background: var(--purple); color: white; border: 2px solid var(--gold); padding: 16px; border-radius: 50px; font-weight: bold; cursor: pointer; text-transform: uppercase; width: 100%; transition: 0.3s; display: block; font-size: 13px; letter-spacing: 0.5px; }
        .btn-uitm:hover { background: #5f1d61; transform: translateY(-1px); }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; font-size: 11px; opacity: 0.5; text-transform: uppercase; border-bottom: 1px solid rgba(255,255,255,0.1); color: var(--gold); }
        td { padding: 15px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 14px; }
        .status-pill { padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 800; border: 1px solid var(--gold); color: white; background: rgba(212,175,55,0.25); display: inline-block; text-transform: uppercase; }
        
        .back-btn { background: none; border: none; color: white; cursor: pointer; margin-bottom: 15px; font-size: 12px; opacity: 0.6; font-weight: bold; letter-spacing: 0.5px; }
        .back-btn:hover { opacity: 1; color: var(--gold); }
        .success-msg { background: rgba(46,204,113,0.15); border: 1px solid #2ecc71; color: #2ecc71; padding: 12px 18px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; }

        /* ============================================================ */
        /* COMPLAINTS PORTAL RESPONSIVE ENGINE                          */
        /* ============================================================ */
        @media screen and (max-width: 768px) {
            .nav { flex-direction: column; gap: 15px; border-radius: 24px; padding: 20px; text-align: center; margin: 10px auto; }
            .nav a { margin: 5px 10px; display: inline-block; }
            
            .menu-container { flex-direction: column; align-items: center; gap: 25px; margin-top: 30px; }
            .circle-icon { width: 110px; height: 110px; font-size: 32px; margin-bottom: 8px; }
            
            .glass-box { padding: 20px; border-radius: 16px; margin: 20px auto; }
            .loc-row { flex-direction: column; gap: 0; }
            
            /* Core Data Table Unpack Layout Rules */
            table, thead, tbody, th, td, tr { display: block; width: 100%; }
            thead { display: none; }
            
            tbody tr { 
                background: rgba(255,255,255,0.02); 
                border: 1px solid rgba(255,255,255,0.05); 
                border-radius: 12px; 
                padding: 15px; 
                margin-bottom: 15px;
            }
            
            td { text-align: left; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.03); }
            td:last-child { border-bottom: none; }
            
            td::before {
                content: attr(data-label);
                display: block;
                font-size: 10px;
                text-transform: uppercase;
                letter-spacing: 1px;
                opacity: 0.4;
                margin-bottom: 4px;
                color: var(--gold);
            }
        }
    </style>
</head>
<body>
    <nav class="nav">
        <div style="font-weight:900; color:var(--gold);">UiTM ADUAN — <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></div>
        <div>
            <a href="index.php">HOME MENU</a>
            <a href="login.php?logout=1" style="color:#ff4d4d;">LOGOUT</a>
        </div>
    </nav>

    <div id="mainMenu" class="menu-container">
        <div class="circle-option" onclick="openSection('formBox')"><div class="circle-icon">📝</div><p>REPORT ISSUE</p></div>
        <div class="circle-option" onclick="openSection('activeBox')"><div class="circle-icon">⏳</div><p>TRACK ACTIVE</p></div>
        <div class="circle-option" onclick="openSection('historyBox')"><div class="circle-icon">📚</div><p>HISTORY</p></div>
    </div>

    <div id="formBox" class="glass-box" <?php if ($success_msg) echo 'style="display:block;"'; ?>>
        <button class="back-btn" onclick="closeAll()">← BACK</button>
        <h2 style="color:var(--gold); margin-bottom:20px;">Log New Maintenance Request</h2>

        <?php if ($success_msg): ?>
            <div class="success-msg"><?php echo htmlspecialchars($success_msg); ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <label>Issue Category</label>
            <select name="cat">
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo $cat['CategoryID']; ?>"><?php echo htmlspecialchars($cat['CategoryName']); ?></option>
                <?php endforeach; ?>
            </select>

            <div class="loc-row">
                <div style="flex:1;">
                    <label>Residential College (Kampus Raub)</label>
                    <select name="block">
                        <option value="Kolej Mat Kilau">Kolej Mat Kilau</option>
                        <option value="Kolej Tun Teja 1">Kolej Tun Teja 1</option>
                        <option value="Kolej Tun Teja 2">Kolej Tun Teja 2</option>
                    </select>
                </div>
                <div style="flex:1;">
                    <label>Floor / House Number / Room</label>
                    <input type="text" name="room" placeholder="e.g. Floor 7, Room 9i/02" required>
                </div>
            </div>

            <label>Detailed Description (Optional)</label>
            <textarea name="desc" style="resize:none; min-height:90px;" placeholder="Describe what needs repair..."></textarea>

            <label>Photo Attachment (Optional)</label>
            <input type="file" name="photo" accept="image/*">

            <button type="submit" name="submit_report" class="btn-uitm">Submit Request</button>
        </form>
    </div>

    <div id="activeBox" class="glass-box">
        <button class="back-btn" onclick="closeAll()">← BACK</button>
        <h2 style="color:var(--gold); margin-bottom:25px;">Your Ongoing Maintenance Requests</h2>
        <table>
            <thead>
                <tr><th>Ticket</th><th>Details</th><th>Submitted On</th><th>Urgency</th><th>Current Status</th></tr>
            </thead>
            <tbody>
                <?php if (empty($active_list)): ?>
                    <tr><td colspan="5" style="text-align:center; opacity:0.4; padding:30px;">No active requests found.</td></tr>
                <?php else: foreach ($active_list as $c): ?>
                    <tr>
                        <td data-label="Ticket" style="font-family:monospace; font-weight: bold; color: var(--gold);">#<?php echo str_pad($c['TicketID'], 4, '0', STR_PAD_LEFT); ?></td>
                        <td data-label="Details">
                            <strong><?php echo htmlspecialchars($c['CategoryName']); ?></strong><br>
                            <?php if ($c['PhotoPath']): ?>
                                <small style="color:var(--gold); font-size:11px;">📎 Photo attached</small>
                            <?php endif; ?>
                        </td>
                        <td data-label="Submitted On"><?php echo date('d/m/Y H:i', strtotime($c['SubDate'])); ?></td>
                        <td data-label="Urgency"><?php echo htmlspecialchars($c['UrgName']); ?></td>
                        <td data-label="Current Status"><span class="status-pill"><?php echo htmlspecialchars($c['StatusName']); ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <div id="historyBox" class="glass-box">
        <button class="back-btn" onclick="closeAll()">← BACK</button>
        <h2 style="color:var(--gold); margin-bottom:25px;">Resolution Archive</h2>
        <table>
            <thead>
                <tr><th>Ticket</th><th>Category</th><th>Timeline</th><th>Outcome</th></tr>
            </thead>
            <tbody>
                <?php if (empty($history_list)): ?>
                    <tr><td colspan="4" style="text-align:center; opacity:0.4; padding:30px;">Archive log empty.</td></tr>
                <?php else: foreach ($history_list as $h):
                    $is_rej  = ($h['StatusName'] === 'Rejected');
                    $color   = $is_rej ? '#e74c3c' : '#2ecc71';
                    $bg      = $is_rej ? 'rgba(231,76,60,0.2)' : 'rgba(46,204,113,0.2)';
                ?>
                    <tr>
                        <td data-label="Ticket" style="font-family:monospace; font-weight: bold; color: var(--gold);">#<?php echo str_pad($h['TicketID'], 4, '0', STR_PAD_LEFT); ?></td>
                        <td data-label="Category"><strong><?php echo htmlspecialchars($h['CategoryName']); ?></strong></td>
                        <td data-label="Timeline" style="font-size:12px;">
                            📥 <?php echo date('d/m/Y H:i', strtotime($h['SubDate'])); ?><br>
                            🏁 <?php echo $h['ResDate'] ? date('d/m/Y H:i', strtotime($h['ResDate'])) : 'N/A'; ?>
                        </td>
                        <td data-label="Outcome">
                            <span class="status-pill" style="color:<?php echo $color; ?>; border-color:<?php echo $color; ?>; background:<?php echo $bg; ?>;">
                                <?php echo htmlspecialchars($h['StatusName']); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <script>
        function openSection(id) {
            ['mainMenu','formBox','activeBox','historyBox'].forEach(s => {
                document.getElementById(s).style.display = 'none';
            });
            document.getElementById(id).style.display = 'block';
        }
        
        function closeAll() {
            document.getElementById('mainMenu').style.display = 'flex';
            ['formBox','activeBox','historyBox'].forEach(s => {
                document.getElementById(s).style.display = 'none';
            });
        }
    </script>
</body>
</html>