<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-green-500">
    <!-- Forgot Password Section -->
    <section class="flex justify-center items-center min-h-screen py-12">
        <div class="bg-white shadow-lg rounded-lg p-8 max-w-4xl w-full flex relative">

            <!-- Back Button inside the container -->
            <div class="absolute top-4 left-4">
                <a href="login.php" class="flex items-center text-green-500 hover:text-green-600">
                    <!-- Heroicons Back Icon -->
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-6 w-6 mr-2">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            <!-- Left Section: Logo and Text -->
            <div class="w-1/2 flex flex-col justify-center items-center pr-8">
                <img src="src/fja.png" alt="FJA Apartment Logo" class="h-24 w-auto mb-6">
                <h2 class="text-xl font-bold text-gray-800 mb-4">Forgot Your Password?</h2>
                <p class="text-gray-600 text-center">Don't worry! Just enter your email below and we'll send you instructions to reset your password.</p>
            </div>

            <!-- Vertical Divider -->
            <div class="w-px bg-gray-300"></div>

            <!-- Right Section: Reset Password Form -->
            <div class="w-1/2 pl-8">
                <h2 class="text-3xl font-bold text-gray-800 text-center mb-8">Reset Password</h2>

                <!-- Display error message if exists -->
                <?php if (isset($_GET['error'])): ?>
                    <div class="bg-red-100 text-red-700 p-4 mb-4 text-center rounded">
                        <?php echo htmlspecialchars($_GET['error']); ?>
                    </div>
                <?php endif; ?>

                <!-- Form to send reset link -->
                <form action="send_reset_link.php" method="POST">
                    <!-- Email Input -->
                    <div class="mb-6">
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-2">Email</label>
                        <input type="email" id="email" name="email" required
                            class="w-full px-4 py-2 border border-gray-300 rounded-none">
                    </div>

                    <button type="submit" class="w-full bg-green-500 text-white font-semibold py-2 px-4 hover:bg-green-600">Send Reset Link</button>
                </form>
            </div>
        </div>
    </section>
</body>

</html>
