<?php
session_start();
include 'db.php';

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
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

// Fetch user details
$stmt = $conn->prepare("SELECT * FROM users WHERE user_Id = :user_id");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo "User not found.";
    exit();
}

// Fetch lease agreement details for the tenant
$lease_stmt = $conn->prepare("SELECT * FROM transactions WHERE user_Id = :user_id AND status = 'completed'");
$lease_stmt->bindParam(':user_id', $_SESSION['user_id']);
$lease_stmt->execute();
$leases = $lease_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        function enableEditContactNumber() {
            // Enable contact number editing
            document.getElementById('contact_number').disabled = false;
            document.getElementById('contact_number').focus();

            // Enable civil status dropdown for editing
            document.getElementById('civil_status').disabled = false;

            // Show the save button
            document.getElementById('save_button').classList.remove('hidden-button');
            
            // Hide the edit button
            document.getElementById('edit_button').classList.add('hidden-button');
        }
    </script>
    <style>
        .hidden-button {
            visibility: hidden;
            position: absolute;
            pointer-events: none;
        }
    </style>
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
                            <li><a href="tenant_dashboard.php" class="text-lg text-gray-700 hover:text-green-500">Home</a></li>
                            <li><a href="tenant_checklist.php" class="text-lg text-gray-700 hover:text-green-500">Units</a></li>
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

    <!-- Main Section -->
    <div class="container mx-auto px-6 py-8">

        <!-- Application Form -->
        <form action="update_profile.php" method="POST" class="rounded space-y-8">

            <!-- Back Button -->
            <div class="left-4">
                <a href="tenant_dashboard.php" class="flex items-center text-green-500 hover:text-green-600">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-6 w-6 mr-2">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            <!-- Tenant Information -->
            <div class="bg-white p-6 rounded shadow mb-6 border border-gray-300">

                <div class="flex items-center mb-4">
                    <i class="fas fa-user mr-2 text-black-500" style="font-size: 24px;"></i>
                    <h3 class="text-xl font-semibold">Basic Information</h3>
                </div>
                <hr class="border-gray-300 mb-4">

                <!-- Display success message -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="bg-green-100 text-green-700 p-4 mb-4 text-center rounded">
                        <?php 
                            echo $_SESSION['success']; 
                            unset($_SESSION['success']); // Clear the success message after displaying
                        ?>
                    </div>
                    <hr class="border-gray-300 mb-4">
                <?php endif; ?>
                
                <!-- Profile Picture and Full Name -->
                <div class="flex flex-col items-center space-y-4">
                    <!-- Profile Picture -->
                    <div class="flex justify-center">
                        <img src="path_to_profile_picture.jpg" alt="Tenant Profile Picture" class="rounded-full h-44 w-44 object-cover border-2 border-green-500 mt-3">
                    </div>

                    <!-- Full Name and Contact Details -->
                    <div class="py-2 text-center">
                        <h2 class="text-3xl font-semibold"><?php echo htmlspecialchars($user['fname']) . ' ' . htmlspecialchars($user['lname']); ?></h2>
                        
                        <!-- Contact Details -->
                        <p class="text-base text-gray-700 mt-1"><?php echo htmlspecialchars($user['contact_number']); ?></p>
                        <p class="text-base text-gray-700 mt-1"><?php echo htmlspecialchars($user['email']); ?></p>
                    </div>
                </div>

                <!-- Fieldset for Tenant Information -->
                <fieldset class="border border-gray-300 p-4 mt-6">
                    <legend class="text-lg font-semibold flex items-center">
                        <i class="fas fa-info-circle mr-2"></i>Account Details
                    </legend>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="font-semibold block mb-1">First Name:</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['fname']); ?>" class="w-full p-2 border rounded" disabled>
                        </div>
                        <div>
                            <label class="font-semibold block mb-1">Last Name:</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['lname']); ?>" class="w-full p-2 border rounded" disabled>
                        </div>
                        <div>
                            <label class="font-semibold block mb-1">Email:</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['email']); ?>" class="w-full p-2 border rounded" disabled>
                        </div>
                        <div>
                            <label class="font-semibold block mb-1">Contact Number:</label>
                            <input id="contact_number" name="contact_number" type="text" value="<?php echo htmlspecialchars($user['contact_number']); ?>" class="w-full p-2 border rounded" disabled>
                        </div>
                        <div>
                            <label class="font-semibold block mb-1">Gender:</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['gender']); ?>" class="w-full p-2 border rounded" disabled>
                        </div>
                        <div>
                            <label class="font-semibold block mb-1">Civil Status:</label>
                            <select id="civil_status" name="civil_status" class="w-full p-2 border rounded" disabled>
                                <option value="Single" <?php echo $user['civil_status'] == 'Single' ? 'selected' : ''; ?>>Single</option>
                                <option value="Married" <?php echo $user['civil_status'] == 'Married' ? 'selected' : ''; ?>>Married</option>
                                <option value="Divorced" <?php echo $user['civil_status'] == 'Divorced' ? 'selected' : ''; ?>>Divorced</option>
                                <option value="Widowed" <?php echo $user['civil_status'] == 'Widowed' ? 'selected' : ''; ?>>Widowed</option>
                                <option value="Separated" <?php echo $user['civil_status'] == 'Separated' ? 'selected' : ''; ?>>Separated</option>
                            </select>
                        </div>
                        <div>
                            <label class="font-semibold block mb-1">Nationality:</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['nationality']); ?>" class="w-full p-2 border rounded" disabled>
                        </div>
                        <div>
                            <label class="font-semibold block mb-1">Date of Birth:</label>
                            <input type="text" value="<?php echo htmlspecialchars(date("d-m-Y", strtotime($user['dob']))); ?>" class="w-full p-2 border rounded" disabled>
                        </div>
                        <div>
                            <label class="font-semibold block mb-1">Role:</label>
                            <input type="text" value="<?php echo htmlspecialchars($user['role']); ?>" class="w-full p-2 border rounded" disabled>
                        </div>
                        <div>
                            <label class="font-semibold block mb-1">Account Created:</label>
                            <input type="text" value="<?php echo htmlspecialchars(date("d-m-Y", strtotime($user['created_at']))); ?>" class="w-full p-2 border rounded" disabled>
                        </div>
                    </div>
                </fieldset>
            </div>

            <!-- Display Lease Agreements -->
            <div class="bg-white p-6 rounded shadow mb-6 border border-gray-300">
                <div class="flex items-center mb-4">
                    <i class="fas fa-file-alt mr-2 text-black-500" style="font-size: 24px;"></i>
                    <h3 class="text-xl font-semibold">Lease Agreements</h3>
                </div>
                <hr class="border-gray-300 mb-4">
                
                <?php if (empty($leases)): ?>
                    <p>No lease agreements found.</p>
                <?php else: ?>
                    <ul class="space-y-4">
                        <?php foreach ($leases as $lease): ?>
                            <li class="border p-4 rounded shadow">
                                <h4 class="font-semibold">Unit Code: <?php echo htmlspecialchars($lease['unit_code']); ?></h4>
                                <p>Total Amount: <?php echo htmlspecialchars($lease['transaction_total']); ?> PHP</p>
                                <p>Contract Range: <?php echo htmlspecialchars($lease['contract_range']); ?> months</p>
                                <a href="generate_lease.php?transaction_id=<?php echo htmlspecialchars($lease['transaction_Id']); ?>" class="text-blue-500 underline">Download Lease Agreement</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- Edit Profile and Change Password Buttons -->
            <div class="flex space-x-4 justify-center">
                <!-- Edit Profile Button -->
                <button type="button" id="edit_button" onclick="enableEditContactNumber()" class="bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Edit Profile
                </button>
                <!-- Save Changes Button (Initially Invisible and Not Clickable) -->
                <button type="submit" id="save_button" class="hidden-button bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Save Changes
                </button>
                <!-- Change Password Link -->
                <a href="request_otp.php" class="bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Change Password
                </a>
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
