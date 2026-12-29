<?php
session_start();
include 'db.php'; 

$message = "";
$error = "";

$email = $_SESSION['reset_email'] ?? $_GET['email'] ?? '';

if (empty($email)) {
    header("Location: forgot-password.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $error = "Passwords do not match!";
    } elseif (strlen($new_password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {
        
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashed_password, $email);

        if ($stmt->execute()) {
            unset($_SESSION['reset_email']);
            echo "<script>
                    alert('Password updated successfully! Please login with your new password. ✿');
                    window.location.href = 'login.php';
                  </script>";
            exit();
        } else {
            $error = "Failed to update password. Please try again.";
        }
        $stmt->close();
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALORA — Create New Password</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="login.css">
</head>
<body>

    <div class="background-shape shape-one"></div>
    <div class="background-shape shape-two"></div>
    <div class="soft-glow glow-one"></div>

    <header class="navbar">
        <a href="index.php" class="brand">ALORA</a>
        <a href="login.php" class="back-home"><span>←</span> Back to login</a>
    </header>

    <main class="login-page" style="display: flex; justify-content: center; align-items: center; min-height: calc(100vh - 120px);">

        <section class="login-area" style="width: 100%; max-width: 440px;">

            <div class="login-card">
                <div class="card-flower flower-one">✧</div>
                <div class="card-flower flower-two">♡</div>

                <div class="login-heading">
                    <div class="login-symbol">✿</div>
                    <span class="section-label">NEW BEGINNING</span>
                    <h2>Reset <i>Password</i></h2>
                    <p>Enter your new password for <strong><?php echo htmlspecialchars($email); ?></strong></p>
                </div>

                <?php if (!empty($error)): ?>
                    <div style="background: rgba(220, 38, 38, 0.1); color: #be123c; padding: 12px 16px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; text-align: center; border: 1px solid rgba(190, 18, 60, 0.2); font-weight: 500;">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form class="login-form" method="POST" action="">

                    <div class="input-group">
                        <label for="new_password">NEW PASSWORD</label>
                        <div class="input-wrap">
                            <span class="input-icon">✦</span>
                            <input type="password" id="new_password" name="new_password" placeholder="At least 6 characters" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <label for="confirm_password">CONFIRM NEW PASSWORD</label>
                        <div class="input-wrap">
                            <span class="input-icon">✦</span>
                            <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter new password" required>
                        </div>
                    </div>

                    <button type="submit" class="login-btn" style="margin-top: 10px;">
                        Update Password <span>→</span>
                    </button>

                    <p class="register-text" style="margin-top: 20px;">
                        Remembered your password?
                        <a href="login.php">Sign in</a>
                    </p>

                </form>
            </div>

            <div class="security-note">
                <span>✦</span>
                Your security is always protected with ALORA.
            </div>

        </section>
    </main>

    <footer>
        <div class="footer-brand">
            <span>✿</span> ALORA
        </div>
        <p>A calmer relationship with money.</p>
        <span>© 2026 ALORA</span>
    </footer>

</body>
</html>