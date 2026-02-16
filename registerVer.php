<?php
session_start(); // Start session

// Include the database connection file
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer-master/src/Exception.php';
require 'PHPMailer-master/src/PHPMailer.php';
require 'PHPMailer-master/src/SMTP.php';
include 'db.php';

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

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the posted form data
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    $contact_number = $_POST['contact_number'];
    $fname = $_POST['fname'];
    $lname = $_POST['lname'];
    $mname = $_POST['mname'];
    $gender = $_POST['gender'];
    $civil_status = $_POST['civil_status'];
    $nationality = $_POST['nationality'];
    $dob = $_POST['dob'];

    // Check if passwords match
    if ($password !== $confirmPassword) {
        $_SESSION['error'] = 'Passwords do not match. Please try again.';
        header("Location: register.php"); // Redirect to the registration page
        exit();
    }

    // Hash the password
    $password = password_hash($password, PASSWORD_BCRYPT);

    // Check if the email or contact number already exists
    $checkUser = $conn->prepare("SELECT * FROM users WHERE email = :email OR contact_number = :contact_number");
    $checkUser->bindParam(':email', $email);
    $checkUser->bindParam(':contact_number', $contact_number);
    $checkUser->execute();

    if ($checkUser->rowCount() > 0) {
        $_SESSION['error'] = 'This email or contact number is already registered. Please use a different one.';
        header("Location: register.php"); // Redirect to the registration page
        exit();
    }

    // Generate a unique verification token
    $token = bin2hex(random_bytes(50));

    // Insert the new user into the Users table with status '2' (not verified)
    $sql = "INSERT INTO Users (email, password, contact_number, fname, lname, mname, gender, civil_status, nationality, dob, status) 
            VALUES (:email, :password, :contact_number, :fname, :lname, :mname, :gender, :civil_status, :nationality, :dob, 2)";
    $stmt = $conn->prepare($sql);

    // Bind parameters
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':password', $password);
    $stmt->bindParam(':contact_number', $contact_number);
    $stmt->bindParam(':fname', $fname);
    $stmt->bindParam(':lname', $lname);
    $stmt->bindParam(':mname', $mname);
    $stmt->bindParam(':gender', $gender);
    $stmt->bindParam(':civil_status', $civil_status);
    $stmt->bindParam(':nationality', $nationality);
    $stmt->bindParam(':dob', $dob);

    // Execute the query
    try {
        if ($stmt->execute()) {
            $userId = $conn->lastInsertId(); // Get the user ID of the newly created user

            // Insert the verification token into the user_tokens table
            $tokenSql = "INSERT INTO user_tokens (user_id, token) VALUES (:user_id, :token)";
            $tokenStmt = $conn->prepare($tokenSql);
            $tokenStmt->bindParam(':user_id', $userId);
            $tokenStmt->bindParam(':token', $token);

            // Execute the token insert query
            if ($tokenStmt->execute()) {
                // Send verification email using PHPMailer
                $mail = new PHPMailer(true);

                try {
                    // Server settings
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'edwardjomari@gmail.com'; // Your SMTP username
                    $mail->Password   = 'dcln psok rwyv dasj'; // Your SMTP password
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;

                    // Recipients
                    $mail->setFrom('edwardjomari@gmail.com', 'Your Site Name');
                    $mail->addAddress($email, $fname);

                    // Email content
                    $mail->isHTML(true);
                    $mail->Subject = 'Email Verification';
                    $mail->Body    = "Hello $fname,<br><br>Thank you for registering! Please click the link below to verify your email address:<br>
                                      <a href='localhost/updated/backend/verify.php?token=$token'>Verify Email</a><br><br>Best regards,<br>Your Site Name";

                    $mail->send();

                    displayMessage('Registration Successful!', 'A verification email has been sent. Please check your inbox.', true);
                    
                } catch (Exception $e) {
                    displayMessage('Error', "Message could not be sent. Mailer Error: {$mail->ErrorInfo}", false);
                }
            } else {
                displayMessage('Error', 'An error occurred while saving the token. Please try again.', true);
            }
        } else {
            displayMessage('Error', 'An error occurred during registration. Please try again.', true);
        }
    } catch (PDOException $e) {
        displayMessage('Error', 'Database Error: ' . $e->getMessage(), false);
    }
}
