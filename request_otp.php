<?php
session_start();
require 'db.php'; // Include the database connection
require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit();
}

$loggedInEmail = $_SESSION['email'];

function displayMessage($title, $message, $redirect = false, $seconds = 5) {
    $redirectScript = '';
    $countdownScript = '';
    if ($redirect) {
        $redirectScript = "
            <script>
                setTimeout(function() {
                    window.location.href = 'verification_page.php';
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
                You will be redirected in <span id='countdown' class='font-bold'>$seconds</span> seconds.
              </p>";
    }

    echo "  
        </div>
        $countdownScript
    </body>
    </html>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedEmail = $_POST['email'];

    // Check if the submitted email matches the logged-in user's email
    if ($submittedEmail === $loggedInEmail) {
        // Retrieve the user ID associated with the logged-in email
        $stmt = $conn->prepare("SELECT user_Id FROM users WHERE email = :email");
        $stmt->execute(['email' => $loggedInEmail]);
        $user = $stmt->fetch();

        // Check if a user was found
        if ($user) {
            $userId = $user['user_Id']; // Get the user ID

            // Generate a random OTP
            $otp = rand(100000, 999999);

            // Save the OTP in the database
            $stmt = $conn->prepare("INSERT INTO otp_verification (user_id, otp) VALUES (:user_id, :otp)");
            $stmt->execute(['user_id' => $userId, 'otp' => $otp]);

            // Send OTP using PHPMailer
            $mail = new PHPMailer(true);
            try {
                // Server settings
                $mail->isSMTP();
                $mail->Host = 'smtp.gmail.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'edwardjomari@gmail.com'; // SMTP username
                $mail->Password = 'dcln psok rwyv dasj'; // SMTP password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                // Recipients
                $mail->setFrom('edwardjomari@gmail.com', 'FJA Apartment');
                $mail->addAddress($submittedEmail);

                // Content
                $mail->isHTML(true);
                $mail->Subject = 'Your OTP Code';
                $mail->Body    = "Your OTP code is: <strong>$otp</strong>";

                // Send the email
                $mail->send();

                // Call displayMessage function to show success message and redirect
                displayMessage('OTP Sent', 'Your OTP has been sent to your email. Please check your inbox.', true);
                exit();
            } catch (Exception $e) {
                displayMessage('Error', "Failed to send OTP. Mailer Error: {$mail->ErrorInfo}", false);
                exit();
            }
        } else {
            // Handle case where user is not found
            displayMessage('Error', 'No user found with the provided email.', false);
            exit();
        }
    } else {
        // Set an error message in session if email does not match
        $_SESSION['error'] = "The email does not match your logged-in account.";
        header('Location: request_otp.php'); // Redirect back to the OTP request page
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-white-100">
    <header class="bg-white shadow-md border-b-4 border-green-500">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="flex justify-between items-center py-4">
                <div>
                    <img src="src/fja.png" alt="FJA Apartment Logo" class="h-auto w-[7.5rem]">
                </div>
                <a class="bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600" href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <!-- Main Section -->
    <div class="container mx-auto px-6 py-8">
        <form action="request_otp.php" method="POST" class="rounded space-y-8">
            <!-- Back Button -->
            <div class="left-4">
                <a href="tenant_profile.php" class="flex items-center text-green-500 hover:text-green-600">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-6 w-6 mr-2">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            <!-- Tenant Information -->
            <div class="bg-white p-6 rounded shadow mb-6 border border-gray-300">
                <div class="flex items-center mb-4">
                    <i class="fas fa-lock mr-2 text-black-500" style="font-size: 24px;"></i>
                    <h3 class="text-xl font-semibold">Change Password</h3>
                </div>
                <hr class="border-gray-300 mb-4">

                <!-- Display Error Message -->
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="bg-red-100 text-red-700 p-4 mb-4 text-center rounded">
                        <?php 
                            echo $_SESSION['error']; 
                            unset($_SESSION['error']); // Clear the error message after displaying
                        ?>
                    </div>
                    <hr class="border-gray-300 mb-4">
                <?php endif; ?>

                <fieldset class="border border-gray-300 p-4 mt-6">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">Email Address</legend>
                    <div class="mb-4">
                        <label for="email" class="block text-gray-700 mb-2">Enter Email Address:</label>
                        <input type="email" id="email" name="email" placeholder="Enter your email to receive OTP" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                </fieldset>
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-between">
                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Request OTP
                </button>
            </div>
        </form>
    </div>

    <footer class="bg-white text-gray-800 py-8">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="border-t border-gray-300 mt-8 pt-6 text-center">
                <p>&copy; 2024 FJA Apartment. All rights reserved.</p>
            </div>
        </div>
    </footer>
</body>
</html>
