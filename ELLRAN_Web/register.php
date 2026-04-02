<?php
$pageTitle = "Register | ELLRAN ONLINE";
$currentPage = "register";

session_start();
require_once 'db.php';

if (isset($_SESSION['user_num'])) {
    header("Location: index.php");
    exit();
}

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

// Math CAPTCHA
if (!isset($_SESSION['captcha_num1']) || $_SERVER["REQUEST_METHOD"] != "POST") {
    $_SESSION['captcha_num1'] = rand(1, 9);
    $_SESSION['captcha_num2'] = rand(1, 9);
    $_SESSION['captcha_sum'] = $_SESSION['captcha_num1'] + $_SESSION['captcha_num2'];
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid request. Please try again.";
    } else {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $password_2 = $_POST['password_2'];
        $confirm_password_2 = $_POST['confirm_password_2'];
        $captcha_answer = trim($_POST['captcha_answer']);

        if (empty($username) || empty($password) || empty($password_2) || empty($email) || empty($captcha_answer)) {
            $error = "All fields are required.";
        } elseif ($captcha_answer != $_SESSION['captcha_sum']) {
            $error = "Incorrect CAPTCHA answer. Please try again.";
        } elseif ($password !== $confirm_password) {
            $error = "Main Passwords do not match.";
        } elseif ($password_2 !== $confirm_password_2) {
            $error = "Second Passwords do not match.";
        } elseif (strlen($password) < 4) {
            $error = "Password must be at least 4 characters.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Please enter a valid email address.";
        } else {
            $checkSql = "SELECT UserNum FROM RanUser.dbo.UserInfo WHERE UserName = ? OR UserID = ?";
            $checkStmt = sqlsrv_query($conn, $checkSql, array($username, $username));

            if ($checkStmt === false) {
                error_log("ELLRAN register check error: " . print_r(sqlsrv_errors(), true));
                $error = "A server error occurred. Please try again later.";
            } elseif (sqlsrv_has_rows($checkStmt)) {
                $error = "Username is already taken. Choose another.";
            } else {
                $insertSql = "INSERT INTO RanUser.dbo.UserInfo (UserName, UserID, UserPass, UserPass2, UserType, UserAvailable, UserEmail, UserType2) VALUES (?, ?, ?, ?, 1, 1, ?, 0)";
                $params = array($username, $username, $password, $password_2, $email);
                $insertStmt = sqlsrv_query($conn, $insertSql, $params);

                if ($insertStmt) {
                    $success = "Registration successful! You can now login.";
                    $_SESSION['captcha_num1'] = rand(1, 9);
                    $_SESSION['captcha_num2'] = rand(1, 9);
                    $_SESSION['captcha_sum'] = $_SESSION['captcha_num1'] + $_SESSION['captcha_num2'];
                } else {
                    error_log("ELLRAN register insert error: " . print_r(sqlsrv_errors(), true));
                    $error = "Registration failed. Please try again later.";
                }
            }
        }
    }
}

