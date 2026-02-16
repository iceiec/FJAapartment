<?php
// Start the session and include the database connection
session_start();
include 'db.php';

// Check if the user is logged in and is a tenant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

// Fetch the tenant's full name using the user_id from the session
$stmt = $conn->prepare("SELECT fname, lname FROM users WHERE user_Id = :user_id");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// If the tenant's name is found, store it in variables
$tenant_full_name = $user ? htmlspecialchars($user['fname'] . ' ' . $user['lname']) : "Tenant";

// Check if the tenant has a completed transaction
$check_unit_stmt = $conn->prepare("SELECT * FROM transactions WHERE user_Id = :user_id AND status = 'completed'");
$check_unit_stmt->bindParam(':user_id', $_SESSION['user_id']);
$check_unit_stmt->execute();
$completed_transaction = $check_unit_stmt->fetch(PDO::FETCH_ASSOC);

// Handle the application request
if (isset($_GET['apply_unit'])) {
    if ($completed_transaction) {
        $error_message = "You already have a completed transaction and cannot apply for a new unit.";
    } else {
        header("Location: apply_unit.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Dashboard | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">

</head>
<body class="bg-white-100">

    <!-- Header Section -->
    <header class="bg-white shadow-md border-b-4 border-green-500 sticky top-0 z-50">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="flex justify-between items-center py-4">
                <!-- Left Logo -->
                <div>
                    <img src="src/fja.png" alt="FJA Apartment Logo" class="h-auto w-[7.5rem]">
                </div>
                 <!-- Welcome Message and Logout Button -->
                 <div class="flex items-center space-x-4">
            <!-- User Icon -->
            <div class="flex items-center space-x-2">
                <i class="fas fa-user-circle text-gray-700 hover:text-green-500 text-2xl"></i>
                    <b class="text-lg text-gray-700 hover:text-green-500"><?php echo $tenant_full_name; ?></b>
                    <div class="border-l border-gray-300 h-6"></div> <!-- Gray divider -->
                    <!-- Right Navigation -->
                    <nav>
                        <ul class="flex space-x-6">
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500"><b>Home</b></a></li>
                            <li><a href="tenant_checklist.php" class="text-lg text-gray-700 hover:text-green-500">Units</a></li>
                            <!-- <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Features</a></li> -->

                            <!-- <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Inquiries</a></li> -->
                            <li><a href="#FAQs" class="text-lg text-gray-700 hover:text-green-500">FAQs</a></li>
                            <li><a href="#About" class="text-lg text-gray-700 hover:text-green-500">About</a></li>
                        </ul>
                    </nav>
                    <div class="border-l border-gray-300 h-6"></div> <!-- Gray divider -->
                    <a class="bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600" href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Navigation Section as Cards -->
    <div class="container mx-auto px-6 py-8">

        <?php if (isset($error_message)): ?>
            <p class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6">
                <?php echo $error_message; ?>
            </p>
            <?php unset($error_message); ?> <!-- Unset the error message after displaying -->
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-2 gap-6"> <!-- Adjusted to two columns -->
            <a href="tenant_profile.php" class="block bg-white shadow-lg rounded-lg overflow-hidden transition-transform transform hover:scale-105">
                <div class="p-6">
                    <h3 style="margin-left: 5px;" class="text-xl font-semibold text-gray-800">
                        <i class="fas fa-user "></i> My Profile
                    </h3>
                    <p class="text-gray-600 mt-2">View your personal information.</p>
                </div>
            </a>

            <a href="tenant_dashboard.php?apply_unit=true" class="block bg-white shadow-lg rounded-lg overflow-hidden transition-transform transform hover:scale-105">
                <div class="p-6">
                    <h3  style="margin-left: 5px;" class="text-xl font-semibold text-gray-800">
                        <i class="fas fa-plus-square"></i> Apply Unit
                    </h3>
                    <p class="text-gray-600 mt-2">Submit your application for a new unit.</p>
                </div>
            </a>

            <a href="tenant_ledger.php" class="block bg-white shadow-lg rounded-lg overflow-hidden transition-transform transform hover:scale-105">
                <div class="p-6">
                    <h3  style="margin-left: 5px;" class="text-xl font-semibold text-gray-800">
                        <i class="fas fa-file-invoice"></i> Ledger
                    </h3>
                    <p class="text-gray-600 mt-2">View your financial transactions and history.</p>
                </div>
            </a>

            <a href="tenant_maintenance.php" class="block bg-white shadow-lg rounded-lg overflow-hidden transition-transform transform hover:scale-105">
                <div class="p-6">
                    <h3  style="margin-left: 5px;" class="text-xl font-semibold text-gray-800">
                        <i class="fas fa-tools"></i> Maintenance Request
                    </h3>
                    <p class="text-gray-600 mt-2">Request maintenance for your unit.</p>
                </div>
            </a>

        </div>
    </div>

    <!-- Lorem Ipsum Section -->
    <section id="About"  class="bg-gray-100 py-12">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="flex flex-col md:flex-row items-center">
                <div class="md:w-1/2 mb-6 md:mb-0">
                         <p class="text-gray-600 text-lg">
    Introducing <strong>FJA Apartment</strong>, located in the heart of Bulacan. Our modern and comfortable apartment units offer a perfect blend of convenience and tranquility, making it an ideal home for you. With easy access to essential amenities and a welcoming community, FJA Apartment is your gateway to an exceptional living experience.
    <a href="tenant_checklist.php" class="text-green-500 hover:text-green-700">Click here</a> to check availability and book your unit today.
</p>

                </div>
                <div class="md:w-1/2" style="margin-left: 5px">
                    <img src="src/pic1.jpg" alt="Lorem Ipsum Image" class="rounded-lg shadow-lg w-full h-auto object-cover">
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="bg-white py-12">
        <div id="FAQs" class="container mx-auto px-6 max-w-screen-xl">
            <h2 class="text-3xl font-bold text-gray-800 text-center mb-10">Frequently Asked Questions</h2>
            <div class="space-y-4">
                <div class="border-b border-gray-200">
                    <button class="flex justify-between w-full p-4 text-lg font-semibold text-gray-800 hover:text-green-500 focus:outline-none">
                        What is the check-in process like?
                        <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div class="p-4 hidden">
                        <p class="text-gray-600">
                            The check-in process is streamlined and easy. Once you book your apartment, you will receive an email with the details.
                        </p>
                    </div>
                </div>
                <div class="border-b border-gray-200">
                    <button class="flex justify-between w-full p-4 text-lg font-semibold text-gray-800 hover:text-green-500 focus:outline-none">
                        How do I make a payment?
                        <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div class="p-4 hidden">
                        <p class="text-gray-600">
                            You can make payments online using our secure payment gateway, accessible via your account dashboard.
                        </p>
                    </div>
                </div>
                <div class="border-b border-gray-200">
                    <button class="flex justify-between w-full p-4 text-lg font-semibold text-gray-800 hover:text-green-500 focus:outline-none">
                        Can I cancel my booking?
                        <svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div class="p-4 hidden">
                        <p class="text-gray-600">
                            Yes, you can cancel your booking, but certain terms and conditions apply. Please review our cancellation policy for details.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="bg-gray-100 py-12">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <!-- <h2 class="text-3xl font-bold text-gray-800 text-center mb-10">About Us</h2>
            <div class="text-center">
                <div class="flex justify-center space-x-8 mb-8">
                    <div class="h-40 w-40 rounded-full bg-gray-300 overflow-hidden">
                        <img src="src/owner1.jpg" alt="Owner 1" class="w-full h-full object-cover">
                    </div>
                    <div class="h-40 w-40 rounded-full bg-gray-300 overflow-hidden">
                        <img src="src/owner2.jpg" alt="Owner 2" class="w-full h-full object-cover">
                    </div>
                </div>
                <div class="mb-8">
                    <h3 class="text-2xl font-semibold text-gray-800 mb-4">Our Story</h3>
                    <p class="text-gray-600 text-lg">
                        Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vivamus luctus urna sed urna ultricies ac tempor dui sagittis.
                        In condimentum facilisis porta. Sed nec diam eu diam mattis viverra. Nulla fringilla, orci ac euismod semper.
                    </p>
                    <p class="mt-4 text-gray-600 text-lg">
                        Lorem ipsum dolor sit amet, consectetur adipiscing elit. Proin scelerisque diam at dolor consectetur, in vehicula turpis luctus.
                    </p>
                </div> -->
                <div class="mt-8">
                    <h3 class="text-xl font-semibold text-gray-800 mb-4">Where we're located</h3>
                    <div class="w-full h-96">
                        <iframe 
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3854.8723499884736!2d120.89050717493107!3d14.94420348558391!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x33965551f54597f7%3A0x28b8116395a9ead7!2sFJA%20Pavilion%20Venue!5e0!3m2!1sen!2sph!4v1726304011226!5m2!1sen!2sph" 
                            width="100%" 
                            height="100%" 
                            style="border:0;" 
                            allowfullscreen="" 
                            loading="lazy" 
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
            </div>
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

    <script>
        // FAQ accordion functionality
        const buttons = document.querySelectorAll("button");
        buttons.forEach(button => {
            button.addEventListener("click", () => {
                const answer = button.nextElementSibling;
                answer.classList.toggle("hidden");
            });
        });
    </script>

</body>
</html>
