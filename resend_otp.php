<?php

session_start();

require_once "../config/db.php";
require_once "../config/mail.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" || empty($_SESSION["otp_email"])) {
    header("Location: ../register.html");
    exit;
}

$email = $_SESSION["otp_email"];

if (
    isset($_SESSION["otp_last_sent"]) &&
    time() - $_SESSION["otp_last_sent"] < 60
) {
    $_SESSION["otp_message"] = "Please wait before requesting another OTP.";
    header("Location: ../verify-otp.php");
    exit;
}

$stmt = $conn->prepare(
    "SELECT expires_at, attempts FROM email_otps WHERE email = ?"
);
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();
$pending = $result->fetch_assoc();
$stmt->close();

if (!$pending) {
    $conn->close();
    unset($_SESSION["otp_email"]);
    header("Location: ../register.html");
    exit;
}

if ((int)$pending["attempts"] >= 5) {
    $conn->close();
    $_SESSION["otp_message"] = "Too many incorrect attempts. Please register again.";
    header("Location: ../verify-otp.php");
    exit;
}

$otp = (string) random_int(100000, 999999);
$otpHash = password_hash($otp, PASSWORD_DEFAULT);
$expiresAt = date("Y-m-d H:i:s", time() + 300);

$update = $conn->prepare(
    "UPDATE email_otps
     SET otp_hash = ?, expires_at = ?, attempts = 0
     WHERE email = ?"
);
$update->bind_param("sss", $otpHash, $expiresAt, $email);

if (!$update->execute()) {
    $update->close();
    $conn->close();
    $_SESSION["otp_message"] = "Could not generate a new OTP. Please try again.";
    header("Location: ../verify-otp.php");
    exit;
}
$update->close();

if (!sendAloraOTP($email, $otp)) {
    $conn->close();
    $_SESSION["otp_message"] = "Could not send the OTP. Please try again later.";
    header("Location: ../verify-otp.php");
    exit;
}

$_SESSION["otp_last_sent"] = time();
$_SESSION["otp_message"] = "A new OTP has been sent to your email.";

$conn->close();

header("Location: ../verify-otp.php");
exit;