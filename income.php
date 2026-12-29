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

$userName = $_SESSION['user_name'] ?? 'User';

if ($user_id !== 'guest') {
    $name_stmt = mysqli_prepare($conn, "SELECT name FROM users WHERE id = ?");
    if ($name_stmt) {
        mysqli_stmt_bind_param($name_stmt, "i", $user_id);
        mysqli_stmt_execute($name_stmt);
        $name_result = mysqli_stmt_get_result($name_stmt);

        if ($name_row = mysqli_fetch_assoc($name_result)) {
            $userName = $name_row['name'];
            $_SESSION['user_name'] = $userName;
        }

        mysqli_stmt_close($name_stmt);
    }
}

$firstLetter = strtoupper(substr($userName, 0, 1));


$is_guest = (isset($_SESSION['is_guest']) && $_SESSION['is_guest'] === true) || ($user_id === 'guest');


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_income'])) {
    if ($is_guest) {
        header("Location: income.php");
        exit();
    }

    $source = trim($_POST['incomeSource'] ?? '');
    $amount = trim($_POST['incomeAmount'] ?? '');
    $category = trim($_POST['incomeCategory'] ?? '');
    $date = trim($_POST['incomeDate'] ?? '');
    $description = trim($_POST['incomeDescription'] ?? '');

    if (!empty($source) && !empty($amount) && !empty($category) && !empty($date)) {
        $stmt = mysqli_prepare($conn, "INSERT INTO income (user_id, source, amount, date, description) VALUES (?, ?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isdss", $user_id, $source, $amount, $date, $description);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    header("Location: income.php");
    exit();
}


if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_income'])) {
    if (!$is_guest) {
        $income_id = intval($_POST['income_id'] ?? 0);
        $del_stmt = mysqli_prepare($conn, "DELETE FROM income WHERE id = ? AND user_id = ?");
        if ($del_stmt) {
            mysqli_stmt_bind_param($del_stmt, "ii", $income_id, $user_id);
            mysqli_stmt_execute($del_stmt);
            mysqli_stmt_close($del_stmt);
        }
    }
    header("Location: income.php");
    exit();
}

