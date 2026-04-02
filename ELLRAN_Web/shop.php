<?php
$pageTitle = "Item Shop | ELLRAN ONLINE";
$currentPage = "shop";
require_once 'includes/header.php';

// Fetch user data if logged in
$userID = "";
$userPoints = 0;

if ($isLoggedIn) {
    $userSql = "SELECT UserID, UserPoint FROM RanUser.dbo.UserInfo WHERE UserNum = ?";
    $userStmt = sqlsrv_query($conn, $userSql, array($_SESSION['user_num']));
    if ($userStmt) {
        $uRow = sqlsrv_fetch_array($userStmt, SQLSRV_FETCH_ASSOC);
        $userID = $uRow['UserID'] ?? '';
        $userPoints = (int)($uRow['UserPoint'] ?? 0);
    }
}

$message = '';
$messageType = '';

// Handle purchase (requires login)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buy_product'])) {
    if (!$isLoggedIn) {
        $message = "You must be logged in to purchase items.";
        $messageType = "error";
    } elseif (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $message = "Invalid request. Please try again.";
        $messageType = "error";
    } else {
        $productNum = (int)$_POST['buy_product'];
        $itemSql = "SELECT ProductNum, ItemName, ItemMoney, ItemStock, ItemVisible FROM RanShop.dbo.ShopItemMap WHERE ProductNum = ?";
        $itemStmt = sqlsrv_query($conn, $itemSql, array($productNum));
        $item = $itemStmt ? sqlsrv_fetch_array($itemStmt, SQLSRV_FETCH_ASSOC) : null;

        if (!$item || $item['ItemVisible'] != 1 || $item['ItemMoney'] <= 0) {
            $message = "Item not available.";
            $messageType = "error";
        } else {
            $ptSql = "SELECT UserPoint FROM RanUser.dbo.UserInfo WHERE UserNum = ?";
            $ptStmt = sqlsrv_query($conn, $ptSql, array($_SESSION['user_num']));
            $ptRow = $ptStmt ? sqlsrv_fetch_array($ptStmt, SQLSRV_FETCH_ASSOC) : null;
            $currentPoints = (int)($ptRow['UserPoint'] ?? 0);

            if ($currentPoints < $item['ItemMoney']) {
                $message = "Not enough DP. You need " . number_format($item['ItemMoney']) . " but have " . number_format($currentPoints) . ".";
                $messageType = "error";
            } else {
                sqlsrv_begin_transaction($conn);
                $ok = true;

                $deductSql = "UPDATE RanUser.dbo.UserInfo SET UserPoint = UserPoint - ? WHERE UserNum = ? AND UserPoint >= ?";
                $deductStmt = sqlsrv_query($conn, $deductSql, array($item['ItemMoney'], $_SESSION['user_num'], $item['ItemMoney']));
                if (!$deductStmt || sqlsrv_rows_affected($deductStmt) !== 1) $ok = false;

                if ($ok) {
                    $purSql = "INSERT INTO RanShop.dbo.ShopPurchase (UserUID, ProductNum, PurPrice, PurFlag, PurDate) VALUES (?, ?, ?, 0, GETDATE())";
                    $purStmt = sqlsrv_query($conn, $purSql, array($userID, $productNum, $item['ItemMoney']));
                    if (!$purStmt) $ok = false;
                }

                if ($ok && $item['ItemStock'] > 0) {
                    $stockSql = "UPDATE RanShop.dbo.ShopItemMap SET ItemStock = ItemStock - 1 WHERE ProductNum = ? AND ItemStock > 0";
                    $stockStmt = sqlsrv_query($conn, $stockSql, array($productNum));
                    if (!$stockStmt || sqlsrv_rows_affected($stockStmt) !== 1) $ok = false;
                }

                if ($ok) {
                    sqlsrv_commit($conn);
                    $userPoints = $currentPoints - $item['ItemMoney'];
                    $message = "Purchase successful! \"" . htmlspecialchars($item['ItemName']) . "\" will be delivered to your account.";
                    $messageType = "success";
                } else {
                    sqlsrv_rollback($conn);
                    $message = "Purchase failed. Please try again.";
                    $messageType = "error";
                }
            }
        }
    }
}

