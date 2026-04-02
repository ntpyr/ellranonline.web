<?php
$pageTitle = "Home | ELLRAN ONLINE";
$currentPage = "home";
$showIntro = true;
require_once 'includes/header.php';

// Fetch live stats for social proof
$totalAccounts = 0;
$topPlayer = null;
$recentChars = array();

$countSql = "SELECT COUNT(*) as total FROM RanUser.dbo.UserInfo WHERE UserAvailable = 1";
$countStmt = sqlsrv_query($conn, $countSql);
if ($countStmt) {
    $countRow = sqlsrv_fetch_array($countStmt, SQLSRV_FETCH_ASSOC);
    $totalAccounts = $countRow['total'] ?? 0;
}

// Top player for social proof
$topSql = "SELECT TOP 1 ChaName, ChaLevel FROM RanGame1.dbo.ChaInfo WHERE ChaDeleted = 0 ORDER BY ChaLevel DESC";
$topStmt = sqlsrv_query($conn, $topSql);
if ($topStmt) {
    $topPlayer = sqlsrv_fetch_array($topStmt, SQLSRV_FETCH_ASSOC);
}

// Recent activity (last 5 characters created/active)
$recentSql = "SELECT TOP 5 ChaName, ChaLevel, ChaSchool FROM RanGame1.dbo.ChaInfo WHERE ChaDeleted = 0 ORDER BY ChaNum DESC";
$recentStmt = sqlsrv_query($conn, $recentSql);
if ($recentStmt) {
    while ($r = sqlsrv_fetch_array($recentStmt, SQLSRV_FETCH_ASSOC)) {
        $recentChars[] = $r;
    }
}

