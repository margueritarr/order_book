<?php
    use PHPMailer\PHPMailer\PHPMailer;
    use PHPMailer\PHPMailer\Exception;

    require_once __DIR__ . '/PHPMailer/src/Exception.php';
    require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/src/SMTP.php';


    // send otp and save email for new and pending users
    function issueAndSendOtp($conn, $user_id, $email) {
        $otp     = (string)random_int(100000, 999999);
        $otpHash = password_hash($otp, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("UPDATE user 
                                SET email = ?, 
                                    otp_code = ?, 
                                    otp_expires = DATE_ADD(NOW(), INTERVAL 5 MINUTE) 
                                WHERE user_id = ?");
        $stmt->bind_param("ssi", $email, $otpHash, $user_id);
        $stmt->execute();

        // local dev log - read the OTP in includes/otp_dev.log for testing
        if (defined('APP_DEBUG') && APP_DEBUG) { 
            file_put_contents(__DIR__ . '/otp_dev.log', date('Y-m-d H:i:s') . " | {$email} | OTP: {$otp}\n", FILE_APPEND);
            }


        return sendOtpEmail($email, $otp);
    }

    // send otp for registed users
    function sendOtpEmail($toEmail, $otp) {
        $mail = new PHPMailer(true);
        
        try {
            $cfg = require ROOT_PATH . '/includes/config.php';
            $mail->isSMTP();
            $mail->Host       = $cfg['smtp_host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $cfg['smtp_user'];
            $mail->Password   = $cfg['smtp_pass'];
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom($cfg['mail_from'], 'Group Order Recording System');
            $mail->addAddress($toEmail);

            $mail->isHTML(true);
            $mail->Subject = 'Your Login OTP Code';
            $mail->Body    = "Your one-time password is: <h2>{$otp}</h2><p>This code expires in 5 minutes.</p>";

            // to bypass error
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer'       => false,
                    'verify_peer_name'  => false,
                    'allow_self_signed' => true
                ]
            ];

            $mail->send();
            return true;
        } catch (Exception $e) {
             file_put_contents(__DIR__ . '/otp_dev.log', "SMTP ERROR: " . $mail->ErrorInfo . "\n", FILE_APPEND);
            return false;
        }
    }

    function verifyUserOtp($conn, $user, $typedOtp) {
        if (empty($user['otp_code']) || empty($user['otp_expires'])) {
            return false;
        }

        $isNotExpired = strtotime($user['otp_expires']) > time();
        if ($isNotExpired && password_verify($typedOtp, $user['otp_code'])) {
            $clearStmt = $conn->prepare("UPDATE user SET otp_code = NULL, otp_expires = NULL WHERE user_id = ?");
            $clearStmt->bind_param("i", $user['user_id']);
            $clearStmt->execute();
            return true;
        }

        return false;
    }
?>