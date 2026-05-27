<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Correct the path based on your directory structure
require __DIR__ . '/PHPMailer-master/src/Exception.php';
require __DIR__ . '/PHPMailer-master/src/PHPMailer.php';
require __DIR__ . '/PHPMailer-master/src/SMTP.php';

function sendMail($toEmail, $subject, $body) {
    $mail = new PHPMailer(true);

    try {
        // SMTP Server settings
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';  
        $mail->SMTPAuth = true;
        
        // Your new updated Gmail credentials
        $mail->Username = 'siwanishahi62@gmail.com'; 
        $mail->Password = 'llhjityenngofreh'; // Your new 16-character App Password
        
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;
        
        // Sender & recipient settings
        $mail->setFrom('siwanishahi62@gmail.com', 'Kimchikart');
        $mail->addAddress($toEmail);

        // Email content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $body;

        // Send the email
        $mail->send();
        return true;
    } catch (Exception $e) {
        // Log error message for debugging
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>