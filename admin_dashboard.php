<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "expense_manager_main";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


$user_res = mysqli_query($conn, "SELECT COUNT(*) as total FROM users");
$total_users = $user_res ? (mysqli_fetch_assoc($user_res)['total'] ?? 0) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALORA | Admin Dashboard</title>

<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">

<style>
    :root {
        --bg:#f7f3ea;
        --emerald:#123f35;
        --emerald-dark:#0b2d26;
        --emerald-light:#dce9e3;
        --champagne:#c8a96b;
        --champagne-light:#eee2c5;
        --muted:#6b706b;
        --ivory:#fffdf8;
        --border:rgba(18,63,53,.12);
    }

    * {
        margin:0;
        padding:0;
        box-sizing:border-box;
    }

    body {
        min-height:100vh;
        background:
            radial-gradient(circle at 10% 10%, rgba(200,169,107,.14), transparent 28%),
            linear-gradient(135deg,#f7f3ea,#f1eee5,#e9eee9);
        color:var(--emerald-dark);
        font-family:"DM Sans",sans-serif;
    }

    nav {
        height:76px;
        padding:0 6%;
        display:flex;
        align-items:center;
        justify-content:space-between;
        border-bottom:1px solid var(--border);
        background:rgba(255,253,248,.78);
        backdrop-filter:blur(15px);
    }

    .logo {
        color:var(--emerald);
        font-family:"Playfair Display",serif;
        font-size:25px;
        letter-spacing:2px;
        text-decoration: none;
    }

    .admin-label {
        color:var(--champagne);
        font-size:10px;
        font-weight:700;
        letter-spacing:2px;
    }

    .logout {
        color:#b91c1c;
        text-decoration:none;
        font-size:11px;
        font-weight:600;
        cursor:pointer;
        transition:.25s;
    }

    .logout:hover {
        opacity:0.8;
    }

    main {
        width:88%;
        max-width:1250px;
        margin:42px auto;
    }

    .welcome {
        margin-bottom:32px;
    }

    .eyebrow {
        color:var(--champagne);
        font-size:10px;
        font-weight:700;
        letter-spacing:3px;
        margin-bottom:7px;
    }

    h1 {
        font-family:"Playfair Display",serif;
        font-size:38px;
        font-weight:500;
        color:var(--emerald-dark);
    }

    .subtitle {
        color:var(--muted);
        font-size:12px;
        margin-top:7px;
    }

    .cards {
        display:grid;
        grid-template-columns:repeat(4,1fr);
        gap:18px;
        margin-bottom:30px;
    }

    .card {
        min-height:145px;
        padding:23px;
        border-radius:22px;
        border:1px solid var(--border);
        background:rgba(255,253,248,.78);
        box-shadow:0 10px 35px rgba(18,63,53,.07);
        transition:.3s ease;
        position:relative;
        overflow:hidden;
    }

    .card::after {
        content:"";
        position:absolute;
        width:65px;
        height:65px;
        right:-22px;
        bottom:-22px;
        border-radius:50%;
        background:rgba(200,169,107,.12);
    }

    .card:hover {
        transform:translateY(-6px);
        box-shadow:0 18px 40px rgba(18,63,53,.13);
    }

    .card:nth-child(1) {
        background:var(--emerald);
        color:white;
        border-color:var(--emerald);
    }

    .card:nth-child(2) {
        background:rgba(238,226,197,.72);
    }

    .card:nth-child(3) {
        background:rgba(220,233,227,.82);
    }

    .card:nth-child(4) {
        background:rgba(255,253,248,.88);
    }

    .card-title {
        color:var(--muted);
        font-size:10px;
        font-weight:600;
        letter-spacing:.5px;
    }

    .card:first-child .card-title {
        color:rgba(255,255,255,.72);
    }

    .card h2 {
        font-size:30px;
        margin-top:22px;
        color:var(--emerald-dark);
        font-weight:600;
    }

    .card:first-child h2 {
        color:white;
    }

    .card p {
        color:var(--muted);
        font-size:9px;
        margin-top:5px;
    }

    .card:first-child p {
        color:rgba(255,255,255,.68);
    }

    .admin-grid {
        display:grid;
        grid-template-columns:repeat(3,1fr);
        gap:20px;
    }

    .panel {
        padding:28px;
        border-radius:24px;
        background:rgba(255,253,248,.8);
        border:1px solid var(--border);
        box-shadow:0 10px 35px rgba(18,63,53,.07);
        transition:.3s ease;
        position:relative;
        overflow:hidden;
    }

    .panel::before {
        content:"";
        position:absolute;
        top:0;
        left:0;
        width:100%;
        height:3px;
        background:var(--champagne);
        transform:scaleX(0);
        transform-origin:left;
        transition:.3s ease;
    }

    .panel:hover {
        transform:translateY(-5px);
        box-shadow:0 18px 40px rgba(18,63,53,.12);
    }

    .panel:hover::before {
        transform:scaleX(1);
    }

    .panel-icon {
        width:48px;
        height:48px;
        border-radius:15px;
        display:grid;
        place-items:center;
        background:var(--emerald-light);
        color:var(--emerald);
        font-size:20px;
        margin-bottom:18px;
        border:1px solid rgba(18,63,53,.08);
    }

    .panel:nth-child(2) .panel-icon {
        background:var(--champagne-light);
        color:var(--emerald-dark);
    }

    .panel:nth-child(3) .panel-icon {
        background:#e6e8df;
        color:var(--emerald);
    }

    .panel h3 {
        font-family:"Playfair Display",serif;
        font-size:22px;
        font-weight:500;
        color:var(--emerald-dark);
    }

    .panel p {
        color:var(--muted);
        font-size:10px;
        line-height:1.6;
        margin-top:7px;
    }

    .panel a {
        display:inline-block;
        margin-top:20px;
        color:var(--emerald);
        text-decoration:none;
        font-size:10px;
        font-weight:700;
        transition:.25s;
    }

    .panel a:hover {
        color:var(--champagne);
    }

    footer {
        width:88%;
        max-width:1250px;
        margin:0 auto 30px;
        padding-top:20px;
        border-top:1px solid var(--border);
        display:flex;
        justify-content:space-between;
        color:var(--muted);
        font-size:9px;
    }

    footer span {
        color:var(--emerald);
        font-family:"Playfair Display",serif;
        font-size:15px;
    }

    @media(max-width:900px) {
        .cards {
            grid-template-columns:repeat(2,1fr);
        }

        .admin-grid {
            grid-template-columns:1fr;
        }
    }

    @media(max-width:600px) {
        nav {
            padding:0 4%;
        }

        .admin-label {
            display:none;
        }

        main {
            width:92%;
        }

        .cards {
            grid-template-columns:1fr;
        }

        h1 {
            font-size:32px;
        }

        footer {
            width:92%;
            flex-direction:column;
            gap:8px;
        }
    }
</style>
</head>

<body>
<nav>
    <a href="admin_dashboard.php" class="logo">ALORA</a>

    <div class="admin-label">
        ADMIN PANEL
    </div>

    <a href="logout.php" class="logout">
        Logout
    </a>
</nav>

<main>

    <section class="welcome">
        <p class="eyebrow">SYSTEM OVERVIEW</p>

        <h1>Admin Dashboard</h1>

        <p class="subtitle">
            Manage users, categories and system reports.
        </p>
    </section>

    <section class="cards">

        <div class="card">
            <span class="card-title">REGISTERED USERS</span>
            <h2 id="userCount"><?php echo $total_users; ?></h2>
            <p>Total users in the system</p>
        </div>

        <div class="card">
            <span class="card-title">TOTAL CATEGORIES</span>
            <h2 id="categoryCount">6</h2>
            <p>Income and expense categories</p>
        </div>

        <div class="card">
            <span class="card-title">INCOME CATEGORIES</span>
            <h2 id="incomeCount">3</h2>
            <p>Categories used for income</p>
        </div>

        <div class="card">
            <span class="card-title">EXPENSE CATEGORIES</span>
            <h2 id="expenseCount">3</h2>
            <p>Categories used for expenses</p>
        </div>

    </section>

    <section class="admin-grid">

        <div class="panel">
            <div class="panel-icon">♙</div>

            <h3>Manage Users</h3>

            <p>
                View registered users and manage user accounts
                in the expense manager system.
            </p>

            <a href="admin_users.php">
                Manage Users →
            </a>
        </div>

        <div class="panel">
            <div class="panel-icon">✦</div>

            <h3>Manage Categories</h3>

            <p>
                Add, view and remove income and expense
                categories used by the system.
            </p>

            <a href="admin_categories.php">
                Manage Categories →
            </a>
        </div>

        <div class="panel">
            <div class="panel-icon">▣</div>

            <h3>System Reports</h3>

            <p>
                View basic system statistics and generate
                administrative reports.
            </p>

            <a href="admin_reports.php">
                View Reports →
            </a>
        </div>

    </section>

</main>

<footer>
    <span>ALORA</span>
    <p>Admin Management Panel</p>
</footer>

</body>
</html>