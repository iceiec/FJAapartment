<?php
// Include database connection
require 'db.php';

// Function to validate the token and check expiration from the password_resets table
function validateToken($conn, $token) {
    $stmt = $conn->prepare("SELECT * FROM password_resets WHERE reset_token = :token AND reset_expiry > NOW()");
    $stmt->execute(['token' => $token]);
    return $stmt->fetch();
}

// Function to hash the new password
function hashPassword($password) {
    return password_hash($password, PASSWORD_DEFAULT);
}

// Initialize variables for success or error messages
$success = null;
$error = null;

// Check if token is provided
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $reset = validateToken($conn, $token);

    // If token is valid, proceed
    if ($reset) {
        // Check if the form has been submitted to reset the password
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $newPassword = $_POST['new_password'];
            $confirmPassword = $_POST['confirm_password'];

            // Check if passwords match
            if ($newPassword === $confirmPassword) {
                // Hash the new password
                $hashedPassword = hashPassword($newPassword);

                // Update the password in the users table and clear the reset token
                $stmt = $conn->prepare("UPDATE users SET password = :password WHERE email = :email");
                $stmt->execute(['password' => $hashedPassword, 'email' => $reset['email']]);

                // Delete the token from password_resets table
                $stmt = $conn->prepare("DELETE FROM password_resets WHERE email = :email");
                $stmt->execute(['email' => $reset['email']]);

                // Success message
                $success = "Your password has been successfully updated. You can now <a href='login.php' class='text-green-500 font-semibold'>log in</a>.";
            } else {
                $error = "Passwords do not match. Please try again.";
            }
        }
    } else {
        $error = "Invalid or expired token. Please request a new password reset.";
    }
} else {
    $error = "No token provided.";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-green-500">
    <!-- Reset Password Section -->
    <section class="flex justify-center items-center min-h-screen py-12">
        <div class="bg-white shadow-lg rounded-lg p-8 max-w-4xl w-full flex relative">
            <!-- Back Button inside the container -->
            <div class="absolute top-4 left-4">
                <a href="index.php" class="flex items-center text-green-500 hover:text-green-600">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-6 w-6 mr-2">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            <!-- Left Section: Logo and Text -->
            <div class="w-1/2 flex flex-col justify-center items-center pr-8">
                <img src="src/fja.png" alt="FJA Apartment Logo" class="h-24 w-auto mb-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Reset Your Password</h2>
                <p class="text-gray-600 text-center">Enter a new password to regain access to your account.</p>
            </div>

            <!-- Vertical Divider -->
            <div class="w-px bg-gray-300"></div>

            <!-- Right Section: Reset Password Form -->
            <div class="w-1/2 pl-8">
                <h2 class="text-3xl font-bold text-gray-800 text-center mb-8">Reset Password</h2>

                <!-- Display success message -->
                <?php if ($success): ?>
                    <div class="bg-green-100 text-green-700 p-4 mb-4 text-center rounded">
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <!-- Display error message -->
                <?php if ($error): ?>
                    <div class="bg-red-100 text-red-700 p-4 mb-4 text-center rounded">
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <!-- Reset Password Form -->
                <?php if ($reset && !$success): ?>
                    <form action="" method="post">
                        <!-- New Password Input -->
                        <div class="mb-6">
                            <label for="new_password" class="block text-sm font-medium text-gray-700 mb-2">New Password</label>
                            <input type="password" id="new_password" name="new_password" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-none">
                        </div>

                        <!-- Confirm Password Input -->
                        <div class="mb-6">
                            <label for="confirm_password" class="block text-sm font-medium text-gray-700 mb-2">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required
                                class="w-full px-4 py-2 border border-gray-300 rounded-none">
                        </div>

                        <button type="submit" class="w-full bg-green-500 text-white font-semibold py-2 px-4 hover:bg-green-600">Reset Password</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </section>
</body>
</html>
