<?php
session_start();
$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin1");

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle add-to-cart action for logged-in users
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add' && isset($_SESSION['user_id'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? max(1, (int)$_POST['quantity']) : 1;
    
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    
    // Redirect back to this page, preserving current filters
    header("Location: women's_collection.php?" . http_build_query($_GET));
    exit();
}

// Initialize filter variables
$selected_product_type = $_GET['product_type'] ?? 'All';
$selected_size = $_GET['size'] ?? 'All';
$selected_price_range = $_GET['price_range'] ?? 'All';

// Base SQL query with JOINs to categories table
// The main category filter is now based on the 'categories' table
$sql = "SELECT p.* FROM products p
        JOIN product_categories pc ON p.product_id = pc.product_id
        JOIN categories c ON pc.category_id = c.category_id
        WHERE c.name = 'Women''s'"; // Primary filter for Women's Collection, using the categories table

// Apply Product Type Filter (e.g., Tops, Maxi, Blouses, Skirts) based on product name
if ($selected_product_type != 'All' && !empty($selected_product_type)) {
    $search_term = '';
    switch ($selected_product_type) {
        case 'Tops': $search_term = 'Top'; break;
        case 'Maxi': $search_term = 'Maxi Dress'; break;
        case 'Blouses': $search_term = 'Blouse'; break;
        case 'Skirts': $search_term = 'Skirt'; break;
        case 'Jeans': $search_term = 'Jeans'; break;
        case 'Sweaters': $search_term = 'Sweater'; break;
        default: $search_term = $selected_product_type; break;
    }
    if (!empty($search_term)) {
        $sql .= " AND p.name LIKE '%" . $conn->real_escape_string($search_term) . "%'";
    }
}

// Apply Size Filter
if ($selected_size != 'All' && !empty($selected_size)) {
    $sql .= " AND p.size LIKE '%" . $conn->real_escape_string($selected_size) . "%'";
}

// Apply Price Range Filter
if ($selected_price_range != 'All' && !empty($selected_price_range)) {
    switch ($selected_price_range) {
        case '0-6999': $sql .= " AND p.price >= 0 AND p.price <= 6999"; break;
        case '7000-14999': $sql .= " AND p.price >= 7000 AND p.price <= 14999"; break;
        case '15000-24999': $sql .= " AND p.price >= 15000 AND p.price <= 24999"; break;
        case '25000+': $sql .= " AND p.price >= 25000"; break;
    }
}

// Ensure unique products if a product is linked to multiple 'Women's' sub-categories
$sql .= " GROUP BY p.product_id";
$sql .= " ORDER BY p.product_id DESC";

$products_result = $conn->query($sql);
if (!$products_result) {
    error_log("SQL Error in Women's Collection: " . $conn->error . " Query: " . $sql);
    $products_result = false;
}

