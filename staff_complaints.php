
<?php
// ============================================================
//  staff_complaints.php — Responsive Staff Management Queue
// ============================================================
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'staff') {
    header("Location: login.php");
    exit();
}

$pdo = getDB();
$studentPdo = getStudentDB();

if (isset($_POST['update_record'])) {
    $ticket_id   = (int)$_POST['complaint_id'];
    $new_status   = (int)$_POST['status_select'];
    $new_urgency = (int)$_POST['urgency_select'];
    $staff_id    = $_SESSION['user_id'];

    $status_row = $pdo->prepare("SELECT StatusName FROM Status WHERE StatusID = ?");
    $status_row->execute([$new_status]);
    $sname = $status_row->fetchColumn();

    $res_date = (in_array($sname, ['Completed', 'Rejected'])) ? date('Y-m-d H:i:s') : null;

    $pdo->prepare("
        UPDATE Complaint
        SET Status_StatusID = ?, UrgencyLevel_UrgencyID = ?, ResDate = ?, Staff_StaffID = ?
        WHERE TicketID = ?
    ")->execute([$new_status, $new_urgency, $res_date, $staff_id, $ticket_id]);

    $pdo->prepare("
        INSERT INTO ComplaintHistory (ChangeDate, Staff_StaffID, Complaint_TicketID)
        VALUES (?, ?, ?)
    ")->execute([date('Y-m-d H:i:s'), $staff_id, $ticket_id]);

    header("Location: staff_complaints.php");
    exit();
}

$raw_queue = $pdo->query("
    SELECT
        c.TicketID, c.PhotoPath, c.SubDate, c.ResDate, c.Student_StudentID,
        cat.CategoryName, st.StatusID, st.StatusName, ul.UrgencyID, ul.UrgName
    FROM Complaint c
    JOIN Category cat ON c.Category_CategoryID = cat.CategoryID
    JOIN Status st ON c.Status_StatusID = st.StatusID
    JOIN UrgencyLevel ul ON c.UrgencyLevel_UrgencyID = ul.UrgencyID
    WHERE st.StatusName NOT IN ('Completed', 'Rejected')
    ORDER BY ul.UrgencyID DESC, c.SubDate ASC
")->fetchAll();

$active_queue = [];
foreach ($raw_queue as $c) {
    $stmt = $studentPdo->prepare("SELECT studentname, studentno, campuscode FROM students WHERE studentno = ?");
    $stmt->execute([$c['Student_StudentID']]);
    $student_info = $stmt->fetch();

    $c['StudentName'] = $student_info ? $student_info['studentname'] : 'Unknown';
    $c['StudentNo']   = $student_info ? $student_info['studentno'] : $c['Student_StudentID'];
    $c['Campus']      = $student_info ? $student_info['campuscode'] : 'N/A';
    
    $active_queue[] = $c;
}

$all_statuses  = $pdo->query("SELECT StatusID, StatusName FROM Status ORDER BY StatusID")->fetchAll();
$all_urgencies = $pdo->query("SELECT UrgencyID, UrgName FROM UrgencyLevel ORDER BY UrgencyID")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UiTM Staff Desk — Queue</title>
    <style>
        :root { --purple: #4A154B; --gold: #D4AF37; --glass: rgba(255,255,255,0.04); }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        body { background: #120314; color: white; min-height: 100vh; padding-bottom: 30px; }
        
        /* Unified navigation bar design with staff_dashboard & staff_history */
        .nav { background: rgba(0,0,0,0.5); backdrop-filter: blur(15px); padding: 20px 40px; display: flex; justify-content: space-between; align-items: center; border-radius: 50px; margin: 20px auto; width: 90%; border: 1px solid rgba(255,255,255,0.1); }
        .nav a { color: white; text-decoration: none; font-weight: 700; font-size: 13px; margin-left: 25px; transition: 0.3s; }
        .nav a:hover { color: var(--gold); }
        
        .container { max-width: 1200px; margin: 40px auto; padding: 0 20px; width: 100%; }
        .glass-card { background: var(--glass); backdrop-filter: blur(25px); border-radius: 20px; padding: 40px; border: 1px solid rgba(255,255,255,0.05); }
        h2 { margin-bottom: 20px; color: var(--gold); font-weight: 800; }
        
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; opacity: 0.5; font-size: 11px; text-transform: uppercase; border-bottom: 1px solid rgba(255,255,255,0.1); color: var(--gold); }
        td { padding: 16px 12px; border-bottom: 1px solid rgba(255,255,255,0.05); vertical-align: top; font-size: 14px; }
        
        .issue-title { font-weight: bold; color: var(--gold); }
        .loc-tag { font-size: 11px; background: rgba(255,255,255,0.1); padding: 2px 8px; border-radius: 4px; display: inline-block; margin: 4px 0; }
        .select-input { background: rgba(0,0,0,0.6); color: white; border: 1px solid var(--gold); padding: 10px; border-radius: 6px; font-size: 12px; }
        
        form { display: flex; gap: 6px; flex-wrap: wrap; }
        .btn-update { background: var(--purple); color: white; border: 2px solid var(--gold); padding: 10px 18px; border-radius: 6px; cursor: pointer; font-weight: bold; font-size: 11px; transition: 0.2s; }
        .btn-update:hover { background: #5f1d61; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: bold; text-transform: uppercase; border: 1px solid rgba(255,255,255,0.2); display: inline-block; }
        .photo-link { display: inline-flex; align-items: center; gap: 4px; color: #3498db; font-size: 11px; margin-top: 8px; font-weight: bold; cursor: pointer; }
        .photo-link:hover { text-decoration: underline; color: #5dade2; }
        
        .img-modal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(18,3,20,0.9); backdrop-filter: blur(10px); justify-content: center; align-items: center; }
        .modal-wrapper { position: relative; max-width: 85%; max-height: 85%; background: rgba(255,255,255,0.03); padding: 10px; border-radius: 12px; border: 1px solid rgba(214,175,55,0.3); box-shadow: 0 20px 60px rgba(0,0,0,0.7); display: flex; justify-content: center; }
        .modal-content { max-width: 100%; max-height: 80vh; border-radius: 6px; object-fit: contain; }
        .close-modal { position: absolute; top: -45px; right: 0; color: #fff; font-size: 35px; font-weight: bold; cursor: pointer; }
        .close-modal:hover { color: var(--gold); }
        .urgency-High   { color: #ff4d4d; border-color: #ff4d4d; background: rgba(231,76,60,0.1); }
        .urgency-Medium { color: #f39c12; border-color: #f39c12; background: rgba(243,156,18,0.1); }
        .urgency-Low    { color: #2ecc71; border-color: #2ecc71; background: rgba(46,204,113,0.1); }

        @media screen and (max-width: 768px) {
            .nav { flex-direction: column; gap: 15px; border-radius: 24px; padding: 20px; text-align: center; margin: 10px auto; }
            .nav div:last-child { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; }
            .nav a { margin-left: 10px; margin-right: 10px; font-size: 12px; }
            
            .container { padding: 0 10px; margin: 15px auto; }
            .glass-card { padding: 20px; border-radius: 16px; }
            
            table, thead, tbody, th, td, tr { display: block; width: 100%; }
            thead { display: none; } 
            
            .queue-row {
                background: rgba(255,255,255,0.02);
                border: 1px solid rgba(255,255,255,0.05);
                margin-bottom: 20px;
                border-radius: 12px;
                padding: 15px;
            }
            
            td {
                text-align: left;
                padding: 8px 0;
                border-bottom: 1px solid rgba(255,255,255,0.03);
            }
            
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
            
            td:last-child { border-bottom: none; }
            form { width: 100%; display: flex; flex-direction: column; gap: 10px; margin-top: 5px; }
            .select-input, .btn-update { width: 100%; text-align: center; padding: 12px; }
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
            <h2>Active Complaints Queue <span style="font-size:14px; opacity:0.5;">(<?php echo count($active_queue); ?> pending)</span></h2>
            
            <div style="margin-bottom: 25px; display: flex; justify-content: flex-start;">
                <div style="position: relative; width: 100%; max-width: 350px;">
                    <span style="position: absolute; left: 15px; top: 50%; transform: translateY(-50%); opacity: 0.4; font-size: 14px;">🔍</span>
                    <input type="text" id="ticketSearchInput" onkeyup="filterQueueByTicket()" placeholder="Search by Ticket Number (e.g., 0012)..." 
                           style="width: 100%; padding: 12px 15px 12px 40px; border-radius: 50px; border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.4); color: white; outline: none; font-size: 13px;">
                </div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Ticket</th>
                        <th>Problem Details & Student</th>
                        <th>Submitted</th>
                        <th>Current Status</th>
                        <th>Action Control</th>
                    </tr>
                </thead>
                <tbody id="queueTableBody">
                    <?php if (empty($active_queue)): ?>
                        <tr><td colspan="5" style="text-align:center; padding:50px; opacity:0.4;">Queue cleared! No outstanding items.</td></tr>
                    <?php else: ?>
                        <?php foreach ($active_queue as $c): ?>
                            <tr class="queue-row" data-ticket="<?php echo str_pad($c['TicketID'], 4, '0', STR_PAD_LEFT); ?>">
                                <td data-label="Ticket" style="font-family:monospace; font-weight: bold; color: var(--gold);">#<?php echo str_pad($c['TicketID'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td data-label="Problem Details & Student">
                                    <span class="issue-title"><?php echo htmlspecialchars($c['CategoryName']); ?></span><br>
                                    <span class="loc-tag">👤 <?php echo htmlspecialchars($c['StudentName'] ?? 'Unknown'); ?> (<?php echo htmlspecialchars($c['StudentNo'] ?? ''); ?>)</span>
                                    <span class="loc-tag">🏫 <?php echo htmlspecialchars($c['Campus'] ?? 'N/A'); ?></span>

                                    <?php if ($c['PhotoPath']): ?>
                                        <br><span class="photo-link" onclick="popupImage('<?php echo htmlspecialchars($c['PhotoPath']); ?>')">
                                            自由 🖼️ View Attachment (<?php echo htmlspecialchars(basename($c['PhotoPath'])); ?>)
                                        </span>
                                    <?php else: ?>
                                        <br><small style="color:rgba(255,255,255,0.3); margin-top:6px; display:block;">📷 No attachment</small>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Submitted" style="font-size:12px; opacity:0.7;">📥 <?php echo date('d/m/Y H:i', strtotime($c['SubDate'])); ?></td>
                                <td data-label="Current Status">
                                    <span class="badge"><?php echo htmlspecialchars($c['StatusName']); ?></span><br>
                                    <div style="margin-top:4px;">
                                        <span class="badge urgency-<?php echo htmlspecialchars($c['UrgName']); ?>">
                                            <?php echo htmlspecialchars($c['UrgName']); ?>
                                        </span>
                                    </div>
                                </td>
                                <td data-label="Action Control">
                                    <form method="POST">
                                        <input type="hidden" name="complaint_id" value="<?php echo $c['TicketID']; ?>">

                                        <select name="urgency_select" class="select-input">
                                            <?php foreach ($all_urgencies as $u): ?>
                                                <option value="<?php echo $u['UrgencyID']; ?>"
                                                    <?php if ($u['UrgencyID'] == $c['UrgencyID']) echo 'selected'; ?>>
                                                    <?php echo htmlspecialchars($u['UrgName']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <select name="status_select" class="select-input">
                                            <?php foreach ($all_statuses as $st): ?>
                                                <option value="<?php echo $st['StatusID']; ?>"
                                                    <?php if ($st['StatusID'] == $c['StatusID']) echo 'selected'; ?>>
                                                    <?php echo htmlspecialchars($st['StatusName']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>

                                        <button type="submit" name="update_record" class="btn-update">SAVE</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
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
        function filterQueueByTicket() {
            let inputVal = document.getElementById('ticketSearchInput').value.trim().toLowerCase();
            if (inputVal.startsWith('#')) {
                inputVal = inputVal.substring(1);
            }
            
            const rows = document.querySelectorAll('.queue-row');
            
            rows.forEach(row => {
                const ticketNumber = row.getAttribute('data-ticket').toLowerCase();
                if (ticketNumber.includes(inputVal)) {
                    row.style.display = "";
                } else {
                    row.style.display = "none";
                }
            });
        }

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