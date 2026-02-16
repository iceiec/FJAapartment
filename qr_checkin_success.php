<?php
// Define the function to display a success message with optional redirection
function displayMessage($title, $message, $visitor_id = null, $redirect = false, $seconds = 5) {
    $redirectScript = '';
    $countdownScript = '';

    if ($redirect) {
        // Redirect script and countdown timer
        $redirectScript = "
            <script>
                setTimeout(function() {
                    window.location.href = 'index.php'; // Redirect page after countdown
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
            
    if ($visitor_id) {
        echo "<p class='text-lg text-white mb-6'>
                Your Visitor ID is: <span class='font-bold'>$visitor_id</span><br>
                Please save this Visitor ID, as it is needed for your checkout.
              </p>";
    }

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

// Display a simple success message with Visitor ID (if available)
$title = 'Check-in Successfully!';
$message = 'Your check-in has been processed successfully. Thank you!';

// Get the visitor ID from the URL (assuming it's passed as a query parameter)
$visitor_id = isset($_GET['visitor_id']) ? htmlspecialchars($_GET['visitor_id']) : null;

// Display the message and optionally redirect after 5 seconds
displayMessage($title, $message, $visitor_id, true, 5);
?>
