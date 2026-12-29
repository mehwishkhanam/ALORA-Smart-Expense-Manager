<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "db.php"; 

$error = "";
$message = $_SESSION["otp_message"] ?? "";
unset($_SESSION["otp_message"]);

if (empty($_SESSION["otp_email"])) {
    header("Location: register.php"); 
    exit;
}

$email = $_SESSION["otp_email"];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $otp = trim($_POST["otp"] ?? "");

    if (!preg_match('/^\d{6}$/', $otp)) {
        $error = "Please enter a valid 6-digit OTP.";
    } else {
        $stmt = $conn->prepare(
            "SELECT name, email, occupation, phone, password, otp_hash, expires_at, attempts
             FROM email_otps WHERE email = ?"
        );
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $pending = $result->fetch_assoc();
        $stmt->close();

        if (!$pending) {
            $error = "Verification session expired. Please register again.";
        } elseif ((int)$pending["attempts"] >= 5) {
            $error = "Too many incorrect attempts. Please register again.";
        } elseif (strtotime($pending["expires_at"]) < time()) {
            $error = "Your OTP has expired. Please request a new one.";
        } elseif (!password_verify($otp, $pending["otp_hash"])) {
            $update = $conn->prepare(
                "UPDATE email_otps SET attempts = attempts + 1 WHERE email = ?"
            );
            $update->bind_param("s", $email);
            $update->execute();
            $update->close();
            $error = "Incorrect OTP. Please try again.";
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $check->close();
                $error = "An account with this email already exists.";
            } else {
                $check->close();

                $insert = $conn->prepare(
                    "INSERT INTO users (name, email, occupation, phone, password)
                     VALUES (?, ?, ?, ?, ?)"
                );
                $insert->bind_param(
                    "sssss",
                    $pending["name"],
                    $pending["email"],
                    $pending["occupation"],
                    $pending["phone"],
                    $pending["password"]
                );

                if ($insert->execute()) {
                    $insert->close();

                    $delete = $conn->prepare(
                        "DELETE FROM email_otps WHERE email = ?"
                    );
                    $delete->bind_param("s", $email);
                    $delete->execute();
                    $delete->close();

                    unset(
                        $_SESSION["otp_email"],
                        $_SESSION["otp_last_sent"],
                        $_SESSION["otp_last_email"]
                    );

                    $conn->close();
                    header("Location: login.php?registered=1");
                    exit;
                }

                $insert->close();
                $error = "Registration failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALORA — Verify Email</title>
    <link rel="stylesheet" href="register.css">
    <style>
        .otp-card {
            max-width: 480px;
            margin: 60px auto;
            padding: 35px;
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 12px 40px rgba(0,0,0,0.08);
        }
        .otp-card h1 { margin-bottom: 12px; }
        .otp-card p { line-height: 1.6; }
        .otp-card input {
            box-sizing: border-box;
            width: 100%;
            padding: 14px;
            margin: 16px 0;
            border: 1px solid #b9cbbd;
            border-radius: 10px;
            font-size: 20px;
            letter-spacing: 6px;
            text-align: center;
        }
        .otp-card button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 10px;
            background: #245b48;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }
        .otp-card .resend-btn {
            margin-top: 12px;
            background: transparent;
            color: #245b48;
            border: 1px solid #245b48;
        }
        .otp-error { color: #b42318; margin-bottom: 12px; }
        .otp-message { color: #245b48; margin-bottom: 12px; }
    </style>
</head>
<body>
    <header class="topbar">
        <a href="index.php" class="brand">ALORA</a>
        <a href="index.php" class="back-home">← Back home</a>
    </header>

    <main class="otp-card">
        <h1>Verify your <i>email.</i></h1>
        <p>We've sent a 6-digit verification code to:</p>
        <p><strong><?= htmlspecialchars($email, ENT_QUOTES, "UTF-8") ?></strong></p>
        <p>Your code expires in 5 minutes.</p>

        <?php if ($error !== ""): ?>
            <div class="otp-error"><?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?></div>
        <?php endif; ?>

        <?php if ($message !== ""): ?>
            <div class="otp-message"><?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?></div>
        <?php endif; ?>

        <form method="POST" action="verify-otp.php">
            <label for="otp">Enter your 6-digit OTP</label>
            <input
                type="text"
                id="otp"
                name="otp"
                inputmode="numeric"
                pattern="[0-9]{6}"
                maxlength="6"
                autocomplete="one-time-code"
                required
            >
            <button type="submit">Verify & Create Account</button>
        </form>

        <form method="POST" action="resend_otp.php">
            <button class="resend-btn" type="submit">Resend OTP</button>
        </form>
    </main>
</body>
</html>