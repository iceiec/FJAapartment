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

$user_id = $_SESSION['user_id']; // Get the logged-in user ID
$full_name = $_SESSION['full_name']; // Get the full name from session
$unit_code = isset($_SESSION['unit_code']) ? $_SESSION['unit_code'] : 'No unit assigned'; // Check if unit code is set

// Fetch the tenant's total balance (excluding DEPOSIT_Payment and ADVANCE_Payment)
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
                LEFT JOIN payments p ON t.transaction_Id = p.trans_Id 
                AND p.payment_tc NOT IN ('DEPOSIT_Payment', 'ADVANCE_Payment') -- Exclude DEPOSIT and ADVANCE payments
                JOIN units u ON t.unit_code = u.unit_code
                WHERE t.user_Id = :user_id
                GROUP BY t.transaction_Id";
                
$stmt_balance = $conn->prepare($sql_balance);
$stmt_balance->execute(['user_id' => $user_id]);
$balance_info = $stmt_balance->fetch();

// Store transaction ID in session
$_SESSION['transaction_id'] = $balance_info['transaction_Id'];

// Fetch ADVANCE_Payment payments
$sql_advance_payments = "SELECT 
                            p.payment_Id, 
                            p.payment_method, 
                            p.payment_status, 
                            p.payment_amount, 
                            p.created_at 
                        FROM payments p
                        JOIN transactions t ON p.trans_Id = t.transaction_Id
                        WHERE t.user_Id = :user_id 
                        AND p.payment_tc = 'ADVANCE_Payment'";
$stmt_advance_payments = $conn->prepare($sql_advance_payments);
$stmt_advance_payments->execute(['user_id' => $user_id]);
$advance_payments = $stmt_advance_payments->fetchAll();

// If no transactions were found
if (!$balance_info) {
    $balance_info = [
        'transaction_Id' => null,
        'outstanding_balance' => 0,
        'transaction_total' => 0,
        'updated_at' => null,
        'contract_range' => 0,
        'price' => 0,
        'paid_months' => 0
    ];
}

// Penalty amount
$penalty_amount = 200;

