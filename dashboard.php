<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include('db.php');

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';
$first_letter = strtoupper(substr($user_name, 0, 1));

$is_guest = (isset($_SESSION['is_guest']) && $_SESSION['is_guest'] === true) || ($user_id === 'guest');

if ($is_guest) {
    $total_income = 0;
    $total_expense = 0;
    $total_savings = 0;
    $total_balance = 0;
    
    $goal_name = 'No Goal Set';
    $saved_amount = 0;
    $target_amount = 0;
    $progress_percent = 0;

    $budget_limit = 0;
    $budget_spent = 0;
    $budget_remaining = 0;
    $budget_percent = 0;
    $recent_expenses = [];
} else {
    $q_inc = mysqli_prepare($conn, "SELECT SUM(amount) as total FROM income WHERE user_id = ?");
    mysqli_stmt_bind_param($q_inc, "i", $user_id);
    mysqli_stmt_execute($q_inc);
    $total_income = mysqli_fetch_assoc(mysqli_stmt_get_result($q_inc))['total'] ?? 0;

    $q_exp = mysqli_prepare($conn, "SELECT SUM(amount) as total FROM expenses WHERE user_id = ?");
    mysqli_stmt_bind_param($q_exp, "i", $user_id);
    mysqli_stmt_execute($q_exp);
    $total_expense = mysqli_fetch_assoc(mysqli_stmt_get_result($q_exp))['total'] ?? 0;

    $q_sav_total = mysqli_prepare($conn, "SELECT SUM(saved_amount) as total FROM savings WHERE user_id = ?");
    mysqli_stmt_bind_param($q_sav_total, "i", $user_id);
    mysqli_stmt_execute($q_sav_total);
    $total_savings = mysqli_fetch_assoc(mysqli_stmt_get_result($q_sav_total))['total'] ?? 0;

    $total_balance = $total_income - $total_expense - $total_savings;

    $q_sav = mysqli_prepare($conn, "SELECT * FROM savings WHERE user_id = ? ORDER BY savings_id DESC LIMIT 1");
    mysqli_stmt_bind_param($q_sav, "i", $user_id);
    mysqli_stmt_execute($q_sav);
    $savings_goal = mysqli_fetch_assoc(mysqli_stmt_get_result($q_sav));

    if ($savings_goal) {
        $goal_name = $savings_goal['goal_name'] ?? 'No Goal Set';
        $saved_amount = $savings_goal['saved_amount'] ?? 0;
        $target_amount = $savings_goal['target_amount'] ?? 0;
        $progress_percent = ($target_amount > 0) ? min(round(($saved_amount / $target_amount) * 100), 100) : 0;
    } else {
        $goal_name = 'No Goal Set';
        $saved_amount = 0;
        $target_amount = 0;
        $progress_percent = 0;
    }

    $q_bud = mysqli_prepare($conn, "SELECT * FROM budget WHERE user_id = ? LIMIT 1");
    mysqli_stmt_bind_param($q_bud, "i", $user_id);
    mysqli_stmt_execute($q_bud);
    $budget_data = mysqli_fetch_assoc(mysqli_stmt_get_result($q_bud));

    if ($budget_data) {
        $budget_limit = floatval($budget_data['amount'] ?? 0);
        $budget_spent = floatval($total_expense);
        $budget_remaining = max($budget_limit - $budget_spent, 0);
        $budget_percent = ($budget_limit > 0) ? min(round(($budget_spent / $budget_limit) * 100), 100) : 0;
    } else {
        $budget_limit = 0;
        $budget_spent = 0;
        $budget_remaining = 0;
        $budget_percent = 0;
    }

    $q_recent = mysqli_prepare($conn, "
        SELECT e.title, e.amount, e.date, c.category_name 
        FROM expenses e 
        LEFT JOIN categories_u c ON e.category_id = c.category_id 
        WHERE e.user_id = ? 
        ORDER BY e.date DESC LIMIT 4
    ");
    mysqli_stmt_bind_param($q_recent, "i", $user_id);
    mysqli_stmt_execute($q_recent);
    $recent_res = mysqli_stmt_get_result($q_recent);
    $recent_expenses = [];
    while ($row = mysqli_fetch_assoc($recent_res)) {
        $recent_expenses[] = $row;
    }
}

$budget_color = "#0b5a43";
$budget_track = "#D9D8CB";
if ($budget_percent > 50) {
    $budget_color = "#dc2626";
    $budget_track = "rgba(220, 38, 38, 0.14)";
} elseif ($budget_percent >= 30 && $budget_percent <= 35) {
    $budget_color = "#eab308";
    $budget_track = "rgba(234, 179, 8, 0.18)";
} elseif ($budget_percent > 35 && $budget_percent <= 50) {
    $budget_color = "#f59e0b";
    $budget_track = "rgba(245, 158, 11, 0.18)";
} elseif ($budget_percent >= 20 && $budget_percent < 30) {
    $budget_color = "#16a34a";
    $budget_track = "rgba(22, 163, 74, 0.16)";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ALORA | Dashboard</title>
<link rel="stylesheet" href="dashboard.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
<style>
    .transaction-link {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 4px;
        border-top: 1px solid #E1DCCB;
        text-decoration: none;
        color: inherit;
        cursor: pointer;
        transition: 0.2s ease;
    }
    .transaction-link:hover {
        background: #F0EBDD;
        transform: translateX(3px);
    }

    nav {
        display: flex;
        flex-direction: column;
        justify-content: flex-start;
        align-items: flex-start;
    }
    .nav-links {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        gap: 8px;
        width: 100%;
    }
    .sidebar-footer {
        margin-top: auto;
        width: 100%;
        padding-top: 12px;
        border-top: 1px solid rgba(255, 255, 255, 0.15);
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .sidebar-profile {
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        color: inherit;
    }
    .sidebar-logout {
        color: #d8c29d;
        text-decoration: none;
        font-size: 11px;
        font-weight: 600;
        padding: 4px 8px;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.08);
        transition: 0.2s ease;
    }
    .sidebar-logout:hover {
        background: rgba(255, 255, 255, 0.2);
        color: #fff;
    }

    .alora-top-notification {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        background: #fff5f5;
        border: 1.5px solid #dc2626;
        color: #7f1d1d;
        border-radius: 16px;
        padding: 12px 18px;
        margin-bottom: 18px;
        cursor: pointer;
        box-shadow: 0 10px 24px rgba(220, 38, 38, 0.12);
        transition: 0.2s ease;
    }
    .alora-top-notification:hover {
        background: #fef2f2;
        transform: translateY(-1px);
    }
    .alora-notif-left {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .alora-red-badge-num {
        min-width: 30px;
        height: 30px;
        padding: 0 9px;
        border-radius: 999px;
        background: #dc2626;
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    .alora-notif-text strong {
        display: block;
        font-size: 13px;
        color: #991b1b;
    }
    .alora-notif-text span {
        font-size: 12px;
        color: #7f1d1d;
    }
    .alora-notif-right {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 700;
        font-size: 14px;
        color: #dc2626;
    }

    .budget-panel.clickable-budget {
        cursor: pointer;
        transition: transform 0.2s ease;
    }
    .budget-panel.clickable-budget:hover {
        transform: translateY(-2px);
    }

    .dash-budget-modal-backdrop {
        position: fixed;
        inset: 0;
        background: rgba(18, 63, 53, 0.45);
        backdrop-filter: blur(5px);
        z-index: 9999;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }
    .dash-budget-modal-box {
        width: 100%;
        max-width: 430px;
        background: #fffdf7;
        color: #7f1d1d;
        border: 1.5px solid #dc2626;
        border-radius: 24px;
        padding: 26px 24px;
        box-shadow: 0 24px 60px rgba(127, 29, 29, 0.25);
        text-align: center;
    }
    .dash-budget-brand {
        font-family: 'Playfair Display', serif;
        font-size: 13px;
        letter-spacing: 0.14em;
        font-weight: 600;
        color: #0b5a43;
        margin-bottom: 8px;
    }
    .dash-budget-badge {
        display: inline-block;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid rgba(220, 38, 38, 0.3);
        padding: 5px 12px;
        border-radius: 999px;
        margin-bottom: 10px;
    }
    .dash-budget-modal-box h3 {
        font-family: 'Playfair Display', serif;
        font-size: 22px;
        margin: 0 0 6px;
        color: #991b1b;
    }
    .dash-remaining-highlight {
        font-size: 32px;
        font-weight: 700;
        color: #dc2626;
        margin: 10px 0 14px;
    }
    .dash-budget-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
        background: #fef2f2;
        border: 1px solid rgba(220, 38, 38, 0.2);
        border-radius: 16px;
        padding: 12px;
        margin-bottom: 18px;
    }
    .dash-budget-grid div {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .dash-budget-grid small {
        font-size: 10px;
        font-weight: 700;
        color: #dc2626;
    }
    .dash-budget-grid strong {
        font-size: 14px;
        color: #7f1d1d;
    }
    .dash-budget-close-btn {
        width: 100%;
        border: none;
        border-radius: 14px;
        background: #dc2626;
        color: #fffdf7;
        font-family: 'DM Sans', sans-serif;
        font-size: 14px;
        font-weight: 600;
        padding: 12px 16px;
        cursor: pointer;
    }
    /* ALORA – Shared Profile Picture */
.sidebar-profile .avatar {
    width: 48px;
    height: 48px;
    min-width: 48px;
    border-radius: 50%;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2px solid #B79A62;
}

.sidebar-profile .avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 50%;
    display: block;
}
</style>
</head>

<body>

<div class="bg-shape shape-one"></div>
<div class="bg-shape shape-two"></div>
<div class="money-symbol">₹</div>

<nav>
    <div class="logo">ALORA</div>

    <div class="nav-links">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="income.php">Income</a>
        <a href="expenses.php">Expenses</a>
        <a href="categories.php">Categories</a>
        <a href="savings.php">Savings</a>
        <a href="budget.php">Budget</a>
        <a href="reports.php">Reports</a>
    </div>

    <div class="sidebar-footer">
        <a href="profile.php" class="sidebar-profile">
            <div class="avatar" id="navAvatar">
                <span id="dashboardAvatarContent"><?php echo $first_letter; ?></span>
            </div>
            <span id="navName"><?php echo htmlspecialchars($user_name); ?></span>
        </a>
        <a href="logout.php" class="sidebar-logout">Logout</a>
    </div>
</nav>

<main>

    <div class="alora-top-notification" onclick="openDashboardBudgetAlert()" title="Click to view remaining budget details">
        <div class="alora-notif-left">
            <span class="alora-red-badge-num">1</span>
            <div class="alora-notif-text">
                <strong>ALORA Budget Alert · <?php echo $budget_percent; ?>% Used</strong>
                <span>Click to check your remaining monthly budget</span>
            </div>
        </div>
        <div class="alora-notif-right">
            <span>Remaining: ₹<?php echo number_format($budget_remaining); ?></span>
            <span>→</span>
        </div>
    </div>

    <section class="welcome">
        <div>
            <p class="eyebrow">YOUR FINANCIAL SPACE ✦</p>

            <h1>
                <span id="greeting">Good evening</span>,
                <span id="welcomeName"><?php echo htmlspecialchars($user_name); ?></span> 
            </h1>

            <p class="subtitle">
                A little clarity today can create a better tomorrow.
            </p>
        </div>

        <button class="add-btn" onclick="addTransaction()">
            + Add Transaction
        </button>
    </section>


    <section class="cards">

        <div class="card balance">
            <div class="card-top">
                <span>Total Balance</span>
                <span class="icon">₹</span>
            </div>

            <h2>₹<?php echo number_format($total_balance); ?></h2>
            <p>Available balance (after savings)</p>
        </div>


        <div class="card income">
            <div class="card-top">
                <span>Income</span>
                <span class="icon">↗</span>
            </div>

            <h2>₹<?php echo number_format($total_income); ?></h2>
            <p>This month</p>

            <a href="income.php" class="card-link">
                View Income →
            </a>
        </div>


        <div class="card expense">
            <div class="card-top">
                <span>Expenses</span>
                <span class="icon">↘</span>
            </div>

            <h2>₹<?php echo number_format($total_expense); ?></h2>
            <p>This month</p>

            <a href="expenses.php" class="card-link">
                View Expenses →
            </a>
        </div>


        <div class="savings-goal-card">

            <p class="small-title">SAVINGS GOAL</p>

            <h3 id="goalName"><?php echo htmlspecialchars($goal_name); ?></h3>

            <p class="goal-message">
                You're getting closer to your goal.
            </p>

            <div class="goal-amount">
                <strong id="savedAmount">₹<?php echo number_format($saved_amount); ?></strong>
                <span>
                    of <span id="targetAmount">₹<?php echo number_format($target_amount); ?></span>
                </span>
            </div>

            <div class="progress-bar">
                <div class="progress-fill" id="progressFill" style="width: <?php echo $progress_percent; ?>%;"></div>
            </div>

            <p class="progress-text">
                <span id="progressPercent"><?php echo $progress_percent; ?>%</span> completed
            </p>

            <a href="savings.php" class="view-savings">
                View Savings →
            </a>

        </div>

    </section>
    <section class="dashboard-grid">

        <div class="panel chart-panel">

            <div class="panel-heading">
                <div>
                    <p class="small-title">OVERVIEW</p>
                    <h3>Spending Overview</h3>
                </div>

                <select>
                    <option>This Month</option>
                    <option>Last Month</option>
                    <option>This Year</option>
                </select>
            </div>

            <div class="chart">

                <div class="bar-group">
                    <div class="bar b1"></div>
                    <span>Mon</span>
                </div>

                <div class="bar-group">
                    <div class="bar b2"></div>
                    <span>Tue</span>
                </div>

                <div class="bar-group">
                    <div class="bar b3"></div>
                    <span>Wed</span>
                </div>

                <div class="bar-group">
                    <div class="bar b4"></div>
                    <span>Thu</span>
                </div>

                <div class="bar-group">
                    <div class="bar b5"></div>
                    <span>Fri</span>
                </div>

                <div class="bar-group">
                    <div class="bar b6"></div>
                    <span>Sat</span>
                </div>

                <div class="bar-group">
                    <div class="bar b7"></div>
                    <span>Sun</span>
                </div>

            </div>

        </div>


        <div class="panel budget-panel clickable-budget" onclick="openDashboardBudgetAlert()" title="Click to see remaining budget">

            <div class="panel-heading">

                <div>
                    <p class="small-title">MONTHLY PLAN</p>
                    <h3>Budget</h3>
                </div>

                <span class="more">•••</span>

            </div>

            <div class="budget-circle" style="background: conic-gradient(<?php echo $budget_color; ?> 0deg <?php echo ($budget_percent * 3.6); ?>deg, <?php echo $budget_track; ?> <?php echo ($budget_percent * 3.6); ?>deg 360deg);">

                <div>
                    <strong style="color: <?php echo $budget_color; ?>;"><?php echo $budget_percent; ?>%</strong>
                    <small>used</small>
                </div>

            </div>

            <div class="budget-info">
                <span>₹<?php echo number_format($budget_spent); ?> spent</span>
                <span>₹<?php echo number_format($budget_limit); ?> budget</span>
            </div>

            <div class="progress">
                <div style="width: <?php echo $budget_percent; ?>%; background: <?php echo $budget_color; ?>;"></div>
            </div>

        </div>

    </section>


    <section class="bottom-grid">

        <div class="panel transactions">

            <div class="panel-heading">

                <div>
                    <p class="small-title">RECENT ACTIVITY</p>
                    <h3>Recent Transactions</h3>
                </div>

                <a href="expenses.php">
                    View all →
                </a>

            </div>

            <?php if (!empty($recent_expenses)): ?>
                <?php foreach ($recent_expenses as $exp): ?>
                    <a href="expenses.php" class="transaction-link">
                        <div class="transaction-icon food">
                            ♡
                        </div>
                        <div class="template-name" style="flex-grow:1;">
                            <strong><?php echo htmlspecialchars($exp['title']); ?></strong>
                            <span><?php echo htmlspecialchars($exp['category_name'] ?? 'General'); ?> · <?php echo date("M d, Y", strtotime($exp['date'])); ?></span>
                        </div>
                        <b style="margin-left:auto;">- ₹<?php echo number_format($exp['amount']); ?></b>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="padding: 20px; text-align: center; color: #888; font-size: 13px;">
                    No recent transactions found. Click "+ Add Transaction" to add one!
                </div>
            <?php endif; ?>

        </div>

    </section>

</main>

<div id="dashBudgetAlertModal" class="dash-budget-modal-backdrop" onclick="if(event.target===this) closeDashboardBudgetAlert()">
    <div class="dash-budget-modal-box">
        <div class="dash-budget-brand">ALORA ✦</div>
        <div class="dash-budget-badge">REMAINING BUDGET ALERT</div>
        <h3>Remaining Budget</h3>
        <div class="dash-remaining-highlight">₹<?php echo number_format($budget_remaining); ?></div>
        <div class="dash-budget-grid">
            <div>
                <small>USED</small>
                <strong>₹<?php echo number_format($budget_spent); ?> (<?php echo $budget_percent; ?>%)</strong>
            </div>
            <div>
                <small>TOTAL BUDGET</small>
                <strong>₹<?php echo number_format($budget_limit); ?></strong>
            </div>
        </div>
        <button type="button" class="dash-budget-close-btn" onclick="closeDashboardBudgetAlert()">
            Got it →
        </button>
    </div>
</div>

<footer>
    <span>ALORA</span>
    <p>Making your money feel a little more meaningful.</p>
</footer>


<script>
    function addTransaction() {
        window.location.href = "expenses.php";
    }

    function openDashboardBudgetAlert() {
        document.getElementById("dashBudgetAlertModal").style.display = "flex";
    }

    function closeDashboardBudgetAlert() {
        document.getElementById("dashBudgetAlertModal").style.display = "none";
    }

    const hour = new Date().getHours();
    let greeting;

    if (hour < 12) {
        greeting = "Good morning";
    } else if (hour < 17) {
        greeting = "Good afternoon";
    } else if (hour < 21) {
        greeting = "Good evening";
    } else {
        greeting = "Good night";
    }

    document.getElementById("greeting").textContent = greeting;
// Load ALORA profile picture across pages
document.addEventListener("DOMContentLoaded", function () {

    const savedBitmoji = localStorage.getItem("aloraBitmoji");
    const savedAvatar = localStorage.getItem("aloraAvatarStyle") || "classic";

    const avatarContainer = document.getElementById("navAvatar");

    if (!avatarContainer) return;

    if (savedBitmoji) {

        const img = document.createElement("img");

        img.src = savedBitmoji;
        img.alt = "Profile Picture";

        avatarContainer.innerHTML = "";
        avatarContainer.appendChild(img);

    } else {

        avatarContainer.textContent =
            "<?php echo htmlspecialchars($first_letter, ENT_QUOTES); ?>";

    }

});
</script>

</body>
</html>