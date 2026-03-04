<?php
session_start();
require_once 'components/includes/PDOconn.php'; // Ensure this file sets up the $pdo variable correctly

// Add PHPMailer requirement
require_once "Mail/phpmailer/PHPMailerAutoload.php"; // Make sure this path is correct

// Optional: Enable error reporting for debugging (remove for production)
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

$step = 1; // Default step
$display_notifications = []; // Array to hold notification messages

// Function to add notifications (prevents echoing multiple times)
function addNotification($message, $type) {
    global $display_notifications;
    $display_notifications[] = ['message' => $message, 'type' => $type];
}

// --- Step Logic ---

if (isset($_POST['request_otp'])) {
    // Process OTP request
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        addNotification("Invalid email format provided.", "error");
        $step = 1;
    } else {
        try {
            // Check if email exists
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                // Generate OTP and token
                $otp = rand(100000, 999999);
                $token = bin2hex(random_bytes(30)); // Store token if needed for URL-based reset later

                // Save OTP and relevant info to session
                $_SESSION['otp'] = $otp;
                $_SESSION['email_for_reset'] = $email; // Use a specific session variable
                $_SESSION['otp_token'] = $token; // Store token if needed
                $_SESSION['otp_time'] = time();

                // --- Send Email ---
                $mail = new PHPMailer;
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->Port = 587;
                $mail->SMTPAuth = true;
                $mail->SMTPSecure = 'tls';

                // IMPORTANT: Replace with your credentials (use environment variables in production)
                $mail->Username = 'kytan03@gmail.com';
                $mail->Password = 'vbii tpjp ssza ygca'; // Use Google App Password

                $mail->setFrom('kytan03@gmail.com', 'AgriMarket Support');
                $mail->addAddress($email);

                $mail->isHTML(true);
                $mail->Subject = "AgriMarket - Password Reset Verification Code";
                 $mail->Body = "
                        <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 5px; overflow: hidden;'>
                            <div style='background-color: #4CAF50; padding: 20px; text-align: center; color: white;'>
                                <h2>AgriMarket Password Reset</h2>
                            </div>
                            <div style='padding: 30px 20px;'>
                                <p>Hello,</p>
                                <p>We received a request to reset your password for your AgriMarket account associated with this email address.</p>
                                <p>Your verification code is:</p>
                                <div style='background-color: #f0f0f0; padding: 15px; text-align: center; font-size: 28px; letter-spacing: 5px; margin: 25px 0; border-radius: 4px;'>
                                    <strong>$otp</strong>
                                </div>
                                <p style='color: #777; font-size: 0.9em;'>This code will expire in 5 minutes.</p>
                                <p>If you did not request this password reset, please ignore this email or contact support if you have concerns.</p>
                                <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                                <p style='font-size: 0.9em; color: #555;'>Thank you,<br>The AgriMarket Team</p>
                            </div>
                             <div style='background-color: #f8f8f8; padding: 15px; text-align: center; font-size: 0.8em; color: #aaa;'>
                                AgriMarket © " . date("Y") . "
                            </div>
                        </div>";


                if (!$mail->send()) {
                    addNotification("Error sending verification email: " . $mail->ErrorInfo, "error");
                    // Consider logging $mail->ErrorInfo for server-side debugging
                    $step = 1;
                } else {
                    addNotification("Verification code sent to " . htmlspecialchars($email), "success");
                    $step = 2;
                }
            } else {
                addNotification("Email address not found in our records.", "error");
                $step = 1;
            }
        } catch (PDOException $e) {
            addNotification("Database error. Please try again later.", "error");
            // Log $e->getMessage() for server-side debugging
            $step = 1;
        } catch (Exception $e) {
            addNotification("An error occurred: " . $e->getMessage(), "error");
            // Log $e->getMessage()
            $step = 1;
        }
    }

} elseif (isset($_POST['verify_otp'])) {
    // Process OTP verification
    $entered_otp = filter_input(INPUT_POST, 'otp1', FILTER_SANITIZE_NUMBER_INT) .
                   filter_input(INPUT_POST, 'otp2', FILTER_SANITIZE_NUMBER_INT) .
                   filter_input(INPUT_POST, 'otp3', FILTER_SANITIZE_NUMBER_INT) .
                   filter_input(INPUT_POST, 'otp4', FILTER_SANITIZE_NUMBER_INT) .
                   filter_input(INPUT_POST, 'otp5', FILTER_SANITIZE_NUMBER_INT) .
                   filter_input(INPUT_POST, 'otp6', FILTER_SANITIZE_NUMBER_INT);

    if (isset($_SESSION['otp'], $_SESSION['otp_time']) && $_SESSION['otp'] == $entered_otp) {
        if (time() - $_SESSION['otp_time'] <= 300) { // 300 seconds = 5 minutes
            addNotification("OTP verified successfully. Please set your new password.", "success");
            $step = 3;
            // OTP is verified, clear it so it can't be reused
            unset($_SESSION['otp']);
            // Keep email_for_reset and otp_time (maybe for audit) or clear otp_time too
        } else {
            addNotification("Verification code has expired. Please request a new one.", "error");
            unset($_SESSION['otp'], $_SESSION['otp_time'], $_SESSION['otp_token']); // Clear expired data
            $step = 1; // Go back to start
        }
    } else {
        addNotification("Invalid verification code entered. Please try again.", "error");
        $step = 2; // Stay on OTP step
    }

} elseif (isset($_POST['reset_password'])) {
    // Process password reset
    $password = $_POST['new_password'] ?? ''; // Use null coalescing operator
    $confirm_password = $_POST['confirm_password'] ?? '';
    $email = $_SESSION['email_for_reset'] ?? null;

    // --- SERVER-SIDE VALIDATION ---
    $errors = [];
    if (empty($email)) {
        $errors[] = "Your session has expired or is invalid. Please start the password reset process again.";
        $step = 1; // Force back to step 1
        unset($_SESSION['otp'], $_SESSION['otp_time'], $_SESSION['otp_token'], $_SESSION['email_for_reset']); // Clear all session data
    } else {
        // 1. Check if passwords match
        if ($password !== $confirm_password) {
            $errors[] = "The passwords you entered do not match.";
        }

        // 2. Check password strength requirements
        if (strlen($password) < 8) {
            $errors[] = "Password must be at least 8 characters long.";
        }
        if (!preg_match('/[a-z]/', $password)) {
            $errors[] = "Password must contain at least one lowercase letter (a-z).";
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $errors[] = "Password must contain at least one uppercase letter (A-Z).";
        }
        if (!preg_match('/[0-9]/', $password)) {
            $errors[] = "Password must contain at least one number (0-9).";
        }
        if (!preg_match('/[!@#$%^&*()_+\-=\[\]{};\':"\\|,.<>\/?~]/', $password)) {
           $errors[] = "Password must contain at least one special character (e.g., !@#$%^&*).";
        }
    }
    // --- END SERVER-SIDE VALIDATION ---

    if (!empty($errors)) {
        // If there are errors, show them and stay on step 3
        $errorMessage = "Please correct the following issues:<ul>";
        foreach ($errors as $error) {
            $errorMessage .= "<li>" . htmlspecialchars($error) . "</li>";
        }
        $errorMessage .= "</ul>";
        addNotification($errorMessage, "error");
        $step = 3; // Stay on reset step

    } else {
        // --- If validation passes, proceed with update ---
        try {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Update password in database
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email = ?");
            $result = $stmt->execute([$hash, $email]);

            if ($result) {
                $step = 4; // Move to success step

                // --- Send Confirmation Email ---
                $mail = new PHPMailer;
                // ... (configure PHPMailer as before) ...
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->Port = 587;
                $mail->SMTPAuth = true;
                $mail->SMTPSecure = 'tls';
                $mail->Username = 'kytan03@gmail.com';
                $mail->Password = 'vbii tpjp ssza ygca'; // Use Google App Password
                $mail->setFrom('kytan03@gmail.com', 'AgriMarket Support');
                $mail->addAddress($email); // Use the email variable
                $mail->isHTML(true);
                $mail->Subject = "AgriMarket - Password Reset Successful";
                $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 5px; overflow: hidden;'>
                    <div style='background-color: #28a745; padding: 20px; text-align: center; color: white;'>
                        <h2>Password Reset Successful</h2>
                    </div>
                    <div style='padding: 30px 20px;'>
                        <p>Hello,</p>
                        <p>Your password for your AgriMarket account associated with <strong>" . htmlspecialchars($email) . "</strong> has been successfully reset.</p>
                        <p>If you did not authorize this change, please contact our support team immediately to secure your account.</p>
                        <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                         <p style='font-size: 0.9em; color: #555;'>Thank you for using AgriMarket,<br>The AgriMarket Team</p>
                    </div>
                    <div style='background-color: #f8f8f8; padding: 15px; text-align: center; font-size: 0.8em; color: #aaa;'>
                        AgriMarket © " . date("Y") . "
                    </div>
                </div>";

                $mail->send(); // Send confirmation (don't halt execution if this fails)

                // Clear session variables used for reset
                unset($_SESSION['otp'], $_SESSION['otp_time'], $_SESSION['otp_token'], $_SESSION['email_for_reset']);

            } else {
                addNotification("Error updating password in the database. Please try again.", "error");
                $step = 3;
            }
        } catch (PDOException $e) {
            addNotification("Database error during password update. Please try again later.", "error");
            // Log $e->getMessage()
            $step = 3;
        } catch (Exception $e) {
            addNotification("An unexpected error occurred: " . $e->getMessage(), "error");
            // Log $e->getMessage()
            $step = 3;
        }
    }

} elseif (isset($_POST['resend_otp'])) {
    // Resend OTP
    $email = $_SESSION['email_for_reset'] ?? null;

    if ($email) {
         // Generate NEW OTP
        $otp = rand(100000, 999999);
        $_SESSION['otp'] = $otp;
        $_SESSION['otp_time'] = time(); // Reset timer

        // --- Resend Email ---
        try {
            $mail = new PHPMailer;
            // ... (configure PHPMailer as before) ...
             $mail->isSMTP();
             $mail->Host = 'smtp.gmail.com';
             $mail->Port = 587;
             $mail->SMTPAuth = true;
             $mail->SMTPSecure = 'tls';
             $mail->Username = 'kytan03@gmail.com';
             $mail->Password = 'vbii tpjp ssza ygca'; // Use Google App Password
             $mail->setFrom('kytan03@gmail.com', 'AgriMarket Support');
             $mail->addAddress($email);
             $mail->isHTML(true);
             $mail->Subject = "AgriMarket - New Password Reset Code";
             $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #ddd; border-radius: 5px; overflow: hidden;'>
                    <div style='background-color: #4CAF50; padding: 20px; text-align: center; color: white;'>
                        <h2>New Verification Code</h2>
                    </div>
                     <div style='padding: 30px 20px;'>
                        <p>Hello,</p>
                        <p>You requested a new verification code. Your new code is:</p>
                        <div style='background-color: #f0f0f0; padding: 15px; text-align: center; font-size: 28px; letter-spacing: 5px; margin: 25px 0; border-radius: 4px;'>
                            <strong>$otp</strong>
                        </div>
                        <p style='color: #777; font-size: 0.9em;'>This code will expire in 5 minutes.</p>
                        <hr style='border: none; border-top: 1px solid #eee; margin: 20px 0;'>
                        <p style='font-size: 0.9em; color: #555;'>Thank you,<br>The AgriMarket Team</p>
                    </div>
                    <div style='background-color: #f8f8f8; padding: 15px; text-align: center; font-size: 0.8em; color: #aaa;'>
                        AgriMarket © " . date("Y") . "
                    </div>
                </div>";

            if (!$mail->send()) {
                addNotification("Error resending verification email: " . $mail->ErrorInfo, "error");
                $step = 2; // Stay on step 2
            } else {
                addNotification("A new verification code has been sent to " . htmlspecialchars($email), "success");
                $step = 2; // Stay on step 2
            }
        } catch (Exception $e) {
             addNotification("An error occurred while resending: " . $e->getMessage(), "error");
             // Log $e->getMessage()
             $step = 2;
        }
    } else {
        addNotification("Session expired or email not found. Please start over.", "error");
        $step = 1; // Send back to start if email is lost
    }
}