// Fetch all visible shop items
$shopItems = array();
$shopSql = "SELECT ProductNum, ItemMain, ItemSub, ItemName, ItemMoney, Category, ItemStock, Duration, ItemComment, ItemType, ItemClass, ItemGender FROM RanShop.dbo.ShopItemMap WHERE ItemVisible = 1 AND ItemMoney > 0 ORDER BY Category, ItemOrder, ProductNum";
$shopStmt = sqlsrv_query($conn, $shopSql);
if ($shopStmt) {
    while ($s = sqlsrv_fetch_array($shopStmt, SQLSRV_FETCH_ASSOC)) {
        $shopItems[] = $s;
    }
}

// Category map
$categoryNames = array(0 => 'Costumes', 1 => 'Weapons', 2 => 'Accessories', 3 => 'Pets', 4 => 'Consumables');
$categoryIcons = array(
    0 => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.38 3.46L16 2 12 5.5 8 2 3.62 3.46a2 2 0 0 0-1.34 2.23l.58 3.47a1 1 0 0 0 .99.84H6v10c0 1.1.9 2 2 2h8a2 2 0 0 0 2-2V10h2.15a1 1 0 0 0 .99-.84l.58-3.47a2 2 0 0 0-1.34-2.23z"/></svg>',
    1 => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14.5 17.5L3 6V3h3l11.5 11.5"/><path d="M13 19l6-6"/><path d="M16 16l4 4"/><path d="M19 21l2-2"/></svg>',
    2 => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>',
    3 => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a5 5 0 0 1 5 5c0 2-1.5 3.5-3 4.5V14h-4v-2.5C8.5 10.5 7 9 7 7a5 5 0 0 1 5-5z"/><path d="M10 14v4a2 2 0 0 0 4 0v-4"/></svg>',
    4 => '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>',
);

// Count items per category
$catCounts = array();
foreach ($shopItems as $si) {
    $cat = $si['Category'] ?? 0;
    $catCounts[$cat] = ($catCounts[$cat] ?? 0) + 1;
}

