<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

session_start();
include('db.php'); 


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'User';
$firstLetter = strtoupper(substr($user_name, 0, 1));


$income_query = "SELECT SUM(amount) AS total_income FROM income WHERE user_id = '$user_id'";
$income_result = mysqli_query($conn, $income_query);
$income_row = mysqli_fetch_assoc($income_result);
$total_income = $income_row['total_income'] ? $income_row['total_income'] : 0;


$expense_query = "SELECT SUM(amount) AS total_expense FROM expenses WHERE user_id = '$user_id'";
$expense_result = mysqli_query($conn, $expense_query);
$expense_row = mysqli_fetch_assoc($expense_result);
$total_expense = $expense_row['total_expense'] ? $expense_row['total_expense'] : 0;


$net_balance = $total_income - $total_expense;
$saving_rate = $total_income > 0 ? round((($total_income - $total_expense) / $total_income) * 100) : 0;


$cat_expense_query = "SELECT c.category_name, SUM(e.amount) as total FROM expenses e JOIN categories_u c ON e.category_id = c.category_id WHERE e.user_id = '$user_id' GROUP BY c.category_name";
$cat_res = mysqli_query($conn, $cat_expense_query);
$cat_labels = [];
$cat_amounts = [];
if ($cat_res && mysqli_num_rows($cat_res) > 0) {
    while ($row = mysqli_fetch_assoc($cat_res)) {
        $cat_labels[] = $row['category_name'];
        $cat_amounts[] = $row['total'];
    }
} else {
    $cat_labels = ['General Spending'];
    $cat_amounts = [$total_expense > 0 ? $total_expense : 1];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ALORA | Reports</title>
<link rel="stylesheet" href="reports.css">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
    .chart-container {
        position: relative;
        width: 100%;
        height: 220px;
        display: flex;
        justify-content: center;
        align-items: center;
        margin-top: 15px;
    }
    canvas {
        max-width: 100% !important;
        max-height: 220px !important;
    }
    /* Reports page profile avatar fix */
nav .profile {
    display: flex;
    align-items: center;
    gap: 10px;
    text-decoration: none;
}

nav .profile .avatar {
    width: 40px !important;
    height: 40px !important;
    min-width: 40px !important;
    min-height: 40px !important;
    max-width: 40px !important;
    max-height: 40px !important;
    border-radius: 50%;
    overflow: hidden;
    flex: 0 0 40px;
    position: relative;
}

nav .profile .avatar img.main-bitmoji {
    width: 100% !important;
    height: 100% !important;
    max-width: 100% !important;
    max-height: 100% !important;
    object-fit: cover;
    position: absolute !important;
    inset: 0;
    display: block;
}
</style>
</head>
<body>

<div class="bg-shape shape-one"></div>
<div class="bg-shape shape-two"></div>

<nav>
    <a href="dashboard.php" class="logo">
        ALORA
    </a>
    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="income.php">Income</a>
        <a href="expenses.php">Expenses</a>
        <a href="categories.php">Categories</a>
        <a href="savings.php">Savings</a>
        <a href="budget.php">Budget</a>
        <a href="reports.php" class="active">Reports</a>
    </div>
    <a href="profile.php" class="profile">
        <div class="avatar" id="navAvatar">
            <?php echo $firstLetter; ?>
        </div>
        <span id="userName">
            <?php echo htmlspecialchars($user_name); ?>
        </span>
    </a>
</nav>

<main>
    <section class="welcome">
        <div>
            <p class="eyebrow">
                YOUR FINANCIAL STORY ✦
            </p>
            <h1>
                See where your money <span>goes.</span> 
            </h1>
            <p class="subtitle">
                A simple picture of your financial habits, progress and priorities.
            </p>
        </div>
        <button class="add-btn" onclick="window.print()">
            Print Report
        </button>
    </section>

    <section class="cards">
        <div class="card balance">
            <div class="card-top">
                <span>Total Income</span>
                <span class="icon">↗</span>
            </div>
            <h2 id="totalIncome">₹<?php echo number_format($total_income, 2); ?></h2>
            <p>Recorded income</p>
        </div>
        <div class="card income">
            <div class="card-top">
                <span>Total Expenses</span>
                <span class="icon">↘</span>
            </div>
            <h2 id="totalExpense">₹<?php echo number_format($total_expense, 2); ?></h2>
            <p>Recorded spending</p>
        </div>
        <div class="card expense">
            <div class="card-top">
                <span>Net Balance</span>
                <span class="icon">◌</span>
            </div>
            <h2 id="netBalance">₹<?php echo number_format($net_balance, 2); ?></h2>
            <p>Income minus expenses</p>
        </div>
        <div class="card savings">
            <div class="card-top">
                <span>Savings Rate</span>
                <span class="icon">♡</span>
            </div>
            <h2 id="savingRate"><?php echo $saving_rate; ?>%</h2>
            <p>Of your income</p>
        </div>
    </section>

    <section class="report-grid">
        <!-- Expense Pattern / Doughnut Chart Panel -->
        <div class="panel chart-panel">
            <div class="panel-heading">
                <div>
                    <p class="small-title">EXPENSE PATTERN</p>
                    <h3>Spending Overview</h3>
                </div>
                <span class="period">This Month</span>
            </div>
            <div class="chart-container">
                <canvas id="spendingDonutChart"></canvas>
            </div>
        </div>

        <!-- Money Flow / Comparison Bar Chart Panel -->
        <div class="panel comparison-panel">
            <div class="panel-heading">
                <div>
                    <p class="small-title">MONEY FLOW</p>
                    <h3>Income vs Expenses</h3>
                </div>
                <span class="period">Overview</span>
            </div>
            <div class="chart-container">
                <canvas id="incomeExpenseBarChart"></canvas>
            </div>
        </div>
    </section>
</main>

<script>
const categoryLabels = <?php echo json_encode($cat_labels); ?>;
const categoryAmounts = <?php echo json_encode($cat_amounts); ?>;
const totalIncomeVal = <?php echo $total_income; ?>;
const totalExpenseVal = <?php echo $total_expense; ?>;

// 1. Doughnut Chart
const ctxDonut = document.getElementById('spendingDonutChart').getContext('2d');
new Chart(ctxDonut, {
    type: 'doughnut',
    data: {
        labels: categoryLabels,
        datasets: [{
            data: categoryAmounts,
            backgroundColor: ['#123f35', '#c8a96b', '#2f755d', '#e4d3a7', '#092c25', '#9b5c54'],
            borderWidth: 2,
            borderColor: '#fffdf7'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: { font: { family: 'DM Sans', size: 10 } }
            }
        }
    }
});

// 2. Bar Chart
const ctxBar = document.getElementById('incomeExpenseBarChart').getContext('2d');
new Chart(ctxBar, {
    type: 'bar',
    data: {
        labels: ['Total Income', 'Total Expenses'],
        datasets: [{
            label: 'Amount in ₹',
            data: [totalIncomeVal, totalExpenseVal],
            backgroundColor: ['#123f35', '#c8a96b'],
            borderRadius: 6,
            barThickness: 35
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(18,63,53,0.08)' }
            },
            x: {
                grid: { display: false }
            }
        }
    }
});
</script>
<script src="profile-sync.js"></script>
</body>
</html>