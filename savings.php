<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$userName = $_SESSION['user_name'] ?? 'User';
$firstLetter = strtoupper(substr($userName, 0, 1));


if (isset($_POST['add_savings'])) {
    $name = trim($_POST['name'] ?? '');
    $target = (float)($_POST['target'] ?? 0);
    $saved = (float)($_POST['saved'] ?? 0);

    if ($name != '' && $target > 0) {
        $stmt = mysqli_prepare($conn, "INSERT INTO savings (user_id, goal_name, target_amount, saved_amount) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "isdd", $user_id, $name, $target, $saved);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    }

    header("Location: savings.php");
    exit();
}


if (isset($_GET['delete'])) {
    $delete_id = intval($_GET['delete']);
    $stmt = mysqli_prepare($conn, "DELETE FROM savings WHERE savings_id = ? AND user_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "ii", $delete_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: savings.php");
    exit();
}


$savings_list = [];
$total_savings = 0;
$total_target = 0;

$query = "SELECT * FROM savings WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $query);
if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $savings_list[] = $row;
        $total_savings += $row['saved_amount'];
        $total_target += $row['target_amount'];
    }
    mysqli_stmt_close($stmt);
}

$active_goals = count($savings_list);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALORA | Savings</title>

    <link rel="stylesheet" href="savings.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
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
        <a href="savings.php" class="active">Savings</a>
        <a href="budget.php">Budget</a>
        <a href="reports.php">Reports</a>
    </div>

    <a href="profile.php" class="profile">
        <div class="avatar" id="avatar"><?php echo $firstLetter; ?></div>
        <span id="navName"><?php echo htmlspecialchars($userName); ?></span>
    </a>
</nav>

<main>

    <section class="page-heading">
        <div>
            <p class="eyebrow">YOUR SAVINGS ✦</p>
            <h1>Savings</h1>
            <p>Set aside money and keep track of your savings goals.</p>
        </div>

        <button class="add-btn" onclick="openSavings()">
            + Add Savings
        </button>
    </section>

    <section class="summary">
        <div class="summary-card total">
            <div class="card-top">
                <span>Total Savings</span>
                <div class="icon">₹</div>
            </div>
            <h2>₹<?php echo number_format($total_savings); ?></h2>
            <p>Saved so far</p>
        </div>

        <div class="summary-card month">
            <div class="card-top">
                <span>This Month</span>
                <div class="icon">+</div>
            </div>
            <h2>₹<?php echo number_format($total_savings); ?></h2>
            <p><?php echo date("F Y"); ?></p>
        </div>

        <div class="summary-card year">
            <div class="card-top">
                <span>Active Goals</span>
                <div class="icon">✓</div>
            </div>
            <h2><?php echo $active_goals; ?></h2>
            <p>Current savings goals</p>
        </div>

        <div class="summary-card categories">
            <div class="card-top">
                <span>Target Amount</span>
                <div class="icon">◌</div>
            </div>
            <h2>₹<?php echo number_format($total_target); ?></h2>
            <p>Total goal target</p>
        </div>
    </section>

    <section class="savings-section">
        <div class="section-head">
            <div>
                <p class="small-title">SAVINGS GOALS</p>
                <h3>Your Goals</h3>
            </div>

            <div class="filters">
                <input
                    type="text"
                    id="searchSavings"
                    placeholder="Search goals..."
                    onkeyup="searchSavings()"
                >

                <select
                    id="goalFilter"
                    onchange="filterSavings()"
                >
                    <option value="all">All Goals</option>
                    <option value="active">Active</option>
                    <option value="completed">Completed</option>
                </select>
            </div>
        </div>

        <div class="savings-list" id="savingsList">
            <?php if (count($savings_list) > 0): ?>
                <?php foreach ($savings_list as $saving): 
                    $percentage = ($saving['target_amount'] > 0) ? min(($saving['saved_amount'] / $saving['target_amount']) * 100, 100) : 0;
                ?>
                    <div class="saving-row">
                        <div class="saving-icon travel">
                            ✈
                        </div>

                        <div class="saving-details">
                            <strong><?php echo htmlspecialchars($saving['goal_name']); ?></strong>
                            <span>Target: ₹<?php echo number_format($saving['target_amount']); ?></span>

                            <div class="progress">
                                <div
                                    class="progress-bar"
                                    style="width:<?php echo $percentage; ?>%;"
                                ></div>
                            </div>
                        </div>

                        <div class="saving-amount">
                            <strong>₹<?php echo number_format($saving['saved_amount']); ?></strong>
                            <span><?php echo round($percentage); ?>% saved</span>
                        </div>

                        <div class="actions">
                            <a href="savings.php?delete=<?php echo $saving['savings_id']; ?>" onclick="return confirm('Delete this savings goal?');" style="text-decoration:none; color:#be123c; font-weight:600; font-size:13px;">
                                Delete
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="padding: 30px; text-align: center; color: #888;">
                    No savings goals found for your account yet. Click "+ Add Savings" to create one!
                </div>
            <?php endif; ?>
        </div>
    </section>

</main>

<footer>
    <span>ALORA</span>
    <p>Manage your money. Build your future.</p>
</footer>

<div class="modal" id="savingsModal" style="display:none;">
    <div class="savings-box">
        <button class="close-btn" onclick="closeSavings()">
            ×
        </button>

        <h2>Add Savings</h2>
        <p class="modal-text">
            Create a savings goal and track your progress.
        </p>

        <form method="POST" action="">
            <label>GOAL NAME</label>
            <input
                type="text"
                name="name"
                placeholder="e.g. New Laptop"
                required
            >

            <label>TARGET AMOUNT</label>
            <input
                type="number"
                name="target"
                placeholder="Enter target amount"
                required
            >

            <label>AMOUNT SAVED</label>
            <input
                type="number"
                name="saved"
                placeholder="Enter amount saved"
                required
            >

            <button type="submit" name="add_savings" class="save-btn">
                Add Savings
            </button>

            <button type="button" class="cancel-btn" onclick="closeSavings()">
                Cancel
            </button>
        </form>
    </div>
</div>

<script>
function openSavings() {
    document.getElementById("savingsModal").style.display = "flex";
}

function closeSavings() {
    document.getElementById("savingsModal").style.display = "none";
}

function searchSavings() {
    let search = document.getElementById("searchSavings").value.toLowerCase();
    let rows = document.querySelectorAll(".saving-row");

    rows.forEach(row => {
        row.style.display = row.innerText.toLowerCase().includes(search) ? "grid" : "none";
    });
}

function filterSavings() {
    let filter = document.getElementById("goalFilter").value;
    let rows = document.querySelectorAll(".saving-row");

    rows.forEach(row => {
        let percentageText = row.querySelector(".saving-amount span").innerText;
        let percentage = parseInt(percentageText);

        if (filter === "completed") {
            row.style.display = percentage >= 100 ? "grid" : "none";
        } else if (filter === "active") {
            row.style.display = percentage < 100 ? "grid" : "none";
        } else {
            row.style.display = "grid";
        }
    });
}
document.addEventListener("DOMContentLoaded", function () {

    const avatar = document.getElementById("avatar");
    const userName = document.getElementById("userName");

    const savedBitmoji = localStorage.getItem("aloraBitmoji");
    const savedName = localStorage.getItem("userName");

    if (savedBitmoji && avatar) {
        avatar.innerHTML = `<img src="${savedBitmoji}" class="savings-bitmoji" alt="Profile">`;
        avatar.style.background = "transparent";
    }

    if (savedName && userName) {
        userName.textContent = savedName;
    }

});
</script>
</body>
</html>