<?php
session_start();

// Check if the user is logged in and has the 'admin' role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Include the database connection
include 'db.php';

$unit_code = $unit_name = $description = $price = $unit_status = '';
$errors = [];
$success_message = ''; // Variable to store the success message

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect and validate form data
    $unit_code = trim($_POST['unit_code']);
    $unit_name = trim($_POST['unit_name']);
    $description = trim($_POST['description']);
    $price = trim($_POST['price']);
    $unit_status = trim($_POST['unit_status']);
    
    // Handle file upload
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/'; // Set your upload directory
        $image_path = $upload_dir . basename($_FILES['image']['name']);
        move_uploaded_file($_FILES['image']['tmp_name'], $image_path);
    }

    // Basic validation
    if (empty($unit_code)) {
        $errors[] = "Unit code is required.";
    }
    if (empty($unit_name)) {
        $errors[] = "Unit name is required.";
    }
    if (empty($price) || !is_numeric($price)) {
        $errors[] = "Valid price is required.";
    }
    if (empty($unit_status)) {
        $errors[] = "Unit status is required.";
    }

    // If there are no validation errors, insert the unit into the database
    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO units (unit_code, unit_name, description, price, unit_status, image_path) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$unit_code, $unit_name, $description, $price, $unit_status, $image_path]);

        if ($stmt) {
            // Set the success message
            $success_message = "Unit Added Successfully!";
        } else {
            $errors[] = "Failed to add unit. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Unit | Admin Dashboard</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-gray-100">

<div class="flex">
   <!-- Sidebar with fixed positioning -->
   <aside class="fixed top-0 left-0 w-1/5 bg-white text-gray-700 flex flex-col shadow-lg h-full">
            <div class="p-6 flex flex-col items-center">
                <img src="src/fja.png" alt="FJA Apartment Logo" class="h-32 mb-4">
                <div class="w-full h-0.5 bg-green-500"></div>
            </div>
                 <nav class="flex-1 px-4 py-6 space-y-4">
                <a href="admin_dashboard.php" class="flex items-center text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition">
                    <i class="fas fa-home-alt mr-2"><b></i> Dashboard
                </b></a>
                
                <!-- Reports Dropdown -->
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="flex items-center w-full text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition focus:outline-none">
                        <i class="fas fa-file-alt mr-2"></i> Reports
                        <i class="fas fa-chevron-down ml-auto"></i>
                    </button>
                    <div x-show="open" @click.away="open = false" class="mt-2 w-full bg-white shadow-md rounded-lg">
                        <a href="payment_transaction_report.php" class="block px-4 py-2 text-gray-800 hover:bg-green-50 hover:text-green-600 rounded transition">Payment Transaction </a>
                        <a href="transaction_history_report.php" class="block px-4 py-2 text-gray-800 hover:bg-green-50 hover:text-green-600 rounded transition">Transaction History</a>
                        <!-- <a href="total_payment_report.php" class="block px-4 py-2 text-gray-800 hover:bg-green-50 hover:text-green-600 rounded transition">Total Payments </a> -->
                        <a href="visitor_report.php" class="block px-4 py-2 text-gray-800 hover:bg-green-50 hover:text-green-600 rounded transition">Visitor Log</a>

                        <a href="maintenancelist.php" class="block px-4 py-2 text-gray-800 hover:bg-green-50 hover:text-green-600 rounded transition">Maintenance</a>
                    </div>
                </div>

                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="flex items-center w-full text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition focus:outline-none">
                        <i class="fas fa-file-alt mr-2"></i> User
                        <i class="fas fa-chevron-down ml-auto"></i>
                    </button>
                    <div x-show="open" @click.away="open = false" class="mt-2 w-full bg-white shadow-md rounded-lg">
                        <a href="active_users.php" class="flex items-center text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition">
                            <i class="fas fa-user mr-2"></i>Active Users
                        </a>
                        <a href="tenantslist.php" class="flex items-center text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition">
                            <i class="fas fa-user mr-2"></i> List of Tenants
                        </a>

                      
                    </div>
                </div>

                 <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="flex items-center w-full text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition focus:outline-none">
                        <i class="fas fa-house mr-2"></i> Units
                    </button>
                    <div x-show="open" @click.away="open = false" class="mt-2 w-full bg-white shadow-md rounded-lg">
                            <a href="unitlist.php" class="flex items-center text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition">
                    <i class="fas fa-house mr-2"></i> List of Units <!-- Changed to house icon -->
                        </a>
                                   <a href="add_unit.php" class="flex items-center text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition">
                    <i class="fas fa-building mr-2"></i> Add Unit
                </a>

                    </div>
                </div>

                 <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="flex items-center w-full text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition focus:outline-none">
                        <i class="fas fa-file-alt mr-2"></i> Workers
                        <i class="fas fa-chevron-down ml-auto"></i>
                    </button>
                    <div x-show="open" @click.away="open = false" class="mt-2 w-full bg-white shadow-md rounded-lg">
    

                        <a href="workerlist.php" class="flex items-center text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition">
                         <i class="fas fa-users mr-2"></i> List of Workers
                        </a>

                           <a href="add_worker.php" class="flex items-center text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition">
                    <i class="fas fa-user-plus mr-2"></i> Add Worker
                </a>

             


                    </div>
                </div>
                
                <a href="admin_maintenance_review.php" class="flex items-center text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition">
                    <i class="fas fa-list-alt mr-2"></i> Maintenance List
                </a>


            
             


           <a href="qr_checkin.php" class="flex items-center text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition">
                    <i class="fas fa-qrcode mr-2"></i>  QR CODE
                </a>




            </nav>        </aside>

        <!-- Add Alpine.js for interactivity -->
        <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>

    <!-- Main Content -->
    <div class="flex-1 p-10 ml-[20%]">
        <h2 class="text-2xl font-bold mb-4 text-gray-800">Add New Unit</h2>

         <?php if (!empty($errors)): ?>
            <ul class="bg-red-100 text-red-500 p-4 mb-4 rounded">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <!-- Display the success message -->
        <?php if (!empty($success_message)): ?>
            <p class="bg-green-100 text-green-700 p-4 mb-4 rounded">
                <?php echo htmlspecialchars($success_message); ?>
            </p>
        <?php endif; ?>
            <form action="add_unit.php" method="post" enctype="multipart/form-data" class="bg-white p-6 rounded-lg shadow-lg">
                <label for="unit_code" class="block text-gray-700 font-semibold mb-2">Unit Code</label>
                <input type="text" id="unit_code" name="unit_code" value="<?php echo htmlspecialchars($unit_code); ?>" class="w-full p-2 border border-gray-300 rounded mb-4" required>

                <label for="unit_name" class="block text-gray-700 font-semibold mb-2">Unit Name</label>
                <input type="text" id="unit_name" name="unit_name" value="<?php echo htmlspecialchars($unit_name); ?>" class="w-full p-2 border border-gray-300 rounded mb-4" required>

                <label for="description" class="block text-gray-700 font-semibold mb-2">Description</label>
                <textarea id="description" name="description" class="w-full p-2 border border-gray-300 rounded mb-4" required><?php echo htmlspecialchars($description); ?></textarea>

                <label for="price" class="block text-gray-700 font-semibold mb-2">Price</label>
                <input type="number" id="price" name="price" step="0.01" value="<?php echo htmlspecialchars($price); ?>" class="w-full p-2 border border-gray-300 rounded mb-4" required >

                <label for="unit_status" class="block text-gray-700 font-semibold mb-2">Unit Status</label>
                <select id="unit_status" name="unit_status" class="w-full p-2 border border-gray-300 rounded mb-4">
                    <option value="available" <?php if ($unit_status == 'available') echo 'selected'; ?>>Available</option>
                    <option value="occupied" <?php if ($unit_status == 'occupied') echo 'selected'; ?>>Occupied</option>
                    <option value="maintenance" <?php if ($unit_status == 'maintenance') echo 'selected'; ?>>Maintenance</option>
                </select>

                <label for="image" class="block text-gray-700 font-semibold mb-2">Unit Image</label>
                <input type="file" id="image" name="image" accept="image/*" class="w-full p-2 border border-gray-300 rounded mb-4">

                <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">Add Unit</button>
            </form>
    </div>
</div>

</body>
</html>
