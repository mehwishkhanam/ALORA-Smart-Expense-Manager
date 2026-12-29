<?php
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'] ?? 'User';
$firstLetter = strtoupper(substr($user_name, 0, 1));

$month_start = date('Y-m-01');
$month_end = date('Y-m-t');
$current_month = date('F Y');

$message = "";

if (isset($_POST['save_monthly_budget'])) {
    $amount = isset($_POST['monthly_amount']) ? floatval($_POST['monthly_amount']) : 0;

    if ($amount <= 0) {
        $message = "Please enter a valid monthly budget.";
    } else {
        $check_sql = "SELECT budget_id FROM budget WHERE user_id = ? AND start_date = ? AND (category_id IS NULL OR category_id = 0)";
        $check_stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($check_stmt, "is", $user_id, $month_start);
        mysqli_stmt_execute($check_stmt);
        $check_result = mysqli_stmt_get_result($check_stmt);

        if (mysqli_num_rows($check_result) > 0) {
            $existing = mysqli_fetch_assoc($check_result);
            $update_sql = "UPDATE budget SET amount = ? WHERE budget_id = ? AND user_id = ?";
            $update_stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($update_stmt, "dii", $amount, $existing['budget_id'], $user_id);
            if (mysqli_stmt_execute($update_stmt)) {
                $message = "Monthly budget updated successfully! ♡";
            } else {
                $message = "Error updating monthly budget.";
            }
            mysqli_stmt_close($update_stmt);
        } else {
            $insert_sql = "INSERT INTO budget (user_id, category_id, amount, start_date, end_date) VALUES (?, 0, ?, ?, ?)";
            $insert_stmt = mysqli_prepare($conn, $insert_sql);
            mysqli_stmt_bind_param($insert_stmt, "idss", $user_id, $amount, $month_start, $month_end);
            if (mysqli_stmt_execute($insert_stmt)) {
                $message = "Monthly budget saved successfully! ♡";
            } else {
                $message = "Error saving monthly budget.";
            }
            mysqli_stmt_close($insert_stmt);
        }
        mysqli_stmt_close($check_stmt);
    }
}

if (isset($_POST['clear_monthly_budget'])) {
    $delete_sql = "DELETE FROM budget WHERE user_id = ? AND start_date = ? AND (category_id IS NULL OR category_id = 0)";
    $delete_stmt = mysqli_prepare($conn, $delete_sql);
    mysqli_stmt_bind_param($delete_stmt, "is", $user_id, $month_start);
    if (mysqli_stmt_execute($delete_stmt)) {
        $message = "Monthly budget cleared.";
    } else {
        $message = "Unable to clear monthly budget.";
    }
    mysqli_stmt_close($delete_stmt);
}

