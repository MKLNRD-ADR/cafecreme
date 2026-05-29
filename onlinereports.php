<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once('C:\xampp\htdocs\TCPDF\tcpdf.php');

// Get filter parameters from the form
$filter_type = isset($_GET['filter_type']) ? $_GET['filter_type'] : 'all';
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : null;
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : '';

// Initialize the WHERE clause
$where_clause = '';

// If filter is by order ID
if ($filter_type == 'order_id' && $order_id) {
    $where_clause = "WHERE o.order_id = $order_id";
}
// If filter is by custom date range
elseif ($filter_type == 'custom' && !empty($start_date) && !empty($end_date)) {
    // Convert start and end dates to the format YYYY-MM-DD if needed, and apply the date-only comparison
    $where_clause = "WHERE DATE(o.order_date) BETWEEN '$start_date' AND '$end_date'";
}
// If no filter is applied (filter_type == 'all')
elseif ($filter_type == 'all') {
    $where_clause = '';  // No filter applied
}

// Create new PDF document
$pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Mike Lenard Adriano');
$pdf->SetTitle('Order Report');
$pdf->SetHeaderData('', '', 'Order Report', '');
$pdf->setHeaderFont([PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN]);
$pdf->setFooterFont([PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA]);
$pdf->SetDefaultMonospacedFont('helvetica');
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
$pdf->SetMargins(PDF_MARGIN_LEFT, '7', PDF_MARGIN_RIGHT);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->SetAutoPageBreak(true, 10);
$pdf->SetFont('helvetica', '', 10);
$pdf->AddPage();

// Add logo
$pdf->Image('C:\xampp\htdocs\logomike.jpg', 260, 5, 20);

// Start HTML content
$html = '
<style>
    h1 {
        font-size: 22px;
        text-align: center;
        color: #333;
        margin-bottom: 50px;
    }
    p {
        font-size: 12px;
        text-align: justify;
        line-height: 1.5;
        margin-bottom: 40px;
    }
    hr {
        border: 0;
        border-top: 3px solid #333;
        margin-bottom: 20px;
    }
    table {
        width: 100%;
        border-collapse: collapse;
    }
    th {
        background-color: #391e10;
        color: white;
        font-size: 12px;
        text-transform: uppercase;
        padding: 8px;
        border: 1px solid #ddd;
    }
    td {
        font-size: 10px;
        padding: 8px;
        text-align: center;
        border: 1px solid #ddd;
    }
    tr:nth-child(even) {
        background-color: #f2f2f2;
    }
</style>

<h1>Online Order Report</h1>
<p>This document provides a detailed report of all online orders from my coffee shop website. It includes key details such as order IDs, customer names, addresses, product names, cart totals, order statuses, and payment methods.</p>

<hr>
<table>
    <thead>
        <tr>
            <th>Order ID</th>
            <th>Customer Name</th>
            <th>Address</th>
            <th>Product Name</th>
            <th>Cart Total</th>
            <th>Order Status</th>
            <th>Payment Method</th>
            <th>Payment Receipt</th>
            <th>Order Date</th>
        </tr>
    </thead>
    <tbody>';

// Database connection
$dbConnection = mysqli_connect("localhost", "root", "", "projects");
if (!$dbConnection) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Query to get order details along with customer and product information
$query = "
    SELECT o.order_id, 
           CONCAT(u.Fname, ' ', u.Lname) AS customername, 
           o.address, 
           o.product_name, 
           o.cart_total, 
           o.order_status, 
           o.payment_method,
           o.receipt_path,
           o.order_date
    FROM orderlist o
    JOIN user_account u ON o.user_id = u.user_id
    $where_clause
";
$result = mysqli_query($dbConnection, $query);

if (!$result) {
    die("Query failed: " . mysqli_error($dbConnection));
}

// Populate table rows
while ($row = mysqli_fetch_assoc($result)) {
    $receiptContent = !empty($row['receipt_path']) 
        ? '<a href="' . htmlspecialchars($row['receipt_path']) . '" target="_blank">View Receipt</a>' 
        : 'No Receipt';

    $html .= '
        <tr>
            <td>' . htmlspecialchars($row['order_id']) . '</td>
            <td>' . htmlspecialchars($row['customername']) . '</td>
            <td>' . htmlspecialchars($row['address']) . '</td>
            <td>' . htmlspecialchars($row['product_name']) . '</td>
            <td>₱' . htmlspecialchars(number_format($row['cart_total'], 2)) . '</td>
            <td>' . htmlspecialchars($row['order_status']) . '</td>
            <td>' . htmlspecialchars($row['payment_method']) . '</td>
            <td>' . $receiptContent . '</td>
            <td>' . htmlspecialchars($row['order_date']) . '</td>
        </tr>';
}

$html .= '
    </tbody>
</table>';

// Write HTML to PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Close and output PDF with the name 'onlinereports.pdf'
$pdf->Output('onlinereports.pdf', 'I'); // 'I' to display in the browser or 'D' to download

// Close the database connection
mysqli_close($dbConnection);
?>
