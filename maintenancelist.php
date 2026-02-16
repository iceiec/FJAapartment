<?php
// Include the database connection file
include 'db.php';

// Initialize filter and pagination variables
$filterUserId = "";
$filterMaintenanceId = "";
$startDate = "";
$endDate = "";
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 7; // Number of records per page
$offset = ($page - 1) * $limit;

// Check if the filter form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $filterUserId = isset($_POST['filter_user_id']) ? trim($_POST['filter_user_id']) : "";
    $filterMaintenanceId = isset($_POST['filter_maintenance_id']) ? trim($_POST['filter_maintenance_id']) : "";
    $startDate = isset($_POST['start_date']) ? $_POST['start_date'] : "";
    $endDate = isset($_POST['end_date']) ? $_POST['end_date'] : "";
}

// Prepare the query with filtering
try {
    $query = "SELECT * FROM maintenance_requests WHERE 1=1";

    if ($filterUserId !== "") {
        $query .= " AND user_id = :user_id";
    }
    if ($filterMaintenanceId !== "") {
        $query .= " AND id = :maintenance_id";
    }
    if ($startDate !== "" && $endDate !== "") {
        $query .= " AND created_at BETWEEN :start_date AND :end_date";
    }

    $query .= " LIMIT :limit OFFSET :offset";
    $stmt = $conn->prepare($query);

    // Bind parameters
    if ($filterUserId !== "") {
        $stmt->bindParam(':user_id', $filterUserId, PDO::PARAM_INT);
    }
    if ($filterMaintenanceId !== "") {
        $stmt->bindParam(':maintenance_id', $filterMaintenanceId, PDO::PARAM_INT);
    }
    if ($startDate !== "" && $endDate !== "") {
        $stmt->bindParam(':start_date', $startDate);
        $stmt->bindParam(':end_date', $endDate);
    }

    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);

    // Execute the query
    $stmt->execute();
    $maintenanceRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Count total records for pagination
    $countQuery = "SELECT COUNT(*) as total FROM maintenance_requests WHERE 1=1";

    if ($filterUserId !== "") {
        $countQuery .= " AND user_id = :user_id";
    }
    if ($filterMaintenanceId !== "") {
        $countQuery .= " AND id = :maintenance_id";
    }
    if ($startDate !== "" && $endDate !== "") {
        $countQuery .= " AND created_at BETWEEN :start_date AND :end_date";
    }

    $countStmt = $conn->prepare($countQuery);

    if ($filterUserId !== "") {
        $countStmt->bindParam(':user_id', $filterUserId, PDO::PARAM_INT);
    }
    if ($filterMaintenanceId !== "") {
        $countStmt->bindParam(':maintenance_id', $filterMaintenanceId, PDO::PARAM_INT);
    }
    if ($startDate !== "" && $endDate !== "") {
        $countStmt->bindParam(':start_date', $startDate);
        $countStmt->bindParam(':end_date', $endDate);
    }

    $countStmt->execute();
    $total = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($total / $limit);

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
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

                                     <a href="audittrail.php" class="block px-4 py-2 text-gray-800 hover:bg-green-50 hover:text-green-600 rounded transition">Audit Trail</a>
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
            <h1 class="text-2xl font-bold mb-8 text-gray-800">Maintenance Requests</h1>

            <!-- Search Bar -->
                <form method="POST" class="mb-6 flex items-center space-x-4">
                <label for="filter_user_id" class="block text-lg font-medium text-gray-700">User ID:</label>
                <input type="text" name="filter_user_id" id="filter_user_id" class="mt-1 p-2 border border-gray-300 rounded-md" placeholder="Enter User ID" value="<?php echo htmlspecialchars($filterUserId); ?>">
                
                <label for="filter_maintenance_id" class="block text-lg font-medium text-gray-700">Maintenance ID:</label>
                <input type="text" name="filter_maintenance_id" id="filter_maintenance_id" class="mt-1 p-2 border border-gray-300 rounded-md" placeholder="Enter Maintenance ID" value="<?php echo htmlspecialchars($filterMaintenanceId); ?>">
                
                <label for="start_date" class="block text-lg font-medium text-gray-700">Start:</label>
                <input type="date" name="start_date" id="start_date" class="mt-1 p-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($startDate); ?>">
                
                <label for="end_date" class="block text-lg font-medium text-gray-700">End:</label>
                <input type="date" name="end_date" id="end_date" class="mt-1 p-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($endDate); ?>">
                
                <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition">Filter</button>
                <a href="maintenancelist.php" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600 transition">Reset</a>
            </form>

            <!-- Table for displaying maintenance requests -->
            <table class="min-w-full bg-white shadow-md rounded-lg overflow-hidden">
                <thead class="bg-green-500 text-white">
                    <tr class="w-full bg-gray-200 text-gray-700 uppercase text-sm leading-normal">
                        <th class="py-3 px-6">ID</th>
                        <th class="py-3 px-6">User ID</th>
                        <th class="py-3 px-6">Utility Type</th>
                        <th class="py-3 px-6">Location</th>
                        <th class="py-3 px-6">Description</th>
                        <th class="py-3 px-6">Status</th>
                        <th class="py-3 px-6">Created At</th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 text-sm font-light">
                    <?php foreach ($maintenanceRequests as $request): ?>
                        <tr class="border-b border-gray-200 hover:bg-gray-100">
                            <td class="py-3 px-6"><?php echo htmlspecialchars($request['id']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($request['user_Id']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($request['utility_type']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($request['location']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($request['description']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($request['request_status']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($request['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
               <div class="mt-6">
                    <nav class="flex justify-center">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&filter_user_id=<?php echo htmlspecialchars($filterUserId); ?>&filter_maintenance_id=<?php echo htmlspecialchars($filterMaintenanceId); ?>&start_date=<?php echo htmlspecialchars($startDate); ?>&end_date=<?php echo htmlspecialchars($endDate); ?>" class="px-4 py-2 bg-gray-500 text-white rounded mr-2 hover:bg-gray-600">Previous</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&filter_user_id=<?php echo htmlspecialchars($filterUserId); ?>&filter_maintenance_id=<?php echo htmlspecialchars($filterMaintenanceId); ?>&start_date=<?php echo htmlspecialchars($startDate); ?>&end_date=<?php echo htmlspecialchars($endDate); ?>" class="px-4 py-2 <?php echo $i == $page ? 'bg-green-500' : 'bg-gray-500'; ?> text-white rounded mr-2 hover:bg-gray-600"><?php echo $i; ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&filter_user_id=<?php echo htmlspecialchars($filterUserId); ?>&filter_maintenance_id=<?php echo htmlspecialchars($filterMaintenanceId); ?>&start_date=<?php echo htmlspecialchars($startDate); ?>&end_date=<?php echo htmlspecialchars($endDate); ?>" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600">Next</a>
                        <?php endif; ?>
                    </nav>
                     <a href="maintenancelist_pdf.php" 
    class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition:">Download PDF</a>
                </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>
</body>
</html>
