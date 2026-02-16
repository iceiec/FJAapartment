<?php
session_start();

// Check if the user is logged in and has the 'admin' role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Include the database connection file
include 'db.php';

// SQL queries for dashboard statistics
$totalRevenueQuery = "SELECT SUM(payment_amount) AS total_revenue FROM payments WHERE payment_status = 'completed'";
$totalTransactionsQuery = "SELECT COUNT(transaction_Id) AS total_transactions FROM transactions";
$gcashTotalQuery = "SELECT SUM(payment_amount) AS total_gcash FROM payments WHERE payment_method = 'Gcash' AND payment_status = 'completed'";
$paymayaTotalQuery = "SELECT SUM(payment_amount) AS total_paymaya FROM payments WHERE payment_method = 'Paymaya' AND payment_status = 'completed'";
$totalPaymentsQuery = "SELECT SUM(payment_amount) AS total_payments FROM payments WHERE payment_status = 'completed'";
$totalUsersQuery = "SELECT COUNT(user_id) AS total_users FROM users WHERE role != 'tenants'";
$totalTenantsQuery = "SELECT COUNT(user_id) AS total_tenants FROM users WHERE role = 'tenants'";

try {
    // Fetch totals for users and tenants
    $totalUsersResult = $conn->query($totalUsersQuery)->fetch(PDO::FETCH_ASSOC);
    $totalTenantsResult = $conn->query($totalTenantsQuery)->fetch(PDO::FETCH_ASSOC);
    
    // Assign totals for users and tenants
    $totalUsers = $totalUsersResult['total_users'] ?: 0;
    $totalTenants = $totalTenantsResult['total_tenants'] ?: 0;

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
    exit;
}

// Monthly Revenue Report Query
$monthlyRevenueQuery = "
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') AS month, 
        SUM(payment_amount) AS total_revenue
    FROM 
        payments
    WHERE 
        payment_status = 'completed'
    GROUP BY 
        month
    ORDER BY 
        month DESC
";

