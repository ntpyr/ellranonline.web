<?php
$pageTitle = "Change Password | ELLRAN ONLINE";
$currentPage = "change_password";
require_once 'includes/header.php';

// Require login
if (!$isLoggedIn) {
    header("Location: login.php");
    exit();
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // CSRF check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Invalid request. Please try again.";
    } else {
        $currentPass = $_POST['current_password'] ?? '';
        $newPass = $_POST['new_password'] ?? '';
        $confirmPass = $_POST['confirm_password'] ?? '';

        if (empty($currentPass) || empty($newPass) || empty($confirmPass)) {
            $error = "All fields are required.";
        } elseif ($newPass !== $confirmPass) {
            $error = "New passwords do not match.";
        } elseif (strlen($newPass) < 4) {
            $error = "New password must be at least 4 characters.";
        } else {
            // Verify current password
            $verifySql = "SELECT UserNum FROM RanUser.dbo.UserInfo WHERE UserNum = ? AND CONVERT(varchar(255), UserPass) = ?";
            $verifyStmt = sqlsrv_query($conn, $verifySql, array($_SESSION['user_num'], $currentPass));

            if ($verifyStmt && sqlsrv_has_rows($verifyStmt)) {
                // Update password
                $updateSql = "UPDATE RanUser.dbo.UserInfo SET UserPass = ? WHERE UserNum = ?";
                $updateStmt = sqlsrv_query($conn, $updateSql, array($newPass, $_SESSION['user_num']));

                if ($updateStmt) {
                    $success = "Password changed successfully!";
                } else {
                    error_log("ELLRAN password change error: " . print_r(sqlsrv_errors(), true));
                    $error = "Failed to update password. Please try again later.";
                }
            } else {
                $error = "Current password is incorrect.";
            }
        }
    }
}
?>

    <div class="auth-wrapper">
        <div class="auth-card">
            <h2>CHANGE PASSWORD</h2>

            <?php if(!empty($error)): ?>
                <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if(!empty($success)): ?>
                <div class="success-msg"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="form-group">
                    <label>Current Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="current_password" id="curPass" required autocomplete="current-password">
                        <button type="button" class="toggle-password" onclick="togglePass('curPass', this)">Show</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>New Password</label>
                    <div class="password-wrapper">
                        <input type="password" name="new_password" id="newPass" required autocomplete="new-password">
                        <button type="button" class="toggle-password" onclick="togglePass('newPass', this)">Show</button>
                    </div>
                    <div class="password-strength"><div class="password-strength-bar" id="strengthBar"></div></div>
                </div>

                <div class="form-group">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn-auth">UPDATE PASSWORD</button>
            </form>

            <div class="auth-links">
                <a href="my_profile.php">Back to Profile</a>
            </div>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>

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
