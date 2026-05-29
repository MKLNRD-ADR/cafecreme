<?php
session_start();
include('connect.php');

// Fetch theme data
$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}


if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}


$admin_email = $_SESSION['admin_email'];
$query = "SELECT * FROM admin_account WHERE Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$result = $stmt->get_result();
$adminData = $result->fetch_assoc();
$stmt->close();

$order_query = "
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
";
$order_result = $conn->query($order_query);
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashpayhistory.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <title>Admin Dashboard</title>
    <script>
        function filterTable() {
            const searchInput = document.getElementById('searchInput').value.toLowerCase();
            const table = document.getElementById('orderTable');
            const rows = table.getElementsByTagName('tr');

            for (let i = 1; i < rows.length; i++) {
                const cells = rows[i].getElementsByTagName('td');
                let match = false;

                for (let j = 0; j < cells.length; j++) {
                    if (cells[j].innerText.toLowerCase().includes(searchInput)) {
                        match = true;
                        break;
                    }
                }

                rows[i].style.display = match ? '' : 'none';
            }
        }
    </script>
</head>
<body>
    <nav>
        <div class="logo-name">
            <div class="logo-image">
                <img src="<?= htmlspecialchars($logo) ?>" alt="logo">
            </div>
            <span class="logo_name">Dashboard</span>
        </div>
        <div class="profile">
            <div class="profile-image">
                <img src="<?= htmlspecialchars($adminData['image_profile']) ?>" alt="Profile Picture" width="150">
            </div>
            <span class="profile-name"><?= htmlspecialchars($adminData['Fname']) . ' ' . htmlspecialchars($adminData['Lname']) ?></span>
            <div style="padding-top: 10px;"><strong>Admin</strong></div>
        </div>

        <!-- Navigation Menu -->
        <div class="menu-items">
        <ul class="nav-links">
            <li><a href="dashboard.php"><i class="uil uil-estate"></i><span>Dashboard</span></a></li>
            <li><a href="dashboardprofile.php"><i class="uil uil-user"></i><span>Profile</span></a></li>
            <li><a href="dashuserinfo.php"><i class="uil uil-user-circle"></i><span>User Information</span></a></li>
            <li><a href="dashtheme.php"><i class="uil uil-palette"></i><span>Theme</span></a></li>
            <li><a href="dashproducts.php"><i class="uil uil-box"></i><span>Products</span></a></li>
            <li><a href="dashpos.php"><i class="uil uil-store"></i><span>Point of Sales</span></a></li>
            <li><a href="dashqueue.php"><i class="uil uil-clock"></i><span>Queue</span></a></li>
            <li><a href="dashinventory.php"><i class="uil uil-clipboard-notes"></i><span>Inventory</span></a></li>
            <li><a href="dashpayhistory.php"><i class="uil uil-receipt"></i><span>Payment History</span></a></li>
            <li><a href="dashboardorder.php"><i class="uil uil-chart"></i><span>Manage Order</span></a></li>
        </ul>
        <ul class="logout-mode">
            <li><a href="?action=logout"><i class="uil uil-signout"></i><span>Logout</span></a></li>
        </ul>
        </div>
    </nav>

    
    <div class="dashboard">
        <div class="profile-info-container">
            <h2>Payment History</h2>
            <hr>

            <div class="reports">
        <h1>Online Orders</h1>
        <div style="display: flex;" class="fileter">
        <form action="onlinereports.php">
            <input type="submit" value="generate reports">
        </form>
        <form method="GET" action="onlinereports.php">
    <label for="filter_type">Filter by:</label>
    <select name="filter_type" id="filter_type">
        <option value="all">All</option>
        <option value="custom">Custom</option>
    </select>

    <div id="filterModal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2>Custom Date Filter</h2>
            <label for="start_date">Start Date:</label>
            <input type="date" name="start_date" id="start_date">
            <br>
            
            <label for="end_date">End Date:</label>
            <input type="date" name="end_date" id="end_date">
            
            <button type="submit">Filter</button>
        </div>
    </div>
</form>
        </div>
        </div>


            <div class="tops">
            <div>
            <a href="dashpayhistory.php"><button style="background-color: var(--background-color-primary);">Online Orders</button></a>
            <a href="dashpayhistorywalkin.php"><button>Walk-in Orders</button></a>

            </div>
            <div class="search-container">
    <input type="text" id="searchInput" placeholder="Search for orders..." onkeyup="filterTable()">
    <button onclick="generateReport()">Generate Report</button>
</div>

            </div>

            <div class="table-container">
                <?php if ($order_result->num_rows > 0): ?>
                <table id="orderTable">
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
                    <tbody>
                        <?php while ($order = $order_result->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($order['order_id']) ?></td>
                                <td><?= htmlspecialchars($order['customername']) ?></td>
                                <td><?= htmlspecialchars($order['address']) ?></td>
                                <td><?= htmlspecialchars($order['product_name']) ?></td>
                                <td>₱<?= number_format($order['cart_total'], 2) ?></td>
                                <td><?= htmlspecialchars($order['order_status']) ?></td>
                                <td><?= htmlspecialchars($order['payment_method']) ?></td>
                                <td>
    <?php if (!empty($order['receipt_path'])): ?>
        <img src="<?= htmlspecialchars($order['receipt_path']) ?>" alt="receipt" width="50" height="50">
    <?php else: ?>
        No Image
    <?php endif; ?>
</td>

                                <td><?= htmlspecialchars($order['order_date']) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
                <?php else: ?>
                    <div class="empty-message">No orders found.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    
    <script>
        function generateReport() {
            const searchInput = document.getElementById('searchInput').value.trim();

            if (!searchInput) {
                alert("Please enter an Order ID to generate a report.");
                return;
            }
            window.location.href = `onlinereports.php?filter_type=order_id&order_id=${encodeURIComponent(searchInput)}`;
        }

// Get modal elements
var modal = document.getElementById("filterModal");
var span = document.getElementsByClassName("close")[0];

// Event listener for dropdown change
document.getElementById("filter_type").addEventListener("change", function() {
    var filterValue = this.value;
    if (filterValue === "custom") {
        modal.style.display = "block"; // Show modal when 'Custom' is selected
    } else {
        modal.style.display = "none"; // Hide modal for other options
    }
});

// Close the modal when the user clicks the "X"
span.onclick = function() {
    modal.style.display = "none";
}

// Close the modal if the user clicks anywhere outside the modal content
window.onclick = function(event) {
    if (event.target == modal) {
        modal.style.display = "none";
    }
}
</script>

</body>
</html>

