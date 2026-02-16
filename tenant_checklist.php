<?php
// Include the database connection file
include 'db.php';
session_start();  // Start the session


// Check if the user is logged in and is a tenant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tenant') {
    header("Location: login.php");
    exit();
}


$stmt = $conn->prepare("SELECT fname, lname FROM users WHERE user_Id = :user_id");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// If the tenant's name is found, store it in variables
$tenant_full_name = $user ? htmlspecialchars($user['fname'] . ' ' . $user['lname']) : "Tenant";
// Fetch units from the database
$sql = "SELECT * FROM units";
$stmt = $conn->prepare($sql);
$stmt->execute();
$units = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Availability | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

</head>
<body class="bg-gray-100">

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
                            <li><a href="tenant_dashboard.php" class="text-lg text-gray-700 hover:text-green-500">Home</a></li>
                            <li><a href="tenant_checklist.php" class="text-lg text-gray-700 hover:text-green-500"><b>Units</b></a></li>
                            <!-- <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Features</a></li> -->

                            <!-- <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Inquiries</a></li> -->
                           <!--  <li><a href="#FAQs" class="text-lg text-gray-700 hover:text-green-500">FAQs</a></li>
                            <li><a href="#About" class="text-lg text-gray-700 hover:text-green-500">About</a></li> -->
                        </ul>
                    </nav>
                    <div class="border-l border-gray-300 h-6"></div> <!-- Gray divider -->
                    <a class="bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600" href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content Section -->
    <section class="container mx-auto px-6 py-12">
        <!-- <h2 class="text-4xl font-bold mb-8 text-gray-800">Units</h2> -->

        <!-- Display Units in Card Layout -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php if (!empty($units)): ?>
                <?php foreach ($units as $unit): ?>
                    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
                        <!-- Image -->
                        <img src="<?php echo $unit['image_path']; ?>" alt="<?php echo $unit['unit_name']; ?>" class="w-full h-48 object-cover">
                        
                        <!-- Unit Information -->
                        <div class="p-6">
                            <h3 class="text-xl font-semibold text-gray-800"><?php echo $unit['unit_name']; ?></h3>
                            <p class="text-gray-600 mt-2"><?php echo $unit['description']; ?></p>
                            <p class="text-gray-800 font-bold mt-4">PHP<?php echo number_format($unit['price'], 2); ?> / month</p
                            >
                        </div>

                        <!-- Action Buttons -->
                        <div class="p-6 flex justify-between items-center">
                           <!--  <a href="#" class="bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600">
                                Inquire
                            </a> -->
                            <span class="text-gray-500 text-sm"><b>UNIT CODE: <?php echo $unit['unit_code']; ?></b></span>
                            <span class="text-gray-500 text-sm"><b><?php echo $unit['unit_status']; ?></b></span>

                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="text-gray-700">No units available at the moment.</p>
            <?php endif; ?>
        </div>
    </section>

    <footer class="bg-white text-gray-800 py-8">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <!-- Bottom Bar -->
            <div class="border-t border-gray-300 mt-8 pt-6 text-center">
                <p>&copy; 2024 FJA Apartment. All rights reserved.</p>
            </div>
        </div>
    </footer>

</body>
</html>
