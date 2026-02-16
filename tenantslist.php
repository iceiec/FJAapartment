<?php
// Include the database connection
require 'db.php';

// Initialize filter variables
$filterUserId = '';
$filterStartDate = '';
$filterEndDate = '';
$filterContractRange = '';
$filterUnitCode = '';
$perPage = 10; // Number of records per page

// Check if the filter form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $filterUserId = $_POST['filter_user_id'] ?? '';
    $filterStartDate = $_POST['start_date'] ?? '';
    $filterEndDate = $_POST['end_date'] ?? '';
    $filterContractRange = $_POST['contract_range'] ?? '';
    $filterUnitCode = $_POST['unit_code'] ?? '';
}

// Get the current page from the URL, defaulting to 1
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $perPage;

// SQL query to count total records
$countSql = "
    SELECT COUNT(*) AS total 
    FROM transactions t
    JOIN users u ON t.user_Id = u.user_Id
    WHERE u.role = 'tenant'
";

// Apply filters if provided
if (!empty($filterUserId)) {
    $countSql .= " AND u.user_Id = :filter_user_id";
}
if (!empty($filterStartDate)) {
    $countSql .= " AND t.contract_range >= :start_date";
}
if (!empty($filterEndDate)) {
    $countSql .= " AND t.contract_range <= :end_date";
}
if (!empty($filterContractRange)) {
    $countSql .= " AND t.contract_range = :contract_range";
}
if (!empty($filterUnitCode)) {
    $countSql .= " AND t.unit_code = :unit_code";
}

// Prepare and execute the count query
$countStmt = $conn->prepare($countSql);
if (!empty($filterUserId)) {
    $countStmt->bindParam(':filter_user_id', $filterUserId);
}
if (!empty($filterStartDate)) {
    $countStmt->bindParam(':start_date', $filterStartDate);
}
if (!empty($filterEndDate)) {
    $countStmt->bindParam(':end_date', $filterEndDate);
}
if (!empty($filterContractRange)) {
    $countStmt->bindParam(':contract_range', $filterContractRange);
}
if (!empty($filterUnitCode)) {
    $countStmt->bindParam(':unit_code', $filterUnitCode);
}
$countStmt->execute();
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $perPage); // Calculate total pages

// SQL query to fetch tenant list report with optional filtering and pagination
$sql = "
    SELECT 
        t.unit_code AS `Unit Code`, 
        u.user_Id AS `User ID`, 
        CONCAT(u.fname, ' ', u.lname) AS `Name`, 
        u.email AS `Email`, 
        COALESCE(p.payment_amount, 0) AS `Advance Payment`, 
        (t.transaction_total - COALESCE(p.payment_amount, 0)) AS `Balance`, 
        t.contract_range AS `Contract Range`, 
        (t.paid_months) AS `Remaining Months`
    FROM 
        transactions t
    JOIN 
        users u ON t.user_Id = u.user_Id
    LEFT JOIN 
        payments p ON t.transaction_Id = p.trans_Id
    WHERE 
        u.role = 'tenant'
";

// Apply filters if provided
if (!empty($filterUserId)) {
    $sql .= " AND u.user_Id = :filter_user_id";
}
if (!empty($filterStartDate)) {
    $sql .= " AND t.contract_range >= :start_date";
}
if (!empty($filterEndDate)) {
    $sql .= " AND t.contract_range <= :end_date";
}
if (!empty($filterContractRange)) {
    $sql .= " AND t.contract_range = :contract_range";
}
if (!empty($filterUnitCode)) {
    $sql .= " AND t.unit_code = :unit_code";
}

$sql .= " ORDER BY u.fname, u.lname LIMIT :limit OFFSET :offset";

