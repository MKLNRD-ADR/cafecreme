<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once('C:\xampp\htdocs\TCPDF\tcpdf.php');

// Create new PDF document
$pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Mike Lenard Adriano');
$pdf->SetTitle('Inventoy Report');
$pdf->SetHeaderData('', '', 'Inventoy Report', '');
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

<h1>Inventory Report</h1>
<p>
This document provides a detailed report of all inventory items in the coffee shop. It includes key details such as item names, quantities, prices, suppliers, and stock status. This report is intended to assist in managing and monitoring inventory levels effectively.
</p>

<hr>
<table border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr>
            <th>Ingredients ID</th>
            <th>Ingredients Name</th>
            <th>Stock</th>
            <th>Price</th>
            <th>Category</th>
        </tr>
    </thead>
    <tbody>';

// Database connection
$dbConnection = mysqli_connect("localhost", "root", "", "projects");

if (!$dbConnection) {
    die("Connection failed: " . mysqli_connect_error());
}

// Updated query to join ingredients with ingred_category table
$result = mysqli_query($dbConnection, "
    SELECT 
        i.ingred_id, 
        i.ingred_name, 
        i.ingred_stock, 
        i.ingred_price, 
        c.category 
    FROM ingredients i
    JOIN ingred_category c ON i.category_id = c.id
");

if (!$result) {
    die("Query failed: " . mysqli_error($dbConnection));
}

// Populate table rows
while ($row = mysqli_fetch_assoc($result)) {
    $html .= '
        <tr>
            <td>' . $row['ingred_id'] . '</td>
            <td>' . $row['ingred_name'] . '</td>
            <td>' . $row['ingred_stock'] . '</td>
            <td>' . $row['ingred_price'] . '</td>
            <td>' . $row['category'] . '</td>
        </tr>';
}

$html .= '
    </tbody>
</table>';

// Write HTML to PDF
$pdf->writeHTML($html);

// Close and output PDF
$pdf->Output('inventory_report.pdf', 'I');
?>
