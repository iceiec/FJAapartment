<?php
// Start the session and include the database connection
session_start();
include 'db.php';

// Set the timezone to Manila
date_default_timezone_set('Asia/Manila');

// Check if the user is logged in and is a tenant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

// Fetch the tenant's full name using the user_id from the session
$stmt = $conn->prepare("SELECT fname, lname FROM users WHERE user_Id = :user_id");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// If the tenant's name is found, store it in variables
$tenant_full_name = $user ? htmlspecialchars($user['fname'] . ' ' . $user['lname']) : "Tenant";


$user_id = $_SESSION['user_id']; // Get the logged-in user ID
$full_name = $_SESSION['full_name']; // Get the full name from session
$unit_code = isset($_SESSION['unit_code']) ? $_SESSION['unit_code'] : 'No unit assigned'; // Get the unit code or default message

// Fetch the tenant's total balance and contract details (for completed transactions only)
$sql_balance = "SELECT 
                    t.transaction_Id, 
                    t.unit_code, 
                    t.transaction_total, 
                    t.contract_range, 
                    t.updated_at, 
                    u.price, 
                    t.paid_months, 
                    COALESCE(SUM(p.payment_amount), 0) AS total_paid, 
                    (t.transaction_total - COALESCE(SUM(p.payment_amount), 0)) AS outstanding_balance 
                FROM transactions t 
                LEFT JOIN payments p ON t.transaction_Id = p.trans_Id AND p.payment_tc NOT IN ('DEPOSIT_Payment', 'ADVANCE_Payment')
                JOIN units u ON t.unit_code = u.unit_code
                WHERE t.user_Id = :user_id AND t.status = 'completed' -- Only show completed transactions
                GROUP BY t.transaction_Id";

$stmt_balance = $conn->prepare($sql_balance);
$stmt_balance->execute(['user_id' => $user_id]);
$balance_info = $stmt_balance->fetch();

// Check if no transactions were found
if ($balance_info) {
    // Fetch all payments (excluding DEPOSIT_Payment and ADVANCE_Payment) for completed transactions
    $sql_payments = "SELECT 
                        p.payment_Id, 
                        p.payment_method, 
                        p.payment_tc, 
                        p.payment_status, 
                        p.payment_amount, 
                        p.created_at 
                    FROM payments p
                    JOIN transactions t ON p.trans_Id = t.transaction_Id
                    WHERE t.user_Id = :user_id 
                    AND t.status = 'completed' -- Only include payments for completed transactions
                    AND p.payment_tc NOT IN ('DEPOSIT_Payment', 'ADVANCE_Payment')";

    $stmt_payments = $conn->prepare($sql_payments);
    $stmt_payments->execute(['user_id' => $user_id]);
    $payments = $stmt_payments->fetchAll();

    // Fetch DEPOSIT_Payment payments for completed transactions
    $sql_deposits = "SELECT 
                        p.payment_Id, 
                        p.payment_method, 
                        p.payment_status, 
                        p.payment_amount, 
                        p.created_at 
                    FROM payments p
                    JOIN transactions t ON p.trans_Id = t.transaction_Id
                    WHERE t.user_Id = :user_id 
                    AND t.status = 'completed' -- Only include deposits for completed transactions
                    AND p.payment_tc = 'DEPOSIT_Payment'";

    $stmt_deposits = $conn->prepare($sql_deposits);
    $stmt_deposits->execute(['user_id' => $user_id]);
    $deposits = $stmt_deposits->fetchAll();

    // Fetch ADVANCE_Payment payments for completed transactions
    $sql_advance_payments = "SELECT 
                                p.payment_Id, 
                                p.payment_method, 
                                p.payment_status, 
                                p.payment_amount, 
                                p.created_at 
                            FROM payments p
                            JOIN transactions t ON p.trans_Id = t.transaction_Id
                            WHERE t.user_Id = :user_id 
                            AND t.status = 'completed' -- Only include advance payments for completed transactions
                            AND p.payment_tc = 'ADVANCE_Payment'";

    $stmt_advance_payments = $conn->prepare($sql_advance_payments);
    $stmt_advance_payments->execute(['user_id' => $user_id]);
    $advance_payments = $stmt_advance_payments->fetchAll();

} else {
    // Set default values when no transactions are found
    $balance_info = [
        'transaction_total' => 0,
        'total_paid' => 0,
        'outstanding_balance' => 0,
        'updated_at' => null,
        'contract_range' => 0,
        'price' => 0,
        'paid_months' => 0 // Default value for paid months
    ];
    $payments = []; // No payments if no transaction
    $deposits = []; // No deposits if no transaction
    $advance_payments = []; // No advance payments if no transaction
}

