<?php
session_start();
include 'db.php';

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $message = "Password reset instructions have been sent to your email ✿";
    } else {
        $error = "This email address is not registered with ALORA ❌";
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALORA — Forgot Password</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="login.css">
</head>
<body>
    <main class="login-page" style="display:flex; justify-content:center; align-items:center; min-height:100vh;">
        <div class="login-card" style="width:100%; max-width:400px;">
            <div class="login-heading">
                <div class="login-symbol">✿</div>
                <h2>Reset <i>Password</i></h2>
                <p>Enter your email to receive password reset instructions.</p>
            </div>

            <?php if (!empty($message)): ?>
                <div style="background: #d1fae5; color: #065f46; padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 13px; text-align: center;"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div style="background: #fff1f2; color: #be123c; padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 13px; text-align: center;"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" class="login-form">
                <div class="input-group">
                    <label for="email">EMAIL ADDRESS</label>
                    <div class="input-wrap">
                        <span class="input-icon">♡</span>
                        <input type="email" id="email" name="email" placeholder="you@example.com" required>
                    </div>
                </div>

                <button type="submit" class="login-btn" style="width:100%; margin-top:15px;">
                    Send Reset Link <span>→</span>
                </button>

                <p class="register-text" style="text-align:center; margin-top:20px;">
                    Remember your password? <a href="login.php">Sign in</a>
                </p>
            </form>
        </div>
    </main>
</body>
</html>