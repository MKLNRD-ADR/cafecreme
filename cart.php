<?php
session_start();
include('connect.php');


if (!isset($_SESSION['user_email'])) {
    header("Location: login.php");
    exit();
}

$theme_query = "SELECT bg_color1, bg_color2, font_color, logo FROM theme LIMIT 1";
$theme_result = $conn->query($theme_query);
$themeData = $theme_result->fetch_assoc();
$bg_color1 = $themeData['bg_color1'] ?? '#cfc0a8'; 
$bg_color2 = $themeData['bg_color2'] ?? '#e9e2db';
$font_color = $themeData['font_color'] ?? '#391e10'; 
$logo = $themeData['logo'] ?? 'logo/logomike.png';



if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: login.php"); 
    exit;
}

if (isset($_SESSION['user_email'])) {
    $email = $_SESSION['user_email'];


    $stmt = $conn->prepare("SELECT user_id, image_profile, verify FROM user_account WHERE Email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $user_id = $user['user_id']; 
        $image_profile = $user['image_profile'];
        $verify = $user['verify'];  

        if (empty($image_profile)) {
            $image_profile = 'uploads/noprofile.jpg'; 
        }
    } else {
        $image_profile = 'uploads/noprofile.jpg'; 
        $verify = "No verification data"; 
    }

 
    $cart_query = "SELECT COUNT(*) AS cart_count FROM cart WHERE user_id = ?";
    $cart_stmt = $conn->prepare($cart_query);
    $cart_stmt->bind_param("i", $user_id);
    $cart_stmt->execute();
    $cart_result = $cart_stmt->get_result();
    $cart_data = $cart_result->fetch_assoc();
    $cart_count = $cart_data['cart_count'] ?? 0;
} else {
    $image_profile = 'uploads/noprofile.jpg'; 
    $verify = "No verification data"; 
    $cart_count = 0; 
}

$user_email = $_SESSION['user_email'];
$stmt = $conn->prepare("SELECT user_id FROM user_account WHERE Email = ?");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$user_id = $user['user_id'];


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantity'])) {
    $cart_id = explode('_', $_POST['update_quantity'])[0]; 
    $action = explode('_', $_POST['update_quantity'])[1];
    
   
    $stmt = $conn->prepare("SELECT cart_quantity, cart_total, product_price FROM cart WHERE cart_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $cart_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $cart_item = $result->fetch_assoc();

    if ($cart_item) {
        $current_quantity = $cart_item['cart_quantity'];
        $cart_total = $cart_item['cart_total'];
        $unit_price = $cart_item['product_price']; 
        
        if ($action === 'plus') {
            $new_quantity = $current_quantity + 1;
        } elseif ($action === 'minus' && $current_quantity > 1) {
            $new_quantity = $current_quantity - 1;
        } else {
            $new_quantity = $current_quantity;
        }

   
        $new_total = $new_quantity * $unit_price; 
        $update_stmt = $conn->prepare("UPDATE cart SET cart_quantity = ?, cart_total = ? WHERE cart_id = ? AND user_id = ?");
        $update_stmt->bind_param("idii", $new_quantity, $new_total, $cart_id, $user_id);
        $update_stmt->execute();

     
        header("Location: cart.php");
        exit();
    }
}


