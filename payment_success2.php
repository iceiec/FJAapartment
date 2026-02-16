<?php
session_start();
include 'db.php';

// Get payment ID from session
$payment_id = isset($_SESSION['payment_id']) ? $_SESSION['payment_id'] : null;

$user_id = $_SESSION['user_id']; // Get the logged-in user ID

// Define the function to display a success message with optional redirection
function displayMessage($title, $message, $redirect = false, $seconds = 5) {
    $redirectScript = '';
    $countdownScript = '';

    if ($redirect) {
        // Redirect script and countdown timer
        $redirectScript = "
            <script>
                setTimeout(function() {
                    window.location.href = 'paymaya_receipt.php'; // Redirect page after countdown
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

    // Output HTML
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
        <div class='text-center p-8'>
            <div class='flex justify-center mb-4'>
                <svg class='w-14 h-14 text-white' fill='none' stroke='currentColor' viewBox='0 0 24 24' xmlns='http://www.w3.org/2000/svg'>
                    <circle cx='12' cy='12' r='10' stroke-width='2'></circle>
                    <path stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='M9 12l2 2l4-4'></path>
                </svg>
            </div>
            <h1 class='text-3xl font-bold text-white mb-4'>$title</h1>
            <p class='text-lg text-white mb-6'>$message</p>";
            
    if ($redirect) {
        echo "<p class='text-lg text-white mb-6'>
                You will be redirected to E-Receipt in <span id='countdown' class='font-bold'>$seconds</span> seconds.
              </p>";
    }

    echo "  
        </div>
        $countdownScript
    </body>
    </html>";
}

// Display a simple success message
$title = 'Payment Successful!';
$message = 'Your payment has been processed successfully. Thank you!';

// Display the message and optionally redirect after 5 seconds
displayMessage($title, $message, true, 5);
?>
