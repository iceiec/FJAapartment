<?php
session_start(); // Start the session

// Include the database connection
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get the visitor ID from the form
    $visitor_id = $_POST['visitor_id'];
    $time_out = date('Y-m-d H:i:s'); // Current timestamp for checkout time

    try {
        // Prepare the SQL update statement to check if checkout_time is NULL
        $sql = "UPDATE visitor_log 
                SET checkout_time = :time_out 
                WHERE id = :visitor_id AND checkout_time IS NULL"; // Ensure checkout_time is NULL for the checkout to proceed
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':time_out' => $time_out,
            ':visitor_id' => $visitor_id
        ]);

        if ($stmt->rowCount() > 0) {
            header("Location: qr_checkout_success.php?visitor_id=" . urlencode($visitor_id));
        } else {
            $_SESSION['error_message'] = "Error: Visitor ID not found or you have already checked out.";
            header("Location: qr_checkoutform.php"); // Redirect back to the checkout page
            exit;
        }
    } catch (Exception $e) {
        // Handle any errors during the update
        $_SESSION['error_message'] = "Error during checkout: " . htmlspecialchars($e->getMessage());
        header("Location: qr_checkoutform.php"); // Redirect back to the form on error
        exit;
    }
}
