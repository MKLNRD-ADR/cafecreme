<?php
include("Database.php");

$siteLogo;
$bgColor;
$fgColor;
$slideshowPics = array();
$btnStyles = array();
$currentCategory = isset($_POST['filter']) ? $_POST['filter'] : 'All';
$categoryProducts = array();
$headerImages = array();
session_start();

try {
    $cssQuery = "SELECT * FROM websitecss";
    $colorQuery = "SELECT * FROM color WHERE colorID = 'Menu'";
    $headerImgQuery = "SELECT * FROM imagetable WHERE Pages = 'Menu'";

    $cssResult = mysqli_query($conn, $cssQuery);
    $colorResult = mysqli_query($conn, $colorQuery);
    $headerImgResult = mysqli_query($conn, $headerImgQuery);

    if ($cssResult) {
        while ($row = mysqli_fetch_assoc($cssResult)) {
            $siteLogo = $row["Logo"];
        }
    }

    if ($colorResult) {
        while ($row = mysqli_fetch_assoc($colorResult)) {
            $bgColor = $row['background'];
            $fgColor = $row['foreground'];
        }
    }

    if ($headerImgResult) {
        while ($row = mysqli_fetch_assoc($headerImgResult)) {
            $headerImages[] = $row['imagepaths'];
        }
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    echo "Database error occurred.";
}

$itemsPerPage = 8; 
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($currentPage - 1) * $itemsPerPage;
$currentCategory = isset($_GET['category']) ? $_GET['category'] : 'All';

if ($currentCategory === 'BestSellers') {
   
    $productQuery = "SELECT * FROM products ORDER BY Sold DESC LIMIT $itemsPerPage";
    $totalPages = 1; 
} else {
    
    if ($currentCategory === 'All') {
        $totalItemsQuery = "SELECT COUNT(*) as total FROM products";
        $productQuery = "SELECT * FROM products LIMIT $itemsPerPage OFFSET $offset";
    } else {
        $totalItemsQuery = "SELECT COUNT(*) as total FROM products WHERE Category = '$currentCategory'";
        $productQuery = "SELECT * FROM products WHERE Category = '$currentCategory' LIMIT $itemsPerPage OFFSET $offset";
    }
    $totalItemsResult = mysqli_query($conn, $totalItemsQuery);
    $totalItems = mysqli_fetch_assoc($totalItemsResult)['total'];
    $totalPages = ceil($totalItems / $itemsPerPage);
}

$productResult = mysqli_query($conn, $productQuery);
$menuItems = array();
if ($productResult) {
    while ($row = mysqli_fetch_assoc($productResult)) {
        $menuItems[] = $row;
    }
}

$categoryQuery = "SELECT DISTINCT Category FROM products";
$categoryResult = mysqli_query($conn, $categoryQuery);
$categoriesList = array();
if ($categoryResult) {
    while ($row = mysqli_fetch_assoc($categoryResult)) {
        $categoriesList[] = $row['Category'];
    }
}

if(isset($_POST["LogOut"])) {
    session_destroy();
    header("Location: Login.php");
}
if(isset($_POST["goToUpdate"])) {
    header("Location: ProfileSettings.php");
}

if(empty($_SESSION["Usernameacc"])) {
    $Profile = 'Image/profile-user.png';
} else {
    try {
        $useraccounts = "SELECT * FROM useraccount WHERE Username = '$_SESSION[Usernameacc]'";
        $result4 = mysqli_query($conn, $useraccounts);
        
        if ($result4) {
            while ($row = mysqli_fetch_assoc($result4)) {
                $Profile = $row['ProfilePicture'];
            }
        }
    } catch(mysqli_sql_exception $e) {
        echo $e;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Menu</title>
    <link rel="stylesheet" href="Menu2.css">
</head>

<script>
    let checks = true;
    function ShowInfoContainer() {
        const container = document.getElementById('imgminicontainer');
        container.style.transform = checks ? "translateX(-340px)" : "translateX(0px)";
        checks = !checks;
    }
</script>
<style>
    body {
        background-color: white;
    }
</style>
<body>

<nav>
    <img src="<?php echo $siteLogo; ?>" alt="Logo">
    <div id="navigationcontainer">
        <button class="buttons" onclick='goToHome()'>Home</button>
        <button class="buttons" id="active" onclick='goToMenu()'>Menu</button>
        <button class="buttons" onclick='goToAbout()'>About</button>
        <button class="buttons" onclick='goToContact()'>Contact</button>
        <?php
        if (!empty($_SESSION["Usernameacc"])) {
            echo "<div id='imgcontainer'>
                <img src='$Profile' id='imgprofile' onclick='ShowInfoContainer()'>
                <form method='post'>
                    <div id='imgminicontainer'>
                        <div class='Itemscontainer'>
                            <button type='submit' name='goToUpdate'>
                                <img src='Image/profile-user.png' alt=''> Account Setting
                            </button>
                        </div>
                        <div class='Itemscontainer'>
                            <button type='submit' name='LogOut'>
                                <img id='img2' src='Image/Logout.png'> Log-Out
                            </button>
                        </div>
                    </div>
                </form>
            </div>";
        } else {
            echo "<button onclick='goToLogin()' id='Log-In'>Log-In</button>";
        }
        ?>
    </div>
</nav>

<section id="section1">
    <h1>Featured Products</h1>
    <div class="buttoncontainer">
        <button onclick="window.location.href='?category=All&page=1'" class="categorybutton <?php echo ($currentCategory === 'All') ? 'active' : ''; ?>">All</button>
        <?php
        foreach ($categoriesList as $category) {
            echo "<button onclick=\"window.location.href='?category=$category&page=1'\" class=\"categorybutton " . ($currentCategory === $category ? 'active' : '') . "\">$category</button>";
        }
        ?>
        <button onclick="window.location.href='?category=BestSellers&page=1'" class="categorybutton <?php echo ($currentCategory === 'BestSellers') ? 'active' : ''; ?>">Best Sellers</button>
    </div>
</section>

<section id="section2">
    <div id="productcontainer">
        <?php
        $itemCount = count($menuItems);
        for ($i = 0; $i < $itemCount; $i++) {
            if ($i % 4 == 0) echo '<div class="Itemcontainer">';
            
            $product = $menuItems[$i];
            echo '<div class="Items">
                <div class="Itemimgcontainer">
                    <center>
                        <img src="' . $product['ImgPath'] . '" alt="' . htmlspecialchars($product['Names']) . '">
                    </center>
                </div>
                <div class="Descriptioncontainer">
                    <p>$' . number_format($product['Price'], 2) . '</p>
                    <p>' . htmlspecialchars($product['Names']) . '</p>
                    <button>Add</button>
                </div>
            </div>';
            
            if ($i % 4 == 3 || $i == $itemCount - 1) echo '</div>';
        }
        if ($itemCount == 0) echo '<p>No products found in this category.</p>';
        ?>
    </div>
</section>

<section id="section3">
    <?php if ($totalPages > 1) { ?>
        <div class="buttoncontainer" id="paginationcontainer">
            <?php
            if ($currentPage > 1) {
                echo "<button class=\"Navigate\" onclick=\"window.location.href='?category=$currentCategory&page=" . ($currentPage - 1) . "'\"> < </button>";
            }

            for ($page = 1; $page <= $totalPages; $page++) {
                echo "<button class=\"paginationbutton " . ($page == $currentPage ? 'active' : '') . "\" onclick=\"window.location.href='?category=$currentCategory&page=$page'\">$page</button>";
            }

            if ($currentPage < $totalPages) {
                echo "<button class=\"Navigate\" onclick=\"window.location.href='?category=$currentCategory&page=" . ($currentPage + 1) . "'\"> > </button>";
            }
            ?>
        </div>
    <?php } ?>
</section>

<script src="Menu.js"></script>
</body>
</html>