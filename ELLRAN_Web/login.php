<?php
$pageTitle = "Login | ELLRAN ONLINE";
$currentPage = "login";

// We need session before header include for redirect check
session_start();
if (isset($_SESSION['user_num'])) {
    header("Location: index.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF validation
    if (!isset($_POST['csrf_token']) || !isset($_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid request. Please try again.";
    } else {
        $user = trim($_POST['username']);
        $pass = trim($_POST['password']);

        if (!empty($user) && !empty($pass)) {
            require_once 'db.php';
            $sql = "SELECT UserNum, UserName FROM RanUser.dbo.UserInfo
                    WHERE UserID = ?
                    AND CONVERT(varchar(255), UserPass) = ?";

            $params = array($user, $pass);
            $stmt = sqlsrv_query($conn, $sql, $params);

            if ($stmt === false) {
                error_log("ELLRAN login SQL error: " . print_r(sqlsrv_errors(), true));
                $error = "A server error occurred. Please try again later.";
            } else {
                if ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
                    session_regenerate_id(true);
                    $_SESSION['user_num'] = $row['UserNum'];
                    $_SESSION['user_name'] = $row['UserName'];
                    $_SESSION['last_activity'] = time();
                    header("Location: index.php");
                    exit();
                } else {
                    $error = "Invalid Username or Password.";
                }
            }
        } else {
            $error = "Please fill in all fields.";
        }
    }
}

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Manual header since we already started session
require_once 'db.php';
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
            <a href="register.php" class="btn-login-small">REGISTER</a>
        </div>
    </nav>

    <div class="page-content fade-in">
        <div class="auth-wrapper">
            <div class="auth-card">
                <h2>USER LOGIN</h2>

                <?php if(!empty($error)): ?>
                    <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" required placeholder="Enter UserID" autocomplete="username">
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <div class="password-wrapper">
                            <input type="password" name="password" id="loginPass" required placeholder="Enter Password" autocomplete="current-password">
                            <button type="button" class="toggle-password" onclick="togglePass('loginPass', this)">Show</button>
                        </div>
                    </div>
                    <button type="submit" class="btn-auth">LOGIN</button>
                </form>
                <div class="auth-links">
                    <a href="forgot_password.php">Forgot Password?</a><br><br>
                    Don't have an account? <a href="register.php">Register Now</a>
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
    </script>
</body>
</html>
