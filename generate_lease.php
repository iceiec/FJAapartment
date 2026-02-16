<?php
session_start();
include 'db.php';

// Check if the user is logged in and is a tenant
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'tenant') {
    header("Location: login.php");
    exit();
}

// Fetch the transaction ID from the URL
$transaction_id = isset($_GET['transaction_id']) ? intval($_GET['transaction_id']) : null;
if (!$transaction_id) {
    echo "Invalid transaction ID!";
    exit();
}

// Fetch transaction details
$stmt = $conn->prepare("SELECT t.*, u.unit_name, u.price, u.unit_code FROM transactions t
                        JOIN units u ON t.unit_code = u.unit_code 
                        WHERE t.transaction_Id = :transaction_id");
$stmt->bindParam(':transaction_id', $transaction_id);
$stmt->execute();
$transaction = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$transaction) {
    echo "Transaction not found!";
    exit();
}

// Fetch tenant's full name
$stmt = $conn->prepare("SELECT fname, lname FROM users WHERE user_Id = :user_id");
$stmt->bindParam(':user_id', $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);
$tenant_full_name = htmlspecialchars($user['fname'] . ' ' . $user['lname']);

// Include TCPDF library
require_once('tcpdf/tcpdf.php'); // Adjust the path as necessary

// Create a new PDF document
$pdf = new TCPDF();

// Set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('FJA Apartment');
$pdf->SetTitle('Lease Agreement');
$pdf->SetSubject('Lease Agreement');
$pdf->SetKeywords('TCPDF, PDF, lease, agreement');

// Set default header data
$pdf->SetHeaderData('', 0, 'Lease Agreement', '');

// Set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// Set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// Set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// Add a page
$pdf->AddPage();

// Prepare the content for the lease agreement
$lease_agreement = "
<h1>Lease Agreement</h1>
<h2>Property Information</h2>
<p>Unit Name: {$transaction['unit_name']}</p>
<p>Unit Code: {$transaction['unit_code']}</p>
<p>Monthly Rent: {$transaction['price']} PHP</p>
<h2>Tenant Information</h2>
<p>Name: {$tenant_full_name}</p>
<h2>Terms and Conditions</h2>
<p>This lease agreement is made between the landlord and the tenant...</p>
<h3>Signature:</h3>
<p>____________________</p>
";

// Write the content to the PDF
$pdf->writeHTML($lease_agreement, true, false, true, false, '');

// Close and output PDF document
$pdf->Output("lease_agreement_{$transaction_id}.pdf", 'D'); // D for download

exit();
?>
