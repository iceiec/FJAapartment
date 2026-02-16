<?php
// Start session and include the database connection
session_start();
include 'db.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Check if request_id is set in the URL
if (!isset($_GET['request_id'])) {
    echo "No request selected.";
    exit();
}

// Get the request_id from the URL
$request_id = $_GET['request_id'];

// Fetch the maintenance request details including assigned worker information
$stmt = $conn->prepare("
    SELECT mr.*, u.fname AS user_fname, u.lname AS user_lname, u.email, u.contact_number,
           w.fname AS worker_fname, w.lname AS worker_lname, mr.photo
    FROM maintenance_requests mr
    JOIN users u ON mr.user_Id = u.user_Id
    LEFT JOIN Workers w ON mr.worker_id = w.worker_id
    WHERE mr.id = ?
");
$stmt->execute([$request_id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if the request exists
if (!$request) {
    echo "No request found with ID: " . htmlspecialchars($request_id);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maintenance Request Details</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" type="image/png" href="src/fja.png">
</head>
<body class="bg-gray-100 font-sans leading-normal tracking-normal">

<div class="flex">
    <!-- Sidebar -->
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


            
             


                <!-- QR Code Dropdown -->
            <!-- QR Code Dropdown -->
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" class="flex items-center w-full text-lg text-gray-800 px-4 py-2 hover:bg-green-50 hover:text-green-600 rounded transition focus:outline-none">
                    <i class="fas fa-qrcode mr-2"></i> Generate QR CODE
                    <i class="fas fa-chevron-down ml-auto"></i>
                </button>
                <div x-show="open" @click.away="open = false" class="mt-2 w-full bg-white shadow-md rounded-lg">
                    <a href="qr_checkin.php" class="flex items-center px-4 py-2 text-gray-800 hover:bg-green-50 hover:text-green-600 rounded transition">
                        <i class="fas fa-sign-in-alt mr-2"></i> Check-in
                    </a>
                    <a href="qr_checkout.php" class="flex items-center px-4 py-2 text-gray-800 hover:bg-green-50 hover:text-green-600 rounded transition">
                        <i class="fas fa-sign-out-alt mr-2"></i> Check-out
                    </a>
                </div>
            </div>


            </nav>
        <div class="p-4">
            <a href="logout.php" class="bg-green-500 text-white text-center py-2 px-4 block rounded hover:bg-green-600 transition">
                <i class="fas fa-sign-out-alt mr-2"></i> Logout
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 p-10 ml-[20%]">
        <div class="container mx-auto bg-white shadow-md rounded-lg p-6">
            <h1 class="text-3xl font-bold mb-8 text-gray-800">Maintenance Request Details</h1>

            <!-- Requester Information Section -->
            <div class="mb-6 p-4 bg-gray-50 rounded-lg shadow">
                <!-- <h2 class="text-xl font-semibold text-green-600 mb-4">Requester Information</h2> -->
                <div class="space-y-2">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($request['user_fname'] . ' ' . $request['user_lname']); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($request['email']); ?></p>
                    <p><strong>Contact Number:</strong> <?php echo htmlspecialchars($request['contact_number']); ?></p>
                </div>
            </div>

            <!-- Request Details Section -->
            <div class="mb-6 p-4 bg-gray-50 rounded-lg shadow">
                <!-- <h2 class="text-xl font-semibold text-green-600 mb-4">Request Details</h2> -->
                <div class="space-y-2">
                    <p><strong>Request ID:</strong> <?php echo htmlspecialchars($request['id']); ?></p>
                    <p><strong>Utility Type:</strong> <?php echo htmlspecialchars($request['utility_type']); ?></p>
                    <p><strong>Priority:</strong> <?php echo htmlspecialchars($request['priority']); ?></p>
                    <p><strong>Location:</strong> <?php echo htmlspecialchars($request['location']); ?></p>
                    <p><strong>Description:</strong> <?php echo htmlspecialchars($request['description']); ?></p>
                    <p><strong>Cause:</strong> <?php echo htmlspecialchars($request['cause']); ?></p>
                    <p><strong>Estimated Cost:</strong> <?php echo htmlspecialchars($request['estimated_cost']); ?></p>
                    <p><strong>Status:</strong> <?php echo htmlspecialchars($request['request_status']); ?></p>
                    <p><strong>Access Time:</strong> <?php echo htmlspecialchars($request['access_time']); ?></p>
                    <p><strong>Created At:</strong> <?php echo htmlspecialchars($request['created_at']); ?></p>
                    <p><strong>Updated At:</strong> <?php echo htmlspecialchars($request['updated_at']); ?></p>
                    
<?php if (!empty($request['photo'])): ?>
    <p><strong>Photo:</strong></p>
    <img src="<?php echo htmlspecialchars($request['photo']); ?>" alt="Uploaded Image" class="h-64 w-64 object-cover rounded-lg shadow-md">
<?php else: ?>
    <p><strong>Photo:</strong> No photo uploaded.</p>
<?php endif; ?>

                </div>
            </div>

            <!-- Assigned Worker Section -->
            <div class="mb-6 p-4 bg-gray-50 rounded-lg shadow">
                <h2 class="text-xl font-semibold text-green-600 mb-4">Assigned Worker</h2>
                <?php if ($request['worker_fname'] && $request['worker_lname']): ?>
                    <p><strong>Assigned To:</strong> <?php echo htmlspecialchars($request['worker_fname'] . ' ' . $request['worker_lname']); ?></p>
                <?php else: ?>
                    <p class="text-red-500">No worker assigned yet.</p>
                <?php endif; ?>
            </div>

            <!-- Edit Button -->
            <div class="flex justify-between items-center mt-4">
                <form action="edit_request.php" method="GET">
                    <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($request['id']); ?>">
                    <button type="submit" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition">
                        <i class="fas fa-edit mr-2"></i> Edit
                    </button>
                </form>
                <a href="admin_maintenance_review.php" class="text-green-500 hover:underline">Back to Requests</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