// Fetch recent purchases
$myPurchases = array();
if ($isLoggedIn) {
    $myPurSql = "SELECT TOP 5 p.PurDate, p.PurPrice, p.PurFlag, s.ItemName FROM RanShop.dbo.ShopPurchase p LEFT JOIN RanShop.dbo.ShopItemMap s ON p.ProductNum = s.ProductNum WHERE p.UserUID = ? ORDER BY p.PurDate DESC";
    $myPurStmt = sqlsrv_query($conn, $myPurSql, array($userID));
    if ($myPurStmt) while ($mp = sqlsrv_fetch_array($myPurStmt, SQLSRV_FETCH_ASSOC)) $myPurchases[] = $mp;
}
?>

    <div class="shop-wrapper">

        <!-- Shop Header -->
        <div class="shop-header revealed">
            <div class="shop-header-left">
                <div class="section-tag">ITEM SHOP</div>
                <h1 class="shop-title">REQUISITION CENTER</h1>
                <p class="shop-subtitle">Spend your Donation Points on exclusive gear and items.</p>
            </div>
            <?php if ($isLoggedIn): ?>
            <div class="shop-balance-card">
                <div class="balance-label">YOUR BALANCE</div>
                <div class="balance-value"><?php echo number_format($userPoints); ?></div>
                <div class="balance-unit">DONATION POINTS</div>
            </div>
            <?php else: ?>
            <div class="shop-balance-card">
                <div class="balance-label">NOT LOGGED IN</div>
                <a href="login.php" class="btn-buy" style="margin-top: 8px; display: inline-block; text-decoration: none;">LOG IN TO BUY</a>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($message): ?>
        <div class="<?php echo $messageType === 'success' ? 'success-msg' : 'error-msg'; ?>" style="margin-bottom: 2px;">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($shopItems)): ?>
        <!-- ═══════ CATEGORY TABS ═══════ -->
        <div class="shop-tabs-bar revealed">
            <button class="shop-tab active" data-cat="all" onclick="filterShop('all', this)">
                <span class="tab-label">ALL ITEMS</span>
                <span class="tab-count"><?php echo count($shopItems); ?></span>
            </button>
            <?php foreach ($categoryNames as $catId => $catName): if (isset($catCounts[$catId])): ?>
            <button class="shop-tab" data-cat="<?php echo $catId; ?>" onclick="filterShop(<?php echo $catId; ?>, this)">
                <span class="tab-icon"><?php echo $categoryIcons[$catId] ?? ''; ?></span>
                <span class="tab-label"><?php echo strtoupper($catName); ?></span>
                <span class="tab-count"><?php echo $catCounts[$catId]; ?></span>
            </button>
            <?php endif; endforeach; ?>
        </div>

        <!-- ═══════ FILTER PILLS ═══════ -->
        <div class="shop-filters revealed">
            <div class="filter-group">
                <span class="filter-group-label">Class:</span>
                <button class="filter-pill active" onclick="filterClass('all', this)">All</button>
                <button class="filter-pill" onclick="filterClass('sacred-gate', this)">Sacred Gate</button>
                <button class="filter-pill" onclick="filterClass('mystic-peak', this)">Mystic Peak</button>
                <button class="filter-pill" onclick="filterClass('phoenix', this)">Phoenix</button>
            </div>
            <div class="filter-group">
                <span class="filter-group-label">Gender:</span>
                <button class="filter-pill active" onclick="filterGender('all', this)">All</button>
                <button class="filter-pill" onclick="filterGender('male', this)">Male</button>
                <button class="filter-pill" onclick="filterGender('female', this)">Female</button>
                <button class="filter-pill" onclick="filterGender('unisex', this)">Unisex</button>
            </div>
        </div>

        <!-- ═══════ ITEM GRID ═══════ -->
        <div class="shop-grid" id="shopGrid">
            <?php foreach ($shopItems as $si): ?>
            <div class="shop-card revealed"
                 data-cat="<?php echo $si['Category']; ?>"
                 data-type="<?php echo htmlspecialchars($si['ItemType'] ?? 'general'); ?>"
                 data-class="<?php echo htmlspecialchars($si['ItemClass'] ?? 'all'); ?>"
                 data-gender="<?php echo htmlspecialchars($si['ItemGender'] ?? 'unisex'); ?>">
                <div class="shop-card-inner">
                    <div class="shop-card-top-row">
                        <span class="shop-item-type-badge"><?php echo ucfirst($si['ItemType'] ?? 'item'); ?></span>
                        <?php if ($si['ItemGender'] !== 'unisex'): ?>
                        <span class="shop-item-gender-badge gender-<?php echo $si['ItemGender']; ?>"><?php echo ucfirst($si['ItemGender']); ?></span>
                        <?php endif; ?>
                    </div>
                    <h3 class="shop-item-name"><?php echo htmlspecialchars($si['ItemName']); ?></h3>
                    <div class="shop-item-meta">
                        <?php if (!empty($si['Duration'])): ?>
                        <span class="shop-item-duration"><?php echo htmlspecialchars($si['Duration']); ?></span>
                        <?php endif; ?>
                        <?php if ($si['ItemClass'] !== 'all'): ?>
                        <span class="shop-item-class"><?php echo ucwords(str_replace('-', ' ', $si['ItemClass'])); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="shop-item-stock">
                        <?php if ($si['ItemStock'] == 0): ?>
                            <span class="stock-unlimited">Unlimited Stock</span>
                        <?php else: ?>
                            <span class="stock-limited"><?php echo $si['ItemStock']; ?> remaining</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="shop-card-footer">
                    <div class="shop-item-price">
                        <span class="price-value"><?php echo number_format($si['ItemMoney']); ?></span>
                        <span class="price-label">DP</span>
                    </div>
                    <?php if ($isLoggedIn): ?>
                    <form method="POST" action="shop.php" onsubmit="return confirm('Purchase &quot;<?php echo htmlspecialchars($si['ItemName'], ENT_QUOTES); ?>&quot; for <?php echo number_format($si['ItemMoney']); ?> DP?');">
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                        <input type="hidden" name="buy_product" value="<?php echo $si['ProductNum']; ?>">
                        <button type="submit" class="btn-buy" <?php echo ($userPoints < $si['ItemMoney']) ? 'disabled' : ''; ?>>
                            <?php echo ($userPoints < $si['ItemMoney']) ? 'NEED MORE DP' : 'BUY'; ?>
                        </button>
                    </form>
                    <?php else: ?>
                    <a href="login.php" class="btn-buy" style="text-decoration: none;">LOG IN</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- No Results (hidden by default) -->
        <div class="shop-no-results" id="shopNoResults" style="display: none;">
            <div class="section-tag">NO MATCH</div>
            <p>No items found for the selected filters. Try a different combination.</p>
        </div>

        <?php endif; ?>

        <!-- Recent Purchases -->
        <?php if (!empty($myPurchases)): ?>
        <div class="tac-panel revealed" style="margin-top: 2px;">
            <div class="section-tag">TRANSACTION LOG</div>
            <h2 class="about-heading">RECENT PURCHASES</h2>
            <div class="purchase-log">
                <?php foreach ($myPurchases as $mp):
                    $purDate = ($mp['PurDate'] instanceof DateTime) ? $mp['PurDate']->format('M d, Y H:i') : $mp['PurDate'];
                    $flagLabel = ($mp['PurFlag'] == 0) ? 'Pending' : 'Delivered';
                    $flagClass = ($mp['PurFlag'] == 0) ? 'pur-pending' : 'pur-delivered';
                ?>
                <div class="purchase-row">
                    <div class="purchase-name"><?php echo htmlspecialchars($mp['ItemName'] ?? 'Unknown Item'); ?></div>
                    <div class="purchase-cost"><?php echo number_format($mp['PurPrice']); ?> DP</div>
                    <div class="purchase-status <?php echo $flagClass; ?>"><?php echo $flagLabel; ?></div>
                    <div class="purchase-date"><?php echo $purDate; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="shop-notice revealed">
            Items are delivered to your account automatically. Log into the game to collect purchased items from your inventory.
        </div>

        <!-- Gold Conversion CTA -->
        <div class="tac-panel revealed" style="margin-top: 2px; text-align: center;">
            <div class="section-tag" style="justify-content: center;">GOLD EXCHANGE</div>
            <h2 class="about-heading" style="font-size: 2rem;">NEED MORE DP?</h2>
            <p style="font-family: 'Inter', sans-serif; color: #7a8490; font-size: 0.95rem; margin-bottom: 20px;">Convert your in-game gold to Donation Points. <strong style="color: #FFB800;">100,000 gold = 1 DP</strong></p>
            <a href="convert.php" class="btn-main" style="display: inline-block;">CONVERT GOLD NOW</a>
        </div>
    </div>

    <!-- Shop Filter Script -->
    <script>
    var activeCat = 'all';
    var activeClass = 'all';
    var activeGender = 'all';

    function filterShop(cat, btn) {
        activeCat = cat;
        document.querySelectorAll('.shop-tab').forEach(function(t) { t.classList.remove('active'); });
        btn.classList.add('active');
        applyFilters();
    }

    function filterClass(cls, btn) {
        activeClass = cls;
        btn.parentNode.querySelectorAll('.filter-pill').forEach(function(p) { p.classList.remove('active'); });
        btn.classList.add('active');
        applyFilters();
    }

    function filterGender(gen, btn) {
        activeGender = gen;
        btn.parentNode.querySelectorAll('.filter-pill').forEach(function(p) { p.classList.remove('active'); });
        btn.classList.add('active');
        applyFilters();
    }

    function applyFilters() {
        var cards = document.querySelectorAll('.shop-card');
        var visible = 0;
        for (var i = 0; i < cards.length; i++) {
            var card = cards[i];
            var catMatch = (activeCat === 'all' || card.dataset.cat == activeCat);
            var classMatch = (activeClass === 'all' || card.dataset['class'] === activeClass || card.dataset['class'] === 'all');
            var genderMatch = (activeGender === 'all' || card.dataset.gender === activeGender || card.dataset.gender === 'unisex');

            if (catMatch && classMatch && genderMatch) {
                card.style.display = '';
                visible++;
            } else {
                card.style.display = 'none';
            }
        }
        var noResults = document.getElementById('shopNoResults');
        if (noResults) noResults.style.display = visible === 0 ? 'block' : 'none';
    }

    // Scroll reveal
    var reveals = document.querySelectorAll('.reveal, .reveal-child');
    function checkReveal() {
        for (var i = 0; i < reveals.length; i++) {
            var el = reveals[i];
            var top = el.getBoundingClientRect().top;
            if (top < window.innerHeight * 0.88) el.classList.add('revealed');
        }
    }
    window.addEventListener('scroll', checkReveal);
    checkReveal();
    </script>

<?php require_once 'includes/footer.php'; ?>
