<?php
$pageTitle = "Donate | ELLRAN ONLINE";
$currentPage = "donate";
require_once 'includes/header.php';
?>

    <div class="donate-wrapper">
        <div class="donate-header">
            <h1>SUPPORT THE SERVER</h1>
            <p>Your contributions help us keep ELLRAN ONLINE lag-free and updated.</p>
        </div>

        <div class="donate-grid">
            <div class="donate-card">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/59/GCash_logo.svg/1200px-GCash_logo.svg.png" alt="GCash">
                <h3>GCASH</h3>
                <div class="payment-info">
                    <label>Account Number</label>
                    <div>09XX-XXX-XXXX</div>
                    <label>Account Name</label>
                    <div>J*** C*** D.</div>
                </div>
                <a href="https://discord.com/invite/CUyUmM7VF" target="_blank" class="btn-support">Send Receipt to Admin</a>
            </div>

            <div class="donate-card" style="border-top-color: #0070ba;">
                <img src="https://upload.wikimedia.org/wikipedia/commons/b/b5/PayPal.svg" alt="PayPal">
                <h3>PAYPAL</h3>
                <div class="payment-info">
                    <label>PayPal Email</label>
                    <div>Zupista03@gmail.com</div>
                    <label>Currency Support</label>
                    <div>USD / PHP / CAD</div>
                </div>
                <a href="https://www.paypal.com/paypalme/YOUR_LINK_HERE" target="_blank" class="btn-support">Donate via PayPal</a>
            </div>
        </div>

        <div class="notice-box">
            IMPORTANT: All donations are voluntary and non-refundable. Please message the Admin on Discord after your transaction.
        </div>
    </div>

<?php require_once 'includes/footer.php'; ?>
