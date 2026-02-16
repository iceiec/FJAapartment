<?php
// Include the database connection file
require 'db.php';

// Initialize filter variables
$filterUserId = '';
$startDate = '';
$endDate = '';

// Get the filter values from POST if set
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $filterUserId = isset($_POST['filter_user_id']) ? $_POST['filter_user_id'] : '';
    $startDate = isset($_POST['start_date']) ? $_POST['start_date'] : '';
    $endDate = isset($_POST['end_date']) ? $_POST['end_date'] : '';
}

$recordsPerPage = 7;

// Get the current page from the URL or default to 1
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $recordsPerPage;

// Prepare the SQL query with limit and offset for pagination
$sql = "
    SELECT 
        t.transaction_Id, 
        u.fname, 
        u.lname, 
        t.unit_code, 
        t.transaction_total, 
        t.contract_range, 
        t.status, 
        t.created_at, 
        t.updated_at, 
        t.paid_months
    FROM 
        transactions t
    JOIN 
        users u ON t.user_Id = u.user_Id
    WHERE 1=1
";

// Add filter condition for Transaction ID if applied
if (!empty($filterUserId)) {
    $sql .= " AND t.transaction_Id = :filter_user_id";
}

// Add date range filter if both start and end dates are provided
if (!empty($startDate) && !empty($endDate)) {
    $sql .= " AND t.created_at BETWEEN :start_date AND :end_date";
}

// Count the total records for pagination
$countQuery = "
    SELECT COUNT(*) FROM transactions t 
    JOIN users u ON t.user_Id = u.user_Id
    WHERE 1=1
";

if (!empty($filterUserId)) {
    $countQuery .= " AND t.transaction_Id = :filter_user_id";
}

if (!empty($startDate) && !empty($endDate)) {
    $countQuery .= " AND t.created_at BETWEEN :start_date AND :end_date";
}

try {
    // Prepare the count query
    $countStmt = $conn->prepare($countQuery);
    if (!empty($filterUserId)) {
        $countStmt->bindParam(':filter_user_id', $filterUserId, PDO::PARAM_STR);
    }
    if (!empty($startDate) && !empty($endDate)) {
        $countStmt->bindParam(':start_date', $startDate, PDO::PARAM_STR);
        $countStmt->bindParam(':end_date', $endDate, PDO::PARAM_STR);
    }
    $countStmt->execute();
    $totalRecords = $countStmt->fetchColumn(); // Get total record count

    // Calculate total pages
    $totalPages = ceil($totalRecords / $recordsPerPage);

    // Add pagination limit and offset to the main query
    $sql .= " ORDER BY t.created_at DESC LIMIT :offset, :recordsPerPage";

    // Prepare the SQL statement for the main query
    $stmt = $conn->prepare($sql);

    // Bind the limit and offset parameters
    $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindParam(':recordsPerPage', $recordsPerPage, PDO::PARAM_INT);

    // Bind filter parameters if applicable
    if (!empty($filterUserId)) {
        $stmt->bindParam(':filter_user_id', $filterUserId, PDO::PARAM_STR);
    }
    if (!empty($startDate) && !empty($endDate)) {
        $stmt->bindParam(':start_date', $startDate, PDO::PARAM_STR);
        $stmt->bindParam(':end_date', $endDate, PDO::PARAM_STR);
    }

    // Execute the query
    $stmt->execute();

    // Fetch all results
    $transactions = $stmt->fetchAll();
} catch (Exception $e) {
    // Handle any errors during the query execution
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
            <h1 class="text-2xl font-bold mb-8 text-gray-800">Transaction Report</h1>

            <!-- Search Bar -->
              <form method="POST" class="mb-6 flex items-center space-x-4">
                <label for="filter_user_id" class="block text-lg font-medium text-gray-700">Filter by Transaction ID:</label>
                <input type="text" name="filter_user_id" id="filter_user_id" class="mt-1 p-2 border border-gray-300 rounded-md" placeholder="Transaction ID" value="<?php echo htmlspecialchars($filterUserId); ?>">
                
                <label for="start_date" class="block text-lg font-medium text-gray-700">Start Date:</label>
                <input type="date" name="start_date" id="start_date" class="mt-1 p-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($startDate); ?>">
                
                <label for="end_date" class="block text-lg font-medium text-gray-700">End Date:</label>
                <input type="date" name="end_date" id="end_date" class="mt-1 p-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($endDate); ?>">
                
                <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition">Filter</button>
                <a href="transaction_history_report.php" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600 transition">Reset</a>
            </form>

            <!-- Table for displaying maintenance requests -->
           <table class="table-auto w-full rounded-lg overflow-hidden">
                    <thead class="bg-green-500 text-white">
                    <tr class="w-full bg-gray-200 text-gray-700 uppercase text-sm leading-normal">
                            <th class="py-3 px-6">Transaction ID</th>
                            <th class="py-3 px-6">User</th>
                            <th class="py-3 px-6">Unit Code</th>
                            <th class="py-3 px-6">Total Amount</th>
                            <th class="py-3 px-6">Contract Range</th>
                            <th class="py-3 px-6">Status</th>
                            <th class="py-3 px-6">Created At</th>
                            <th class="py-3 px-6">Paid Months</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($transactions): ?>
                            <?php foreach ($transactions as $transaction): ?>
                                <tr>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($transaction['transaction_Id']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($transaction['fname'] . ' ' . $transaction['lname']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($transaction['unit_code']); ?></td>
                                    <td class="py-3 px-6"><?php echo number_format($transaction['transaction_total'], 2); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($transaction['contract_range']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($transaction['status']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($transaction['created_at']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($transaction['paid_months']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="px-4 py-2 text-center text-gray-500">No data found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
               <div class="mt-6">
                <nav class="flex justify-center">
                    <?php if ($page > 1): ?>
                        <a href="?page=<?php echo $page - 1; ?>&filter_user_id=<?php echo htmlspecialchars($filterUserId); ?>" class="px-4 py-2 bg-gray-500 text-white rounded mr-2 hover:bg-gray-600">Previous</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?php echo $i; ?>&filter_user_id=<?php echo htmlspecialchars($filterUserId); ?>" class="px-4 py-2 <?php echo $i == $page ? 'bg-green-500' : 'bg-gray-500'; ?> text-white rounded mr-2 hover:bg-gray-600"><?php echo $i; ?></a>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?php echo $page + 1; ?>&filter_user_id=<?php echo htmlspecialchars($filterUserId); ?>" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600">Next</a>
                    <?php endif; ?>
                </nav>
                    <a href="pdf_transactionreport.php" 
    class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition:">Download PDF</a>
            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>
</body>
</html>