$stmt = $conn->prepare("SELECT c.cart_id, p.product_name, p.img_path, c.cart_quantity, c.cart_total, c.product_price, c.cup_size, c.addons 
                        FROM cart c
                        JOIN products p ON c.product_id = p.product_id 
                        WHERE c.user_id = ? 
                        ORDER BY c.added_on DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$cart_result = $stmt->get_result();


$total = 0;
$cart_items = [];
while ($cart_item = $cart_result->fetch_assoc()) {
    $total += $cart_item['cart_total'];
    $cart_items[] = $cart_item; 
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'])) {
    if (isset($_POST['cart_ids']) && is_array($_POST['cart_ids'])) {
    
        $cart_ids = implode(',', array_map('intval', $_POST['cart_ids']));

      
        $delete_query = "DELETE FROM cart WHERE cart_id IN ($cart_ids) AND user_id = ?";
        $delete_stmt = $conn->prepare($delete_query);
        $delete_stmt->bind_param("i", $user_id);
        $delete_stmt->execute();

       
        header("Location: cart.php");
        exit();
    }
}
?>




<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart | Caffeine Haven</title>
    <link href="https://cdn.jsdelivr.net/npm/@iconscout/unicons/css/line.css" rel="stylesheet">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <link rel="stylesheet" href="cart.css">
    <style>
        :root {
            --font-color-primary: <?= htmlspecialchars($font_color) ?>;
            --background-color-primary: <?= htmlspecialchars($bg_color1) ?>;
            --background-color-secondary: <?= htmlspecialchars($bg_color2) ?>;
        }

    </style>
</head>
<body>

<header>
<nav class="navbar">
    <div class="navbar__logo">
        <a href="homes.php">
            <img src="<?= htmlspecialchars($logo) ?>" alt="logo">
        </a>
    </div>
    <div class="navbar__btn">
        <ul id="navbar__menu">
            <li><a href="homes.php">HOME</a></li>
            <li><a href="aboutus.php">ABOUT US</a></li>
            <li><a href="menu.php">MENU</a></li>
            <li><a href="contactus.php">CONTACT US</a></li>
        </ul>
    </div>
    <div class="user">
        <a href="cart.php">
            <i class="bx bx-cart cart-icon">
                <?php if ($cart_count > 0) { ?>
                    <span class="cart-count"><?= htmlspecialchars($cart_count) ?></span>
                <?php } ?>
            </i>
        </a>
      
        <img src="<?php echo htmlspecialchars($image_profile); ?>" alt="user" class="user" onclick="toggleMenu()">
    </div>
    <div class="drop-down" id="subMenu">
        <div class="drop-menu" style="background-color: var(--background-color-secondary);">
            <div class="useraccount">
                <img src="<?php echo htmlspecialchars($image_profile); ?>" alt="user" class="user">
                <div class="userinfo">
                    <h3>
                        <?php
                        if (isset($_SESSION['user_email'])) {
                            echo htmlspecialchars($_SESSION['user_email']);  
                        } else {
                            echo "Not Signed-in"; 
                        }
                        ?>
                    </h3>
                    <?php if (isset($_SESSION['user_email'])) { ?>
                        <p><?php echo htmlspecialchars($verify); ?></p> 
                    <?php } ?>
                </div>
            </div>
            <hr>
            <?php if (isset($_SESSION['user_email'])) { ?>
               
                <a href="accountinfo.php" class="drop-menu-link">
                    <i class="bx bx-user"></i> 
                    <p>Profile</p>
                    <span>></span>
                </a>
                <?php if ($verify == "notVerified") { ?>
                
                    <a href="verify.php" class="drop-menu-link">
                        <i class="bx bx-check"></i> 
                        <p>Verify Now</p>
                        <span>></span>
                    </a>
                <?php } ?>
              
                <?php if ($verify == "verified") { ?>
                    <a href="order.php" class="drop-menu-link">
                        <i class="bx bx-cart"></i> 
                        <p>Order</p>
                        <span>></span>
                    </a>
                <?php } ?>
                <a href="homes.php?logout=true" class="drop-menu-link">
                    <i class="bx bx-log-out"></i> 
                    <p>Log Out</p>
                    <span>></span>
                </a>
            <?php } else { ?>
          
                <a href="login.php" class="drop-menu-link">
                    <i class="bx bx-log-in"></i> 
                    <p>Log-in</p>
                    <span>></span>
                </a>
            <?php } ?>
        </div>
    </div>
</nav>

    </header>

    <form action="cart.php" method="POST">
<div class="cart-container" style="margin-top: 150px;">
    <div class="cart-header">
        <span>Your Cart (<?= count($cart_items) ?> items)</span>
        <span id="total-display">Total: ₱<?= number_format($total, 2) ?></span>
        <div class="cart-actions">
    <button type="submit" name="delete_selected" class="delete-selected-btn">Delete Selected</button>
</div>

    </div>
        <div class="scrollable-table-container">
            <?php if (empty($cart_items)): ?>
                <p style="text-align: center; font-size: 1.2rem; color: #666;">Your cart is empty. <a href="menu.php">Shop now</a>.</p>
            <?php else: ?>
                <div style="position: relative; overflow-x: auto; overflow-y: auto; max-height: 400px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead style="position: sticky; top: 0; background-color: var(--background-color-secondary); z-index: 1;">
                            <tr>
                                <th><input type="checkbox" id="select-all"></th>
                                <th>Product</th>
                                <th>Product Info</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $cart_item): ?>
                                <tr>
                                    <td><input type="checkbox" name="cart_ids[]" value="<?= $cart_item['cart_id'] ?>"></td>
                                    <td><img src="<?= htmlspecialchars($cart_item['img_path']) ?>" alt="<?= htmlspecialchars($cart_item['product_name']) ?>"></td>
                                    <td class="product-details">
                                        <strong><?= htmlspecialchars($cart_item['product_name']) ?></strong><br>
                                        <?php if (!empty($cart_item['cup_size'])): ?>
                                            Size: <?= htmlspecialchars($cart_item['cup_size']) ?><br>
                                        <?php endif; ?>
                                        <?php if (!empty($cart_item['addons'])): ?>
                                            Add-ons: <?= htmlspecialchars($cart_item['addons']) ?>
                                        <?php endif; ?>
                                    </td>
                                    <td class="item-price">₱<?= number_format($cart_item['product_price'], 2) ?></td> <!-- Display product_price here -->
                                    <td class="quantity-control">
                                        <button type="submit" name="update_quantity" value="<?= $cart_item['cart_id'] ?>_minus">-</button>
                                        <input type="number" name="quantity" value="<?= $cart_item['cart_quantity'] ?>" min="1" readonly>
                                        <button type="submit" name="update_quantity" value="<?= $cart_item['cart_id'] ?>_plus">+</button>
                                    </td>
                                    <td>₱<?= number_format($cart_item['cart_total'], 2) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </form>
    <div class="cart-actions">
        <div>
        <a href="menu.php">Continue Shopping</a>
        </div>