// Only apply penalties if the transaction is active
if ($balance_info['updated_at']) {
    $updated_at = new DateTime($balance_info['updated_at']);
    $contract_range = (int)$balance_info['contract_range'];
    $monthly_price = $balance_info['price'];
    $paid_months = (int)$balance_info['paid_months'];

    // Store monthly price in session
    $_SESSION['monthly_price'] = $monthly_price;

    // Calculate the penalties based on unpaid months
    for ($i = 0; $i < $contract_range; $i++) {
        $due_date = clone $updated_at;
        $due_date->modify("+$i months");

        // Apply penalty for unpaid months if the current date is past the due date
        if ($i >= $paid_months && new DateTime() > $due_date) {
            $balance_info['outstanding_balance'] += $penalty_amount;
        }
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_amount = $_POST['payment_amount'];
    $payment_method = $_POST['payment_method'];
    $use_advance_payment = isset($_POST['use_advance_payment']) && $_POST['use_advance_payment'] === 'true';

    // Check if the advance payment is selected and if the amount is 0
    if ($use_advance_payment) {
        if (empty($advance_payments) || $advance_payments[0]['payment_amount'] <= 0) {
            $_SESSION['error'] = "Advance payment cannot be used because the available advance payment amount is 0.";
            header("Location: balance_payment.php");
            exit();
        }

        // Advance payment is available, process it
        $advance_payment = $advance_payments[0]['payment_amount'];

        // Set the advance payment amount to the session
        $_SESSION['payment_amount'] = $advance_payment;

        // Mark the advance payment as used
        $sql_update_advance = "UPDATE payments 
                               SET payment_tc = 'BALANCE_Payment' 
                               WHERE payment_Id = :payment_id 
                               AND payment_tc = 'ADVANCE_Payment'";
        $stmt_update_advance = $conn->prepare($sql_update_advance);
        $stmt_update_advance->execute(['payment_id' => $advance_payments[0]['payment_Id']]);

        // Update the `paid_months` in the transactions table
        $months_paid = floor($advance_payment / $balance_info['price']); // Calculate how many months are covered
        $sql_update_paid_months = "UPDATE transactions 
                                   SET paid_months = paid_months + :months_paid 
                                   WHERE transaction_Id = :trans_id";
        $stmt_update_paid_months = $conn->prepare($sql_update_paid_months);
        $stmt_update_paid_months->execute([
            'months_paid' => $months_paid,
            'trans_id' => $balance_info['transaction_Id']
        ]);

        // Redirect to a success page or the ledger after successful advance payment
        header("Location: payment_success.php");
        exit();
    }

    // Check if payment amount is empty and no advance payment is selected
    if (empty($payment_amount)) {
        $_SESSION['error'] = "Please enter an amount to pay.";
        header("Location: balance_payment.php");
        exit();
    }

    if ($payment_amount < 1000) {
        $_SESSION['error'] = "Invalid amount. The minimum payment is Php 1000.";
        header("Location: balance_payment.php");
        exit();
    }


    // Check if payment method is not selected
    if (empty($payment_method)) {
        $_SESSION['error'] = "Please select a payment method.";
        header("Location: balance_payment.php");
        exit();
    }

    // Store payment amount in session for GCash/PayMaya
    $_SESSION['payment_amount'] = $payment_amount;

    // Handle GCash or PayMaya payment (only if advance payment is not selected)
    if ($payment_method === 'gcash') {
        header("Location: gcash_payment.php");  // Redirect to GCash payment page
        exit();
    } elseif ($payment_method === 'paymaya') {
        header("Location: paymaya_payment.php");  // Redirect to PayMaya payment page
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pay Balance | FJA Apartment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        function toggleAdvancePayment() {
            const useAdvanceCheckbox = document.getElementById('use_advance_payment');
            const paymentAmountField = document.getElementById('payment_amount');
            const advancePaymentAmount = <?php echo !empty($advance_payments) ? $advance_payments[0]['payment_amount'] : '0'; ?>;
            const paymentMethodNote = document.getElementById('payment_method_note');

            // If the advance payment is selected
            if (useAdvanceCheckbox.value === 'true') {
                paymentAmountField.value = advancePaymentAmount; // Set the advance payment amount
                paymentAmountField.readOnly = true; // Disable manual input
                paymentAmountField.disabled = false; // Enable the field to allow the form to submit
                paymentMethodNote.style.display = 'none'; // Hide the note
            } else {
                paymentAmountField.value = ''; // Clear the field
                paymentAmountField.readOnly = false; // Enable manual input
                paymentAmountField.disabled = true; // Disable until a payment method is selected
                paymentMethodNote.style.display = 'block'; // Show the note again
            }
        }

        function resetPaymentAmount() {
            const paymentAmountField = document.getElementById('payment_amount');
            paymentAmountField.value = ''; // Clear the field for GCash/PayMaya
            paymentAmountField.readOnly = false; // Enable manual input
            paymentAmountField.disabled = false; // Enable the field for input
            document.getElementById('use_advance_payment').value = 'false'; // Reset advance payment value
        }

        function enableAmountField() {
            const paymentAmountField = document.getElementById('payment_amount');
            paymentAmountField.disabled = false; // Enable the field for GCash/PayMaya selection
            paymentAmountField.placeholder = 'Enter amount to pay'; // Add a placeholder for clarity
            paymentAmountField.readOnly = false; // Ensure it is editable
        }
    </script>
</head>
<body class="bg-white-100">

    <!-- Header Section -->
    <header class="bg-white shadow-md border-b-4 border-green-500">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="flex justify-between items-center py-4">
                <div>
                    <img src="src/fja.png" alt="FJA Apartment Logo" class="h-auto w-[7.5rem]">
                </div>
                <a class="bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600" href="logout.php">Logout</a>
            </div>
        </div>
    </header>

    <!-- Main Section -->
    <div class="container mx-auto px-6 py-8">
    
        <!-- Back Button -->
        <div class="pb-4 top-4 left-4">
            <a href="tenant_ledger.php" class="flex items-center text-green-500 hover:text-green-600">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-6 w-6 mr-2">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                </svg>
                Back
            </a>
        </div>

        <!-- Tenant Information -->
        <div class="bg-white p-6 rounded shadow mb-6 border border-gray-300 text-center">
            <div class="flex items-center mb-4">
                <i class="fa-solid fa-wallet mr-2 text-black-500" style="font-size: 24px;"></i>
                <h3 class="text-xl font-semibold">Balance Payment</h3>
            </div>
            <hr class="border-gray-300 mb-4">
            <div class="text-black-800">
                <p class="pb-2"><strong class="mr-2">Tenant Name:</strong> <?php echo htmlspecialchars($_SESSION['full_name']); ?></p>
                <p><strong class="mr-2">Tenant Unit:</strong> <?php echo isset($unit_code) ? htmlspecialchars($unit_code) : 'No unit assigned'; ?></p>
            </div>
        </div>

        <!-- Outstanding Balance Styled Like Summary -->
        <div class="bg-green-500 text-white p-6 rounded shadow mb-6 h-32 flex items-center">
            <div>
                <p class="text-md">Outstanding Balance as of <?php echo date('F d, Y'); ?>:</p>
                <p class="text-3xl font-bold">Php <?php echo number_format($balance_info['outstanding_balance'], 2); ?></p>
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

        <!-- Payment Form -->
        <form method="POST" class="bg-white p-4 rounded shadow mb-6">
            <input type="hidden" name="use_advance_payment" id="use_advance_payment" value="false">
            
            <div class="mb-4">
                <label for="payment_amount" class="block text-gray-700 mb-3">Amount to Pay (Php):</label>
                <input type="number" name="payment_amount" id="payment_amount" step="0.01" class="border border-gray-300 p-2 rounded w-full" disabled placeholder="Please select a payment method first.">
            </div>

            <div class="text-center my-3">
                <h2 class="text-center text-gray-700 mb-4 text-lg font-semibold">Select Payment Method</h2>
                <hr class="mb-4">
                <div class="flex flex-row justify-center items-center space-x-8">
                    <!-- GCash Payment Radio Button -->
                    <label class="flex flex-col items-center space-x-2">
                        <img src="src/pay-with-gcash.png" alt="gcash" class="h-16 w-auto mb-3">
                        <input type="radio" name="payment_method" value="gcash" class="mr-2" onclick="resetPaymentAmount(); enableAmountField();">
                    </label>

                    <!-- PayMaya Payment Radio Button -->
                    <label class="flex flex-col items-center space-x-2">
                        <img src="src/pay-with-paymaya.png" alt="paymaya" class="h-16 w-auto mb-3">
                        <input type="radio" name="payment_method" value="paymaya" class="mr-2" onclick="resetPaymentAmount(); enableAmountField();">
                    </label>

                    <!-- Advance Payment Radio Button -->
                    <label class="flex flex-col items-center space-x-2">
                        <div class="flex items-center justify-center space-x-2 bg-green-500 text-white border border-green-700 rounded font-semibold mb-3" 
                            style="width: 287px; height: 55px;">
                            <span>Pay with Advance Payment (Php <?php echo !empty($advance_payments) ? number_format($advance_payments[0]['payment_amount'], 2) : '0'; ?>)</span>
                        </div>
                        <input type="radio" name="payment_method" value="<?php echo !empty($advance_payments) ? htmlspecialchars($advance_payments[0]['payment_method']) : 'none'; ?>" 
                            class="mr-2" onclick="document.getElementById('use_advance_payment').value = 'true'; toggleAdvancePayment();">
                    </label>
                </div>
            </div>

        </form>

        <!-- Move the Submit Payment button outside the form container -->
        <div class="text-start">
            <button type="button" onclick="document.forms[0].submit();" class="bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600">Submit Payment</button>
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
