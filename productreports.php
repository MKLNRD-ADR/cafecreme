<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once('C:\xampp\htdocs\TCPDF\tcpdf.php');

// Create new PDF document
$pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('Mike Lenard Adriano');
$pdf->SetTitle('Products Report');
$pdf->SetHeaderData('', '', 'Products Report', '');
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

<h1>Products Report</h1>

<p> This document provides a detailed report of all products in the coffee shop, along with their ingredients. It includes key details such as product names, ingredients, quantities, prices, suppliers, and stock status. This report is intended to assist in managing and monitoring product supplies and ingredient levels effectively. </p>

<hr>
<table border="1" cellpadding="5" cellspacing="0">
    <thead>
        <tr>
            <th>Product ID</th>
            <th>Product Name</th>
            <th>Price</th>
            <th>Base</th>
            <th>Flavor</th>
            <th>Toppings</th>
            <th>Category</th>
            <th>Sold</th>
            <th>Quantity</th>
        </tr>
    </thead>
    <tbody>';

// Database connection
$dbConnection = mysqli_connect("localhost", "root", "", "projects");

if (!$dbConnection) {
    die("Connection failed: " . mysqli_connect_error());
}

// Updated query to fetch base, flavor, and toppings from ingredients tables
$result = mysqli_query($dbConnection, "
    SELECT 
        p.product_id, 
        p.product_name, 
        p.Price, 
        i_base.ingred_name AS base, 
        i_flavor.ingred_name AS flavor, 
        i_toppings.ingred_name AS toppings, 
        c.category_name, 
        p.sold, 
        p.quantity
    FROM products p
    JOIN category c ON p.category_id = c.id
    LEFT JOIN ingredients i_base ON p.base_id = i_base.ingred_id
    LEFT JOIN ingredients i_flavor ON p.flavor_id = i_flavor.ingred_id
    LEFT JOIN ingredients i_toppings ON p.toppings_id = i_toppings.ingred_id
");

if (!$result) {
    die("Query failed: " . mysqli_error($dbConnection));
}

// Populate table rows
while ($row = mysqli_fetch_assoc($result)) {
    $html .= '
        <tr>
            <td>' . $row['product_id'] . '</td>
            <td>' . $row['product_name'] . '</td>
            <td>' . $row['Price'] . '</td>
            <td>' . $row['base'] . '</td>
            <td>' . $row['flavor'] . '</td>
            <td>' . $row['toppings'] . '</td>
            <td>' . $row['category_name'] . '</td>
            <td>' . $row['sold'] . '</td>
            <td>' . $row['quantity'] . '</td>
        </tr>';
}

$html .= '
    </tbody>
</table>';

// Write HTML to PDF
$pdf->writeHTML($html);

// Close and output PDF
$pdf->Output('product_report.pdf', 'I');
?>
