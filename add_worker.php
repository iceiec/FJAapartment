<?php
session_start();

// Check if the user is logged in and has the 'admin' role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include 'db.php';

$errors = [];
$success_message = ''; // Variable to store the success message

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect data from the form
    $lname = $_POST['lname'];
    $fname = $_POST['fname'];
    $mname = $_POST['mname'];
    $phone = $_POST['phone'];
    $specialization = $_POST['specialization'];

    // Check for duplicate phone number
    $checkSql = "SELECT COUNT(*) FROM Workers WHERE phone = :phone";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bindParam(':phone', $phone);
    $checkStmt->execute();
    $phoneCount = $checkStmt->fetchColumn();

    if ($phoneCount > 0) {
        $errors[] = "The phone number is already in use. Please use a different number.</div>";
    } else {
        // Handle file upload
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
            $photo = $_FILES['photo'];
            $target_dir = "uploads/"; // Directory where you want to save the photo
            $target_file = $target_dir . basename($photo["name"]);
            $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

            // Validate file type (only allow images)
            $valid_extensions = ["jpg", "jpeg", "png", "gif"];
            if (in_array($imageFileType, $valid_extensions)) {
                // Move uploaded file to the target directory
                if (move_uploaded_file($photo["tmp_name"], $target_file)) {
                    // File upload successful
                    // Prepare SQL query to insert the worker into the database
                    $sql = "INSERT INTO Workers (lname, fname, mname, phone, specialization, photo) 
                            VALUES (:lname, :fname, :mname, :phone, :specialization, :photo)";

                    // Prepare the statement
                    $stmt = $conn->prepare($sql);

                    // Bind the parameters to the query
                    $stmt->bindParam(':lname', $lname);
                    $stmt->bindParam(':fname', $fname);
                    $stmt->bindParam(':mname', $mname);
                    $stmt->bindParam(':phone', $phone);
                    $stmt->bindParam(':specialization', $specialization);
                    $stmt->bindParam(':photo', $target_file); // Save the file path

                    // Execute the query
                    if ($stmt->execute()) {
                        $success_message = "Worker Added Successfully!";
                    }
                } else {
                    $errors[]  = "Error uploading photo.</div>";
                }
            } else {
                $errors[] = "Invalid file type. Only JPG, JPEG, PNG, and GIF are allowed.</div>";
            }
        } else {
            $errors[] = "Please upload a profile picture.</div>";
        }
    }
}
?>

<!-- Remaining HTML Code -->

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Worker | Admin Dashboard</title>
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



            </nav>
             <div class="p-4">
                <a href="logout.php" class="bg-green-500 text-white text-center py-2 px-4 block rounded hover:bg-green-600 transition">
                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                </a>
            </div>
        </aside>

        <!-- Add Alpine.js for interactivity -->
        <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>

    <!-- Main Content -->
    <div class="flex-1 p-10 ml-[20%]">
        <h2 class="text-2xl font-bold mb-4 text-gray-800">Add Worker</h2>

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


        <!-- Form for adding a worker with file upload for profile picture -->
        <form action="add_worker.php" method="post" enctype="multipart/form-data" class="bg-white p-6 rounded-lg shadow-lg">
            <label for="lname" class="block text-gray-700 font-semibold mb-2">Last Name</label>
            <input type="text" id="lname" name="lname" required class="w-full p-2 border border-gray-300 rounded mb-4" required pattern="^[a-zA-Z\s.]+$">

            <label for="fname" class="block text-gray-700 font-semibold mb-2">First Name</label>
            <input type="text" id="fname" name="fname" required class="w-full p-2 border border-gray-300 rounded mb-4" required pattern="^[a-zA-Z\s.]+$">

            <label for="mname" class="block text-gray-700 font-semibold mb-2">Middle Name</label>
            <input type="text" id="mname" name="mname" class="w-full p-2 border border-gray-300 rounded mb-4" required pattern="^[a-zA-Z\s.]+$">

            <label for="phone" class="block text-gray-700 font-semibold mb-2">Phone Number</label>
            <input type="text" id="phone" name="phone" required class="w-full p-2 border border-gray-300 rounded mb-4" required pattern="09\d{9}" title="follow this format 09XXXXXXXXX">

           <!-- Specialization Dropdown -->
            <label for="specialization" class="block text-gray-700 font-semibold mb-2">Specialization</label>
            <select id="specialization" name="specialization" required class="w-full p-2 border border-gray-300 rounded mb-4" required>
                <option value="">Select Specialization</option>
                <option value="Electrician">Electrician</option>
                <option value="Plumber">Plumber</option>
                <option value="Carpenter">Carpenter</option>
                <option value="Painter">Painter</option>
                <option value="Gardener">Gardener</option>
                <option value="Security">Security</option>
                <option value="Cleaner">Cleaner</option>
                <option value="Technician">Technician</option>
                <!-- Add more specializations as needed -->
            </select>


            <label for="photo" class="block text-gray-700 font-semibold mb-2">Profile Picture</label>
            <input type="file" id="photo" name="photo" accept="image/*" required class="w-full p-2 border border-gray-300 rounded mb-4">

            <button type="submit" name="submit" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">Add Worker</button>
        </form>
    </div>
</div>

</body>
</html>
