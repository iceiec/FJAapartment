<?php
session_start(); // Start the session

// Check for the error message in the session
$error_message = isset($_SESSION['error_message']) ? $_SESSION['error_message'] : '';

// Clear the error message after displaying it
unset($_SESSION['error_message']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor Checkout</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">
    <div class="w-full max-w-sm p-8 bg-white rounded-lg shadow-lg">
        <!-- Logo -->
        <div class="flex justify-center mb-6">
            <img src="src/fja.png" alt="FJA Apartment Logo" class="h-24"> <!-- Adjust the height as needed -->
        </div>
        <h2 class="text-2xl font-semibold text-gray-800 text-center mb-6">Visitor Checkout</h2>

        <!-- Display Error Message if any -->
        <?php if (!empty($error_message)) : ?>
            <div class="mb-4 p-3 bg-red-100 text-red-700 rounded">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form action="qr_checkoutVerify.php" method="POST" class="space-y-4">
            <div>
                <label for="visitor_id" class="block text-sm font-medium text-gray-700">Enter Your Visitor ID:</label>
                <input type="text" id="visitor_id" name="visitor_id" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500" />
            </div>
            <div>
                <input type="submit" value="Checkout" class="w-full bg-green-500 text-white py-2 rounded-md hover:bg-green-600 transition duration-200">
            </div>
        </form>
    </div>
</body>
</html>
