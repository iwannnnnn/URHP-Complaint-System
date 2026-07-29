
<?php
// ============================================================
//   login.php — Authenticates against DB tables or via Google
// ============================================================
session_start();
require_once 'db.php';

// Handle logouts
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit();
}

$error = '';
// Use the student database connection for authentication
$pdo = getStudentDB(); 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'google_login') {
    header('Content-Type: application/json');
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['credential'])) {
        $id_token = $input['credential'];
        
        $url = "https://oauth2.googleapis.com/tokeninfo?id_token=" . urlencode($id_token);
        $response = @file_get_contents($url);
        
        if ($response !== false) {
            $payload = json_decode($response, true);
            
            if (isset($payload['email'])) {
                $email = $payload['email'];
                
                if (strpos($email, 'staff') !== false || (strpos($email, 'uitm.edu.my') !== false && strpos($email, 'student') === false)) {
                    $stmt = $pdo->prepare("SELECT * FROM user WHERE USER_ID = ? OR LOWER(USER_ID) = LOWER(?)");
                    $email_prefix = explode('@', $email)[0];
                    $stmt->execute([$email_prefix, $email]);
                    $user = $stmt->fetch();
                    
                    if ($user) {
                        $_SESSION['user_role']    = 'staff';
                        $_SESSION['user_id']      = $user['USER_ID'];
                        $_SESSION['user_name']    = $user['USER_NAME'];
                        $_SESSION['user_dept']    = $user['USER_DEPARTMENT'];
                        $_SESSION['user_campus']  = $user['USER_CAMPUS'];
                        echo json_encode(['success' => true, 'redirect' => 'index.php']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Staff profile for this Google Account not found in Database.']);
                    }
                } else {
                    $stmt = $pdo->prepare("SELECT * FROM dbstudentsphg.students WHERE LOWER(studentemail) = LOWER(?) OR LOWER(studentemailuitm) = LOWER(?)");
                    $stmt->execute([$email, $email]);
                    $student = $stmt->fetch();
                    
                    if ($student) {
                        $_SESSION['user_role']       = 'student';
                        $_SESSION['user_id']         = $student['studentno'];
                        $_SESSION['user_name']       = $student['studentname'];
                        $_SESSION['student_email']   = $student['studentemail'];
                        $_SESSION['student_program'] = $student['programcode'];
                        $_SESSION['student_campus']  = $student['campuscode'];
                        echo json_encode(['success' => true, 'redirect' => 'index.php']);
                    } else {
                        echo json_encode(['success' => false, 'message' => 'Student email profile not registered under campus database records.']);
                    }
                }
                exit();
            }
        }
    }
    echo json_encode(['success' => false, 'message' => 'Google identity handshake validation failed.']);
    exit();
}

