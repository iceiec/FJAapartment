<?php
// Include database connection
require 'db.php';

// Set timezone to Philippines (Manila)
date_default_timezone_set('Asia/Manila');

// Include PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

// Function to generate a unique token
function generateToken() {
    return bin2hex(random_bytes(50)); // Generates a secure random token
}

// Function to display messages
function displayMessage($title, $message, $redirect = false, $seconds = 5) {
    $redirectScript = '';
    $countdownScript = '';
    if ($redirect) {
        // Add redirect script and countdown timer
        $redirectScript = "
            <script>
                setTimeout(function() {
                    window.location.href = 'index.php';
                }, " . ($seconds * 1000) . ");
            </script>
        ";
        $countdownScript = "
            <script>
                let countdown = $seconds;
                const countdownElement = document.getElementById('countdown');
                const timer = setInterval(function() {
                    countdown--;
                    countdownElement.textContent = countdown;
                    if (countdown <= 0) {
                        clearInterval(timer);
                    }
                }, 1000);
            </script>
        ";
    }

    echo "
    <!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>$title | FJA Apartment</title>
        <link rel='icon' type='image/png' href='src/fja.png'>
        <script src='https://cdn.tailwindcss.com'></script>
        $redirectScript
    </head>
    <body class='bg-green-500 min-h-screen flex items-center justify-center'>
        <div class='text-center p-8 bg-green-500 max-w-xl mx-auto'>
            <h1 class='text-3xl font-bold text-white mb-4'>$title</h1>
            <p class='text-lg text-white mb-6'>$message</p>";
            
    if ($redirect) {
        echo "<p class='text-lg text-white mb-6'>
                You will be redirected to the homepage in <span id='countdown' class='font-bold'>$seconds</span> seconds.
              </p>";
    }

    echo "  
        </div>
        $countdownScript
    </body>
    </html>";
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'];

    // Check if email exists in the database
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        // Generate reset token and expiry time (e.g., 1 hour)
        $token = generateToken();
        $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Insert token into the password_resets table
        $stmt = $conn->prepare("INSERT INTO password_resets (email, reset_token, reset_expiry) VALUES (:email, :token, :expiry)");
        $stmt->execute(['email' => $email, 'token' => $token, 'expiry' => $expiry]);

        // Create password reset link
        $resetLink = "localhost/updated/backend/reset_password.php?token=" . $token;

        // Send reset link via PHPMailer
        $mail = new PHPMailer(true);

        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';  // Set your SMTP server
            $mail->SMTPAuth = true;
            $mail->Username = 'edwardjomari@gmail.com'; // Your SMTP username
            $mail->Password = 'dcln psok rwyv dasj'; // Your SMTP password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            // Recipients
            $mail->setFrom('edwardjomari@gmail.com', 'FJA Apartment');
            $mail->addAddress($email);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Password Reset Request';
            $mail->Body    = "Hello, <br><br> We received a password reset request for your account. Click the link below to reset your password:<br><br>";
            $mail->Body   .= "<a href='$resetLink'>$resetLink</a><br><br>";
            $mail->Body   .= "If you did not request this, please ignore this email.";
            
            // Send the email
            $mail->send();

            displayMessage('Success!', 'Password reset link has been sent to your email.', true);

        } catch (Exception $e) {
            displayMessage('Error', "Message could not be sent. Mailer Error: {$mail->ErrorInfo}", false);
        }
    } else {
        // Redirect back to forgot_password.php with an error message
        header('Location: forgot_password.php?error=No account found with that email address.');
        exit();
    }
}
?>