try {
    // Execute queries
    $revenueResult = $conn->query($totalRevenueQuery)->fetch(PDO::FETCH_ASSOC);
    $transactionsResult = $conn->query($totalTransactionsQuery)->fetch(PDO::FETCH_ASSOC);
    $gcashTotalResult = $conn->query($gcashTotalQuery)->fetch(PDO::FETCH_ASSOC);
    $paymayaTotalResult = $conn->query($paymayaTotalQuery)->fetch(PDO::FETCH_ASSOC);
    $totalPaymentsResult = $conn->query($totalPaymentsQuery)->fetch(PDO::FETCH_ASSOC);
    
    // Monthly Revenue
    $monthlyRevenueStmt = $conn->query($monthlyRevenueQuery);
    $monthlyRevenues = $monthlyRevenueStmt->fetchAll(PDO::FETCH_ASSOC);

    // Extract months and revenues for the chart
    $months = array_column($monthlyRevenues, 'month');
    $monthlyRevenueValues = array_column($monthlyRevenues, 'total_revenue');

    // Assign totals for the dashboard
    $totalRevenue = $revenueResult['total_revenue'] ?: 0;
    $totalTransactions = $transactionsResult['total_transactions'] ?: 0;
    $totalGcash = $gcashTotalResult['total_gcash'] ?: 0;
    $totalPaymaya = $paymayaTotalResult['total_paymaya'] ?: 0;
    $totalPayments = $totalPaymentsResult['total_payments'] ?: 0;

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
</head>
<body class="bg-gray-100">

    <div class="flex">
        <!-- Sidebar with fixed positioning -->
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
                        
                        <a href="visitor_report.php" class="block px-4 py-2 text-gray-800 hover:bg-green-50 hover:text-green-600 rounded transition">Visitor</a>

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

        <!-- Add Alpine.js for interactivity -->
        <script src="https://cdn.jsdelivr.net/npm/alpinejs@2.8.0/dist/alpine.js" defer></script>

        <!-- Main Content -->
        <div class="flex-1 p-10 ml-[20%]">
            <h1 class="text-2xl font-bold mb-8 text-gray-800">Data Overview</h1>
            
            <!-- Grid for the two-column layout in payment breakdown -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="p-6 bg-white rounded-lg shadow-lg hover:shadow-xl transition">
                <h2 class="text-md font-semibold mb-2">
                    <i class="fas fa-mobile-alt text-blue-500"></i> Total Gcash Payments
                </h2>
                <span class="text-4xl font-bold text-blue-500">₱ <?php echo number_format($totalGcash, 2); ?></span>
            </div>
            <div class="p-6 bg-white rounded-lg shadow-lg hover:shadow-xl transition">
                <h2 class="text-md font-semibold mb-2">
                    <i class="fas fa-credit-card text-green-500"></i> Total Paymaya Payments
                </h2>
                <span class="text-4xl font-bold text-green-500"><?php echo number_format($totalPaymaya, 2); ?></span>
            </div>
            <div class="p-6 bg-white rounded-lg shadow-lg hover:shadow-xl transition md:col-span-2">
                <h2 class="text-md font-semibold mb-2">
                    <i class="fas fa-php-sign text-gray-800"></i> Total Payments
                </h2>
                <span class="text-4xl font-bold text-gray-800">₱ <?php echo number_format($totalPayments, 2); ?></span>
            </div>

            <div class="p-6 bg-white rounded-lg shadow-lg hover:shadow-xl transition">


                <h2 class="text-md font-semibold mb-2">
                    <i class="fas fa-users text-blue-500"></i> Total Users
                </h2>
                <span class="text-4xl font-bold text-blue-500"><?php echo number_format($totalUsers, 0); ?></span>
            </div>
            <div class="p-6 bg-white rounded-lg shadow-lg hover:shadow-xl transition">
                <h2 class="text-md font-semibold mb-2">
                    <i class="fas fa-user-friends text-green-500"></i> Total Tenants
                </h2>
                <span class="text-4xl font-bold text-green-500"><?php echo number_format($totalTenants, 0); ?></span>
            </div>


        </div>

            <h1 class="text-2xl font-bold mb-8 mt-12 text-gray-800">Statistics Overview</h1>
            
            <!-- Grid for the two-column layout -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="p-6 bg-white rounded-lg shadow-lg hover:shadow-xl transition">
                    <canvas id="revenueChart"></canvas>
                </div>
                <div class="p-6 bg-white rounded-lg shadow-lg hover:shadow-xl transition">
                    <canvas id="transactionsChart"></canvas>
                </div>
                <div class="p-6 bg-white rounded-lg shadow-lg hover:shadow-xl transition md:col-span-2">
                    <canvas id="monthlyRevenueChart"></canvas>
                </div>
            </div>
        </div>

    <script>
        // Revenue Chart
        const revenueCtx = document.getElementById('revenueChart').getContext('2d');
        const revenueChart = new Chart(revenueCtx, {
            type: 'bar',
            data: {
                labels: ['Total Revenue'],
                datasets: [{
                    label: 'Revenue (PHP)',
                    data: [<?php echo $totalRevenue; ?>],
                    backgroundColor: ['rgba(75, 192, 192, 0.2)'],
                    borderColor: ['rgba(75, 192, 192, 1)'],
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });

        // Transactions Chart
        const transactionsCtx = document.getElementById('transactionsChart').getContext('2d');
        const transactionsChart = new Chart(transactionsCtx, {
            type: 'bar',
            data: {
                labels: ['Total Transactions'],
                datasets: [{
                    label: 'Transactions',
                    data: [<?php echo $totalTransactions; ?>],
                    backgroundColor: ['rgba(153, 102, 255, 0.2)'],
                    borderColor: ['rgba(153, 102, 255, 1)'],
                    borderWidth: 1
                }]
            },
            options: {
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });

        // Monthly Revenue Chart
        const monthlyRevenueCtx = document.getElementById('monthlyRevenueChart').getContext('2d');
        const monthlyRevenueChart = new Chart(monthlyRevenueCtx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode($months); ?>,
                datasets: [{
                    label: 'Monthly Revenue',
                    data: <?php echo json_encode($monthlyRevenueValues); ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    fill: false
                }]
            },
            options: {
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    </script>
</body>
</html>
