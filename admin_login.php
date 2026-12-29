<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include('db.php');

$error = "";
$email = "";
$special_admin_id = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = strtolower(trim($_POST['adminEmail'] ?? ''));
    $password = $_POST['adminPassword'] ?? '';
    $special_admin_id = strtoupper(trim($_POST['specialAdminId'] ?? ''));

    if (empty($email) || empty($password) || empty($special_admin_id)) {
        $error = "Please fill in email, password, and special admin ID.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, name, email, password, special_admin_id, is_verified FROM users_a WHERE LOWER(email) = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($row = mysqli_fetch_assoc($result)) {
                $db_special_id = strtoupper(trim($row['special_admin_id'] ?? ''));
                $is_verified = intval($row['is_verified'] ?? 1);
                $stored_pass = $row['password'] ?? '';
                $valid_pass = password_verify($password, $stored_pass) || hash_equals($stored_pass, $password);

                if ($is_verified !== 1) {
                    $error = "Admin email is not verified yet.";
                } elseif (empty($db_special_id) || $special_admin_id !== $db_special_id) {
                    $error = "Invalid Special Admin ID for this account.";
                } elseif (!$valid_pass) {
                    $error = "Incorrect admin password.";
                } else {
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_id'] = $row['id'];
                    $_SESSION['admin_name'] = $row['name'];
                    $_SESSION['admin_email'] = $row['email'];
                    $_SESSION['special_admin_id'] = $row['special_admin_id'];

                    header("Location: admin_dashboard.php");
                    exit();
                }
            } else {
                $error = "Admin email not found.";
            }
            mysqli_stmt_close($stmt);
        } else {
            $error = "Database error. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALORA | Admin Login</title>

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
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;

    background:
        linear-gradient(
            rgba(6, 45, 35, 0.35),
            rgba(6, 45, 35, 0.45)
        ),
        url("log.png");

    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    background-attachment: fixed;

    color: var(--emerald-dark);
    font-family: "DM Sans", sans-serif;
}

    .login-box {
        width:400px;
        padding:36px 42px;
        border-radius:28px;
       background: rgba(255, 253, 248, 0.93);
border: 1px solid rgba(200, 169, 107, 0.35);
box-shadow: 0 25px 70px rgba(0, 0, 0, 0.20);
backdrop-filter: blur(18px);
        position:relative;
        overflow:hidden;
    }

    .login-box::before {
        content:"";
        position:absolute;
        top:0;
        left:0;
        width:100%;
        height:4px;
        background:var(--champagne);
    }

    .logo {
        text-align:center;
        color:var(--emerald);
        font-family:"Playfair Display",serif;
        font-size:28px;
        letter-spacing:2px;
        margin-bottom:8px;
    }

    .admin-title {
        text-align:center;
        color:var(--champagne);
        font-size:10px;
        font-weight:700;
        letter-spacing:3px;
        margin-bottom:30px;
    }

    h1 {
        text-align:center;
        font-family:"Playfair Display",serif;
        font-size:28px;
        font-weight:500;
        color:var(--emerald-dark);
    }

    .subtitle {
        text-align:center;
        color:var(--muted);
        font-size:11px;
        line-height:1.5;
        margin-top:7px;
        margin-bottom:25px;
    }

    label {
        display:block;
        color:var(--emerald);
        font-size:10px;
        font-weight:700;
        letter-spacing:1px;
        margin:15px 0 7px;
    }

    input {
        width:100%;
        height:44px;
        padding:0 14px;
        border:1px solid var(--border);
        border-radius:12px;
        outline:none;
        background:#faf8f1;
        color:var(--emerald-dark);
        font-family:"DM Sans",sans-serif;
        font-size:12px;
        transition:.25s;
    }

    input::placeholder {
        color:#92958f;
    }

    input:focus {
        border-color:var(--champagne);
        box-shadow:0 0 0 3px rgba(200,169,107,.12);
        background:var(--ivory);
    }

    .login-btn {
        width:100%;
        height:44px;
        margin-top:24px;
        border:0;
        border-radius:24px;
        background:var(--emerald);
        color:white;
        font-family:"DM Sans",sans-serif;
        font-size:11px;
        font-weight:600;
        cursor:pointer;
        transition:.3s ease;
        box-shadow:0 8px 20px rgba(18,63,53,.16);
    }

    .login-btn:hover {
        background:var(--emerald-dark);
        transform:translateY(-2px);
        box-shadow:0 12px 25px rgba(18,63,53,.22);
    }

    .register-link {
        display:block;
        text-align:center;
        margin-top:16px;
        color:var(--emerald);
        text-decoration:none;
        font-size:11px;
        font-weight:600;
        transition:.25s;
    }

    .register-link:hover {
        color:var(--emerald-dark);
        text-decoration:underline;
    }

    .back {
        display:block;
        text-align:center;
        margin-top:12px;
        color:var(--muted);
        text-decoration:none;
        font-size:10px;
        transition:.25s;
    }

    .back:hover {
        color:var(--emerald);
    }

    footer {
        text-align:center;
        color:var(--muted);
        font-size:9px;
        margin-top:25px;
        padding-top:20px;
        border-top:1px solid var(--border);
    }

    footer span {
        color:var(--emerald);
        font-family:"Playfair Display",serif;
        font-size:14px;
    }

    @media(max-width:500px) {
        .login-box {
            width:90%;
            padding:30px;
        }
    }
</style>
</head>

<body>
<div class="login-box">

    <div class="logo">ALORA</div>

    <p class="admin-title">ADMINISTRATOR</p>

    <h1>Welcome Back</h1>

    <p class="subtitle">
        Sign in with your email, password, and special admin ID.
    </p>

    <?php if (!empty($error)): ?>
        <div style="background: rgba(220, 38, 38, 0.1); color: #be123c; padding: 10px; border-radius: 10px; margin-bottom: 15px; font-size: 11px; text-align: center; font-weight: 600;">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form id="adminLoginForm" method="POST" action="">

        <label for="adminEmail">EMAIL</label>

        <input
            type="email"
            id="adminEmail"
            name="adminEmail"
            placeholder="Enter admin email"
            value="<?php echo htmlspecialchars($email); ?>"
            required
        >

        <label for="adminPassword">PASSWORD</label>

        <input
            type="password"
            id="adminPassword"
            name="adminPassword"
            placeholder="Enter admin password"
            required
        >

        <label for="specialAdminId">SPECIAL ADMIN ID</label>

        <input
            type="text"
            id="specialAdminId"
            name="specialAdminId"
            placeholder="e.g. ALR-ADM-1234"
            value="<?php echo htmlspecialchars($special_admin_id); ?>"
            required
        >

        <button type="submit" class="login-btn">
            Login as Admin
        </button>

    </form>

    <a href="login.php" class="back">
        ← Back to User Login
    </a>

    <footer>
        <span>ALORA</span>
        <p>Admin Management Panel</p>
    </footer>

</div>

</body>
</html>