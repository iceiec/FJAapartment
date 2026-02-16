<?php
session_start();
include 'db.php';

// Check if user is logged in and is a tenant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id']; // Get the logged-in user ID
$transaction_id = isset($_SESSION['transaction_id']) ? $_SESSION['transaction_id'] : null;

if (!$transaction_id) {
    echo "Transaction ID is missing.";
    exit();
}

$monthly_price = isset($_SESSION['monthly_price']) ? $_SESSION['monthly_price'] : null; // Ensure monthly price is set
$months_to_pay = isset($_SESSION['months_to_pay']) ? intval($_SESSION['months_to_pay']) : 0; // Get months to pay
$deposit_payment = isset($_SESSION['deposit_payment']) ? floatval($_SESSION['deposit_payment']) : 0;
$advance_payment = isset($_SESSION['advance_payment']) ? floatval($_SESSION['advance_payment']) : 0;

// Calculate amount to pay based on the number of months
$amount_to_pay = floatval($months_to_pay * $monthly_price); // DOWN Payment

// Calculate the total amount to pay (DOWN + Deposit + Advance)
$total_amount_to_pay = $amount_to_pay + $deposit_payment + $advance_payment;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = 'paymaya'; // Set the payment method to GCash
    $user_payment_amount = floatval($_POST['payment_amount']); // Get user-entered payment amount

    try {
        // Start a transaction
        $conn->beginTransaction();

        // Initialize the tolerance variable
        $tolerance = 0.01; // Adjust this value if needed for floating point comparison

        // Validate the payment amount from the user
        if (abs($user_payment_amount - $total_amount_to_pay) < $tolerance) { // Validate against total amount
            // Insert DOWN Payment into the database
            $sql_insert_down_payment = "INSERT INTO payments (trans_Id, payment_amount, payment_method, payment_status, payment_tc, created_at)
                                        VALUES (:trans_Id, :payment_amount, :payment_method, 'completed', 'DOWN_Payment', NOW())";
            $stmt_insert_down_payment = $conn->prepare($sql_insert_down_payment);
            $stmt_insert_down_payment->execute([
                'trans_Id' => $transaction_id,
                'payment_amount' => $amount_to_pay, // Save the amount to pay for the months
                'payment_method' => $payment_method
            ]);
        } else {
            echo "Invalid payment amount for total payment.";
            exit();
        }

        // Insert DEPOSIT Payment
        if ($deposit_payment > 0) {
            $sql_insert_deposit_payment = "INSERT INTO payments (trans_Id, payment_amount, payment_method, payment_status, payment_tc, created_at)
                                           VALUES (:trans_Id, :payment_amount, :payment_method, 'completed', 'DEPOSIT_Payment', NOW())";
            $stmt_insert_deposit_payment = $conn->prepare($sql_insert_deposit_payment);
            $stmt_insert_deposit_payment->execute([
                'trans_Id' => $transaction_id,
                'payment_amount' => $deposit_payment,
                'payment_method' => $payment_method
            ]);
        }

        // Insert ADVANCE Payment
        if ($advance_payment > 0) {
            $sql_insert_advance_payment = "INSERT INTO payments (trans_Id, payment_amount, payment_method, payment_status, payment_tc, created_at)
                                           VALUES (:trans_Id, :payment_amount, :payment_method, 'completed', 'ADVANCE_Payment', NOW())";
            $stmt_insert_advance_payment = $conn->prepare($sql_insert_advance_payment);
            $stmt_insert_advance_payment->execute([
                'trans_Id' => $transaction_id,
                'payment_amount' => $advance_payment,
                'payment_method' => $payment_method
            ]);
        }

        // Calculate the number of months paid based on the amount to pay (DOWN_Payment only)
        if ($amount_to_pay > 0) {
            $months_paid = floor($amount_to_pay / $monthly_price); // Calculate only using the down payment

            // Update the paid months in the transactions table
            $sql_update_transaction = "UPDATE transactions 
                                       SET paid_months = paid_months + :months_paid 
                                       WHERE transaction_Id = :trans_Id";
            $stmt_update_transaction = $conn->prepare($sql_update_transaction);
            $stmt_update_transaction->execute([
                'months_paid' => $months_paid,
                'trans_Id' => $transaction_id
            ]);
        }

        // **NEW FEATURE: Update the unit status to 'occupied'**
        // Fetch the unit_code from the transaction (assuming the unit_code is stored in the transaction table)
        $sql_get_unit_id = "SELECT unit_code FROM transactions WHERE transaction_Id = :trans_Id";
        $stmt_get_unit_id = $conn->prepare($sql_get_unit_id);
        $stmt_get_unit_id->execute(['trans_Id' => $transaction_id]);
        $unit_id = $stmt_get_unit_id->fetchColumn();

        // Update the unit status to 'occupied'
        if ($unit_id) {
            $sql_update_unit_status = "UPDATE units 
                                       SET unit_status = 'occupied' 
                                       WHERE unit_code = :unit_code";
            $stmt_update_unit_status = $conn->prepare($sql_update_unit_status);
            $stmt_update_unit_status->execute(['unit_code' => $unit_id]); // Note: $unit_id holds the value of unit_code
        }

        // **NEW FEATURE: Update transaction status to 'completed'**
        $sql_update_transaction_status = "UPDATE transactions 
                                          SET status = 'completed' 
                                          WHERE transaction_Id = :trans_Id";
        $stmt_update_transaction_status = $conn->prepare($sql_update_transaction_status);
        $stmt_update_transaction_status->execute(['trans_Id' => $transaction_id]);

        // Commit the transaction
        $conn->commit();

        // Fetch and store the unit code in session for future reference
        if ($unit_id) {
            $_SESSION['unit_code'] = htmlspecialchars($unit_id); // Store unit code in session
        }

        // Store necessary details in session for use in payment success page
        $_SESSION['payment_amount'] = $user_payment_amount;
        $_SESSION['transaction_id'] = $transaction_id;

        // Redirect to the payment success page
        header("Location: payment_success.php");
        exit();

    } catch (Exception $e) {
        // Rollback the transaction in case of an error
        $conn->rollBack();
        echo "Payment failed: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Angels and Lemons - Paymaya Payment</title>
    <link rel="icon" type="image/png" href="src/lemon.png">
    <style>
        @import url("https://fonts.googleapis.com/css2?family=Archivo+Black&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900&family=Rubik:ital,wght@0,300..900;1,300..900&family=Space+Mono:ital,wght@0,400;0,700;1,400;1,700&display=swap");

        * {
            padding: 0;
            margin: 0;
            box-sizing: border-box;
            font-family: Poppins;
        }

        body {
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }

        .gcash-logo {
            width: 150px; /* Adjust the width as per your requirement */
            height: auto; /* This will maintain the aspect ratio */
        }

        #paymentlogo {
            display: flex;
            gap: 10px;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        .container {
            width: 80%;
            max-width: 500px;
            padding: 40px;
            background-color: #fff;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
        }

        h2 {
            font-size: 30px;
            color: #006633; /* Paymaya green */
            text-align: center;
            margin-bottom: 10px;
        }

        label {
            font-weight: bold;
        }

        input[type="text"],
        input[type="number"] {
            width: 100%;
            padding: 10px 15px;
            margin-bottom: 5px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
            font-weight: 600;
        }

        input[type="text"]:focus,
        input[type="number"]:focus {
            border: 2px solid #006633; /* Paymaya green */
            outline: none;
        }

        button {
            background-color: #006633; /* Paymaya green */
            color: #fff;
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            width: 100%;
            font-weight: 600;
        }

        button:hover {
            background-color: #004d33; /* Slightly darker green */
        }

        a {
            color: #006633; /* Paymaya green */
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        a:hover {
            text-decoration: underline;
        }

        /* Form Styles */
        .payment-fields {
            margin-bottom: 20px;
        }

        .payment-fields span {
            font-size: 14px;
            color: #6b7280; /* Gray */
            display: block;
            text-align: left;
        }
    </style>
    <script src="https://kit.fontawesome.com/1fd0899690.js" crossorigin="anonymous"></script>
    <script>
    function handleFormSubmission(event) {
        event.preventDefault(); // Prevent the default form submission

        // Display the confirmation prompt
        if (confirm("Confirm Payment?")) {
            // Submit the form programmatically
            event.target.submit();
            // Display the success alert after form submission
            alert("Payment Successful! Your order has been confirmed.");
        }
    }
    </script>
</head>
<body>
    <div class="container">
        <div id="paymentlogo">
            <img class="gcash-logo" src="src/maya.png">
            <h2>Paymaya Payment</h2>
        </div>
        <a href="make_payment.php?transaction_id=<?php echo urlencode($transaction_id); ?>"><i class="fa-solid fa-chevron-left"></i>Back</a>
        <form action="" method="post" onsubmit="handleFormSubmission(event)">
            <div class="payment-fields">
                <label for="total_amount">Total Amount to Pay:</label><br>
                <input type="text" id="res_fee" value="<?php echo htmlspecialchars($total_amount_to_pay); ?>" readonly><br>

                <label for="payment_amount">Payment Amount:</label><br>
                <input type="number" id="payment_amount" name="payment_amount" value="<?php echo htmlspecialchars($total_amount_to_pay); ?>" required><br> <!-- Updated for user input -->

                <span>Please note that the amount to be paid is non-refundable.</span>
            </div>
            <label for="gcash_number">Paymaya Number:</label><br>
            <input type="text" id="gcash_number" name="number" placeholder="09XX XXX XXXX" pattern="(\+63|0)9\d{9}"
                title="Please enter a valid Philippine contact number" required><br>
            <button type="submit">Pay via Paymaya</button>
        </form>
    </div>
</body>
</html>
