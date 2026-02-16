<?php
// Include the database connection
include 'db.php';

// Fetch tenant IDs and their occupied unit codes
$users = [];
try {
    $sql = "SELECT u.user_Id, t.unit_code 
            FROM users u 
            JOIN transactions t ON u.user_Id = t.user_Id 
            WHERE u.role = 'tenant' AND t.status = 'completed'";
    $stmt = $conn->query($sql);
    $users = $stmt->fetchAll();
} catch (Exception $e) {
    // Handle any errors during the fetch
    echo "Error fetching users: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visitor QR Registration</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        function updateUnitCode() {
            const userIdSelect = document.getElementById('user_Id');
            const unitCodeInput = document.getElementById('unit_code');

            // Clear the current value
            unitCodeInput.value = '';

            // Get the selected tenant ID
            const selectedUserId = userIdSelect.value;

            // Populate the unit code input based on selected tenant
            <?php foreach ($users as $user): ?>
                if (selectedUserId === '<?php echo $user['user_Id']; ?>') {
                    // Set the unit code input value
                    unitCodeInput.value = '<?php echo $user['unit_code']; ?>';
                }
            <?php endforeach; ?>
        }

        function validateForm(event) {
            const userIdSelect = document.getElementById('user_Id');
            if (userIdSelect.value === "") {
                alert("Please select a tenant ID.");
                event.preventDefault(); // Prevent form submission
            }
        }
    </script>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

    <div class="w-full max-w-md p-8 bg-white rounded-lg shadow-lg">
        <div class="flex flex-col items-center mb-6">
            <img src="src/fja.png" alt="FJA Apartment Logo" class="h-24 mb-4">
            <h1 class="text-2xl font-semibold text-gray-800">Visitor QR Registration</h1>
        </div>
        
        <!-- Add onsubmit to trigger the validation -->
        <form action="qrform_register.php" method="POST" class="space-y-4" onsubmit="validateForm(event)">
            <div>
                <label for="user_Id" class="block text-sm font-medium text-gray-700">Tenant ID:</label>
                <select id="user_Id" name="user_Id" required onchange="updateUnitCode()" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500">
                    <option value="">Select a Tenant</option>
                    <?php
                    if (count($users) > 0) {
                        foreach ($users as $user) {
                            echo "<option value='" . $user['user_Id'] . "'>" . $user['user_Id'] . "</option>";
                        }
                    } else {
                        echo "<option value=''>No users found</option>";
                    }
                    ?>
                </select>
            </div>

            <div>
                <label for="unit_code" class="block text-sm font-medium text-gray-700">Unit Code:</label>
                <input type="text" id="unit_code" name="unit_code" required readonly class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500" />
            </div>

            <div>
                <label for="visitor_name" class="block text-sm font-medium text-gray-700">Name:</label>
                <input type="text" id="visitor_name" name="visitor_name" required class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500" />
            </div>

            <div>
                <label for="visitor_contact" class="block text-sm font-medium text-gray-700">Contact:</label>
                <input type="text" id="visitor_contact" name="visitor_contact" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500" placeholder="09XX XXX XXXX" pattern="(\+63|0)9\d{9}"
 />
            </div>

            <div>
                <label for="purpose_of_visit" class="block text-sm font-medium text-gray-700">Purpose of Visit:</label>
                <textarea id="purpose_of_visit" name="purpose_of_visit" class="mt-1 block w-full border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-green-500 focus:border-green-500"></textarea>
            </div>

            <div>
                <input type="submit" value="Register" class="w-full bg-green-500 text-white py-2 rounded-md hover:bg-green-600 transition duration-200">
            </div>
        </form>
    </div>

</body>
</html>
