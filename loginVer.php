<?php
// Include the database connection file
include 'db.php';
session_start(); // Start a new session or resume the existing one

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get the posted form data
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Prepare and execute the SQL statement to retrieve the user and their unit code
    $stmt = $conn->prepare("
        SELECT 
            u.*, 
            t.unit_code,
            CONCAT(u.lname, ', ', u.fname, ' ', COALESCE(u.mname, '')) AS full_name 
        FROM Users u 
        LEFT JOIN transactions t ON u.user_Id = t.user_Id 
        WHERE u.email = :email
        LIMIT 1
    ");
    $stmt->bindParam(':email', $email);
    $stmt->execute();

    // Check if the user exists
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Verify the password
        if (password_verify($password, $user['password'])) {
            // Check the user's status
            if ($user['status'] == 2) {
                $_SESSION['error'] = "Your account is not verified. Please check your email for verification instructions.";
            } else {
                // Password is correct; set session variables
                $_SESSION['user_id'] = $user['user_Id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name']; // Store formatted full name in session
                $_SESSION['email'] = $user['email']; // Store email in session
                $_SESSION['unit_code'] = $user['unit_code'] ?? 'No unit assigned'; // Store unit code in session, default to 'No unit assigned'

                // Log the login action
                $fullName = $user['full_name'];
                $auditStmt = $conn->prepare("INSERT INTO audit_log (user_id, name, action) VALUES (:user_id, :name, :action)");
                $auditStmt->bindParam(':user_id', $user['user_Id']);
                $auditStmt->bindParam(':name', $fullName);
                $action = 'Login';
                $auditStmt->bindParam(':action', $action);
                $auditStmt->execute();

                // Redirect based on the user's role
                if ($user['role'] == 'tenant') {
                    header("Location: tenant_dashboard.php");
                    exit();
                } elseif ($user['role'] == 'admin') {
                    header("Location: admin_dashboard.php");
                    exit();
                } else {
                    $_SESSION['error'] = "Invalid role. Please contact support.";
                }
            }
        } else {
            $_SESSION['error'] = "Invalid password. Please try again.";
        }
    } else {
        $_SESSION['error'] = "No user found with this email. Please register.";
    }

    // Redirect back to login.php to display the message
    header("Location: login.php");
    exit();
}
?>