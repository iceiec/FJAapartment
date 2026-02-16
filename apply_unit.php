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

// Get the user ID from the session
$user_id = $_SESSION['user_id'];
$user_full_name = $_SESSION['full_name']; // Get full name from session

// Fetch available units
$stmt = $conn->prepare("SELECT * FROM units WHERE unit_status = 'available'");
$stmt->execute();
$units = $stmt->fetchAll(PDO::FETCH_ASSOC);

// If the form is submitted, process the application
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $unit_code = $_POST['unit_code'];
    $contract_range = (int)$_POST['contract_range']; // Convert to integer if necessary

    // Fetch the price of the selected unit
    $unit_stmt = $conn->prepare("SELECT price FROM units WHERE unit_code = :unit_code");
    $unit_stmt->bindParam(':unit_code', $unit_code);
    $unit_stmt->execute();
    $unit = $unit_stmt->fetch(PDO::FETCH_ASSOC);

    if ($unit) {
        // Calculate the transaction total (unit price * contract range)
        $transaction_total = $unit['price'] * $contract_range;

        // Check if there is an existing pending or canceled transaction
        $existing_transaction_stmt = $conn->prepare("SELECT * FROM transactions WHERE user_Id = :user_id AND status IN ('pending', 'canceled')");
        $existing_transaction_stmt->bindParam(':user_id', $user_id);
        $existing_transaction_stmt->execute();
        $existing_transaction = $existing_transaction_stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing_transaction) {
            // Update the existing transaction
            $update_stmt = $conn->prepare("UPDATE transactions SET unit_code = :unit_code, transaction_total = :transaction_total, contract_range = :contract_range, status = 'pending' WHERE transaction_Id = :transaction_id");
            $update_stmt->bindParam(':unit_code', $unit_code);
            $update_stmt->bindParam(':transaction_total', $transaction_total);
            $update_stmt->bindParam(':contract_range', $contract_range);
            $update_stmt->bindParam(':transaction_id', $existing_transaction['transaction_Id']);

            if ($update_stmt->execute()) {
                // Reset the previous unit status to 'available' if the unit code changed
                $previous_unit_code = $existing_transaction['unit_code'];
                if ($previous_unit_code !== $unit_code) {
                    $reset_unit_stmt = $conn->prepare("UPDATE units SET unit_status = 'available' WHERE unit_code = :unit_code");
                    $reset_unit_stmt->bindParam(':unit_code', $previous_unit_code);
                    $reset_unit_stmt->execute();
                }

                // Log the action in the audit_log table
                $log_stmt = $conn->prepare("INSERT INTO audit_log (user_id, name, action) VALUES (:user_id, :name, :action)");
                $log_stmt->bindParam(':user_id', $user_id);
                $log_stmt->bindParam(':name', $user_full_name); // Log the user's full name
                $action = 'Applied for unit';
                $log_stmt->bindParam(':action', $action);
                $log_stmt->execute();

                // Redirect to the payment page with the existing transaction ID
                $transaction_id = $existing_transaction['transaction_Id'];
                header("Location: make_payment.php?transaction_id=" . $transaction_id);
                exit();
            } else {
                echo "Failed to update existing transaction.";
            }
        } else {
            // Insert a new transaction if no existing one is found
            $stmt = $conn->prepare("INSERT INTO transactions (user_Id, unit_code, transaction_total, contract_range, status) VALUES (:user_id, :unit_code, :transaction_total, :contract_range, 'pending')");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':unit_code', $unit_code);
            $stmt->bindParam(':transaction_total', $transaction_total);
            $stmt->bindParam(':contract_range', $contract_range);

            if ($stmt->execute()) {
                // Get the last inserted transaction ID
                $transaction_id = $conn->lastInsertId();

                // Log the action in the audit_log table
                $log_stmt = $conn->prepare("INSERT INTO audit_log (user_id, name, action) VALUES (:user_id, :name, :action)");
                $log_stmt->bindParam(':user_id', $user_id);
                $log_stmt->bindParam(':name', $user_full_name); // Log the user's full name
                $action = 'Applied for unit';
                $log_stmt->bindParam(':action', $action);
                $log_stmt->execute();

                // Redirect to the payment page with the transaction ID
                header("Location: make_payment.php?transaction_id=" . $transaction_id);
                exit();
            } else {
                echo "Failed to apply for unit.";
            }
        }
    } else {
        echo "Unit not found.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Apply for Unit | FJA Apartment</title>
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

        <!-- Application Form -->
        <form action="apply_unit.php" method="POST" class="rounded space-y-8">

            <!-- Back Button -->
            <div class="left-4">
                <a href="tenant_dashboard.php" class="flex items-center text-green-500 hover:text-green-600">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" class="h-6 w-6 mr-2">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                    Back
                </a>
            </div>

            <!-- Tenant Information -->
            <div class="bg-white p-6 rounded shadow mb-6 border border-gray-300">
                <div class="flex items-center mb-4">
                    <i class="fas fa-home mr-2 text-black-500" style="font-size: 24px;"></i> <!-- For the home icon -->
                    <h3 class="text-xl font-semibold">Unit Application</h3>
                </div>
                <hr class="border-gray-300 mb-4">
                <!-- Select Unit Section -->
                <fieldset class="border border-gray-300 p-4">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">Select a Unit</legend>
                    <div class="mb-4">
                        <label for="unit_code" class="block text-gray-700 text-sm font-bold mb-2">Choose a Unit:</label>
                        <select name="unit_code" id="unit_code" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                            <?php foreach ($units as $unit): ?>
                                <option value="<?php echo htmlspecialchars($unit['unit_code']); ?>">
                                    <?php echo htmlspecialchars($unit['unit_name']) . ' - ' . htmlspecialchars($unit['price']) . ' PHP'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </fieldset>

                <!-- Contract Duration Section -->
                <fieldset class="border border-gray-300 p-4">
                    <legend class="text-xl font-semibold text-gray-700 mb-4">Contract Duration</legend>
                    <div class="mb-4">
                        <label for="contract_range" class="block text-gray-700 text-sm font-bold mb-2">Contract Duration (e.g., 6 months):</label>
                        <input type="text" name="contract_range" id="contract_range" required class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline">
                    </div>
                </fieldset>
            </div>

            <!-- Submit Button -->
            <div class="flex items-center justify-between">
                <button type="submit" class="bg-green-500 hover:bg-green-600 text-white py-2 px-4 rounded focus:outline-none focus:shadow-outline">
                    Submit Application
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