// Prepare and execute the query
$stmt = $conn->prepare($sql);
if (!empty($filterUserId)) {
    $stmt->bindParam(':filter_user_id', $filterUserId);
}
if (!empty($filterStartDate)) {
    $stmt->bindParam(':start_date', $filterStartDate);
}
if (!empty($filterEndDate)) {
    $stmt->bindParam(':end_date', $filterEndDate);
}
if (!empty($filterContractRange)) {
    $stmt->bindParam(':contract_range', $filterContractRange);
}
if (!empty($filterUnitCode)) {
    $stmt->bindParam(':unit_code', $filterUnitCode);
}
$stmt->bindParam(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$results = $stmt->fetchAll();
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
            <h1 class="text-2xl font-bold mb-8 text-gray-800">List of Tenants</h1>

            <!-- Filtering Form -->
  <form method="POST" class="mb-4">
    <div class="flex space-x-4 mb-4">
        <div class="flex flex-col">
            <label for="filter_user_id" class="mb-1 text-gray-700 font-bold">User ID</label>
            <input type="text" name="filter_user_id" id="filter_user_id" placeholder="User ID" value="<?php echo htmlspecialchars($filterUserId); ?>" class="border border-gray-300 rounded px-4 py-2">
        </div>
        <div class="flex flex-col">
            <label for="unit_code" class="mb-1 text-gray-700 font-bold">Unit Code</label>
            <input type="text" name="unit_code" id="unit_code" placeholder="Unit Code" value="<?php echo htmlspecialchars($filterUnitCode); ?>" class="border border-gray-300 rounded px-4 py-2">
        </div>
        <div class="flex flex-col">
            <label for="start_date" class="mb-1 text-gray-700 font-bold">Start Date</label>
            <input type="date" name="start_date" id="start_date" value="<?php echo htmlspecialchars($filterStartDate); ?>" class="border border-gray-300 rounded px-4 py-2">
        </div>
        <div class="flex flex-col">
            <label for="end_date" class="mb-1 text-gray-700 font-bold">End Date</label>
            <input type="date" name="end_date" id="end_date" value="<?php echo htmlspecialchars($filterEndDate); ?>" class="border border-gray-300 rounded px-4 py-2">
        </div>
        <div class="flex flex-col">
            <label for="contract_range" class="mb-1 text-gray-700 font-bold">Contract Range</label>
            <input type="text" name="contract_range" id="contract_range" placeholder="Contract Range" value="<?php echo htmlspecialchars($filterContractRange); ?>" class="border border-gray-300 rounded px-4 py-2">
        </div>
        <button type="submit" class="bg-green-500 text-white px-4 py-2 rounded">Filter</button>
    </div>
</form>

            <!-- Table for displaying tenant list -->
            <div class="overflow-x-auto bg-white shadow-md rounded-lg">
                <table class="w-full rounded-lg overflow-hidden">
                    <thead class="bg-green-500 text-white">
                    <tr class="w-full bg-gray-200 text-gray-700 uppercase text-sm leading-normal">
                            <th class="py-3 px-6">Unit Code</th>
                            <th class="py-3 px-6">User ID</th>
                            <th class="py-3 px-6">Name</th>
                            <th class="py-3 px-6">Email</th>
                            <th class="py-3 px-6">Advance Payment</th>
                            <th class="py-3 px-6">Balance</th>
                            <th class="py-3 px-6">Contract Range</th>
                            <th class="py-3 px-6">Remaining Months</th>
                        </tr>
                    </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                <?php if ($results): ?>
                    <?php foreach ($results as $row): ?>
                        <tr>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['Unit Code']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['User ID']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['Name']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['Email']); ?></td>
                            <td class="py-3 px-6"><?php echo number_format($row['Advance Payment'], 2); ?></td>
                            <td class="py-3 px-6"><?php echo number_format($row['Balance'], 2); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['Contract Range']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($row['Remaining Months']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="py-3 px-6 text-gray-500">No records found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
            </table>
        </div>

            <!-- Pagination Controls -->
            <div class="flex justify-center my-4">
                <?php if ($page > 1): ?>
                    <a href="tenantslist.php?page=<?php echo $page - 1; ?>" class="previous px-4 py-2 bg-gray-500 text-white rounded mr-2 hover:bg-gray-600">Previous</a>
                <?php endif; ?>

                <!-- Display current page -->
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <a href="tenantslist.php?page=<?php echo $i; ?>" class="px-4 py-2 <?php echo $i == $page ? 'bg-green-500' : 'bg-gray-500'; ?> text-white rounded mr-2 hover:bg-gray-600"><?php echo $i; ?></a>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="tenantslist.php?page=<?php echo $page + 1; ?>" class="next px-4 py-2 bg-gray-500 text-white rounded ml-2 hover:bg-gray-600">Next</a>
                <?php endif; ?>
            </div>

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>
</body>
</html>
