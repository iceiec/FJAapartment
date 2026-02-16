<?php
// Include the database connection
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $visitor_name = $_POST['visitor_name'];
    $visitor_contact = $_POST['visitor_contact'];
    $purpose_of_visit = $_POST['purpose_of_visit'];
    $check_in_time = date('Y-m-d H:i:s'); // Current timestamp for check-in time
    $user_Id = $_POST['user_Id'];
    $unit_code = $_POST['unit_code']; // Get the unit code from the form

    try {
        // Prepare the SQL insert statement
        $sql = "INSERT INTO visitor_log (visitor_name, visitor_contact, purpose_of_visit, check_in_time, user_Id, unit_code)
                VALUES (:visitor_name, :visitor_contact, :purpose_of_visit, :check_in_time, :user_Id, :unit_code)";
        
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':visitor_name' => $visitor_name,
            ':visitor_contact' => $visitor_contact,
            ':purpose_of_visit' => $purpose_of_visit,
            ':check_in_time' => $check_in_time,
            ':user_Id' => $user_Id,
            ':unit_code' => $unit_code, // Include the unit code in the parameters
        ]);

        // Get the last inserted visitor ID
        $visitor_id = $conn->lastInsertId();

        // Redirect to the success page after successful registration
        header("Location: qr_checkin_success.php?visitor_id=" . urlencode($visitor_id));
        exit(); // Always call exit after a header redirect
        
    } catch (Exception $e) {
        // Handle any errors during the insert
        echo "Error registering visitor: " . htmlspecialchars($e->getMessage());
    }
}
?>