if (isset($_POST['add_category_budget'])) {
    $category_name = trim($_POST['category_name'] ?? "");
    $category_amount = floatval($_POST['category_amount'] ?? 0);

    if ($category_name == "" || $category_amount <= 0) {
        $message = "Please enter valid category details.";
    } else {
        $find_category_sql = "SELECT category_id FROM categories_u WHERE user_id = ? AND LOWER(category_name) = LOWER(?) LIMIT 1";
        $find_stmt = mysqli_prepare($conn, $find_category_sql);
        mysqli_stmt_bind_param($find_stmt, "is", $user_id, $category_name);
        mysqli_stmt_execute($find_stmt);
        $find_result = mysqli_stmt_get_result($find_stmt);

        if (mysqli_num_rows($find_result) > 0) {
            $category = mysqli_fetch_assoc($find_result);
            $category_id = $category['category_id'];
        } else {
            $create_category_sql = "INSERT INTO categories_u (user_id, category_name, category_type) VALUES (?, ?, 'Expense')";
            $create_stmt = mysqli_prepare($conn, $create_category_sql);
            mysqli_stmt_bind_param($create_stmt, "is", $user_id, $category_name);
            if (mysqli_stmt_execute($create_stmt)) {
                $category_id = mysqli_insert_id($conn);
            } else {
                $message = "Unable to create category.";
                mysqli_stmt_close($create_stmt);
                mysqli_stmt_close($find_stmt);
                goto skip_category_budget;
            }
            mysqli_stmt_close($create_stmt);
        }
        mysqli_stmt_close($find_stmt);

        $check_budget_sql = "SELECT budget_id FROM budget WHERE user_id = ? AND category_id = ? AND start_date = ? AND end_date = ? LIMIT 1";
        $check_budget_stmt = mysqli_prepare($conn, $check_budget_sql);
        mysqli_stmt_bind_param($check_budget_stmt, "iiss", $user_id, $category_id, $month_start, $month_end);
        mysqli_stmt_execute($check_budget_stmt);
        $budget_check_result = mysqli_stmt_get_result($check_budget_stmt);

        if (mysqli_num_rows($budget_check_result) > 0) {
            $existing_budget = mysqli_fetch_assoc($budget_check_result);
            $update_budget_sql = "UPDATE budget SET amount = ? WHERE budget_id = ? AND user_id = ?";
            $update_budget_stmt = mysqli_prepare($conn, $update_budget_sql);
            mysqli_stmt_bind_param($update_budget_stmt, "dii", $category_amount, $existing_budget['budget_id'], $user_id);
            if (mysqli_stmt_execute($update_budget_stmt)) {
                $message = "Category budget updated! ♡";
            } else {
                $message = "Unable to update category budget.";
            }
            mysqli_stmt_close($update_budget_stmt);
        } else {
            $insert_budget_sql = "INSERT INTO budget (user_id, category_id, amount, start_date, end_date) VALUES (?, ?, ?, ?, ?)";
            $insert_budget_stmt = mysqli_prepare($conn, $insert_budget_sql);
            mysqli_stmt_bind_param($insert_budget_stmt, "iidss", $user_id, $category_id, $category_amount, $month_start, $month_end);
            if (mysqli_stmt_execute($insert_budget_stmt)) {
                $message = "Category budget added! ♡";
            } else {
                $message = "Unable to add category budget.";
            }
            mysqli_stmt_close($insert_budget_stmt);
        }
        mysqli_stmt_close($check_budget_stmt);
    }
}

skip_category_budget:

if (isset($_POST['delete_category_budget'])) {
    $budget_id = intval($_POST['budget_id'] ?? 0);
    if ($budget_id > 0) {
        $delete_budget_sql = "DELETE FROM budget WHERE budget_id = ? AND user_id = ?";
        $delete_budget_stmt = mysqli_prepare($conn, $delete_budget_sql);
        mysqli_stmt_bind_param($delete_budget_stmt, "ii", $budget_id, $user_id);
        if (mysqli_stmt_execute($delete_budget_stmt)) {
            $message = "Category budget deleted.";
        } else {
            $message = "Unable to delete category budget.";
        }
        mysqli_stmt_close($delete_budget_stmt);
    }
}

$monthly_budget = 0;
$monthly_sql = "SELECT amount FROM budget WHERE user_id = ? AND start_date = ? AND (category_id IS NULL OR category_id = 0)";
$monthly_stmt = mysqli_prepare($conn, $monthly_sql);
mysqli_stmt_bind_param($monthly_stmt, "is", $user_id, $month_start);
mysqli_stmt_execute($monthly_stmt);
$monthly_result = mysqli_stmt_get_result($monthly_stmt);

if (mysqli_num_rows($monthly_result) > 0) {
    $monthly_row = mysqli_fetch_assoc($monthly_result);
    $monthly_budget = floatval($monthly_row['amount']);
}
mysqli_stmt_close($monthly_stmt);

