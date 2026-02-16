<?php
session_start();

// Check if the user is logged in and has the 'admin' role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Include the database connection file
include 'db.php';

// Initialize the filterUserId, startDate, endDate, and pagination variables
$filterUserId = '';
$startDate = '';
$endDate = '';
$limit = 5; // Set the limit of users per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Get the current page number, default to 1
$offset = ($page - 1) * $limit; // Calculate the offset for SQL

// Check for filters submitted via POST
if (isset($_POST['filter_user_id'])) {
    $filterUserId = $_POST['filter_user_id'];
}
if (isset($_POST['start_date'])) {
    $startDate = $_POST['start_date'];
}
if (isset($_POST['end_date'])) {
    $endDate = $_POST['end_date'];
}

// Fetch active non-admin users from the database with optional filtering
$activeUsersQuery = "SELECT user_id, fname, lname, email, contact_number, status, created_at FROM users WHERE role != 'admin'";

// Apply User ID filter if provided
if (!empty($filterUserId)) {
    $activeUsersQuery .= " AND user_id = :filter_user_id";
}

// Apply date filtering if both start and end dates are provided
if (!empty($startDate) && !empty($endDate)) {
    $activeUsersQuery .= " AND created_at BETWEEN :start_date AND :end_date";
}

$activeUsersQuery .= " LIMIT :limit OFFSET :offset"; // Add LIMIT and OFFSET for pagination

try {
    $stmt = $conn->prepare($activeUsersQuery);
    if (!empty($filterUserId)) {
        $stmt->bindParam(':filter_user_id', $filterUserId);
    }
    if (!empty($startDate) && !empty($endDate)) {
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
    }
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $activeUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}

// Get total number of non-admin users for pagination
$totalUsersQuery = "SELECT COUNT(*) FROM users WHERE role != 'admin'";
if (!empty($filterUserId)) {
    $totalUsersQuery .= " AND user_id = :filter_user_id";
}
if (!empty($startDate) && !empty($endDate)) {
    $totalUsersQuery .= " AND created_at BETWEEN :start_date AND :end_date";
}

try {
    $stmt = $conn->prepare($totalUsersQuery);
    if (!empty($filterUserId)) {
        $stmt->bindParam(':filter_user_id', $filterUserId);
    }
    if (!empty($startDate) && !empty($endDate)) {
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
    }
    $stmt->execute();
    $totalUsers = $stmt->fetchColumn();
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}

$totalPages = ceil($totalUsers / $limit); // Calculate total number of pages

// Handle the status change (Enable/Disable user)
if (isset($_POST['change_status'])) {
    $user_id = $_POST['user_id'];
    $new_status = $_POST['new_status'];

    $updateStatusQuery = "UPDATE users SET status = :new_status WHERE user_id = :user_id";
    $stmt = $conn->prepare($updateStatusQuery);
    $stmt->bindParam(':new_status', $new_status);
    $stmt->bindParam(':user_id', $user_id);
    
    if ($stmt->execute()) {
        header("Location: active_users.php?page=$page"); // Refresh the page after update
        exit();
    } else {
        echo "Error updating user status.";
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        th, td {
            text-align: center;
            font-weight: bold; /* Added bold styling */
        }
    </style>
</head>
<body class="bg-gray-100">

    <div class="flex">
        <!-- Sidebar code (unchanged) -->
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

        <!-- Main Content -->
        <div class="flex-1 p-10 ml-[20%]">
            <h1 class="text-2xl font-bold mb-8 text-gray-800">USER LIST</h1>

            <!-- Filtering Form -->
                <form method="POST" class="mb-6 flex items-center space-x-4">
            <label for="filter_user_id" class="block text-lg font-medium text-gray-700">Filter by User ID:</label>
            <input type="text" name="filter_user_id" id="filter_user_id" class="mt-1 p-2 border border-gray-300 rounded-md" placeholder="Enter User ID" value="<?php echo htmlspecialchars($filterUserId); ?>">

            <label for="start_date" class="block text-lg font-medium text-gray-700">Start Date:</label>
            <input type="date" name="start_date" id="start_date" class="mt-1 p-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($startDate); ?>">

            <label for="end_date" class="block text-lg font-medium text-gray-700">End Date:</label>
            <input type="date" name="end_date" id="end_date" class="mt-1 p-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($endDate); ?>">

            <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition">Filter</button>
            <a href="active_users.php" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600 transition">Clear Filter</a>
        </form>

            <!-- Table for displaying tenant list -->
            <div class="overflow-x-auto bg-white shadow-md rounded-lg">
                <?php if (count($activeUsers) > 0): ?>
                    <table class="min-w-full bg-white">
                        <thead>
                    <tr class="w-full bg-gray-200 text-gray-700 uppercase text-sm leading-normal">
                                <th class="py-3 px-6">User ID</th>
                                <th class="py-3 px-6">First Name</th>
                                <th class="py-3 px-6">Last Name</th>
                                <th class="py-3 px-6">Email</th>
                                <th class="py-3 px-6">Contact Number</th>
                                <th class="py-2 px-6">Created At</th>
                                <th class="py-3 px-6">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activeUsers as $user): ?>
                                <tr>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($user['user_id']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($user['fname']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($user['lname']); ?></td>
                                    <td class="py-2 px-4 border-b border-gray-300 text-gray-800"><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($user['contact_number']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($user['created_at']); ?></td>
                                    <td class="py-3 px-6">
                                        <form action="active_users.php" method="POST">
                                            <input type="hidden" name="user_id" value="<?php echo $user['user_id']; ?>">
                                            <?php if ($user['status'] == 1): ?>
                                                <button type="submit" name="change_status" value="disable" class="bg-red-500 text-white px-4 py-2 rounded">Disable</button>
                                                <input type="hidden" name="new_status" value="2">
                                            <?php else: ?>
                                                <button type="submit" name="change_status" value="enable" class="bg-green-500 text-white px-4 py-2 rounded">Enable</button>
                                                <input type="hidden" name="new_status" value="1">
                                            <?php endif; ?>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
            <?php endif; ?>
   <!-- Pagination Links -->
            <!-- Pagination Links -->


        </div>
        <!-- Pagination Links -->
<div class="pagination py-4 flex justify-center items-center">
    <?php if ($page > 1): ?>
        <a href="active_users.php?page=<?php echo $page - 1; ?>" class="previous px-4 py-2 bg-gray-500 text-white rounded mr-2 hover:bg-gray-600">Previous</a>
    <?php endif; ?>

    <!-- Display current page -->

    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="active_users.php?page=<?php echo $i; ?>" class="px-4 py-2 <?php echo $i == $page ? 'bg-green-500' : 'bg-gray-500'; ?> text-white rounded mr-2 hover:bg-gray-600"><?php echo $i; ?></a>
    <?php endfor; ?>

    <?php if ($page < $totalPages): ?>
        <a href="active_users.php?page=<?php echo $page + 1; ?>" class="next px-4 py-2 bg-gray-500 text-white rounded ml-2 hover:bg-gray-600">Next</a>
    <?php endif; ?>
</div>

    </div>
    <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>

</body>
</html>








