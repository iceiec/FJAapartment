<?php
// Start session and include database
session_start();
include 'db.php';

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

// Validate and get the transaction ID from the URL
if (!isset($_GET['transaction_id']) || !is_numeric($_GET['transaction_id'])) {
    echo "Invalid transaction ID!";
    exit();
}

$transaction_id = $_GET['transaction_id'];

// Fetch the transaction details based on the transaction ID
$stmt = $conn->prepare("SELECT t.*, u.price FROM transactions t
                        JOIN units u ON t.unit_code = u.unit_code 
                        WHERE t.transaction_Id = :transaction_id");
$stmt->bindParam(':transaction_id', $transaction_id);
$stmt->execute();
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaction) {
    echo "Transaction not found!";
    exit();
}

$unit_price = $transaction['price'];
$contract_range = $transaction['contract_range']; // Total months in contract
$paid_months = $transaction['paid_months']; // Months already paid

// Calculate remaining months to pay
$remaining_months = $contract_range - $paid_months;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $payment_method = $_POST['payment_method'];
    $months_to_pay = $_POST['months_to_pay'];
    $deposit_payment = $_POST['deposit_payment']; // Fixed deposit payment

    // Store the transaction details in the session for payment
    $_SESSION['transaction_id'] = $transaction_id;
    $_SESSION['monthly_price'] = $unit_price;
    $_SESSION['months_to_pay'] = $months_to_pay;
    $_SESSION['advance_payment'] = $unit_price; // Set advance payment as the unit price
    $_SESSION['deposit_payment'] = $deposit_payment;

    // Ensure that the number of months to pay doesn't exceed the remaining months
    if ($months_to_pay > $remaining_months) {
        $_SESSION['error'] = "You cannot pay for more months than the remaining contract length!";
        header("Location: make_payment.php?transaction_id=" . $transaction_id);
        exit();
    }

    // Check if the payment method is GCash or PayMaya
    if ($payment_method == 'gcash') {
        // Redirect to GCash payment page
        header("Location: gcash_payment2.php");
        exit();
    } elseif ($payment_method == 'paymaya') {
        // Redirect to PayMaya payment page (if you have it)
        header("Location: paymaya_payment2.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Make a Payment | FJA Apartment</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        function calculateAmountToPay() {
            const unitPrice = <?php echo $unit_price; ?>;
            const monthsToPay = document.getElementById("months_to_pay").value;

            // Calculate amount to pay based on selected months
            const amountToPay = monthsToPay * unitPrice;

            // Update the amount to pay field
            document.getElementById("amount_to_pay").value = amountToPay;
        }

        function validateMonthsToPay() {
            const unitPrice = <?php echo $unit_price; ?>;
            const monthsToPay = document.getElementById("months_to_pay").value;
            const remainingMonths = <?php echo $remaining_months; ?>; // Get remaining months from PHP
            const errorMessage = document.getElementById("error_message");

            // Clear previous error message
            errorMessage.textContent = "";

            // Validate months to pay
            if (monthsToPay > remainingMonths) {
                errorMessage.textContent = "You cannot pay for more months than the remaining contract length!";
                document.getElementById("amount_to_pay").value = ""; // Clear amount to pay if there's an error
            } else {
                // Calculate amount to pay based on selected months
                const amountToPay = monthsToPay * unitPrice;

                // Update the amount to pay field
                document.getElementById("amount_to_pay").value = amountToPay;
            }
        }
    </script>
</head>
<body class="bg-white-100">

    <!-- Header Section -->
    <header class="bg-white shadow-md border-b-4 border-green-500 sticky top-0 z-50">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="flex justify-between items-center py-4">
                <!-- Left Logo -->
                <div>
                    <img src="src/fja.png" alt="FJA Apartment Logo" class="h-auto w-[7.5rem]">
                </div>
                 <!-- Welcome Message and Logout Button -->
                <div class="flex items-center space-x-4">
                    <div class="text-gray-700 text-lg hover:text-green-500">
                        Welcome, <?php echo $tenant_full_name; ?>
                    </div>
                    <div class="border-l border-gray-300 h-6"></div> <!-- Gray divider -->
                    <!-- Right Navigation -->
                    <nav>
                        <ul class="flex space-x-6">
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Home</a></li>
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Features</a></li>
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Inquiries</a></li>
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">FAQs</a></li>
                            <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">About</a></li>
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
        <form method="POST" action="make_payment.php?transaction_id=<?php echo htmlspecialchars($transaction_id); ?>" class="rounded space-y-8">

            <!-- Back Button -->
            <div class="left-4">
                <a href="apply_unit.php" class="flex items-center text-green-500 hover:text-green-600">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-6 w-6 mr-2">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            <!-- Tenant Information -->
            <div class="bg-white p-6 rounded shadow mb-6 border border-gray-300">
                <div class="flex items-center mb-4">
                    <i class="fa-solid fa-wallet mr-2 text-black-500" style="font-size: 24px;"></i>
                    <h3 class="text-xl font-semibold">Make Payment</h3>
                </div>
                <hr class="border-gray-300 mb-4">
                <!-- Transaction Total -->
                <fieldset class="border border-gray-300 p-4">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">Transaction Details</legend>
                    <div class="mb-4">
                        <label for="transaction_total" class="block text-gray-700 text-sm font-bold mb-2">Transaction Total (PHP):</label>
                        <input type="text" id="transaction_total" name="transaction_total" value="<?php echo htmlspecialchars($transaction['transaction_total']); ?>" readonly class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                </fieldset>

                <!-- Payment Method -->
                <fieldset class="border border-gray-300 p-4">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">Payment Method</legend>
                    <div class="mb-4">
                        <label for="payment_method" class="block text-gray-700 text-sm font-bold mb-2">Choose Payment Method:</label>
                        <select name="payment_method" id="payment_method" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                            <option value="gcash">GCash</option>
                            <option value="paymaya">PayMaya</option>
                        </select>
                    </div>
                </fieldset>

                <!-- Months to Pay -->
                <fieldset class="border border-gray-300 p-4">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">Payment Details</legend>
                    <div class="mb-4">
                        <label for="months_to_pay" class="block text-gray-700 text-sm font-bold mb-2">Months to Pay:</label>
                        <input type="number" id="months_to_pay" name="months_to_pay" min="1" max="<?php echo $remaining_months; ?>" required onchange="validateMonthsToPay()" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                        <div id="error_message" class="text-red-500 mt-2"></div> <!-- Placeholder for error message -->
                    </div>

                    <div class="mb-4">
                        <label for="amount_to_pay" class="block text-gray-700 text-sm font-bold mb-2">Amount to Pay (PHP):</label>
                        <input type="text" id="amount_to_pay" name="amount_to_pay" readonly class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>

                    <div class="mb-4">
                        <label for="advance_payment" class="block text-gray-700 text-sm font-bold mb-2">Advance Payment (PHP):</label>
                        <input type="number" id="advance_payment" name="advance_payment" value="<?php echo $unit_price; ?>" readonly class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>

                    <div class="mb-4">
                        <label for="deposit_payment" class="block text-gray-700 text-sm font-bold mb-2">Deposit Payment (PHP):</label>
                        <input type="number" id="deposit_payment" name="deposit_payment" value="1000" readonly class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                </fieldset>
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-between">
                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Submit Payment
                </button>
            </div>
        </form>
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
