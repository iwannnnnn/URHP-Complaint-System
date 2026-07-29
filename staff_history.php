<?php
// ============================================================
//   staff_history.php — Resolved/rejected complaint archive
// ============================================================
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$pdo = getDB();

// FIX: Removed the explicit hardcoded schema prefix "db_eaduan." to respect cross-database targeting
$history_archive = $pdo->query("
    SELECT
        c.TicketID,
        c.PhotoPath,
        c.SubDate,
        c.ResDate,
        s2.studentname  AS StudentName,
        s2.studentno    AS StudentNo,
        cat.CategoryName,
        st.StatusName,
        ul.UrgName
    FROM Complaint c
    JOIN Category      cat ON c.Category_CategoryID    = cat.CategoryID
    JOIN Status        st  ON c.Status_StatusID        = st.StatusID
    JOIN UrgencyLevel  ul  ON c.UrgencyLevel_UrgencyID = ul.UrgencyID
    LEFT JOIN dbstudentsphg.students s2  ON c.Student_StudentID = s2.studentno
    WHERE st.StatusName IN ('Completed', 'Rejected')
    ORDER BY c.ResDate DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UiTM Staff History Archive</title>
    <style>
        :root { --purple: #4A154B; --gold: #D4AF37; --glass: rgba(255,255,255,0.04); }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        body { background: #120314; color: white; min-height: 100vh; padding-bottom: 30px; }
        
        /* Unified navigation bar design with staff_dashboard */
        .nav { background: rgba(0,0,0,0.5); backdrop-filter: blur(15px); padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; border-radius: 50px; margin: 20px auto; width: 90%; border: 1px solid rgba(255,255,255,0.1); }
        .nav a { color: white; text-decoration: none; font-weight: 700; font-size: 13px; margin-left: 25px; transition: 0.3s; }
        .nav a:hover { color: var(--gold); }
        
        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; width: 100%; }
        .glass-card { background: var(--glass); backdrop-filter: blur(25px); border-radius: 20px; padding: 40px; border: 1px solid rgba(255,255,255,0.05); }
        h2 { margin-bottom: 30px; color: var(--gold); font-weight: 800; }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; opacity: 0.5; font-size: 11px; text-transform: uppercase; border-bottom: 1px solid rgba(255,255,255,0.1); color: var(--gold); }
        td { padding: 16px 12px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 14px; }
        
        .badge { padding: 4px 12px; border-radius: 20px; font-size: 10px; font-weight: 800; text-transform: uppercase; border: 1px solid; display: inline-block; }
        .photo-link { display: inline-flex; align-items: center; gap: 4px; color: #3498db; font-size: 11px; margin-top: 8px; font-weight: bold; cursor: pointer; }
        .photo-link:hover { text-decoration: underline; color: #5dade2; }
        
        .img-modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(18,3,20,0.9); backdrop-filter: blur(10px); justify-content: center; align-items: center; }
        .modal-wrapper { position: relative; max-width: 85%; max-height: 85%; background: rgba(255,255,255,0.03); padding: 10px; border-radius: 12px; border: 1px solid rgba(214,175,55,0.3); box-shadow: 0 20px 60px rgba(0,0,0,0.7); display: flex; justify-content: center; }
        .modal-content { max-width: 100%; max-height: 80vh; border-radius: 6px; object-fit: contain; }
        .close-modal { position: absolute; top: -45px; right: 0; color: #fff; font-size: 35px; font-weight: bold; cursor: pointer; }
        .close-modal:hover { color: var(--gold); }

        /* ============================================================ */
        /* DATA ARCHIVE RESPONSIVE TABULAR ENGINE                       */
        /* ============================================================ */
        @media screen and (max-width: 768px) {
            .nav { flex-direction: column; gap: 15px; border-radius: 24px; padding: 20px; text-align: center; margin: 10px auto; }
            .nav div:last-child { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
            .nav a { margin-left: 10px; margin-right: 10px; font-size: 12px; }
            
            .container { margin: 15px auto; }
            .glass-card { padding: 20px; border-radius: 16px; }
            h2 { font-size: 20px; margin-bottom: 20px; }
            
            table, thead, tbody, th, td, tr { display: block; width: 100%; }
            thead { display: none; }
            
            tr { 
                background: rgba(255,255,255,0.02); 
                margin-bottom: 15px; 
                padding: 15px; 
                border-radius: 12px; 
                border: 1px solid rgba(255,255,255,0.05); 
            }
            td { 
                text-align: left; 
                padding: 8px 0; 
                border-bottom: none; 
                font-size: 13px;
            }
            
            td::before {
                content: attr(data-label);
                display: block;
                font-size: 10px;
                text-transform: uppercase;
                color: var(--gold);
                opacity: 0.5;
                font-weight: bold;
                letter-spacing: 0.5px;
                margin-bottom: 3px;
            }
            td:empty { display: none; }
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

    <div class="container">
        <div class="glass-card">
            <h2>System Resolution History <span style="font-size:14px; opacity:0.5;">(<?php echo count($history_archive); ?> records)</span></h2>
            <table>
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Category & Student</th>
                        <th>Lifespan Timeline</th>
                        <th>Urgency</th>
                        <th>Outcome</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history_archive)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:40px; opacity:0.3;">Archive empty. No completed tasks yet.</td></tr>
                    <?php else: foreach ($history_archive as $h):
                        $is_rej = ($h['StatusName'] === 'Rejected');
                        $color  = $is_rej ? '#e74c3c' : '#2ecc71';
                        $bg     = $is_rej ? 'rgba(231,76,60,0.15)' : 'rgba(46,204,113,0.15)';
                    ?>
                        <tr>
                            <td data-label="Ticket" style="font-family:monospace; font-weight: bold;">#<?php echo str_pad($h['TicketID'], 4, '0', STR_PAD_LEFT); ?></td>
                            <td data-label="Category & Student">
                                <strong style="color:var(--gold);"><?php echo htmlspecialchars($h['CategoryName']); ?></strong><br>
                                <small style="opacity:0.6;">👤 <?php echo htmlspecialchars($h['StudentName'] ?? 'Unknown'); ?> (<?php echo htmlspecialchars($h['StudentNo'] ?? ''); ?>)</small>

                                <?php if ($h['PhotoPath']): ?>
                                    <br><span class="photo-link" onclick="popupImage('<?php echo htmlspecialchars($h['PhotoPath']); ?>')">
                                        🖼️ View Image Log (<?php echo htmlspecialchars(basename($h['PhotoPath'])); ?>)
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Lifespan Timeline" style="font-size:12px; opacity:0.8;">
                                📥 Submitted: <?php echo date('d/m/Y H:i', strtotime($h['SubDate'])); ?><br>
                                🏁 Resolved: <?php echo $h['ResDate'] ? date('d/m/Y H:i', strtotime($h['ResDate'])) : 'N/A'; ?>
                            </td>
                            <td data-label="Urgency">
                                <span class="badge" style="border-color:rgba(255,255,255,0.3);">
                                    <?php echo htmlspecialchars($h['UrgName']); ?>
                                </span>
                            </td>
                            <td data-label="Outcome">
                                <span class="badge" style="color:<?php echo $color; ?>; border-color:<?php echo $color; ?>; background:<?php echo $bg; ?>;">
                                    <?php echo htmlspecialchars($h['StatusName']); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="imagePopupModal" class="img-modal" onclick="closePopupModal()">
        <div class="modal-wrapper" onclick="event.stopPropagation()">
            <span class="close-modal" onclick="closePopupModal()">&times;</span>
            <img class="modal-content" id="popupTargetImage" src="">
        </div>
    </div>

    <script>
        function popupImage(src) {
            document.getElementById('imagePopupModal').style.display = 'flex';
            document.getElementById('popupTargetImage').src = src;
        }
        function closePopupModal() {
            document.getElementById('imagePopupModal').style.display = 'none';
        }
    </script>
</body>
</html>