$isLoggedIn = false;
$userName = "GUEST";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="style.css?v=21.0">
</head>
<body>

    <div class="video-bg-container">
        <video id="loopVideo" autoplay muted loop playsinline><source src="loop.mp4" type="video/mp4"></video>
    </div>
    <div class="video-overlay"></div>

    <a href="https://discord.com/invite/CUyUmM7VF" target="_blank" class="discord-float" title="Join our Discord">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 127.14 96.36" aria-label="Discord">
            <path d="M107.7,8.07A105.15,105.15,0,0,0,81.47,0a72.06,72.06,0,0,0-3.36,6.83A97.68,97.68,0,0,0,49,6.83,72.37,72.37,0,0,0,45.64,0,105.89,105.89,0,0,0,19.39,8.09C2.71,32.65-1.82,56.6.48,80.21h0A105.73,105.73,0,0,0,32.47,96.36,77.7,77.7,0,0,0,39,85.25a68.42,68.42,0,0,1-10.85-5.18c.91-.66,1.8-1.34,2.66-2a75.57,75.57,0,0,0,64.32,0c.87.71,1.76,1.39,2.66,2a68.68,68.68,0,0,1-10.87,5.19,77,77,0,0,0,6.58,11.09,105.26,105.26,0,0,0,32-16.15h0C129.46,50.71,121,27.1,107.7,8.07ZM42.45,65.69C36.18,65.69,31,60,31,53s5.07-12.7,11.43-12.7S54,46,53.87,53,48.83,65.69,42.45,65.69Zm42.24,0C78.41,65.69,73.25,60,73.25,53s5.07-12.7,11.43-12.7S96.22,46,96.09,53,91.05,65.69,84.69,65.69Z"/>
        </svg>
    </a>

    <button class="mobile-menu-btn" onclick="document.querySelector('.navbar').classList.toggle('nav-open')" aria-label="Toggle menu">
        <span></span><span></span><span></span>
    </button>

    <nav class="navbar">
        <div style="flex: 1;"></div>
        <ul class="nav-links">
            <li><a href="index.php">HOME</a></li>
            <li><a href="rankings.php">RANKING</a></li>
            <li><a href="about.php">ABOUT</a></li>
            <li><a href="donate.php" class="nav-donate">DONATE</a></li>
            <li><a href="download.php">DOWNLOAD</a></li>
        </ul>
        <div class="nav-right-links">
            <a href="login.php" class="btn-login-small">LOGIN</a>
        </div>
    </nav>

    <div class="page-content fade-in">
        <div class="auth-wrapper">
            <div class="auth-card auth-card-wide">
                <h2>CREATE ACCOUNT</h2>

                <?php if(!empty($error)): ?>
                    <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if(!empty($success)): ?>
                    <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <div class="form-group">
                        <label>Username (UserID)</label>
                        <input type="text" name="username" required autocomplete="off" placeholder="Login ID">
                    </div>

                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" required autocomplete="off" placeholder="your@email.com">
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Main Password</label>
                            <div class="password-wrapper">
                                <input type="password" name="password" id="mainPass" required>
                                <button type="button" class="toggle-password" onclick="togglePass('mainPass', this)">Show</button>
                            </div>
                            <div class="password-strength"><div class="password-strength-bar" id="strengthBar"></div></div>
                        </div>
                        <div class="form-group">
                            <label>Confirm Main Password</label>
                            <input type="password" name="confirm_password" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label>Second Password (PIN)</label>
                            <div class="password-wrapper">
                                <input type="password" name="password_2" id="pinPass" required>
                                <button type="button" class="toggle-password" onclick="togglePass('pinPass', this)">Show</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Confirm Second Password</label>
                            <input type="password" name="confirm_password_2" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Security Check</label>
                        <div class="captcha-box"><?php echo $_SESSION['captcha_num1']; ?> + <?php echo $_SESSION['captcha_num2']; ?> = ?</div>
                        <input type="number" name="captcha_answer" required placeholder="Enter the sum here">
                    </div>

                    <button type="submit" class="btn-auth">REGISTER NOW</button>
                </form>

                <div class="auth-links">
                    Already have an account? <a href="login.php">Login Here</a>
                </div>
            </div>
        </div>
    </div>

    <footer class="site-footer">
        <div class="footer-inner">
            <span>&copy; 2026 ELLRAN ONLINE</span>
            <a href="https://discord.com/invite/CUyUmM7VF" target="_blank" class="footer-discord">Join Discord</a>
        </div>
    </footer>

    <script>
    function togglePass(id, btn) {
        var input = document.getElementById(id);
        if (input.type === 'password') { input.type = 'text'; btn.textContent = 'Hide'; }
        else { input.type = 'password'; btn.textContent = 'Show'; }
    }

    // Password strength indicator
    var mainPass = document.getElementById('mainPass');
    var strengthBar = document.getElementById('strengthBar');
    if (mainPass && strengthBar) {
        mainPass.addEventListener('input', function() {
            var val = this.value;
            strengthBar.className = 'password-strength-bar';
            if (val.length === 0) { strengthBar.className = 'password-strength-bar'; }
            else if (val.length < 4) { strengthBar.classList.add('strength-weak'); }
            else if (val.length < 8 || !/[A-Z]/.test(val) || !/[0-9]/.test(val)) { strengthBar.classList.add('strength-medium'); }
            else { strengthBar.classList.add('strength-strong'); }
        });
    }
    </script>
</body>
</html>