$is_logged_in = isset($_SESSION['user_id']);
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VELVET VOGUE - Women's Collection</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Roboto:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="icon" type="image/png" href="uploads/vvlogo.png">
    <style>
        :root {
            --primary-color: #8a2be2;
            --secondary-color: #4a4a4a;
            --dark-color: #1a1a1a;
            --light-color: #f4f4f4;
            --white-color: #ffffff;
            --error-color: #d90429;
            --font-serif: 'Playfair Display', serif;
            --font-sans: 'Roboto', sans-serif;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-sans); background-color: var(--white-color); color: var(--secondary-color); line-height: 1.6; }
        .container { width: 90%; max-width: 1200px; margin: 0 auto; }
        h1, h2, h3 { font-family: var(--font-serif); color: var(--dark-color); }
        header { background-color: rgba(255, 255, 255, 0.95); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .header-container { display: flex; justify-content: space-between; align-items: center; height: 70px; }
        .logo-text { font-family: var(--font-serif); font-size: 24px; font-weight: 700; color: var(--dark-color); text-transform: uppercase; letter-spacing: 1.5px; text-decoration: none; }
        .nav-links-icons-container { display: flex; align-items: center; gap: 30px; }
        nav ul { display: flex; list-style: none; align-items: center; gap: 30px; }
        nav ul li a { text-decoration: none; color: var(--secondary-color); font-weight: 500; font-size: 16px; transition: color 0.3s ease; position: relative; padding-bottom: 5px; }
        nav ul li a:after { content: ''; position: absolute; width: 0; height: 2px; bottom: 0; left: 50%; transform: translateX(-50%); background-color: var(--primary-color); transition: width 0.3s ease; }
        nav ul li a:hover:after, nav ul li a.active:after { width: 100%; }
        nav ul li a:hover, nav ul li a.active { color: var(--dark-color); }
        .nav-icons-container { display: flex; align-items: center; gap: 20px; }
        .nav-icon { font-size: 20px; position: relative; text-decoration: none; color: var(--secondary-color); }
        .nav-icon:hover { color: var(--dark-color); }
        .nav-icon:after { display: none; }
        .icon-badge { position: absolute; top: -5px; right: -10px; background-color: var(--primary-color); color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 11px; display: flex; align-items: center; justify-content: center; font-weight: 500; }
        .logout-btn { color: #dc3545 !important; font-size: 1.2rem; transition: color 0.3s ease; }
        .logout-btn:hover { color: var(--primary-color) !important; }
        
        /* Page Header for Women's Collection */
        .page-header { background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1596752765377-5089c19d1920?q=80&w=1887&auto=format&fit=crop&ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D') no-repeat center center/cover; padding: 80px 0; text-align: center; color: white; height: 40vh; display: flex; align-items: center; justify-content: center;}
        .page-header .container { padding: 0 15px; }
        .page-header h1 { font-size: 3.5rem; color: white; margin-bottom: 10px; text-shadow: 2px 2px 10px rgba(0,0,0,0.5); }
        .breadcrumb { display: flex; justify-content: center; list-style: none; padding: 0; margin: 0; }
        .breadcrumb li { display: flex; align-items: center; font-size: 0.95rem; }
        .breadcrumb li a { color: #eee; text-decoration: none; transition: color 0.3s ease; }
        .breadcrumb li a:hover { color: var(--primary-color); }
        .breadcrumb li:not(:last-child)::after { content: '/'; margin: 0 10px; color: #ccc; }
        .breadcrumb li span { color: var(--primary-color); font-weight: 500; }

        .shop-section { padding: 80px 0; }
        .filters { display: flex; flex-wrap: wrap; gap: 30px; margin-bottom: 40px; padding: 20px; background-color: var(--light-color); border-radius: 8px; justify-content: center; }
        .filter-group { flex: 1; min-width: 250px; text-align: left; }
        .filter-title { font-weight: 500; font-size: 1.1rem; margin-bottom: 15px; color: var(--dark-color); }
        .filter-options { display: flex; flex-wrap: wrap; gap: 10px; }
        .filter-btn { padding: 8px 15px; background-color: white; border: 1px solid #ddd; border-radius: 20px; cursor: pointer; transition: all 0.3s ease; font-family: var(--font-sans); font-size: 0.9rem; text-decoration: none; color: var(--secondary-color); }
        .filter-btn:hover, .filter-btn.active { background-color: var(--primary-color); color: white; border-color: var(--primary-color); }
        
        .product-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(270px, 1fr)); gap: 30px; }
        .product-card { background-color: var(--white-color); border-radius: 8px; overflow: hidden; box-shadow: 0 5px 15px rgba(0,0,0,0.07); transition: transform 0.3s ease, box-shadow 0.3s ease; position: relative; display: flex; flex-direction: column; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); }
        .product-image-container { position: relative; overflow: hidden; aspect-ratio: 1 / 1; }
        .product-img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .discount-badge { position: absolute; top: 15px; left: 15px; background-color: var(--primary-color); color: white; padding: 5px 10px; border-radius: 4px; font-size: 0.8em; font-weight: 500; }
        .product-info { padding: 25px; text-align: left; flex-grow: 1; display: flex; flex-direction: column; }
        .product-title { font-size: 1.25rem; font-weight: 700; margin-bottom: 10px; }
        .price-container { display: flex; align-items: center; gap: 10px; margin-bottom: 20px; font-size: 1.1rem; }
        .original-price { color: #999; text-decoration: line-through; }
        .offer-price, .regular-price { font-weight: 500; color: var(--dark-color); }
        .add-to-cart { display: block; width: 100%; padding: 12px; margin-top: auto; background-color: var(--dark-color); color: white; text-decoration: none; border-radius: 5px; font-weight: 500; font-size: 16px; text-align: center; transition: all 0.3s ease; border: none; cursor: pointer; }
        .add-to-cart:hover { background-color: var(--primary-color); }
        .no-products-message { text-align: center; font-size: 1.5rem; color: var(--secondary-color); padding: 50px 0; grid-column: 1 / -1; }

        footer { background-color: var(--dark-color); color: #a0a0a0; padding: 80px 0 30px; }
        .footer-container { display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 50px; margin-bottom: 50px; }
        .footer-about .logo-text { color: var(--white-color); margin-bottom: 20px; }
        .footer-about p { margin-bottom: 20px; line-height: 1.7; }
        .footer-social-links a { color: #a0a0a0; font-size: 20px; text-decoration: none; margin-right: 20px; transition: color 0.3s ease; }
        .footer-social-links a:hover { color: var(--primary-color); }
        .footer-title { font-size: 1.2rem; font-weight: 700; margin-bottom: 20px; color: var(--white-color); }
        .footer-links { list-style: none; padding: 0; }
        .footer-links li { margin-bottom: 12px; }
        .footer-links a { color: #a0a0a0; text-decoration: none; transition: color 0.3s ease; }
        .footer-links a:hover { color: var(--primary-color); }
        .footer-bottom { text-align: center; padding-top: 30px; border-top: 1px solid #333; font-size: 14px; }
        
        @media (max-width: 992px) { 
            .footer-container { grid-template-columns: 1fr; }
            .filters { flex-direction: column; align-items: center; }
            .filter-group { min-width: 100%; text-align: center; }
            .filter-options { justify-content: center; }
        }
        @media (max-width: 768px) { 
            .header-container { flex-direction: column; height: auto; padding: 15px 0; } 
            .nav-links-icons-container { flex-direction: column; gap: 15px; }
            nav ul { margin-top: 15px; flex-wrap: wrap; justify-content: center; gap: 15px 20px; } 
            .page-header h1 { font-size: 2.5rem; } 
            .filter-group { padding: 10px 0; }
            .filter-title { font-size: 1rem; }
            .filter-btn { padding: 6px 12px; font-size: 0.85rem; }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-container">
            <a href="home.php" class="logo-text">VELVET VOGUE</a>
            <div class="nav-links-icons-container">
                <nav>
                    <ul>
                        <li><a href="home.php">Home</a></li>
                        <li><a href="shop.php">Shop</a></li>
                        <li><a href="categories.php" class="active">Categories</a></li>
                        <li><a href="blog.php">Blog</a></li>
                        <li><a href="about.php">About</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </nav>
                <div class="nav-icons-container">
                    <a href="cart.php" class="nav-icon" aria-label="Cart">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="icon-badge"><?= $cart_count ?></span>
                        <?php endif; ?>
                    </a>
                    <?php if ($is_logged_in): ?>
                        <a href="profile.php" class="nav-icon" aria-label="Profile"><i class="fas fa-user"></i></a>
                        <a href="home.php?action=logout" class="nav-icon logout-btn" aria-label="Logout"><i class="fas fa-sign-out-alt"></i></a>
                    <?php else: ?>
                        <a href="Account.php" class="nav-icon" aria-label="Account"><i class="fas fa-user"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <section class="page-header">
        <div class="container">
            <h1>Women's Collection</h1>
            <ul class="breadcrumb">
                <li><a href="home.php">Home</a></li>
                <li><a href="categories.php">Categories</a></li>
                <li><span>Women's Collection</span></li>
            </ul>
        </div>
    </section>

    <section class="shop-section container">
        <div class="filters">
            <div class="filter-group">
                <div class="filter-title">Product Type</div>
                <div class="filter-options">
                    <?php
                        // Function to build query string while preserving existing filters
                        function buildQueryString($newParam, $newValue, $exclude = []) {
                            $params = $_GET;
                            if (isset($params[$newParam])) {
                                unset($params[$newParam]);
                            }
                            foreach($exclude as $ex) {
                                if(isset($params[$ex])) unset($params[$ex]);
                            }
                            $params[$newParam] = $newValue;
                            return http_build_query($params);
                        }

                        // Product types for women's collection, mapping to keywords in product names
                        $product_types = ['All', 'Tops', 'Maxi', 'Blouses', 'Skirts', 'Jeans', 'Sweaters'];
                        foreach ($product_types as $type) {
                            $active = ($selected_product_type === $type) ? 'active' : '';
                            $encoded_type = urlencode($type); // URL-encode for safety
                            echo "<a href=\"women's_collection.php?" . buildQueryString('product_type', $encoded_type) . "\" class=\"filter-btn $active\">$type</a>";
                        }
                    ?>
                </div>
            </div>
            
            <div class="filter-group">
                <div class="filter-title">Size</div>
                <div class="filter-options">
                    <?php
                        $sizes = ['All', 'XS', 'S', 'M', 'L', 'XL', 'One Size'];
                        foreach ($sizes as $size) {
                            $active = ($selected_size === $size) ? 'active' : '';
                            echo "<a href=\"women's_collection.php?" . buildQueryString('size', urlencode($size)) . "\" class=\"filter-btn $active\">$size</a>";
                        }
                    ?>
                </div>
            </div>
            
            <div class="filter-group">
                <div class="filter-title">Price Range</div>
                <div class="filter-options">
                    <?php
                        $price_ranges = [
                            'All' => 'All',
                            '0-6999' => 'LKR 0 - 6,999',
                            '7000-14999' => 'LKR 7,000 - 14,999',
                            '15000-24999' => 'LKR 15,000 - 24,999',
                            '25000+' => 'LKR 25,000 +'
                        ];
                        foreach ($price_ranges as $key => $label) {
                            $active = ($selected_price_range === $key) ? 'active' : '';
                            echo "<a href=\"women's_collection.php?" . buildQueryString('price_range', urlencode($key)) . "\" class=\"filter-btn $active\">$label</a>";
                        }
                    ?>
                </div>
            </div>
        </div>

        <div class="product-grid">
            <?php if ($products_result && $products_result->num_rows > 0): ?>
                <?php while ($product = $products_result->fetch_assoc()): ?>
                    <div class="product-card">
                        <div class="product-image-container">
                            <?php if ($product['discount_percentage'] > 0): ?>
                                <span class="discount-badge"><?php echo $product['discount_percentage']; ?>% OFF</span>
                            <?php endif; ?>
                            <img src="<?php echo htmlspecialchars($product['image_path'] ?: 'https://placehold.co/600x700/e0e0e0/4a4a4a?text=Image+Not+Found'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="product-img">
                        </div>
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="price-container">
                                <?php if ($product['discount_percentage'] > 0): ?>
                                    <span class="original-price">Rs. <?php echo number_format($product['price'] / (1 - $product['discount_percentage'] / 100), 2); ?></span>
                                    <span class="offer-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                                <?php else: ?>
                                    <span class="regular-price">Rs. <?php echo number_format($product['price'], 2); ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (isset($_SESSION['user_id'])): ?>
                                <form method="POST" action="women's_collection.php?<?php echo http_build_query($_GET); ?>">
                                    <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                    <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="quantity" value="1">
                                    <button type="submit" class="add-to-cart">Add to Cart</button>
                                </form>
                            <?php else: ?>
                                <a href="Account.php?redirect=women's_collection.php&product_id=<?php echo $product['product_id']; ?>&quantity=1" class="add-to-cart">Add to Cart</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="no-products-message">No women's products found matching your selection.</p>
            <?php endif; ?>
        </div>
    </section>

    <footer>
        <div class="container">
            <div class="footer-container">
                <div class="footer-about">
                    <h3 class="logo-text">VELVET VOGUE</h3>
                    <p>Redefining fashion with timeless elegance and contemporary style. Committed to quality and sustainable practices.</p>
                    <div class="footer-social-links">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                    </div>
                </div>
                <div>
                    <h3 class="footer-title">Quick Links</h3>
                    <ul class="footer-links">
                        <li><a href="home.php">Home</a></li>
                        <li><a href="shop.php">Shop</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="blog.php">Blog</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="footer-title">Customer Service</h3>
                    <ul class="footer-links">
                        <li><a href="faq.php">FAQs</a></li>
                        <li><a href="shipping-policy.php">Shipping</a></li>
                        <li><a href="return-policy.php">Returns</a></li>
                        <li><a href="privacy-policy.php">Privacy Policy</a></li>
                        <li><a href="terms-conditions.php">Terms</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>© <?php echo date("Y"); ?> Velvet Vogue. All Rights Reserved.</p>
            </div>
        </div>
    </footer>
    <script>
        document.querySelectorAll('.filter-btn').forEach(button => {
            button.addEventListener('click', (event) => {
                event.preventDefault(); // Prevent default link behavior
                const filterType = button.getAttribute('data-filter');
                const filterValue = button.getAttribute('data-value');
                const urlParams = new URLSearchParams(window.location.search);
                
                // Toggle filter or set to new value
                if (filterValue === 'All') {
                    urlParams.delete(filterType);
                } else {
                    urlParams.set(filterType, filterValue);
                }
                
                window.location.search = urlParams.toString();
            });
        });
    </script>
</body>
</html>
<?php $conn->close(); ?>
