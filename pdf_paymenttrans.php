<?php
// Include the database connection
require 'db.php';

// Initialize filter variables
$filterUserId = '';
$filterStartDate = '';
$filterEndDate = '';

// Pagination variables
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1; // Get the current page number, default to 1
$limit = 3; // Number of records per page
$offset = ($page - 1) * $limit; // Calculate the offset

// Prepare SQL query with or without filter based on the request method
$sql = "
    SELECT 
        p.payment_Id AS `Payment ID`, 
        u.fname AS `First Name`, 
        u.lname AS `Last Name`,
        t.unit_code AS `Unit Code`,
        p.payment_method AS `Payment Method`,
        p.payment_tc AS `Payment Type`, 
        p.payment_status AS `Payment Status`, 
        p.payment_amount AS `Amount Paid`, 
        t.transaction_total AS `Transaction Total`, 
        t.contract_range AS `Contract Range`, 
        t.status AS `Transaction Status`, 
        p.created_at AS `Payment Date`
    FROM 
        payments p
    JOIN 
        transactions t ON p.trans_Id = t.transaction_Id
    JOIN 
        users u ON t.user_Id = u.user_Id
    WHERE 1=1
";

// Check if filter is set and append to the query
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!empty($_POST['filter_user_id'])) {
        $filterUserId = $_POST['filter_user_id'];
        $sql .= " AND p.payment_Id LIKE :paymentId"; // Append the payment ID filter
    }

    if (!empty($_POST['start_date']) && !empty($_POST['end_date'])) {
        $filterStartDate = $_POST['start_date'];
        $filterEndDate = $_POST['end_date'];
        $sql .= " AND p.created_at BETWEEN :startDate AND :endDate"; // Append the date range filter
    }
}

// Finalize the SQL query with order and pagination
$sql .= " ORDER BY p.created_at DESC LIMIT :limit OFFSET :offset";

// Prepare and execute the query
$stmt = $conn->prepare($sql);
if (!empty($filterUserId)) {
    $stmt->bindValue('paymentId', '%' . $filterUserId . '%', PDO::PARAM_STR); // Use LIKE for partial matching
}
if (!empty($filterStartDate) && !empty($filterEndDate)) {
    $stmt->bindValue('startDate', $filterStartDate, PDO::PARAM_STR); // Bind start date
    $stmt->bindValue('endDate', $filterEndDate, PDO::PARAM_STR); // Bind end date
}
$stmt->bindValue('limit', $limit, PDO::PARAM_INT); // Set limit
$stmt->bindValue('offset', $offset, PDO::PARAM_INT); // Set offset
$stmt->execute();

// Fetch all results
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get total records for pagination
$countSql = "
    SELECT COUNT(*)
    FROM payments p 
    JOIN transactions t ON p.trans_Id = t.transaction_Id 
    JOIN users u ON t.user_Id = u.user_Id
    WHERE 1=1
";
if (!empty($filterUserId)) {
    $countSql .= " AND p.payment_Id LIKE :paymentId";
}
if (!empty($filterStartDate) && !empty($filterEndDate)) {
    $countSql .= " AND p.created_at BETWEEN :startDate AND :endDate";
}

$countStmt = $conn->prepare($countSql);
if (!empty($filterUserId)) {
    $countStmt->bindValue('paymentId', '%' . $filterUserId . '%', PDO::PARAM_STR);
}
if (!empty($filterStartDate) && !empty($filterEndDate)) {
    $countStmt->bindValue('startDate', $filterStartDate, PDO::PARAM_STR);
    $countStmt->bindValue('endDate', $filterEndDate, PDO::PARAM_STR);
}
$countStmt->execute();
$totalRecords = $countStmt->fetchColumn();
$totalPages = ceil($totalRecords / $limit); // Calculate total pages

// Include TCPDF library
require_once('tcpdf/tcpdf.php'); // Adjust the path as necessary

// Create a new PDF document
$pdf = new TCPDF();

// Set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('FJA Apartment');
$pdf->SetTitle('Payment Transaction Report');
$pdf->SetSubject('Payment Transaction Report');
$pdf->SetKeywords('TCPDF, PDF, report, payment');

// Set default header data
$pdf->SetHeaderData('', 0, 'Payment Transaction Report', 'Generated on: ' . date('Y-m-d H:i:s'));

// Set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// Set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// Add a page
$pdf->AddPage();

// Prepare the HTML table for the PDF
$html = '<h1>Payment Transaction Report</h1>';
$html .= '<table border="1" cellpadding="5">
    <thead>
        <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Unit Code</th>
            <th>Method</th>
            <th>Payment Type</th>
            <th>Payment Status</th>
            <th>Paid</th>
            <th>Total</th>
            <th>Contract Range</th>
            <th>Transaction Status</th>
            <th>Payment Date</th>
        </tr>
    </thead>
    <tbody>';

if ($results) {
    foreach ($results as $row) {
        $html .= '<tr>
            <td>' . htmlspecialchars($row['Payment ID']) . '</td>
            <td>' . htmlspecialchars($row['First Name'] . ' ' . $row['Last Name']) . '</td>
            <td>' . htmlspecialchars($row['Unit Code']) . '</td>
            <td>' . htmlspecialchars($row['Payment Method']) . '</td>
            <td>' . htmlspecialchars($row['Payment Type']) . '</td>
            <td>' . htmlspecialchars($row['Payment Status']) . '</td>
            <td>' . number_format($row['Amount Paid'], 2) . '</td>
            <td>' . number_format($row['Transaction Total'], 2) . '</td>
            <td>' . htmlspecialchars($row['Contract Range']) . '</td>
            <td>' . htmlspecialchars($row['Transaction Status']) . '</td>
            <td>' . htmlspecialchars(date('Y-m-d H:i:s', strtotime($row['Payment Date']))) . '</td>
        </tr>';
    }
} else {
    $html .= '<tr><td colspan="11" align="center">No records found</td></tr>';
}

$html .= '</tbody></table>';

// Output HTML content to PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Define the file path to save the PDF
$filePath = 'path/to/your/directory/payment_transaction_report.pdf'; // Change this to your desired directory

// Output PDF document to a file or for download
$pdf->Output($filePath, 'D'); // D for download or F for saving to the file

exit();
?>
