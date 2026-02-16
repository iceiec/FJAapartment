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

// Handle new maintenance request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tenant_id = $_SESSION['user_id'];
    $description = trim($_POST['description']);
    $location = trim($_POST['location']);
    $utility_type = $_POST['utility_type'];
    $access_time = trim($_POST['access_time']);
    $file_path = null;

    // Handle file upload
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] == 0) {
        $upload_dir = 'uploads/'; // Change to 'uploads/' to match the working version
        $file_tmp = $_FILES['photo']['tmp_name'];
        $file_name = basename($_FILES['photo']['name']);
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];
    
        // Validate file type (only allow images)
        if (in_array($file_ext, $allowed_ext)) {
            // Create the uploads directory if it doesn't exist
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true); // Create folder with write permissions if it doesn't exist
            }
    
            // Generate a unique file name to avoid conflicts
            $new_file_name = uniqid('Maintenance_', true) . '.' . $file_ext;
            $file_path = $upload_dir . $new_file_name;
    
            // Move uploaded file to the target directory
            if (move_uploaded_file($file_tmp, $file_path)) {
                echo "File uploaded successfully: " . htmlspecialchars($file_path);
            } else {
                echo "Error: Failed to upload file.";
            }
        } else {
            echo "Error: Only JPG, JPEG, PNG, and GIF files are allowed.";
        }
    } else {
        echo "File upload failed with error code: " . $_FILES['photo']['error'];
    }
    
    if (!empty($description)) {
        $stmt = $conn->prepare("INSERT INTO maintenance_requests (user_Id, description, location, utility_type, access_time, photo, request_status, created_at) VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->execute([$tenant_id, $description, $location, $utility_type, $access_time, $file_path]);
        $_SESSION['success'] = "Your maintenance request has been submitted successfully!";
        header("Location: tenant_maintenance.php");
        exit();
    }
}

// Fetch and paginate tenant's maintenance requests
$tenant_id = $_SESSION['user_id'];
$items_per_page = 5;
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;

// Count total requests for pagination
$count_stmt = $conn->prepare("SELECT COUNT(*) FROM maintenance_requests WHERE user_Id = ?");
$count_stmt->execute([$tenant_id]);
$total_requests = $count_stmt->fetchColumn();
$total_pages = ceil($total_requests / $items_per_page);
$start_index = ($current_page - 1) * $items_per_page;

// Fetch paginated requests
$stmt = $conn->prepare("SELECT * FROM maintenance_requests WHERE user_Id = ? ORDER BY created_at DESC LIMIT ?, ?");
$stmt->bindParam(1, $tenant_id, PDO::PARAM_INT);
$stmt->bindParam(2, $start_index, PDO::PARAM_INT);
$stmt->bindParam(3, $items_per_page, PDO::PARAM_INT);
$stmt->execute();
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Requests | FJA Apartment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
                    <div class="text-gray-700 text-lg hover:text-green-500">
                        Welcome, <?php echo $tenant_full_name; ?>
                    </div>
                    <div class="border-l border-gray-300 h-6"></div> <!-- Gray divider -->
                    <!-- Right Navigation -->
                    <nav>
                        <ul class="flex space-x-6">
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Home</a></li>
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Features</a></li>
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Inquiries</a></li>
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">FAQs</a></li>
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">About</a></li>
                        </ul>
                    </nav>
                    <div class="border-l border-gray-300 h-6"></div> <!-- Gray divider -->
                    <a class="bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600" href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Section -->
    <div class="container mx-auto px-6 py-8">
        <div class="left-4 mb-4">
            <a href="tenant_dashboard.php" class="flex items-center text-green-500 hover:text-green-600">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-6 w-6 mr-2">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back
            </a>
        </div>

        <div class="bg-white p-4 rounded shadow mt-6 mb-4">
            <h3 class="text-2xl font-semibold mb-4 text-gray-800">Your Previous Maintenance Requests</h3>
            <?php if ($total_requests > 0): ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full bg-white border border-gray-300 shadow-md rounded-lg">
                        <thead class="bg-green-500 text-white">
                            <tr>
                                <th class="border border-gray-300 p-3 text-left">Utility Type</th>
                                <th class="border border-gray-300 p-3 text-left">Location</th>
                                <th class="border border-gray-300 p-3 text-left">Description</th>
                                <th class="border border-gray-300 p-3 text-left">Status</th>
                                <th class="border border-gray-300 p-3 text-left">Created At</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requests as $request): ?>
                                <tr class="hover:bg-gray-100 transition duration-200">
                                    <td class="border border-gray-300 p-2"><?php echo htmlspecialchars($request['utility_type']); ?></td>
                                    <td class="border border-gray-300 p-2"><?php echo htmlspecialchars($request['location']); ?></td>
                                    <td class="border border-gray-300 p-2"><?php echo htmlspecialchars($request['description']); ?></td>
                                    <td class="border border-gray-300 p-2"><?php echo htmlspecialchars($request['request_status']); ?></td>
                                    <td class="border border-gray-300 p-2"><?php echo htmlspecialchars($request['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div><br>
            <?php else: ?>
                <p class="text-gray-700">No maintenance requests submitted yet.</p>
            <?php endif; ?>
        </div>

        <div class="bg-white p-6 rounded shadow mb-6 border border-gray-300">
            <div class="flex items-center mb-4">
                <i class="fas fa-tools mr-2 text-black-500" style="font-size: 24px;"></i>
                <h3 class="text-xl font-semibold">Maintenance Request</h3>
            </div>
            <hr class="border-gray-300 mb-4">
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 text-green-700 p-4 mb-4 text-center rounded">
                    <?php 
                        echo $_SESSION['success']; 
                        unset($_SESSION['success']); // Clear the success message after displaying
                    ?>
                </div>
            <?php endif; ?>
            <form method="POST" action="tenant_maintenance.php" enctype="multipart/form-data" class="rounded space-y-8">
                <fieldset class="border border-gray-300 p-4">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">Request Details</legend>
                    <div class="mb-4">
                        <label for="description" class="block text-gray-700 text-sm font-bold mb-2">Description of the issue:</label>
                        <textarea id="description" name="description" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline"></textarea>
                    </div>
                    <div class="mb-4">
                        <label for="location" class="block text-gray-700 text-sm font-bold mb-2">Location of the issue:</label>
                        <input type="text" id="location" name="location" placeholder="e.g., Kitchen, Bathroom" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    <div class="mb-4">
                        <label for="utility_type" class="block text-gray-700 text-sm font-bold mb-2">Type of Utility:</label>
                        <select id="utility_type" name="utility_type" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                            <option value="Plumbing">Plumbing</option>
                            <option value="Electrical">Electrical</option>
                            <option value="HVAC">HVAC</option>
                            <option value="Carpentry">Carpentry</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label for="access_time" class="block text-gray-700 text-sm font-bold mb-2">Preferred Access Time:</label>
                        <input type="text" id="access_time" name="access_time" required placeholder="e.g., 9 AM - 12 PM" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                    <div class="mb-4">
                        <label for="photo" class="block text-gray-700 text-sm font-bold mb-2">Upload a Photo or Video (Optional):</label>
                        <input type="file" id="photo" name="photo" accept="image/*,video/*" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                </fieldset>
                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded focus:outline-none focus:shadow-outline">Submit Request</button>
            </form>
        </div>
    </div>

    <!-- Footer Section -->
    <footer class="bg-white text-center py-4 border-t border-gray-300">
        <p class="text-gray-700">&copy; 2024 FJA Apartments. All rights reserved.</p>
    </footer>

</body>
</html>