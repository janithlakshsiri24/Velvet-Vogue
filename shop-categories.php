<?php
session_start();
$conn = new mysqli("localhost", "root", "", "velvet_vouge_admin_1");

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
    
    header("Location: cart.php"); // Redirect to cart after adding
    exit();
}

// Initialize filter variables
$selected_category = $_GET['category'] ?? 'All';
$selected_size = $_GET['size'] ?? 'All';
$selected_price_range = $_GET['price_range'] ?? 'All';

// Base SQL query with JOINs to categories table
// This query now correctly uses the product_categories and categories tables
$sql = "SELECT DISTINCT p.* FROM products p
        JOIN product_categories pc ON p.product_id = pc.product_id
        JOIN categories c ON pc.category_id = c.category_id
        WHERE 1"; // Start with WHERE 1 to easily append conditions

// Apply Category Filter
if ($selected_category != 'All' && !empty($selected_category)) {
    $sql .= " AND c.name = '" . $conn->real_escape_string($selected_category) . "'";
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

// Ensure unique products if a product is linked to multiple categories
// GROUP BY is still useful for aggregate functions or complex scenarios, but DISTINCT handles uniqueness here.
$sql .= " ORDER BY p.product_id DESC";

$products_result = $conn->query($sql);
if (!$products_result) {
    error_log("SQL Error in shop.php: " . $conn->error . " Query: " . $sql);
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
    <title>VELVET VOGUE - Shop</title>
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

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-sans);
            background-color: var(--white-color);
            color: var(--secondary-color);
            line-height: 1.6;
        }

        .container {
            width: 90%;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        h1, h2, h3 {
            font-family: var(--font-serif);
            color: var(--dark-color);
        }

        header {
            background-color: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 70px;
        }

        .logo-text {
            font-family: var(--font-serif);
            font-size: 24px;
            font-weight: 700;
            color: var(--dark-color);
            text-transform: uppercase;
            letter-spacing: 1.5px;
            text-decoration: none;
        }
        
        .logo-text::after {
            display: none;
        }

        .nav-links-icons-container {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        nav ul {
            display: flex;
            list-style: none;
            align-items: center;
            gap: 30px;
        }

        nav ul li a {
            text-decoration: none;
            color: var(--secondary-color);
            font-weight: 500;
            font-size: 16px;
            transition: color 0.3s ease;
            position: relative;
            padding-bottom: 5px;
        }

        nav ul li a:after {
            content: '';
            position: absolute;
            width: 0;
            height: 2px;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            background-color: var(--primary-color);
            transition: width 0.3s ease;
        }

        nav ul li a:hover:after, nav ul li a.active:after {
            width: 100%;
        }
        
        nav ul li a:hover, nav ul li a.active {
            color: var(--dark-color);
        }

        .nav-icons-container {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .nav-icon {
            font-size: 20px;
            position: relative;
        }
        
        .nav-icon:after {
            display: none;
        }

        .icon-badge {
            position: absolute;
            top: -5px;
            right: -10px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            font-size: 11px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 500;
        }
        
        .logout-btn {
            color: #dc3545 !important;
            font-size: 1.2rem;
            transition: color 0.3s ease;
        }

        .logout-btn:hover {
            color: var(--primary-color) !important;
        }

        /* Hero section specific for shop page */
        .shop-hero {
            background: linear-gradient(rgba(0, 0, 0, 0.5), rgba(0, 0, 0, 0.5)), url('https://images.unsplash.com/photo-1551488831-00ddcb6c6bd3?q=80&w=2070&auto=format&fit=crop') no-repeat center center/cover;
            height: 40vh; /* Shorter than home hero */
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: var(--white-color);
        }

        .shop-hero-content h1 {
            font-size: 3.5rem;
            color: var(--white-color);
            margin-bottom: 10px;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }

        .shop-hero-content p {
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            font-weight: 400;
        }


        .section-container {
            padding: 50px 0; /* Reduced padding */
            text-align: center;
        }
        
        .section-title {
            font-size: 2.8rem;
            margin-bottom: 50px;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(270px, 1fr));
            gap: 30px;
        }

        .product-card {
            background-color: var(--white-color);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.07);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            position: relative;
            display: flex;
            flex-direction: column;
        }
        
        .product-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .product-image-container {
            position: relative;
            overflow: hidden;
            aspect-ratio: 1 / 1;
        }

        .product-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .product-info {
            padding: 25px;
            text-align: left;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .product-title {
            font-size: 1.25rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .price-container {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 1.1rem;
        }

        .original-price {
            color: #999;
            text-decoration: line-through;
        }

        .offer-price, .regular-price {
            font-weight: 500;
            color: var(--dark-color);
        }
        
        .discount-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background-color: var(--primary-color);
            color: white;
            padding: 5px 10px;
            border-radius: 4px;
            font-size: 0.8em;
            font-weight: 500;
        }

        .add-to-cart {
            display: block;
            width: 100%;
            padding: 12px;
            margin-top: auto;
            background-color: var(--dark-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: 500;
            font-size: 16px;
            text-align: center;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }
        
        .add-to-cart:hover {
            background-color: var(--primary-color);
        }

        footer {
            background-color: var(--dark-color);
            color: #a0a0a0;
            padding: 80px 0 30px;
        }
        
        .footer-container {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 50px;
            margin-bottom: 50px;
        }

        .footer-about .logo-text {
            color: var(--white-color);
            margin-bottom: 20px;
        }

        .footer-about p {
            margin-bottom: 20px;
            line-height: 1.7;
        }

        .social-links a {
            color: #a0a0a0;
            font-size: 20px;
            text-decoration: none;
            margin-right: 20px;
            transition: color 0.3s ease;
        }
        .social-links a:hover {
            color: var(--primary-color);
        }

        .footer-title {
            font-size: 1.2rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: var(--white-color);
        }

        .footer-links {
            list-style: none;
        }

        .footer-links li {
            margin-bottom: 12px;
        }

        .footer-links a {
            color: #a0a0a0;
            text-decoration: none;
            transition: color 0.3s ease;
        }
        
        .footer-links a:hover {
            color: var(--primary-color);
        }

        .footer-bottom {
            text-align: center;
            padding-top: 30px;
            border-top: 1px solid #333;
            font-size: 14px;
        }

        /* --- Shop Page Specific Styles --- */
        .filters-container {
            background-color: var(--light-color);
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            margin-bottom: 60px;
            display: flex;
            flex-wrap: wrap;
            gap: 30px;
            justify-content: center;
        }

        .filter-group {
            text-align: left;
            flex: 1;
            min-width: 250px; /* Adjust as needed */
        }

        .filter-group h3 {
            font-size: 1.3rem;
            color: var(--dark-color);
            margin-bottom: 15px;
        }

        .filter-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .filter-btn {
            display: inline-block;
            padding: 8px 18px;
            border: 1px solid #ccc;
            border-radius: 20px;
            text-decoration: none;
            color: var(--secondary-color);
            background-color: var(--white-color);
            transition: all 0.3s ease;
            font-size: 0.95rem;
            white-space: nowrap; /* Prevent text wrapping */
        }

        .filter-btn:hover {
            border-color: var(--primary-color);
            color: var(--primary-color);
        }

        .filter-btn.active {
            background-color: var(--primary-color);
            color: var(--white-color);
            border-color: var(--primary-color);
            font-weight: 500;
        }

        /* No products found message */
        .no-products-message {
            text-align: center;
            font-size: 1.5rem;
            color: var(--secondary-color);
            padding: 50px 0;
            grid-column: 1 / -1; /* Span across all columns in grid */
        }


        @media (max-width: 992px) {
            .footer-container {
                grid-template-columns: 1fr;
            }
            .filter-group {
                min-width: 100%; /* Full width on smaller screens */
                text-align: center;
            }
            .filter-buttons {
                justify-content: center;
            }
        }
        
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                height: auto;
                padding: 15px 0;
            }
            nav ul {
                margin-top: 15px;
                flex-wrap: wrap;
                justify-content: center;
                gap: 15px 20px;
            }
            .shop-hero-content h1 {
                font-size: 2.5rem;
            }
            .shop-hero-content p {
                font-size: 1rem;
            }
            .filters-container {
                padding: 20px;
                gap: 20px;
            }
            .filter-group h3 {
                font-size: 1.2rem;
            }
            .filter-btn {
                padding: 6px 14px;
                font-size: 0.9rem;
            }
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
                        <li><a href="shop.php" class="active">Shop</a></li>
                        <li><a href="categories.php">Categories</a></li>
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

    <section class="shop-hero">
        <div class="shop-hero-content">
            <h1>Our Collection</h1>
            <p>Home / Shop</p>
        </div>
    </section>

    <section class="section-container">
        <div class="container">
            <div class="filters-container">
                <!-- Category Filters -->
                <div class="filter-group">
                    <h3>Categories</h3>
                    <div class="filter-buttons">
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
                        ?>
                        <a href="shop.php?<?php echo buildQueryString('category', 'All', ['size', 'price_range']); ?>" class="filter-btn <?php echo ($selected_category == 'All') ? 'active' : ''; ?>">All</a>
                        <a href="shop.php?<?php echo buildQueryString('category', "Men's", ['size', 'price_range']); ?>" class="filter-btn <?php echo ($selected_category == 'Men\'s') ? 'active' : ''; ?>">Men's</a>
                        <a href="shop.php?<?php echo buildQueryString('category', "Women's", ['size', 'price_range']); ?>" class="filter-btn <?php echo ($selected_category == 'Women\'s') ? 'active' : ''; ?>">Women's</a>
                        <a href="shop.php?<?php echo buildQueryString('category', 'Accessories', ['size', 'price_range']); ?>" class="filter-btn <?php echo ($selected_category == 'Accessories') ? 'active' : ''; ?>">Accessories</a>
                        <a href="shop.php?<?php echo buildQueryString('category', 'Unisex', ['size', 'price_range']); ?>" class="filter-btn <?php echo ($selected_category == 'Unisex') ? 'active' : ''; ?>">Unisex</a>
                    </div>
                </div>

                <!-- Size Filters -->
                <div class="filter-group">
                    <h3>Size</h3>
                    <div class="filter-buttons">
                        <a href="shop.php?<?php echo buildQueryString('size', 'All'); ?>" class="filter-btn <?php echo ($selected_size == 'All') ? 'active' : ''; ?>">All</a>
                        <a href="shop.php?<?php echo buildQueryString('size', 'XS'); ?>" class="filter-btn <?php echo ($selected_size == 'XS') ? 'active' : ''; ?>">XS</a>
                        <a href="shop.php?<?php echo buildQueryString('size', 'S'); ?>" class="filter-btn <?php echo ($selected_size == 'S') ? 'active' : ''; ?>">S</a>
                        <a href="shop.php?<?php echo buildQueryString('size', 'M'); ?>" class="filter-btn <?php echo ($selected_size == 'M') ? 'active' : ''; ?>">M</a>
                        <a href="shop.php?<?php echo buildQueryString('size', 'L'); ?>" class="filter-btn <?php echo ($selected_size == 'L') ? 'active' : ''; ?>">L</a>
                        <a href="shop.php?<?php echo buildQueryString('size', 'XL'); ?>" class="filter-btn <?php echo ($selected_size == 'XL') ? 'active' : ''; ?>">XL</a>
                        <a href="shop.php?<?php echo buildQueryString('size', 'XXL'); ?>" class="filter-btn <?php echo ($selected_size == 'XXL') ? 'active' : ''; ?>">XXL</a>
                        <a href="shop.php?<?php echo buildQueryString('size', 'One Size'); ?>" class="filter-btn <?php echo ($selected_size == 'One Size') ? 'active' : ''; ?>">One Size</a>
                    </div>
                </div>

                <!-- Price Range Filters -->
                <div class="filter-group">
                    <h3>Price Range</h3>
                    <div class="filter-buttons">
                        <a href="shop.php?<?php echo buildQueryString('price_range', 'All'); ?>" class="filter-btn <?php echo ($selected_price_range == 'All') ? 'active' : ''; ?>">All</a>
                        <a href="shop.php?<?php echo buildQueryString('price_range', '0-6999'); ?>" class="filter-btn <?php echo ($selected_price_range == '0-6999') ? 'active' : ''; ?>">LKR 0 - 6,999</a>
                        <a href="shop.php?<?php echo buildQueryString('price_range', '7000-14999'); ?>" class="filter-btn <?php echo ($selected_price_range == '7000-14999') ? 'active' : ''; ?>">LKR 7,000 - 14,999</a>
                        <a href="shop.php?<?php echo buildQueryString('price_range', '15000-24999'); ?>" class="filter-btn <?php echo ($selected_price_range == '15000-24999') ? 'active' : ''; ?>">LKR 15,000 - 24,999</a>
                        <a href="shop.php?<?php echo buildQueryString('price_range', '25000+'); ?>" class="filter-btn <?php echo ($selected_price_range == '25000+') ? 'active' : ''; ?>">LKR 25,000 +</a>
                    </div>
                </div>
            </div>

            <div class="products-grid">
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
                                    <form method="POST" action="shop.php?<?php echo http_build_query($_GET); ?>">
                                        <input type="hidden" name="product_id" value="<?php echo $product['product_id']; ?>">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="add-to-cart">Add to Cart</button>
                                    </form>
                                <?php else: ?>
                                    <a href="Account.php?redirect=shop.php&product_id=<?php echo $product['product_id']; ?>&quantity=1" class="add-to-cart">Add to Cart</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="no-products-message">No products found matching your selection.</p>
                <?php endif; ?>
            </div>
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