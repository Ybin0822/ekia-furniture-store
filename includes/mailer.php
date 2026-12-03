<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/phpmailer/PHPMailer.php';
require_once __DIR__ . '/phpmailer/SMTP.php';
require_once __DIR__ . '/phpmailer/Exception.php';

function sendResetEmail($toEmail, $resetLink)
{

    $mail = new PHPMailer(true);

    try {
        // Server
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'andrewnyk-wm23@student.tarc.edu.my';
        $mail->Password   = 'snxn eumd qcsm vzsy';
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // Recipients
        $mail->setFrom('andrewnyk-wm23@student.tarc.edu.my', 'EKIA Support');
        $mail->addAddress($toEmail);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Reset Your EKIA Password';

        $mail->Body = "
            <p>You requested to reset your password.</p>
            <p>Click the link below:</p>
            <p><a href='$resetLink'>$resetLink</a></p>
            <p>This link expires in 1 hour.</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log($mail->ErrorInfo);
        return false;
    }
}

function sendVerificationEmail($toEmail, $toName, $verifyLink)
{

    $mail = new PHPMailer(true);

    try {
        // Server
        $mail->isSMTP();
        $mail->SMTPDebug = 2;
        $mail->Debugoutput = 'error_log';

        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'andrewnyk-wm23@student.tarc.edu.my';
        $mail->Password   = 'snxn eumd qcsm vzsy';
        $mail->SMTPSecure = 'tls';
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        // Recipients
        $mail->setFrom('andrewnyk-wm23@student.tarc.edu.my', 'EKIA Support');
        $mail->addAddress($toEmail, $toName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'EKIA Email Verification';

        $mail->Body = "
            <p>Hi $toName,</p>
            <p>Thank you for registering! Please verify your email by clicking the link below:</p>
            <p><a href='$verifyLink'>$verifyLink</a></p>
            <p>This link expires in 1 hour.</p>
            <p>If you did not register, please ignore this email.</p>
        ";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log($mail->ErrorInfo);
        return false;
    }
}
