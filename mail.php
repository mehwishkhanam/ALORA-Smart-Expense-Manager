<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . "/src/Exception.php";
require_once __DIR__ . "/src/PHPMailer.php";
require_once __DIR__ . "/src/SMTP.php";

function sendAloraOTP($recipientEmail, $otp) {
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = "smtp.gmail.com";
        $mail->SMTPAuth = true;

        $mail->Username = "alora.team2026@gmail.com";
        $mail->Password = "kpog gcan kzgn dtnd";

        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->setFrom($mail->Username, "ALORA Verification");
        $mail->addAddress($recipientEmail);

        $mail->isHTML(true);
        $mail->Subject = "Your ALORA Verification Code";

        $mail->Body = "
            <div style='font-family:Arial,sans-serif;padding:25px;background:#f5f7f1;color:#183d32;'>
                <h2 style='color:#245b48;'>Welcome to ALORA!</h2>
                <p>Use the verification code below to verify your email address.</p>
                <h1 style='letter-spacing:8px;color:#245b48;'>$otp</h1>
                <p>This code expires in 5 minutes.</p>
                <p>If you did not request this code, you can ignore this email.</p>
            </div>
        ";

        $mail->AltBody = "Your ALORA verification code is $otp. It expires in 5 minutes.";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("ALORA email error: " . $mail->ErrorInfo);
        return false;
    }
}