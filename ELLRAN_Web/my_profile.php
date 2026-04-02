<?php
$pageTitle = "My Profile | ELLRAN ONLINE";
$currentPage = "profile";
require_once 'includes/header.php';

// Require login
if (!$isLoggedIn) {
    header("Location: login.php");
    exit();
}

// Get full user info
$userInfo = null;
$sqlUser = "SELECT UserName, UserID, UserEmail, UserType FROM RanUser.dbo.UserInfo WHERE UserNum = ?";
$stmtUser = sqlsrv_query($conn, $sqlUser, array($_SESSION['user_num']));
if ($stmtUser) {
    $userInfo = sqlsrv_fetch_array($stmtUser, SQLSRV_FETCH_ASSOC);
}

// Get user's characters
$characters = array();
$sqlChars = "SELECT ChaName, ChaLevel, ChaSchool, ChaPK FROM RanGame1.dbo.ChaInfo WHERE UserNum = ? AND ChaDeleted = 0 ORDER BY ChaLevel DESC";
$stmtChars = sqlsrv_query($conn, $sqlChars, array($_SESSION['user_num']));
if ($stmtChars) {
    while ($charRow = sqlsrv_fetch_array($stmtChars, SQLSRV_FETCH_ASSOC)) {
        $characters[] = $charRow;
    }
}

// Mask email
$email = $userInfo['UserEmail'] ?? '';
$maskedEmail = '';
if ($email) {
    $parts = explode('@', $email);
    if (count($parts) == 2) {
        $name = $parts[0];
        $maskedEmail = substr($name, 0, 2) . str_repeat('*', max(strlen($name) - 2, 3)) . '@' . $parts[1];
    }
}

// Calculate totals
$totalChars = count($characters);
$highestLevel = 0;
$totalPK = 0;
foreach ($characters as $ch) {
    if ($ch['ChaLevel'] > $highestLevel) $highestLevel = $ch['ChaLevel'];
    $totalPK += ($ch['ChaPK'] ?? 0);
}

$schoolNames = array(0 => 'Sacred Gate', 1 => 'Mystic Peak', 2 => 'Phoenix');
$schoolClasses = array(0 => 'school-sg', 1 => 'school-mp', 2 => 'school-ph');
?>

    <div class="profile-wrapper">
        <div class="profile-header">
            <div class="profile-avatar"><?php echo strtoupper(substr($userInfo['UserName'] ?? 'G', 0, 1)); ?></div>
            <div class="profile-info">
                <h2><?php echo htmlspecialchars($userInfo['UserName'] ?? 'Unknown'); ?></h2>
                <p><?php echo htmlspecialchars($maskedEmail); ?></p>
            </div>
            <div class="profile-actions">
                <a href="change_my_password.php" class="btn-profile-action">Change Password</a>
            </div>
        </div>

        <div class="profile-stats">
            <div class="stat-card">
                <span class="stat-value"><?php echo $totalChars; ?></span>
                <span class="stat-label">Characters</span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?php echo $highestLevel; ?></span>
                <span class="stat-label">Highest Level</span>
            </div>
            <div class="stat-card">
                <span class="stat-value"><?php echo number_format($totalPK); ?></span>
                <span class="stat-label">Total PK Kills</span>
            </div>
        </div>

        <div class="profile-characters">
            <h3>MY CHARACTERS</h3>
            <?php if (empty($characters)): ?>
                <p style="color: #666; text-align: center; padding: 40px 0;">No characters found. Download the game and create your first character!</p>
            <?php else: ?>
                <div class="char-grid">
                    <?php foreach ($characters as $ch):
                        $school = $ch['ChaSchool'] ?? 0;
                    ?>
                    <div class="char-card">
                        <div class="char-name <?php echo $schoolClasses[$school] ?? ''; ?>"><?php echo htmlspecialchars($ch['ChaName']); ?></div>
                        <div class="char-details">
                            <div class="char-detail">
                                <label>Level</label>
                                <span style="color: #6d8a00; font-weight:900;"><?php echo $ch['ChaLevel']; ?></span>
                            </div>
                            <div class="char-detail">
                                <label>School</label>
                                <span class="<?php echo $schoolClasses[$school] ?? ''; ?>"><?php echo $schoolNames[$school] ?? 'Unknown'; ?></span>
                            </div>
                            <div class="char-detail">
                                <label>PK Kills</label>
                                <span style="color: #cc0000; font-weight:900;"><?php echo number_format($ch['ChaPK'] ?? 0); ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
