<?php 
session_start();
require 'db.php'; // Include the database connection

// Redirect to OTP request page if user is not logged in
if (!isset($_SESSION['email'])) {
    header('Location: request_otp.php');
    exit();
}

$loggedInEmail = $_SESSION['email'];
$message = '';

// Function to display messages
function displayMessage($title, $message, $redirect = false, $seconds = 5) {
    $redirectScript = '';
    $countdownScript = '';
    
    if ($redirect) {
        $redirectScript = "
            <script>
                setTimeout(function() {
                    window.location.href = 'change_password.php'; // Redirect to change password page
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
    // Get the entered OTP
    $enteredOtp = $_POST['otp'];

    // Retrieve the most recent OTP from the database
    $stmt = $conn->prepare("SELECT otp FROM otp_verification WHERE user_id = (SELECT user_Id FROM users WHERE email = :email) ORDER BY created_at DESC LIMIT 1");
    $stmt->execute(['email' => $loggedInEmail]);
    $otpRecord = $stmt->fetch();

    // Check if an OTP was found
    if ($otpRecord) {
        $dbOtp = $otpRecord['otp']; // Get the OTP from the database

        // Check if the entered OTP matches the one in the database
        if ((int)$enteredOtp === (int)$dbOtp) {
            // OTP is correct
            // Clear the OTP from the database after processing
            $conn->prepare("DELETE FROM otp_verification WHERE user_id = (SELECT user_Id FROM users WHERE email = :email)")->execute(['email' => $loggedInEmail]);
            
            // Call displayMessage function to show success message and redirect
            displayMessage('Success', 'OTP verified successfully! You can now change your password.', true);
            exit();
        } else {
            // OTP is incorrect
            $message = 'Invalid OTP. Please try again.';
        }
    } else {
        // Handle case where no OTP is found
        $message = 'No OTP found for this account. Please request a new one.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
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
        <form action="verification_page.php" method="POST" class="space-y-6">
            <div class="bg-white p-6 rounded shadow mb-6 border border-gray-300">
                <div class="flex items-center mb-4">
                    <h3 class="text-xl font-semibold">Verify OTP</h3>
                </div>
                <hr class="border-gray-300 mb-4">

                <!-- Display message -->
                <?php if ($message): ?>
                    <div class="<?php echo strpos($message, 'Invalid') !== false || strpos($message, 'No OTP') !== false ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'; ?> p-4 mb-4 text-center rounded">
                        <?php echo $message; ?>
                    </div>
                    <hr class="border-gray-300 mb-4">
                <?php endif; ?>

                <fieldset class="border border-gray-300 p-4 mt-6">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">One Time Password</legend>
                    <div class="mb-4">
                        <label for="otp" class="block text-gray-700 mb-2">Enter OTP:</label>
                        <input type="text" id="otp" name="otp" placeholder="Enter the OTP sent to your email" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                </fieldset>
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-between">
                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Verify OTP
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
