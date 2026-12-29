<?php
session_start();
include 'db.php';


if (file_exists('google-config.php')) {
    include 'google-config.php';
}


if (!isset($google_login_url)) {
    $google_login_url = "google-callback.php"; 
}

$error = "";
$email = "";
$password_val = "";
$remember_checked = "";


if (isset($_COOKIE['alora_email']) && isset($_COOKIE['alora_pass'])) {
    $email = $_COOKIE['alora_email'];
    $password_val = $_COOKIE['alora_pass'];
    $remember_checked = "checked";
}


if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']); 

    if (!empty($email) && !empty($password)) {
        
        $stmt = mysqli_prepare($conn, "SELECT id, name, password, status FROM users WHERE email = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            
            if ($row = mysqli_fetch_assoc($res)) {
                
                
                $status = isset($row['status']) ? $row['status'] : 'Active';
                
                if ($status === 'Inactive') {
                    $error = "Your account has been deactivated by the Admin.";
                    
                    
                    $notif_msg = "Deactivated user (" . $email . ") tried to log in.";
                    $stmt_notif = mysqli_prepare($conn, "INSERT INTO admin_notifications (user_email, message) VALUES (?, ?)");
                    if ($stmt_notif) {
                        mysqli_stmt_bind_param($stmt_notif, "ss", $email, $notif_msg);
                        mysqli_stmt_execute($stmt_notif);
                        mysqli_stmt_close($stmt_notif);
                    }

                } else {
                    // Agar Active hai tab password verify karein
                    if (password_verify($password, $row['password'])) {
                        
                        // --- REMEMBER ME LOGIC (COOKIES SET/CLEAR) ---
                        if ($remember) {
                            // 30 days ke liye cookies set karein
                            setcookie('alora_email', $email, time() + (86400 * 30), "/");
                            setcookie('alora_pass', $password, time() + (86400 * 30), "/");
                        } else {
                            // Agar unchecked hai toh cookies expire kar dein
                            setcookie('alora_email', "", time() - 3600, "/");
                            setcookie('alora_pass', "", time() - 3600, "/");
                        }
                        // ---------------------------------------------

                        $_SESSION['user_id'] = $row['id'];
                        $_SESSION['user_name'] = $row['name'];
                        $_SESSION['is_guest'] = false;
                        header("Location: dashboard.php");
                        exit();
                    } else {
                        $error = "email or password is incorrect.";
                    }
                }

            } else {
                $error = "this email is not been registred.";
            }
            mysqli_stmt_close($stmt);
        }
    } else {
        $error = "complete this field";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ALORA — Login</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="login.css">
</head>

<body>

    <div class="background-shape shape-one"></div>
    <div class="background-shape shape-two"></div>
    <div class="background-shape shape-three"></div>
    <div class="soft-glow glow-one"></div>
    <div class="soft-glow glow-two"></div>

    <header class="navbar">
        <a href="index.php" class="brand">ALORA</a>
        <a href="index.php" class="back-home"><span>←</span> Back home</a>
    </header>

    <main class="login-page">

        <section class="login-intro">
            <div class="eyebrow"><span>✦</span> WELCOME BACK</div>

            <h1>Your money,<br>your <em>space.</em></h1>

            <p>
                Step back into your calmer relationship with money.
                Your expenses, goals, and little wins are waiting for you.
            </p>

            <div class="mini-note">
                <span>♡</span> Small steps. Better habits. Happier money.
            </div>

            <div class="mini-finance-card">
                <div class="mini-card-top">
                    <div>
                        <span>TODAY'S LITTLE WIN</span>
                        <strong>₹2,840</strong>
                    </div>
                    <div class="mini-icon">✿</div>
                </div>

                <div class="mini-progress"><span></span></div>

                <div class="mini-bottom">
                    <small>MONTHLY SAVING GOAL</small>
                    <b>82% complete</b>
                </div>
            </div>
        </section>

        <section class="login-area">

            <div class="login-card">
                <div class="card-flower flower-one">✧</div>
                <div class="card-flower flower-two">♡</div>

                <div class="login-heading">
                    <div class="login-symbol">✿</div>
                    <span class="section-label">YOUR PERSONAL SPACE</span>
                    <h2>Welcome <i>back.</i></h2>
                    <p>Sign in to continue your money journey.</p>
                </div>

                <?php if (!empty($error)): ?>
                    <div style="background: rgba(220, 38, 38, 0.1); color: #be123c; padding: 12px 16px; border-radius: 12px; margin-bottom: 20px; font-size: 13px; text-align: center; border: 1px solid rgba(190, 18, 60, 0.2); font-weight: 500;">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form class="login-form" id="loginForm" method="POST" action="">

                    <div class="input-group">
                        <label for="email">EMAIL ADDRESS</label>

                        <div class="input-wrap">
                            <span class="input-icon">♡</span>
                            <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                    </div>

                    <div class="input-group">
                        <div class="label-row">
                            <label for="password">PASSWORD</label>
                            <a href="forgot_password.php" class="forgot">Forgot password?</a>
                        </div>

                        <div class="input-wrap">
                            <span class="input-icon">✦</span>
                            <input type="password" id="password" name="password" placeholder="Enter your password" value="<?php echo htmlspecialchars($password_val); ?>" required>

                            <button type="button" class="password-toggle" id="togglePassword" aria-label="Show password">◉</button>
                        </div>
                    </div>

                    <div class="remember-row">
                        <label class="remember">
                            <input type="checkbox" id="remember" name="remember" <?php echo $remember_checked; ?>>
                            <span class="custom-check"></span>
                            Remember me
                        </label>
                    </div>

                    <button type="submit" class="login-btn">
                        Sign in to Alora <span>→</span>
                    </button>

                    <div class="divider"><span>or</span></div>

                    <a href="<?php echo htmlspecialchars($google_login_url); ?>" class="google-btn" style="text-decoration:none; display:flex; justify-content:center; align-items:center;">
                       <span class="google-icon">G</span>
                        Continue with Google <span class="google-sparkle">✦</span>
                    </a>

                    <p class="register-text">
                        Don't have an account?
                        <a href="register.php">Create one</a>
                </p>
                <p>
                      <a href="admin_login.php" class="admin-link">
                            Admin Login
                        </a>
                    </p>

                </form>
            </div>

            <div class="security-note">
                <span>✦</span>
                Your financial space, kept simple and private.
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

    <script>
        const passwordInput = document.getElementById("password");
        const togglePassword = document.getElementById("togglePassword");

        togglePassword.addEventListener("click", () => {
            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                togglePassword.textContent = "◎";
                togglePassword.setAttribute("aria-label", "Hide password");
            } else {
                passwordInput.type = "password";
                togglePassword.textContent = "◉";
                togglePassword.setAttribute("aria-label", "Show password");
            }
        });
    </script>

</body>
</html>