// Only calculate the monthly breakdown if 'updated_at' is available
$due_dates = [];
$penalty_amount = 200; // Set your penalty amount here
if ($balance_info['updated_at']) {
    $updated_at = new DateTime($balance_info['updated_at']);
    $contract_range = (int) $balance_info['contract_range'];
    $monthly_price = $balance_info['price'];
    $paid_months = (int) $balance_info['paid_months'];

    // Loop through the contract range to create due dates and check for unpaid months
    for ($i = 0; $i < $contract_range; $i++) {
        $due_date = clone $updated_at;
        $due_date->modify("+$i months");

        // Check if the month is paid
        if ($i < $paid_months) {
            continue; // Skip paid months
        }

        // Apply penalties only for unpaid months (i.e., months greater than paid_months)
        if (new DateTime() > $due_date) {
            $balance_info['outstanding_balance'] += $penalty_amount; // Apply penalty
        }

        // Always show all due dates, even for months that have been paid
        $due_dates[] = [
            'date' => $due_date->format('F d, Y'),
            'amount' => $monthly_price
        ];
    }
}

// Pagination settings
$items_per_page = 5; // Number of due dates to display per page
$total_due_dates = count($due_dates);
$total_pages = ceil($total_due_dates / $items_per_page);

// Get the current page from the URL, default to 1
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$current_page = max(1, min($current_page, $total_pages)); // Ensure current page is within bounds

