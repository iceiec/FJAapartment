<?php
session_start();
include 'db.php';

// Ensure the user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check if the file was uploaded without errors
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
        $fileTmpPath = $_FILES['profile_picture']['tmp_name'];
        $fileName = $_FILES['profile_picture']['name'];
        $fileSize = $_FILES['profile_picture']['size'];
        $fileType = $_FILES['profile_picture']['type'];

        // Specify the directory where the uploaded file will be saved
        $uploadFileDir = 'uploads/';
        $dest_path = $uploadFileDir . basename($fileName);

        // Check if the directory exists, if not, create it
        if (!is_dir($uploadFileDir)) {
            mkdir($uploadFileDir, 0777, true);
        }

        // Validate file type (optional)
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        if (!in_array($fileType, $allowedTypes)) {
            echo "Error: Only JPG, PNG, and GIF files are allowed.";
            exit();
        }

        // Move the file to the specified directory
        if (move_uploaded_file($fileTmpPath, $dest_path)) {
            // Update the user's profile picture path in the database
            $stmt = $conn->prepare("UPDATE users SET profile_picture = :profile_picture WHERE user_Id = :user_id");
            $stmt->bindParam(':profile_picture', $dest_path);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->execute();

            $_SESSION['success'] = "Profile picture updated successfully!";
            header("Location: tenant_profile.php"); // Redirect back to the profile page
            exit();
        } else {
            echo "Error: There was an error uploading your file.";
        }
    } else {
        echo "Error: " . $_FILES['profile_picture']['error'];
    }
}
?>
