<?php
$pageTitle = "Session Survey | ELLRAN ONLINE";
$currentPage = "survey";

session_start();
require_once 'db.php';

// Get user info from URL params (passed by launcher) or session
$userNum = $_GET['uid'] ?? $_SESSION['user_num'] ?? null;
$chaName = $_GET['char'] ?? '';
$sessionMin = intval($_GET['time'] ?? 0);
$token = $_GET['token'] ?? '';

// Validate: accept launcher token OR session-based access
$expectedToken = substr(hash('sha256', 'ellran_survey_' . $userNum . date('Y-m-d')), 0, 16);
$validToken = ($token === $expectedToken) || ($token === 'auto' && !empty($userNum)) || isset($_SESSION['user_num']);

$userName = '';
$isValid = false;

if ($userNum && $validToken) {
    $sql = "SELECT UserName FROM RanUser.dbo.UserInfo WHERE UserNum = ?";
    $stmt = sqlsrv_query($conn, $sql, array(intval($userNum)));
    if ($stmt) {
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if ($row) {
            $userName = $row['UserName'];
            $isValid = true;
        }
    }
}

// Get user's top character if not passed
if ($isValid && empty($chaName)) {
    $chaSql = "SELECT TOP 1 ChaName FROM RanGame1.dbo.ChaInfo WHERE UserNum = ? AND ChaDeleted = 0 ORDER BY ChaLevel DESC";
    $chaStmt = sqlsrv_query($conn, $chaSql, array(intval($userNum)));
    if ($chaStmt) {
        $chaRow = sqlsrv_fetch_array($chaStmt, SQLSRV_FETCH_ASSOC);
        $chaName = $chaRow['ChaName'] ?? '';
    }
}

// Check if already submitted today
$alreadySubmitted = false;
if ($isValid) {
    $checkSql = "SELECT SurveyID FROM RanUser.dbo.PlayerSurvey WHERE UserNum = ? AND CAST(SubmittedAt AS DATE) = CAST(GETDATE() AS DATE)";
    $checkStmt = sqlsrv_query($conn, $checkSql, array(intval($userNum)));
    if ($checkStmt && sqlsrv_has_rows($checkStmt)) {
        $alreadySubmitted = true;
    }
}

$success = false;
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isValid && !$alreadySubmitted) {
    $rating = intval($_POST['rating'] ?? 5);
    $category = $_POST['category'] ?? 'general';
    $feedback = trim($_POST['feedback'] ?? '');
    $displayText = trim($_POST['display_text'] ?? '');
    $csrf = $_POST['csrf_token'] ?? '';

    // Validate
    if (empty($_SESSION['csrf_token']) || $csrf !== $_SESSION['csrf_token']) {
        $error = 'Invalid request.';
    } elseif ($rating < 1 || $rating > 5) {
        $error = 'Invalid rating.';
    } elseif (strlen($feedback) > 500) {
        $error = 'Feedback too long (max 500 characters).';
    } else {
        $allowedCategories = array('general', 'pvp', 'pve', 'community', 'performance', 'events');
        if (!in_array($category, $allowedCategories)) $category = 'general';

        $insertSql = "INSERT INTO RanUser.dbo.PlayerSurvey (UserNum, UserName, ChaName, Rating, Category, Feedback, DisplayText, SessionMinutes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $params = array(intval($userNum), $userName, $chaName, $rating, $category, $feedback, $displayText, $sessionMin);
        $insertStmt = sqlsrv_query($conn, $insertSql, $params);

        if ($insertStmt) {
            $success = true;
            $alreadySubmitted = true;
        } else {
            error_log("Survey insert error: " . print_r(sqlsrv_errors(), true));
            $error = 'Failed to save. Please try again.';
        }
    }
}