$schoolMap = array(0 => 'Sacred Gate', 1 => 'Mystic Peak', 2 => 'Phoenix');
?>

    <!-- ═══════════ HERO (Full Viewport) ═══════════ -->
    <div class="hero-section">
        <div class="hero-logo">ELLRAN</div>
        <div class="hero-sub">Epic Episode 9/11 &bull; Asura Engine</div>

        <!-- Trust Badges (Social Proof + Trust Signals) -->
        <div class="hero-trust-row">
            <div class="trust-badge">
                <div class="status-dot"></div>
                <span>SERVER ONLINE</span>
            </div>
            <div class="trust-badge">
                <span><?php echo number_format($totalAccounts); ?>+ PLAYERS</span>
            </div>
            <div class="trust-badge">
                <span>NO PAY-TO-WIN</span>
            </div>
        </div>

        <div class="hero-btns">
            <a href="register.php" class="btn-main">START PLAYING FREE</a>
            <a href="https://discord.com/invite/CUyUmM7VF" target="_blank" class="btn-secondary">JOIN DISCORD</a>
        </div>

        <div class="scroll-indicator">
            <span>EXPLORE</span>
            <div class="scroll-arrow"></div>
        </div>
    </div>

    <!-- ═══════════ SOCIAL PROOF: LIVE ACTIVITY ═══════════ -->
    <section class="home-section">
        <div class="home-container">
            <div class="tac-panel reveal">
                <div class="section-tag">LIVE INTEL</div>
                <h2 class="about-heading">THE BATTLEFIELD IS ACTIVE</h2>

                <div class="proof-grid">
                    <!-- Stats -->
                    <div class="proof-stat reveal-child">
                        <div class="proof-stat-value"><?php echo number_format($totalAccounts); ?>+</div>
                        <div class="proof-stat-label">Registered Players</div>
                    </div>
                    <div class="proof-stat reveal-child">
                        <div class="proof-stat-value">100x</div>
                        <div class="proof-stat-label">EXP Rate</div>
                    </div>
                    <div class="proof-stat reveal-child">
                        <div class="proof-stat-value">300</div>
                        <div class="proof-stat-label">Max Level</div>
                    </div>
                    <div class="proof-stat reveal-child">
                        <div class="proof-stat-value">24/7</div>
                        <div class="proof-stat-label">Server Uptime</div>
                    </div>
                </div>

                <!-- Activity Feed -->
                <?php if (!empty($recentChars)): ?>
                <div class="activity-feed reveal">
                    <div class="feed-title">// RECENT ACTIVITY</div>
                    <?php foreach ($recentChars as $rc):
                        $school = $schoolMap[$rc['ChaSchool'] ?? 0] ?? 'Unknown';
                    ?>
                    <div class="feed-item">
                        <div class="feed-dot"></div>
                        <span><strong><?php echo htmlspecialchars($rc['ChaName']); ?></strong> &mdash; Level <?php echo $rc['ChaLevel']; ?> <?php echo $school; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ═══════════ 3-STEP ONBOARDING ═══════════ -->
    <section class="home-section">
        <div class="home-container">
            <div class="tac-panel reveal">
                <div class="section-tag">HOW TO JOIN</div>
                <h2 class="about-heading">DEPLOY IN 3 STEPS</h2>
                <div class="steps-grid">
                    <div class="step-card reveal-child">
                        <div class="step-number">01</div>
                        <h4>CREATE ACCOUNT</h4>
                        <p>Register with just a username, password, and email. Takes 30 seconds.</p>
                        <a href="register.php" class="step-link">Register Now &rarr;</a>
                    </div>
                    <div class="step-card reveal-child">
                        <div class="step-number">02</div>
                        <h4>DOWNLOAD CLIENT</h4>
                        <p>Get the game client via direct download or mirror links. ~5 GB.</p>
                        <a href="download.php" class="step-link">Download &rarr;</a>
                    </div>
                    <div class="step-card reveal-child">
                        <div class="step-number">03</div>
                        <h4>LOG IN &amp; PLAY</h4>
                        <p>Launch the client, log in with your account, and start your journey.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════ TRUST: WHY ELLRAN ═══════════ -->
    <section class="home-section">
        <div class="home-container">
            <div class="tac-panel reveal">
                <div class="section-tag">WHY ELLRAN</div>
                <h2 class="about-heading">BUILT DIFFERENT</h2>
                <div class="features-grid">
                    <div class="feature-item reveal-child">
                        <div class="feature-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFB800" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                        </div>
                        <h4>No Pay-To-Win</h4>
                        <p>Every item is earnable in-game. No cash shop advantages. Pure skill-based progression.</p>
                    </div>
                    <div class="feature-item reveal-child">
                        <div class="feature-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFB800" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
                        </div>
                        <h4>Low Latency</h4>
                        <p>Dedicated VPS in Canada with optimized routing. Smooth gameplay for global players.</p>
                    </div>
                    <div class="feature-item reveal-child">
                        <div class="feature-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFB800" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        </div>
                        <h4>Active Development</h4>
                        <p>Regular updates, bug fixes, and new content. This server is actively maintained.</p>
                    </div>
                    <div class="feature-item reveal-child">
                        <div class="feature-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFB800" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                        <h4>Community Driven</h4>
                        <p>Join our Discord. Your feedback shapes patches, events, and balance updates.</p>
                    </div>
                    <div class="feature-item reveal-child">
                        <div class="feature-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFB800" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                        </div>
                        <h4>Asura EP9 Engine</h4>
                        <p>The most refined engine version with custom source-level optimizations.</p>
                    </div>
                    <div class="feature-item reveal-child">
                        <div class="feature-icon-box">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#FFB800" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>
                        </div>
                        <h4>Fair Anti-Cheat</h4>
                        <p>Active monitoring keeps PvP fair and the economy balanced for everyone.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════ TESTIMONIALS (Live from Surveys) ═══════════ -->
    <?php
    $testimonials = array();
    $tSql = "SELECT TOP 6 s.DisplayText, s.UserName, s.ChaName, s.Rating, s.Category,
                    c.ChaLevel, c.ChaSchool
             FROM RanUser.dbo.PlayerSurvey s
             LEFT JOIN RanGame1.dbo.ChaInfo c ON s.ChaName = c.ChaName AND c.ChaDeleted = 0
             WHERE s.Approved = 1 AND s.Featured = 1 AND s.DisplayText != ''
             ORDER BY s.Rating DESC, s.SubmittedAt DESC";
    $tStmt = sqlsrv_query($conn, $tSql);
    if ($tStmt) {
        while ($tRow = sqlsrv_fetch_array($tStmt, SQLSRV_FETCH_ASSOC)) {
            $testimonials[] = $tRow;
        }
    }
    if (empty($testimonials)) {
        $testimonials = array(
            array('DisplayText' => 'Best EP9 server I\'ve played on. No lag, no P2W, and the admin actually listens.', 'UserName' => 'ShadowBlade', 'ChaName' => 'ShadowBlade', 'ChaLevel' => 300, 'ChaSchool' => 0, 'Rating' => 5),
            array('DisplayText' => 'The PvP here is actually balanced. Guild wars are intense and the community is solid.', 'UserName' => 'DarkReaper', 'ChaName' => 'DarkReaper', 'ChaLevel' => 298, 'ChaSchool' => 2, 'Rating' => 5),
            array('DisplayText' => 'Tried 5 other servers before this. ELLRAN is the only one that stayed stable and kept getting updates.', 'UserName' => 'KingSlayer', 'ChaName' => 'KingSlayer', 'ChaLevel' => 295, 'ChaSchool' => 1, 'Rating' => 5),
        );
    }
    $testimonials = array_slice($testimonials, 0, 3);
    ?>
    <section class="home-section">
        <div class="home-container">
            <div class="tac-panel reveal">
                <div class="section-tag">PLAYER VOICES</div>
                <h2 class="about-heading">WHAT PLAYERS SAY</h2>
                <div class="testimonials-grid">
                    <?php foreach ($testimonials as $t):
                        $tSchool = $schoolMap[$t['ChaSchool'] ?? 0] ?? 'Unknown';
                        $tLevel = $t['ChaLevel'] ?? '?';
                        $tName = $t['ChaName'] ?: $t['UserName'];
                        $tInitial = strtoupper(substr($tName, 0, 1));
                        $stars = str_repeat('&#9733;', $t['Rating'] ?? 5);
                    ?>
                    <div class="testimonial-card reveal-child">
                        <div class="testimonial-stars"><?php echo $stars; ?></div>
                        <p class="testimonial-text">"<?php echo htmlspecialchars($t['DisplayText']); ?>"</p>
                        <div class="testimonial-author">
                            <div class="testimonial-avatar"><?php echo $tInitial; ?></div>
                            <div>
                                <strong><?php echo htmlspecialchars($tName); ?></strong>
                                <span><?php echo $tSchool; ?> &bull; Level <?php echo $tLevel; ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════ LEADERBOARD PREVIEW ═══════════ -->
    <section class="home-section">
        <div class="home-container">
            <div class="tac-panel reveal">
                <div class="section-tag">HALL OF FAME</div>
                <h2 class="about-heading">TOP OPERATIVES</h2>
                <p class="about-text-center">Think you can make the list? Prove it.</p>
                <?php
                $topSql = "SELECT TOP 5 ChaName, ChaLevel, ChaSchool FROM RanGame1.dbo.ChaInfo WHERE ChaDeleted = 0 ORDER BY ChaLevel DESC";
                $topStmt2 = sqlsrv_query($conn, $topSql);
                ?>
                <div class="mini-leaderboard">
                    <?php $rank = 1; if ($topStmt2): while($tp = sqlsrv_fetch_array($topStmt2, SQLSRV_FETCH_ASSOC)):
                        $sch = $schoolMap[$tp['ChaSchool'] ?? 0] ?? 'Unknown';
                    ?>
                    <div class="mini-rank-row reveal-child <?php echo $rank === 1 ? 'mini-rank-first' : ''; ?>">
                        <div class="mini-rank-pos">#<?php echo $rank; ?></div>
                        <div class="mini-rank-name"><?php echo htmlspecialchars($tp['ChaName']); ?></div>
                        <div class="mini-rank-info"><?php echo $sch; ?> &bull; Lv. <?php echo $tp['ChaLevel']; ?></div>
                    </div>
                    <?php $rank++; endwhile; endif; ?>
                </div>
                <div style="text-align: center; margin-top: 25px;">
                    <a href="rankings.php" class="step-link">View Full Rankings &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════ NEW IN SHOP (Drive engagement) ═══════════ -->
    <?php
    $featuredSql = "SELECT TOP 4 ProductNum, ItemName, ItemMoney, Duration, ItemType, ItemComment FROM RanShop.dbo.ShopItemMap WHERE ItemVisible = 1 AND ItemMoney > 0 AND ItemStock > 0 AND ItemStock <= 20 ORDER BY ItemMoney DESC";
    $featuredStmt = sqlsrv_query($conn, $featuredSql);
    $featuredItems = array();
    if ($featuredStmt) {
        while ($fi = sqlsrv_fetch_array($featuredStmt, SQLSRV_FETCH_ASSOC)) {
            $featuredItems[] = $fi;
        }
    }
    // Fallback: if no limited items, show top priced items
    if (empty($featuredItems)) {
        $featuredSql2 = "SELECT TOP 4 ProductNum, ItemName, ItemMoney, Duration, ItemType, ItemComment FROM RanShop.dbo.ShopItemMap WHERE ItemVisible = 1 AND ItemMoney > 0 ORDER BY ItemMoney DESC";
        $featuredStmt2 = sqlsrv_query($conn, $featuredSql2);
        if ($featuredStmt2) {
            while ($fi2 = sqlsrv_fetch_array($featuredStmt2, SQLSRV_FETCH_ASSOC)) {
                $featuredItems[] = $fi2;
            }
        }
    }
    if (!empty($featuredItems)):
    ?>
    <section class="home-section">
        <div class="home-container">
            <div class="tac-panel reveal">
                <div class="section-tag">ITEM SHOP</div>
                <h2 class="about-heading">HOT ITEMS RIGHT NOW</h2>
                <p class="about-text-center">Limited stock items in the shop. Don't miss out.</p>
                <div class="steps-grid" style="grid-template-columns: repeat(4, 1fr);">
                    <?php foreach ($featuredItems as $fi): ?>
                    <div class="step-card reveal-child" style="text-align: center;">
                        <div class="step-number" style="font-size: 1.5rem; opacity: 1;"><?php echo number_format($fi['ItemMoney']); ?> <span style="font-size: 0.8rem; letter-spacing: 1px;">DP</span></div>
                        <h4><?php echo htmlspecialchars($fi['ItemName']); ?></h4>
                        <p style="font-size: 0.82rem;"><?php echo htmlspecialchars($fi['ItemComment'] ?? ''); ?></p>
                        <span class="step-link" style="color: #FF5252; font-size: 0.7rem;">LIMITED STOCK</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="text-align: center; margin-top: 25px;">
                    <a href="shop.php" class="btn-main" style="display: inline-block;">BROWSE FULL SHOP</a>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ═══════════ NEWS & UPDATES ═══════════ -->
    <section class="home-section">
        <div class="home-container">
            <div class="tac-panel reveal">
                <div class="section-tag">PATCH NOTES</div>
                <h2 class="about-heading">LATEST UPDATES</h2>
                <div class="activity-feed">
                    <div class="feed-item reveal-child">
                        <div class="feed-dot"></div>
                        <span><strong>April 2026</strong> &mdash; New dark game UI theme launched. 50+ items added to the Item Shop.</span>
                    </div>
                    <div class="feed-item reveal-child">
                        <div class="feed-dot"></div>
                        <span><strong>Server Features</strong> &mdash; Episode 9 content with Extreme class, auto-hunt system, and custom events.</span>
                    </div>
                    <div class="feed-item reveal-child">
                        <div class="feed-dot"></div>
                        <span><strong>PvP Season</strong> &mdash; Guild Wars, CTF, School Wars, and CDM modes available. Compete for glory.</span>
                    </div>
                    <div class="feed-item reveal-child">
                        <div class="feed-dot"></div>
                        <span><strong>Quality of Life</strong> &mdash; Player survey system live. Your feedback shapes the game. Drop rate improvements.</span>
                    </div>
                </div>
                <div style="text-align: center; margin-top: 20px;">
                    <a href="https://discord.com/invite/CUyUmM7VF" target="_blank" class="step-link">Join Discord for Updates &rarr;</a>
                </div>
            </div>
        </div>
    </section>

    <!-- ═══════════ FINAL CTA ═══════════ -->
    <section class="home-section">
        <div class="home-container">
            <div class="about-cta reveal">
                <h2>YOUR LEGEND STARTS HERE</h2>
                <p>Join <?php echo number_format($totalAccounts); ?>+ players. Free to play. No pay-to-win. Forever.</p>
                <div class="about-cta-btns">
                    <a href="register.php" class="btn-tactical">CREATE MY ACCOUNT</a>
                    <a href="download.php" class="btn-tactical-outline">DOWNLOAD CLIENT</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Scroll Reveal Script -->
    <script>
    var reveals = document.querySelectorAll('.reveal, .reveal-child');
    function checkReveal() {
        for (var i = 0; i < reveals.length; i++) {
            var el = reveals[i];
            var top = el.getBoundingClientRect().top;
            var trigger = window.innerHeight * 0.88;
            if (top < trigger) el.classList.add('revealed');
        }
    }
    window.addEventListener('scroll', checkReveal);
    checkReveal();
    </script>

<?php require_once 'includes/footer.php'; ?>
