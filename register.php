<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-white">

    <!-- Start the session -->
    <?php session_start(); ?>

    <!-- Header Section -->
    <header class="bg-white shadow-md border-b-4 border-green-500">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="flex justify-center items-center py-4">
                <!-- Left Logo -->
                <div>
                    <img src="src/fja.png" alt="FJA Apartment Logo" class="h-auto w-[7.5rem]">
                </div>
            </div>
        </div>
    </header>

    <!-- Registration Form Section -->
    <section class="min-h-screen flex items-center justify-center bg-white p-8">
        <div class="w-full max-w-4xl">
            <!-- Form Heading -->
            <h2 class="text-3xl font-bold text-left mb-6 text-gray-800">User Registration</h2>

            <!-- Display error message -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 text-red-700 p-4 mb-4 text-center rounded">
                    <?php
                        echo $_SESSION['error']; 
                        unset($_SESSION['error']); // Clear the error after displaying
                    ?>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form action="registerVer.php" method="POST" class="space-y-8">

                <!-- User Credentials Section -->
                <fieldset class="border border-gray-300 p-4">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">User Credentials</legend>

                    <!-- Email -->
                    <div class="mb-4">
                        <label for="email" class="block text-gray-700 font-semibold mb-2">Email</label>
                        <input type="email" name="email" id="email" class="w-full px-4 py-2 border border-gray-300" required pattern="[a-z0-9._%+\-]+@[a-z0-9.\-]+\.[a-z]{2,}$">
                    </div>

                    <!-- Password -->
                    <div class="mb-4">
                        <label for="password" class="block text-gray-700 font-semibold mb-2">Password</label>
                        <input type="password" name="password" id="password" class="w-full px-4 py-2 border border-gray-300" required>
                    </div>

                    <!-- Confirm Password -->
                    <div class="mb-4">
                        <label for="confirm_password" class="block text-gray-700 font-semibold mb-2">Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="w-full px-4 py-2 border border-gray-300" required>
                    </div>
                </fieldset>

                <!-- Basic Information Section -->
                <fieldset class="border border-gray-300 p-4">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">Basic Information</legend>

                    <div class="grid grid-cols-2 gap-4">

                        <!-- First Name -->
                        <div>
                            <label for="fname" class="block text-gray-700 font-semibold mb-2">First Name</label>
                            <input type="text" name="fname" id="fname" class="w-full px-4 py-2 border border-gray-300" required pattern="^[a-zA-Z\s.]+$">
                        </div>

                        <!-- Last Name -->
                        <div>
                            <label for="lname" class="block text-gray-700 font-semibold mb-2">Last Name</label>
                            <input type="text" name="lname" id="lname" class="w-full px-4 py-2 border border-gray-300" required pattern="^[a-zA-Z\s.]+$">
                        </div>

                        <!-- Middle Name -->
                        <div>
                            <label for="mname" class="block text-gray-700 font-semibold mb-2">Middle Name</label>
                            <input type="text" name="mname" id="mname" class="w-full px-4 py-2 border border-gray-300" required pattern="^[a-zA-Z\s.]+$">
                        </div>

                        <!-- Contact Number -->
                        <div>
                            <label for="contact_number" class="block text-gray-700 font-semibold mb-2">Contact Number</label>
                            <input type="text" name="contact_number" id="contact_number" class="w-full px-4 py-2 border border-gray-300" required placeholder="09XX XXX XXXX" pattern="(\+63|0)9\d{9}">
                        </div>

                        <!-- Gender -->
                        <div>
                            <label for="gender" class="block text-gray-700 font-semibold mb-2">Gender</label>
                            <select name="gender" id="gender" class="w-full px-4 py-2 border border-gray-300" required>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>

                        <!-- Civil Status -->
                        <div>
                            <label for="civil_status" class="block text-gray-700 font-semibold mb-2">Civil Status</label>
                            <select name="civil_status" id="civil_status" class="w-full px-4 py-2 border border-gray-300" required>
                                <option value="">Select your civil status</option>
                                <option value="Single">Single</option>
                                <option value="Married">Married</option>
                                <option value="Divorced">Divorced</option>
                                <option value="Widowed">Widowed</option>
                                <option value="Separated">Separated</option>
                            </select>
                        </div>

                        <!-- Nationality -->
                        <div>
                            <label for="nationality" class="block text-gray-700 font-semibold mb-2">Nationality</label>
                            <input type="text" name="nationality" id="nationality" class="w-full px-4 py-2 border border-gray-300" required pattern="^[a-zA-Z\s.]+$">
                        </div>

                        <!-- Date of Birth -->
                        <div>
                            <label for="dob" class="block text-gray-700 font-semibold mb-2">Date of Birth</label>
                            <input type="date" name="dob" id="dob" class="w-full px-4 py-2 border border-gray-300" required>
                        </div>
                    </div>
                </fieldset>

                <!-- Submit Button -->
                <div class="flex space-x-4">
                    <button type="submit" class="w-1/6 bg-green-500 text-white font-semibold py-2 px-4 hover:bg-green-600">
                        Register
                    </button>
                    <a href="index.php" class="w-1/6 bg-red-500 text-white font-semibold py-2 px-4 hover:bg-red-600 text-center">
                        Cancel
                    </a>
                </div>
            </form>

            <p class="text-gray-600 text-left mt-4">Already have an account? <a href="login.php" class="text-green-500 font-semibold hover:underline">Login here</a></p>
        </div>
    </section>

    <!-- Footer Section -->
    <footer class="bg-white text-gray-800 py-8">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="border-t border-gray-300 mt-8 pt-6 text-center">
                <p>&copy; 2024 FJA Apartment. All rights reserved.</p>
            </div>
        </div>
    </footer>

</body>
</html>