if ($is_guest) {
    $total_income = 0;
    $active_sources = 0;
    $history_result = null;
} else {
    
    $query_total = "SELECT SUM(amount) as total FROM income WHERE user_id = ?";
    $stmt_t = mysqli_prepare($conn, $query_total);
    mysqli_stmt_bind_param($stmt_t, "i", $user_id);
    mysqli_stmt_execute($stmt_t);
    $res_t = mysqli_stmt_get_result($stmt_t);
    $row_t = mysqli_fetch_assoc($res_t);
    $total_income = $row_t['total'] ?? 0;

    
    $history_query = "SELECT id, source, amount, date, description FROM income WHERE user_id = ? ORDER BY date DESC, id DESC";
    $stmt_h = mysqli_prepare($conn, $history_query);
    mysqli_stmt_bind_param($stmt_h, "i", $user_id);
    mysqli_stmt_execute($stmt_h);
    $history_result = mysqli_stmt_get_result($stmt_h);

    
    $count_query = "SELECT COUNT(*) as count FROM income WHERE user_id = ?";
    $stmt_c = mysqli_prepare($conn, $count_query);
    mysqli_stmt_bind_param($stmt_c, "i", $user_id);
    mysqli_stmt_execute($stmt_c);
    $res_c = mysqli_stmt_get_result($stmt_c);
    $row_c = mysqli_fetch_assoc($res_c);
    $active_sources = $row_c['count'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ALORA | Income</title>

<link rel="stylesheet" href="income.css?v=999">

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
</head>

<body>

<div class="bg-shape shape-one"></div>
<div class="bg-shape shape-two"></div>

<nav>

    <a href="dashboard.php" class="logo">ALORA</a>

    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="income.php" class="active">Income</a>
        <a href="expenses.php">Expenses</a>
        <a href="categories.php">Categories</a>
        <a href="savings.php">Savings</a>
        <a href="budget.php">Budget</a>
        <a href="reports.php">Reports</a>
    </div>

    <a href="profile.php" class="profile">
        <div class="avatar" id="navAvatar"><?php echo $firstLetter; ?></div>
        <span id="navName"><?php echo htmlspecialchars($userName); ?></span>
    </a>

</nav>

<main>

    <section class="page-heading">

        <div>

            <p class="eyebrow">YOUR MONEY IN ✦</p>

            <h1>Income</h1>

            <p>Keep track of everything coming into your account.</p>

        </div>

        <button class="add-btn" onclick="openIncome()">
            + Add Income
        </button>

    </section>

    <section class="summary">

        <div class="summary-card total">

            <div class="card-top">
                <span>Total Income</span>
                <span class="icon">↗</span>
            </div>

            <h2>₹<?php echo number_format($total_income); ?></h2>

            <p>All recorded income</p>

        </div>

        <div class="summary-card month">

            <div class="card-top">
                <span>This Month</span>
                <span class="icon">♡</span>
            </div>

            <h2>₹<?php echo number_format($total_income); ?></h2>

            <p><?php echo date("F Y"); ?></p>

        </div>

        <div class="summary-card year">

            <div class="card-top">
                <span>This Year</span>
                <span class="icon">✦</span>
            </div>

            <h2>₹<?php echo number_format($total_income); ?></h2>

            <p>January – <?php echo date("F"); ?></p>

        </div>

        <div class="summary-card">

            <div class="card-top">
                <span>Income Sources</span>
                <span class="icon">◌</span>
            </div>

            <h2><?php echo $active_sources; ?></h2>

            <p>Active sources</p>

        </div>

    </section>

    <section class="income-section">

        <div class="section-head">

            <div>

                <p class="small-title">INCOME HISTORY</p>

                <h3>Recent Income</h3>

            </div>

            <div class="filters">

                <input
                    type="text"
                    id="search"
                    placeholder="Search income..."
                >

                <select id="filter">

                    <option value="all">All Sources</option>
                    <option value="salary">Salary</option>
                    <option value="freelance">Freelance</option>
                    <option value="other">Other</option>

                </select>

            </div>

        </div>

        <div class="income-list" id="incomeList">

            <?php if (!$is_guest && $history_result && mysqli_num_rows($history_result) > 0): ?>
                <?php while($inc = mysqli_fetch_assoc($history_result)): ?>
                    <div class="income-row">

                        <div class="income-icon salary">↗</div>

                        <div class="income-details">

                            <strong><?php echo htmlspecialchars($inc['source']); ?></strong>

                            <span>Recorded · <?php echo date("M d, Y", strtotime($inc['date'])); ?></span>

                        </div>

                        <strong class="amount">
                            + ₹<?php echo number_format($inc['amount']); ?>
                        </strong>

                        <div class="actions">
                            <button onclick="alert('Edit feature coming soon ♡')">
                                Edit
                            </button>

                            <!-- Database Delete Form -->
                            <form method="POST" action="" style="display:inline;" onsubmit="return confirm('Delete this income record?');">
                                <input type="hidden" name="income_id" value="<?php echo $inc['id']; ?>">
                                <button type="submit" name="delete_income" style="background:transparent; border:1px solid rgba(155,92,84,.22); color:#9b5c54; padding:6px 10px; border-radius:9px; font-size:9px; cursor:pointer;">
                                    Delete
                                </button>
                            </form>
                        </div>

                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="padding: 30px; text-align: center; color: #888;">
                    No income records found for your account yet. Click "+ Add Income" to add one!
                </div>
            <?php endif; ?>

        </div>

    </section>

</main>

<footer>

    <span>ALORA </span>

    <p>Making your money feel a little more meaningful.</p>

</footer>

<!-- Modal Popup Box -->
<div class="modal" id="incomeModal" style="display:none;">

    <div class="income-box">

        <button class="close-btn" onclick="closeIncome()">
            ×
        </button>

        <form method="POST" action="">

            <p class="small-title">
                ADD TO YOUR MONEY IN ✦
            </p>

            <h2>Add Income</h2>

            <p class="modal-text">
                Record a new source of income.
            </p>

            <label>INCOME SOURCE</label>

            <input
                type="text"
                name="incomeSource"
                placeholder="e.g. Salary"
                required
            >

            <label>AMOUNT</label>

            <input
                type="number"
                name="incomeAmount"
                placeholder="₹ Enter amount"
                required
            >

            <label>CATEGORY</label>

            <select name="incomeCategory" required>
                <option value="">Select category</option>
                <option value="Salary">Salary</option>
                <option value="Freelance">Freelance</option>
                <option value="Business">Business</option>
                <option value="Other">Other</option>
            </select>

            <label>DATE</label>

            <input
                type="date"
                name="incomeDate"
                required
            >

            <label>DESCRIPTION</label>

            <textarea
                name="incomeDescription"
                placeholder="Add a short note..."
            ></textarea>

            <button type="submit" name="add_income" class="save-btn">
                Add Income
            </button>

            <button type="button" class="cancel-btn" onclick="closeIncome()" style="margin-top: 10px; width: 100%;">
                Cancel
            </button>

        </form>

    </div>

</div>

<script>

function openIncome() {
    document.getElementById("incomeModal").style.display = "flex";
}

function closeIncome() {
    document.getElementById("incomeModal").style.display = "none";
}

document.getElementById("search").addEventListener("input", function() {
    const value = this.value.toLowerCase();
    document.querySelectorAll(".income-row").forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(value) ? "flex" : "none";
    });
});
document.addEventListener("DOMContentLoaded", function () {

    const savedBitmoji = localStorage.getItem("aloraBitmoji");
    const avatar = document.querySelector(".profile .avatar");

    if (savedBitmoji && avatar) {
        avatar.innerHTML = `
            <img src="${savedBitmoji}" alt="Profile">
        `;
    }

});
</script>

</body>
</html>