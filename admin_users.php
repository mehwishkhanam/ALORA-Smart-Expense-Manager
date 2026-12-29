<?php
include 'db.php';
session_start();


if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    $new_status = ($action == 'deactivate') ? 'Inactive' : 'Active';
    
    $update_query = "UPDATE users SET status = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "si", $new_status, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    
    header("Location: admin_users.php");
    exit();
}


$query = "SELECT * FROM users";
$result = mysqli_query($conn, $query);
$user_count = $result ? mysqli_num_rows($result) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ALORA - Manage Users</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
<style>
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

*{margin:0;padding:0;box-sizing:border-box;}
body{
    min-height:100vh;
    background:radial-gradient(circle at 90% 10%, rgba(180,154,98,.16), transparent 28%),
               radial-gradient(circle at 5% 80%, rgba(23,72,61,.10), transparent 30%),
               linear-gradient(135deg,#f1eee4,#e7ece5);
    color:var(--text);
    font-family:"DM Sans",sans-serif;
}
header{
    height:76px;padding:0 6%;display:flex;align-items:center;justify-content:space-between;
    background:rgba(247,244,236,.94);border-bottom:1px solid var(--border);backdrop-filter:blur(14px);
}
.logo{color:var(--emerald);text-decoration:none;font-family:"Playfair Display",serif;font-size:25px;letter-spacing:2px;}
.admin-title{color:var(--gold);font-size:11px;font-weight:700;letter-spacing:1.8px;}
.header-links{display:flex;align-items:center;gap:24px;}
.header-links a{color:var(--emerald);text-decoration:none;font-size:11px;font-weight:600;transition:.25s;}
.header-links a:hover, .header-links a.active{color:var(--gold);}
main{width:88%;max-width:1250px;margin:42px auto;}
.page-heading{margin-bottom:28px;}
.page-heading h1{font-family:"Playfair Display",serif;font-size:40px;font-weight:500;color:var(--emerald-dark);margin-bottom:7px;}
.page-heading p{color:var(--muted);font-size:12px;}
.users-box{
    padding:30px;border-radius:24px;background:rgba(255,253,248,.91);
    border:1px solid var(--border);box-shadow:0 10px 30px var(--shadow);
}
.box-heading{display:flex;align-items:center;justify-content:space-between;margin-bottom:25px;}
.box-heading h2{font-family:"Playfair Display",serif;font-size:24px;font-weight:500;color:var(--emerald-dark);}
.user-count-badge{font-size:11px;color:var(--muted);font-weight:600;}
.user-table{width:100%;border-collapse:collapse;}
.user-table th{text-align:left;padding:13px 10px;color:var(--emerald-dark);font-size:10px;font-weight:700;border-bottom:1px solid rgba(23,72,61,.16);}
.user-table td{padding:15px 10px;color:var(--muted);font-size:11px;border-bottom:1px solid rgba(23,72,61,.07);}
.user-table tbody tr{transition:.2s;}
.user-table tbody tr:hover{background:rgba(180,154,98,.06);}
.user-table tr:last-child td{border-bottom:none;}
.status-active{display:inline-block;padding:5px 10px;border-radius:20px;background:rgba(180,154,98,.16);color:#806b3d;font-size:9px;font-weight:700;}
.status-inactive{display:inline-block;padding:5px 10px;border-radius:20px;background:rgba(239,68,68,0.15);color:#b91c1c;font-size:9px;font-weight:700;}
.no-data{text-align:center;padding:30px;color:var(--muted);font-size:12px;}

.deactivate-btn{
    display:inline-block;padding:6px 14px;border-radius:16px;background:#fee2e2;color:#b91c1c;font-size:10px;font-weight:700;text-decoration:none;transition:0.2s ease;border:1px solid rgba(185,28,28,0.2);
}
.deactivate-btn:hover{background:#b91c1c;color:#ffffff;}

.activate-btn{
    display:inline-block;padding:6px 14px;border-radius:16px;background:#d1fae5;color:#065f46;font-size:10px;font-weight:700;text-decoration:none;transition:0.2s ease;border:1px solid rgba(6,95,70,0.2);
}
.activate-btn:hover{background:#065f46;color:#ffffff;}
footer{text-align:center;padding:25px;color:var(--muted);font-size:10px;}
</style>
</head>
<body>

<header>
    <a href="admin_dashboard.php" class="logo">ALORA</a>
    <span class="admin-title">ADMIN PANEL</span>
    <div class="header-links">
        <a href="admin_dashboard.php">Dashboard</a>
        <a href="admin_categories.php">Categories</a>
        <a href="admin_users.php" class="active">Manage Users</a>
        <a href="admin_reports.php">Reports & Edit</a>
        <a href="logout.php" style="color: #b91c1c;">Logout</a>
    </div>
</header>

<main>
    <div class="page-heading">
        <h1>Manage Users</h1>
        <p>View and manage registered users.</p>
    </div>

    <div class="users-box">
        <div class="box-heading">
            <h2>Registered Users</h2>
            <span class="user-count-badge"><?php echo $user_count; ?> Users</span>
        </div>

        <table class="user-table">
            <thead>
                <tr>
                    <th>NAME</th>
                    <th>EMAIL</th>
                    <th>STATUS</th>
                    <th>ACTION</th>
                </tr>
            </thead>
            <tbody>
                <?php
                if ($user_count > 0 && $result) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $user_id = $row['id'];
                        $status = isset($row['status']) ? $row['status'] : 'Active';
                        
                        echo "<tr>";
                        echo "<td style='color:var(--emerald-dark);font-weight:700;'>" . htmlspecialchars($row['name']) . "</td>";
                        echo "<td>" . htmlspecialchars($row['email']) . "</td>";
                        
                        if ($status == 'Active') {
                            echo "<td><span class='status-active'>Active</span></td>";
                            echo "<td><a href='admin_users.php?action=deactivate&id=" . $user_id . "' class='deactivate-btn' onclick='return confirm(\"Are you sure you want to deactivate this user?\");'>Deactivate</a></td>";
                        } else {
                            echo "<td><span class='status-inactive'>Inactive</span></td>";
                            echo "<td><a href='admin_users.php?action=activate&id=" . $user_id . "' class='activate-btn' onclick='return confirm(\"Are you sure you want to activate this user?\");'>Activate</a></td>";
                        }
                        
                        echo "</tr>";
                    }
                } else {
                    echo "<tr><td colspan='4' class='no-data'>No users found.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</main>

<footer>
    © 2026 ALORA Smart Expense Manager
</footer>

</body>
</html>