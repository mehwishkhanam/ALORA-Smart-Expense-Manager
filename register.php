<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once "db.php";
require_once "mail.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $name       = trim($_POST["name"] ?? '');
    $email      = trim($_POST["email"] ?? '');
    $occupation = trim($_POST["occupation"] ?? '');
    $phone      = trim($_POST["phone"] ?? '');
    $password   = $_POST["password"] ?? '';
    $confirm_password = $_POST["confirmPassword"] ?? '';

    if (empty($name) || empty($email) || empty($occupation) || empty($phone) || empty($password)) {
        $error = "Please fill in all fields!";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address!";
    } else {
        $domain = strtolower(substr(strrchr($email, "@"), 1));
        
        $allowed_domains = ['gmail.com', 'yahoo.com', 'outlook.com', 'hotmail.com', 'icloud.com'];

        if (!in_array($domain, $allowed_domains)) {
            $error = "This email provider is not supported or the email does not exist!";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match!";
        } elseif (strlen($password) < 6) {
            $error = "Please use at least 6 characters for your password.";
        } else {
            $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $error = "This email is already registered!";
                $check->close();
            } else {
                $check->close();

                $otp = rand(100000, 999999);
                $otp_hash = password_hash($otp, PASSWORD_DEFAULT);
                $expires_at = date("Y-m-d H:i:s", time() + 300);
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $del = $conn->prepare("DELETE FROM email_otps WHERE email = ?");
                $del->bind_param("s", $email);
                $del->execute();
                $del->close();

                $stmt = $conn->prepare(
                    "INSERT INTO email_otps (name, email, occupation, phone, password, otp_hash, expires_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?)"
                );
                $stmt->bind_param("sssssss", $name, $email, $occupation, $phone, $hashed_password, $otp_hash, $expires_at);

                if ($stmt->execute()) {
                    $stmt->close();
                    
                    if (sendAloraOTP($email, $otp)) {
                        $_SESSION["otp_email"] = $email;
                        header("Location: verify-otp.php");
                        exit();
                    } else {
                        $error = "This email address does not exist or could not receive messages. Please enter a working email!";
                    }
                } else {
                    $error = "Database error: Could not save data.";
                    $stmt->close();
                }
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
    <title>ALORA — Create Account</title>

    <link rel="stylesheet" href="register.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600&display=swap" rel="stylesheet">
    <style>
        .error-msg { background: #ffe3e3; color: #c92a2a; padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 13px; text-align: center; }
    </style>
</head>

<body>

    <div class="background-shape shape-one"></div>
    <div class="background-shape shape-two"></div>
    <div class="background-shape shape-three"></div>

    <div class="floating floating-one">✦</div>
    <div class="floating floating-two">♡</div>
    <div class="floating floating-three">✿</div>
    <div class="floating floating-four">✧</div>

    <header class="topbar">
        <a href="index.php" class="brand">ALORA</a>
        <a href="index.php" class="back-home">← Back home</a>
    </header>

    <main class="register-page">

        <section class="welcome-side">
            <div class="eyebrow">
                <span>✦</span>
                A LITTLE SPACE FOR YOU
            </div>

            <h1>
                Start your
                <span>money</span>
                <br>
                journey with
                <em>ALORA.</em>
            </h1>

            <p>
                Create your account and make your
                relationship with money feel calmer,
                clearer, and a little more beautiful.
            </p>

            <div class="mini-cards">
                <div class="mini-card mini-one">
                    <div class="mini-icon">♡</div>
                    <div>
                        <span>YOUR SAVINGS</span>
                        <strong>₹2,840</strong>
                    </div>
                    <small>↗</small>
                </div>

                <div class="mini-card mini-two">
                    <div class="mini-icon">✿</div>
                    <div>
                        <span>MONTHLY MOOD</span>
                        <strong>Calm</strong>
                    </div>
                    <small>✦</small>
                </div>
            </div>

            <div class="little-note">
                <span>♡</span>
                Small steps. Better habits. Happier money.
            </div>
        </section>

        <section class="register-card">

            <div class="card-top">
                <div>
                    <span class="card-label">WELCOME TO ALORA</span>
                    <h2>
                        Create
                        <i>your account.</i>
                    </h2>
                </div>
                <div class="card-flower">✿</div>
            </div>

            <div class="progress-area">
                <div class="progress-line">
                    <span></span>
                </div>
                <small>Let's make money feel easier.</small>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-msg"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <form method="POST" action="">

                <div class="input-group">
                    <label for="name">YOUR NAME</label>
                    <div class="input-wrap">
                        <span class="input-icon">♡</span>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            placeholder="What should we call you?"
                            value="<?php echo htmlspecialchars($name ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <div class="input-group">
                    <label for="email">EMAIL ADDRESS</label>
                    <div class="input-wrap">
                        <span class="input-icon">✉</span>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="you@example.com"
                            value="<?php echo htmlspecialchars($email ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <div class="input-group">
                    <label for="occupation">OCCUPATION</label>
                    <div class="input-wrap">
                        <span class="input-icon">✦</span>
                        <input
                            type="text"
                            id="occupation"
                            name="occupation"
                            placeholder="What do you do?"
                            value="<?php echo htmlspecialchars($occupation ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <div class="input-group">
                    <label for="phone">PHONE NUMBER</label>
                    <div class="input-wrap">
                        <span class="input-icon">☎</span>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            placeholder="Enter your phone number"
                            value="<?php echo htmlspecialchars($phone ?? ''); ?>"
                            required
                        >
                    </div>
                </div>

                <div class="input-group">
                    <label for="password">PASSWORD</label>
                    <div class="input-wrap">
                        <span class="input-icon">✦</span>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Create a password"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            id="passwordToggle"
                        >
                            Show
                        </button>
                    </div>
                </div>

                <div class="input-group">
                    <label for="confirmPassword">CONFIRM PASSWORD</label>
                    <div class="input-wrap">
                        <span class="input-icon">✦</span>
                        <input
                            type="password"
                            id="confirmPassword"
                            name="confirmPassword"
                            placeholder="Enter it once more"
                            required
                        >
                        <button
                            type="button"
                            class="password-toggle"
                            id="confirmToggle"
                        >
                            Show
                        </button>
                    </div>
                </div>

                <label class="terms">
                    <input type="checkbox" id="terms" required>
                    <span class="custom-check">✓</span>
                    <span>
                        I agree to the <a href="#">terms</a> and <a href="#">privacy policy</a>.
                    </span>
                </label>

                <button
                    type="submit"
                    class="create-btn"
                >
                    <span>Create my account</span>
                    <b>→</b>
                </button>

            </form>

            <div class="divider">
                <span></span>
                <small>OR</small>
                <span></span>
            </div>

            <div class="login-prompt">
                <span>Already have an account?</span>
                <a href="login.php">
                    Log in
                    <span>→</span>
                </a>
            </div>

            <div class="security">
                <span>✦</span>
                Your little money space is safe with us.
            </div>

        </section>

    </main>

    <footer>
        <span class="footer-brand">✿ ALORA</span>
        <span>A calmer relationship with money.</span>
        <span>© 2026 ALORA</span>
    </footer>

    <script>
        const password = document.getElementById("password");
        const confirmPassword = document.getElementById("confirmPassword");

        const passwordToggle = document.getElementById("passwordToggle");
        const confirmToggle = document.getElementById("confirmToggle");

        passwordToggle.addEventListener("click", () => {
            if (password.type === "password") {
                password.type = "text";
                passwordToggle.textContent = "Hide";
            } else {
                password.type = "password";
                passwordToggle.textContent = "Show";
            }
        });

        confirmToggle.addEventListener("click", () => {
            if (confirmPassword.type === "password") {
                confirmPassword.type = "text";
                confirmToggle.textContent = "Hide";
            } else {
                confirmPassword.type = "password";
                confirmToggle.textContent = "Show";
            }
        });
    </script>

</body>
</html>