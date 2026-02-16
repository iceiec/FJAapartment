<?php
session_start();

// Check if the user is logged in and is a tenant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

// Include the database connection file
include 'db.php';

// Get the user ID from the session
$user_id = $_SESSION['user_id'];

// Prepare and execute the SQL statement to retrieve the user's full name
$stmt = $conn->prepare("SELECT CONCAT(fname, ' ', lname) AS full_name FROM Users WHERE user_Id = :user_id");
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();

// Fetch the user's full name
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$fullName = $user['full_name']; // Full name created in the SQL query

// Log the logout action
$auditStmt = $conn->prepare("INSERT INTO audit_log (user_id, name, action) VALUES (:user_id, :name, :action)");
$auditStmt->bindParam(':user_id', $user_id);
$auditStmt->bindParam(':name', $fullName); // Use the full name here
$action = 'Logout';
$auditStmt->bindParam(':action', $action);
$auditStmt->execute();

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: login.php");
exit();
?>