// Calculate the starting index for the current page
$start_index = ($current_page - 1) * $items_per_page;
$paginated_due_dates = array_slice($due_dates, $start_index, $items_per_page);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tenant Ledger | FJA Apartment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-white-100">

   <header class="bg-white shadow-md border-b-4 border-green-500 sticky top-0 z-50">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="flex justify-between items-center py-4">
                <!-- Left Logo -->
                <div>
                    <img src="src/fja.png" alt="FJA Apartment Logo" class="h-auto w-[7.5rem]">
                </div>
                 <!-- Welcome Message and Logout Button -->
                 <div class="flex items-center space-x-4">
            <!-- User Icon -->
            <div class="flex items-center space-x-2">
                <i class="fas fa-user-circle text-gray-700 hover:text-green-500 text-2xl"></i>
                    <b class="text-lg text-gray-700 hover:text-green-500"><?php echo $tenant_full_name; ?></b>
                    <div class="border-l border-gray-300 h-6"></div> <!-- Gray divider -->
                    <!-- Right Navigation -->
                    <nav>
                        <ul class="flex space-x-6">
                            <li><a href="tenant_dashboard.php" class="text-lg text-gray-700 hover:text-green-500">Home</a></li>
                            <li><a href="tenant_checklist.php" class="text-lg text-gray-700 hover:text-green-500">Units</a></li>
                            <!-- <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Features</a></li> -->

                            <!-- <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Inquiries</a></li> -->
                           <!--  <li><a href="#FAQs" class="text-lg text-gray-700 hover:text-green-500">FAQs</a></li>
                            <li><a href="#About" class="text-lg text-gray-700 hover:text-green-500">About</a></li> -->
                        </ul>
                    </nav>
                    <div class="border-l border-gray-300 h-6"></div> <!-- Gray divider -->
                    <a class="bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600" href="logout.php">Logout</a>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Section -->
    <div class="container mx-auto px-6 py-8">

        <!-- Back Button -->
        <div class="pb-4 top-4 left-4">
            <a href="tenant_dashboard.php" class="flex items-center text-green-500 hover:text-green-600">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-6 w-6 mr-2">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back
            </a>
        </div>

        <!-- Tenant Information -->
        <div class="bg-white p-6 rounded shadow mb-6 border border-gray-300 text-center">
            <div class="flex items-center mb-4">
                <i class="fa-solid fa-info-circle mr-2 text-black-500" style="font-size: 24px;"></i>
                <h3 class="text-xl font-semibold">Tenant Information</h3>
            </div>
            <hr class="border-gray-300 mb-4">
            <div class="text-black-800">
                <p class="pb-2"><strong class="mr-2">Tenant Name:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                <p><strong class="mr-2">Tenant Unit:</strong> <?php echo isset($unit_code) ? htmlspecialchars($unit_code) : 'No unit assigned'; ?></p>
            </div>
        </div>

        <!-- Display error message -->
        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 text-red-700 p-4 mb-4 text-center rounded">
                <?php
                    echo $_SESSION['error']; 
                    unset($_SESSION['error']); // Clear the error after displaying
                ?>
            </div>
        <?php endif; ?>
        
        <!-- Check if the tenant has any transactions -->
        <?php if ($balance_info['transaction_total'] > 0): ?>
            <!-- Display Outstanding Balance Summary -->
            <div class="bg-green-500 text-white p-6 rounded shadow mb-6 h-32 flex items-center">
                <div>
                    <p class="text-md">Balance as of <?php echo date('F d, Y'); ?>:</p>
                    <p class="text-3xl font-bold">Php <?php echo number_format($balance_info['outstanding_balance'], 2); ?></p>
                </div>
            </div>

            <!-- Container for Payments in Two Columns -->
            <div class="flex flex-wrap -mx-2 mb-6">
                <!-- Deposit Payments Column -->
                <div class="w-full md:w-1/2 px-2 mb-4">
                    <?php if (!empty($deposits)): ?>
                        <div class="bg-white p-4 rounded shadow">
                            <h3 class="text-xl font-semibold mb-2">Deposit Payments</h3>
                            <ul class="list-disc pl-5">
                                <?php foreach ($deposits as $deposit): ?>
                                    <li>
                                        <strong>Date:</strong> <?php echo date('Y-m-d', strtotime($deposit['created_at'])); ?> <br>
                                        <strong>Payment Method:</strong> <?php echo $deposit['payment_method']; ?> <br>
                                        <strong>Amount:</strong> Php <?php echo number_format($deposit['payment_amount'], 2); ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="bg-white p-4 rounded shadow">
                            <p class="text-gray-700">No deposit payments found.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Advance Payments Column -->
                <div class="w-full md:w-1/2 px-2 mb-4">
                    <?php if (!empty($advance_payments)): ?>
                        <div class="bg-white p-4 rounded shadow">
                            <h3 class="text-xl font-semibold mb-2">Advance Payments</h3>
                            <ul class="list-disc pl-5">
                                <?php foreach ($advance_payments as $advance_payment): ?>
                                    <li>
                                        <strong>Date:</strong> <?php echo date('Y-m-d', strtotime($advance_payment['created_at'])); ?> <br>
                                        <strong>Payment Method:</strong> <?php echo $advance_payment['payment_method']; ?> <br>
                                        <strong>Amount:</strong> Php <?php echo number_format($advance_payment['payment_amount'], 2); ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php else: ?>
                        <div class="bg-white p-4 rounded shadow">
                            <p class="text-gray-700">No advance payments found.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Monthly Dues Breakdown in Table Format -->
            <?php if (!empty($due_dates)): ?>
                <div class="bg-white p-4 rounded shadow mt-6">
                    <h3 class="text-xl font-semibold mb-2">Monthly Breakdown</h3>
                    <table class="min-w-full border-collapse border border-gray-300 mb-4">
                        <thead class="bg-green-500 text-white">
                            <tr>
                                <th class="border border-gray-300 p-2">Due Date</th>
                                <th class="border border-gray-300 p-2">Amount Due</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($paginated_due_dates)): ?>
                                <?php foreach ($paginated_due_dates as $due): ?>
                                    <tr>
                                        <td class="border border-gray-300 p-2"><?php echo $due['date']; ?></td>
                                        <td class="border border-gray-300 p-2">Php <?php echo number_format($due['amount'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2" class="border border-gray-300 p-2 text-center">No due dates available.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>

                    <!-- Pagination Controls -->
                    <div class="flex justify-between items-center">
                        <div>
                            <?php if ($current_page > 1): ?>
                                <a href="?page=<?php echo $current_page - 1; ?>" class="text-green-500 hover:underline">Previous</a>
                            <?php endif; ?>
                        </div>
                        <div>
                            <span class="text-gray-700">Page <?php echo $current_page; ?> of <?php echo $total_pages; ?></span>
                        </div>
                        <div>
                            <?php if ($current_page < $total_pages): ?>
                                <a href="?page=<?php echo $current_page + 1; ?>" class="text-green-500 hover:underline">Next</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="bg-white p-4 rounded shadow mt-6">
                    <h3 class="text-xl font-semibold mb-2">Monthly Breakdown</h3>
                    <p class="text-center">No monthly breakdown record available.</p>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <!-- Display No Transactions Message -->
            <div class="bg-white p-4 rounded shadow">
                <p class="text-lg"><strong>You have no transactions at the moment.</strong></p>
            </div>
        <?php endif; ?>
            
    <!-- Display Transactions and Payments Table -->
<div class="bg-white rounded-lg shadow-md overflow-hidden mb-6 mt-6">
    <table class="min-w-full border-collapse border border-gray-300">
        <thead class="bg-green-500 text-white">
            <tr>
                <th class="border border-gray-300 p-3 text-left">Date</th>
                <th class="border border-gray-300 p-3 text-left">Transaction</th>
                <th class="border border-gray-300 p-3 text-left">Transaction Code</th>
                <th class="border border-gray-300 p-3 text-left">Payment Method</th>
                <th class="border border-gray-300 p-3 text-right">Billings</th>
                <th class="border border-gray-300 p-3 text-right">Payments</th>
                <th class="border border-gray-300 p-3 text-right">Balance</th>
            </tr>
        </thead>
        <tbody class="text-gray-700">

            <!-- Billing Row -->
            <tr class="hover:bg-gray-100">
                <td class="border border-gray-300 p-2"><?php echo date('F d, Y'); ?></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2"></td>
                <td class="border border-gray-300 p-2 text-right"><?php echo number_format($balance_info['transaction_total'], 2); ?></td>
                <td class="border border-gray-300 p-2 text-right"></td>
                <td class="border border-gray-300 p-2 text-right"><?php echo number_format($balance_info['outstanding_balance'], 2); ?></td>
            </tr>

            <!-- Display Payments (excluding DEPOSIT_Payment and ADVANCE_Payment) -->
            <?php foreach ($payments as $payment): ?>
                <tr class="hover:bg-gray-100">
                    <td class="border border-gray-300 p-2"><?php echo date('F d, Y', strtotime($payment['created_at'])); ?></td>
                    <td class="border border-gray-300 p-2">Payment</td>
                    <td class="border border-gray-300 p-2"><?php echo htmlspecialchars($payment['payment_tc']); ?></td>
                    <td class="border border-gray-300 p-2"><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                    <td class="border border-gray-300 p-2 text-right"></td>
                    <td class="border border-gray-300 p-2 text-right"><?php echo number_format($payment['payment_amount'], 2); ?></td>
                    <td class="border border-gray-300 p-2 text-right"><?php echo number_format($balance_info['outstanding_balance'], 2); ?></td>
                </tr>
            <?php endforeach; ?>

            <!-- Total Row -->
            <tr class="font-bold bg-gray-200">
                <td colspan="4" class="border border-gray-300 p-3 text-right">TOTAL:</td>
                <td class="border border-gray-300 p-3 text-right"><?php echo number_format($balance_info['transaction_total'], 2); ?></td>
                <td class="border border-gray-300 p-3 text-right"><?php echo number_format($balance_info['total_paid'], 2); ?></td>
                <td class="border border-gray-300 p-3 text-right"><?php echo number_format($balance_info['outstanding_balance'], 2); ?></td>
            </tr>
        </tbody>
    </table>
</div>


            <!-- Pay Balance Section -->
            <div class="mb-6">
                <?php if ($balance_info['outstanding_balance'] > 0): ?>
                    <a href="balance_payment.php" class="bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600">Pay Balance</a>
                <?php else: ?>
                    <div class="bg-green-100 text-green-700 p-4 rounded text-center">
                        <strong>You don't have an outstanding balance.</strong>
                    </div>
                <?php endif; ?>
            </div>

    </div>

    <!-- Footer Section -->
    <footer class="bg-white text-gray-800 py-8">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="border-t border-gray-300 mt-8 pt-6 text-center">
                <p>&copy; 2024 FJA Apartment. All rights reserved.</p>
            </div>
        </div>
    </footer>

</body>
</html>