$total_spent = 0;
$spent_sql = "SELECT SUM(amount) AS total FROM expenses WHERE user_id = ? AND (date BETWEEN ? AND ? OR expense_date BETWEEN ? AND ?)";
$spent_stmt = mysqli_prepare($conn, $spent_sql);
if ($spent_stmt) {
    mysqli_stmt_bind_param($spent_stmt, "issss", $user_id, $month_start, $month_end, $month_start, $month_end);
    mysqli_stmt_execute($spent_stmt);
    $spent_res = mysqli_stmt_get_result($spent_stmt);
    if ($spent_row = mysqli_fetch_assoc($spent_res)) {
        $total_spent = floatval($spent_row['total'] ?? 0);
    }
    mysqli_stmt_close($spent_stmt);
}

$remaining = max($monthly_budget - $total_spent, 0);

$used_percent = 0;
if ($monthly_budget > 0) {
    $used_percent = round(($total_spent / $monthly_budget) * 100);
}
$display_percent = min($used_percent, 100);

$category_sql = "
    SELECT b.budget_id, b.category_id, b.amount, c.category_name
    FROM budget b
    LEFT JOIN categories_u c ON b.category_id = c.category_id
    WHERE b.user_id = ? AND b.start_date = ? AND b.end_date = ? AND b.category_id IS NOT NULL AND b.category_id > 0
    ORDER BY c.category_name ASC