if (isset($_POST['login_submit'])) {
    $role     = $_POST['role_select'] ?? 'student';
    $user_id  = trim($_POST['user_id']);
    $password = trim($_POST['password']);

    if ($role === 'staff') {
        $stmt = $pdo->prepare("SELECT * FROM user WHERE USER_ID = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if ($user) {
            $_SESSION['user_role']    = 'staff';
            $_SESSION['user_id']      = $user['USER_ID'];
            $_SESSION['user_name']    = $user['USER_NAME'];
            $_SESSION['user_dept']    = $user['USER_DEPARTMENT'];
            $_SESSION['user_campus']  = $user['USER_CAMPUS'];
            header("Location: index.php");
            exit();
        } else {
            $error = "Staff ID not found. Please try again.";
        }
    } else {
        $stmt = $pdo->prepare("SELECT * FROM students WHERE studentno = ?");
        $stmt->execute([$user_id]);
        $student = $stmt->fetch();

        if ($student) {
            $_SESSION['user_role']       = 'student';
            $_SESSION['user_id']         = $student['studentno'];
            $_SESSION['user_name']       = $student['studentname'];
            $_SESSION['student_email']   = $student['studentemail'];
            $_SESSION['student_program'] = $student['programcode'];
            $_SESSION['student_campus']  = $student['campuscode'];
            header("Location: index.php");
            exit();
        } else {
            $error = "Student number not found. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UiTM e-Aduan Gateway</title>
    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <style>
        :root { --uitm-purple: #4A154B; --uitm-gold: #D4AF37; }
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        body {
            min-height: 100vh; background: #120314; color: white;
            display: flex; align-items: center; justify-content: center;
            padding: 15px; /* Keeps the card safe on small screens */
        }
        .login-card {
            background: rgba(255, 255, 255, 0.04); backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 24px;
            padding: 40px; text-align: center; max-width: 450px; width: 100%;
            box-shadow: 0 30px 60px rgba(0,0,0,0.4);
        }
        h2 { color: var(--uitm-gold); margin-bottom: 5px; font-weight: 800; }
        p { font-size: 13px; opacity: 0.6; margin-bottom: 30px; }
        .checkbox-group {
            display: flex; justify-content: space-around; margin-bottom: 25px;
            background: rgba(0,0,0,0.3); padding: 15px; border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.05);
        }
        .checkbox-label { display: flex; align-items: center; gap: 8px; font-size: 14px; cursor: pointer; color: white; }
        .checkbox-label input[type="checkbox"] { width: 18px; height: 18px; accent-color: var(--uitm-gold); cursor: pointer; }
        input[type="text"], input[type="password"] {
            width: 100%; padding: 15px; margin-bottom: 20px; border-radius: 12px;
            border: 1px solid rgba(255,255,255,0.1); background: rgba(0,0,0,0.4); color: white; outline: none; font-size: 15px;
        }
        input:focus { border-color: var(--uitm-gold); }
        .btn-login {
            background: var(--uitm-purple); color: white; border: 1px solid var(--uitm-gold);
            padding: 16px; border-radius: 50px; font-weight: bold; width: 100%; cursor: pointer; text-transform: uppercase; font-size: 14px; letter-spacing: 0.5px;
        }
        .btn-login:hover { background: #5f1d61; }
        .error-msg { color: #ff6b6b; font-size: 13px; margin-bottom: 15px; padding: 10px; background: rgba(255,0,0,0.1); border-radius: 8px; border: 1px solid rgba(255,0,0,0.2); text-align: left; }
        .divider { display: flex; align-items: center; text-align: center; margin: 25px 0 20px 0; color: rgba(255,255,255,0.25); font-size: 11px; font-weight: bold; letter-spacing: 1px; }
        .divider::before, .divider::after { content: ''; flex: 1; border-bottom: 1px solid rgba(255,255,255,0.08); }
        .divider:not(:empty)::before { margin-right: 1em; }
        .divider:not(:empty)::after { margin-left: 1em; }
        .google-flex-render { display: flex; justify-content: center; width: 100%; min-height: 44px; margin-top: 5px; overflow: hidden; }

        /* ============================================================ */
        /* LOGIN PORTAL HUB RESPONSIVE ENGINE                           */
        /* ============================================================ */
        @media screen and (max-width: 440px) {
            .login-card { padding: 30px 20px; border-radius: 20px; }
            h2 { font-size: 22px; }
            p { font-size: 12px; margin-bottom: 20px; }
            .checkbox-group { padding: 12px 6px; margin-bottom: 20px; }
            .checkbox-label { font-size: 13px; gap: 5px; }
            input[type="text"], input[type="password"] { padding: 13px; font-size: 14px; margin-bottom: 15px; }
            .btn-login { padding: 14px; font-size: 13px; }
        }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>System Gateway</h2>
        <p>Please select your domain role to sign in.</p>

        <?php if ($error): ?>
            <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div id="runtime-error-box" class="error-msg" style="display: none;"></div>

        <form method="POST">
            <label style="display:block; text-align:left; font-size:11px; color:var(--uitm-gold); margin-bottom:8px; font-weight:bold; text-transform:uppercase;">DOMAIN ROLE</label>

            <div class="checkbox-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="role_select" value="student" id="chkStudent" checked onclick="selectRole('student')">
                    Student
                </label>
                <label class="checkbox-label">
                    <input type="checkbox" name="role_select" value="staff" id="chkStaff" onclick="selectRole('staff')">
                    Staff
                </label>
            </div>

            <input type="text" name="user_id" placeholder="UiTM ID / Student Number" required>
            <input type="password" name="password" placeholder="Password" required>

            <button type="submit" name="login_submit" class="btn-login">Sign In</button>
        </form>

        <div class="divider">OR SINGLE SIGN-ON</div>

        <div class="google-flex-render">
            <div id="g_id_onload"
                 data-client_id="457421994772-hr6hnvd8gt00rh4ck31v5pvcktmte76v.apps.googleusercontent.com"
                 data-context="signin"
                 data-ux_mode="popup"
                 data-callback="processGoogleAuthEvent"
                 data-auto_select="false"
                 data-itp_support="true">
            </div>

            <div class="g_id_signin"
                 data-type="standard"
                 data-shape="pill"
                 data-theme="filled_dark"
                 data-text="signin_with"
                 data-size="large"
                 data-logo_alignment="left"
                 data-width="100%">
            </div>
        </div>
    </div>

    <script>
        function selectRole(role) {
            const studentBox = document.getElementById('chkStudent');
            const staffBox   = document.getElementById('chkStaff');
            if (role === 'student') {
                if (studentBox.checked) { staffBox.checked = false; } else { studentBox.checked = true; }
            } else {
                if (staffBox.checked) { studentBox.checked = false; } else { staffBox.checked = true; }
            }
        }

        function processGoogleAuthEvent(googleContextPayload) {
            const runtimeErrBox = document.getElementById('runtime-error-box');
            runtimeErrBox.style.display = "none";

            fetch('login.php?action=google_login', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ credential: googleContextPayload.credential })
            })
            .then(response => response.json())
            .then(parsedJsonState => {
                if (parsedJsonState.success) {
                    window.location.href = parsedJsonState.redirect;
                } else {
                    runtimeErrBox.innerText = parsedJsonState.message;
                    runtimeErrBox.style.display = "block";
                }
            })
            .catch(systemError => {
                console.error("Transmission Error:", systemError);
                runtimeErrBox.innerText = "Connection lost to authentication engine.";
                runtimeErrBox.style.display = "block";
            });
        }
    </script>
</body>
</html>