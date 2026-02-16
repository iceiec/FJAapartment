<?php

// Include the database connection file
include 'db.php';

// Initialize the filter and pagination variables
$workerIdFilter = '';
$specializationFilter = '';
$startDateFilter = '';
$endDateFilter = '';
$limit = 5; // Number of workers per page
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Current page
$offset = ($page - 1) * $limit; // Calculate the offset

// Check if filters have been submitted
if (isset($_GET['worker_id']) && !empty($_GET['worker_id'])) {
    $workerIdFilter = $_GET['worker_id'];
}

if (isset($_GET['specialization']) && !empty($_GET['specialization'])) {
    $specializationFilter = $_GET['specialization'];
}

if (isset($_GET['start_date']) && !empty($_GET['start_date'])) {
    $startDateFilter = $_GET['start_date'];
}

if (isset($_GET['end_date']) && !empty($_GET['end_date'])) {
    $endDateFilter = $_GET['end_date'];
}

// Build the SQL query with optional filters
$workersQuery = "SELECT * FROM workers WHERE 1=1"; // Start with a base query

if (!empty($workerIdFilter)) {
    $workersQuery .= " AND worker_id = :worker_id";
}

if (!empty($specializationFilter)) {
    $workersQuery .= " AND specialization = :specialization";
}

if (!empty($startDateFilter)) {
    $workersQuery .= " AND created_at >= :start_date";
}

if (!empty($endDateFilter)) {
    $workersQuery .= " AND created_at <= :end_date";
}

$workersQuery .= " LIMIT :limit OFFSET :offset"; // Add limit and offset for pagination

