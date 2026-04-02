<?php
$pageTitle = "Convert Gold | ELLRAN ONLINE";
$currentPage = "convert";
require_once 'includes/header.php';

if (!$isLoggedIn) {
    header('Location: login.php');
    exit;
}

// Constants
$GOLD_PER_DP = 100000; // 100,000 gold = 1 DP
$MIN_GOLD = 100000;    // Minimum 100K gold (= 1 DP)
$MAX_GOLD = 10000000000; // Max 10B gold per conversion (= 100,000 DP)

// Fetch user data
$userID = "";
$userPoints = 0;
$userSql = "SELECT UserID, UserPoint FROM RanUser.dbo.UserInfo WHERE UserNum = ?";
$userStmt = sqlsrv_query($conn, $userSql, array($_SESSION['user_num']));
if ($userStmt) {
    $uRow = sqlsrv_fetch_array($userStmt, SQLSRV_FETCH_ASSOC);
    $userID = $uRow['UserID'] ?? '';
    $userPoints = (int)($uRow['UserPoint'] ?? 0);
}

// Fetch all characters for this user
$characters = array();
$charSql = "SELECT ChaNum, ChaName, ChaLevel, ChaSchool, ChaClass, ChaMoney, ChaOnline FROM RanGame1.dbo.ChaInfo WHERE UserNum = ? AND ChaDeleted = 0 ORDER BY ChaLevel DESC";
$charStmt = sqlsrv_query($conn, $charSql, array($_SESSION['user_num']));
if ($charStmt) {
    while ($c = sqlsrv_fetch_array($charStmt, SQLSRV_FETCH_ASSOC)) {
        $characters[] = $c;
    }
}

$schoolMap = array(0 => 'Sacred Gate', 1 => 'Mystic Peak', 2 => 'Phoenix');
$message = '';
$messageType = '';

// Handle conversion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['convert_gold'])) {
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = "Invalid request. Please try again.";
        $messageType = "error";
    } else {
        $chaNum = (int)$_POST['cha_num'];
        $goldAmount = floatval($_POST['gold_amount']);

        // Validate character belongs to user
        $validChar = null;
        foreach ($characters as $c) {
            if ($c['ChaNum'] === $chaNum) {
                $validChar = $c;
                break;
            }
        }

        if (!$validChar) {
            $message = "Invalid character selected.";
            $messageType = "error";
        } elseif ($validChar['ChaOnline'] != 0) {
            $message = "Character \"" . htmlspecialchars($validChar['ChaName']) . "\" must be OFFLINE to convert gold. Log out of the game first.";
            $messageType = "error";
        } elseif ($goldAmount < $MIN_GOLD) {
            $message = "Minimum conversion is " . number_format($MIN_GOLD) . " gold (= " . number_format($MIN_GOLD / $GOLD_PER_DP) . " DP).";
            $messageType = "error";
        } elseif ($goldAmount > $MAX_GOLD) {
            $message = "Maximum conversion is " . number_format($MAX_GOLD) . " gold (= " . number_format($MAX_GOLD / $GOLD_PER_DP) . " DP) per transaction.";
            $messageType = "error";
        } else {
            // Re-check current gold (prevent race conditions)
            $checkSql = "SELECT ChaMoney, ChaOnline FROM RanGame1.dbo.ChaInfo WHERE ChaNum = ? AND UserNum = ? AND ChaDeleted = 0";
            $checkStmt = sqlsrv_query($conn, $checkSql, array($chaNum, $_SESSION['user_num']));
            $checkRow = $checkStmt ? sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC) : null;

            if (!$checkRow) {
                $message = "Character not found.";
                $messageType = "error";
            } elseif ($checkRow['ChaOnline'] != 0) {
                $message = "Character went online during the request. Please log out first.";
                $messageType = "error";
            } elseif ($checkRow['ChaMoney'] < $goldAmount) {
                $message = "Not enough gold. Character has " . number_format($checkRow['ChaMoney']) . " gold.";
                $messageType = "error";
            } else {
                // Round down to nearest GOLD_PER_DP
                $goldToDeduct = floor($goldAmount / $GOLD_PER_DP) * $GOLD_PER_DP;
                $dpToAward = (int)($goldToDeduct / $GOLD_PER_DP);

                if ($dpToAward < 1) {
                    $message = "Amount too small. Minimum " . number_format($GOLD_PER_DP) . " gold for 1 DP.";
                    $messageType = "error";
                } else {
                    // Transaction: deduct gold + add DP + log
                    sqlsrv_begin_transaction($conn);
                    $ok = true;

                    // Deduct gold from character
                    $deductSql = "UPDATE RanGame1.dbo.ChaInfo SET ChaMoney = ChaMoney - ? WHERE ChaNum = ? AND UserNum = ? AND ChaMoney >= ? AND ChaOnline = 0";
                    $deductStmt = sqlsrv_query($conn, $deductSql, array($goldToDeduct, $chaNum, $_SESSION['user_num'], $goldToDeduct));
                    if (!$deductStmt || sqlsrv_rows_affected($deductStmt) !== 1) $ok = false;

                    // Add DP to user account
                    if ($ok) {
                        $addSql = "UPDATE RanUser.dbo.UserInfo SET UserPoint = UserPoint + ? WHERE UserNum = ?";
                        $addStmt = sqlsrv_query($conn, $addSql, array($dpToAward, $_SESSION['user_num']));
                        if (!$addStmt || sqlsrv_rows_affected($addStmt) !== 1) $ok = false;
                    }

                    // Log the conversion
                    if ($ok) {
                        $logSql = "INSERT INTO RanShop.dbo.GoldConversion (UserNum, UserID, ChaName, GoldAmount, DPAwarded, IPAddress) VALUES (?, ?, ?, ?, ?, ?)";
                        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
                        $logStmt = sqlsrv_query($conn, $logSql, array($_SESSION['user_num'], $userID, $validChar['ChaName'], $goldToDeduct, $dpToAward, $ip));
                        if (!$logStmt) $ok = false;
                    }

                    if ($ok) {
                        sqlsrv_commit($conn);
                        $userPoints += $dpToAward;
                        $message = "Converted " . number_format($goldToDeduct) . " gold into " . number_format($dpToAward) . " DP from \"" . htmlspecialchars($validChar['ChaName']) . "\". You now have " . number_format($userPoints) . " DP.";
                        $messageType = "success";

                        // Refresh character data
                        $characters = array();
                        $charStmt2 = sqlsrv_query($conn, $charSql, array($_SESSION['user_num']));
                        if ($charStmt2) {
                            while ($c2 = sqlsrv_fetch_array($charStmt2, SQLSRV_FETCH_ASSOC)) {
                                $characters[] = $c2;
                            }
                        }
                    } else {
                        sqlsrv_rollback($conn);
                        $message = "Conversion failed. Please try again.";
                        $messageType = "error";
                    }
                }
            }
        }
    }
}