";
$category_stmt = mysqli_prepare($conn, $category_sql);
mysqli_stmt_bind_param($category_stmt, "iss", $user_id, $month_start, $month_end);
mysqli_stmt_execute($category_stmt);
$category_result = mysqli_stmt_get_result($category_stmt);
$category_count = mysqli_num_rows($category_result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ALORA | Budget</title>
<link rel="stylesheet" href="budget.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
<style>
.budget-alert-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(18, 63, 53, 0.45);
    backdrop-filter: blur(5px);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.budget-alert-box {
    width: 100%;
    max-width: 440px;
    background: #fffdf7;
    color: #7f1d1d;
    border: 1.5px solid #ef4444;
    border-radius: 24px;
    padding: 28px 24px;
    box-shadow: 0 24px 60px rgba(127, 29, 29, 0.25);
    text-align: center;
    animation: alertPopIn 0.22s ease-out;
}

@keyframes alertPopIn {
    from {
        opacity: 0;
        transform: scale(0.94) translateY(10px);
    }
    to {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

.budget-alert-brand {
    font-family: 'Playfair Display', serif;
    font-size: 13px;
    letter-spacing: 0.14em;
    font-weight: 600;
    color: #0b5a43;
    margin-bottom: 8px;
}

.budget-alert-badge {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid rgba(220, 38, 38, 0.3);
    padding: 5px 12px;
    border-radius: 999px;
    margin-bottom: 12px;
}

.budget-alert-box h3 {
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    margin: 0 0 8px;
    color: #991b1b;
}

.budget-alert-box p {
    font-size: 14px;
    line-height: 1.55;
    color: #7f1d1d;
    margin: 0 0 18px;
}

.budget-alert-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    background: #fef2f2;
    border: 1px solid rgba(220, 38, 38, 0.22);
    border-radius: 16px;
    padding: 12px 10px;
    margin-bottom: 20px;
}

.budget-alert-stats div {
    display: flex;
    flex-direction: column;
    gap: 3px;
}

.budget-alert-stats small {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 0.05em;
    color: #dc2626;
}

.budget-alert-stats strong {
    font-size: 14px;
    color: #7f1d1d;
}

.budget-alert-btn {
    width: 100%;
    border: none;
    border-radius: 14px;
    background: #dc2626;
    color: #fffdf7;
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    font-weight: 600;
    padding: 13px 16px;
    cursor: pointer;
    transition: 0.2s ease;
}

.budget-alert-btn:hover {
    background: #b91c1c;
}
</style>
</head>
<body>

<div class="bg-shape shape-one"></div>
<div class="bg-shape shape-two"></div>

<nav>
<a href="dashboard.php" class="logo">ALORA</a>
<div class="nav-links">
    <a href="dashboard.php">Dashboard</a>
    <a href="income.php">Income</a>
    <a href="expenses.php">Expenses</a>
    <a href="categories.php">Categories</a>
    <a href="savings.php">Savings</a>
    <a href="budget.php" class="active">Budget</a>
    <a href="reports.php">Reports</a>
</div>
<a href="profile.php" class="profile">
    <div class="avatar" id="navAvatar">
        <?php echo $firstLetter; ?>
    </div>

    <span id="navName">
        <?php echo htmlspecialchars($user_name); ?>
    </span>
</a>
</nav>

<main>
<section class="welcome">
<div>
<p class="eyebrow">YOUR MONTHLY PLAN ✦</p>
<h1>Budget </h1>
<p class="subtitle">Give every rupee a purpose and make your money feel more meaningful.</p>
</div>
<button class="add-btn" onclick="openBudgetForm()" type="button">+ Set Budget</button>
</section>

<?php if (!empty($message)): ?>
<div style="background: rgba(11,90,67,0.1); padding: 12px 20px; border-radius: 12px; margin-bottom: 20px; color: var(--emerald, #0b5a43); font-weight: 500;">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<section class="cards">
<div class="card balance">
<div class="card-top"><span>Monthly Budget</span><span class="icon">◌</span></div>
<h2>₹<?php echo number_format($monthly_budget, 0); ?></h2>
<p>Your planned spending</p>
</div>

<div class="card income">
<div class="card-top"><span>Spent</span><span class="icon">↘</span></div>
<h2>₹<?php echo number_format($total_spent, 0); ?></h2>
<p>This month (From Expenses)</p>
</div>

<div class="card expense">
<div class="card-top"><span>Remaining</span><span class="icon">♡</span></div>
<h2>₹<?php echo number_format($remaining, 0); ?></h2>
<p>Available to spend</p>
</div>

<div class="card savings">
<div class="card-top"><span>Used</span><span class="icon">%</span></div>
<h2><?php echo $used_percent; ?>%</h2>
<p>Of your monthly budget</p>
</div>
</section>
<section class="budget-grid">
<div class="panel overview-panel">
<div class="panel-heading">
<div>
<p class="small-title">MONTHLY OVERVIEW</p>
<h3>Your Budget</h3>
</div>
<span class="month"><?php echo $current_month; ?></span>
</div>

<div class="budget-circle" style="background: conic-gradient(var(--emerald, #0b5a43) 0 <?php echo $display_percent; ?>%, rgba(11,90,67,.1) <?php echo $display_percent; ?>% 100%);">
<div>
<strong><?php echo $used_percent; ?>%</strong>
<small>used</small>
</div>
</div>

<div class="budget-numbers">
<div><span>Budget</span><strong>₹<?php echo number_format($monthly_budget, 0); ?></strong></div>
<div><span>Spent</span><strong>₹<?php echo number_format($total_spent, 0); ?></strong></div>
<div><span>Left</span><strong>₹<?php echo number_format($remaining, 0); ?></strong></div>
</div>

<div class="progress"><div style="width: <?php echo $display_percent; ?>%;"></div></div>
<p class="budget-message">
<?php
if ($monthly_budget == 0) {
    echo "Set your monthly budget to get started ♡";
} elseif ($used_percent < 60) {
    echo "You're comfortably within your budget ♡";
} elseif ($used_percent < 85) {
    echo "You're getting closer to your limit.";
} elseif ($used_percent < 100) {
    echo "You're almost at your monthly limit.";
} else {
    echo "You've reached your monthly budget.";
}
?>
</p>
</div>

<div class="panel form-panel">
<p class="small-title">PLAN AHEAD</p>
<h3>Set Monthly Budget</h3>
<p class="form-text">Choose an amount that feels realistic for your month.</p>

<form method="POST">
<label for="budgetAmount">Monthly budget</label>
<div class="input-box">
<span>₹</span>
<input type="number" name="monthly_amount" id="budgetAmount" placeholder="30000" min="1" step="0.01" value="<?php echo $monthly_budget > 0 ? htmlspecialchars($monthly_budget) : ''; ?>" required>
</div>
<button type="submit" name="save_monthly_budget" class="save-btn">Save Budget</button>
</form>

<form method="POST" style="margin-top: 10px;">
<button type="submit" name="clear_monthly_budget" class="clear-btn" onclick="return confirm('Are you sure you want to clear your monthly budget?');">Clear Budget</button>
</form>
</div>
</section>

<section class="panel category-panel">
<div class="panel-heading">
<div>
<p class="small-title">SPENDING LIMITS</p>
<h3>Category Budgets</h3>
</div>
<button class="small-add" onclick="openCategoryForm()" type="button">+ Add Category</button>
</div>
<div class="category-grid" id="categoryGrid">
<?php if ($category_count == 0): ?>
<div class="empty-category" style="grid-column: 1 / -1; text-align: center; padding: 20px;">
<div>♡</div>
<h4>No category budgets yet</h4>
<p>Add your first spending category.</p>
</div>
<?php else: ?>
<?php while ($cat = mysqli_fetch_assoc($category_result)): ?>
<?php 
    $cat_amount = floatval($cat['amount']);
    $cat_id = $cat['category_id'];
    
    $cat_spent = 0;
    $cat_spent_sql = "SELECT SUM(amount) AS cat_total FROM expenses WHERE user_id = ? AND category_id = ? AND (date BETWEEN ? AND ? OR expense_date BETWEEN ? AND ?)";
    $cat_spent_stmt = mysqli_prepare($conn, $cat_spent_sql);
    if ($cat_spent_stmt) {
        mysqli_stmt_bind_param($cat_spent_stmt, "iissss", $user_id, $cat_id, $month_start, $month_end, $month_start, $month_end);
        mysqli_stmt_execute($cat_spent_stmt);
        $cat_spent_res = mysqli_stmt_get_result($cat_spent_stmt);
        if ($cat_row = mysqli_fetch_assoc($cat_spent_res)) {
            $cat_spent = floatval($cat_row['cat_total'] ?? 0);
        }
        mysqli_stmt_close($cat_spent_stmt);
    }

    $cat_pct = $cat_amount > 0 ? min(round(($cat_spent / $cat_amount) * 100), 100) : 0;
?>
<div class="category-card">
<div class="category-top">
<div class="category-icon">♡</div>
<form method="POST" style="display:inline;">
<input type="hidden" name="budget_id" value="<?php echo $cat['budget_id']; ?>">
<button type="submit" name="delete_category_budget" class="delete-category" onclick="return confirm('Delete this category budget?');">×</button>
</form>
</div>
<h4><?php echo htmlspecialchars($cat['category_name'] ?? ''); ?></h4>
<div class="category-money">
<strong>₹<?php echo number_format($cat_spent, 0); ?></strong>
<span>of ₹<?php echo number_format($cat_amount, 0); ?></span>
</div>
<div class="progress category-progress">
<div style="width:<?php echo $cat_pct; ?>%"></div>
</div>
<p><?php echo $cat_pct; ?>% used</p>
</div>
<?php endwhile; ?>
<?php endif; ?>
</div>
</section>

<section class="bottom-grid">
<div class="panel tip-panel">
<p class="small-title">A LITTLE REMINDER</p>
<h3>Money doesn't need to feel complicated. </h3>
<p>A budget isn't about restricting yourself. It's simply a way to decide where your money deserves to go.</p>
</div>

<div class="panel status-panel">
<p class="small-title">BUDGET STATUS</p>
<div class="status-icon">♡</div>
<h3>You're doing beautifully.</h3>
<p>Set a budget to start tracking your progress.</p>
</div>
</section>
</main>

<div class="modal" id="categoryModal">
<div class="modal-card">
<button class="close-btn" onclick="closeCategoryForm()" type="button">×</button>
<p class="small-title">NEW CATEGORY</p>
<h3>Add Budget Category</h3>

<form method="POST">
<label>Category name</label>
<input type="text" name="category_name" placeholder="Food & Dining" required>

<label>Category budget</label>
<input type="hidden" name="add_category_budget" value="1">
<div class="input-box">
<span>₹</span>
<input type="number" name="category_amount" placeholder="5000" min="1" step="0.01" required>
</div>

<button class="save-btn" type="submit" style="margin-top: 15px;">Add Category</button>
</form>
</div>
</div>

<div id="budgetAlertModal" class="budget-alert-backdrop" style="display: none;">
    <div class="budget-alert-box">
        <div class="budget-alert-brand">ALORA ✦</div>
        <div class="budget-alert-badge" id="budgetAlertBadge">BUDGET ALERT ⚠</div>
        <h3 id="budgetAlertTitle">You have used 50% of your budget</h3>
        <p id="budgetAlertMessage">
            You have used 50% of your budget and 50% is still left — save carefully for the rest of the month.
        </p>
        <div class="budget-alert-stats">
            <div>
                <small>USED</small>
                <strong id="alertUsedText">₹0</strong>
            </div>
            <div>
                <small>TOTAL BUDGET</small>
                <strong id="alertLimitText">₹0</strong>
            </div>
            <div>
                <small>REMAINING</small>
                <strong id="alertLeftText">₹0</strong>
            </div>
        </div>
        <button type="button" class="budget-alert-btn" onclick="closeBudgetAlert()">
            Got it, I'll save carefully →
        </button>
    </div>
</div>

<footer>
<span>ALORA ✦</span>
<p>Making your money feel a little more meaningful.</p>
</footer>

<script>
function openBudgetForm() {
    document.getElementById("budgetAmount").focus();
}

function openCategoryForm() {
    document.getElementById("categoryModal").classList.add("show");
}

function closeCategoryForm() {
    document.getElementById("categoryModal").classList.remove("show");
}

(function() {
    const budgetSpent = Number(<?php echo json_encode((float)$total_spent); ?>);
    const budgetLimit = Number(<?php echo json_encode((float)$monthly_budget); ?>);

    if (budgetLimit <= 0) return;

    const usedPercent = (budgetSpent / budgetLimit) * 100;
    const remainingAmount = Math.max(budgetLimit - budgetSpent, 0);

    const milestones = [
        {
            threshold: 80,
            title: "Only 20% of your budget is left!",
            message: "You have used 80% of your budget. Only 20% remains — save carefully for the rest of the month."
        },
        {
            threshold: 70,
            title: "Only 30% of your budget is left!",
            message: "You have used 70% of your budget. Keep track of spending so the remaining 30% lasts."
        },
        {
            threshold: 60,
            title: "40% of your budget is remaining",
            message: "You have used 60% of your budget. Plan ahead and save for upcoming expenses."
        },
        {
            threshold: 50,
            title: "You have used 50% of your budget",
            message: "Half of your budget is used. Try to save wisely for the remaining half."
        }
    ];

    const triggered = milestones.find(m => usedPercent >= m.threshold);
    if (!triggered) return;

    const formatINR = val => "₹" + Number(val).toLocaleString("en-IN", { maximumFractionDigits: 0 });

    document.getElementById("budgetAlertBadge").textContent = triggered.threshold + "% BUDGET USED ⚠";
    document.getElementById("budgetAlertTitle").textContent = triggered.title;
    document.getElementById("budgetAlertMessage").textContent = triggered.message;
    document.getElementById("alertUsedText").textContent = formatINR(budgetSpent);
    document.getElementById("alertLimitText").textContent = formatINR(budgetLimit);
    document.getElementById("alertLeftText").textContent = formatINR(remainingAmount);

    document.getElementById("budgetAlertModal").style.display = "flex";
})();

function closeBudgetAlert() {
    document.getElementById("budgetAlertModal").style.display = "none";
}
</script>
<script src="profile-sync.js"></script>

</body>
</html>