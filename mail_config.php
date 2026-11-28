<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

function sendVerificationEmail($toEmail, $toName, $code) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ahmedtalha7074@gmail.com';
        $mail->Password   = 'wxif erqd kmof dsqj';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );

        $mail->setFrom('ahmedtalha7074@gmail.com', 'Sports Management System');
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = 'Verify Your Email - Sports Management';
        $link = "http://localhost/sports_project/verify.php?code=$code";
        $mail->Body    = "<h3>Hello $toName,</h3><p>Please click the link below to verify your account:</p><a href='$link'>Verify Account</a>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        echo "<div class='alert alert-danger'>Mailer Error: {$mail->ErrorInfo}</div>";
        return false;
    }
}
?>