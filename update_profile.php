<?php
session_start();
include 'db.php';

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Check if the form is submitted and if the contact number is provided
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_number'], $_POST['civil_status'])) {
    $contact_number = $_POST['contact_number'];
    $civil_status = $_POST['civil_status'];
    $user_id = $_SESSION['user_id'];

    // Update contact number and civil status in the database
    $stmt = $conn->prepare("UPDATE users SET contact_number = :contact_number, civil_status = :civil_status WHERE user_id = :user_id");
    $stmt->bindParam(':contact_number', $contact_number);
    $stmt->bindParam(':civil_status', $civil_status);
    $stmt->bindParam(':user_id', $user_id);

    if ($stmt->execute()) {
        // Set success message in session
        $_SESSION['success'] = "Profile updated successfully.";
        
        // Redirect back to the profile page
        header("Location: tenant_profile.php");
        exit();
    } else {
        echo "Error updating profile.";
    }
}
?>
