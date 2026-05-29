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

// Handle logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_unset();
    session_destroy();
    header("Location: login.php");
    exit;
}

// Redirect to login if not logged in
if (!isset($_SESSION['admin_email'])) {
    header("Location: login.php");
    exit;
}

$admin_email = $_SESSION['admin_email'];

// Fetch admin data
$query = "SELECT * FROM admin_account WHERE Email = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $admin_email);
$stmt->execute();
$result = $stmt->get_result();
$adminData = $result->fetch_assoc();
$stmt->close();

// Fetch all categories for the filter
$category_query = "SELECT * FROM category";
$category_result = $conn->query($category_query);

// Fetch filtered products based on category
$selected_category_id = $_GET['category_id'] ?? null;

if ($selected_category_id) {
    $product_query = "
        SELECT product_id, product_name, price, img_path 
        FROM products 
        WHERE category_id = ?";
    $stmt = $conn->prepare($product_query);
    $stmt->bind_param("i", $selected_category_id);
} else {
    $product_query = "SELECT product_id, product_name, price, img_path FROM products";
    $stmt = $conn->prepare($product_query);
}

$stmt->execute();
$product_result = $stmt->get_result();

// Fetch product details if `product_id` is set
$product_details = null;
if (isset($_GET['product_id'])) {
    $product_id = $_GET['product_id'];
    $product_details_query = "SELECT * FROM products WHERE product_id = ?";
    $stmt = $conn->prepare($product_details_query);
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $product_details_result = $stmt->get_result();
    $product_details = $product_details_result->fetch_assoc();
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="dashpos.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>; 
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }
    </style>
    <link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.0/css/line.css">
    <title>Admin Point of Sales</title>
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
        <h2>Point of Sales</h2>
        <hr>
        <h3>Product List</h3>

        <!-- Category Filter -->
        <div class="category-filter">
            <form method="GET">
                <label for="category">Filter by Category:</label>
                <select id="category" name="category_id" onchange="this.form.submit()">
                    <option value="">All Categories</option>
                    <?php while ($category = $category_result->fetch_assoc()) { ?>
                        <option value="<?= htmlspecialchars($category['id']) ?>" 
                            <?= $selected_category_id == $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['category_name']) ?>
                        </option>
                    <?php } ?>
                </select>
            </form>
        </div>

        <div class="product-container">
        <?php while ($product = $product_result->fetch_assoc()) { ?>
            <div class="product-card">
                <a href="?product_id=<?= htmlspecialchars($product['product_id']) ?>">
                    <img src="<?= htmlspecialchars($product['img_path']) ?>" alt="<?= htmlspecialchars($product['product_name']) ?> Image">
                    <h4><?= htmlspecialchars($product['product_name']) ?></h4>
                    <p>Price: ₱<?= number_format($product['price'], 2) ?></p>
                </a>
            </div>
        <?php } ?>
        </div>

        <?php if ($product_details) { ?>
        <div class="details-container">
            <div class="product-details">
                <img src="<?= htmlspecialchars($product_details['img_path']) ?>" alt="<?= htmlspecialchars($product_details['product_name']) ?> Image">
                <div class="details">
                    <h4><?= htmlspecialchars($product_details['product_name']) ?></h4>
                    <p><strong>Price:</strong> ₱<?= number_format($product_details['Price'], 2) ?></p>
                    
                    <div class="size-dropdown">
                        <label for="size">Choose Cup Size:</label>
                        <select id="size" name="cup_size" onchange="updateTotalPrice()">
                            <?php
                                $cup_query = "
                                    SELECT * 
                                    FROM ingredients 
                                    WHERE category_id = (
                                        SELECT id 
                                        FROM ingred_category 
                                        WHERE category = 'cup'
                                    )
                                ";
                                $cups_result = $conn->query($cup_query);
                                while ($cup = $cups_result->fetch_assoc()) { ?>
                                    <option value="<?= htmlspecialchars($cup['ingred_name']) ?>" data-price="<?= htmlspecialchars($cup['ingred_price']) ?>">
                                        <?= htmlspecialchars($cup['ingred_name']) ?>
                                    </option>
                            <?php } ?>
                        </select>
                    </div>
                    
                    <div class="addon-options">
    <label>Add-ons:</label>
    <div class="addon-grid">
        <label>
            <input type="radio" class="addon" name="addons" value="none" data-price="0" data-name="none" checked onchange="updateTotalPrice()">
            None
        </label>
        <?php
            $addon_query = "
                SELECT * 
                FROM ingredients 
                WHERE category_id = (
                    SELECT id 
                    FROM ingred_category 
                    WHERE category = 'add-ons'
                )
            ";
            $addon_result = $conn->query($addon_query);
            while ($addon = $addon_result->fetch_assoc()) { ?>
                <label>
                    <input type="radio" class="addon" name="addons" value="<?= htmlspecialchars($addon['ingred_id']) ?>" 
                           data-price="<?= htmlspecialchars($addon['ingred_price']) ?>"
                           data-name="<?= htmlspecialchars($addon['ingred_name']) ?>" onchange="updateTotalPrice()">
                    <?= htmlspecialchars($addon['ingred_name']) ?> (₱<?= htmlspecialchars($addon['ingred_price']) ?>)
                </label>
        <?php } ?>
    </div>
</div>

                    
                    <div class="quantity-container">
                        <label for="quantity">Quantity:</label>
                        <button type="button" onclick="decreaseQuantity()">-</button>
                        <input type="number" id="quantity" name="quantity" value="1" min="1" max="<?= htmlspecialchars($product_details['quantity']) ?>" readonly>

                        <button type="button" onclick="increaseQuantity()">+</button>
                    </div>
                    
                    <p class="total"><strong>Total:</strong> ₱<span id="totalPrice">0.00</span></p>
                    <button class="checkout-btn" onclick="Add()">Add</button>
                </div>
            </div>
           <?php
    // Query to fetch orders with status 'in_list' along with product names and details
    $order_query = "
        SELECT op.order_id, op.product_id, p.product_name, op.cup_size, op.addons, op.quantity, op.total_price
        FROM orders_pos op
        JOIN products p ON op.product_id = p.product_id
        WHERE op.status = 'in_list'  -- Filter orders with 'in_list' status
    ";
    $order_result = $conn->query($order_query);

    // Initialize the grand total
    $grand_total = 0;
?>

<div class="orderss">
    <h4>Orders</h4>
    <div class="order-list">
    <?php while ($order = $order_result->fetch_assoc()) { 
        // Accumulate the total price for the grand total
        $grand_total += $order['total_price'];
    ?>
        <div class="order-item" id="order-<?= $order['order_id'] ?>" data-order-id="<?= $order['order_id'] ?>">
            <button type="button" class="delete-btn" onclick="deleteOrder(<?= $order['order_id'] ?>)">&times;</button>
            <p><strong>Order ID::</strong> <?= htmlspecialchars($order['order_id']) ?></p>
            <p><strong>Product Name:</strong> <?= htmlspecialchars($order['product_name']) ?></p>
            <p><strong>Cup Size:</strong> <?= htmlspecialchars($order['cup_size']) ?></p>
            <p><strong>Add-ons:</strong> <?= htmlspecialchars($order['addons']) ?></p>
            <p><strong>Quantity:</strong> <?= htmlspecialchars($order['quantity']) ?></p>
            <p><strong>Total Price:</strong> ₱<?= number_format($order['total_price'], 2) ?></p>
        </div>
    <?php } ?>
    </div>

    <div class="grand-total">
        <p><strong>Grand Total:</strong> ₱<?= number_format($grand_total, 2) ?></p>
    </div>

    <!-- Payment Input Section -->
    <div class="payment-section">
        <input type="number" id="payment" name="payment" placeholder="Enter Payment Amount" min="0" required>
        <button type="button" class="pay-btn" onclick="processPayment()">Pay</button>
    </div>
</div>



        </div>
        <?php } ?>
    </div>
