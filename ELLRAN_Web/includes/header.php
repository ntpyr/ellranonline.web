<?php
session_start();

// ═══ MAINTENANCE MODE ═══
// Set to true to lock the site and show maintenance notice
$maintenanceMode = false;
if ($maintenanceMode && basename($_SERVER['PHP_SELF']) !== 'maintenance.php') {
    include __DIR__ . '/../maintenance.php';
    exit;
}

// Session timeout (30 minutes)
$sessionTimeout = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $sessionTimeout)) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

require_once __DIR__ . '/../db.php';

// CSRF Token Generation
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// User data retrieval
$isLoggedIn = isset($_SESSION['user_num']);
$userName = "GUEST";

if ($isLoggedIn) {
    $sql = "SELECT UserName FROM RanUser.dbo.UserInfo WHERE UserNum = ?";
    $stmt = sqlsrv_query($conn, $sql, array($_SESSION['user_num']));
    if ($stmt) {
        $userData = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        $userName = $userData['UserName'] ?? "GUEST";
    }
}

// Current page detection for active nav highlighting
$currentPage = $currentPage ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle ?? 'ELLRAN ONLINE'); ?></title>
    <meta name="description" content="ELLRAN ONLINE - Free-to-play Ran Online Episode 9 private server. No pay-to-win, 100x EXP, active community, PvP events, and 24/7 uptime. Join now!">
    <meta name="keywords" content="Ran Online, private server, EP9, Asura, MMORPG, free to play, PvP, Sacred Gate, Mystic Peak, Phoenix, ELLRAN">
    <meta name="author" content="ELLRAN ONLINE">
    <meta property="og:title" content="<?php echo htmlspecialchars($pageTitle ?? 'ELLRAN ONLINE'); ?>">
    <meta property="og:description" content="Free-to-play Ran Online EP9 private server. No P2W, 100x EXP, active development, and a growing community. Start playing today!">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://ellran.online">
    <meta property="og:site_name" content="ELLRAN ONLINE">
    <meta name="theme-color" content="#0a0e17">
    <link rel="stylesheet" href="style.css?v=26.0">
</head>
<body>

    <div class="video-bg-container">
        <?php if ($currentPage === 'home' && isset($showIntro) && $showIntro): ?>
            <video id="loopVideo" autoplay muted loop playsinline>
                <source src="loop.mp4" type="video/mp4">
            </video>
            <video id="introVideo" autoplay muted playsinline>
                <source src="intro.mp4" type="video/mp4">
            </video>
        <?php else: ?>
            <video id="loopVideo" autoplay muted loop playsinline>
                <source src="loop.mp4" type="video/mp4">
            </video>
        <?php endif; ?>
    </div>
    <div class="video-overlay"></div>

    <a href="https://discord.com/invite/CUyUmM7VF" target="_blank" class="discord-float" title="Join our Discord">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 127.14 96.36" aria-label="Discord">
            <path d="M107.7,8.07A105.15,105.15,0,0,0,81.47,0a72.06,72.06,0,0,0-3.36,6.83A97.68,97.68,0,0,0,49,6.83,72.37,72.37,0,0,0,45.64,0,105.89,105.89,0,0,0,19.39,8.09C2.71,32.65-1.82,56.6.48,80.21h0A105.73,105.73,0,0,0,32.47,96.36,77.7,77.7,0,0,0,39,85.25a68.42,68.42,0,0,1-10.85-5.18c.91-.66,1.8-1.34,2.66-2a75.57,75.57,0,0,0,64.32,0c.87.71,1.76,1.39,2.66,2a68.68,68.68,0,0,1-10.87,5.19,77,77,0,0,0,6.58,11.09,105.26,105.26,0,0,0,32-16.15h0C129.46,50.71,121,27.1,107.7,8.07ZM42.45,65.69C36.18,65.69,31,60,31,53s5.07-12.7,11.43-12.7S54,46,53.87,53,48.83,65.69,42.45,65.69Zm42.24,0C78.41,65.69,73.25,60,73.25,53s5.07-12.7,11.43-12.7S96.22,46,96.09,53,91.05,65.69,84.69,65.69Z"/>
        </svg>
    </a>

    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-btn" onclick="document.querySelector('.navbar').classList.toggle('nav-open')" aria-label="Toggle menu">
        <span></span><span></span><span></span>
    </button>

    <nav class="navbar">
        <div style="flex: 1;"></div>
        <ul class="nav-links">
            <li><a href="index.php" class="<?php echo $currentPage === 'home' ? 'nav-active' : ''; ?>">HOME</a></li>
            <li><a href="rankings.php" class="<?php echo $currentPage === 'rankings' ? 'nav-active' : ''; ?>">RANKING</a></li>
            <li><a href="shop.php" class="<?php echo $currentPage === 'shop' ? 'nav-active' : ''; ?>">SHOP</a></li>
            <li><a href="about.php" class="<?php echo $currentPage === 'about' ? 'nav-active' : ''; ?>">ABOUT</a></li>
            <li><a href="convert.php" class="<?php echo $currentPage === 'convert' ? 'nav-active' : ''; ?>">CONVERT</a></li>
            <li><a href="donate.php" class="nav-donate <?php echo $currentPage === 'donate' ? 'nav-active-donate' : ''; ?>">DONATE</a></li>
            <li><a href="download.php" class="<?php echo $currentPage === 'download' ? 'nav-active' : ''; ?>">DOWNLOAD</a></li>
        </ul>
        <div class="nav-right-links">
            <?php if($isLoggedIn): ?>
                <div class="user-dropdown">
                    <button class="dropbtn"><?php echo htmlspecialchars($userName); ?> &#9662;</button>
                    <div class="dropdown-content">
                        <a href="my_profile.php">My Profile</a>
                        <a href="change_my_password.php">Change Password</a>
                        <a href="logout.php" class="dropdown-logout">Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn-login-small">LOGIN</a>
            <?php endif; ?>
        </div>
    </nav>

    <div class="page-content fade-in">
