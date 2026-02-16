<?php
// Start the session and include the database connection
session_start();
include 'db.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Initialize the search request ID variable
$search_id = isset($_GET['search_id']) ? $_GET['search_id'] : '';

// Fetch all pending or approved maintenance requests with user information
// Fetch all pending maintenance requests without assigned workers or approved requests
$stmt = $conn->prepare("SELECT mr.id, u.fname AS requester_fname, u.lname AS requester_lname, 
                        mr.priority, mr.utility_type, mr.location, mr.description, 
                        mr.request_status, w.fname AS worker_fname, w.lname AS worker_lname
                        FROM maintenance_requests mr
                        JOIN users u ON mr.user_Id = u.user_Id
                        LEFT JOIN workers w ON mr.worker_id = w.worker_id
                        WHERE (mr.request_status = 'pending' OR (mr.request_status = 'approved' AND mr.worker_id IS NULL))
                        AND (mr.id LIKE ?)");
$stmt->execute(['%' . $search_id . '%']);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle admin approval form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_request'])) {
        $request_id = $_POST['request_id'];

        // Update the maintenance request status to 'approved'
        $stmt = $conn->prepare("UPDATE maintenance_requests SET request_status = 'approved', updated_at = NOW() WHERE id = ?");
        $stmt->execute([$request_id]);

        // Redirect to avoid form resubmission
        header("Location: admin_maintenance_review.php?success=1");
        exit();
    }

    if (isset($_POST['assign_request'])) {
        $request_id = $_POST['request_id'];
        $assigned_to = $_POST['assigned_to']; // Assigned user ID from hidden input

        // Update the maintenance request to assign it to a worker/admin
        $stmt = $conn->prepare("UPDATE maintenance_requests SET assigned_to = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$assigned_to, $request_id]);

        // Redirect to avoid form resubmission
        header("Location: admin_maintenance_review.php?assigned=1");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Maintenance Review</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="icon" type="image/png" href="src/fja.png">
    <script>
        // Function to check the request status before allowing the form to submit
        function checkStatus(requestId, status) {
            if (status === 'Pending') {
                alert('Error: You cannot assign a worker for a pending request.');
                return false;
            } else if (status === 'Approved') {
                document.getElementById('assignForm-' + requestId).submit();
            }
        }
    </script>
    <style>
        th, td{
            text-align: center;
        }
    </style>
</head>
<body class="bg-gray-100">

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
                    <i class="fas fa-list-alt mr-2"></i><b> Maintenance List
                </b></a>


            
             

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

    <!-- Main Content -->
    <div class="flex-1 p-10 ml-[20%]">
        <h1 class="text-2xl font-semibold mb-6 text-green-600">Pending Maintenance Requests</h1>


  <!-- Search Form -->
        <form action="admin_maintenance_review.php" method="GET" class="mb-4">
            <input type="text" name="search_id" value="<?php echo htmlspecialchars($search_id); ?>" placeholder="Enter Request ID" class="border border-gray-300 p-2 rounded">
            <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded hover:bg-green-600">Search</button>
        </form>



        <!-- Display success message -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 text-green-700 p-4 mb-4 text-center rounded">
                <?php 
                    echo $_SESSION['success']; 
                    unset($_SESSION['success']); // Clear the success message after displaying
                ?>
            </div>
        <?php endif; ?>

        <?php if (count($requests) > 0): ?>
            <table class="table-auto w-full bg-white shadow-lg rounded-lg overflow-hidden">
                <thead>
                    <tr class="w-full bg-gray-200 text-gray-700 uppercase text-sm leading-normal">
                        <th class="py-3 px-6">Request ID</th>
                        <th class="py-3 px-6">Requester Name</th>
                        <th class="py-3 px-6">Assigned Worker</th>
                        <th class="py-3 px-6">Utility Type</th>
                        <th class="py-3 px-6">Location</th>
                        <th class="py-3 px-6">Description</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $request): ?>
                        <tr class="hover:bg-gray-100">
                            <td class="px-4 py-2 border-b"><?php echo htmlspecialchars($request['id']); ?></td>
                            <td class="px-4 py-2 border-b"><?php echo htmlspecialchars($request['requester_fname'] . ' ' . $request['requester_lname']); ?></td>
                            <td class="px-4 py-2 border-b"><?php echo htmlspecialchars($request['worker_fname'] . ' ' . $request['worker_lname']); ?></td>
                            <td class="px-4 py-2 border-b"><?php echo htmlspecialchars($request['utility_type']); ?></td>
                            <td class="px-4 py-2 border-b"><?php echo htmlspecialchars($request['location']); ?></td>
                            <td class="px-4 py-2 border-b"><?php echo htmlspecialchars($request['description']); ?></td>
                            <td class="px-4 py-2 border-b"><?php echo htmlspecialchars($request['request_status']); ?></td>
                            <td class="px-4 py-2 border-b">
                                <div class="flex space-x-2">
                                    <!-- View Details Button -->
                                    <form action="view_request_details.php" method="GET">
                                        <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($request['id']); ?>">
                                        <button class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition"><i class="fas fa-eye"></i></button>
                                    </form>

                                    <!-- Approve Button -->
                                    <form action="admin_maintenance_review.php" method="POST">
                                        <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($request['id']); ?>">
                                        <button class="bg-green-500 text-white px-3 py-1 rounded hover:bg-green-600 transition" name="approve_request"><i class="fas fa-check"></i></button>
                                    </form>

                                    <!-- Assign Worker Button with JavaScript -->
                                    <form id="assignForm-<?php echo htmlspecialchars($request['id']); ?>" action="assign_worker.php" method="GET">
                                        <input type="hidden" name="request_id" value="<?php echo htmlspecialchars($request['id']); ?>">
                                        <button class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600 transition" type="button" onclick="checkStatus('<?php echo htmlspecialchars($request['id']); ?>', '<?php echo htmlspecialchars($request['request_status']); ?>')">
                                            <i class="fas fa-user-plus"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
