<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="src/fja.png">
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen">

<div class="bg-white shadow-lg rounded-lg p-8 w-96">
    <div class="flex justify-center mb-6">
        <img src="src/fja.png" alt="FJA Apartment Logo" class="h-24">
    </div>

    <!-- Check-in Form -->
    <form action="qr_checkinform.php" method="POST" class="mb-4">
        <input type="hidden" name="action" value="checkin">
        <button type="submit" class="w-full bg-green-500 hover:bg-green-600 text-white font-semibold py-3 rounded-md transition duration-300 ease-in-out">
            Check-in
        </button>
    </form>

    <!-- Check-out Form -->
    <form action="qr_checkoutform.php" method="POST">
        <input type="hidden" name="action" value="checkout">
        <button type="submit" class="w-full bg-red-500 hover:bg-red-600 text-white font-semibold py-3 rounded-md transition duration-300 ease-in-out">
            Check-out
        </button>
    </form>
</div>

</body>
</html>
