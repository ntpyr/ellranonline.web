<?php
$pageTitle = "Download | ELLRAN ONLINE";
$currentPage = "download";
require_once 'includes/header.php';

// Require login
if (!$isLoggedIn) {
    header("Location: login.php");
    exit();
}
?>

    <div class="dl-container">
        <h2>GAME CLIENT</h2>
        <p>Choose your preferred download source for ELLRAN ONLINE.</p>

        <div class="dl-mirrors">
            <a href="http://167.114.3.111/Download/ELLRAN_IClient.rar" class="btn-direct">&#11015; DIRECT DOWNLOAD</a>
            <a href="https://drive.usercontent.google.com/download?id=1Nyu0HZDHLs2n0vUnGQH7nG7Ppx0QgMEF&export=download&authuser=0" class="btn-mirror" target="_blank">Google Drive Mirror</a>
            <a href="https://mega.nz/file/wbwijDTZ#QvoIyG-sheimt0MUEO6OPJMc11sjuv2P81m4NQS3UbA" class="btn-mirror" target="_blank">MEGA.nz Mirror</a>
        </div>

        <div class="sys-req-wrapper" style="margin-bottom: 2px;">
            <h3>WINDOWS SMARTSCREEN WARNING</h3>
            <p style="color: #aaa; margin-bottom: 12px;">Windows may show a security warning because our game client is not commercially signed. This is normal for private servers.</p>
            <table class="sys-req-table">
                <tbody>
                    <tr><th>Step 1</th><td>When you see <strong>"Windows protected your PC"</strong>, click <strong>"More info"</strong></td></tr>
                    <tr><th>Step 2</th><td>Click <strong>"Run anyway"</strong> to proceed with the installation</td></tr>
                    <tr><th>Step 3</th><td>If your antivirus blocks the file, add the ELLRAN folder to your exclusion list</td></tr>
                </tbody>
            </table>
        </div>

        <div class="sys-req-wrapper">
            <h3>SYSTEM REQUIREMENTS</h3>
            <table class="sys-req-table">
                <tbody>
                    <tr><th>OS</th><td>Windows 7 / 8 / 10 / 11 (64-bit)</td></tr>
                    <tr><th>CPU</th><td>Core i3 or higher</td></tr>
                    <tr><th>RAM</th><td>4 GB (8 GB Recommended)</td></tr>
                    <tr><th>GPU</th><td>NVIDIA GT 730 / AMD Equivalent</td></tr>
                    <tr><th>Disk</th><td>5 GB Available Space</td></tr>
                </tbody>
            </table>
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
