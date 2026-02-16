<?php
session_start();

// Check if the user is logged in and has the 'admin' role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    // If the user is not an admin, redirect to the login page
    header("Location: login.php");
    exit();
}

// Include the database connection
include 'db.php';

// Check if the form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Sanitize and validate form data
    $lname = trim($_POST['lname']);
    $fname = trim($_POST['fname']);
    $address = trim($_POST['address']);
    $email = trim($_POST['email']);

    $role = 'worker'; // Assuming role is 'worker', adjust if necessary

    // Insert data into the database
    try {
        // Prepare the SQL statement to insert worker data
        $sql = "INSERT INTO users (fname, lname, email, address, role) 
                VALUES (:fname, :lname, :address, :email, :role)";
        
        // Prepare the statement
        $stmt = $conn->prepare($sql);

        // Bind parameters to the SQL query
        $stmt->bindParam(':fname', $fname);
        $stmt->bindParam(':lname', $lname);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':role', $role);

        // Execute the statement
        $stmt->execute();

        // Success message
        echo "<h2>Worker registered successfully!</h2>";
        
    } catch (PDOException $e) {
        // Error message if insertion fails
        echo "Error: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Registration</title>
    <style>
        .button {
            padding: 10px 20px;
            font-size: 16px;
            color: white;
            background-color: #4CAF50;
            text-decoration: none;
            border-radius: 5px;
            cursor: pointer;
        }
        .button:hover {
            background-color: #45a049;
        }
    </style>
</head>
<body>

    <h2>Worker registered successfully!</h2>

    <!-- Button to navigate to worker registration page using an anchor link -->
    <a href="add_worker.php" class="button">Go to Worker Registration</a>
    <!-- Or button to navigate to dashboard -->
    <a href="admin_dashboard.php" class="button">Go to Dashboard</a>

</body>
</html>
