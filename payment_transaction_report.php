<?php
// Include the database connection
require 'db.php';

// Initialize filter variables
$filterPaymentId = '';
$filterStartDate = '';
$filterEndDate = '';

// Pagination variables
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Get the current page number, default to 1
$limit = 3; // Number of records per page
$offset = ($page - 1) * $limit; // Calculate the offset

// Prepare SQL query with or without filter based on the request method
$sql = "
    SELECT 
        p.payment_Id AS `Payment ID`, 
        u.fname AS `First Name`, 
        u.lname AS `Last Name`,
        t.unit_code AS `Unit Code`,
        p.payment_method AS `Payment Method`,
        p.payment_tc AS `Payment Type`, 
        p.payment_status AS `Payment Status`, 
        p.payment_amount AS `Amount Paid`, 
        t.transaction_total AS `Transaction Total`, 
        t.contract_range AS `Contract Range`, 
        t.status AS `Transaction Status`, 
        p.created_at AS `Payment Date`
    FROM 
        payments p
    JOIN 
        transactions t ON p.trans_Id = t.transaction_Id
    JOIN 
        users u ON t.user_Id = u.user_Id
    WHERE 1=1
";

// Check if filter is set and append to the query
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST['filter_payment_id'])) {
        $filterPaymentId = $_POST['filter_payment_id'];
        $sql .= " AND p.payment_Id = :paymentId"; // Append the payment ID filter
    }

    if (!empty($_POST['start_date']) && !empty($_POST['end_date'])) {
        $filterStartDate = $_POST['start_date'];
        $filterEndDate = $_POST['end_date'];
        $sql .= " AND p.created_at BETWEEN :startDate AND :endDate"; // Append the date range filter
    }
}

// Finalize the SQL query with order and pagination
$sql .= " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";

// Prepare and execute the query
$stmt = $conn->prepare($sql);
if (!empty($filterPaymentId)) {
    $stmt->bindValue('paymentId', $filterPaymentId, PDO::PARAM_STR); // Use direct binding for exact match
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
$countSql = "
    SELECT COUNT(*)
    FROM payments p 
    JOIN transactions t ON p.trans_Id = t.transaction_Id 
    JOIN users u ON t.user_Id = u.user_Id
    WHERE 1=1
";
if (!empty($filterPaymentId)) {
    $countSql .= " AND p.payment_Id = :paymentId"; // Changed to use payment ID variable
}
if (!empty($filterStartDate) && !empty($filterEndDate)) {
    $countSql .= " AND p.created_at BETWEEN :startDate AND :endDate";
}

$countStmt = $conn->prepare($countSql);
if (!empty($filterPaymentId)) {
    $countStmt->bindValue('paymentId', $filterPaymentId, PDO::PARAM_STR);
}
if (!empty($filterStartDate) && !empty($filterEndDate)) {
    $countStmt->bindValue('startDate', $filterStartDate, PDO::PARAM_STR);
    $countStmt->bindValue('endDate', $filterEndDate, PDO::PARAM_STR);
}
$countStmt->execute();
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit); // Calculate total pages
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
                <h1 class="text-2xl font-bold mb-8 text-gray-800">Payment Report</h1>

                <!-- Search Bar -->
                  <form method="POST" class="mb-6 flex items-center space-x-4">
                        <label for="filter_user_id" class="block text-lg font-medium text-gray-700">Filter by Payment ID:</label>
                        <input type="text" name="filter_payment_id" id="filter_user_id" class="mt-1 p-2 border border-gray-300 rounded-md" placeholder="Payment ID" value="<?php echo htmlspecialchars($filterPaymentId); ?>">
                        
                        <label for="start_date" class="block text-lg font-medium text-gray-700">Start Date:</label>
                        <input type="date" name="start_date" id="start_date" class="mt-1 p-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($startDate); ?>">

                        <label for="end_date" class="block text-lg font-medium text-gray-700">End Date:</label>
                        <input type="date" name="end_date" id="end_date" class="mt-1 p-2 border border-gray-300 rounded-md" value="<?php echo htmlspecialchars($endDate); ?>">

                        <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition">Filter</button>
                        <a href="payment_transaction_report.php" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600 transition"> Reset</a>
                    </form>



                <!-- Table for displaying maintenance requests -->
             <table class="w-full rounded-lg overflow-hidden">
                    <thead class="bg-green-500 text-white">
                        <tr class="w-full bg-gray-200 text-gray-700 uppercase text-sm leading-normal">
                            <th class="py-3 px-6">ID</th>
                            <th class="py-3 px-6">Name</th>
                            <th class="py-3 px-6">Unit Code</th>
                            <th class="py-3 px-6">Method</th>
                            <th class="py-3 px-6">Payment Type</th>
                            <th class="py-3 px-6">Payment Status</th>
                            <th class="py-3 px-6">Paid</th>
                            <th class="py-3 px-6">Total</th>
                            <th class="py-3 px-6">Contract Range</th>
                            <th class="py-3 px-6">Transaction</th>
                            <th class="py-3 px-6">Payment Date</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($results): ?>
                            <?php foreach ($results as $row): ?>
                                <tr>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['Payment ID']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['First Name'] . ' ' . $row['Last Name']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['Unit Code']); ?></td>
                                    <td class="break-words"><?php echo htmlspecialchars($row['Payment Method']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['Payment Type']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['Payment Status']); ?></td>
                                    <td class="py-3 px-6"><?php echo number_format($row['Amount Paid'], 2); ?></td>
                                    <td class="py-3 px-6"><?php echo number_format($row['Transaction Total'], 2); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['Contract Range']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars($row['Transaction Status']); ?></td>
                                    <td class="py-3 px-6"><?php echo htmlspecialchars(date('Y-m-d H:i:s', strtotime($row['Payment Date']))); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="11" class="text-center py-4">No records found.</td>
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
        <a href="pdf_paymenttrans.php" 
        class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition:">Download PDF</a>
    </div>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>
    </body>
    </html>
