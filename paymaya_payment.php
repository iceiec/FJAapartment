<?php
session_start();
include 'db.php';

// Get the payment amount from the URL query parameter
$payment_amount = isset($_GET['payment_amount']) ? floatval($_GET['payment_amount']) : null;

// Check if user is logged in and is a tenant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

// Get the payment amount from the session
$payment_amount = $_SESSION['payment_amount'];

$user_id = $_SESSION['user_id']; // Get the logged-in user ID
$transaction_id = isset($_SESSION['transaction_id']) ? $_SESSION['transaction_id'] : null;

if (!$transaction_id) {
    echo "Transaction ID is missing.";
    exit();
}

$monthly_price = isset($_SESSION['monthly_price']) ? $_SESSION['monthly_price'] : null; // Ensure monthly price is set

if ($monthly_price === null) {
    echo "Monthly price is missing.";
    exit();
}

// Save the payment after the user confirms on the GCash page
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = 'paymaya'; // Set the payment method to GCash

    // Insert the payment into the payments table
    $sql_insert_payment = "INSERT INTO payments (trans_Id, payment_amount, payment_method, payment_status, payment_tc, created_at)
                           VALUES (:trans_Id, :payment_amount, :payment_method, 'completed', 'BALANCE_Payment', NOW())";
    $stmt_insert_payment = $conn->prepare($sql_insert_payment);
    $stmt_insert_payment->execute([
        'trans_Id' => $transaction_id,
        'payment_amount' => $payment_amount,
        'payment_method' => $payment_method
    ]);

    // Get the last inserted payment ID
    $payment_id = $conn->lastInsertId();
    
    // Store the payment ID in the session
    $_SESSION['payment_id'] = $payment_id;

    echo "$payment_id";

    // Calculate the number of months paid based on the payment amount
    $months_paid = floor($payment_amount / $monthly_price);

    // Update the paid months in the transactions table
    $sql_update_transaction = "UPDATE transactions 
                               SET paid_months = paid_months + :months_paid 
                               WHERE transaction_Id = :trans_Id";
    $stmt_update_transaction = $conn->prepare($sql_update_transaction);
    $stmt_update_transaction->execute([
        'months_paid' => $months_paid,
        'trans_Id' => $transaction_id
    ]);



    // Redirect back to the payment success page
    header("Location: payment_success2.php");
    exit();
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
        <a href="tenant_ledger.php"><i class="fa-solid fa-chevron-left"></i>Back</a>
        <form action="" method="post" onsubmit="handleFormSubmission(event)">
            <div class="payment-fields">
                <label for="total_amount">Total Amount to Pay:</label><br>
                <input type="text" id="res_fee" value="<?php echo $payment_amount; ?>" disabled><br>
                <label for="payment_amount">Payment Amount:</label><br>
                <input type="number" id="payment_amount" name="payment_amount"
                    value="<?php echo $payment_amount; ?>" disabled><br>
                <input type="hidden" id="payment_amount" name="payment_amount"
                    value="<?php echo $payment_amount; ?>">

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
