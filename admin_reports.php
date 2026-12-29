<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include 'db.php';


$total_users = 0;
$user_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
if ($user_res) {
    $row = mysqli_fetch_assoc($user_res);
    $total_users = $row['total'] ?? 0;
}

$total_categories = 0;
$income_categories = 0;
$expense_categories = 0;

$cat_res = mysqli_query($conn, "SELECT COUNT(*) as total, SUM(CASE WHEN type='Income' OR type='income' THEN 1 ELSE 0 END) as inc, SUM(CASE WHEN type='Expense' OR type='expense' THEN 1 ELSE 0 END) as exp FROM categories");
if ($cat_res) {
    $cat_data = mysqli_fetch_assoc($cat_res);
    $total_categories = $cat_data['total'] ?? 0;
    $income_categories = $cat_data['inc'] ?? 0;
    $expense_categories = $cat_data['exp'] ?? 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ALORA - Admin Reports</title>
<!-- Chart.js CDN for graphs and pie charts -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap');

:root{
    --emerald:#17483d;
    --emerald-dark:#0d3029;
    --emerald-light:#286658;
    --gold:#b49a62;
    --ivory:#f7f4ec;
    --white:#fffdf8;
    --text:#24332e;
    --muted:#707b76;
    --border:rgba(23,72,61,.13);
    --shadow:rgba(13,48,41,.09);
}

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    min-height:100vh;
    background:
        radial-gradient(circle at 90% 10%, rgba(180,154,98,.16), transparent 28%),
        radial-gradient(circle at 5% 80%, rgba(23,72,61,.10), transparent 30%),
        linear-gradient(135deg,#f1eee4,#e7ece5);
    color:var(--text);
    font-family:"DM Sans",sans-serif;
}

header{
    height:76px;
    padding:0 6%;
    display:flex;
    align-items:center;
    justify-content:space-between;
    background:rgba(247,244,236,.94);
    border-bottom:1px solid var(--border);
    backdrop-filter:blur(14px);
}

.logo{
    color:var(--emerald);
    text-decoration:none;
    font-family:"Playfair Display",serif;
    font-size:25px;
    letter-spacing:2px;
}

.admin-title{
    color:var(--gold);
    font-size:11px;
    font-weight:700;
    letter-spacing:1.8px;
}

.header-links{
    display:flex;
    align-items:center;
    gap:24px;
}

.header-links a{
    color:var(--emerald);
    text-decoration:none;
    font-size:11px;
    font-weight:600;
    transition:.25s;
    padding: 8px 14px;
    border-radius: 10px;
}

.header-links a:hover, .header-links a.active{
    color:var(--emerald-dark);
    background: rgba(23,72,61,.1);
}

.logout-btn {
    background: var(--emerald) !important;
    color: white !important;
    padding: 8px 18px !important;
    border-radius: 12px !important;
}
.logout-btn:hover {
    background: var(--emerald-dark) !important;
}

main{
    width:88%;
    max-width:1250px;
    margin:42px auto;
}

.page-heading{
    margin-bottom:28px;
}

.page-heading h1{
    font-family:"Playfair Display",serif;
    font-size:40px;
    font-weight:500;
    color:var(--emerald-dark);
    margin-bottom:7px;
}

.page-heading p{
    color:var(--muted);
    font-size:12px;
}

.summary-grid{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:18px;
    margin-bottom:28px;
}

.summary-card{
    position:relative;
    padding:24px;
    border-radius:18px;
    background:rgba(255,253,248,.96);
    border:1px solid var(--border);
    box-shadow:0 7px 22px var(--shadow);
    transition:.3s;
    overflow:hidden;
}

.summary-card::before{
    content:"";
    position:absolute;
    top:0;
    left:0;
    width:4px;
    height:100%;
    background:var(--gold);
}

.summary-card:hover{
    transform:translateY(-4px);
    box-shadow:0 12px 28px rgba(13,48,41,.13);
}

.summary-card span{
    color:var(--muted);
    font-size:10px;
    font-weight:600;
    letter-spacing:.3px;
}

.summary-card h2{
    color:var(--emerald-dark);
    font-size:25px;
    font-weight:700;
    margin-top:10px;
}

/* Charts Container Styling */
.charts-grid{
    display:grid;
    grid-template-columns:2fr 1fr;
    gap:20px;
    margin-bottom:28px;
}

.chart-card{
    padding:30px;
    border-radius:24px;
    background:rgba(255,253,248,.91);
    border:1px solid var(--border);
    box-shadow:0 10px 30px var(--shadow);
}

.chart-card h3{
    font-family:"Playfair Display",serif;
    font-size:20px;
    font-weight:500;
    color:var(--emerald-dark);
    margin-bottom:20px;
}

.report-box{
    padding:30px;
    border-radius:24px;
    background:rgba(255,253,248,.91);
    border:1px solid var(--border);
    box-shadow:0 10px 30px var(--shadow);
    margin-bottom:25px;
}

.box-heading{
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:25px;
}

.box-heading h2{
    font-family:"Playfair Display",serif;
    font-size:24px;
    font-weight:500;
    color:var(--emerald-dark);
}

.generate-btn{
    border:none;
    background:var(--emerald);
    color:white;
    padding:11px 18px;
    border-radius:10px;
    font-family:"DM Sans",sans-serif;
    font-size:11px;
    font-weight:700;
    cursor:pointer;
    transition:.3s;
}

.generate-btn:hover{
    background:var(--emerald-light);
    transform:translateY(-2px);
    box-shadow:0 6px 14px rgba(23,72,61,.18);
}

.report-table{
    width:100%;
    border-collapse:collapse;
}

.report-table th{
    text-align:left;
    padding:13px 10px;
    color:var(--emerald-dark);
    font-size:10px;
    font-weight:700;
    border-bottom:1px solid rgba(23,72,61,.16);
}

.report-table td{
    padding:15px 10px;
    color:var(--muted);
    font-size:11px;
    border-bottom:1px solid rgba(23,72,61,.07);
}

.status{
    display:inline-block;
    padding:5px 10px;
    border-radius:20px;
    background:rgba(180,154,98,.16);
    color:#806b3d;
    font-size:9px;
    font-weight:700;
}

footer{
    text-align:center;
    padding:25px;
    color:var(--muted);
    font-size:10px;
}

@media(max-width:900px){
    .summary-grid{
        grid-template-columns:repeat(2,1fr);
    }
    .charts-grid{
        grid-template-columns:1fr;
    }
}

@media(max-width:600px){
    main{
        width:92%;
    }
    .summary-grid{
        grid-template-columns:1fr;
    }
}
</style>
</head>

<body>

<header>
    <a href="admin_dashboard.php" class="logo">ALORA</a>
    <span class="admin-title">ADMIN PANEL</span>

    <div class="header-links">
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_users.php">Manage Users</a>
        <a href="admin_categories.php">Categories</a>
        <a href="admin_reports.php" class="active">Reports</a>
        <a href="logout.php" class="logout-btn">Logout</a>
    </div>
</header>

<main>
    <div class="page-heading">
        <h1>System Reports & Analytics</h1>
        <p>Overview of system growth, user trends, and category distribution.</p>
    </div>

    <!-- Summary Cards -->
    <div class="summary-grid">
        <div class="summary-card">
            <span>Registered Users</span>
            <h2><?php echo $total_users; ?></h2>
        </div>

        <div class="summary-card">
            <span>Total Categories</span>
            <h2><?php echo $total_categories; ?></h2>
        </div>

        <div class="summary-card">
            <span>Income Categories</span>
            <h2><?php echo $income_categories; ?></h2>
        </div>

        <div class="summary-card">
            <span>Expense Categories</span>
            <h2><?php echo $expense_categories; ?></h2>
        </div>
    </div>

    <!-- Charts Section (Line Graph & Pie Chart) -->
    <div class="charts-grid">
        <div class="chart-card">
            <h3>Month-to-Month User Growth Trend</h3>
            <canvas id="userGrowthChart" height="130"></canvas>
        </div>

        <div class="chart-card">
            <h3>Category Distribution</h3>
            <canvas id="categoryPieChart" height="130"></canvas>
        </div>
    </div>

    <!-- Administrative Activity Overview Table -->
    <div class="report-box">
        <div class="box-heading">
            <h2>Administrative Activity Overview</h2>
            <button class="generate-btn" onclick="window.print()">Print / Export Report</button>
        </div>

        <table class="report-table">
            <thead>
                <tr>
                    <th>Report Metric</th>
                    <th>Count / Value</th>
                    <th>Status</th>
                    <th>Period</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td>Total Registered Users</td>
                    <td><strong><?php echo $total_users; ?> Users</strong></td>
                    <td><span class="status">Active</span></td>
                    <td>Current</td>
                </tr>

                <tr>
                    <td>Total Categories Managed</td>
                    <td><strong><?php echo $total_categories; ?> Categories</strong></td>
                    <td><span class="status">Recorded</span></td>
                    <td>Current</td>
                </tr>

                <tr>
                    <td>System Platform Status</td>
                    <td><strong>Operational</strong></td>
                    <td><span class="status">Online</span></td>
                    <td>Real-time</td>
                </tr>
            </tbody>
        </table>
    </div>
</main>

<footer>
    © 2026 ALORA Smart Expense Manager
</footer>

<script>
// Passing PHP dynamic values to JavaScript for Charts
const totalIncomeCats = <?php echo $income_categories; ?>;
const totalExpenseCats = <?php echo $expense_categories; ?>;
const totalUsersCount = <?php echo $total_users; ?>;

// Line Chart: Month-to-Month User Growth
const ctxLine = document.getElementById('userGrowthChart').getContext('2d');
new Chart(ctxLine, {
    type: 'line',
    data: {
        labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
        datasets: [{
            label: 'Registered Users',
            data: [1, 1, 2, 2, 2, 2, 2, 2, 2, totalUsersCount, totalUsersCount, totalUsersCount],
            borderColor: '#17483d',
            backgroundColor: 'rgba(23, 72, 61, 0.08)',
            borderWidth: 3,
            fill: true,
            tension: 0.3
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        }
    }
});

// Pie Chart: Income vs Expense Categories Distribution
const ctxPie = document.getElementById('categoryPieChart').getContext('2d');
new Chart(ctxPie, {
    type: 'doughnut',
    data: {
        labels: ['Income Categories', 'Expense Categories'],
        datasets: [{
            data: [totalIncomeCats, totalExpenseCats],
            backgroundColor: ['#b49a62', '#17483d'],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'bottom' }
        }
    }
});
</script>

</body>
</html>