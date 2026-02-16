<?php
session_start();
include 'db.php';

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Get the request ID from the URL
if (isset($_GET['request_id'])) {
    $request_id = $_GET['request_id'];

    // Fetch the list of available workers
    $stmt = $conn->prepare("SELECT worker_id, fname, lname FROM Workers");
    $stmt->execute();
    $workers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // If request_id is not provided, redirect to the admin review page
    header("Location: admin_maintenance_review.php");
    exit();
}

// Handle form submission to assign the worker
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $worker_id = $_POST['worker_id'];

    // Update the maintenance request with the worker's ID
    $stmt = $conn->prepare("UPDATE maintenance_requests SET worker_id = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$worker_id, $request_id]);

    // Redirect with success message
    header("Location: admin_maintenance_review.php?assigned=1");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assign Worker</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="src/fja.png">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

<div class="bg-white shadow-md rounded-lg p-8 w-96">
    <div class="flex justify-center mb-4">
        <img src="src/fja.png" alt="FJA Apartment Logo" class="h-24">
    </div>
    <h1 class="text-2xl font-semibold mb-4 text-green-600 text-center">Assign Worker to Maintenance Request</h1>

    <form action="assign_worker.php?request_id=<?php echo htmlspecialchars($request_id); ?>" method="POST">
        <label for="worker_id" class="block text-gray-700 font-medium mb-2">Select Worker:</label>
        <select name="worker_id" id="worker_id" required class="block w-full p-2 border border-gray-300 rounded-md mb-4">
            <?php foreach ($workers as $worker): ?>
                <option value="<?php echo htmlspecialchars($worker['worker_id']); ?>">
                    <?php echo htmlspecialchars($worker['fname'] . ' ' . $worker['lname']); ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white font-semibold py-2 px-4 rounded-md transition">Assign Worker</button>
    </form>

    <div class="mt-4 text-center">
        <a href="admin_maintenance_review.php" class="text-gray-600 hover:underline">Back to Maintenance Requests</a>
    </div>
</div>

</body>
</html>
