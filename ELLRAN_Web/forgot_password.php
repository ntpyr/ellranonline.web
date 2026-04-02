<?php
$pageTitle = "Forgot Password | ELLRAN ONLINE";
$currentPage = "forgot_password";

session_start();
require_once 'db.php';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$messageClass = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = "Invalid request. Please try again.";
        $messageClass = "error";
    } else {
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $pass2 = $_POST['password_2'];
        $new_pass = $_POST['new_password'];

        if (empty($username) || empty($email) || empty($pass2) || empty($new_pass)) {
            $message = "All fields are required.";
            $messageClass = "error";
        } elseif (strlen($new_pass) < 4) {
            $message = "New password must be at least 4 characters.";
            $messageClass = "error";
        } else {
            $sql = "SELECT UserNum FROM RanUser.dbo.UserInfo WHERE UserName = ? AND UserEmail = ? AND CONVERT(varchar(255), UserPass2) = ?";
            $params = array($username, $email, $pass2);
            $stmt = sqlsrv_query($conn, $sql, $params);

            if ($stmt && sqlsrv_has_rows($stmt)) {
                $updateSql = "UPDATE RanUser.dbo.UserInfo SET UserPass = ? WHERE UserName = ?";
                if (sqlsrv_query($conn, $updateSql, array($new_pass, $username))) {
                    $message = "Password updated successfully! You can now login.";
                    $messageClass = "success";
                } else {
                    error_log("ELLRAN forgot password update error: " . print_r(sqlsrv_errors(), true));
                    $message = "Failed to update password. Please try again later.";
                    $messageClass = "error";
                }
            } else {
                $message = "Invalid details. Please check your username, email, and 2nd password.";
                $messageClass = "error";
            }
        }
    }
}

$isLoggedIn = isset($_SESSION['user_num']);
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
            <div class="auth-card">
                <h2>RESET PASSWORD</h2>

                <?php if($message): ?>
                    <div class="<?php echo $messageClass === 'success' ? 'success-msg' : 'error-msg'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required autocomplete="off" placeholder="Enter your username">
                    </div>
                    <div class="form-group">
                        <label>Registered Email</label>
                        <input type="email" name="email" required autocomplete="off" placeholder="your@email.com">
                    </div>
                    <div class="form-group">
                        <label>Second Password (PIN)</label>
                        <div class="password-wrapper">
                            <input type="password" name="password_2" id="pin2" required placeholder="Your 2nd password">
                            <button type="button" class="toggle-password" onclick="togglePass('pin2', this)">Show</button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>New Main Password</label>
                        <div class="password-wrapper">
                            <input type="password" name="new_password" id="newPass" required placeholder="Enter new password">
                            <button type="button" class="toggle-password" onclick="togglePass('newPass', this)">Show</button>
                        </div>
                        <div class="password-strength"><div class="password-strength-bar" id="strengthBar"></div></div>
                    </div>

                    <button type="submit" class="btn-auth">UPDATE PASSWORD</button>
                </form>

                <div class="auth-links">
                    <a href="login.php">Back to Login</a>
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

    var newPass = document.getElementById('newPass');
    var strengthBar = document.getElementById('strengthBar');
    if (newPass && strengthBar) {
        newPass.addEventListener('input', function() {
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
