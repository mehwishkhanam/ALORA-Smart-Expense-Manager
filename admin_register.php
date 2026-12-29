<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
include "db.php";
include "mail.php";

$message = "";
$error = "";
$generated_special_id = "";
$show_otp_step = !empty($_SESSION['pending_admin_email']);

function generate_unique_special_admin_id($conn) {
    do {
        $candidate = "ALR-ADM-" . random_int(1000, 9999);
        $stmt = $conn->prepare("SELECT id FROM users_a WHERE special_admin_id = ? LIMIT 1");
        $stmt->bind_param("s", $candidate);
        $stmt->execute();
        $res = $stmt->get_result();
        $exists = ($res && $res->num_rows > 0);
        $stmt->close();
    } while ($exists);
    return $candidate;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_otp'])) {
    $name = trim($_POST['name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if ($name === '' || $email === '' || $password === '') {
        $error = "Please enter name, email, and password.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        $check = $conn->prepare("SELECT id, is_verified FROM users_a WHERE email = ? LIMIT 1");
        $check->bind_param("s", $email);
        $check->execute();
        $res = $check->get_result();
        $existing = $res ? $res->fetch_assoc() : null;
        $check->close();

        if ($existing && intval($existing['is_verified']) === 1) {
            $error = "This admin email is already verified and registered.";
        } else {
            $otp = (string)random_int(100000, 999999);
            $expires_at = date("Y-m-d H:i:s", time() + 600);
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = "admin";

            $sent = sendAloraOTP($email, $otp);

            if (!$sent) {
                $error = "OTP email could not be sent. Please check your mail configuration and internet connection.";
            } else {
                if ($existing) {
                    $upd = $conn->prepare("UPDATE users_a SET name = ?, password = ?, role = ?, otp_code = ?, otp_expires_at = ?, is_verified = 0 WHERE id = ?");
                    $upd->bind_param("sssssi", $name, $hashed_password, $role, $otp, $expires_at, $existing['id']);
                    $ok = $upd->execute();
                    $upd->close();
                } else {
                    $ins = $conn->prepare("INSERT INTO users_a (name, email, password, role, otp_code, otp_expires_at, is_verified) VALUES (?, ?, ?, ?, ?, ?, 0)");
                    $ins->bind_param("ssssss", $name, $email, $hashed_password, $role, $otp, $expires_at);
                    $ok = $ins->execute();
                    $ins->close();
                }

                if ($ok) {
                    $_SESSION['pending_admin_email'] = $email;
                    $show_otp_step = true;
                    $message = "A 6-digit verification OTP has been sent to " . $email . ". Check your inbox or Spam folder.";
                } else {
                    $error = "Unable to save verification details. Please try again.";
                }
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    $email = strtolower(trim($_SESSION['pending_admin_email'] ?? ($_POST['email'] ?? '')));
    $entered_otp = trim($_POST['otp_code'] ?? '');

    if ($email === '' || $entered_otp === '') {
        $error = "Please enter the OTP sent to your email.";
        $show_otp_step = true;
    } else {
        $stmt = $conn->prepare("SELECT id, otp_code, otp_expires_at, special_admin_id FROM users_a WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $admin_row = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$admin_row) {
            $error = "Admin record not found.";
        } elseif (empty($admin_row['otp_code']) || $admin_row['otp_code'] !== $entered_otp) {
            $error = "Invalid OTP. Please check and try again.";
            $show_otp_step = true;
        } elseif (!empty($admin_row['otp_expires_at']) && strtotime($admin_row['otp_expires_at']) < time()) {
            $error = "OTP has expired. Please restart to request a new OTP.";
        } else {
            $special_id = !empty($admin_row['special_admin_id'])
                ? $admin_row['special_admin_id']
                : generate_unique_special_admin_id($conn);

            $upd = $conn->prepare("UPDATE users_a SET is_verified = 1, special_admin_id = ?, otp_code = NULL, otp_expires_at = NULL WHERE id = ?");
            $upd->bind_param("si", $special_id, $admin_row['id']);
            if ($upd->execute()) {
                unset($_SESSION['pending_admin_email']);
                $show_otp_step = false;
                $generated_special_id = $special_id;
                $message = "Email verified! Your Special Admin ID has been generated.";
            } else {
                $error = "Could not complete verification.";
                $show_otp_step = true;
            }
            $upd->close();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_otp_flow'])) {
    unset($_SESSION['pending_admin_email']);
    $show_otp_step = false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ALORA | Admin Register</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
<style>
    * { box-sizing: border-box; font-family: 'DM Sans', sans-serif; }
    body {
        margin: 0;
        min-height: 100vh;
        background: #f4f1ea;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        color: #16302b;
    }
    .card {
        width: 100%;
        max-width: 430px;
        background: #fffdf7;
        border: 1px solid rgba(11, 90, 67, 0.16);
        border-radius: 22px;
        padding: 30px 26px;
        box-shadow: 0 20px 50px rgba(11, 90, 67, 0.08);
    }
    .brand {
        font-family: 'Playfair Display', serif;
        font-size: 24px;
        font-weight: 600;
        color: #0b5a43;
        text-align: center;
    }
    .sub-badge {
        text-align: center;
        font-size: 11px;
        letter-spacing: 0.14em;
        color: #6b7280;
        margin-top: 2px;
        margin-bottom: 18px;
    }
    h2 {
        font-family: 'Playfair Display', serif;
        font-size: 22px;
        margin: 0 0 6px;
        text-align: center;
    }
    .hint {
        font-size: 13px;
        color: #5b6662;
        text-align: center;
        margin: 0 0 18px;
    }
    .msg-ok {
        background: #dcfce7;
        color: #166534;
        padding: 11px 14px;
        border-radius: 12px;
        font-size: 13px;
        margin-bottom: 14px;
    }
    .msg-err {
        background: #fee2e2;
        color: #991b1b;
        padding: 11px 14px;
        border-radius: 12px;
        font-size: 13px;
        margin-bottom: 14px;
    }
    .special-box {
        background: #ecfdf5;
        border: 1.5px solid #0b5a43;
        border-radius: 16px;
        padding: 16px;
        text-align: center;
        margin-bottom: 18px;
    }
    .special-box small {
        display: block;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        color: #0b5a43;
    }
    .special-box strong {
        display: block;
        font-size: 22px;
        color: #064e3b;
        margin: 6px 0;
        letter-spacing: 0.06em;
    }
    label {
        display: block;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        color: #374151;
        margin-bottom: 6px;
    }
    input {
        width: 100%;
        padding: 12px 14px;
        border-radius: 12px;
        border: 1px solid #d1d5db;
        font-size: 14px;
        margin-bottom: 14px;
        background: #ffffff;
    }
    .btn {
        width: 100%;
        padding: 12px 16px;
        border: none;
        border-radius: 12px;
        background: #0b5a43;
        color: #ffffff;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
    }
    .btn:hover { background: #084634; }
    .btn-secondary {
        width: 100%;
        padding: 10px 14px;
        border: 1px solid #d1d5db;
        border-radius: 12px;
        background: transparent;
        color: #374151;
        font-size: 13px;
        margin-top: 8px;
        cursor: pointer;
    }
    .footer-link {
        display: block;
        text-align: center;
        margin-top: 16px;
        font-size: 13px;
        color: #0b5a43;
        text-decoration: none;
        font-weight: 600;
    }
</style>
</head>
<body>
<div class="card">
    <div class="brand">ALORA</div>
    <div class="sub-badge">ADMIN REGISTRATION</div>

    <?php if (!empty($error)): ?>
        <div class="msg-err"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($message)): ?>
        <div class="msg-ok"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <?php if (!empty($generated_special_id)): ?>
        <div class="special-box">
            <small>YOUR SPECIAL ADMIN ID</small>
            <strong><?php echo htmlspecialchars($generated_special_id); ?></strong>
            <span style="font-size: 12px; color: #065f46;">Save this ID — you will use it to log in.</span>
        </div>
        <a href="admin_login.php" class="btn" style="display:block; text-align:center; text-decoration:none;">Proceed to Admin Login →</a>
    <?php elseif ($show_otp_step): ?>
        <h2>Verify Email OTP</h2>
        <p class="hint">Enter the 6-digit OTP sent to <strong><?php echo htmlspecialchars($_SESSION['pending_admin_email'] ?? ''); ?></strong></p>
        <form method="POST">
            <label for="otp_code">6-DIGIT OTP</label>
            <input type="text" id="otp_code" name="otp_code" maxlength="6" placeholder="Enter 6-digit OTP" required>
            <button type="submit" name="verify_otp" class="btn">Verify OTP & Generate Special ID →</button>
        </form>
        <form method="POST">
            <button type="submit" name="reset_otp_flow" class="btn-secondary">Change Email / Restart</button>
        </form>
    <?php else: ?>
        <h2>Create Admin Account</h2>
        <p class="hint">Enter your details to receive an email verification OTP.</p>
        <form method="POST">
            <label for="name">ADMIN NAME</label>
            <input type="text" id="name" name="name" placeholder="Enter admin name" required>

            <label for="email">ADMIN EMAIL</label>
            <input type="email" id="email" name="email" placeholder="Enter admin email" required>

            <label for="password">PASSWORD</label>
            <input type="password" id="password" name="password" placeholder="Create password (min 6 chars)" required>

            <button type="submit" name="send_otp" class="btn">Send Verification OTP →</button>
        </form>
    <?php endif; ?>

    <a href="admin_login.php" class="footer-link">← Back to Admin Login</a>
</div>
</body>
</html>