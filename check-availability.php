<?php
// Include the database connection file
include 'db.php';
session_start();  // Start the session

// Fetch units from the database
$sql = "SELECT * FROM units";
$stmt = $conn->prepare($sql);
$stmt->execute();
$units = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Define image paths for each unit
$unitImages = [
    'BLOCK-1' => ['src/id1.jpg', 'src/unit1_image2.jpg', 'src/unit1_image3.jpg'],
    'BLOCK-2' => ['src/unit2_image1.jpg', 'src/unit2_image2.jpg'],
    'BLOCK-3' => ['src/unit3_image1.jpg', 'src/unit3_image2.jpg', 'src/unit3_image3.jpg'],
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Availability | FJA Apartment</title>
    <link rel="icon" type="image/png" href="src/fja.png">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        /* Hide modal initially */
        .modal {
            display: none;
        }
        .blurred {
            filter: blur(5px);
            transition: filter 0.3s ease;
        }
        .large-image {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 20;
            background-color: rgba(0, 0, 0, 0.8);
            padding: 20px;
        }
        .large-image img {
            max-width: 90vw;
            max-height: 90vh;
        }
    </style>

    <script>
        function showModal(unit) {
            const modal = document.getElementById('unitModal');
            const content = document.getElementById('mainContent');

            // Set modal content
            document.getElementById('modalUnitName').textContent = unit.unit_name;
            document.getElementById('modalUnitDescription').textContent = unit.description;
            document.getElementById('modalUnitPrice').textContent = 'PHP ' + parseFloat(unit.price).toLocaleString() + ' / month';
            document.getElementById('modalUnitCode').textContent = 'UNIT CODE: ' + unit.unit_code;
            document.getElementById('modalUnitStatus').textContent = unit.unit_status;

            // Handle multiple images
            const images = <?php echo json_encode($unitImages); ?>[unit.unit_code];
            const modalImages = document.getElementById('modalImages');
            modalImages.innerHTML = ''; // Clear previous images

            images.forEach(image => {
                const imgElement = document.createElement('img');
                imgElement.src = image;
                imgElement.className = 'w-32 h-32 object-cover rounded-lg cursor-pointer'; // Adjust styles as needed
                imgElement.onclick = () => showLargeImage(image); // Add click handler to show large image
                modalImages.appendChild(imgElement);
            });

            // Show the modal and blur the background
            modal.style.display = 'block';
            content.classList.add('blurred');
        }

        function closeModal() {
            // Hide the modal and remove blur from the background
            const modal = document.getElementById('unitModal');
            const content = document.getElementById('mainContent');
            modal.style.display = 'none';
            content.classList.remove('blurred');
            hideLargeImage(); // Hide the large image if modal is closed
        }

        function showLargeImage(src) {
            const largeImageContainer = document.getElementById('largeImageContainer');
            const largeImage = document.getElementById('largeImage');
            largeImage.src = src;
            largeImageContainer.style.display = 'block'; // Show the large image
        }

        function hideLargeImage() {
            const largeImageContainer = document.getElementById('largeImageContainer');
            largeImageContainer.style.display = 'none'; // Hide the large image
        }
    </script>
</head>
<body class="bg-gray-100">

    <header class="bg-white shadow-md border-b-4 border-green-500 sticky top-0 z-50">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <div class="flex justify-between items-center py-4">
                <!-- Left Logo -->
                <div>
                    <img src="src/fja.png" alt="FJA Apartment Logo" class="h-auto w-[7.5rem]">
                </div>

                <!-- Right Navigation -->
                <nav>
                    <ul class="flex space-x-6">
                        <li><a href="index.php" class="text-lg text-gray-700 hover:text-green-500">Home</a></li>
                        <li><a href="check-availability.php" class="text-lg text-gray-700 hover:text-green-500"><b>Units</b></a></li>
                        <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">Inquiries</a></li>
                        <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">FAQs</a></li>
                        <li><a href="#" class="text-lg text-gray-700 hover:text-green-500">About</a></li>
                        <li class="border-l border-gray-300 pl-6">
                            <a href="login.php" class="bg-green-500 text-lg text-white py-2 px-4 rounded hover:bg-green-600">Login</a>
                        </li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <!-- Main Content Section (Wrapped in a div with an ID for applying blur) -->
    <div id="mainContent">
        <section class="container mx-auto px-6 py-12">

            <!-- Display Units in Card Layout -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php if (!empty($units)): ?>
                    <?php foreach ($units as $unit): ?>
                        <!-- Wrap the card in a clickable div that triggers modal -->
                        <div onclick="showModal(<?php echo htmlspecialchars(json_encode($unit)); ?>)" class="cursor-pointer bg-white shadow-lg rounded-lg overflow-hidden hover:shadow-xl transition-shadow duration-300">
                            <!-- Image -->
                            
                            <!-- Unit Information -->
                            <div class="p-6">
                                <h3 class="text-xl font-semibold text-gray-800"><?php echo $unit['unit_name']; ?></h3>
                                <p class="text-gray-600 mt-2"><?php echo $unit['description']; ?></p>
                                <p class="text-gray-800 font-bold mt-4">PHP <?php echo number_format($unit['price'], 2); ?> / month</p>
                            </div>

                            <!-- Action Buttons -->
                            <div class="p-6 flex justify-between items-center">
                                <span class="text-gray-500 text-sm"><b>UNIT CODE: <?php echo $unit['unit_code']; ?></b></span>
                                <span class="text-gray-500 text-sm"><b><?php echo $unit['unit_status']; ?></b></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-gray-700">No units available at the moment.</p>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- Modal for Unit Details -->
    <div id="unitModal" class="modal fixed z-10 inset-0 overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-lg mx-auto p-6">
                <!-- Modal Header -->
                <div class="flex justify-between items-center border-b pb-3">
                    <h2 id="modalUnitName" class="text-2xl font-semibold text-gray-800"></h2>
                    <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600">
                        &times;
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="mt-4">
                    <div id="modalImages" class="flex space-x-2 mt-4 overflow-x-auto"></div> <!-- New image container -->
                    <p id="modalUnitDescription" class="text-gray-700 mt-4"></p>
                    <p id="modalUnitPrice" class="text-gray-800 font-bold mt-4"></p>
                    <p id="modalUnitCode" class="text-gray-500 mt-2"></p>
                    <p id="modalUnitStatus" class="text-gray-500 mt-2"></p>
                </div>

                <!-- Modal Footer -->
                <div class="mt-6 text-right">
                    <button onclick="closeModal()" class="bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Large Image Container -->
    <div id="largeImageContainer" class="large-image">
        <img id="largeImage" src="" alt="Large View" onclick="hideLargeImage()" class="cursor-pointer">
    </div>

    <footer class="bg-white text-gray-800 py-8">
        <div class="container mx-auto px-6 max-w-screen-xl">
            <!-- Bottom Bar -->
            <div class="border-t border-gray-300 mt-8 pt-6 text-center">
                <p>&copy; 2024 FJA Apartment. All rights reserved.</p>
            </div>
        </div>
    </footer>

</body>
</html>