// Fetch recent conversions
$recentConversions = array();
$rcSql = "SELECT TOP 5 ChaName, GoldAmount, DPAwarded, ConvertedAt FROM RanShop.dbo.GoldConversion WHERE UserNum = ? ORDER BY ConvertedAt DESC";
$rcStmt = sqlsrv_query($conn, $rcSql, array($_SESSION['user_num']));
if ($rcStmt) {
    while ($rc = sqlsrv_fetch_array($rcStmt, SQLSRV_FETCH_ASSOC)) {
        $recentConversions[] = $rc;
    }
}
?>

    <div class="auth-wrapper" style="align-items: flex-start; padding-top: 100px;">
        <div class="auth-card auth-card-wide" style="max-width: 700px;">

            <!-- Header -->
            <div class="section-tag">GOLD EXCHANGE</div>
            <h2 style="margin-bottom: 10px;">CONVERT GOLD TO DP</h2>
            <p style="font-family: 'Inter', sans-serif; color: #7a8490; font-size: 0.88rem; margin-bottom: 25px; line-height: 1.6;">
                Exchange your in-game gold for Donation Points. Use DP to buy premium items from the
                <a href="shop.php" style="color: #FFB800; text-decoration: none; font-weight: 700;">Item Shop</a>.
            </p>

            <!-- Rate Info -->
            <div style="display: flex; gap: 2px; margin-bottom: 25px;">
                <div class="proof-stat" style="flex: 1; padding: 18px 12px;">
                    <div class="proof-stat-value" style="font-size: 1.6rem;"><?php echo number_format($GOLD_PER_DP); ?></div>
                    <div class="proof-stat-label" style="font-size: 0.6rem;">GOLD PER 1 DP</div>
                </div>
                <div class="proof-stat" style="flex: 1; padding: 18px 12px;">
                    <div class="proof-stat-value" style="font-size: 1.6rem;"><?php echo number_format($userPoints); ?></div>
                    <div class="proof-stat-label" style="font-size: 0.6rem;">YOUR DP BALANCE</div>
                </div>
            </div>

            <?php if ($message): ?>
            <div class="<?php echo $messageType === 'success' ? 'success-msg' : 'error-msg'; ?>">
                <?php echo $message; ?>
            </div>
            <?php endif; ?>

            <?php if (empty($characters)): ?>
            <div class="error-msg">You have no characters. Create a character in-game first.</div>
            <?php else: ?>

            <!-- Character Selection + Conversion Form -->
            <form method="POST" action="convert.php" id="convertForm">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <input type="hidden" name="convert_gold" value="1">

                <div class="form-group">
                    <label>SELECT CHARACTER</label>
                    <div style="display: flex; flex-direction: column; gap: 2px;">
                        <?php foreach ($characters as $idx => $c):
                            $school = $schoolMap[$c['ChaSchool'] ?? 0] ?? 'Unknown';
                            $isOnline = ($c['ChaOnline'] != 0);
                            $gold = $c['ChaMoney'];
                        ?>
                        <label style="display: flex; align-items: center; gap: 12px; padding: 14px; background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); cursor: <?php echo $isOnline ? 'not-allowed' : 'pointer'; ?>; transition: 0.2s; opacity: <?php echo $isOnline ? '0.4' : '1'; ?>;"
                               <?php if (!$isOnline): ?>onclick="document.getElementById('cha_<?php echo $c['ChaNum']; ?>').checked = true; updateMaxGold(<?php echo $gold; ?>);"<?php endif; ?>>
                            <input type="radio" name="cha_num" id="cha_<?php echo $c['ChaNum']; ?>" value="<?php echo $c['ChaNum']; ?>" <?php echo $isOnline ? 'disabled' : ''; ?> <?php echo ($idx === 0 && !$isOnline) ? 'checked' : ''; ?> style="accent-color: #FFB800;">
                            <div style="flex: 1;">
                                <div style="font-family: 'Rajdhani', sans-serif; font-weight: 700; font-size: 1rem; color: #e0e4ea; text-transform: uppercase; letter-spacing: 1px;">
                                    <?php echo htmlspecialchars($c['ChaName']); ?>
                                </div>
                                <div style="font-family: 'Inter', sans-serif; font-size: 0.75rem; color: #5a6470;">
                                    <?php echo $school; ?> &bull; Lv. <?php echo $c['ChaLevel']; ?>
                                    <?php if ($isOnline): ?><span style="color: #FF5252;"> &bull; ONLINE (log out first)</span><?php endif; ?>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-family: 'Teko', sans-serif; font-size: 1.4rem; font-weight: 700; color: #FFB800; line-height: 1;">
                                    <?php echo number_format($gold); ?>
                                </div>
                                <div style="font-family: 'Rajdhani', sans-serif; font-size: 0.6rem; color: #4a5460; text-transform: uppercase; letter-spacing: 2px;">GOLD</div>
                            </div>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label>GOLD AMOUNT TO CONVERT</label>
                    <input type="number" name="gold_amount" id="goldInput" min="<?php echo $MIN_GOLD; ?>" max="<?php echo $MAX_GOLD; ?>" step="<?php echo $GOLD_PER_DP; ?>" placeholder="Enter gold amount (min <?php echo number_format($MIN_GOLD); ?>)" required oninput="updatePreview()">
                </div>

                <!-- Conversion Preview -->
                <div id="convPreview" style="display: none; background: rgba(255,184,0,0.06); border: 1px solid rgba(255,184,0,0.2); padding: 16px; margin-bottom: 20px; text-align: center;">
                    <div style="font-family: 'Rajdhani', sans-serif; font-size: 0.7rem; color: #5a6470; text-transform: uppercase; letter-spacing: 2px; margin-bottom: 6px;">YOU WILL RECEIVE</div>
                    <div style="font-family: 'Teko', sans-serif; font-size: 2.5rem; font-weight: 700; color: #FFB800; line-height: 1;" id="dpPreview">0</div>
                    <div style="font-family: 'Rajdhani', sans-serif; font-size: 0.7rem; color: #5a6470; text-transform: uppercase; letter-spacing: 2px;">DONATION POINTS</div>
                </div>

                <button type="submit" class="btn-auth" onclick="return confirm('Convert gold to DP? This cannot be undone.');" id="convertBtn">
                    CONVERT NOW
                </button>
            </form>

            <?php endif; ?>

            <!-- Quick Convert Buttons -->
            <?php if (!empty($characters)): ?>
            <div style="margin-top: 15px; display: flex; gap: 6px; flex-wrap: wrap; justify-content: center;">
                <button type="button" onclick="setGold(1000000)" style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); color: #7a8490; padding: 6px 14px; font-family: 'Rajdhani', sans-serif; font-size: 0.72rem; font-weight: 700; cursor: pointer; text-transform: uppercase; letter-spacing: 1px;">1M</button>
                <button type="button" onclick="setGold(10000000)" style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); color: #7a8490; padding: 6px 14px; font-family: 'Rajdhani', sans-serif; font-size: 0.72rem; font-weight: 700; cursor: pointer; text-transform: uppercase; letter-spacing: 1px;">10M</button>
                <button type="button" onclick="setGold(100000000)" style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); color: #7a8490; padding: 6px 14px; font-family: 'Rajdhani', sans-serif; font-size: 0.72rem; font-weight: 700; cursor: pointer; text-transform: uppercase; letter-spacing: 1px;">100M</button>
                <button type="button" onclick="setGold(1000000000)" style="background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); color: #7a8490; padding: 6px 14px; font-family: 'Rajdhani', sans-serif; font-size: 0.72rem; font-weight: 700; cursor: pointer; text-transform: uppercase; letter-spacing: 1px;">1B</button>
                <button type="button" onclick="setGoldMax()" style="background: rgba(255,184,0,0.08); border: 1px solid rgba(255,184,0,0.2); color: #FFB800; padding: 6px 14px; font-family: 'Rajdhani', sans-serif; font-size: 0.72rem; font-weight: 700; cursor: pointer; text-transform: uppercase; letter-spacing: 1px;">MAX</button>
            </div>
            <?php endif; ?>

            <!-- Recent Conversions -->
            <?php if (!empty($recentConversions)): ?>
            <div style="margin-top: 30px; border-top: 1px solid rgba(255,255,255,0.06); padding-top: 20px;">
                <div class="section-tag" style="font-size: 0.65rem;">CONVERSION HISTORY</div>
                <?php foreach ($recentConversions as $rc):
                    $convDate = ($rc['ConvertedAt'] instanceof DateTime) ? $rc['ConvertedAt']->format('M d, H:i') : $rc['ConvertedAt'];
                ?>
                <div style="display: flex; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid rgba(255,255,255,0.04); font-family: 'Inter', sans-serif; font-size: 0.82rem;">
                    <span style="color: #7a8490; flex: 1;"><?php echo htmlspecialchars($rc['ChaName']); ?></span>
                    <span style="color: #FF5252; font-weight: 600;">-<?php echo number_format($rc['GoldAmount']); ?> gold</span>
                    <span style="color: #4CAF50; font-weight: 600;">+<?php echo number_format($rc['DPAwarded']); ?> DP</span>
                    <span style="color: #4a5460; font-size: 0.75rem; min-width: 90px; text-align: right;"><?php echo $convDate; ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="auth-links" style="margin-top: 20px;">
                <a href="shop.php">Browse Item Shop</a>
            </div>
        </div>
    </div>

    <script>
    var maxGold = 0;
    var goldPerDP = <?php echo $GOLD_PER_DP; ?>;

    // Set initial max gold from first checked character
    (function() {
        var checked = document.querySelector('input[name="cha_num"]:checked');
        if (checked) {
            var label = checked.closest('label');
            var goldEl = label.querySelector('[style*="Teko"]');
            if (goldEl) {
                maxGold = parseFloat(goldEl.textContent.replace(/,/g, ''));
            }
        }
    })();

    function updateMaxGold(gold) {
        maxGold = gold;
        updatePreview();
    }

    function setGold(amount) {
        var input = document.getElementById('goldInput');
        var actual = Math.min(amount, maxGold);
        actual = Math.floor(actual / goldPerDP) * goldPerDP;
        input.value = actual;
        updatePreview();
    }

    function setGoldMax() {
        var input = document.getElementById('goldInput');
        var maxConv = Math.min(maxGold, <?php echo $MAX_GOLD; ?>);
        maxConv = Math.floor(maxConv / goldPerDP) * goldPerDP;
        input.value = maxConv;
        updatePreview();
    }

    function updatePreview() {
        var input = document.getElementById('goldInput');
        var preview = document.getElementById('convPreview');
        var dpEl = document.getElementById('dpPreview');
        var val = parseFloat(input.value) || 0;
        var dp = Math.floor(val / goldPerDP);
        if (dp > 0) {
            preview.style.display = 'block';
            dpEl.textContent = dp.toLocaleString();
        } else {
            preview.style.display = 'none';
        }
    }
    </script>

<?php require_once 'includes/footer.php'; ?>