try {
    $workersStmt = $conn->prepare($workersQuery);
    
    // Bind the pagination parameters
    $workersStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $workersStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    
    // Bind filtering parameters if they exist
    if (!empty($workerIdFilter)) {
        $workersStmt->bindParam(':worker_id', $workerIdFilter, PDO::PARAM_INT);
    }

    if (!empty($specializationFilter)) {
        $workersStmt->bindParam(':specialization', $specializationFilter, PDO::PARAM_STR);
    }

    if (!empty($startDateFilter)) {
        $workersStmt->bindParam(':start_date', $startDateFilter, PDO::PARAM_STR);
    }

    if (!empty($endDateFilter)) {
        $workersStmt->bindParam(':end_date', $endDateFilter, PDO::PARAM_STR);
    }

    $workersStmt->execute();
    $workers = $workersStmt->fetchAll(PDO::FETCH_ASSOC); // Fetch all workers

    // Count total workers for pagination
    $countQuery = "SELECT COUNT(*) FROM workers WHERE 1=1"; // Start with a base query

    if (!empty($workerIdFilter)) {
        $countQuery .= " AND worker_id = :worker_id";
    }

    if (!empty($specializationFilter)) {
        $countQuery .= " AND specialization = :specialization";
    }

    if (!empty($startDateFilter)) {
        $countQuery .= " AND created_at >= :start_date";
    }

    if (!empty($endDateFilter)) {
        $countQuery .= " AND created_at <= :end_date";
    }

    $countStmt = $conn->prepare($countQuery);
    
    // Bind filtering parameters for counting
    if (!empty($workerIdFilter)) {
        $countStmt->bindParam(':worker_id', $workerIdFilter, PDO::PARAM_INT);
    }

    if (!empty($specializationFilter)) {
        $countStmt->bindParam(':specialization', $specializationFilter, PDO::PARAM_STR);
    }

    if (!empty($startDateFilter)) {
        $countStmt->bindParam(':start_date', $startDateFilter, PDO::PARAM_STR);
    }

    if (!empty($endDateFilter)) {
        $countStmt->bindParam(':end_date', $endDateFilter, PDO::PARAM_STR);
    }

    $countStmt->execute();
    $totalWorkers = $countStmt->fetchColumn(); // Total number of workers
    $totalPages = ceil($totalWorkers / $limit); // Calculate total pages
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
                <!-- More sidebar links -->
                   <div class="p-4">
                <a href="logout.php" class="bg-green-500 text-white text-center py-2 px-4 block rounded hover:bg-green-600 transition">
                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                </a>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 p-10 ml-[20%]">
            <h1 class="text-2xl font-bold mb-8 text-gray-800">List of Workers</h1>

            <!-- Filtering Form -->
<form method="GET" class="mb-4 flex flex-wrap items-center gap-4">

<div class="w-1/5">
    <label for="worker_id" class="block text-sm font-medium text-gray-700">Worker ID:</label>
    <input type="text" name="worker_id" id="worker_id" class="mt-1 p-2 border border-gray-300 rounded-md w-full" placeholder="Enter ID" value="<?php echo htmlspecialchars($workerIdFilter); ?>">
</div>

<div class="w-1/5">
    <label for="specialization" class="block text-sm font-medium text-gray-700">Specialization:</label>
    <select name="specialization" id="specialization" class="mt-1 p-2 border border-gray-300 rounded-md w-full">
        <option value="">Select Specialization</option>
        <?php foreach ($specializations as $specialization): ?>
            <option value="<?php echo htmlspecialchars($specialization); ?>" <?php echo (isset($_GET['specialization']) && $_GET['specialization'] == $specialization) ? 'selected' : ''; ?>>
                <?php echo htmlspecialchars($specialization); ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>

<div class="w-1/5">
    <label for="start_date" class="block text-sm font-medium text-gray-700">Start Date:</label>
    <input type="date" name="start_date" id="start_date" class="mt-1 p-2 border border-gray-300 rounded-md w-full" value="<?php echo isset($_GET['start_date']) ? htmlspecialchars($_GET['start_date']) : ''; ?>">
</div>

<div class="w-1/5">
    <label for="end_date" class="block text-sm font-medium text-gray-700">End Date:</label>
    <input type="date" name="end_date" id="end_date" class="mt-1 p-2 border border-gray-300 rounded-md w-full" value="<?php echo isset($_GET['end_date']) ? htmlspecialchars($_GET['end_date']) : ''; ?>">
</div>

<div class="w-auto">
    <button type="submit" class="px-4 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition">Filter</button>
    <a href="workerlist.php" class="ml-4 px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600 transition">Clear Filter</a>
</div>

</form>

              <!-- Table for displaying worker list -->
            <table class="min-w-full bg-white shadow-md rounded-lg overflow-hidden">
                <thead class="bg-green-500 text-white">
                    <tr class="w-full bg-gray-200 text-gray-700 uppercase text-sm leading-normal">
                        <th class="py-3 px-6">Worker ID</th>
                        <th class="py-3 px-6">Full Name</th>
                        <th class="py-3 px-6">Phone</th>
                        <th class="py-3 px-6">Specialization</th>
                        <th class="py-3 px-6">Photo</th>
                        <th class="py-3 px-6">Created At</th>
                    </tr>
                </thead>
                <tbody class="text-gray-600 text-sm font-light">
                    <?php foreach ($workers as $worker): ?>
                        <tr class="border-b border-gray-200 hover:bg-gray-100">
                            <td class="py-3 px-6"><?php echo htmlspecialchars($worker['worker_id']); ?></td>
                        <td class="py-3 px-6"><?php echo htmlspecialchars($worker['lname'] . ', ' . $worker['fname'] . ' ' . $worker['mname']); ?>.</td>

                            <td class="py-3 px-6"><?php echo htmlspecialchars($worker['phone']); ?></td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars($worker['specialization']); ?></td>
                            <td class="py-3 px-6">
                                <img src="<?php echo htmlspecialchars($worker['photo']); ?>" alt="Worker Photo" class="w-16 h-16 object-cover rounded-full">
                            </td>
                            <td class="py-3 px-6"><?php echo htmlspecialchars(date('Y-m-d H:i:s', strtotime($worker['created_at']))); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table><br>
                <div class="mt-6">
                <?php if ($totalPages > 1): ?>
                    <nav class="flex justify-center">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?php echo $page - 1; ?>&worker_id=<?php echo htmlspecialchars($workerIdFilter); ?>" class="px-4 py-2 bg-gray-500 text-white rounded mr-2 hover:bg-gray-600">Previous</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&worker_id=<?php echo htmlspecialchars($workerIdFilter); ?>" class="px-4 py-2 <?php echo $i == $page ? 'bg-green-500' : 'bg-gray-500'; ?> text-white rounded mr-2 hover:bg-gray-600"><?php echo $i; ?></a>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?php echo $page + 1; ?>&worker_id=<?php echo htmlspecialchars($workerIdFilter); ?>" class="px-4 py-2 bg-gray-500 text-white rounded hover:bg-gray-600">Next</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>


        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>
</body>
</html>