// Determine active step based on session if no POST action modified it
if (!isset($_POST['request_otp']) && !isset($_POST['verify_otp']) && !isset($_POST['reset_password']) && !isset($_POST['resend_otp'])) {
    if (isset($_SESSION['email_for_reset']) && !isset($_SESSION['otp']) && $step != 4) {
         // If email is set, but OTP was verified (unset) and not success yet -> step 3
         $step = 3;
    } elseif (isset($_SESSION['email_for_reset']) && isset($_SESSION['otp'])) {
         // If email and OTP are set -> step 2
         $step = 2;
    } else {
        // Otherwise default to step 1
        $step = 1;
    }
}


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgriMarket - Forgot Password</title>
    <link rel="stylesheet" href="styles.css"> <!-- Make sure this path is correct -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Basic Reset & Variables (should be in styles.css ideally) */
        :root {
            --primary: #4CAF50;
            --primary-light: #C8E6C9;
            --primary-dark: #388E3C;
            --secondary: #FFC107;
            --text-dark: #333;
            --text-light: #666;
            --bg-light: #f8f9fa;
            --border-color: #dee2e6;
            --radius: 4px;
            --spacing-md: 1rem;
            --spacing-lg: 1.5rem;
            --success: #28a745;
            --error: #dc3545;
            --warning: #ffc107;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: sans-serif; color: var(--text-dark); background-color: #f4f4f4; line-height: 1.6; }
        .container { max-width: 1100px; margin: auto; overflow: hidden; padding: 0 var(--spacing-md); }
        .card { background: #fff; border-radius: var(--radius); box-shadow: 0 2px 5px rgba(0,0,0,0.1); padding: var(--spacing-lg); margin-bottom: var(--spacing-lg); }
        .form-group { margin-bottom: var(--spacing-md); }
        .form-label { display: block; margin-bottom: 5px; font-weight: bold; color: var(--text-light); }
        .form-control { display: block; width: 100%; padding: 10px; border: 1px solid var(--border-color); border-radius: var(--radius); font-size: 1rem; }
        .form-control:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.2); }
        .btn { display: inline-block; padding: 10px 20px; border: none; border-radius: var(--radius); cursor: pointer; font-size: 1rem; text-align: center; text-decoration: none; transition: background-color 0.3s ease; }
        .btn-primary { background-color: var(--primary); color: white; }
        .btn-primary:hover { background-color: var(--primary-dark); }
        .btn-full { display: block; width: 100%; }
        .btn-reset { background: none; border: none; color: var(--primary); cursor: pointer; text-decoration: underline; padding: 5px; }
        .btn-reset:hover { color: var(--primary-dark); }
        .text-center { text-align: center; }
        .mt-md { margin-top: var(--spacing-md); }
        .mt-lg { margin-top: var(--spacing-lg); }
        .mb-lg { margin-bottom: var(--spacing-lg); }

        /* Notifications */
        .notification {
            padding: 15px 20px;
            margin-bottom: 20px;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            position: relative;
            opacity: 1;
            transition: opacity 0.5s ease-out;
        }
        .notification.fade-out { opacity: 0; }
        .notification i { font-size: 1.5rem; margin-right: 15px; }
        .notification-content { flex-grow: 1; }
        .notification-content p, .notification-content ul { margin: 0; padding: 0; }
        .notification-content ul { list-style-position: inside; margin-top: 5px;}
        .notification.success { background-color: var(--primary-light); border-left: 5px solid var(--primary); color: var(--primary-dark); }
        .notification.error { background-color: #f8d7da; border-left: 5px solid var(--error); color: #721c24; }
        .notification.error ul { margin-left: 0; padding-left: 1.2em; list-style-type: disc;} /* Indent error list */
        .notification.warning { background-color: #fff3cd; border-left: 5px solid var(--warning); color: #856404; }
        .notification.info { background-color: #d1ecf1; border-left: 5px solid #0c5460; color: #0c5460; }
        .notification-close {
            background: none; border: none; font-size: 1.5rem; color: inherit;
            cursor: pointer; opacity: 0.7; position: absolute; top: 10px; right: 10px;
        }
        .notification-close:hover { opacity: 1; }

        /* Sticky footer setup */
        html, body { height: 100%; margin: 0; }
        body { display: flex; flex-direction: column; min-height: 100vh; }
        main { flex: 1 0 auto; padding-bottom: 60px; /* Ensure content doesn't hide behind footer */}
        .footer-bottom { flex-shrink: 0; background-color: var(--bg-light); padding: var(--spacing-md) 0; text-align: center; border-top: 1px solid var(--border-color); margin-top: auto; /* Pushes footer down */}

        /* Auth Container */
        .auth-container { max-width: 500px; margin: 32px auto; }
        .auth-title { text-align: center; margin-bottom: var(--spacing-lg); color: var(--primary-dark); }

        /* Header */
        .header { background-color: #fff; padding: var(--spacing-md) 0; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .header .container { display: flex; justify-content: center; align-items: center; }
        .logo { display: flex; align-items: center; text-decoration: none; }
        .logo-img { height: 40px; margin-right: 10px; }
        .logo-text { font-size: 1.8rem; font-weight: bold; color: var(--primary); }

        /* Steps Indicator */
        .steps-indicator { display: flex; justify-content: space-between; margin-bottom: 25px; position: relative; }
        .steps-indicator::before { /* Progress line */
            content: ''; position: absolute; top: 15px; left: 15px; right: 15px;
            height: 2px; background-color: var(--border-color); z-index: 1;
        }
        .step {
            width: 32px; height: 32px; border-radius: 50%;
            background-color: var(--bg-light); border: 2px solid var(--border-color);
            display: flex; align-items: center; justify-content: center;
            font-weight: bold; position: relative; z-index: 2; color: var(--text-light);
            transition: all 0.3s ease;
        }
        .step.active { border-color: var(--primary); background-color: var(--primary); color: white; }
        .step.completed { border-color: var(--primary); background-color: var(--primary-light); color: var(--primary-dark); }
        .step.completed::after { /* Optional: Checkmark for completed */
            content: '\f00c'; font-family: 'Font Awesome 6 Free'; font-weight: 900;
            position: absolute; font-size: 12px; color: var(--primary-dark);
        }

        /* Form Steps */
        .form-step { display: none; }
        .form-step.active { display: block; animation: fadeIn 0.5s ease; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }

        /* OTP Inputs */
        .otp-inputs { display: flex; justify-content: center; gap: 10px; margin: 25px 0; }
        .otp-input {
            width: 45px; height: 50px; text-align: center; font-size: 1.5rem;
            border: 1px solid var(--border-color); border-radius: var(--radius);
            -moz-appearance: textfield; /* Firefox */
            appearance: textfield; /* Standard property */
        }
         .otp-input::-webkit-outer-spin-button, /* Chrome, Safari, Edge, Opera */
         .otp-input::-webkit-inner-spin-button {
             -webkit-appearance: none; margin: 0;
         }
        .otp-input:focus { border-color: var(--primary); outline: none; box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.2); }

        .timer { text-align: center; margin: 15px 0; color: var(--text-light); font-size: 0.9em; }
        #countdown { font-weight: bold; color: var(--primary-dark); }

        /* Password Reset Specific */
        .password-container { position: relative; }
        .password-container i {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            cursor: pointer; color: var(--text-light); font-size: 1.1rem;
        }
        .password-strength-meter { height: 6px; background-color: #e9ecef; border-radius: 3px; overflow: hidden; margin-top: 8px; }
        .strength-meter-fill { height: 100%; width: 0; background-color: var(--error); transition: width 0.4s ease, background-color 0.4s ease; }
        #password-strength-text { font-size: 0.85em; color: var(--text-light); display: block; margin-top: 5px; }
        #password-match-message { font-size: 0.85em; display: block; margin-top: 5px; height: 1.2em; /* Prevent layout shift */ }

        /* Password Requirements List */
        .password-requirements {
            margin-top: 10px; padding: 10px; background-color: #f8f9fa;
            border: 1px solid #eee; border-radius: var(--radius);
         }
        .password-requirements small { font-weight: bold; display: block; margin-bottom: 5px; color: var(--text-dark); }
        .password-requirements ul { list-style: none; padding-left: 0; font-size: 0.85em; }
        .password-requirements li { margin-bottom: 4px; transition: color 0.3s ease; }
        .password-requirements li i { margin-right: 8px; width: 16px; text-align: center; transition: color 0.3s ease; }
        .text-danger { color: #a94442; } /* Bootstrap 3 style error color */
        .text-success { color: #3c763d; } /* Bootstrap 3 style success color */
        .password-requirements li.valid { color: var(--success); }
        .password-requirements li.valid i { color: var(--success); }
        .password-requirements li.invalid { color: var(--error); }
        .password-requirements li.invalid i { color: var(--error); }

        /* Success Step */
        .reset-completed { text-align: center; padding: 30px 20px; }
        .reset-completed i.fa-check-circle { font-size: 60px; color: var(--success); margin-bottom: 20px; }
        .success-message { color: var(--text-dark); font-size: 1.4rem; font-weight: bold; margin-bottom: 15px; }
        .reset-completed p { margin-bottom: 25px; color: var(--text-light); }

        /* Back to Login Link */
        .back-to-login { margin-top: var(--spacing-lg); text-align: center; }
        .back-to-login a { color: var(--primary); text-decoration: none; }
        .back-to-login a:hover { text-decoration: underline; }

    </style>
</head>
<body>
    <!-- Header with logo only -->
    <header class="header">
        <div class="container">
             <a href="index.php" class="logo"> <!-- Link to homepage or relevant page -->
                <img src="https://i.postimg.cc/NFdKPWCM/Turttle.png" alt="AgriMarket Logo" class="logo-img">
                <span class="logo-text">AgriMarket</span>
            </a>
        </div>
    </header>

    <main>
        <!-- Forgot Password Container -->
        <div class="auth-container card">
            <h2 class="auth-title">Reset Your Password</h2>

            <?php
            // Display all notifications accumulated
            if (!empty($display_notifications)) {
                foreach ($display_notifications as $notification) {
                    $icon_class = 'fa-info-circle'; // default
                    if ($notification['type'] === 'success') $icon_class = 'fa-check-circle';
                    if ($notification['type'] === 'error') $icon_class = 'fa-exclamation-triangle'; // Changed for better visual distinction
                    if ($notification['type'] === 'warning') $icon_class = 'fa-exclamation-circle';

                    echo "<div class='notification {$notification['type']}'>
                            <i class='fas {$icon_class}'></i>
                            <div class='notification-content'>{$notification['message']}</div>
                             <button class='notification-close' onclick='this.parentElement.style.display=\"none\"'>×</button>
                          </div>";
                }
            }
            ?>

            <!-- Steps Indicator -->
            <div class="steps-indicator">
                <div class="step <?php echo ($step >= 1) ? 'active' : ''; ?> <?php echo ($step > 1) ? 'completed' : ''; ?>" id="step-1">1</div>
                <div class="step <?php echo ($step >= 2) ? 'active' : ''; ?> <?php echo ($step > 2) ? 'completed' : ''; ?>" id="step-2">2</div>
                <div class="step <?php echo ($step >= 3) ? 'active' : ''; ?> <?php echo ($step > 3) ? 'completed' : ''; ?>" id="step-3">3</div>
            </div>

            <!-- Step 1: Email Form -->
            <div class="form-step <?php echo ($step == 1) ? 'active' : ''; ?>" id="email-step">
                <p class="text-center mb-lg" style="color: var(--text-light);">Enter your account's email address and we will send you a verification code.</p>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="reset-email" class="form-label"><i class="fas fa-envelope"></i> Email Address</label>
                        <input type="email" id="reset-email" name="email" class="form-control" required placeholder="you@example.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                    <button type="submit" name="request_otp" class="btn btn-primary btn-full">
                        <i class="fas fa-paper-plane"></i> Send Verification Code
                    </button>
                </form>
                <div class="back-to-login">
                    <a href="login-page.php"><i class="fas fa-arrow-left"></i> Back to Login</a>
                </div>
            </div>

            <!-- Step 2: OTP Verification -->
            <div class="form-step <?php echo ($step == 2) ? 'active' : ''; ?>" id="otp-step">
                 <p class="text-center mb-lg" style="color: var(--text-light);">
                     A 6-digit verification code has been sent to <strong><?php echo isset($_SESSION['email_for_reset']) ? htmlspecialchars($_SESSION['email_for_reset']) : 'your email'; ?></strong>.
                     Enter the code below.
                 </p>
                <form method="POST" action="">
                    <div class="otp-inputs">
                        <input type="number" name="otp1" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required autofocus>
                        <input type="number" name="otp2" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                        <input type="number" name="otp3" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                        <input type="number" name="otp4" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                        <input type="number" name="otp5" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                        <input type="number" name="otp6" class="otp-input" maxlength="1" pattern="[0-9]" inputmode="numeric" required>
                    </div>
                    <div class="timer">
                        Code expires in: <span id="countdown">05:00</span>
                    </div>
                    <button type="submit" name="verify_otp" class="btn btn-primary btn-full">
                        <i class="fas fa-check-circle"></i> Verify Code
                    </button>
                </form>
                <div class="text-center mt-md">
                    <form method="POST" action="" style="display: inline;">
                        <button type="submit" name="resend_otp" class="btn-reset" id="resend-otp-btn">
                            <i class="fas fa-sync-alt"></i> Didn't receive code? Resend
                        </button>
                    
                </div>
            </div>

            <!-- Step 3: Reset Password -->
            <div class="form-step <?php echo ($step == 3) ? 'active' : ''; ?>" id="reset-step">
                <p class="text-center mb-lg" style="color: var(--text-light);">Create a new secure password for your account.</p>
                <form method="POST" action="" id="password-reset-form">
                    <div class="form-group">
                        <label for="new-password" class="form-label"><i class="fas fa-lock"></i> New Password</label>
                        <div class="password-container">
                            <input type="password" id="new-password" name="new_password" class="form-control" required aria-describedby="password-requirements">
                            <i class="fas fa-eye-slash" id="togglePassword1"></i>
                        </div>
                        <div class="password-strength-meter" id="password-strength-meter">
                            <div class="strength-meter-fill" id="strength-meter-fill"></div>
                        </div>
                        <small id="password-strength-text">Password strength: Too weak</small>

                        <div id="password-requirements" class="password-requirements mt-lg">
                            <small>Password must contain:</small>
                            <ul >
                                <li id="req-length" class="invalid"><i class="fas fa-times-circle"></i> At least 8 characters</li>
                                <li id="req-lower" class="invalid"><i class="fas fa-times-circle"></i> At least one lowercase letter (a-z)</li>
                                <li id="req-upper" class="invalid"><i class="fas fa-times-circle"></i> At least one uppercase letter (A-Z)</li>
                                <li id="req-number" class="invalid"><i class="fas fa-times-circle"></i> At least one number (0-9)</li>
                                <li id="req-special" class="invalid"><i class="fas fa-times-circle"></i> At least one special character (!@#$%^&*)</li>
                            </ul>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="confirm-password" class="form-label"><i class="fas fa-lock"></i> Confirm New Password</label>
                        <div class="password-container">
                            <input type="password" id="confirm-password" name="confirm_password" class="form-control" required>
                            <i class="fas fa-eye-slash" id="togglePassword2"></i>
                        </div>
                        <small id="password-match-message"></small>
                    </div>

                    <button type="submit" name="reset_password" class="btn btn-primary btn-full" id="reset-password-btn" disabled>
                        <i class="fas fa-save"></i> Reset Password
                    </button>
                </form>
            </div>

            <!-- Step 4: Success Message -->
            <div class="form-step <?php echo ($step == 4) ? 'active' : ''; ?>" id="success-step">
                <div class="reset-completed">
                    <i class="fas fa-check-circle"></i>
                    <h3 class="success-message">Password Reset Successfully!</h3>
                    <p>Your password has been changed. You can now log in using your new password.</p>
                    <a href="login-page.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Proceed to Login
                    </a>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer-bottom">
        <p>This website is fictitious and part of a university course. AgriMarket © <?php echo date("Y"); ?>. All rights reserved.</p>
    </footer>

<script>
    document.addEventListener('DOMContentLoaded', function() {

        // --- OTP Input Handling ---
        const otpInputs = document.querySelectorAll('.otp-input');
        otpInputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                // Ensure only numbers and handle max length
                input.value = input.value.replace(/[^0-9]/g, '');
                 if (input.value.length > 1) {
                    input.value = input.value.slice(0, 1);
                }

                // Auto-focus next input
                if (input.value.length === 1 && index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }
                 // Optional: Auto-submit if last input is filled
                 // if (input.value.length === 1 && index === otpInputs.length - 1) {
                 //    input.form.submit();
                 // }
            });

            input.addEventListener('keydown', (e) => {
                // Move to previous input on backspace if current is empty
                if (e.key === 'Backspace' && input.value.length === 0 && index > 0) {
                    otpInputs[index - 1].focus();
                }
                // Allow navigation keys
                if (['ArrowLeft', 'ArrowRight', 'Backspace', 'Delete', 'Tab'].includes(e.key)) {
                    return;
                }
                 // Prevent non-numeric keys (except allowed ones)
                 if (!/^[0-9]$/.test(e.key)) {
                     e.preventDefault();
                 }
            });

             // Select all text on focus for easier replacement
             input.addEventListener('focus', () => {
                 input.select();
             });
        });

        // --- Password Toggle Functionality ---
        function setupPasswordToggle(inputId, toggleId) {
            const passwordInput = document.getElementById(inputId);
            const toggleIcon = document.getElementById(toggleId);
            if (passwordInput && toggleIcon) {
                toggleIcon.addEventListener('click', function() {
                    const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordInput.setAttribute('type', type);
                    this.classList.toggle('fa-eye');
                    this.classList.toggle('fa-eye-slash');
                });
            }
        }
        setupPasswordToggle('new-password', 'togglePassword1');
        setupPasswordToggle('confirm-password', 'togglePassword2');


        // --- Password Strength and Validation Logic ---
        const newPasswordInput = document.getElementById('new-password');
        const confirmPasswordInput = document.getElementById('confirm-password');
        const strengthMeter = document.getElementById('strength-meter-fill');
        const strengthText = document.getElementById('password-strength-text');
        const matchMessage = document.getElementById('password-match-message');
        const resetBtn = document.getElementById('reset-password-btn');

        // Requirement elements
        const requirements = {
            length: document.getElementById('req-length'),
            lower: document.getElementById('req-lower'),
            upper: document.getElementById('req-upper'),
            number: document.getElementById('req-number'),
            special: document.getElementById('req-special')
        };

        let passwordIsValid = false;
        let passwordsMatch = false;

        function updateRequirementStatus(element, isValid) {
            if (!element) return; // Check if element exists
            const icon = element.querySelector('i');
            if (isValid) {
                element.classList.remove('invalid');
                element.classList.add('valid');
                icon.classList.remove('fa-times-circle', 'text-danger');
                icon.classList.add('fa-check-circle', 'text-success');
            } else {
                element.classList.remove('valid');
                element.classList.add('invalid');
                icon.classList.remove('fa-check-circle', 'text-success');
                icon.classList.add('fa-times-circle', 'text-danger');
            }
        }

        function checkPasswordRequirements(password) {
            const validations = {
                length: password.length >= 8,
                lower: /[a-z]/.test(password),
                upper: /[A-Z]/.test(password),
                number: /[0-9]/.test(password),
                special: /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~]/.test(password) // Match common special chars
            };

            updateRequirementStatus(requirements.length, validations.length);
            updateRequirementStatus(requirements.lower, validations.lower);
            updateRequirementStatus(requirements.upper, validations.upper);
            updateRequirementStatus(requirements.number, validations.number);
            updateRequirementStatus(requirements.special, validations.special);

            return Object.values(validations).every(Boolean); // True if all are true
        }

        function calculatePasswordStrengthScore(password, requirementsMet) {
             let score = 0;
            if (!password) return { score: 0, message: 'Too weak' };

            const validations = {
                length: password.length >= 8,
                lower: /[a-z]/.test(password),
                upper: /[A-Z]/.test(password),
                number: /[0-9]/.test(password),
                special: /[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?~]/.test(password)
            };

            if (validations.length) score += 20;
            if (validations.lower) score += 15;
            if (validations.upper) score += 15;
            if (validations.number) score += 15;
            if (validations.special) score += 20;

            // Bonus for extra length
            if (password.length > 10) score += 5;
            if (password.length > 12) score += 10;

            score = Math.min(100, score);

            let message = 'Too weak';
            let meterColor = 'var(--error)'; // Red
            if (score >= 85) {
                 message = 'Very strong';
                 meterColor = 'var(--success)'; // Green
            } else if (score >= 65) {
                 message = 'Strong';
                 meterColor = '#5cb85c'; // Lighter Green
            } else if (score >= 40) {
                 message = 'Medium';
                  meterColor = 'var(--warning)'; // Orange/Yellow
            }

            return { score, message, meterColor };
        }

        function updateResetButtonState() {
             if(resetBtn) { // Check if button exists
                 resetBtn.disabled = !(passwordIsValid && passwordsMatch);
             }
        }

        function checkPasswordMatch() {
             if (!newPasswordInput || !confirmPasswordInput || !matchMessage) return; // Check elements exist

             const newPass = newPasswordInput.value;
             const confirmPass = confirmPasswordInput.value;

             if (confirmPass === '') {
                 matchMessage.textContent = '';
                 passwordsMatch = false;
             } else if (newPass === confirmPass) {
                 matchMessage.textContent = 'Passwords match!';
                 matchMessage.style.color = 'var(--success)';
                 passwordsMatch = true;
             } else {
                 matchMessage.textContent = 'Passwords do not match!';
                 matchMessage.style.color = 'var(--error)';
                 passwordsMatch = false;
             }
             updateResetButtonState();
        }

        if (newPasswordInput) {
            newPasswordInput.addEventListener('input', function() {
                const password = newPasswordInput.value;
                passwordIsValid = checkPasswordRequirements(password);
                const strength = calculatePasswordStrengthScore(password);

                if (strengthMeter) {
                    strengthMeter.style.width = strength.score + '%';
                    strengthMeter.style.backgroundColor = strength.meterColor;
                }
                if (strengthText) {
                    strengthText.textContent = 'Password strength: ' + strength.message;
                }

                checkPasswordMatch(); // Check match whenever new password changes
                updateResetButtonState();
            });
        }

        if (confirmPasswordInput) {
            confirmPasswordInput.addEventListener('input', checkPasswordMatch);
        }

        // --- Countdown Timer ---
        const countdownElement = document.getElementById('countdown');
        // Check if the OTP step is active using PHP's output
        if (countdownElement && <?php echo ($step == 2) ? 'true' : 'false'; ?>) {
            // Get expiration time from PHP session (ensure it's set)
            const otpExpireTime = <?php echo isset($_SESSION['otp_time']) ? ($_SESSION['otp_time'] + 300) : time(); ?>; // Add 5 mins (300s)
            let timerInterval;

            function updateTimer() {
                const now = Math.floor(Date.now() / 1000);
                let remainingSeconds = Math.max(0, otpExpireTime - now);

                const minutes = Math.floor(remainingSeconds / 60);
                const seconds = remainingSeconds % 60;

                if (countdownElement) { // Check again in case element removed
                    countdownElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                } else {
                     clearInterval(timerInterval); // Stop if element disappears
                     return;
                }


                if (remainingSeconds <= 0) {
                    clearInterval(timerInterval);
                     if (countdownElement) countdownElement.textContent = 'Expired';
                    // Optionally disable verify button and enable resend
                     const verifyBtn = document.querySelector('button[name="verify_otp"]');
                     const resendBtn = document.getElementById('resend-otp-btn');
                     if(verifyBtn) verifyBtn.disabled = true;
                     if(resendBtn) resendBtn.disabled = false; // Make sure resend is enabled
                    // You might want to show a notification here too
                }
            }

            updateTimer(); // Initial call
            timerInterval = setInterval(updateTimer, 1000); // Update every second
        }


        // --- Auto-dismiss notifications ---
        const notificationElements = document.querySelectorAll('.notification');
        notificationElements.forEach(notification => {
             // Allow manual closing
            const closeButton = notification.querySelector('.notification-close');
            if (closeButton) {
                closeButton.addEventListener('click', () => {
                    notification.style.opacity = '0';
                    setTimeout(() => { if (notification.parentNode) notification.remove(); }, 500); // Remove after fade
                });
            }
            // Auto-dismiss after 7 seconds
            setTimeout(() => {
                notification.style.opacity = '0';
                 setTimeout(() => { if (notification.parentNode) notification.remove(); }, 500);
            }, 7000);
        });

    }); // End DOMContentLoaded
</script>

</body>
</html>