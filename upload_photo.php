<?php
// Include the database connection file
include 'db.php';

// Check if the form is submitted and the file is uploaded
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['image'])) {
    $unitCode = $_POST['unit_id']; // Get the unit ID from the form
    $file = $_FILES['image']; // Get the uploaded file information

    // Directory to store the uploaded images
    $uploadDir = 'uploads/'; // Set your upload directory
    $imagePath = ''; // Initialize image path variable

    // Ensure the file upload is successful
    if (isset($file) && $file['error'] === UPLOAD_ERR_OK) {
        // Extract file details
        $fileName = basename($file['name']);
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $fileType = $file['type'];
        $fileError = $file['error'];

        // Set the allowed file types for upload (image files)
        $allowedFileTypes = ['image/jpeg', 'image/png', 'image/gif'];

        // Validate the file type
        if (!in_array($fileType, $allowedFileTypes)) {
            echo "<script>alert('Only JPEG, PNG, and GIF files are allowed.');</script>";
            exit;
        }

        // Check if there were any errors during the file upload
        if ($fileError !== UPLOAD_ERR_OK) {
            echo "<script>alert('There was an error uploading your file.');</script>";
            exit;
        }

        // Limit file size to 5MB
        if ($fileSize > 5000000) {
            echo "<script>alert('The file is too large.');</script>";
            exit;
        }

        // Set the target file path, renaming the file using the unit code
        $targetFilePath = $uploadDir . $unitCode . "_" . $fileName;

        // Move the uploaded file to the target directory
        if (move_uploaded_file($fileTmpName, $targetFilePath)) {
            // Update the unit's photo information in the database
            try {
                $sql = "UPDATE units SET image_path = :image_path WHERE unit_code = :unit_code";
                $stmt = $conn->prepare($sql);
                $stmt->bindValue(':image_path', $targetFilePath);
                $stmt->bindValue(':unit_code', $unitCode);
                $stmt->execute();

                // Use JavaScript to show an alert and redirect
                echo "<script>
                    alert('File uploaded and unit updated successfully!');
                    window.location.href = 'unitlist.php';
                </script>";
                exit;
            } catch (PDOException $e) {
                echo "<script>alert('Error updating the database: " . $e->getMessage() . "');</script>";
            }
        } else {
            echo "<script>alert('There was an error moving the uploaded file.');</script>";
        }
    } else {
        echo "<script>alert('File upload failed. Error code: " . $file['error'] . "');</script>";
    }
}
?>
