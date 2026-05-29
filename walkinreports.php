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

// Filter by order_id if specified
if ($filter_type == 'order_id' && $order_id) {
    $where_clause = "WHERE op.order_id = $order_id";
}

// Filter by custom date range if specified
if ($filter_type == 'custom' && !empty($start_date) && !empty($end_date)) {
    // Convert the start and end date to a format that matches the date part of order_date
    $where_clause = "WHERE DATE(op.order_date) BETWEEN '$start_date' AND '$end_date'";
}

// If no filter is applied (filter_type == 'all'), no WHERE clause is needed
if ($filter_type == 'all') {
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

<h1>Walk-in Order Report</h1>
<p> This document provides a detailed report of all walk-in orders from my coffee shop. It includes key details such as order IDs, product names, cup sizes, addons, quantities, total prices, and order dates. </p>

<hr>
<table border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr>
            <th>Order ID</th>
            <th>Product Name</th>
            <th>Cup Size</th>
            <th>Addons</th>
            <th>Quantity</th>
            <th>Total Price</th>
            <th>Order Date</th>
        </tr>
    </thead>
    <tbody>';

// Database connection
$dbConnection = mysqli_connect("localhost", "root", "", "projects");
if (!$dbConnection) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Query to get order details along with product information based on filter
$query = "
    SELECT 
        op.order_id, 
        p.product_name, 
        op.cup_size, 
        op.addons, 
        op.quantity, 
        op.total_price, 
        op.order_date
    FROM orders_pos op
    JOIN products p ON op.product_id = p.product_id
    $where_clause
";
$result = mysqli_query($dbConnection, $query);

if (!$result) {
    die("Query failed: " . mysqli_error($dbConnection));
}

// Populate table rows
while ($row = mysqli_fetch_assoc($result)) {
    $html .= '
        <tr>
            <td>' . $row['order_id'] . '</td>
            <td>' . $row['product_name'] . '</td>
            <td>' . $row['cup_size'] . '</td>
            <td>' . $row['addons'] . '</td>
            <td>' . $row['quantity'] . '</td>
            <td>' . $row['total_price'] . '</td>
            <td>' . $row['order_date'] . '</td>
        </tr>';
}

$html .= '
    </tbody>
</table>';

// Write HTML to PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Close and output PDF
$pdf->Output('order_walkin_report.pdf', 'I');

// Close the database connection
mysqli_close($dbConnection);
?>