// Generate CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$isLoggedIn = isset($_SESSION['user_num']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="stylesheet" href="style.css?v=20.0">
    <style>
        .survey-wrapper {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 40px 20px;
            position: relative;
            z-index: 5;
        }

        .survey-card {
            background: rgba(255,255,255,0.95);
            width: 100%;
            max-width: 580px;
            padding: 50px;
            position: relative;
            clip-path: polygon(0 0, calc(100% - 25px) 0, 100% 25px, 100% 100%, 25px 100%, 0 calc(100% - 25px));
            box-shadow: 0 15px 50px rgba(0,0,0,0.08);
        }

        .survey-card::before {
            content: '';
            position: absolute;
            top: 8px; left: 8px;
            width: 22px; height: 22px;
            border-top: 2px solid #c6ff00;
            border-left: 2px solid #c6ff00;
            opacity: 0.5;
        }

        .survey-card::after {
            content: '';
            position: absolute;
            bottom: 8px; right: 8px;
            width: 22px; height: 22px;
            border-bottom: 2px solid #c6ff00;
            border-right: 2px solid #c6ff00;
            opacity: 0.5;
        }

        .survey-card h2 {
            font-family: 'Teko', sans-serif;
            font-size: 2.2rem;
            font-weight: 600;
            color: #1a1a1a;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 5px;
        }

        .survey-card .survey-sub {
            font-family: 'Rajdhani', sans-serif;
            color: #999;
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 30px;
            letter-spacing: 1px;
        }

        .survey-card .survey-sub strong { color: #1a1a1a; }

        /* Star Rating */
        .star-rating {
            display: flex;
            gap: 8px;
            margin-bottom: 25px;
            flex-direction: row-reverse;
            justify-content: flex-end;
        }

        .star-rating input { display: none; }

        .star-rating label {
            font-size: 2.2rem;
            color: #ddd;
            cursor: pointer;
            transition: 0.2s;
            line-height: 1;
        }

        .star-rating label:hover,
        .star-rating label:hover ~ label,
        .star-rating input:checked ~ label {
            color: #FFD700;
            text-shadow: 0 0 10px rgba(255,215,0,0.3);
        }

        /* Category Pills */
        .category-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 25px;
        }

        .category-pill {
            display: none;
        }

        .category-pill + label {
            font-family: 'Rajdhani', sans-serif;
            padding: 8px 18px;
            background: #f5f5f5;
            border: 1px solid #ddd;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #888;
            transition: 0.3s;
            clip-path: polygon(0 0, calc(100% - 6px) 0, 100% 6px, 100% 100%, 6px 100%, 0 calc(100% - 6px));
        }

        .category-pill:checked + label {
            background: #c6ff00;
            color: #000;
            border-color: #c6ff00;
        }

        .category-pill + label:hover {
            border-color: #c6ff00;
        }

        /* Textarea */
        .survey-textarea {
            width: 100%;
            min-height: 80px;
            padding: 14px;
            background: #f5f5f5;
            border: 1px solid #ddd;
            color: #1a1a1a;
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.95rem;
            font-weight: 500;
            resize: vertical;
            outline: none;
            transition: 0.3s;
            margin-bottom: 5px;
        }

        .survey-textarea:focus {
            border-color: #c6ff00;
            background: #fff;
        }

        .char-count {
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.75rem;
            color: #bbb;
            text-align: right;
            margin-bottom: 20px;
        }

        /* Display quote section */
        .quote-section {
            background: #f9f9f9;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 3px solid #c6ff00;
        }

        .quote-section label {
            display: block;
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.72rem;
            font-weight: 700;
            color: #999;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 8px;
        }

        .quote-section p {
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.8rem;
            color: #aaa;
            margin-bottom: 10px;
            font-weight: 500;
        }

        .quote-input {
            width: 100%;
            padding: 12px;
            background: #fff;
            border: 1px solid #ddd;
            color: #1a1a1a;
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.95rem;
            font-weight: 500;
            outline: none;
        }

        .quote-input:focus { border-color: #c6ff00; }

        /* Session info */
        .session-info {
            font-family: 'Rajdhani', sans-serif;
            font-size: 0.8rem;
            color: #bbb;
            margin-bottom: 20px;
            display: flex;
            gap: 20px;
            letter-spacing: 1px;
        }

        .session-info strong { color: #555; }

        /* Success state */
        .survey-success {
            text-align: center;
            padding: 40px 0;
        }

        .survey-success .check-icon {
            width: 60px; height: 60px;
            background: #c6ff00;
            clip-path: polygon(0 0, calc(100% - 12px) 0, 100% 12px, 100% 100%, 12px 100%, 0 calc(100% - 12px));
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 1.5rem;
        }

        .survey-success h3 {
            font-family: 'Teko', sans-serif;
            font-size: 1.8rem;
            color: #1a1a1a;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 10px;
        }

        .survey-success p {
            font-family: 'Rajdhani', sans-serif;
            color: #999;
            font-size: 1rem;
            font-weight: 500;
        }
    </style>
</head>
<body>

    <div class="video-bg-container">
        <video id="loopVideo" autoplay muted loop playsinline><source src="loop.mp4" type="video/mp4"></video>
    </div>
    <div class="video-overlay"></div>

    <div class="survey-wrapper">
        <div class="survey-card fade-in">

            <?php if (!$isValid): ?>
                <h2>SESSION EXPIRED</h2>
                <p class="survey-sub">This survey link is invalid or has expired.</p>
                <a href="index.php" class="btn-tactical" style="display: inline-block; margin-top: 15px;">RETURN HOME</a>

            <?php elseif ($success || $alreadySubmitted): ?>
                <div class="survey-success">
                    <div class="check-icon">&#10003;</div>
                    <h3>MISSION DEBRIEFING COMPLETE</h3>
                    <p>Thank you, <strong><?php echo htmlspecialchars($userName); ?></strong>. Your feedback helps us improve ELLRAN.</p>
                    <a href="index.php" class="btn-tactical" style="display: inline-block; margin-top: 25px;">RETURN TO BASE</a>
                </div>

            <?php else: ?>
                <div class="section-tag" style="margin-bottom: 15px;">POST-SESSION DEBRIEF</div>
                <h2>HOW WAS YOUR SESSION?</h2>
                <p class="survey-sub">Welcome back, <strong><?php echo htmlspecialchars($userName); ?></strong><?php echo $chaName ? ' (' . htmlspecialchars($chaName) . ')' : ''; ?></p>

                <?php if ($sessionMin > 0): ?>
                <div class="session-info">
                    <span>SESSION: <strong><?php echo floor($sessionMin / 60); ?>h <?php echo $sessionMin % 60; ?>m</strong></span>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                    <!-- Star Rating -->
                    <div class="form-group">
                        <label>OVERALL EXPERIENCE</label>
                        <div class="star-rating">
                            <input type="radio" name="rating" id="star5" value="5" checked>
                            <label for="star5">&#9733;</label>
                            <input type="radio" name="rating" id="star4" value="4">
                            <label for="star4">&#9733;</label>
                            <input type="radio" name="rating" id="star3" value="3">
                            <label for="star3">&#9733;</label>
                            <input type="radio" name="rating" id="star2" value="2">
                            <label for="star2">&#9733;</label>
                            <input type="radio" name="rating" id="star1" value="1">
                            <label for="star1">&#9733;</label>
                        </div>
                    </div>

                    <!-- Category -->
                    <div class="form-group">
                        <label>WHAT BEST DESCRIBES YOUR SESSION?</label>
                        <div class="category-row">
                            <input type="radio" name="category" id="cat-general" value="general" class="category-pill" checked>
                            <label for="cat-general">General</label>
                            <input type="radio" name="category" id="cat-pvp" value="pvp" class="category-pill">
                            <label for="cat-pvp">PvP</label>
                            <input type="radio" name="category" id="cat-pve" value="pve" class="category-pill">
                            <label for="cat-pve">PvE / Grind</label>
                            <input type="radio" name="category" id="cat-community" value="community" class="category-pill">
                            <label for="cat-community">Community</label>
                            <input type="radio" name="category" id="cat-perf" value="performance" class="category-pill">
                            <label for="cat-perf">Performance</label>
                            <input type="radio" name="category" id="cat-events" value="events" class="category-pill">
                            <label for="cat-events">Events</label>
                        </div>
                    </div>

                    <!-- Feedback -->
                    <div class="form-group">
                        <label>ANYTHING WE SHOULD KNOW? (Optional)</label>
                        <textarea name="feedback" class="survey-textarea" maxlength="500" placeholder="Bugs, suggestions, or anything on your mind..." id="feedbackBox"></textarea>
                        <div class="char-count"><span id="charCount">0</span>/500</div>
                    </div>

                    <!-- Display Quote -->
                    <div class="quote-section">
                        <label>SHARE A QUOTE FOR THE COMMUNITY (Optional)</label>
                        <p>If you leave a short quote, it may be featured on our homepage in "What Players Say."</p>
                        <input type="text" name="display_text" class="quote-input" maxlength="200" placeholder="e.g. Best EP9 server I've played on!">
                    </div>

                    <button type="submit" class="btn-auth">SUBMIT DEBRIEF</button>
                </form>
            <?php endif; ?>

        </div>
    </div>

    <script>
    var fb = document.getElementById('feedbackBox');
    var cc = document.getElementById('charCount');
    if (fb && cc) {
        fb.addEventListener('input', function() {
            cc.textContent = this.value.length;
        });
    }
    </script>

</body>
</html>
