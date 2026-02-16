<?php
// Include the database connection file
include 'db.php';

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    // Query to find the token in user_tokens table
    $stmt = $conn->prepare("SELECT user_id FROM user_tokens WHERE token = :token");
    $stmt->bindParam(':token', $token);
    $stmt->execute();

    if ($stmt->rowCount() > 0) {
        // Get the user ID from the result
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $userId = $row['user_id'];

        // Update the user status to verified
        $updateStmt = $conn->prepare("UPDATE Users SET status = 1 WHERE user_Id = :user_id");
        $updateStmt->bindParam(':user_id', $userId);

        if ($updateStmt->execute()) {
            echo "Your account has been verified! You can now log in.";
            
            // Optionally delete the token after verification
            $deleteToken = $conn->prepare("DELETE FROM user_tokens WHERE token = :token");
            $deleteToken->bindParam(':token', $token);
            $deleteToken->execute();
        } else {
            echo "Failed to verify account. Please try again.";
        }
    } else {
        echo "Invalid or expired token.";
    }
} else {
    echo "No token provided.";
}
?>
