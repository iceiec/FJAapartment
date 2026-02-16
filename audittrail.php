<?php
session_start();

// Check if the user is logged in and has the 'admin' role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Include the database connection file
include 'db.php';

// Initialize filter variables
$filterId = '';
$filterUserId = ''; // Added variable for user ID filter
$filterStartDate = '';
$filterEndDate = '';

// Pagination variables
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Get the current page number, default to 1
$limit = 15; // Number of records per page
$offset = ($page - 1) * $limit; // Calculate the offset

// Prepare SQL query with or without filter based on the request method
$sql = "SELECT * FROM audit_log WHERE 1=1";

// Check if filter is set and append to the query
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST['filter_id'])) {
        $filterId = $_POST['filter_id'];
        $sql .= " AND id = :id"; // Append the id filter
    }

    if (!empty($_POST['filter_user_id'])) { // Check if user ID filter is set
        $filterUserId = $_POST['filter_user_id'];
        $sql .= " AND user_id = :user_id"; // Append the user ID filter
    }

    if (!empty($_POST['start_date']) && !empty($_POST['end_date'])) {
        $filterStartDate = $_POST['start_date'];
        $filterEndDate = $_POST['end_date'];
        $sql .= " AND timestamp BETWEEN :startDate AND :endDate"; // Append the date range filter
    }
}

// Finalize the SQL query with order and pagination
$sql .= " ORDER BY timestamp DESC LIMIT :limit OFFSET :offset";

// Prepare and execute the query
$stmt = $conn->prepare($sql);
if (!empty($filterId)) {
    $stmt->bindValue('id', $filterId, PDO::PARAM_STR); // Use exact matching
}
if (!empty($filterUserId)) { // Bind the user ID filter
    $stmt->bindValue('user_id', $filterUserId, PDO::PARAM_STR);
}
if (!empty($filterStartDate) && !empty($filterEndDate)) {
    $stmt->bindValue('startDate', $filterStartDate, PDO::PARAM_STR); // Bind start date
    $stmt->bindValue('endDate', $filterEndDate, PDO::PARAM_STR); // Bind end date
}
$stmt->bindValue('limit', $limit, PDO::PARAM_INT); // Set limit
$stmt->bindValue('offset', $offset, PDO::PARAM_INT); // Set offset
$stmt->execute();

// Fetch all results
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total records for pagination
$countSql = "SELECT COUNT(*) FROM audit_log WHERE 1=1";
if (!empty($filterId)) {
    $countSql .= " AND id = :id";
}
if (!empty($filterUserId)) {
    $countSql .= " AND user_id = :user_id"; // Add user ID filter to count query
}
if (!empty($filterStartDate) && !empty($filterEndDate)) {
    $countSql .= " AND timestamp BETWEEN :startDate AND :endDate";
}

$countStmt = $conn->prepare($countSql);
if (!empty($filterId)) {
    $countStmt->bindValue('id', $filterId, PDO::PARAM_STR);
}
if (!empty($filterUserId)) {
    $countStmt->bindValue('user_id', $filterUserId, PDO::PARAM_STR);
}
if (!empty($filterStartDate) && !empty($filterEndDate)) {
    $countStmt->bindValue('startDate', $filterStartDate, PDO::PARAM_STR);
    $countStmt->bindValue('endDate', $filterEndDate, PDO::PARAM_STR);
}
$countStmt->execute();
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit); // Calculate total pages
?><!DOCTYPE html>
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


            
             


                <!-- QR Code Dropdown -->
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
        <h1 class="text-2xl font-bold mb-8 text-gray-800">Audit Log Report</h1>

  <form method="POST" class="mb-6">
                <div class="flex items-center space-x-4">
            <label for="filter_id" class="font-semibold text-gray-700">Audit ID:</label>
                    <input type="text" name="filter_id" value="<?php echo htmlspecialchars($filterId); ?>" placeholder="Filter by ID" class="p-2 border rounded">
            <label for="filter_user_id" class="font-semibold text-gray-700">User ID:</label>
                                    <input type="text" name="filter_user_id" value="<?php echo htmlspecialchars($filterUserId); ?>" placeholder="Filter by User ID" class="border border-gray-300 p-2 rounded"> <!-- Added user ID filter -->
            <label for="start_date" class="font-semibold text-gray-700">Start Date:</label>

                    <input type="date" name="start_date" value="<?php echo htmlspecialchars($filterStartDate); ?>" class="p-2 border rounded">
                                <label for="start_date" class="font-semibold text-gray-700">End Date:</label>

                    <input type="date" name="end_date" value="<?php echo htmlspecialchars($filterEndDate); ?>" class="p-2 border rounded">
                   

                       <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition">Filter</button>
                        <a href="audittrail.php" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600 transition">Reset</a>

                </div>
            </form>

<!-- Table for displaying audit logs -->
<table class="w-full rounded-lg overflow-hidden">
    <thead class="bg-green-500 text-white">
        <tr>
            <th class="py-3 px-6">ID</th>
            <th class="py-3 px-6">User ID</th>
            <th class="py-3 px-6">Name</th>
            <th class="py-3 px-6">Action</th>

            <th class="py-3 px-6">Timestamp</th>
        </tr>
    </thead>
    <tbody class="bg-white divide-y divide-gray-200">
        <?php if ($results): ?>
            <?php foreach ($results as $row): ?>
                <tr>
                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['id']); ?></td>
                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['user_id']); ?></td>
                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['name']); ?></td>
                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['action']); ?></td>

                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['timestamp']); ?></td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="5" class="text-center py-4">No records found.</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>
             <div class="mt-6">
    <nav class="flex justify-center">
      

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?php echo $i; ?>&filter_user_id=<?php echo htmlspecialchars($filterUserId); ?>" class="px-4 py-2 <?php echo $i == $page ? 'bg-green-500' : 'bg-gray-500'; ?> text-white rounded mr-2 hover:bg-gray-600"><?php echo $i; ?></a>
        <?php endfor; ?>

          <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&filter_user_id=<?php echo htmlspecialchars($filterUserId); ?>" class="px-4 py-2 bg-gray-500 text-white rounded mr-2 hover:bg-gray-600">Previous</a>
        <?php endif; ?>

        <?php if ($page < $totalPages): ?>
            <a href="?page=<?php echo $page + 1; ?>&filter_user_id=<?php echo htmlspecialchars($filterUserId); ?>" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600">Next</a>
        <?php endif; ?>
    </nav>
    <a href="audittrail_pdf.php" 
    class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition:">Download PDF</a>
</div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>
</body>
</html>