</div>
<script>
    let basePrice = parseFloat("<?= $product_details['Price'] ?>"); // Set the base price once on load

    function increaseQuantity() {
     let quantityInput = document.getElementById('quantity');
     let maxQuantity = parseInt(quantityInput.max);
     if (parseInt(quantityInput.value) < maxQuantity) {
         quantityInput.value = parseInt(quantityInput.value) + 1;
         updateTotalPrice();
     }
}


    function decreaseQuantity() {
        const quantityInput = document.getElementById("quantity");
        if (parseInt(quantityInput.value) > 1) {
            quantityInput.value = parseInt(quantityInput.value) - 1;
            updateTotalPrice();
        }
    }

    function updateTotalPrice() {
        let sizePrice = parseFloat(document.querySelector("#size option:checked").dataset.price || 0);
        let addonsPrice = 0;

        const selectedAddons = document.querySelectorAll('.addon:checked');
        selectedAddons.forEach(addon => {
            addonsPrice += parseFloat(addon.dataset.price || 0);
        });

        const quantity = parseInt(document.getElementById("quantity").value);

        // Total price calculation
        const totalPrice = (basePrice + sizePrice + addonsPrice) * quantity;

        // Update the displayed total price
        document.getElementById("totalPrice").innerText = totalPrice.toFixed(2);
    }

    function Add() {
    const productId = <?= json_encode($product_details['product_id']) ?>;
    const cupSize = document.querySelector("#size option:checked").value;
    
    // Get the name of the selected add-on
    const selectedAddon = document.querySelector(".addon:checked");
    const addonsName = selectedAddon ? selectedAddon.dataset.name : 'none';  // Use 'none' if no add-on is selected
    
    const quantity = document.getElementById("quantity").value;
    const totalPrice = document.getElementById("totalPrice").innerText;

    // Prepare form data
    const formData = new FormData();
    formData.append("product_id", productId);
    formData.append("cup_size", cupSize);
    formData.append("addons_name", addonsName);  // Send the add-on name
    formData.append("quantity", quantity);
    formData.append("total_price", totalPrice);

    // Send to the server
    fetch("add_order.php", {
        method: "POST",
        body: formData,
    })
    .then(response => response.text())  // Expecting a plain text response from the server
    .then(data => {
        alert(data);  // Shows the response text (success or error message)
        // Optionally reload the page or navigate to another page
        location.reload();
    })
    .catch(error => {
        console.error("Error:", error);
        alert("There was an issue adding the order. Please try again.");
    });
}





    // Initialize total price on page load
    document.addEventListener("DOMContentLoaded", updateTotalPrice);
    function processPayment() {
        const grandTotal = parseFloat("<?= $grand_total ?>"); // Get the grand total from PHP
        const payment = parseFloat(document.getElementById("payment").value); // Get the entered payment amount

        if (isNaN(payment) || payment < grandTotal) {
            alert("Insufficient payment. Please enter an amount equal to or greater than the grand total.");
        } else {
            const change = payment - grandTotal;
            alert("Payment successful. Change to be returned: ₱" + change.toFixed(2));
        }
    }
    function deleteOrder(orderId) {
    // Send a POST request to delete the order
    fetch('delete_order.php', {
        method: 'POST',
        body: new URLSearchParams({
            'delete_order': orderId
        })
    })
    .then(response => response.text())  // Expecting the new grand total as text
    .then(data => {
        // Update the grand total on the page
        document.querySelector('.grand-total p').innerHTML = `<strong>Grand Total:</strong> ₱${data}`;
        
        // Remove the order item from the DOM
        const orderItem = document.querySelector(`.order-item[data-order-id="${orderId}"]`);
        if (orderItem) {
            orderItem.remove();
        }
    })
    .catch(error => {
        console.error("Error:", error);
        alert("There was an issue deleting the order. Please try again.");
    });
}
function processPayment() {
    const grandTotal = parseFloat("<?= $grand_total ?>"); // Get the grand total from PHP
    const payment = parseFloat(document.getElementById("payment").value); // Get the entered payment amount

    if (isNaN(payment) || payment < grandTotal) {
        alert("Insufficient payment. Please enter an amount equal to or greater than the grand total.");
        return; // Stop execution if payment is invalid or insufficient
    }

    const change = payment - grandTotal;

    // Create a receipt-style display in a modal format
    let receiptContent = "<h3>Order Receipt</h3><hr>";
    const orders = document.querySelectorAll('.order-item');
    orders.forEach(order => {
        const orderId = order.querySelector('p strong').nextSibling.nodeValue.trim();
        const productName = order.querySelector('p:nth-child(2)').textContent.replace('Product Name:', '').trim();
        const cupSize = order.querySelector('p:nth-child(3)').textContent.replace('Cup Size:', '').trim();
        const addons = order.querySelector('p:nth-child(4)').textContent.replace('Add-ons:', '').trim();
        const quantity = order.querySelector('p:nth-child(5)').textContent.replace('Quantity:', '').trim();
        const totalPrice = order.querySelector('p:nth-child(6)').textContent.replace('Total Price:', '').trim();

        receiptContent += `
            <p><strong>Order ID:</strong> ${orderId}</p>
            <p><strong>Product Name:</strong> ${productName}</p>
            <p><strong>Cup Size:</strong> ${cupSize}</p>
            <p><strong>Add-ons:</strong> ${addons}</p>
            <p><strong>Quantity:</strong> ${quantity}</p>
            <p><strong>Total Price:</strong> ${totalPrice}</p>
            <hr>
        `;
    });
    receiptContent += `<p><strong>Grand Total:</strong> ₱${grandTotal.toFixed(2)}</p>`;
    receiptContent += `<p><strong>Payment:</strong> ₱${payment.toFixed(2)}</p>`;
    receiptContent += `<p><strong>Change:</strong> ₱${change.toFixed(2)}</p>`;

    // Display the receipt in a modal
    const receiptModal = document.createElement('div');
    receiptModal.classList.add('receipt-modal');
    receiptModal.innerHTML = `
        <div class="receipt-modal-content">
            ${receiptContent}
            <button onclick="closeReceipt()">Close</button>
        </div>
    `;
    document.body.appendChild(receiptModal);

    // Update the status of the orders to "processing"
    updateOrderStatusToProcessing();
}

function closeReceipt() {
    // Close the receipt modal and reload the page
    const receiptModal = document.querySelector('.receipt-modal');
    if (receiptModal) {
        receiptModal.remove();
    }
    location.reload(); // Reload the page
}

function updateOrderStatusToProcessing() {
    // Get the order IDs to update the status to 'processing'
    const orders = document.querySelectorAll('.order-item');
    const orderIds = Array.from(orders).map(order => order.getAttribute('data-order-id'));

    // Check if there are any orders
    if (orderIds.length === 0) {
        return; // Stop if no orders are found
    }

    // Send the order IDs to the server to update the status
    fetch('order_processing.php', {
        method: 'POST',
        body: new URLSearchParams({
            'order_ids': JSON.stringify(orderIds),  // Send order_ids as a JSON string
            'status': 'processing'
        })
    })
    .then(response => {
        if (!response.ok) {
            throw new Error(`Server returned status ${response.status}`);
        }
        return response.text(); // Parse the response as text
    })
    .then(data => {
        console.log("Server Response:", data);  // Log the response to the console
    })
    .catch(error => {
        console.error("Error:", error);
    });
}




    
</script>

</body>
</html>