<form action="checkout.php" method="POST">
            <input type="hidden" name="selected_cart_ids" id="selected-cart-ids">
            <button type="submit" id="proceed-to-checkout" class="checkout-btn" disabled>Proceed to Checkout</button>
        </form>
        </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
    const selectAllCheckbox = document.getElementById('select-all');
    const itemCheckboxes = document.querySelectorAll('input[name="cart_ids[]"]');
    const totalDisplay = document.getElementById('total-display');
    const proceedToCheckoutButton = document.getElementById('proceed-to-checkout');
    const selectedCartIdsInput = document.getElementById('selected-cart-ids');
    const deleteSelectedButton = document.querySelector('[name="delete_selected"]');
    const cartIdsInput = document.getElementById('cart-ids-input');


    function updateTotal() {
        let total = 0;
        let selectedItems = 0;
        let selectedCartIds = [];

        itemCheckboxes.forEach((checkbox) => {
            if (checkbox.checked) {
                selectedItems++;
                selectedCartIds.push(checkbox.value);
                const row = checkbox.closest('tr');
                const itemTotal = parseFloat(row.querySelector('td:nth-child(6)').textContent.replace('₱', '').replace(',', ''));
                total += itemTotal;
            }
        });

        totalDisplay.textContent = 'Total: ₱' + total.toFixed(2);

   
        if (selectedItems > 0) {
            proceedToCheckoutButton.disabled = false;
            selectedCartIdsInput.value = selectedCartIds.join(',');
            cartIdsInput.value = selectedCartIds.join(',');
        } else {
            proceedToCheckoutButton.disabled = true;
        }
    }

   
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            itemCheckboxes.forEach((checkbox) => {
                checkbox.checked = selectAllCheckbox.checked;
            });
            updateTotal();
        });
    }


    itemCheckboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', updateTotal);
    });
    updateTotal(); 
});





    
</script>
<script src="clicknav.js"></script>



</body>
</html>
