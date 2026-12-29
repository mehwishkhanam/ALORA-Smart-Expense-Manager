<?php

session_start();

require_once "../config/db.php";
require_once "../config/mail.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../register.html");
    exit;
}

$name = trim($_POST["name"] ?? "");
$email = strtolower(trim($_POST["email"] ?? ""));
$occupation = trim($_POST["occupation"] ?? "");
$phone = trim($_POST["phone"] ?? "");
$password = $_POST["password"] ?? "";
$confirmPassword = $_POST["confirm_password"] ?? "";

if (
    $name === "" ||
    $email === "" ||
    $occupation === "" ||
    $phone === "" ||
    $password === "" ||
    $confirmPassword === ""
) {
    exit("Please fill in all fields.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    exit("Please enter a valid email address.");
}

if ($password !== $confirmPassword) {
    exit("Passwords do not match.");
}

if (strlen($password) < 6) {
    exit("Password must be at least 6 characters.");
}

$check = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
$check->store_result();

if ($check->num_rows > 0) {
    $check->close();
    exit("An account with this email already exists.");
}

$check->close();

if (
    isset($_SESSION["otp_last_sent"]) &&
    isset($_SESSION["otp_last_email"]) &&
    $_SESSION["otp_last_email"] === $email &&
    time() - $_SESSION["otp_last_sent"] < 60
) {
    $remaining = 60 - (time() - $_SESSION["otp_last_sent"]);
    exit("Please wait " . $remaining . " seconds before requesting another OTP.");
}

$otp = (string) random_int(100000, 999999);
$otpHash = password_hash($otp, PASSWORD_DEFAULT);
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
$expiresAt = date("Y-m-d H:i:s", time() + 300);

$delete = $conn->prepare("DELETE FROM email_otps WHERE email = ?");
$delete->bind_param("s", $email);
$delete->execute();
$delete->close();

$stmt = $conn->prepare(
    "INSERT INTO email_otps
    (name, email, occupation, phone, password, otp_hash, expires_at, attempts)
    VALUES (?, ?, ?, ?, ?, ?, ?, 0)"
);

$stmt->bind_param(
    "sssssss",
    $name,
    $email,
    $occupation,
    $phone,
    $hashedPassword,
    $otpHash,
    $expiresAt
);

if (!$stmt->execute()) {
    $stmt->close();
    $conn->close();
    exit("Could not start verification. Please try again.");
}

$stmt->close();

if (!sendAloraOTP($email, $otp)) {
    $delete = $conn->prepare("DELETE FROM email_otps WHERE email = ?");
    $delete->bind_param("s", $email);
    $delete->execute();
    $delete->close();

    $conn->close();
    exit("OTP email could not be sent. Please check the ALORA mail configuration.");
}

$_SESSION["otp_email"] = $email;
$_SESSION["otp_last_sent"] = time();
$_SESSION["otp_last_email"] = $email;

$conn->close();

header("Location: ../verify-otp.php");
exit;