<?php 
session_start();
require 'db.php'; // Include the database connection

// Redirect to login if user is not logged in
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit();
}

$loggedInEmail = $_SESSION['email'];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'];
    $newPassword = $_POST['new_password'];
    $confirmPassword = $_POST['confirm_password'];

    // Retrieve the user's hashed password from the database
    $stmt = $conn->prepare("SELECT password FROM users WHERE email = :email");
    $stmt->execute(['email' => $loggedInEmail]);
    $user = $stmt->fetch();

    if ($user) {
        // Verify the current password
        if (password_verify($currentPassword, $user['password'])) {
            // Validate that the new passwords match
            if ($newPassword === $confirmPassword) {
                // Hash the new password before saving it
                $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

                // Update the user's password in the database
                $stmt = $conn->prepare("UPDATE users SET password = :password WHERE email = :email");
                $stmt->execute(['password' => $hashedPassword, 'email' => $loggedInEmail]);

                // Set a success message
                $message = 'Your password has been changed successfully. You can now log in with your new password.';
                // Optionally, redirect to the login page after changing the password
                // header('Location: login.php');
                // exit();
            } else {
                $message = 'New passwords do not match. Please try again.';
            }
        } else {
            $message = 'Current password is incorrect. Please try again.';
        }
    } else {
        $message = 'User not found. Please contact support.';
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
        <form action="change_password.php" method="POST" class="space-y-6">
            <div class="bg-white p-6 rounded shadow mb-6 border border-gray-300">
                <div class="flex items-center mb-4">
                    <h3 class="text-xl font-semibold">Change Password</h3>
                </div>
                <hr class="border-gray-300 mb-4">

                <!-- Display message -->
                <?php if ($message): ?>
                    <div class="<?php echo strpos($message, 'successfully') !== false ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?> p-4 mb-4 text-center rounded">
                        <?php echo $message; ?>
                    </div>
                    <hr class="border-gray-300 mb-4">
                <?php endif; ?>

                <fieldset class="border border-gray-300 p-4 mt-6">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">Change Your Password</legend>
                    <div class="mb-4">
                        <label for="current_password" class="block text-gray-700 mb-2">Current Password:</label>
                        <input type="password" id="current_password" name="current_password" placeholder="Enter current password" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    <div class="mb-4">
                        <label for="new_password" class="block text-gray-700 mb-2">New Password:</label>
                        <input type="password" id="new_password" name="new_password" placeholder="Enter new password" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    <div class="mb-4">
                        <label for="confirm_password" class="block text-gray-700 mb-2">Confirm New Password:</label>
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm new password" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                </fieldset>
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-between">
                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Change Password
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
