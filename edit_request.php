<?php
// Start session and include the database connection
session_start();
include 'db.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Check if request_id is set in the URL
if (!isset($_GET['request_id'])) {
    echo "No request selected.";
    exit();
}

// Get the request_id from the URL
$request_id = $_GET['request_id'];

// Fetch the maintenance request details
$stmt = $conn->prepare("SELECT mr.*, u.fname, u.lname
                        FROM maintenance_requests mr
                        JOIN users u ON mr.user_Id = u.user_Id
                        WHERE mr.id = ?");
$stmt->execute([$request_id]);
$request = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if the request exists
if (!$request) {
    echo "No request found with ID: " . htmlspecialchars($request_id);
    exit();
}

// Handle form submission to update cause and estimated cost
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cause = $_POST['cause'];
    $estimated_cost = $_POST['estimated_cost'];

    // Update the maintenance request details
    $stmt = $conn->prepare("UPDATE maintenance_requests 
                            SET cause = ?, estimated_cost = ?, updated_at = NOW() 
                            WHERE id = ?");
    $stmt->execute([$cause, $estimated_cost, $request_id]);

    // Redirect to avoid form resubmission
    header("Location: view_request_details.php?request_id=" . $request_id . "&success=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Maintenance Request</title>
</head>
<body>

<h1>Edit Maintenance Request</h1>

<h2>Requester Information</h2>
<p><strong>Name:</strong> <?php echo htmlspecialchars($request['fname'] . ' ' . $request['lname']); ?></p>

<h2>Request Details</h2>
<p><strong>Request ID:</strong> <?php echo htmlspecialchars($request['id']); ?></p>
<p><strong>Utility Type:</strong> <?php echo htmlspecialchars($request['utility_type']); ?></p>
<p><strong>Priority:</strong> <?php echo htmlspecialchars($request['priority']); ?></p>
<p><strong>Location:</strong> <?php echo htmlspecialchars($request['location']); ?></p>
<p><strong>Description:</strong> <?php echo htmlspecialchars($request['description']); ?></p>

<!-- Form to edit the cause and estimated cost -->
<form method="POST">
    <label for="cause">Cause:</label>
    <select name="cause" id="cause">
        <option value="tenant" <?php echo $request['cause'] === 'tenant' ? 'selected' : ''; ?>>Tenant</option>
        <option value="wear and tear" <?php echo $request['cause'] === 'wear and tear' ? 'selected' : ''; ?>>Wear and Tear</option>
        <option value="other" <?php echo $request['cause'] === 'other' ? 'selected' : ''; ?>>Other</option>
    </select><br><br>

    <label for="estimated_cost">Estimated Cost:</label>
    <input type="number" step="0.01" name="estimated_cost" id="estimated_cost" 
           value="<?php echo htmlspecialchars($request['estimated_cost']); ?>"><br><br>

    <button type="submit">Update Request</button>
</form>

<!-- Optional: Add a back button -->
<p><a href="view_request_details.php?request_id=<?php echo htmlspecialchars($request_id); ?>">Back to Request Details</a></p>

</body>
</html>
